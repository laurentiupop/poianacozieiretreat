<?php

declare(strict_types=1);

function pcr_admin_header(string $title, string $active = ''): void
{
    $user = function_exists('pcr_current_admin_label')
        ? pcr_current_admin_label()
        : (string) ($_SESSION['admin_user'] ?? '');
    ?>
<!DOCTYPE html>
<html lang="ro">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= pcr_h($title) ?> · Admin</title>
  <link rel="stylesheet" href="<?= pcr_h(pcr_admin_url('assets/admin.css')) ?>" />
</head>
<body class="admin">
  <header class="admin-top">
    <a class="admin-brand" href="<?= pcr_h(pcr_admin_url('index.php')) ?>">Poiana Admin</a>
    <nav class="admin-nav">
      <a class="<?= $active === 'dashboard' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('index.php')) ?>">Dashboard</a>
      <a class="<?= $active === 'accommodations' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('accommodations.php')) ?>">Cazări</a>
      <a class="<?= $active === 'prices' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('prices.php')) ?>">Prețuri / Oferte</a>
      <a class="<?= $active === 'activities' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('activities.php')) ?>">Activități</a>
      <a class="<?= $active === 'photos' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('photos.php')) ?>">Fotografii</a>
      <a class="<?= $active === 'calendar' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('calendar.php')) ?>">Calendar</a>
      <a class="<?= $active === 'reservations' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Cereri</a>
      <a class="<?= $active === 'email-templates' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('email-templates.php')) ?>">Email</a>
      <a class="<?= $active === 'translations' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('translations.php')) ?>">Traduceri</a>
      <a class="<?= $active === 'users' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('users.php')) ?>">Utilizatori</a>
      <a class="<?= $active === 'settings' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('settings.php')) ?>">Setări</a>
      <a class="<?= $active === 'docs' ? 'is-active' : '' ?>" href="<?= pcr_h(pcr_admin_url('docs.php')) ?>">Documentație</a>
    </nav>
    <div class="admin-user">
      <span><?= pcr_h($user) ?></span>
      <a href="<?= pcr_h(pcr_admin_url('logout.php')) ?>">Logout</a>
    </div>
  </header>
  <main class="admin-main">
    <h1><?= pcr_h($title) ?></h1>
    <?php
}

function pcr_admin_footer(): void
{
    ?>
  </main>
</body>
</html>
    <?php
}

function pcr_flash_render(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = $flash['type'] ?? 'ok';
    echo '<p class="flash flash--' . pcr_h($type) . '">' . pcr_h($flash['text'] ?? '') . '</p>';
}

function pcr_flash(string $text, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}
