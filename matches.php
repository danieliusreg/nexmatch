<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/turnyrai.php';
require __DIR__ . '/includes/rezultatai.php';
require __DIR__ . '/includes/logo.php';

$u = require_role('zaidejas');
$klaidos = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rid = (int)($_POST['rungtynes_ID'] ?? 0);
    $kid = (int)($_POST['komandos_ID'] ?? 0);
    $t1  = $_POST['komanda1_taskai'] ?? null;
    $t2  = $_POST['komanda2_taskai'] ?? null;

    $pdo = db();
    $q = $pdo->prepare(
        "SELECT r.rungtynes_ID, r.komanda1_ID, r.komanda2_ID, r.busena, t.busena AS turnyro_busena
         FROM Rungtynes r JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
         WHERE r.rungtynes_ID = ?"
    );
    $q->execute([$rid]);
    $r = $q->fetch();

    $q = $pdo->prepare('SELECT 1 FROM Komandos WHERE komandos_ID = ? AND kapitono_ID = ?');
    $q->execute([$kid, $u['vartotojo_ID']]);
    $kapitonas = (bool)$q->fetch();

    if (!$r || !$kapitonas || !in_array($kid, [(int)$r['komanda1_ID'], (int)$r['komanda2_ID']], true)) {
        $klaidos[] = 'Rezultatą gali pateikti tik šių rungtynių komandos kapitonas.';
    } elseif ($r['turnyro_busena'] !== 'vyksta' || $r['busena'] === 'baigtos') {
        $klaidos[] = 'Šių rungtynių rezultato pateikti nebegalima.';
    } elseif (!teisingi_taskai($t1) || !teisingi_taskai($t2)) {
        $klaidos[] = 'Taškai turi būti sveiki skaičiai nuo 0 iki 999.';
    } else {
        $tvarka = true;
        $klIr = null;
        $naujas = issaugoti_irodyma($_FILES['irodymas'] ?? [], $klIr);
        $q = $pdo->prepare('SELECT irodymas FROM Rezultatu_pateikimai WHERE rungtynes_ID = ? AND komandos_ID = ?');
        $q->execute([$rid, $kid]);
        $senas = $q->fetchColumn() ?: null;
        $ir = $naujas ?? $senas;
        if ($klIr) {
            $klaidos[] = $klIr;
        }
    }
    if (!$klaidos && !empty($tvarka)) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO Rezultatu_pateikimai (rungtynes_ID, komandos_ID, komanda1_taskai, komanda2_taskai, irodymas, pateikimo_data)
                 VALUES (?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE komanda1_taskai = VALUES(komanda1_taskai), komanda2_taskai = VALUES(komanda2_taskai),
                                         irodymas = VALUES(irodymas), pateikimo_data = NOW()'
            )->execute([$rid, $kid, (int)$t1, (int)$t2, $ir !== '' ? $ir : null]);
            $nauja = perskaiciuoti_busena($pdo, $rid);
            $pdo->commit();
            if ($naujas && $senas && $senas !== $naujas) { pasalinti_irodyma($senas); }
            flash('ok', $nauja === 'nesutampa'
                ? 'Rezultatas pateiktas, bet jis nesutampa su kitos komandos. Jį išspręs organizatorius.'
                : 'Rezultatas pateiktas. Laukiama organizatoriaus patvirtinimo.');
            redirect('matches.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            if (!empty($naujas)) { pasalinti_irodyma($naujas); }
            $klaidos[] = 'Nepavyko išsaugoti rezultato. Bandykite dar kartą.';
        }
    }
}

$st = db()->prepare(
    "SELECT r.rungtynes_ID, r.laikas, r.vieta, r.busena, r.komanda1_ID, r.komanda2_ID,
            t.turnyro_ID, t.pavadinimas AS turnyras,
            k1.pavadinimas AS p1, k2.pavadinimas AS p2, k1.kapitono_ID AS kap1, k2.kapitono_ID AS kap2,
            z.komanda1_taskai AS z1, z.komanda2_taskai AS z2
     FROM Rungtynes r
     JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
     JOIN Komandos k1 ON k1.komandos_ID = r.komanda1_ID
     JOIN Komandos k2 ON k2.komandos_ID = r.komanda2_ID
     LEFT JOIN Rezultatai z ON z.rezultato_ID =
          (SELECT MAX(z2.rezultato_ID) FROM Rezultatai z2 WHERE z2.rungtynes_ID = r.rungtynes_ID AND z2.patvirtintas = 1)
     WHERE t.busena = 'vyksta'
       AND (r.komanda1_ID IN (SELECT komandos_ID FROM Komandu_nariai WHERE vartotojo_ID = :u1)
         OR r.komanda2_ID IN (SELECT komandos_ID FROM Komandu_nariai WHERE vartotojo_ID = :u2))
     ORDER BY (r.busena = 'baigtos'), r.laikas, r.rungtynes_ID"
);
$st->execute([':u1' => $u['vartotojo_ID'], ':u2' => $u['vartotojo_ID']]);
$rungtynes = $st->fetchAll();

$stP = db()->prepare('SELECT komanda1_taskai, komanda2_taskai, irodymas FROM Rezultatu_pateikimai WHERE rungtynes_ID = ? AND komandos_ID = ?');

page_header('Mano rungtynės');
?>
<div class="card">
  <h1>Mano rungtynės</h1>
  <p class="sub">Rungtynės vykstančiuose turnyruose, kuriuose dalyvauja jūsų komandos. Rezultatą pateikia komandos kapitonas; galutinį rezultatą patvirtina organizatorius.</p>
  <?php foreach ($klaidos as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>

  <?php if (!$rungtynes): ?>
    <?= tuscia('Šiuo metu neturite rungtynių. Jos atsiranda, kai organizatorius sudaro turnyro tvarkaraštį.', 'tournaments.php', 'Peržiūrėti turnyrus', 'calendar') ?>
  <?php endif; ?>

  <?php foreach ($rungtynes as $r):
      $manoKom = null;
      if ((int)$r['kap1'] === (int)$u['vartotojo_ID']) $manoKom = (int)$r['komanda1_ID'];
      elseif ((int)$r['kap2'] === (int)$u['vartotojo_ID']) $manoKom = (int)$r['komanda2_ID'];
      $mano = null;
      if ($manoKom) { $stP->execute([$r['rungtynes_ID'], $manoKom]); $mano = $stP->fetch() ?: null; }
  ?>
  <div class="tile" style="margin-top:14px">
    <h3><?= h($r['p1']) ?> – <?= h($r['p2']) ?></h3>
    <p><?= h($r['turnyras']) ?> · <?= h(substr($r['laikas'], 0, 16)) ?> · <?= h($r['vieta'] ?? '–') ?></p>
    <?= badge_rungtyniu($r['busena']) ?>

    <?php if ($r['busena'] === 'baigtos'): ?>
      <p style="margin-top:10px"><strong>Galutinis rezultatas: <?= (int)$r['z1'] ?> : <?= (int)$r['z2'] ?></strong></p>
    <?php elseif ($manoKom): ?>
      <?php if ($mano): ?>
        <p style="margin-top:10px">Jūsų pateiktas rezultatas: <strong><?= (int)$mano['komanda1_taskai'] ?> : <?= (int)$mano['komanda2_taskai'] ?></strong> (galite pakeisti, kol organizatorius nepatvirtino).</p>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data" style="margin-top:8px">
        <?= csrf_field() ?>
        <input type="hidden" name="rungtynes_ID" value="<?= (int)$r['rungtynes_ID'] ?>">
        <input type="hidden" name="komandos_ID" value="<?= $manoKom ?>">
        <div class="row">
          <div><label><?= h($r['p1']) ?> taškai</label>
            <input name="komanda1_taskai" type="number" min="0" max="999" value="<?= $mano ? (int)$mano['komanda1_taskai'] : '' ?>" required></div>
          <div><label><?= h($r['p2']) ?> taškai</label>
            <input name="komanda2_taskai" type="number" min="0" max="999" value="<?= $mano ? (int)$mano['komanda2_taskai'] : '' ?>" required></div>
        </div>
        <label>Įrodymas: ekrano nuotrauka (PNG, JPG, WEBP, iki 3 MB, nebūtina)</label>
        <?php if (!empty($mano['irodymas'])): ?><p class="hint">Dabartinis įrodymas: <?= irodymas_html($mano['irodymas']) ?>. Pasirinkus naują failą, jis bus pakeistas.</p><?php endif; ?>
        <input name="irodymas" type="file" accept="image/png,image/jpeg,image/webp,image/gif">
        <button type="submit"><?= $mano ? 'Atnaujinti rezultatą' : 'Pateikti rezultatą' ?></button>
      </form>
    <?php else: ?>
      <p class="hint" style="margin-top:10px">Rezultatą pateikia komandos kapitonas.</p>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php page_footer();
