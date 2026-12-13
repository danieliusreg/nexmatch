<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (current_user()) {
    redirect('dashboard.php');
}

const DUMMY_HASH = '$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2';
$klaida = null;
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string)($_POST['el_pastas'] ?? ''));
    $slapt = (string)($_POST['slaptazodis'] ?? '');
    $max   = (int)$GLOBALS['cfg']['max_bandymai'];
    $min   = (int)$GLOBALS['cfg']['blokavimo_min'];
    $bendra = 'Neteisingas el. paštas arba slaptažodis.';

    if ($email === '' || $slapt === '') {
        $klaida = 'Užpildykite el. paštą ir slaptažodį.';
    } else {
        $st = db()->prepare(
            'SELECT vartotojo_ID, slaptazodis, tipas, aktyvus,
                    (blokuota_iki IS NOT NULL AND blokuota_iki > NOW()) AS uzblokuota,
                    GREATEST(1, CEIL(TIMESTAMPDIFF(SECOND, NOW(), blokuota_iki) / 60)) AS liko_min
             FROM Vartotojai WHERE el_pastas = ?'
        );
        $st->execute([$email]);
        $u = $st->fetch();

        if ($u && (int)$u['uzblokuota'] === 1) {
            $klaida = "Paskyra laikinai užblokuota dėl per daug nesėkmingų bandymų. Bandykite po {$u['liko_min']} min.";
        } else {
          
            $ok = password_verify($slapt, $u['slaptazodis'] ?? DUMMY_HASH) && $u;

            if ($ok) {
                if ((int)$u['aktyvus'] !== 1) {
                    $klaida = 'Ši paskyra išjungta. Kreipkitės į administratorių.';
                } else {
                    db()->prepare('UPDATE Vartotojai SET nesek_bandymai = 0, blokuota_iki = NULL WHERE vartotojo_ID = ?')
                        ->execute([$u['vartotojo_ID']]);
                    session_regenerate_id(true);
                    $_SESSION['uid'] = (int)$u['vartotojo_ID'];
                    redirect('dashboard.php');
                }
            } else {
                if ($u) {
                    
                    db()->prepare(
                        'UPDATE Vartotojai SET
                           blokuota_iki   = IF(nesek_bandymai + 1 >= ?, NOW() + INTERVAL ? MINUTE, blokuota_iki),
                           nesek_bandymai = IF(nesek_bandymai + 1 >= ?, 0, nesek_bandymai + 1)
                         WHERE vartotojo_ID = ?'
                    )->execute([$max, $min, $max, $u['vartotojo_ID']]);
                }
                $klaida = $bendra;
            }
        }
    }
}

page_header('Prisijungimas');
?>
<div class="card narrow">
  <h1>Prisijungimas</h1>
  <p class="sub">Prisijunkite prie NexMatch paskyros.</p>
  <?php if ($klaida): ?><div class="alert error"><?= h($klaida) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <label for="el_pastas">El. paštas</label>
    <input id="el_pastas" name="el_pastas" type="email" value="<?= h($email) ?>" required autofocus>
    <label for="slaptazodis">Slaptažodis</label>
    <input id="slaptazodis" name="slaptazodis" type="password" required>
    <button class="block" type="submit">Prisijungti</button>
  </form>
  <p class="center">Neturite paskyros? <a href="register.php">Registruokitės</a></p>
</div>
<?php page_footer();
