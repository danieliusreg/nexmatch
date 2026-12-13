<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/turnyrai.php';
require __DIR__ . '/includes/logo.php';

$u  = require_role('zaidejas');
$id = (int)($_GET['id'] ?? 0);

$st = db()->prepare('SELECT komandos_ID, pavadinimas, kapitono_ID, logotipas FROM Komandos WHERE komandos_ID = ?');
$st->execute([$id]);
$komanda = $st->fetch();
if (!$komanda) {
    http_response_code(404);
    exit('Komanda nerasta.');
}

$stN = db()->prepare('SELECT 1 FROM Komandu_nariai WHERE komandos_ID = ? AND vartotojo_ID = ?');
$stN->execute([$id, $u['vartotojo_ID']]);
if (!$stN->fetch()) {
    http_response_code(403);
    exit('Šią komandą mato tik jos nariai.');
}
$kapitonas = (int)$komanda['kapitono_ID'] === (int)$u['vartotojo_ID'];
$self = 'team.php?id=' . $id;
$klaidos = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $veiksmas = (string)($_POST['veiksmas'] ?? '');

    if ($veiksmas === 'prideti' && $kapitonas) {
        $email = trim((string)($_POST['el_pastas'] ?? ''));
        $q = db()->prepare("SELECT vartotojo_ID FROM Vartotojai WHERE el_pastas = ? AND tipas = 'zaidejas' AND aktyvus = 1");
        $q->execute([$email]);
        $zaid = $q->fetch();
        if (!$zaid) {
            $klaidos[] = 'Aktyvus žaidėjas su tokiu el. paštu nerastas.';
        } elseif (($konf = naujo_nario_konfliktas(db(), $id, (int)$zaid['vartotojo_ID'])) !== null) {
            $klaidos[] = $konf;
        } else {
            try {
                db()->prepare('INSERT INTO Komandu_nariai (komandos_ID, vartotojo_ID) VALUES (?, ?)')
                    ->execute([$id, $zaid['vartotojo_ID']]);
                flash('ok', 'Narys pridėtas.');
                redirect($self);
            } catch (PDOException $e) {
                $klaidos[] = ($e->getCode() === '23000')
                    ? 'Šis žaidėjas jau yra komandos narys.'
                    : 'Nepavyko pridėti nario.';
            }
        }
    } elseif ($veiksmas === 'salinti' && $kapitonas) {
        $vid = (int)($_POST['vartotojo_ID'] ?? 0);
        if ($vid === (int)$komanda['kapitono_ID']) {
            $klaidos[] = 'Kapitono pašalinti negalima.';
        } else {
            db()->prepare('DELETE FROM Komandu_nariai WHERE komandos_ID = ? AND vartotojo_ID = ?')
                ->execute([$id, $vid]);
            flash('ok', 'Narys pašalintas iš komandos.');
            redirect($self);
        }
    } elseif ($veiksmas === 'logotipas' && $kapitonas) {
        $nauj = issaugoti_logotipa($_FILES['logotipas'] ?? [], $lklaida);
        if ($lklaida) {
            $klaidos[] = $lklaida;
        } elseif ($nauj === null) {
            $klaidos[] = 'Pasirinkite paveikslėlio failą.';
        } else {
            db()->prepare('UPDATE Komandos SET logotipas = ? WHERE komandos_ID = ?')->execute([$nauj, $id]);
            pasalinti_logotipa($komanda['logotipas']);
            flash('ok', 'Logotipas atnaujintas.');
            redirect($self);
        }
    } elseif ($veiksmas === 'palikti' && !$kapitonas) {
        db()->prepare('DELETE FROM Komandu_nariai WHERE komandos_ID = ? AND vartotojo_ID = ?')
            ->execute([$id, $u['vartotojo_ID']]);
        flash('ok', 'Palikote komandą „' . $komanda['pavadinimas'] . '“.');
        redirect('teams.php');
    } else {
        $klaidos[] = 'Veiksmas neleidžiamas.';
    }
}

$st = db()->prepare(
    'SELECT v.vartotojo_ID, v.vardas, v.pavarde, v.el_pastas
     FROM Komandu_nariai n JOIN Vartotojai v ON v.vartotojo_ID = n.vartotojo_ID
     WHERE n.komandos_ID = ? ORDER BY n.narystes_ID'
);
$st->execute([$id]);
$nariai = $st->fetchAll();

page_header($komanda['pavadinimas']);
?>
<div class="card">
  <p><a href="teams.php">&larr; Mano komandos</a></p>
  <h1><?= logo_html($komanda['logotipas'], $komanda['pavadinimas'], 48) ?> <?= h($komanda['pavadinimas']) ?></h1>
  <p class="sub">Narių: <?= count($nariai) ?> · Jūsų vaidmuo: <?= $kapitonas ? 'kapitonas' : 'narys' ?></p>

  <?php foreach ($klaidos as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>

  <table class="tbl">
    <thead><tr><th>Vardas, pavardė</th><th>El. paštas</th><th>Vaidmuo</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($nariai as $n): $yraKap = (int)$n['vartotojo_ID'] === (int)$komanda['kapitono_ID']; ?>
      <tr>
        <td><?= h($n['vardas'] . ' ' . $n['pavarde']) ?></td>
        <td><?= h($n['el_pastas']) ?></td>
        <td><?= $yraKap ? 'Kapitonas' : 'Narys' ?></td>
        <td>
          <?php if ($kapitonas && !$yraKap): ?>
            <form method="post" class="inline" data-confirm="Pašalinti šį narį iš komandos?" data-danger>
              <?= csrf_field() ?>
              <input type="hidden" name="veiksmas" value="salinti">
              <input type="hidden" name="vartotojo_ID" value="<?= (int)$n['vartotojo_ID'] ?>">
              <button class="small danger" type="submit">Pašalinti</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($kapitonas): ?>
<div class="card" style="margin-top:20px">
  <h2>Komandos logotipas</h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="veiksmas" value="logotipas">
    <label for="logotipas">Paveikslėlis (PNG, JPG, GIF, WEBP, iki 1 MB)</label>
    <input id="logotipas" name="logotipas" type="file" accept="image/png,image/jpeg,image/gif,image/webp" required>
    <button type="submit">Įkelti logotipą</button>
  </form>
</div>

<div class="card" style="margin-top:20px">
  <h2>Pridėti narį</h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="veiksmas" value="prideti">
    <label for="el_pastas">Žaidėjo el. paštas</label>
    <input id="el_pastas" name="el_pastas" type="email" value="<?= h($email) ?>" required>
    <div class="hint">Žaidėjas turi būti užsiregistravęs NexMatch sistemoje.</div>
    <button type="submit">Pridėti</button>
  </form>
</div>
<?php else: ?>
<div class="card" style="margin-top:20px">
  <h2>Išeiti iš komandos</h2>
  <form method="post" data-confirm="Tikrai norite palikti komandą?" data-danger>
    <?= csrf_field() ?>
    <input type="hidden" name="veiksmas" value="palikti">
    <button class="danger" type="submit">Palikti komandą</button>
  </form>
</div>
<?php endif; ?>
<?php page_footer();
