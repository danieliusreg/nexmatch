<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$u = require_login();

$stat = db()->query(
    "SELECT
       SUM(busena = 'registracija') AS registracija,
       SUM(busena = 'vyksta')       AS vyksta,
       COUNT(*)                     AS viso
     FROM Turnyrai"
)->fetch();


$uid = (int)$u['vartotojo_ID'];
$sql = "SELECT r.laikas, r.vieta, t.turnyro_ID, t.pavadinimas AS turnyras, k1.pavadinimas AS p1, k2.pavadinimas AS p2
        FROM Rungtynes r
        JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
        JOIN Komandos k1 ON k1.komandos_ID = r.komanda1_ID
        JOIN Komandos k2 ON k2.komandos_ID = r.komanda2_ID
        WHERE r.busena = 'suplanuotos'";
$args = [];
if ($u['tipas'] === 'zaidejas') {
    $sql .= " AND (k1.kapitono_ID = ? OR k2.kapitono_ID = ?
                OR r.komanda1_ID IN (SELECT komandos_ID FROM Komandu_nariai WHERE vartotojo_ID = ?)
                OR r.komanda2_ID IN (SELECT komandos_ID FROM Komandu_nariai WHERE vartotojo_ID = ?))";
    $args = [$uid, $uid, $uid, $uid];
} elseif ($u['tipas'] === 'organizatorius') {
    $sql .= ' AND t.organizatoriaus_ID = ?';
    $args = [$uid];
}
$sql .= ' ORDER BY r.laikas LIMIT 5';
$q = db()->prepare($sql);
$q->execute($args);
$artimiausios = $q->fetchAll();

$laukia = pranesimai($u);

page_header('Apžvalga');
?>
<h1>Sveiki, <?= h($u['vardas']) ?></h1>
<p class="sub"><?= h(VAIDMENYS[$u['tipas']] ?? $u['tipas']) ?></p>

<div class="stats">
  <div class="stat"><b><?= (int)$stat['registracija'] ?></b><span>renka registracijas</span></div>
  <div class="stat"><b><?= (int)$stat['vyksta'] ?></b><span>vyksta</span></div>
  <div class="stat"><b><?= (int)$stat['viso'] ?></b><span>turnyrų iš viso</span></div>
</div>

<div class="grid2">
  <div class="card">
    <h2>Kas laukia</h2>
    <?php if ($laukia): ?>
      <ul class="tasks">
        <?php foreach ($laukia as [$tekstas, $href, $tonas]): ?>
          <li><a href="<?= h($href) ?>"><span><?= h($tekstas) ?></span><?= badge($tonas === 'warn' ? 'Reikia dėmesio' : 'Info', $tonas) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <?= tuscia('Šiuo metu nieko nelaukia jūsų sprendimo.', null, '', 'check') ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Artimiausios rungtynės</h2>
    <?php if ($artimiausios): ?>
      <table class="tbl" style="min-width:0">
        <tbody>
        <?php foreach ($artimiausios as $r): ?>
          <tr>
            <td><?= h(substr($r['laikas'], 5, 11)) ?></td>
            <td><?= h($r['p1']) ?> – <?= h($r['p2']) ?><br><a class="hint" href="tournament.php?id=<?= (int)$r['turnyro_ID'] ?>#tvarkarastis"><?= h($r['turnyras']) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <?= tuscia('Suplanuotų rungtynių nėra.', 'tournaments.php', 'Peržiūrėti turnyrus', 'calendar') ?>
    <?php endif; ?>
  </div>
</div>
<?php page_footer();
