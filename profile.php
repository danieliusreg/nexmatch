<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/turnyrai.php';

$cu = require_login();
$id = (int)$cu['vartotojo_ID'];

$st = db()->prepare('SELECT vardas, pavarde, el_pastas, tipas, slaptazodis, registracijos_data FROM Vartotojai WHERE vartotojo_ID = ?');
$st->execute([$id]);
$p = $st->fetch();

$klaidosD = [];
$klaidosS = [];
$in = ['vardas' => $p['vardas'], 'pavarde' => $p['pavarde'], 'el_pastas' => $p['el_pastas']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = (string)($_POST['veiksmas'] ?? '');

    if ($v === 'duomenys') {
        foreach ($in as $k => $_) { $in[$k] = trim((string)($_POST[$k] ?? '')); }
        if ($in['vardas'] === '' || mb_strlen($in['vardas']) > 50)   $klaidosD[] = 'Vardas privalomas (iki 50 simbolių).';
        if ($in['pavarde'] === '' || mb_strlen($in['pavarde']) > 50) $klaidosD[] = 'Pavardė privaloma (iki 50 simbolių).';
        if (!filter_var($in['el_pastas'], FILTER_VALIDATE_EMAIL) || mb_strlen($in['el_pastas']) > 100) {
            $klaidosD[] = 'Įveskite teisingą el. pašto adresą.';
        }
        if (!$klaidosD) {
            $q = db()->prepare('SELECT 1 FROM Vartotojai WHERE el_pastas = ? AND vartotojo_ID <> ?');
            $q->execute([$in['el_pastas'], $id]);
            if ($q->fetch()) $klaidosD[] = 'Šis el. paštas jau naudojamas kitos paskyros.';
        }
        if (!$klaidosD) {
            try {
                db()->prepare('UPDATE Vartotojai SET vardas = ?, pavarde = ?, el_pastas = ? WHERE vartotojo_ID = ?')
                    ->execute([$in['vardas'], $in['pavarde'], $in['el_pastas'], $id]);
                flash('ok', 'Profilio duomenys išsaugoti.');
                redirect('profile.php');
            } catch (PDOException $e) {
                $klaidosD[] = ($e->getCode() === '23000') ? 'Šis el. paštas jau naudojamas.' : 'Nepavyko išsaugoti.';
            }
        }
    } elseif ($v === 'slaptazodis') {
        $dabar = (string)($_POST['dabartinis'] ?? '');
        $n1    = (string)($_POST['naujas'] ?? '');
        $n2    = (string)($_POST['naujas2'] ?? '');
        if (!password_verify($dabar, $p['slaptazodis'])) {
            $klaidosS[] = 'Dabartinis slaptažodis neteisingas.';
        } elseif (strlen($n1) < 8 || !preg_match('/[A-Za-z]/', $n1) || !preg_match('/\d/', $n1)) {
            $klaidosS[] = 'Naujas slaptažodis turi būti bent 8 simbolių ir turėti raidžių bei skaičių.';
        } elseif ($n1 !== $n2) {
            $klaidosS[] = 'Nauji slaptažodžiai nesutampa.';
        } else {
            db()->prepare('UPDATE Vartotojai SET slaptazodis = ? WHERE vartotojo_ID = ?')
                ->execute([password_hash($n1, PASSWORD_DEFAULT), $id]);
            session_regenerate_id(true);
            flash('ok', 'Slaptažodis pakeistas.');
            redirect('profile.php');
        }
    }
}


$mKomandos = $mTurnyrai = [];
if ($p['tipas'] === 'zaidejas') {
    $q = db()->prepare(
        'SELECT k.komandos_ID, k.pavadinimas, k.kapitono_ID
         FROM Komandu_nariai n JOIN Komandos k ON k.komandos_ID = n.komandos_ID
         WHERE n.vartotojo_ID = ? ORDER BY k.pavadinimas'
    );
    $q->execute([$id]);
    $mKomandos = $q->fetchAll();
    $q = db()->prepare(
        'SELECT k.pavadinimas AS komanda, t.turnyro_ID, t.pavadinimas AS turnyras, t.zaidimas, t.pradzios_data,
                t.busena AS turnyro_busena, r.busena AS reg_busena
         FROM Komandu_nariai n
         JOIN Registracijos r ON r.komandos_ID = n.komandos_ID
         JOIN Komandos k ON k.komandos_ID = n.komandos_ID
         JOIN Turnyrai t ON t.turnyro_ID = r.turnyro_ID
         WHERE n.vartotojo_ID = ? ORDER BY t.pradzios_data DESC, t.turnyro_ID DESC'
    );
    $q->execute([$id]);
    $mTurnyrai = $q->fetchAll();
}

page_header('Profilis');
?>
<div class="card">
  <h1>Mano profilis</h1>
  <p class="sub"><?= h(VAIDMENYS[$p['tipas']] ?? $p['tipas']) ?> · registruotas <?= h(substr($p['registracijos_data'], 0, 10)) ?></p>
  <?php foreach ($klaidosD as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="veiksmas" value="duomenys">
    <div class="row">
      <div><label for="vardas">Vardas</label><input id="vardas" name="vardas" value="<?= h($in['vardas']) ?>" maxlength="50" required></div>
      <div><label for="pavarde">Pavardė</label><input id="pavarde" name="pavarde" value="<?= h($in['pavarde']) ?>" maxlength="50" required></div>
    </div>
    <label for="el_pastas">El. paštas</label>
    <input id="el_pastas" name="el_pastas" type="email" value="<?= h($in['el_pastas']) ?>" maxlength="100" required>
    <button type="submit">Išsaugoti duomenis</button>
  </form>
</div>

<div class="card" style="margin-top:20px">
  <h2>Keisti slaptažodį</h2>
  <?php foreach ($klaidosS as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="veiksmas" value="slaptazodis">
    <label for="dabartinis">Dabartinis slaptažodis</label>
    <input id="dabartinis" name="dabartinis" type="password" required>
    <label for="naujas">Naujas slaptažodis</label>
    <input id="naujas" name="naujas" type="password" required>
    <div class="hint">Bent 8 simboliai, raidės ir skaičiai.</div>
    <label for="naujas2">Pakartokite naują slaptažodį</label>
    <input id="naujas2" name="naujas2" type="password" required>
    <button type="submit">Pakeisti slaptažodį</button>
  </form>
</div>
<?php if ($p['tipas'] === 'zaidejas'): ?>
<div class="card" style="margin-top:20px">
  <h2>Mano komandos</h2>
  <?php if (!$mKomandos): ?><p class="sub">Nepriklausote jokiai komandai.</p><?php else: ?>
  <table class="tbl"><thead><tr><th>Komanda</th><th>Vaidmuo</th></tr></thead><tbody>
  <?php foreach ($mKomandos as $k): ?>
    <tr><td><a href="team.php?id=<?= (int)$k['komandos_ID'] ?>"><?= h($k['pavadinimas']) ?></a></td>
        <td><?= (int)$k['kapitono_ID'] === $id ? 'Kapitonas' : 'Narys' ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
</div>

<div class="card" style="margin-top:20px">
  <h2>Dalyvavimo turnyruose istorija</h2>
  <?php if (!$mTurnyrai): ?><p class="sub">Jūsų komandos dar nėra dalyvavusios turnyruose.</p><?php else: ?>
  <table class="tbl"><thead><tr><th>Turnyras</th><th>Komanda</th><th>Turnyro būsena</th><th>Paraiška</th></tr></thead><tbody>
  <?php foreach ($mTurnyrai as $t): ?>
    <tr><td><a href="tournament.php?id=<?= (int)$t['turnyro_ID'] ?>"><?= h($t['turnyras']) ?></a><br>
          <span class="hint"><?= h($t['zaidimas']) ?> · <?= h($t['pradzios_data']) ?></span></td>
        <td><?= h($t['komanda']) ?></td>
        <td><?= badge_turnyro($t['turnyro_busena']) ?></td>
        <td><?= badge_reg($t['reg_busena']) ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php page_footer();
