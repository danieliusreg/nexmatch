<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) {
    redirect('dashboard.php');
}

$klaidos = [];
$in = ['vardas' => '', 'pavarde' => '', 'el_pastas' => '', 'tipas' => 'zaidejas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['vardas', 'pavarde', 'el_pastas', 'tipas'] as $k) {
        $in[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $p1 = (string)($_POST['slaptazodis'] ?? '');
    $p2 = (string)($_POST['slaptazodis2'] ?? '');

    if ($in['vardas'] === '' || mb_strlen($in['vardas']) > 50)   $klaidos[] = 'Vardas privalomas (iki 50 simbolių).';
    if ($in['pavarde'] === '' || mb_strlen($in['pavarde']) > 50) $klaidos[] = 'Pavardė privaloma (iki 50 simbolių).';
    if (!filter_var($in['el_pastas'], FILTER_VALIDATE_EMAIL) || mb_strlen($in['el_pastas']) > 100) {
        $klaidos[] = 'Įveskite teisingą el. pašto adresą.';
    }
 
    if (!in_array($in['tipas'], ['zaidejas', 'organizatorius'], true)) {
        $klaidos[] = 'Pasirinkite paskyros tipą.';
    }
    if (strlen($p1) < 8 || !preg_match('/[A-Za-z]/', $p1) || !preg_match('/\d/', $p1)) {
        $klaidos[] = 'Slaptažodis turi būti bent 8 simbolių ir turėti raidžių bei skaičių.';
    }
    if ($p1 !== $p2) $klaidos[] = 'Slaptažodžiai nesutampa.';
    if (empty($_POST['sutinku'])) $klaidos[] = 'Turite sutikti su naudojimo taisyklėmis ir privatumo politika.';

    if (!$klaidos) {
        $st = db()->prepare('SELECT 1 FROM Vartotojai WHERE el_pastas = ?');
        $st->execute([$in['el_pastas']]);
        if ($st->fetch()) {
            $klaidos[] = 'Vartotojas su tokiu el. paštu jau egzistuoja.';
        }
    }

    if (!$klaidos) {
        try {
            db()->prepare(
                'INSERT INTO Vartotojai
                   (vardas, pavarde, el_pastas, slaptazodis, tipas, aktyvus, nesek_bandymai, blokuota_iki, registracijos_data)
                 VALUES (?, ?, ?, ?, ?, 1, 0, NULL, NOW())'
            )->execute([
                $in['vardas'], $in['pavarde'], $in['el_pastas'],
                password_hash($p1, PASSWORD_DEFAULT), $in['tipas'],
            ]);
            flash('ok', 'Registracija sėkminga. Dabar galite prisijungti.');
            redirect('login.php');
        } catch (PDOException $e) {
            
            $klaidos[] = ($e->getCode() === '23000')
                ? 'Vartotojas su tokiu el. paštu jau egzistuoja.'
                : 'Nepavyko sukurti paskyros. Bandykite dar kartą.';
        }
    }
}

page_header('Registracija');
?>
<div class="card narrow">
  <h1>Registracija</h1>
  <p class="sub">Sukurkite NexMatch paskyrą.</p>
  <?php foreach ($klaidos as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <div class="row">
      <div><label for="vardas">Vardas</label>
        <input id="vardas" name="vardas" value="<?= h($in['vardas']) ?>" maxlength="50" required></div>
      <div><label for="pavarde">Pavardė</label>
        <input id="pavarde" name="pavarde" value="<?= h($in['pavarde']) ?>" maxlength="50" required></div>
    </div>
    <label for="el_pastas">El. paštas</label>
    <input id="el_pastas" name="el_pastas" type="email" value="<?= h($in['el_pastas']) ?>" maxlength="100" required>
    <label for="tipas">Aš esu</label>
    <select id="tipas" name="tipas">
      <option value="zaidejas" <?= $in['tipas'] === 'zaidejas' ? 'selected' : '' ?>>Žaidėjas</option>
      <option value="organizatorius" <?= $in['tipas'] === 'organizatorius' ? 'selected' : '' ?>>Turnyro organizatorius</option>
    </select>
    <label for="slaptazodis">Slaptažodis</label>
    <input id="slaptazodis" name="slaptazodis" type="password" required>
    <div class="hint">Bent 8 simboliai, raidės ir skaičiai.</div>
    <label for="slaptazodis2">Pakartokite slaptažodį</label>
    <input id="slaptazodis2" name="slaptazodis2" type="password" required>
    <label style="display:flex;gap:10px;align-items:flex-start;margin-top:18px;color:var(--text)">
      <input type="checkbox" name="sutinku" value="1" required style="width:auto;margin-top:4px" <?= !empty($_POST['sutinku']) ? 'checked' : '' ?>>
      <span>Sutinku su <a href="terms.php" target="_blank">naudojimo taisyklėmis</a> ir <a href="privacy.php" target="_blank">privatumo politika</a>.</span>
    </label>
    <button class="block" type="submit">Registruotis</button>
  </form>
  <p class="center">Jau turite paskyrą? <a href="login.php">Prisijunkite</a></p>
</div>
<?php page_footer();
