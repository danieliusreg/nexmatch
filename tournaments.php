<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/turnyrai.php';

$u = require_login();
$mine = isset($_GET['mine']) && $u['tipas'] === 'organizatorius';

$q = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT t.turnyro_ID, t.pavadinimas, t.zaidimas, t.pradzios_data, t.pabaigos_data, t.maks_komandu, t.busena,
               CONCAT(o.vardas, " ", o.pavarde) AS organizatorius,
               (SELECT COUNT(*) FROM Registracijos r WHERE r.turnyro_ID = t.turnyro_ID AND r.busena = "patvirtinta") AS patvirtinta,
               (SELECT COUNT(*) FROM Registracijos r WHERE r.turnyro_ID = t.turnyro_ID AND r.busena = "laukiama") AS laukiama
        FROM Turnyrai t JOIN Vartotojai o ON o.vartotojo_ID = t.organizatoriaus_ID';
$args = [];
$salygos = [];
if ($mine) {
    $salygos[] = 't.organizatoriaus_ID = ?';
    $args[] = $u['vartotojo_ID'];
}
if ($q !== '') {
  
    $like = '%' . addcslashes($q, '\\%_') . '%';
    $salygos[] = '(t.pavadinimas LIKE ? OR t.zaidimas LIKE ?)';
    array_push($args, $like, $like);
}
if ($salygos) {
    $sql .= ' WHERE ' . implode(' AND ', $salygos);
}
$sql .= ' ORDER BY t.pradzios_data DESC, t.turnyro_ID DESC';
$st = db()->prepare($sql);
$st->execute($args);
$turnyrai = $st->fetchAll();

page_header($mine ? 'Mano turnyrai' : 'Turnyrai');
?>
<div class="card">
  <h1><?= $mine ? 'Mano turnyrai' : 'Turnyrai' ?></h1>
  <p class="sub"><?= $mine ? 'Jūsų organizuojami turnyrai.' : 'Visi NexMatch turnyrai.' ?></p>
  <form method="get" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;margin-bottom:10px">
    <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
    <div style="flex:1;min-width:220px"><label for="q">Paieška pagal pavadinimą arba žaidimą</label>
      <input id="q" name="q" value="<?= h($q) ?>" maxlength="100" placeholder="pvz., Counter-Strike"></div>
    <button type="submit" style="margin:0">Ieškoti</button>
    <?php if ($q !== ''): ?><a href="tournaments.php<?= $mine ? '?mine=1' : '' ?>" style="margin-bottom:12px">Išvalyti</a><?php endif; ?>
  </form>
  <?php if ($u['tipas'] === 'organizatorius'): ?>
    <p>
      <?php if ($mine): ?> <a href="tournaments.php">Rodyti visus turnyrus</a>
      <?php else: ?> <a href="tournaments.php?mine=1">Rodyti tik mano turnyrus</a><?php endif; ?>
    </p>
  <?php endif; ?>

  <?php if (!$turnyrai): ?>
    <?= $q !== '' ? tuscia('Pagal paiešką „' . $q . '“ turnyrų nerasta.', 'tournaments.php' . ($mine ? '?mine=1' : ''), 'Išvalyti paiešką', 'search')
        : ($u['tipas'] === 'organizatorius' ? tuscia('Turnyrų dar nėra.', 'tournament_form.php', 'Sukurti turnyrą', 'trophy') : tuscia('Turnyrų dar nėra.', null, '', 'trophy')) ?>
  <?php else: ?>
  <table class="tbl">
    <thead><tr><th>Turnyras</th><th>Žaidimas</th><th>Datos</th><th>Komandos</th><th>Būsena</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($turnyrai as $t): ?>
      <tr>
        <td><?= h($t['pavadinimas']) ?><br><span class="hint"><?= h($t['organizatorius']) ?></span></td>
        <td><?= h($t['zaidimas']) ?></td>
        <td><?= h($t['pradzios_data']) ?> – <?= h($t['pabaigos_data']) ?></td>
        <td><?= (int)$t['patvirtinta'] ?> / <?= (int)$t['maks_komandu'] ?>
          <?php if ($mine && (int)$t['laukiama'] > 0): ?><br><span class="tag">laukia: <?= (int)$t['laukiama'] ?></span><?php endif; ?></td>
        <td><?= badge_turnyro($t['busena']) ?></td>
        <td><a href="tournament.php?id=<?= (int)$t['turnyro_ID'] ?>">Peržiūrėti</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php page_footer();
