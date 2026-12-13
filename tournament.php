<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/turnyrai.php';
require __DIR__ . '/includes/tvarkarastis.php';

$u = require_login();
$id = (int)($_GET['id'] ?? 0);
$t = turnyras_pagal_id($id);
if (!$t) { http_response_code(404); exit('Turnyras nerastas.'); }

$self = 'tournament.php?id=' . $id;
$yraOrg = $u['tipas'] === 'organizatorius' && (int)$t['organizatoriaus_ID'] === (int)$u['vartotojo_ID'];
$klaidos = [];


function kitas_turnyras(int $komandaId, int $turnyroId): ?string
{
    $q = db()->prepare(
        "SELECT t.pavadinimas FROM Registracijos r JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
         WHERE r.komandos_ID = ? AND r.turnyro_ID <> ?
           AND r.busena IN ('laukiama','patvirtinta') AND t.busena IN ('registracija','vyksta')
         LIMIT 1"
    );
    $q->execute([$komandaId, $turnyroId]);
    $r = $q->fetchColumn();
    return $r === false ? null : (string)$r;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = (string)($_POST['veiksmas'] ?? '');
    $pdo = db();


    if ($v === 'registruoti' && $u['tipas'] === 'zaidejas') {
        $kid = (int)($_POST['komandos_ID'] ?? 0);
        $q = $pdo->prepare('SELECT pavadinimas FROM Komandos WHERE komandos_ID = ? AND kapitono_ID = ?');
        $q->execute([$kid, $u['vartotojo_ID']]);
        $kom = $q->fetch();
        if (!$kom) {
            $klaidos[] = 'Komandą registruoti gali tik jos kapitonas.';
        } elseif ($t['busena'] !== 'registracija') {
            $klaidos[] = 'Šiam turnyrui registracija nebevyksta.';
        } else {
            $q = $pdo->prepare("SELECT 1 FROM Registracijos WHERE komandos_ID = ? AND turnyro_ID = ? AND busena IN ('laukiama','patvirtinta')");
            $q->execute([$kid, $id]);
            if ($q->fetch()) {
                $klaidos[] = 'Ši komanda jau užregistruota šiame turnyre.';
            } elseif (($kitas = kitas_turnyras($kid, $id)) !== null) {
                $klaidos[] = 'Komanda jau registruota kitame turnyre („' . $kitas . '“). Vienu metu galima dalyvauti tik viename.';
            } elseif (($konf = nariu_konfliktas($pdo, $kid, $id)) !== null) {
                $klaidos[] = $konf;
            } else {
                $pdo->prepare("INSERT INTO Registracijos (komandos_ID, turnyro_ID, busena, priezastis, data) VALUES (?, ?, 'laukiama', NULL, NOW())")
                    ->execute([$kid, $id]);
                flash('ok', 'Komanda „' . $kom['pavadinimas'] . '“ užregistruota. Laukite organizatoriaus patvirtinimo.');
                redirect($self);
            }
        }


    } elseif (in_array($v, ['patvirtinti', 'atmesti'], true) && $yraOrg) {
        $rid = (int)($_POST['registracijos_ID'] ?? 0);
        $pr  = mb_substr(trim((string)($_POST['priezastis'] ?? '')), 0, 255);
        try {
            $pdo->beginTransaction();
            $pdo->prepare('SELECT turnyro_ID FROM Turnyrai WHERE turnyro_ID = ? FOR UPDATE')->execute([$id]);
            $q = $pdo->prepare("SELECT registracijos_ID FROM Registracijos WHERE registracijos_ID = ? AND turnyro_ID = ? AND busena = 'laukiama'");
            $q->execute([$rid, $id]);
            if (!$q->fetch()) {
                $klaidos[] = 'Paraiška nerasta arba jau išnagrinėta.';
                $pdo->rollBack();
            } elseif ($t['busena'] !== 'registracija') {
                $klaidos[] = 'Turnyras nebeprima registracijų.';
                $pdo->rollBack();
            } elseif ($v === 'patvirtinti') {
                $q = $pdo->prepare("SELECT komandos_ID FROM Registracijos WHERE registracijos_ID = ?");
                $q->execute([$rid]);
                $konf = nariu_konfliktas($pdo, (int)$q->fetchColumn(), $id, ['patvirtinta']);
                $q = $pdo->prepare("SELECT COUNT(*) FROM Registracijos WHERE turnyro_ID = ? AND busena = 'patvirtinta'");
                $q->execute([$id]);
                if ($konf !== null) {
                    $klaidos[] = $konf;
                    $pdo->rollBack();
                } elseif ((int)$q->fetchColumn() >= (int)$t['maks_komandu']) {
                    $klaidos[] = 'Pasiektas maksimalus komandų skaičius (' . (int)$t['maks_komandu'] . ').';
                    $pdo->rollBack();
                } else {
                    $pdo->prepare("UPDATE Registracijos SET busena = 'patvirtinta', priezastis = NULL WHERE registracijos_ID = ?")->execute([$rid]);
                    $pdo->commit();
                    flash('ok', 'Komanda patvirtinta.');
                    redirect($self);
                }
            } else {
                $pdo->prepare("UPDATE Registracijos SET busena = 'atmesta', priezastis = ? WHERE registracijos_ID = ?")
                    ->execute([$pr !== '' ? $pr : null, $rid]);
                $pdo->commit();
                flash('ok', 'Paraiška atmesta.');
                redirect($self);
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $klaidos[] = 'Nepavyko įvykdyti veiksmo. Bandykite dar kartą.';
        }

    } elseif ($v === 'pasalinti' && $yraOrg) {
        $rid = (int)($_POST['registracijos_ID'] ?? 0);
        $pr  = mb_substr(trim((string)($_POST['priezastis'] ?? '')), 0, 255);
        $q = $pdo->prepare("SELECT komandos_ID FROM Registracijos WHERE registracijos_ID = ? AND turnyro_ID = ? AND busena IN ('laukiama','patvirtinta')");
        $q->execute([$rid, $id]);
        $reg = $q->fetch();
        if (!$reg) {
            $klaidos[] = 'Registracija nerasta.';
        } else {
            $q = $pdo->prepare('SELECT COUNT(*) FROM Rungtynes WHERE turnyro_ID = ? AND (komanda1_ID = ? OR komanda2_ID = ?)');
            $q->execute([$id, $reg['komandos_ID'], $reg['komandos_ID']]);
            if ((int)$q->fetchColumn() > 0) {
                $klaidos[] = 'Komanda jau turi suplanuotų rungtynių. Pirma sutvarkykite tvarkaraštį.';
            } else {
                $pdo->prepare("UPDATE Registracijos SET busena = 'pasalinta', priezastis = ? WHERE registracijos_ID = ?")
                    ->execute([$pr !== '' ? $pr : null, $rid]);
                flash('ok', 'Komanda pašalinta iš turnyro.');
                redirect($self);
            }
        }


    } elseif ($v === 'atsaukti_turnyra' && $yraOrg) {
        if (!in_array($t['busena'], ['registracija', 'vyksta'], true)) {
            $klaidos[] = 'Šio turnyro atšaukti nebegalima.';
        } else {
            $pdo->prepare("UPDATE Turnyrai SET busena = 'atsauktas' WHERE turnyro_ID = ? AND organizatoriaus_ID = ?")
                ->execute([$id, $u['vartotojo_ID']]);
          
            $pdo->prepare("UPDATE Registracijos SET busena = 'atmesta', priezastis = 'Turnyras atšauktas' WHERE turnyro_ID = ? AND busena = 'laukiama'")
                ->execute([$id]);
            flash('ok', 'Turnyras atšauktas.');
            redirect($self);
        }

   
    } elseif ($v === 'sudaryti' && $yraOrg) {
        $data  = trim((string)($_POST['pirma_data'] ?? ''));
        $laikas = trim((string)($_POST['pradzia'] ?? ''));
        $perD  = (int)($_POST['per_diena'] ?? 0);
        $interv = (int)($_POST['intervalas'] ?? 0);
        $minutes = null;
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $laikas, $m)) {
            $minutes = (int)$m[1] * 60 + (int)$m[2];
        }
        if (!teisinga_data($data) || $data < $t['pradzios_data'] || $data > $t['pabaigos_data']) {
            $klaidos[] = 'Pirmųjų rungtynių data turi būti turnyro datų ribose.';
        }
        if ($minutes === null) $klaidos[] = 'Neteisingas dienos pradžios laikas.';
        if ($perD < 1 || $perD > 20) $klaidos[] = 'Rungtynių per dieną: 1–20.';
        if ($interv < 15 || $interv > 600) $klaidos[] = 'Intervalas tarp rungtynių: 15–600 min.';
        if (!$klaidos && $minutes + ($perD - 1) * $interv > 1439) {
            $klaidos[] = 'Dienos rungtynės netelpa iki vidurnakčio. Sumažinkite jų skaičių ar intervalą.';
        }
        if (!$klaidos) {
            try {
                $pdo->beginTransaction();
                $q = $pdo->prepare('SELECT busena FROM Turnyrai WHERE turnyro_ID = ? FOR UPDATE');
                $q->execute([$id]);
                $dabar = $q->fetchColumn();
                $q = $pdo->prepare("SELECT komandos_ID FROM Registracijos WHERE turnyro_ID = ? AND busena = 'patvirtinta' ORDER BY registracijos_ID");
                $q->execute([$id]);
                $ids = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
                $q = $pdo->prepare('SELECT COUNT(*) FROM Rungtynes WHERE turnyro_ID = ?');
                $q->execute([$id]);
                $jau = (int)$q->fetchColumn();

                if ($dabar !== 'registracija' || $jau > 0) {
                    $klaidos[] = 'Tvarkaraštis jau sudarytas arba turnyras nebeatviras.';
                    $pdo->rollBack();
                } elseif (count($ids) < 2) {
                    $klaidos[] = 'Reikia bent 2 patvirtintų komandų.';
                    $pdo->rollBack();
                } else {
                    $poros = round_robin_poros($ids);
                    $laikai = tvarkarascio_laikai(count($poros), $data, $laikas, $perD, $interv);
                    $paskutine = substr(end($laikai), 0, 10);
                    if ($paskutine > $t['pabaigos_data']) {
                        $klaidos[] = 'Tvarkaraštis netelpa į turnyro datas (paskutinės rungtynės būtų ' . $paskutine
                            . ', o turnyras baigiasi ' . $t['pabaigos_data'] . '). Padidinkite rungtynių per dieną skaičių arba pradėkite anksčiau.';
                        $pdo->rollBack();
                    } else {
                        $ins = $pdo->prepare("INSERT INTO Rungtynes (turnyro_ID, komanda1_ID, komanda2_ID, laikas, vieta, busena) VALUES (?, ?, ?, ?, 'Online', 'suplanuotos')");
                        foreach ($poros as $i => [$a, $b]) {
                            $ins->execute([$id, $a, $b, $laikai[$i]]);
                        }
                        
                        $pdo->prepare("UPDATE Registracijos SET busena = 'atmesta', priezastis = 'Registracija uždaryta' WHERE turnyro_ID = ? AND busena = 'laukiama'")->execute([$id]);
                        $pdo->prepare("UPDATE Turnyrai SET busena = 'vyksta' WHERE turnyro_ID = ?")->execute([$id]);
                        $pdo->commit();
                        flash('ok', 'Tvarkaraštis sudarytas: ' . count($poros) . ' rungtynių. Turnyras prasidėjo.');
                        redirect($self);
                    }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $klaidos[] = 'Nepavyko sudaryti tvarkaraščio. Bandykite dar kartą.';
            }
        }

    } elseif ($v === 'redaguoti_rungtynes' && $yraOrg) {
        $rid   = (int)($_POST['rungtynes_ID'] ?? 0);
        $vieta = mb_substr(trim((string)($_POST['vieta'] ?? '')), 0, 100);
        $d = DateTime::createFromFormat('!Y-m-d\TH:i', (string)($_POST['laikas'] ?? ''));
        $q = $pdo->prepare('SELECT busena FROM Rungtynes WHERE rungtynes_ID = ? AND turnyro_ID = ?');
        $q->execute([$rid, $id]);
        $rb = $q->fetchColumn();
        if ($rb === false) {
            $klaidos[] = 'Rungtynės nerastos.';
        } elseif ($t['busena'] !== 'vyksta' || $rb !== 'suplanuotos') {
            $klaidos[] = 'Keisti galima tik dar nesužaistas rungtynes vykstančiame turnyre.';
        } elseif (!$d || $d->format('Y-m-d') < $t['pradzios_data'] || $d->format('Y-m-d') > $t['pabaigos_data']) {
            $klaidos[] = 'Rungtynių laikas turi būti turnyro datų ribose.';
        } else {
            $pdo->prepare('UPDATE Rungtynes SET laikas = ?, vieta = ? WHERE rungtynes_ID = ? AND turnyro_ID = ?')
                ->execute([$d->format('Y-m-d H:i:s'), $vieta !== '' ? $vieta : null, $rid, $id]);
            flash('ok', 'Rungtynės atnaujintos.');
            redirect($self);
        }
    } else {
        $klaidos[] = 'Veiksmas neleidžiamas.';
    }
    $t = turnyras_pagal_id($id); 
}


$st = db()->prepare(
    'SELECT r.registracijos_ID, r.busena, r.priezastis, r.data, k.komandos_ID, k.pavadinimas,
            CONCAT(c.vardas, " ", c.pavarde) AS kapitonas
     FROM Registracijos r
     JOIN Komandos k ON k.komandos_ID = r.komandos_ID
     JOIN Vartotojai c ON c.vartotojo_ID = k.kapitono_ID
     WHERE r.turnyro_ID = ? ORDER BY r.data, r.registracijos_ID'
);
$st->execute([$id]);
$reg = $st->fetchAll();
$patvirtintos = array_values(array_filter($reg, fn($r) => $r['busena'] === 'patvirtinta'));
$laukiancios  = array_values(array_filter($reg, fn($r) => $r['busena'] === 'laukiama'));
$kitos        = array_values(array_filter($reg, fn($r) => in_array($r['busena'], ['atmesta', 'pasalinta'], true)));


$manoKomandos = [];
if ($u['tipas'] === 'zaidejas') {
    $q = db()->prepare('SELECT komandos_ID, pavadinimas FROM Komandos WHERE kapitono_ID = ? ORDER BY pavadinimas');
    $q->execute([$u['vartotojo_ID']]);
    foreach ($q->fetchAll() as $k) {
        $q2 = db()->prepare("SELECT busena FROM Registracijos WHERE komandos_ID = ? AND turnyro_ID = ? AND busena IN ('laukiama','patvirtinta') LIMIT 1");
        $q2->execute([$k['komandos_ID'], $id]);
        $b = $q2->fetchColumn();
        $k['siame'] = $b === false ? null : (string)$b;
        $k['kitas'] = $k['siame'] ? null : kitas_turnyras((int)$k['komandos_ID'], $id);
        $manoKomandos[] = $k;
    }
}


$rungtynes = [];
if (in_array($t['busena'], ['vyksta', 'baigtas', 'atsauktas'], true)) {
    $q = db()->prepare(
        'SELECT r.rungtynes_ID, r.komanda1_ID, r.komanda2_ID, r.laikas, r.vieta, r.busena,
                k1.pavadinimas AS p1, k2.pavadinimas AS p2, z.komanda1_taskai AS t1, z.komanda2_taskai AS t2
         FROM Rungtynes r
         JOIN Komandos k1 ON k1.komandos_ID = r.komanda1_ID
         JOIN Komandos k2 ON k2.komandos_ID = r.komanda2_ID
         LEFT JOIN Rezultatai z ON z.rezultato_ID =
              (SELECT MAX(z2.rezultato_ID) FROM Rezultatai z2 WHERE z2.rungtynes_ID = r.rungtynes_ID AND z2.patvirtintas = 1)
         WHERE r.turnyro_ID = ? ORDER BY r.laikas, r.rungtynes_ID'
    );
    $q->execute([$id]);
    $rungtynes = $q->fetchAll();
}
$komMap = [];
foreach ($patvirtintos as $r) { $komMap[(int)$r['komandos_ID']] = $r['pavadinimas']; }
$rez = [];
foreach ($rungtynes as $r) {
    if ($r['t1'] !== null) {
        $rez[] = ['k1' => (int)$r['komanda1_ID'], 'k2' => (int)$r['komanda2_ID'], 't1' => (int)$r['t1'], 't2' => (int)$r['t2']];
    }
}
$lentele = $rungtynes ? turnyro_lentele($komMap, $rez) : [];
$laisvos = array_filter($manoKomandos, fn($k) => !$k['siame'] && !$k['kitas']);

page_header($t['pavadinimas']);
?>
<a class="back" href="tournaments.php">&larr; Turnyrai</a>
<div class="page-head">
  <div>
    <h1><?= h($t['pavadinimas']) ?> <?= badge_turnyro($t['busena']) ?></h1>
    <p class="sub"><?= h($t['zaidimas']) ?> · <?= h($t['pradzios_data']) ?> – <?= h($t['pabaigos_data']) ?> · organizatorius: <?= h($t['organizatorius']) ?></p>
  </div>
  <?php if ($yraOrg): ?>
  <div class="toolbar">
    <?php if ($t['busena'] === 'registracija'): ?><a class="btn secondary" href="tournament_form.php?id=<?= $id ?>">Redaguoti</a><?php endif; ?>
    <?php if (in_array($t['busena'], ['registracija', 'vyksta'], true)): ?>
      <form method="post" class="inline" data-confirm="Tikrai atšaukti turnyrą?" data-danger>
        <?= csrf_field() ?><input type="hidden" name="veiksmas" value="atsaukti_turnyra">
        <button class="danger" type="submit">Atšaukti turnyrą</button>
      </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php foreach ($klaidos as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>

<div class="stats">
  <div class="stat"><b><?= count($patvirtintos) ?> / <?= (int)$t['maks_komandu'] ?></b><span>patvirtintos komandos</span></div>
  <div class="stat"><b><?= count($laukiancios) ?></b><span>laukia patvirtinimo</span></div>
  <div class="stat"><b><?= count($rungtynes) ?></b><span>rungtynių tvarkaraštyje</span></div>
</div>

<section data-tab="apzvalga" data-tab-label="Apžvalga">
  <div class="card">
    <h2>Turnyro informacija</h2>
    <table class="tbl" style="min-width:0">
      <tbody>
        <tr><th>Žaidimas</th><td><?= h($t['zaidimas']) ?></td></tr>
        <tr><th>Datos</th><td><?= h($t['pradzios_data']) ?> – <?= h($t['pabaigos_data']) ?></td></tr>
        <tr><th>Maks. komandų</th><td><?= (int)$t['maks_komandu'] ?></td></tr>
        <tr><th>Formatas</th><td>Visi su visais (taškai: 3 / 1 / 0)</td></tr>
        <tr><th>Organizatorius</th><td><?= h($t['organizatorius']) ?></td></tr>
        <tr><th>Būsena</th><td><?= badge_turnyro($t['busena']) ?></td></tr>
      </tbody>
    </table>
  </div>
<?php if ($u['tipas'] === 'zaidejas'): ?>
<div class="card">
  <h2>Registruoti komandą</h2>
  <?php if (!$manoKomandos): ?>
    <p class="sub">Registruoti gali tik komandos kapitonas. Pirma <a href="teams.php">sukurkite komandą</a>.</p>
  <?php elseif ($t['busena'] !== 'registracija'): ?>
    <p class="sub">Šiam turnyrui registracija nebevyksta.</p>
  <?php else: ?>
    <?php foreach ($manoKomandos as $k): ?>
      <?php if ($k['siame']): ?><div class="alert ok">„<?= h($k['pavadinimas']) ?>“: <?= $k['siame'] === 'patvirtinta' ? 'patvirtinta šiame turnyre.' : 'paraiška laukia patvirtinimo.' ?></div>
      <?php elseif ($k['kitas']): ?><div class="alert warn">„<?= h($k['pavadinimas']) ?>“ jau registruota kitame turnyre („<?= h($k['kitas']) ?>“).</div>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($laisvos): ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="veiksmas" value="registruoti">
      <label for="komandos_ID">Jūsų komanda</label>
      <select id="komandos_ID" name="komandos_ID">
        <?php foreach ($laisvos as $k): ?><option value="<?= (int)$k['komandos_ID'] ?>"><?= h($k['pavadinimas']) ?></option><?php endforeach; ?>
      </select>
      <button type="submit">Registruoti komandą</button>
    </form>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php endif; ?>
</section>

<section data-tab="dalyviai" data-tab-label="Dalyviai"<?= ($yraOrg && $laukiancios) ? ' data-tab-badge="' . count($laukiancios) . '" data-tab-default' : '' ?>>
<?php if ($yraOrg && $laukiancios): ?>
<div class="card">
  <h2>Laukia patvirtinimo</h2>
  <table class="tbl">
    <thead><tr><th>Komanda</th><th>Kapitonas</th><th>Paraiška</th><th>Veiksmas</th></tr></thead>
    <tbody>
    <?php foreach ($laukiancios as $r): ?>
      <tr>
        <td><?= h($r['pavadinimas']) ?></td><td><?= h($r['kapitonas']) ?></td><td><?= h($r['data']) ?></td>
        <td>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="registracijos_ID" value="<?= (int)$r['registracijos_ID'] ?>">
            <button class="small" name="veiksmas" value="patvirtinti" type="submit">Patvirtinti</button>
          </form>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="registracijos_ID" value="<?= (int)$r['registracijos_ID'] ?>">
            <input name="priezastis" placeholder="Priežastis (nebūtina)" maxlength="255" style="width:170px;padding:6px">
            <button class="small danger" name="veiksmas" value="atmesti" type="submit">Atmesti</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<div class="card">
  <h2>Dalyvaujančios komandos</h2>
  <?php if (!$patvirtintos): ?>
    <p class="sub">Patvirtintų komandų dar nėra.</p>
  <?php else: ?>
  <table class="tbl">
    <thead><tr><th>#</th><th>Komanda</th><th>Kapitonas</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($patvirtintos as $i => $r): ?>
      <tr>
        <td><?= $i + 1 ?></td><td><?= h($r['pavadinimas']) ?></td><td><?= h($r['kapitonas']) ?></td>
        <td>
          <?php if ($yraOrg && in_array($t['busena'], ['registracija', 'vyksta'], true)): ?>
          <form method="post" class="inline" data-confirm="Pašalinti komandą iš turnyro?" data-danger>
            <?= csrf_field() ?><input type="hidden" name="veiksmas" value="pasalinti">
            <input type="hidden" name="registracijos_ID" value="<?= (int)$r['registracijos_ID'] ?>">
            <input name="priezastis" placeholder="Priežastis" maxlength="255" style="width:150px;padding:6px">
            <button class="small danger" type="submit">Pašalinti</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php if ($yraOrg && $kitos): ?>
<div class="card">
  <h2>Atmestos / pašalintos</h2>
  <table class="tbl">
    <thead><tr><th>Komanda</th><th>Būsena</th><th>Priežastis</th></tr></thead>
    <tbody>
    <?php foreach ($kitos as $r): ?>
      <tr><td><?= h($r['pavadinimas']) ?></td><td><?= h(REG_BUSENOS[$r['busena']]) ?></td><td><?= h($r['priezastis'] ?? '–') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
</section>

<?php if ($rungtynes): ?>
<section data-tab="tvarkarastis" data-tab-label="Tvarkaraštis">
<div class="card">
  <h2>Rungtynių tvarkaraštis</h2>
  <table class="tbl">
    <thead><tr><th>Laikas</th><th>Rungtynės</th><th>Rezultatas</th><th>Vieta</th><th>Būsena</th><?php if ($yraOrg && $t['busena'] === 'vyksta'): ?><th>Keisti</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($rungtynes as $r): ?>
      <tr>
        <td><?= h(substr($r['laikas'], 0, 16)) ?></td>
        <td><?= h($r['p1']) ?> – <?= h($r['p2']) ?></td>
        <td><?= $r['t1'] !== null ? (int)$r['t1'] . ' : ' . (int)$r['t2'] : '–' ?></td>
        <td><?= h($r['vieta'] ?? '–') ?></td>
        <td><?= h(RUNGT_BUSENOS[$r['busena']] ?? $r['busena']) ?></td>
        <?php if ($yraOrg && $t['busena'] === 'vyksta'): ?>
        <td>
          <?php if ($r['busena'] === 'suplanuotos'): ?>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="veiksmas" value="redaguoti_rungtynes">
            <input type="hidden" name="rungtynes_ID" value="<?= (int)$r['rungtynes_ID'] ?>">
            <input type="datetime-local" name="laikas" value="<?= h(date('Y-m-d\TH:i', strtotime($r['laikas']))) ?>" style="width:190px;padding:6px" required>
            <input name="vieta" value="<?= h($r['vieta'] ?? '') ?>" maxlength="100" placeholder="Vieta" style="width:110px;padding:6px">
            <button class="small" type="submit">Išsaugoti</button>
          </form>
          <?php endif; ?>
        </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
</section>
<section data-tab="lentele" data-tab-label="Lentelė">
<div class="card" style="margin-top:20px">
  <h2>Turnyro lentelė</h2>
  <table class="tbl">
    <thead><tr><th>#</th><th>Komanda</th><th>Žaista</th><th>P</th><th>L</th><th>Pr</th><th>Įmuša–praleista</th><th>Taškai</th></tr></thead>
    <tbody>
    <?php foreach ($lentele as $i => $r): ?>
      <tr><td><?= $i + 1 ?></td><td><?= h($r['pavadinimas']) ?></td><td><?= $r['zaista'] ?></td><td><?= $r['p'] ?></td><td><?= $r['l'] ?></td><td><?= $r['pr'] ?></td>
          <td><?= $r['uzmusta'] ?>–<?= $r['praleista'] ?></td><td><strong><?= $r['taskai'] ?></strong></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="hint">Laimėjimas 3 t., lygiosios 1 t., pralaimėjimas 0 t. Skaičiuojami tik patvirtinti rezultatai.</p>
</div>
</section>
<?php endif; ?>

<?php if ($yraOrg && $t['busena'] === 'registracija' && count($patvirtintos) >= 2): ?>
<section data-tab="valdymas" data-tab-label="Valdymas">
<?php $n = count($patvirtintos); $kiek = $n * ($n - 1) / 2; ?>
<div class="card">
  <h2>Sudaryti tvarkaraštį</h2>
  <p class="sub">Visi su visais: <?= $n ?> komandų &rarr; <strong><?= (int)$kiek ?></strong> rungtynių. Sudarius tvarkaraštį registracija uždaroma, o nepatvirtintos paraiškos atmetamos.</p>
  <form method="post" data-confirm="Sudaryti tvarkaraštį ir pradėti turnyrą? Registracija bus uždaryta.">
    <?= csrf_field() ?><input type="hidden" name="veiksmas" value="sudaryti">
    <div class="row">
      <div><label for="pirma_data">Pirmųjų rungtynių data</label>
        <input id="pirma_data" name="pirma_data" type="date" value="<?= h($t['pradzios_data']) ?>" min="<?= h($t['pradzios_data']) ?>" max="<?= h($t['pabaigos_data']) ?>" required></div>
      <div><label for="pradzia">Dienos pradžia</label>
        <input id="pradzia" name="pradzia" type="time" value="18:00" required></div>
    </div>
    <div class="row">
      <div><label for="per_diena">Rungtynių per dieną</label>
        <input id="per_diena" name="per_diena" type="number" min="1" max="20" value="4" required></div>
      <div><label for="intervalas">Intervalas tarp rungtynių (min.)</label>
        <input id="intervalas" name="intervalas" type="number" min="15" max="600" value="60" required></div>
    </div>
    <button type="submit">Sudaryti tvarkaraštį ir pradėti turnyrą</button>
  </form>
</div>
</section>
<?php endif; ?>
<?php page_footer();
