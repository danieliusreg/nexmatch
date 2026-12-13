<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/turnyrai.php';

$u = require_role('zaidejas');

$st = db()->prepare(
    'SELECT r.busena, r.priezastis, r.data, k.komandos_ID, k.pavadinimas AS komanda,
            t.turnyro_ID, t.pavadinimas AS turnyras, t.busena AS turnyro_busena
     FROM Registracijos r
     JOIN Komandos k ON k.komandos_ID = r.komandos_ID
     JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
     WHERE k.kapitono_ID = ?
     ORDER BY r.data DESC, r.registracijos_ID DESC'
);
$st->execute([$u['vartotojo_ID']]);
$reg = $st->fetchAll();

page_header('Mano registracijos');
?>
<div class="card">
  <h1>Mano registracijos</h1>
  <p class="sub">Jūsų vadovaujamų komandų paraiškos į turnyrus.</p>

  <?php if (!$reg): ?>
    <?= tuscia('Registracijų dar nėra. Užregistruokite komandą skiltyje „Turnyrai“.', 'tournaments.php', 'Atidaryti turnyrus', 'list') ?>
  <?php else: ?>
  <table class="tbl">
    <thead><tr><th>Komanda</th><th>Turnyras</th><th>Paraiška</th><th>Būsena</th><th>Pastaba</th></tr></thead>
    <tbody>
    <?php foreach ($reg as $r): ?>
      <tr>
        <td><?= h($r['komanda']) ?></td>
        <td><a href="tournament.php?id=<?= (int)$r['turnyro_ID'] ?>"><?= h($r['turnyras']) ?></a><br>
            <?= badge_turnyro($r['turnyro_busena']) ?></td>
        <td><?= h(substr($r['data'], 0, 16)) ?></td>
        <td><?= badge_reg($r['busena']) ?></td>
        <td><?= h($r['priezastis'] ?? '–') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php page_footer();
