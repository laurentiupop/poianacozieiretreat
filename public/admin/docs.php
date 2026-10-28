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
$envLabel = $isTest ? 'versiunea de test' : 'site-ul live (production)';

pcr_admin_header('Documentație', 'docs');
pcr_flash_render();
?>
<div class="docs">
  <p class="hint docs-intro">
    Ghidul practic pentru <strong>Poiana Coziei Retreat</strong> — scris pentru cine administrează
    retreat-ul, nu pentru programatori. Acum ești pe <strong><?= pcr_h($envLabel) ?></strong>.
    Linkurile de mai jos se deschid în mediul curent.
  </p>

  <nav class="docs-toc panel" aria-label="Cuprins">
    <h2>Cuprins</h2>
    <ol>
      <li><a href="#start">Începe aici — linkuri rapide</a></li>
      <li><a href="#website">Ghidul site-ului (ce văd oaspeții)</a></li>
      <li><a href="#admin">Ghidul panoului de administrare</a></li>
      <li><a href="#translations">Traduceri pe server (toate limbile)</a></li>
      <li><a href="#flow">Cum merge o rezervare, de la început până la final</a></li>
      <li><a href="#help">Întrebări frecvente &amp; probleme</a></li>
    </ol>
  </nav>

  <!-- ========== START ========== -->
  <section class="panel" id="start">
    <h2>1. Începe aici — linkuri rapide</h2>
    <p class="hint">Ține aceste pagini deschise într-un tab separat cât lucrezi.</p>

    <div class="docs-cards">
      <a class="docs-card" href="<?= pcr_h($prodRoot . '/') ?>" target="_blank" rel="noopener">
        <strong>Site live</strong>
        <span>Ce văd oaspeții pe internet</span>
      </a>
      <a class="docs-card" href="<?= pcr_h($testRoot . '/?test=true') ?>" target="_blank" rel="noopener">
        <strong>Site de test</strong>
        <span>Pentru probe, înainte să publici pe live</span>
      </a>
      <a class="docs-card" href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">
        <strong>Cereri de rezervare</strong>
        <span>Acceptă, respinge sau propune altă dată</span>
      </a>
      <a class="docs-card" href="<?= pcr_h(pcr_admin_url('calendar.php')) ?>">
        <strong>Calendar</strong>
        <span>Zile blocate / ocupate pe fiecare cazare</span>
      </a>
      <a class="docs-card" href="<?= pcr_h(pcr_admin_url('email-templates.php')) ?>">
        <strong>Email</strong>
        <span>Texte automate + verificare trimitere</span>
      </a>
      <a class="docs-card" href="<?= pcr_h(pcr_admin_url('translations.php')) ?>">
        <strong>Traduceri</strong>
        <span>Regenerează limbile pe server</span>
      </a>
      <a class="docs-card" href="<?= pcr_h(pcr_admin_url('settings.php')) ?>">
        <strong>Setări</strong>
        <span>Imagine homepage + „În construcție”</span>
      </a>
    </div>

    <h3>Toate paginile din panou</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Pagină</th><th>La ce folosește</th></tr>
        </thead>
        <tbody>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('index.php')) ?>">Acasă (dashboard)</a></td>
            <td>Privire de ansamblu: cereri noi, status site</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('accommodations.php')) ?>">Cazări</a></td>
            <td>Adaugi / editezi cabanele (nume, text, ordine)</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('prices.php')) ?>">Prețuri / Oferte</a></td>
            <td>Tarife pe noapte și promoții</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('activities.php')) ?>">Activități</a></td>
            <td>Extra-uri pe care oaspetele le poate bifa la rezervare</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('photos.php')) ?>">Fotografii</a></td>
            <td>Galeria fiecărei cabane</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('calendar.php')) ?>">Calendar</a></td>
            <td>Blochezi zilele ocupate sau indisponibile</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Cereri</a></td>
            <td>Răspunzi la cererile de rezervare</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('email-templates.php')) ?>">Email</a></td>
            <td>Mesajele automate + test SMTP</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('translations.php')) ?>">Traduceri</a></td>
            <td>Texte pe site în toate limbile (regenerare pe server)</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('users.php')) ?>">Utilizatori</a></td>
            <td>Conturi pentru cine poate intra în panou</td>
          </tr>
          <tr>
            <td><a href="<?= pcr_h(pcr_admin_url('settings.php')) ?>">Setări</a></td>
            <td>Imagine principală pe homepage și poarta „În construcție”</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="docs-callout">
      <strong>Test vs live</strong>
      <p>
        Site-ul de test:
        <a href="<?= pcr_h($testRoot . '/?test=true') ?>" target="_blank" rel="noopener"><?= pcr_h($testRoot . '/?test=true') ?></a>
        — trebuie să conțină <em>?test=true</em> la prima deschidere.
        Ce schimbi pe test nu apare automat pe live; după ce ești mulțumit, se publică pe
        <a href="<?= pcr_h($prodRoot . '/') ?>" target="_blank" rel="noopener"><?= pcr_h($prodRoot . '/') ?></a>.
      </p>
    </div>

    <div class="docs-callout">
      <strong>Adrese scurte în panou</strong>
      <p>
        Pagini din admin fără <em>.php</em> în adresă, de exemplu
        <a href="<?= pcr_h(pcr_admin_url('login')) ?>"><?= pcr_h($siteRoot . '/admin/login') ?></a>,
        <a href="<?= pcr_h(pcr_admin_url('reservations')) ?>"><?= pcr_h($siteRoot . '/admin/reservations') ?></a>,
        <a href="<?= pcr_h(pcr_admin_url('docs')) ?>"><?= pcr_h($siteRoot . '/admin/docs') ?></a>.
        Linkurile vechi cu <em>.php</em> redirecționează automat.
      </p>
    </div>
  </section>

  <!-- ========== WEBSITE ========== -->
  <section class="panel" id="website">
    <h2>2. Ghidul site-ului — ce văd și ce pot face oaspeții</h2>
    <p class="hint">
      Această parte descrie site-ul public, de sus în jos. Poți deschide
      <a href="<?= pcr_h($siteRoot . '/') ?>" target="_blank" rel="noopener">site-ul curent</a>
      și urmări secțiunile în paralel.
    </p>

    <h3>2.1. Înainte de a derula — bara de sus și meniul</h3>
    <ul class="docs-tips">
      <li>
        <strong>Limba (10 limbi)</strong> — oaspetele alege din bara de sus:
        română, engleză, italiană, maghiară, germană, franceză, chineză, bulgară, greacă, sârbă.
        Meniul, textele, formularul de rezervare și calendarul se schimbă imediat.
        Alegerea se ține minte la vizitele următoare.
      </li>
      <li>
        <strong>Contact rapid</strong> — telefon, email și WhatsApp apar în bara de sus, ca să poată suna sau scrie fără să caute.
      </li>
      <li>
        <strong>Meniul</strong> — Acasă, Cazări, Disponibilitate, Rezervare, Experiențe, Contact.
        Fiecare saltă la secțiunea corespunzătoare pe pagina principală.
      </li>
      <li>
        <strong>Butonul verde WhatsApp</strong> (jos-dreapta) — deschide conversația pe WhatsApp cu retreat-ul.
      </li>
    </ul>

    <h3>2.2. Prima imagine (caruselul de sus)</h3>
    <p>
      La deschiderea site-ului, oaspetele vede fotografii mari din peisaj și de la cabane,
      cu un text scurt de bun venit și butoane spre cazări sau rezervare.
      Imaginile se schimbă singure; pe telefon totul rămâne pe tot ecranul.
    </p>

    <h3>2.3. Cazările</h3>
    <ol class="docs-steps">
      <li>Secțiunea <a href="<?= pcr_h($siteRoot . '/#stays') ?>" target="_blank" rel="noopener">Cazări</a> arată cardurile pentru fiecare cabană activă.</li>
      <li>Pe card: nume, text scurt, preț / ofertă (dacă există), butoane tip <em>Vezi fotografii</em>, <em>Rezervă</em>, <em>Calendar</em>.</li>
      <li>
        La click pe o cazare se deschide pagina ei dedicată, de exemplu:
        <a href="<?= pcr_h($siteRoot . '/stay/casa-din-piatra') ?>" target="_blank" rel="noopener">Casa din Piatră</a>,
        <a href="<?= pcr_h($siteRoot . '/stay/casuta-din-poiana') ?>" target="_blank" rel="noopener">Căsuța din Poiană</a>,
        <a href="<?= pcr_h($siteRoot . '/stay/casuta-de-hobbit') ?>" target="_blank" rel="noopener">Căsuța de Hobbit</a>.
      </li>
      <li>
        Pe pagina cazării: descriere, dotări, galerie pe categorii.
        Click pe o poză deschide poza mare (lightbox); pe telefon se poate glisa stânga/dreapta între poze.
      </li>
      <li>De acolo poate trece direct la rezervare sau la calendar, cu cazarea deja selectată.</li>
    </ol>

    <h3>2.4. Experiențe &amp; facilități</h3>
    <p>
      Pe pagina principală apar pe scurt: zona de relaxare, ATV și gastronomie.
      Fiecare are și o pagină proprie cu detalii și galerie:
    </p>
    <ul class="docs-tips">
      <li><a href="<?= pcr_h($siteRoot . '/facility/zona-relaxare') ?>" target="_blank" rel="noopener">Zona de relaxare</a></li>
      <li><a href="<?= pcr_h($siteRoot . '/facility/atv') ?>" target="_blank" rel="noopener">ATV</a></li>
      <li><a href="<?= pcr_h($siteRoot . '/facility/gastronomie') ?>" target="_blank" rel="noopener">Gastronomie</a></li>
    </ul>
    <p>Acestea sunt pentru toți oaspeții complexului; din pagină pot trece ușor la formularul de rezervare.</p>

    <h3>2.5. Calendarul de disponibilitate</h3>
    <ol class="docs-steps">
      <li>La <a href="<?= pcr_h($siteRoot . '/#availability') ?>" target="_blank" rel="noopener">Disponibilitate</a>, oaspetele alege cazarea (sau <strong>întregul complex</strong>, dacă toate cabanele sunt libere) și luna.</li>
      <li>Zilele ocupate, blocate sau în așteptare apar evidențiate (nu se pot alege pentru check-in / check-out).</li>
      <li>Calendarul se actualizează singur cât timp pagina e deschisă; există și un buton de reîmprospătare.</li>
      <li>După ce alege perioada, poate continua spre formularul de rezervare cu aceleași date.</li>
    </ol>

    <h3>2.6. Cererea de rezervare</h3>
    <ol class="docs-steps">
      <li>La <a href="<?= pcr_h($siteRoot . '/#booking') ?>" target="_blank" rel="noopener">Rezervare</a> completează: cazare (sau întregul complex), check-in / check-out, număr de persoane, nume, email, telefon.</li>
      <li>„Întregul complex” apare doar ca opțiune; cererea se acceptă doar dacă <em>toate</em> cazările active sunt libere pe perioada aleasă. La confirmare, calendarul blochează toate cabanele.</li>
      <li>Poate bifa activități extra (dacă le-ai activat în panou) și poate lăsa un mesaj.</li>
      <li>După trimitere vede un mesaj de confirmare pe ecran.</li>
      <li>
        Primește un email că cererea e <em>în așteptare</em>.
        Tu primești un email cu detaliile și butoane pentru Acceptă / Respinge / Propune.
      </li>
      <li>Când răspunzi din panou, oaspetele primește automat emailul corespunzător (confirmare, refuz sau propunere).</li>
    </ol>
    <div class="docs-callout">
      <strong>Important</strong>
      <p>
        Pe site, oaspetele <em>cere</em> o rezervare — nu plătește online.
        Confirmarea finală o dai tu din panou (sau din linkul din email).
      </p>
    </div>

    <h3>2.7. Contact, hartă și recenzii</h3>
    <ul class="docs-tips">
      <li>
        La <a href="<?= pcr_h($siteRoot . '/#contact') ?>" target="_blank" rel="noopener">Contact</a>
        poate trimite un mesaj (ajunge pe emailul retreat-ului) sau poate folosi telefonul / WhatsApp / emailul din bara de sus.
      </li>
      <li>
        Mai jos pe pagină: locația pe hartă (Casa din Piatră) și un rezumat al recenziilor Google,
        cu link spre Google Maps / recenzii.
      </li>
    </ul>

    <h3>2.8. Rezumat — ce poate face un oaspete pe site</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Acțiune</th><th>Unde</th></tr>
        </thead>
        <tbody>
          <tr><td>Schimbă limba</td><td>Bara de sus</td></tr>
          <tr><td>Vezi cabanele și prețurile</td><td>Cazări</td></tr>
          <tr><td>Răsfoiește pozele unei cabane</td><td>Pagina cabanei → galerie</td></tr>
          <tr><td>Citește despre ATV / gastronomie / relaxare</td><td>Experiențe / pagini dedicate</td></tr>
          <tr><td>Verifică zilele libere</td><td>Disponibilitate (calendar)</td></tr>
          <tr><td>Trimite o cerere de rezervare</td><td>Rezervare</td></tr>
          <tr><td>Scrie un mesaj</td><td>Contact</td></tr>
          <tr><td>Deschide WhatsApp</td><td>Buton flotant sau bara de sus</td></tr>
          <tr><td>Vezi locația și recenziile</td><td>Secțiunea de jos (hartă)</td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <!-- ========== ADMIN ========== -->
  <section class="panel" id="admin">
    <h2>3. Ghidul panoului de administrare</h2>
    <p class="hint">
      Intră cu userul și parola ta pe
      <a href="<?= pcr_h(pcr_admin_url('login')) ?>">pagina de login</a>
      (adresa curată: <code><?= pcr_h($siteRoot . '/admin/login') ?></code>).
      După autentificare, meniul de sus te duce la fiecare zonă.
    </p>

    <h3>3.1. Acasă (dashboard)</h3>
    <p>
      Vezi rapid câte cereri sunt în așteptare, câte sunt confirmate, dacă site-ul live e
      „în construcție”, și o listă scurtă cu ultimele cereri. De aici poți sări direct la Cereri.
    </p>

    <h3>3.2. Cazări</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('accommodations.php')) ?>">Cazări</a>.</li>
      <li>Adaugi sau editezi: nume (RO și EN), text scurt, descriere, lista de dotări (câte una pe linie), ordinea pe site.</li>
      <li>Bifează <em>Activă</em> ca să apară pe site; fără bifă rămâne ascunsă.</li>
      <li>După salvare, completează pozele și prețurile din linkurile din listă.</li>
    </ol>

    <h3>3.3. Prețuri și oferte</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('prices.php')) ?>">Prețuri / Oferte</a>.</li>
      <li>Alege cazarea → adaugă un tarif: etichetă, preț pe noapte, monedă, număr minim de nopți, perioadă (opțional), note.</li>
      <li>Pentru o promoție: bifează oferta și completează prețul „înainte” — pe site apare ca reducere.</li>
      <li>Verifică pe site la secțiunea Cazări că se vede corect.</li>
    </ol>

    <h3>3.4. Activități (extra la rezervare)</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('activities.php')) ?>">Activități</a>.</li>
      <li>Adaugi ce poate bifa oaspetele în formular (ex. ATV, masă): nume, descriere, preț, cum se calculează (per rezervare / persoană / noapte).</li>
      <li>Doar cele active apar pe site.</li>
    </ol>

    <h3>3.5. Fotografii</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('photos.php')) ?>">Fotografii</a> și alege cabana.</li>
      <li>Încarcă imaginile; se potrivesc automat ca mărime. Poți seta categoria, textele alternative (RO/EN) și ordinea.</li>
      <li>Șterge sau reordonează ce nu mai e actual.</li>
      <li>Verifică pe pagina publică a cabanei că galeria arată bine pe telefon și pe calculator.</li>
    </ol>

    <h3>3.6. Calendar</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('calendar.php')) ?>">Calendar</a>.</li>
      <li>Alege cazarea și luna.</li>
      <li>
        Adaugă o blocare pe un interval de zile:
        <ul>
          <li><strong>blocked</strong> — indisponibil (renovare, personal etc.)</li>
          <li><strong>booked</strong> — rezervat / ocupat</li>
          <li><strong>hold</strong> — ținut temporar</li>
        </ul>
      </li>
      <li>Șterge blocările care nu mai sunt valabile.</li>
      <li>
        Când <em>accepți</em> o cerere din panou, zilele se marchează automat ca ocupate.
        Pentru rezervări făcute în afara site-ului (telefon, WhatsApp), blochează zilele manual aici.
      </li>
    </ol>

    <h3>3.7. Cereri de rezervare</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Cereri</a>.</li>
      <li>Filtrează după status: în așteptare, confirmat, respins, propunere etc.</li>
      <li>
        Pentru o cerere nouă:
        <ul>
          <li><strong>Acceptă</strong> — oaspetele primește email de confirmare; zilele se blochează în calendar.</li>
          <li><strong>Respinge</strong> — oaspetele primește email că perioada nu poate fi confirmată.</li>
          <li><strong>Propune</strong> — trimiți alte date și/sau un preț, cu o notă; oaspetele e anunțat pe email.</li>
        </ul>
      </li>
      <li>Aceleași acțiuni apar și în emailul pe care îl primești la fiecare cerere nouă (pagina de decizie).</li>
      <li>Sistemul reține cine a decis (utilizatorul din panou).</li>
    </ol>

    <h3>3.8. Emailuri automate</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('email-templates.php')) ?>">Email</a>.</li>
      <li>Sus vezi dacă trimiterea SMTP e <em>Configurat</em> — fără asta, emailurile nu pleacă.</li>
      <li>Poți edita textele (RO/EN) pentru: cerere nouă (oaspete), notificare pentru tine, acceptat, respins, propunere.</li>
      <li>Folosește „Trimite email de test” ca să verifici că totul merge înainte să răspunzi la o cerere reală.</li>
    </ol>

    <h3>3.9. Utilizatori</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('users.php')) ?>">Utilizatori</a>.</li>
      <li>Adaugi persoane care pot intra în panou: user, parolă, nume, email, telefon.</li>
      <li>Poți dezactiva un cont vechi. Nu poți rămâne fără niciun admin activ.</li>
    </ol>

    <h3>3.10. Setări — imagine homepage + „În construcție”</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('settings.php')) ?>">Setări</a>.</li>
      <li>
        <strong>Imagine principală (homepage)</strong> — încarcă o poză nouă sau alege una din
        <code>media/</code>. Ea apare <em>prima</em> în hero-ul de pe pagina principală.
        Poți șterge selecția oricând ca să revii la caruselul sezonier.
      </li>
      <li>Dacă activezi poarta pe site-ul live, vizitatorii văd pagina „În construcție” în loc de site.</li>
      <li>
        Tu poți totuși vedea site-ul real deschizând
        <a href="<?= pcr_h($prodRoot . '/?site_preview=1') ?>" target="_blank" rel="noopener">previzualizarea</a>
        (trebuie să fii autentificat în panou).
      </li>
      <li>Site-ul de test nu e afectat de setarea „În construcție”.</li>
    </ol>
  </section>

  <!-- ========== TRANSLATIONS ========== -->
  <section class="panel" id="translations">
    <h2>4. Traduceri pe server (toate limbile)</h2>
    <p class="hint">
      Site-ul public e în <strong>10 limbi</strong>: română, engleză, italiană, maghiară, germană,
      franceză, chineză, bulgară, greacă, sârbă. Oaspetele le schimbă din bara de sus.
      Tu poți completa sau regenera aceste texte <em>direct pe server</em>, fără să aștepți un deploy tehnic.
    </p>

    <div class="docs-callout">
      <strong>Unde lucrezi</strong>
      <p>
        Panou →
        <a href="<?= pcr_h(pcr_admin_url('translations.php')) ?>">Traduceri</a>
        (adresa scurtă: <code><?= pcr_h($siteRoot . '/admin/translations') ?></code>).
      </p>
    </div>

    <h3>4.1. Ce vezi pe pagina Traduceri</h3>
    <ul class="docs-tips">
      <li><strong>Status limbi</strong> — câte texte are fiecare limbă; „complet” sau „lipsesc N” față de română.</li>
      <li><strong>Ultima modificare</strong> — când s-a salvat ultima oară fișierul acelei limbi pe server.</li>
      <li>Dacă apare un mesaj că folderul nu poate fi scris, anunță echipa tehnică (drepturi pe server).</li>
    </ul>

    <h3>4.2. Completează ce lipsește (butonul principal)</h3>
    <ol class="docs-steps">
      <li>Deschide <a href="<?= pcr_h(pcr_admin_url('translations.php')) ?>">Traduceri</a>.</li>
      <li>Apasă <strong>Completează traducerile lipsă pe server</strong> și confirmă.</li>
      <li>
        Sistemul ia textele din română / engleză și umple automat celelalte limbi
        (IT, HU, DE, FR, ZH, BG, EL, SR). Poate dura 1–2 minute.
      </li>
      <li>La final vezi un mesaj cu câte texte s-au actualizat (sau că totul era deja complet).</li>
      <li>
        Deschide
        <a href="<?= pcr_h($siteRoot . '/') ?>" target="_blank" rel="noopener">site-ul public</a>,
        schimbă limba din bara de sus și <strong>reîncarcă pagina</strong> ca să vezi textele noi.
      </li>
    </ol>

    <h3>4.3. Adaugă sau modifică un text nou</h3>
    <ol class="docs-steps">
      <li>Tot pe <a href="<?= pcr_h(pcr_admin_url('translations.php')) ?>">Traduceri</a>, jos la „Adaugă sau actualizează un text”.</li>
      <li>
        <strong>Cheie</strong> — un cod scurt, fără spații, de exemplu <code>locationTitle</code>
        (folosit intern pe site; dacă ești nesigur, cere cheia echipei tehnice).
      </li>
      <li><strong>Română</strong> — textul pe care îl vor vedea oaspeții în RO (obligatoriu).</li>
      <li><strong>Engleză</strong> — recomandat; dacă lași gol, se folosește româna ca sursă pentru celelalte limbi.</li>
      <li>Apasă <strong>Salvează și traduce</strong> — celelalte limbi se genereză automat.</li>
      <li>Reîncarcă site-ul public și verifică limba dorită.</li>
    </ol>

    <div class="docs-callout">
      <strong>Important</strong>
      <p>
        Nu e nevoie de un deploy ca să apară pe site: textele se citesc live de pe server.
        Un deploy ulterior din proiectul local <em>poate rescrie</em> aceste fișiere.
        Dacă ai schimbat multe pe server, spune echipei tehnice să le preia în proiect, ca să nu se piardă.
      </p>
    </div>

    <h3>4.4. Verificare rapidă</h3>
    <ul class="docs-tips">
      <li>Schimbă limba pe site (bara de sus) — meniul, butoanele și mesajele trebuie să se schimbe.</li>
      <li>Dacă vezi încă text vechi: reîncarcă pagina (sau închide tab-ul și redeschide).</li>
      <li>
        Poți deschide fișierul românesc pe server:
        <a href="<?= pcr_h($siteRoot . '/i18n/ro.json') ?>" target="_blank" rel="noopener"><?= pcr_h($siteRoot . '/i18n/ro.json') ?></a>
        (e pentru verificare tehnică; nu e nevoie să îl editezi de mână).
      </li>
    </ul>
  </section>

  <!-- ========== FLOW ========== -->
  <section class="panel" id="flow">
    <h2>5. Cum merge o rezervare, de la început până la final</h2>
    <ol class="docs-steps docs-steps--flow">
      <li>
        <strong>Oaspetele</strong> se uită pe calendar, alege perioada și trimite cererea din
        <a href="<?= pcr_h($siteRoot . '/#booking') ?>" target="_blank" rel="noopener">Rezervare</a>.
      </li>
      <li>
        <strong>Site-ul</strong> salvează cererea ca „în așteptare”, îi trimite oaspetelui un email de primire
        și ție un email cu detaliile + butoane de răspuns.
      </li>
      <li>
        <strong>Tu</strong> deschizi
        <a href="<?= pcr_h(pcr_admin_url('reservations.php')) ?>">Cereri</a>
        (sau linkul din email) și alegi Acceptă, Respinge sau Propune.
      </li>
      <li>
        <strong>Oaspetele</strong> primește automat emailul cu răspunsul tău.
        Dacă ai acceptat, zilele apar ocupate pe calendarul public.
      </li>
      <li>
        Pentru rezervări făcute pe telefon / WhatsApp (fără formular),
        blochează zilele manual în
        <a href="<?= pcr_h(pcr_admin_url('calendar.php')) ?>">Calendar</a>
        ca să nu apară libere pe site.
      </li>
    </ol>
  </section>

  <!-- ========== HELP ========== -->
  <section class="panel" id="help">
    <h2>6. Întrebări frecvente &amp; probleme</h2>
    <ul class="docs-tips">
      <li>
        <strong>Nu se deschide site-ul de test.</strong>
        Folosește adresa cu <em>?test=true</em>:
        <a href="<?= pcr_h($testRoot . '/?test=true') ?>" target="_blank" rel="noopener"><?= pcr_h($testRoot . '/?test=true') ?></a>.
      </li>
      <li>
        <strong>Pe live văd doar „În construcție”.</strong>
        Verifică
        <a href="<?= pcr_h(pcr_admin_url('settings.php')) ?>">Setări</a>
        sau deschide
        <a href="<?= pcr_h($prodRoot . '/?site_preview=1') ?>" target="_blank" rel="noopener">previzualizarea</a>
        fiind logat în panou.
      </li>
      <li>
        <strong>Calendarul public nu arată o rezervare.</strong>
        Reîncarcă pagina (sau apasă reîmprospătare pe calendar).
        La acceptarea din panou, zilele se blochează automat; pentru rezervări din afara site-ului, adaugă blocarea manual.
      </li>
      <li>
        <strong>Emailurile nu pleacă / apare eroare la Acceptă sau Respinge.</strong>
        Mergi la
        <a href="<?= pcr_h(pcr_admin_url('email-templates.php')) ?>">Email</a>
        — statusul trebuie să fie „Configurat”. Trimite un email de test.
        Dacă parola s-a schimbat, actualizează-o local în fișierul de configurare mail și cere un nou deploy.
      </li>
      <li>
        <strong>Pozele nu apar pe telefon.</strong>
        Verifică în
        <a href="<?= pcr_h(pcr_admin_url('photos.php')) ?>">Fotografii</a>
        că imaginile sunt încărcate pe cabana corectă și că apar pe pagina publică a cabanei pe calculator.
      </li>
      <li>
        <strong>Am schimbat ceva pe test, dar pe live e vechi.</strong>
        Test și live sunt publicări separate. După ce ești mulțumit pe test, trebuie publicat și pe live.
      </li>
      <li>
        <strong>Texte noi pe site în toate limbile.</strong>
        Vezi ghidul
        <a href="#translations">Traduceri pe server</a>
        sau deschide direct
        <a href="<?= pcr_h(pcr_admin_url('translations.php')) ?>">Traduceri</a>:
        „Completează traducerile lipsă” sau adaugă un text (RO + EN) → Salvează și traduce → reîncarcă site-ul.
      </li>
      <li>
        <strong>Am tradus pe server, dar pe site e vechi.</strong>
        Reîncarcă pagina publică. Dacă tot e vechi, verifică pe
        <a href="<?= pcr_h(pcr_admin_url('translations.php')) ?>">Traduceri</a>
        că limba arată „complet” și că data modificării s-a actualizat.
      </li>
    </ul>

    <div class="docs-callout" style="margin-top:1.25rem">
      <strong>Când ceri ajutor</strong>
      <p>
        Notează: ești pe test sau pe live, ce pagină ai deschis, ce buton ai apăsat
        și mesajul exact de pe ecran (sau o captură). Asta scurtează foarte mult rezolvarea.
      </p>
    </div>
  </section>
</div>
<?php pcr_admin_footer(); ?>
