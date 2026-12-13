<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/turnyrai.php';

$u  = require_role('organizatorius');
$id = (int)($_GET['id'] ?? 0);
$redaguoja = $id > 0;
$in = ['pavadinimas' => '', 'zaidimas' => '', 'pradzios_data' => '', 'pabaigos_data' => '', 'maks_komandu' => '8'];

if ($redaguoja) {
    $t = turnyras_pagal_id($id);
    if (!$t) { http_response_code(404); exit('Turnyras nerastas.'); }
    if ((int)$t['organizatoriaus_ID'] !== (int)$u['vartotojo_ID']) {
        http_response_code(403); exit('Redaguoti galite tik savo turnyrus.');
    }
    if ($t['busena'] !== 'registracija') {
        flash('error', 'Turnyrą galima redaguoti tik kol renkama registracija.');
        redirect('tournament.php?id=' . $id);
    }
    foreach ($in as $k => $_) { $in[$k] = (string)$t[$k]; }
}

$klaidos = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($in as $k => $_) { $in[$k] = trim((string)($_POST[$k] ?? '')); }

    if (mb_strlen($in['pavadinimas']) < 3 || mb_strlen($in['pavadinimas']) > 100) $klaidos[] = 'Pavadinimas turi būti 3–100 simbolių.';
    if ($in['zaidimas'] === '' || mb_strlen($in['zaidimas']) > 100) $klaidos[] = 'Nurodykite žaidimą (iki 100 simbolių).';
    if (!teisinga_data($in['pradzios_data'])) $klaidos[] = 'Neteisinga pradžios data.';
    if (!teisinga_data($in['pabaigos_data'])) $klaidos[] = 'Neteisinga pabaigos data.';
    if (!$klaidos && $in['pabaigos_data'] < $in['pradzios_data']) $klaidos[] = 'Pabaigos data negali būti ankstesnė už pradžios datą.';
    if (!ctype_digit($in['maks_komandu']) || (int)$in['maks_komandu'] < 2 || (int)$in['maks_komandu'] > 64) {
        $klaidos[] = 'Maksimalus komandų skaičius turi būti nuo 2 iki 64.';
    }
    if (!$klaidos && $redaguoja) {
        $q = db()->prepare('SELECT COUNT(*) FROM Registracijos WHERE turnyro_ID = ? AND busena = "patvirtinta"');
        $q->execute([$id]);
        if ((int)$q->fetchColumn() > (int)$in['maks_komandu']) {
            $klaidos[] = 'Patvirtintų komandų jau daugiau nei nurodytas limitas.';
        }
    }

    if (!$klaidos) {
        if ($redaguoja) {
            db()->prepare(
                'UPDATE Turnyrai SET pavadinimas=?, zaidimas=?, pradzios_data=?, pabaigos_data=?, maks_komandu=?
                 WHERE turnyro_ID=? AND organizatoriaus_ID=? AND busena="registracija"'
            )->execute([$in['pavadinimas'], $in['zaidimas'], $in['pradzios_data'], $in['pabaigos_data'], (int)$in['maks_komandu'], $id, $u['vartotojo_ID']]);
            flash('ok', 'Turnyras atnaujintas.');
        } else {
            db()->prepare(
                'INSERT INTO Turnyrai (pavadinimas, zaidimas, pradzios_data, pabaigos_data, maks_komandu, busena, organizatoriaus_ID)
                 VALUES (?, ?, ?, ?, ?, "registracija", ?)'
            )->execute([$in['pavadinimas'], $in['zaidimas'], $in['pradzios_data'], $in['pabaigos_data'], (int)$in['maks_komandu'], $u['vartotojo_ID']]);
            $id = (int)db()->lastInsertId();
            flash('ok', 'Turnyras sukurtas. Komandos jau gali registruotis.');
        }
        redirect('tournament.php?id=' . $id);
    }
}

page_header($redaguoja ? 'Redaguoti turnyrą' : 'Naujas turnyras');
?>
<div class="card narrow">
  <h1><?= $redaguoja ? 'Redaguoti turnyrą' : 'Naujas turnyras' ?></h1>
  <p class="sub">Formatas: visi su visais (laimėjimas 3 t., lygiosios 1 t., pralaimėjimas 0 t.).</p>
  <?php foreach ($klaidos as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="pavadinimas">Pavadinimas</label>
    <input id="pavadinimas" name="pavadinimas" value="<?= h($in['pavadinimas']) ?>" maxlength="100" required>
    <label for="zaidimas">Žaidimas</label>
    <input id="zaidimas" name="zaidimas" value="<?= h($in['zaidimas']) ?>" maxlength="100" required>
    <div class="row">
      <div><label for="pradzios_data">Pradžios data</label>
        <input id="pradzios_data" name="pradzios_data" type="date" value="<?= h($in['pradzios_data']) ?>" required></div>
      <div><label for="pabaigos_data">Pabaigos data</label>
        <input id="pabaigos_data" name="pabaigos_data" type="date" value="<?= h($in['pabaigos_data']) ?>" required></div>
    </div>
    <label for="maks_komandu">Maksimalus komandų skaičius</label>
    <input id="maks_komandu" name="maks_komandu" type="number" min="2" max="64" value="<?= h($in['maks_komandu']) ?>" required>
    <button class="block" type="submit"><?= $redaguoja ? 'Išsaugoti' : 'Sukurti turnyrą' ?></button>
  </form>
  <p class="center"><a href="<?= $redaguoja ? 'tournament.php?id=' . $id : 'tournaments.php?mine=1' ?>">Atšaukti</a></p>
</div>
<?php page_footer();
