<?php


const IKONOS = [
    'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    'trophy'    => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
    'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'check'     => '<path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
    'list'      => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4M12 16h4M8 11h.01M8 16h.01"/>',
    'shield'    => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
    'bell'      => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    'plus'      => '<path d="M5 12h14M12 5v14"/>',
    'panel'     => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/>',
    'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
    'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
    'x'         => '<path d="M18 6 6 18M6 6l12 12"/>',
    'file'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
];

function ikona(string $n): string
{
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . (IKONOS[$n] ?? '') . '</svg>';
}

/** Būsenos ženkliukas. $tonas: ok | warn | err | info | tuščias (neutralus). */
function badge(string $tekstas, string $tonas = ''): string
{
    return '<span class="badge ' . h($tonas) . '">' . h($tekstas) . '</span>';
}

function badge_turnyro(string $b): string
{
    $t = ['registracija' => 'info', 'vyksta' => 'ok', 'baigtas' => '', 'atsauktas' => 'err'][$b] ?? '';
    return badge(TURNYRO_BUSENOS[$b] ?? $b, $t);
}

function badge_reg(string $b): string
{
    $t = ['laukiama' => 'warn', 'patvirtinta' => 'ok', 'atmesta' => 'err', 'pasalinta' => 'err'][$b] ?? '';
    return badge(REG_BUSENOS[$b] ?? $b, $t);
}

function badge_rungtyniu(string $b): string
{
    $t = ['baigtos' => 'ok', 'laukiama_patvirtinimo' => 'warn', 'nesutampa' => 'err'][$b] ?? '';
    return badge(RUNGT_BUSENOS[$b] ?? $b, $t);
}

/** Tuščios būsenos blokas: paaiškinimas ir (nebūtinas) veiksmas. */
function tuscia(string $tekstas, ?string $nuoroda = null, string $mygtukas = '', string $ikona = 'file'): string
{
    $s = '<div class="empty">' . ikona($ikona) . '<p>' . h($tekstas) . '</p>';
    if ($nuoroda) {
        $s .= '<a class="btn" href="' . h($nuoroda) . '">' . h($mygtukas) . '</a>';
    }
    return $s . '</div>';
}

/** Kairės navigacijos punktai pagal vaidmenį: [nuoroda, pavadinimas, ikona, puslapiai, mine|null] */
function nav_punktai(array $u): array
{
    $turn = ['tournaments.php', 'tournament.php', 'tournament_form.php'];
    switch ($u['tipas']) {
        case 'organizatorius':
            return [
                ['dashboard.php', 'Apžvalga', 'dashboard', ['dashboard.php'], null],
                ['tournaments.php?mine=1', 'Mano turnyrai', 'trophy', $turn, true],
                ['tournaments.php', 'Visi turnyrai', 'list', $turn, false],
                ['results.php', 'Rezultatai', 'check', ['results.php'], null],
            ];
        case 'administratorius':
            return [
                ['dashboard.php', 'Apžvalga', 'dashboard', ['dashboard.php'], null],
                ['tournaments.php', 'Turnyrai', 'trophy', $turn, null],
                ['users.php', 'Vartotojai', 'shield', ['users.php'], null],
            ];
        default:
            return [
                ['dashboard.php', 'Apžvalga', 'dashboard', ['dashboard.php'], null],
                ['tournaments.php', 'Turnyrai', 'trophy', $turn, null],
                ['teams.php', 'Komandos', 'users', ['teams.php', 'team.php'], null],
                ['matches.php', 'Rungtynės', 'calendar', ['matches.php'], null],
                ['registrations.php', 'Registracijos', 'list', ['registrations.php'], null],
            ];
    }
}

/**
 * Pranešimai ir laukiantys veiksmai (rodomi dešinėje juostoje ir apžvalgoje).
 * Grąžina [[tekstas, nuoroda, tonas], ...]. Klaida užklausoje niekada nenulaužia puslapio.
 */
function pranesimai(array $u): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $out = [];
    try {
        $pdo = db();
        $uid = (int)$u['vartotojo_ID'];
        if ($u['tipas'] === 'zaidejas') {
            $q = $pdo->prepare(
                "SELECT DISTINCT t.turnyro_ID, t.pavadinimas, k.pavadinimas AS komanda
                 FROM Komandu_nariai n
                 JOIN Registracijos r ON r.komandos_ID = n.komandos_ID AND (r.busena IN ('laukiama', 'patvirtinta') OR (r.busena = 'atmesta' AND r.priezastis = 'Turnyras atšauktas'))
                 JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID AND t.busena = 'atsauktas'
                 JOIN Komandos k ON k.komandos_ID = n.komandos_ID
                 WHERE n.vartotojo_ID = ? ORDER BY t.turnyro_ID DESC LIMIT 5"
            );
            $q->execute([$uid]);
            foreach ($q->fetchAll() as $a) {
                $out[] = ['Turnyras „' . $a['pavadinimas'] . '“ atšauktas (komanda „' . $a['komanda'] . '“).', 'tournament.php?id=' . (int)$a['turnyro_ID'], 'warn'];
            }
        } elseif ($u['tipas'] === 'organizatorius') {
            $q = $pdo->prepare(
                "SELECT t.turnyro_ID, t.pavadinimas, COUNT(*) AS kiek
                 FROM Registracijos r JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
                 WHERE t.organizatoriaus_ID = ? AND r.busena = 'laukiama' AND t.busena = 'registracija'
                 GROUP BY t.turnyro_ID, t.pavadinimas"
            );
            $q->execute([$uid]);
            foreach ($q->fetchAll() as $a) {
                $out[] = [(int)$a['kiek'] . ' paraiška(-os) laukia patvirtinimo: ' . $a['pavadinimas'], 'tournament.php?id=' . (int)$a['turnyro_ID'], 'warn'];
            }
            $q = $pdo->prepare(
                "SELECT COUNT(*) FROM Rungtynes r JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
                 WHERE t.organizatoriaus_ID = ? AND r.busena IN ('laukiama_patvirtinimo', 'nesutampa')"
            );
            $q->execute([$uid]);
            $k = (int)$q->fetchColumn();
            if ($k > 0) {
                $out[] = [$k . ' rungtynių rezultat' . ($k === 1 ? 'as' : 'ai') . ' laukia jūsų sprendimo', 'results.php', 'warn'];
            }
        }
    } catch (Throwable $e) {
        
    }
    return $cache = $out;
}

function page_header(string $title): void
{
    $u = current_user();
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    ?><!DOCTYPE html>
<html lang="lt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<title><?= h($title) ?> · NexMatch</title>
<link rel="icon" type="image/svg+xml" href="assets/logo-mark.svg">
<link rel="stylesheet" href="assets/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/style.css') ?>">
<script>(function(){try{var d=document.documentElement;if(localStorage.getItem('nm-side')==='1')d.classList.add('side-collapsed');if(innerWidth>1280&&localStorage.getItem('nm-rail')!=='0')d.classList.add('rail-on');}catch(e){}})();</script>
</head>
<body>
<?php if (!$u): ?>
<div class="auth">
  <a class="brand" href="index.php"><img class="mark" src="assets/logo-mark.svg" alt=""><span class="name">NexMatch</span></a>
  <div class="auth-links">
    <a href="login.php">Prisijungti</a>
    <a href="register.php">Registruotis</a>
  </div>
  <main class="content">
  <div class="toasts" role="status" aria-live="polite"><?= render_flash() ?></div>
<?php else:
    $nav = nav_punktai($u);
    $mine = !empty($_GET['mine']);
    $pr = pranesimai($u);
    $inic = mb_strtoupper(mb_substr($u['vardas'], 0, 1) . mb_substr($u['pavarde'], 0, 1));
    ?>
<div class="app">
  <aside class="side" aria-label="Pagrindinė navigacija">
    <a class="brand" href="dashboard.php"><img class="mark" src="assets/logo-mark.svg" alt=""><span class="lbl name">NexMatch</span></a>
    <nav class="nav">
      <?php foreach ($nav as [$href, $lbl, $ik, $psl, $m]):
          $on = in_array($script, $psl, true) && ($m === null || $m === $mine); ?>
        <a href="<?= h($href) ?>" class="<?= $on ? 'on' : '' ?>" title="<?= h($lbl) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= ikona($ik) ?><span class="lbl"><?= h($lbl) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <button type="button" class="iconbtn" data-toggle="side" title="Sutraukti / išskleisti juostą"><?= ikona('panel') ?><span class="lbl">Sutraukti</span></button>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar">
      <form class="search" method="get" action="tournaments.php" role="search">
        <?= ikona('search') ?>
        <input name="q" maxlength="100" placeholder="Ieškoti turnyrų ( / )" aria-label="Ieškoti turnyrų" data-search>
      </form>
      <div class="top-actions">
        <?php if ($u['tipas'] === 'organizatorius'): ?>
          <a class="btn" href="tournament_form.php"><?= ikona('plus') ?><span>Naujas turnyras</span></a>
        <?php elseif ($u['tipas'] === 'zaidejas'): ?>
          <a class="btn secondary" href="teams.php"><?= ikona('plus') ?><span>Nauja komanda</span></a>
        <?php endif; ?>
        <button type="button" class="iconbtn sq" data-toggle="rail" title="Pranešimai ir profilis" aria-label="Pranešimai ir profilis">
          <?= ikona('bell') ?><?php if ($pr): ?><span class="dot"><?= count($pr) ?></span><?php endif; ?>
        </button>
        <button type="button" class="iconbtn sq" data-toggle="rail" title="Profilis" aria-label="Profilis"><span class="avatar"><?= h($inic) ?></span></button>
      </div>
    </header>

    <main class="content">
    <div class="toasts" role="status" aria-live="polite"><?= render_flash() ?></div>
<?php endif;
}

function page_footer(): void
{
    $u = current_user();
    if (!$u): ?>
  </main>
  <div class="foot">NexMatch · Programų sistemų inžinerija · VILNIUS TECH</div>
</div>
<?php else:
    $pr = pranesimai($u);
    $inic = mb_strtoupper(mb_substr($u['vardas'], 0, 1) . mb_substr($u['pavarde'], 0, 1));
    ?>
    </main>
    <div class="foot">NexMatch · Programų sistemų inžinerija · VILNIUS TECH</div>
  </div>

  <aside class="rail" aria-label="Profilis ir pranešimai">
    <button type="button" class="iconbtn sq rail-close" data-toggle="rail" aria-label="Uždaryti"><?= ikona('x') ?></button>
    <div class="me">
      <span class="avatar"><?= h($inic) ?></span>
      <div><b><?= h($u['vardas'] . ' ' . $u['pavarde']) ?></b><span><?= h(VAIDMENYS[$u['tipas']] ?? $u['tipas']) ?></span><br><span><?= h($u['el_pastas']) ?></span></div>
    </div>
    <h4>Pranešimai</h4>
    <?php if ($pr): ?>
      <ul class="notes">
        <?php foreach ($pr as [$tekstas, $href, $tonas]): ?>
          <li><a class="<?= h($tonas) ?>" href="<?= h($href) ?>"><?= h($tekstas) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="hint">Naujų pranešimų nėra.</p>
    <?php endif; ?>
    <h4>Paskyra</h4>
    <div class="rail-links">
      <a href="profile.php"><?= ikona('user') ?>Mano profilis</a>
      <a href="terms.php"><?= ikona('file') ?>Naudojimo sąlygos</a>
      <a href="privacy.php"><?= ikona('file') ?>Privatumo politika</a>
      <form method="post" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit"><?= ikona('logout') ?>Atsijungti</button>
      </form>
    </div>
  </aside>
  <div class="backdrop" data-toggle="rail"></div>
</div>
<?php endif; ?>
<script src="assets/app.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/app.js') ?>" defer></script>
</body>
</html>
<?php
}
