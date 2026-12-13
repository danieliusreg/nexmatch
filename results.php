<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/logo.php';
require __DIR__ . '/includes/turnyrai.php';
require __DIR__ . '/includes/rezultatai.php';

$u = require_role('organizatorius');
$klaidos = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rid = (int)($_POST['rungtynes_ID'] ?? 0);
    $t1  = $_POST['komanda1_taskai'] ?? null;
    $t2  = $_POST['komanda2_taskai'] ?? null;

    if (!teisingi_taskai($t1) || !teisingi_taskai($t2)) {
        $klaidos[] = 'Taškai turi būti sveiki skaičiai nuo 0 iki 999.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare(
                "SELECT r.busena, r.turnyro_ID FROM Rungtynes r
                 JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
                 WHERE r.rungtynes_ID = ? AND t.organizatoriaus_ID = ? AND t.busena = 'vyksta' FOR UPDATE"
            );
            $q->execute([$rid, $u['vartotojo_ID']]);
            $r = $q->fetch();
            if (!$r) {
                $klaidos[] = 'Rungtynės nerastos arba nepriklauso jūsų vykstančiam turnyrui.';
                $pdo->rollBack();
            } elseif ($r['busena'] === 'baigtos') {
                $klaidos[] = 'Šių rungtynių rezultatas jau patvirtintas.';
                $pdo->rollBack();
            } else {
                $pdo->prepare('INSERT INTO Rezultatai (rungtynes_ID, komanda1_taskai, komanda2_taskai, patvirtintas) VALUES (?, ?, ?, 1)')
                    ->execute([$rid, (int)$t1, (int)$t2]);
                $pdo->prepare("UPDATE Rungtynes SET busena = 'baigtos' WHERE rungtynes_ID = ?")->execute([$rid]);

                // jei visos turnyro rungtynės baigtos – turnyras baigtas
                $q = $pdo->prepare("SELECT COUNT(*) FROM Rungtynes WHERE turnyro_ID = ? AND busena <> 'baigtos'");
                $q->execute([$r['turnyro_ID']]);
                $liko = (int)$q->fetchColumn();
                if ($liko === 0) {
                    $pdo->prepare("UPDATE Turnyrai SET busena = 'baigtas' WHERE turnyro_ID = ?")->execute([$r['turnyro_ID']]);
                }
                $pdo->commit();
                flash('ok', 'Rezultatas patvirtintas, turnyro lentelė atnaujinta.' . ($liko === 0 ? ' Visos rungtynės baigtos – turnyras užbaigtas.' : ''));
                redirect('results.php');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $klaidos[] = 'Nepavyko patvirtinti rezultato. Bandykite dar kartą.';
        }
    }
}

$st = db()->prepare(
    "SELECT r.rungtynes_ID, r.laikas, r.busena, t.turnyro_ID, t.pavadinimas AS turnyras,
            k1.komandos_ID AS id1, k1.pavadinimas AS p1, k2.komandos_ID AS id2, k2.pavadinimas AS p2
     FROM Rungtynes r
     JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
     JOIN Komandos k1 ON k1.komandos_ID = r.komanda1_ID
     JOIN Komandos k2 ON k2.komandos_ID = r.komanda2_ID
     WHERE t.organizatoriaus_ID = ? AND t.busena = 'vyksta' AND r.busena <> 'baigtos'
     ORDER BY FIELD(r.busena, 'nesutampa', 'laukiama_patvirtinimo', 'suplanuotos'), r.laikas, r.rungtynes_ID"
);
$st->execute([$u['vartotojo_ID']]);
$rungtynes = $st->fetchAll();

$stP = db()->prepare(
    'SELECT p.komandos_ID, p.komanda1_taskai, p.komanda2_taskai, p.irodymas, p.pateikimo_data, k.pavadinimas
     FROM Rezultatu_pateikimai p JOIN Komandos k ON k.komandos_ID = p.komandos_ID
     WHERE p.rungtynes_ID = ? ORDER BY p.pateikimo_data'
);

page_header('Rezultatai');
?>
<div class="card">
  <h1>Rezultatai</h1>
  <p class="sub">Nebaigtos rungtynės jūsų vykstančiuose turnyruose. Patvirtinkite rezultatą arba įveskite teisingą, jei komandų pateikti rezultatai nesutampa.</p>
  <?php foreach ($klaidos as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>

  <?php if (!$rungtynes): ?>
    <?= tuscia('Nėra rungtynių, laukiančių jūsų sprendimo.', null, '', 'check') ?>
  <?php endif; ?>

  <?php foreach ($rungtynes as $r):
      $stP->execute([$r['rungtynes_ID']]);
      $pateikimai = $stP->fetchAll();
 
      $pre1 = $pre2 = '';
      if ($pateikimai && $r['busena'] !== 'nesutampa') {
          $pre1 = (int)$pateikimai[0]['komanda1_taskai'];
          $pre2 = (int)$pateikimai[0]['komanda2_taskai'];
      }
  ?>
  <div class="tile" style="margin-top:14px">
    <h3><?= h($r['p1']) ?> – <?= h($r['p2']) ?></h3>
    <p><a href="tournament.php?id=<?= (int)$r['turnyro_ID'] ?>"><?= h($r['turnyras']) ?></a> · <?= h(substr($r['laikas'], 0, 16)) ?></p>
    <?= badge_rungtyniu($r['busena']) ?>

    <?php if ($pateikimai): ?>
      <table class="tbl">
        <thead><tr><th>Pateikė</th><th>Rezultatas</th><th>Įrodymas</th><th>Kada</th></tr></thead>
        <tbody>
        <?php foreach ($pateikimai as $p): ?>
          <tr><td><?= h($p['pavadinimas']) ?></td>
              <td><?= (int)$p['komanda1_taskai'] ?> : <?= (int)$p['komanda2_taskai'] ?></td>
              <td><?= irodymas_html($p['irodymas'] ?? null) ?></td>
              <td><?= h(substr($p['pateikimo_data'], 0, 16)) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (count($pateikimai) < 2): ?><p class="hint">Kita komanda rezultato dar nepateikė.</p><?php endif; ?>
    <?php else: ?>
      <p class="hint" style="margin-top:10px">Nei viena komanda rezultato dar nepateikė. Galite įvesti jį patys.</p>
    <?php endif; ?>

    <form method="post" style="margin-top:8px" data-confirm="Patvirtinti šį rezultatą? Po patvirtinimo jo pakeisti nebus galima.">
      <?= csrf_field() ?><input type="hidden" name="rungtynes_ID" value="<?= (int)$r['rungtynes_ID'] ?>">
      <div class="row">
        <div><label><?= h($r['p1']) ?> taškai</label>
          <input name="komanda1_taskai" type="number" min="0" max="999" value="<?= h((string)$pre1) ?>" required></div>
        <div><label><?= h($r['p2']) ?> taškai</label>
          <input name="komanda2_taskai" type="number" min="0" max="999" value="<?= h((string)$pre2) ?>" required></div>
      </div>
      <button type="submit"><?= $r['busena'] === 'nesutampa' ? 'Ištaisyti ir patvirtinti' : 'Patvirtinti rezultatą' ?></button>
    </form>
  </div>
  <?php endforeach; ?>
</div>
<?php page_footer();
