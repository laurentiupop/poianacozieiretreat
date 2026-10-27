<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once __DIR__ . '/layout.php';
pcr_require_admin();

$host = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'poianacozieiretreat.ro');
$siteRoot = rtrim($host . pcr_base_path(), '/');
$isTest = pcr_base_path() === '/test';
$prodRoot = $host;
$testRoot = $host . '/test';

pcr_admin_header('Documentație', 'docs');
pcr_flash_render();
?>
<div class="docs">
  <p class="hint docs-intro">
    Ghid practic pentru site-ul <strong>Poiana Coziei Retreat</strong>: cum îl folosesc oaspeții
    și cum îl administrezi tu. Linkurile de mai jos se adaptează la mediul curent
    (<?= $isTest ? 'ești pe <strong>test</strong>' : 'ești pe <strong>production</strong>' ?>).
  </p>

  <nav class="docs-toc panel" aria-label="Cuprins">
    <h2>Cuprins</h2>
    <ol>
      <li><a href="#urls">Linkuri importante</a></li>
      <li><a href="#client">Ghid client (site public)</a></li>
      <li><a href="#admin">Ghid admin</a></li>
      <li><a href="#flow">Fluxul unei rezervări (cap-coadă)</a></li>
      <li><a href="#tips">Sfaturi &amp; probleme frecvente</a></li>
    </ol>
  </nav>

  <section class="panel" id="urls">
    <h2>1. Linkuri importante</h2>
    <p class="hint">Deschide-le într-un tab nou ca să le ai la îndemână în timp ce citești pașii.</p>

    <h3>Site public</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Ce</th><th>URL</th></tr>
        </thead>
        <tbody>
          <tr>
            <td>Production (live)</td>
            <td><a href="<?= pcr_h($prodRoot . '/') ?>" target="_blank" rel="noopener"><?= pcr_h($prodRoot . '/') ?></a></td>
          </tr>
          <tr>
            <td>Test (staging) — obligatoriu <code>?test=true</code></td>
            <td><a href="<?= pcr_h($testRoot . '/?test=true') ?>" target="_blank" rel="noopener"><?= pcr_h($testRoot . '/?test=true') ?></a></td>
          </tr>
          <tr>
            <td>Previzualizare când „În construcție” e activ</td>
            <td><a href="<?= pcr_h($prodRoot . '/?site_preview=1') ?>" target="_blank" rel="noopener"><?= pcr_h($prodRoot . '/?site_preview=1') ?></a> <span class="muted">(necesită login admin)</span></td>
          </tr>
          <tr>
            <td>Secțiunea Cazări</td>
            <td><a href="<?= pcr_h($siteRoot . '/#stays') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/#stays') ?></a></td>
          </tr>
          <tr>
            <td>Calendar disponibilitate</td>
            <td><a href="<?= pcr_h($siteRoot . '/#availability') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/#availability') ?></a></td>
          </tr>
          <tr>
            <td>Formular cerere rezervare</td>
            <td><a href="<?= pcr_h($siteRoot . '/#booking') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/#booking') ?></a></td>
          </tr>
          <tr>
            <td>Contact</td>
            <td><a href="<?= pcr_h($siteRoot . '/#contact') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/#contact') ?></a></td>
          </tr>
          <tr>
            <td>Casa din Piatră</td>
            <td><a href="<?= pcr_h($siteRoot . '/stay/casa-din-piatra') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/stay/casa-din-piatra') ?></a></td>
          </tr>
          <tr>
            <td>Căsuța din Poiană</td>
            <td><a href="<?= pcr_h($siteRoot . '/stay/casuta-din-poiana') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/stay/casuta-din-poiana') ?></a></td>
          </tr>
          <tr>
            <td>Căsuța de Hobbit</td>
            <td><a href="<?= pcr_h($siteRoot . '/stay/casuta-de-hobbit') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/stay/casuta-de-hobbit') ?></a></td>
          </tr>
          <tr>
            <td>Zona de relaxare</td>
            <td><a href="<?= pcr_h($siteRoot . '/facility/zona-relaxare') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/facility/zona-relaxare') ?></a></td>
          </tr>
          <tr>
            <td>ATV</td>
            <td><a href="<?= pcr_h($siteRoot . '/facility/atv') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/facility/atv') ?></a></td>
          </tr>
          <tr>
            <td>Gastronomie</td>
            <td><a href="<?= pcr_h($siteRoot . '/facility/gastronomie') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/facility/gastronomie') ?></a></td>
          </tr>
          <tr>
            <td>WhatsApp (buton flotant pe site)</td>
            <td><a href="https://wa.me/40737017806" target="_blank" rel="noopener">https://wa.me/40737017806</a></td>
          </tr>
        </tbody>
      </table>
    </div>

    <h3>Panou admin</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Ce</th><th>URL</th></tr>
        </thead>
        <tbody>
          <tr>
            <td>Login</td>
            <td><a href="<?= pcr_h(pcr_admin_url('login.php')) ?>"><?= pcr_h($siteRoot . '/admin/login.php') ?></a></td>
          </tr>
          <tr>
            <td>Dashboard</td>
            <td><a href="<?= pcr_h(pcr_admin_url('index.php')) ?>"><?= pcr_h($siteRoot . '/admin/') ?></a></td>
          </tr>
          <tr>
            <td>Cazări</td>
            <td><a href="<?= pcr_h(pcr_admin_url('accommodations.php')) ?>"><?= pcr_h($siteRoot . '/admin/accommodations.php') ?></a></td>
          </tr>
          <tr>
            <td>Prețuri / Oferte</td>
            <td><a href="<?= pcr_h(pcr_admin_url('prices.php')) ?>"><?= pcr_h($siteRoot . '/admin/prices.php') ?></a></td>
          </tr>
          <tr>
            <td>Activități</td>
            <td><a href="<?= pcr_h(pcr_admin_url('activities.php')) ?>"><?= pcr_h($siteRoot . '/admin/activities.php') ?></a></td>
          </tr>
          <tr>
            <td>Fotografii</td>
            <td><a href="<?= pcr_h(pcr_admin_url('photos.php')) ?>"><?= pcr_h($siteRoot . '/admin/photos.php') ?></a></td>
          </tr>
          <tr>
            <td>Calendar</td>
            <td><a href="<?= pcr_h(pcr_admin_url('calendar.php')) ?>"><?= pcr_h($siteRoot . '/admin/calendar.php') ?></a></td>
          </tr>
          <tr>
            <td>Cereri rezervare</td>
            <td><a href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>"><?= pcr_h($siteRoot . '/admin/reservations.php') ?></a></td>
          </tr>
          <tr>
            <td>Email (șabloane)</td>
            <td><a href="<?= pcr_h(pcr_admin_url('email-templates.php')) ?>"><?= pcr_h($siteRoot . '/admin/email-templates.php') ?></a></td>
          </tr>
          <tr>
            <td>Utilizatori admin</td>
            <td><a href="<?= pcr_h(pcr_admin_url('users.php')) ?>"><?= pcr_h($siteRoot . '/admin/users.php') ?></a></td>
          </tr>
          <tr>
            <td>Setări</td>
            <td><a href="<?= pcr_h(pcr_admin_url('settings.php')) ?>"><?= pcr_h($siteRoot . '/admin/settings.php') ?></a></td>
          </tr>
          <tr>
            <td>Această documentație</td>
            <td><a href="<?= pcr_h(pcr_admin_url('docs.php')) ?>"><?= pcr_h($siteRoot . '/admin/docs.php') ?></a></td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="hint">
      Admin pe test: <code><?= pcr_h($testRoot . '/admin/login.php') ?></code> ·
      Admin pe production: <code><?= pcr_h($prodRoot . '/admin/login.php') ?></code>
    </p>
  </section>

  <section class="panel" id="client">
    <h2>2. Ghid client — cum folosesc oaspeții site-ul</h2>

    <h3>2.1. Navigare &amp; limbi</h3>
    <ol class="docs-steps">
      <li>Deschid site-ul (production sau test cu <code>?test=true</code>).</li>
      <li>În header aleg limba (RO, EN, IT, HU, DE, FR, ZH, BG, EL, SR).</li>
      <li>Meniu: Acasă, Cazări, Disponibilitate, Rezervare, Servicii, Contact.</li>
      <li>Butonul verde WhatsApp (jos-dreapta) deschide chat cu numărul retreat-ului.</li>
    </ol>

    <h3>2.2. Alegerea unei cazări</h3>
    <ol class="docs-steps">
      <li>Merg la <a href="<?= pcr_h($siteRoot . '/#stays') ?>" target="_blank" rel="noopener">#stays</a> sau pe cardul cazării.</li>
      <li>Văd prețul / oferta, dotările și butoanele <em>Vezi fotografii</em>, <em>Rezervă</em>, <em>Calendar</em>.</li>
      <li>
        Pagina de detaliu (ex.
        <a href="<?= pcr_h($siteRoot . '/stay/casuta-din-poiana') ?>" target="_blank" rel="noopener">/stay/casuta-din-poiana</a>):
        galerie pe categorii, lightbox (pe telefon: swipe stânga/dreapta), CTA rezervare.
      </li>
    </ol>

    <h3>2.3. Verificarea disponibilității</h3>
    <ol class="docs-steps">
      <li>Deschid <a href="<?= pcr_h($siteRoot . '/#availability') ?>" target="_blank" rel="noopener">#availability</a>.</li>
      <li>Aleg cazarea și luna.</li>
      <li>Zilele blocate / rezervate apar evidențiate (date din Calendarul admin).</li>
      <li>Pot continua spre formularul de rezervare cu cazarea selectată.</li>
    </ol>

    <h3>2.4. Trimiterea unei cereri de rezervare</h3>
    <ol class="docs-steps">
      <li>Deschid <a href="<?= pcr_h($siteRoot . '/#booking') ?>" target="_blank" rel="noopener">#booking</a>.</li>
      <li>Completează: cazare, check-in / check-out, nr. persoane, date contact, mesaj opțional, activități extra (dacă există).</li>
      <li>Trimit formularul → primesc confirmare pe ecran; adminul primește email cu linkuri de decizie.</li>
      <li>Ulterior primesc email: acceptat / respins / propunere alternativă (date sau preț).</li>
    </ol>

    <h3>2.5. Experiențe &amp; contact</h3>
    <ol class="docs-steps">
      <li>Pagini facility:
        <a href="<?= pcr_h($siteRoot . '/facility/zona-relaxare') ?>" target="_blank" rel="noopener">relaxare</a>,
        <a href="<?= pcr_h($siteRoot . '/facility/atv') ?>" target="_blank" rel="noopener">ATV</a>,
        <a href="<?= pcr_h($siteRoot . '/facility/gastronomie') ?>" target="_blank" rel="noopener">gastronomie</a>
        — galerie + detalii.
      </li>
      <li>La <a href="<?= pcr_h($siteRoot . '/#contact') ?>" target="_blank" rel="noopener">#contact</a> trimit un mesaj sau folosesc telefon / WhatsApp / email din topbar.</li>
    </ol>
  </section>

  <section class="panel" id="admin">
    <h2>3. Ghid admin — pas cu pas</h2>

    <h3>3.1. Autentificare</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('login.php')) ?>">login</a> (test sau production — fiecare are baza lui).</li>
      <li>Introdu user + parolă → ajungi pe Dashboard.</li>
      <li>Logout din dreapta sus.</li>
      <li>Conturi noi: pagina <a href="<?= pcr_h(pcr_admin_url('users.php')) ?>">Utilizatori</a>.</li>
    </ol>

    <h3>3.2. Dashboard</h3>
    <ol class="docs-steps">
      <li>Vezi numărul de cereri pending / confirmate, cazări active, blocări calendar, status „În construcție”.</li>
      <li>Tabelul „Ultimele cereri” — click pe Cereri pentru detalii și acțiuni.</li>
    </ol>

    <h3>3.3. Cazări (cabane / pensiuni)</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('accommodations.php')) ?>">Cazări</a>.</li>
      <li>Completează nume RO/EN, slug (URL), lead, descriere, dotări (câte una pe linie), ordine.</li>
      <li>Opțional: preț inițial / noapte la creare.</li>
      <li>Salvează → cazarea apare pe site dacă e bifată „Activă”.</li>
      <li>Continuă cu fotografii și prețuri din linkurile din listă.</li>
    </ol>

    <h3>3.4. Prețuri / Oferte</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('prices.php')) ?>">Prețuri / Oferte</a>.</li>
      <li>Alege cazarea → adaugă sau editează un preț: etichetă RO/EN, preț/noapte, monedă, min. nopți, perioadă validitate, note.</li>
      <li>Pentru promoții: bifează ofertă + completează prețul „înainte” (compare-at) — apare badge pe site.</li>
      <li>Salvează; verifică pe site la <a href="<?= pcr_h($siteRoot . '/#stays') ?>" target="_blank" rel="noopener">#stays</a>.</li>
    </ol>

    <h3>3.5. Activități (extra la rezervare)</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('activities.php')) ?>">Activități</a>.</li>
      <li>Adaugă: slug, nume/descriere RO+EN, preț, unitate (per rezervare / persoană / noapte), ordine, activ/inactiv.</li>
      <li>Activitățile active apar în formularul public de rezervare.</li>
    </ol>

    <h3>3.6. Fotografii (galerii cabane)</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('photos.php')) ?>">Fotografii</a>.</li>
      <li>Selectează cabana (slug).</li>
      <li>Încarcă imagini (se redimensionează automat), setează categoria, alt RO/EN, ordinea.</li>
      <li>Actualizează / șterge / reordonează; sincronizează fișierele cu baza dacă e nevoie.</li>
      <li>Verifică pe pagina publică <code>/stay/…</code> — galerie + lightbox.</li>
    </ol>

    <h3>3.7. Calendar (disponibilitate)</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('calendar.php')) ?>">Calendar</a>.</li>
      <li>Alege cazarea și luna.</li>
      <li>Adaugă blocări: tip <em>blocked</em> / <em>booked</em> / <em>hold</em>, interval date, notă opțională.</li>
      <li>Șterge blocările care nu mai sunt valabile.</li>
      <li>Aceste date apar pe site la <a href="<?= pcr_h($siteRoot . '/#availability') ?>" target="_blank" rel="noopener">#availability</a>.</li>
    </ol>

    <h3>3.8. Cereri de rezervare</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Cereri</a>.</li>
      <li>Filtrează după status (pending, confirmed, rejected, proposed…).</li>
      <li>
        Pentru o cerere pending:
        <ul>
          <li><strong>Acceptă</strong> — oaspetele primește email de confirmare; se notează cine a decis.</li>
          <li><strong>Respinge</strong> — email de refuz.</li>
          <li><strong>Propune</strong> — date și/sau preț alternativ + notă; oaspetele e notificat.</li>
        </ul>
      </li>
      <li>Poți schimba statusul manual sau șterge o cerere greșită.</li>
      <li>Aceleași acțiuni pot veni din linkurile din emailul de notificare admin (pagina de decizie cu token).</li>
    </ol>

    <h3>3.9. Șabloane email</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('email-templates.php')) ?>">Email</a>.</li>
      <li>Editează textele RO/EN pentru: cerere înregistrată (oaspete), notificare admin, acceptat, respins, propunere.</li>
      <li>Poți reseta un șablon la versiunea implicită.</li>
    </ol>

    <h3>3.10. Utilizatori admin</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('users.php')) ?>">Utilizatori</a>.</li>
      <li>Adaugă: username, parolă, nume, email, telefon, note.</li>
      <li>Dezactivează conturi vechi; nu poți șterge ultimul admin activ sau pe tine însuți din greșeală.</li>
      <li>La accept/reject/propose, sistemul memorează cine a decis (vizibil la Cereri).</li>
    </ol>

    <h3>3.11. Setări — „În construcție”</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('settings.php')) ?>">Setări</a>.</li>
      <li>Activează poarta pe production → vizitatorii văd pagina „În construcție”.</li>
      <li>Adminul rămâne accesibil; pentru a vedea site-ul real folosește
        <a href="<?= pcr_h($prodRoot . '/?site_preview=1') ?>" target="_blank" rel="noopener">/?site_preview=1</a>.
      </li>
      <li>Folderul <code>/test/</code> nu este afectat de această setare.</li>
    </ol>
  </section>

  <section class="panel" id="flow">
    <h2>4. Fluxul unei rezervări (cap-coadă)</h2>
    <ol class="docs-steps docs-steps--flow">
      <li><strong>Oaspete</strong> verifică calendarul → completează <a href="<?= pcr_h($siteRoot . '/#booking') ?>" target="_blank" rel="noopener">#booking</a>.</li>
      <li><strong>Sistem</strong> salvează cererea (status <em>pending</em>) + trimite email oaspete + email admin cu linkuri.</li>
      <li><strong>Admin</strong> deschide <a href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Cereri</a> sau linkul din email.</li>
      <li><strong>Admin</strong> Acceptă / Respinge / Propune → email automat către oaspete; se înregistrează utilizatorul care a decis.</li>
      <li><strong>Admin</strong> (recomandat) marchează zilele în <a href="<?= pcr_h(pcr_admin_url('calendar.php')) ?>">Calendar</a> ca <em>booked</em> după confirmare, ca să nu apară libere pe site.</li>
    </ol>
  </section>

  <section class="panel" id="tips">
    <h2>5. Sfaturi &amp; probleme frecvente</h2>
    <ul class="docs-tips">
      <li>
        <strong>Test vs production:</strong> modificările pe
        <a href="<?= pcr_h($testRoot . '/?test=true') ?>" target="_blank" rel="noopener">/test/?test=true</a>
        nu apar pe live până la deploy pe production. Baza de date poate fi comună — fii atent la cereri de test.
      </li>
      <li>
        <strong>Nu se deschide /test/:</strong> trebuie neapărat <code>?test=true</code> (sau cookie-ul setat după prima vizită cu parametrul).
      </li>
      <li>
        <strong>Site „gol” pe production:</strong> verifică Setări → „În construcție”. Folosește previzualizarea admin.
      </li>
      <li>
        <strong>Calendarul public nu se actualizează:</strong> refresh hard; confirmă că ai salvat blocarea pe cazarea corectă.
      </li>
      <li>
        <strong>Fotografii lipsă pe mobil:</strong> verifică upload-ul în admin Fotografii și că fișierele există sub <code>media/{slug}/</code>.
      </li>
      <li>
        <strong>Emailuri care nu pleacă:</strong> verifică
        <a href="<?= pcr_h(pcr_admin_url('email-templates.php')) ?>">Email → SMTP</a>
        (trebuie status „Configurat”). Parola stă în <code>configMail</code> (<code>SMTP_PASS</code>), apoi redeploy.
        Folosește butonul „Trimite test”.
      </li>
    </ul>
    <p class="hint" style="margin-top:1.25rem">
      Ai nevoie de ajutor tehnic? Notează URL-ul exact (test/production), ce ai apăsat și ce mesaj de eroare apare.
    </p>
  </section>
</div>
<?php pcr_admin_footer(); ?>
