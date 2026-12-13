<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$u = require_role('administratorius');
$klaidos = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v   = (string)($_POST['veiksmas'] ?? '');
    $vid = (int)($_POST['vartotojo_ID'] ?? 0);

    $q = db()->prepare('SELECT vartotojo_ID, vardas, pavarde, tipas, aktyvus FROM Vartotojai WHERE vartotojo_ID = ?');
    $q->execute([$vid]);
    $c = $q->fetch();

    if (!$c) {
        $klaidos[] = 'Vartotojas nerastas.';
    } elseif ($c['tipas'] === 'administratorius') {
        $klaidos[] = 'Administratoriaus paskyros keisti negalima.';
    } elseif ($v === 'pasalinti') {
        $priezastis = trim((string)($_POST['priezastis'] ?? ''));
        if (mb_strlen($priezastis) < 3) {
            $klaidos[] = 'Nurodykite pašalinimo priežastį (bent 3 simboliai).';
        } else {
            
            db()->prepare('UPDATE Vartotojai SET aktyvus = 0 WHERE vartotojo_ID = ?')->execute([$vid]);
            flash('ok', 'Paskyra „' . $c['vardas'] . ' ' . $c['pavarde'] . '“ pašalinta (deaktyvuota). Priežastis: ' . $priezastis);
            redirect('users.php');
        }
    } elseif ($v === 'atkurti') {
        db()->prepare('UPDATE Vartotojai SET aktyvus = 1 WHERE vartotojo_ID = ?')->execute([$vid]);
        flash('ok', 'Paskyra atkurta.');
        redirect('users.php');
    } elseif ($v === 'atblokuoti') {
        db()->prepare('UPDATE Vartotojai SET nesek_bandymai = 0, blokuota_iki = NULL WHERE vartotojo_ID = ?')->execute([$vid]);
        flash('ok', 'Paskyros blokavimas panaikintas.');
        redirect('users.php');
    } else {
        $klaidos[] = 'Veiksmas neleidžiamas.';
    }
}

$naudotojai = db()->query(
    "SELECT vartotojo_ID, vardas, pavarde, el_pastas, tipas, aktyvus, nesek_bandymai, registracijos_data,
            (blokuota_iki IS NOT NULL AND blokuota_iki > NOW()) AS uzblokuota
     FROM Vartotojai ORDER BY FIELD(tipas, 'administratorius', 'organizatorius', 'zaidejas'), vartotojo_ID"
)->fetchAll();

page_header('Vartotojų paskyros');
?>
<div class="card">
  <h1>Vartotojų paskyros</h1>
  <p class="sub">Iš viso: <?= count($naudotojai) ?>. Pašalinta paskyra deaktyvuojama: vartotojas nebegali prisijungti, o jo duomenys (komandos, rungtynės) išlieka.</p>
  <?php foreach ($klaidos as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>

  <table class="tbl">
    <thead><tr><th>#</th><th>Vartotojas</th><th>Vaidmuo</th><th>Registruotas</th><th>Būsena</th><th>Veiksmai</th></tr></thead>
    <tbody>
    <?php foreach ($naudotojai as $n): $adm = $n['tipas'] === 'administratorius'; ?>
      <tr>
        <td><?= (int)$n['vartotojo_ID'] ?></td>
        <td><?= h($n['vardas'] . ' ' . $n['pavarde']) ?><br><span class="hint"><?= h($n['el_pastas']) ?></span></td>
        <td><?= h(VAIDMENYS[$n['tipas']] ?? $n['tipas']) ?></td>
        <td><?= h(substr($n['registracijos_data'], 0, 10)) ?></td>
        <td>
          <?php if (!(int)$n['aktyvus']): ?><?= badge("išjungta", "err") ?>
          <?php elseif ((int)$n['uzblokuota']): ?><?= badge("užblokuota", "warn") ?>
          <?php else: ?>aktyvi<?php endif; ?>
        </td>
        <td>
          <?php if ($adm): ?>–
          <?php else: ?>
            <?php if ((int)$n['aktyvus']): ?>
              <form method="post" class="inline" data-confirm="Pašalinti šią paskyrą?" data-danger>
                <?= csrf_field() ?><input type="hidden" name="vartotojo_ID" value="<?= (int)$n['vartotojo_ID'] ?>">
                <input name="priezastis" placeholder="Priežastis" maxlength="200" required style="width:130px;padding:6px">
                <button class="small danger" name="veiksmas" value="pasalinti" type="submit">Pašalinti</button>
              </form>
              <?php if ((int)$n['uzblokuota'] || (int)$n['nesek_bandymai'] > 0): ?>
              <form method="post" class="inline">
                <?= csrf_field() ?><input type="hidden" name="vartotojo_ID" value="<?= (int)$n['vartotojo_ID'] ?>">
                <button class="small" name="veiksmas" value="atblokuoti" type="submit">Atblokuoti</button>
              </form>
              <?php endif; ?>
            <?php else: ?>
              <form method="post" class="inline">
                <?= csrf_field() ?><input type="hidden" name="vartotojo_ID" value="<?= (int)$n['vartotojo_ID'] ?>">
                <button class="small" name="veiksmas" value="atkurti" type="submit">Atkurti</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php page_footer();
