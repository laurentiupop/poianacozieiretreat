<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/schema.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

try {
    pcr_ensure_schema();
} catch (Throwable $e) {
    // continue
}

$db = pcr_db();
$me = pcr_current_admin_id();

function pcr_admin_normalize_email(string $email): ?string
{
    $email = trim(mb_strtolower($email));
    if ($email === '') {
        return null;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Email invalid.');
    }
    if (mb_strlen($email) > 180) {
        throw new RuntimeException('Email prea lung.');
    }
    return $email;
}

function pcr_admin_count_active(mysqli $db): int
{
    $res = $db->query('SELECT COUNT(*) AS c FROM admins WHERE is_active = 1');
    $row = $res ? $res->fetch_assoc() : null;
    return (int) ($row['c'] ?? 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = pcr_admin_normalize_email((string) ($_POST['email'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $notes = trim((string) ($_POST['notes'] ?? ''));

            if (!preg_match('/^[a-zA-Z0-9._-]{3,64}$/', $username)) {
                throw new RuntimeException('Username: 3–64 caractere (litere, cifre, . _ -).');
            }
            if (mb_strlen($password) < 8) {
                throw new RuntimeException('Parola trebuie să aibă cel puțin 8 caractere.');
            }
            if ($name === '' || mb_strlen($name) > 120) {
                throw new RuntimeException('Numele este obligatoriu (max. 120).');
            }
            if ($email === null) {
                throw new RuntimeException('Emailul este obligatoriu.');
            }
            if (mb_strlen($phone) > 40) {
                throw new RuntimeException('Telefon prea lung.');
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $phoneVal = $phone !== '' ? $phone : null;
            $notesVal = $notes !== '' ? $notes : null;
            $stmt = $db->prepare(
                'INSERT INTO admins (username, password_hash, name, email, phone, notes, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->bind_param('ssssss', $username, $hash, $name, $email, $phoneVal, $notesVal);
            if (!$stmt->execute()) {
                $err = $stmt->error;
                $stmt->close();
                if (str_contains($err, 'uq_admins_username') || str_contains($err, 'Duplicate')) {
                    throw new RuntimeException('Username sau email deja folosit.');
                }
                throw new RuntimeException('Nu am putut crea utilizatorul: ' . $err);
            }
            $stmt->close();
            pcr_flash('Utilizator creat: ' . $username);
        }

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Utilizator invalid.');
            }
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = pcr_admin_normalize_email((string) ($_POST['email'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $notes = trim((string) ($_POST['notes'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $active = isset($_POST['is_active']) ? 1 : 0;

            if ($name === '' || mb_strlen($name) > 120) {
                throw new RuntimeException('Numele este obligatoriu (max. 120).');
            }
            if ($email === null) {
                throw new RuntimeException('Emailul este obligatoriu.');
            }
            if (mb_strlen($phone) > 40) {
                throw new RuntimeException('Telefon prea lung.');
            }
            if ($id === $me && $active !== 1) {
                throw new RuntimeException('Nu îți poți dezactiva propriul cont.');
            }
            if ($active !== 1 && pcr_admin_count_active($db) <= 1) {
                $chk = $db->prepare('SELECT is_active FROM admins WHERE id = ?');
                $chk->bind_param('i', $id);
                $chk->execute();
                $cur = $chk->get_result()->fetch_assoc();
                $chk->close();
                if ($cur && (int) $cur['is_active'] === 1) {
                    throw new RuntimeException('Trebuie să rămână cel puțin un administrator activ.');
                }
            }

            $phoneVal = $phone !== '' ? $phone : null;
            $notesVal = $notes !== '' ? $notes : null;

            if ($password !== '') {
                if (mb_strlen($password) < 8) {
                    throw new RuntimeException('Parola nouă trebuie să aibă cel puțin 8 caractere.');
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare(
                    'UPDATE admins
                     SET name = ?, email = ?, phone = ?, notes = ?, is_active = ?, password_hash = ?
                     WHERE id = ?'
                );
                $stmt->bind_param('ssssisi', $name, $email, $phoneVal, $notesVal, $active, $hash, $id);
            } else {
                $stmt = $db->prepare(
                    'UPDATE admins
                     SET name = ?, email = ?, phone = ?, notes = ?, is_active = ?
                     WHERE id = ?'
                );
                $stmt->bind_param('ssssii', $name, $email, $phoneVal, $notesVal, $active, $id);
            }
            if (!$stmt->execute()) {
                $err = $stmt->error;
                $stmt->close();
                if (str_contains($err, 'Duplicate') || str_contains($err, 'uq_admins_email')) {
                    throw new RuntimeException('Email deja folosit de alt utilizator.');
                }
                throw new RuntimeException('Nu am putut salva: ' . $err);
            }
            $stmt->close();

            if ($id === $me) {
                $_SESSION['admin_name'] = $name;
                $_SESSION['admin_email'] = $email;
            }
            pcr_flash('Utilizator actualizat.');
        }

        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Utilizator invalid.');
            }
            if ($id === $me) {
                throw new RuntimeException('Nu îți poți șterge propriul cont.');
            }
            if (pcr_admin_count_active($db) <= 1) {
                $chk = $db->prepare('SELECT is_active FROM admins WHERE id = ?');
                $chk->bind_param('i', $id);
                $chk->execute();
                $cur = $chk->get_result()->fetch_assoc();
                $chk->close();
                if ($cur && (int) $cur['is_active'] === 1) {
                    throw new RuntimeException('Nu poți șterge ultimul administrator activ.');
                }
            }
            $stmt = $db->prepare('DELETE FROM admins WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            pcr_flash('Utilizator șters.');
        }
    } catch (Throwable $e) {
        pcr_flash($e->getMessage(), 'err');
    }
    pcr_redirect(pcr_admin_url('users.php'));
}

$users = $db->query(
    'SELECT id, username, name, email, phone, notes, is_active, created_at, updated_at
     FROM admins
     ORDER BY is_active DESC, name ASC, username ASC'
);

pcr_admin_header('Utilizatori admin', 'users');
pcr_flash_render();
?>
<div class="panel">
  <h2>Adaugă utilizator</h2>
  <p class="hint">Fiecare utilizator poate gestiona site-ul (cereri, calendar, setări). La acceptarea unei rezervări se salvează cine a decis.</p>
  <form method="post" class="form-grid" autocomplete="off">
    <input type="hidden" name="action" value="create" />
    <label>Nume complet *
      <input name="name" required maxlength="120" placeholder="ex. Ana Popescu" />
    </label>
    <label>Email *
      <input type="email" name="email" required maxlength="180" placeholder="ana@…" />
    </label>
    <label>Telefon
      <input name="phone" maxlength="40" placeholder="07…" />
    </label>
    <label>Username *
      <input name="username" required maxlength="64" pattern="[A-Za-z0-9._\-]{3,64}" placeholder="ana.popescu" autocomplete="off" />
    </label>
    <label>Parolă *
      <input type="password" name="password" required minlength="8" autocomplete="new-password" />
    </label>
    <label style="grid-column:1/-1">Note / rol
      <input name="notes" maxlength="500" placeholder="ex. Recepție, proprietar…" />
    </label>
    <div class="actions" style="grid-column:1/-1">
      <button class="btn" type="submit">Creează utilizator</button>
    </div>
  </form>
</div>

<?php while ($u = $users->fetch_assoc()): ?>
  <div class="panel">
    <h2>
      <?= pcr_h($u['name'] !== '' ? $u['name'] : $u['username']) ?>
      <span class="muted">@<?= pcr_h($u['username']) ?></span>
      <?php if ((int) $u['is_active'] === 1): ?>
        <span class="badge badge-confirmed">activ</span>
      <?php else: ?>
        <span class="badge badge-cancelled">inactiv</span>
      <?php endif; ?>
      <?php if ((int) $u['id'] === $me): ?>
        <span class="badge badge-proposed">tu</span>
      <?php endif; ?>
    </h2>
    <form method="post" class="form-grid" autocomplete="off">
      <input type="hidden" name="action" value="update" />
      <input type="hidden" name="id" value="<?= (int) $u['id'] ?>" />
      <label>Nume complet *
        <input name="name" required maxlength="120" value="<?= pcr_h($u['name']) ?>" />
      </label>
      <label>Email *
        <input type="email" name="email" required maxlength="180" value="<?= pcr_h((string) $u['email']) ?>" />
      </label>
      <label>Telefon
        <input name="phone" maxlength="40" value="<?= pcr_h((string) $u['phone']) ?>" />
      </label>
      <label>Parolă nouă (opțional)
        <input type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Lasă gol ca să nu schimbi" />
      </label>
      <label style="grid-column:1/-1">Note / rol
        <input name="notes" maxlength="500" value="<?= pcr_h((string) $u['notes']) ?>" />
      </label>
      <label class="check-row" style="grid-column:1/-1">
        <input type="checkbox" name="is_active" value="1" <?= (int) $u['is_active'] === 1 ? 'checked' : '' ?>
          <?= (int) $u['id'] === $me ? 'disabled' : '' ?> />
        Cont activ
        <?php if ((int) $u['id'] === $me): ?>
          <input type="hidden" name="is_active" value="1" />
        <?php endif; ?>
      </label>
      <div class="actions" style="grid-column:1/-1">
        <button class="btn" type="submit">Salvează</button>
        <span class="muted">Creat: <?= pcr_h($u['created_at']) ?></span>
      </div>
    </form>
    <?php if ((int) $u['id'] !== $me): ?>
      <form method="post" onsubmit="return confirm('Ștergi utilizatorul <?= pcr_h($u['username']) ?>?')" style="margin-top:0.5rem">
        <input type="hidden" name="action" value="delete" />
        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>" />
        <button class="btn btn-danger" type="submit">Șterge</button>
      </form>
    <?php endif; ?>
  </div>
<?php endwhile; ?>
<?php pcr_admin_footer(); ?>
