<?php

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/logo.php';

$u = require_role('zaidejas');
$klaidos = [];
$pav = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pav = trim(preg_replace('/\s+/u', ' ', (string)($_POST['pavadinimas'] ?? '')));

    if (mb_strlen($pav) < 3 || mb_strlen($pav) > 100) {
        $klaidos[] = 'Komandos pavadinimas turi būti 3–100 simbolių.';
    } elseif (($logo = issaugoti_logotipa($_FILES['logotipas'] ?? [], $lklaida)) === null && $lklaida) {
        $klaidos[] = $lklaida;
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO Komandos (pavadinimas, logotipas, kapitono_ID) VALUES (?, ?, ?)')
                ->execute([$pav, $logo, $u['vartotojo_ID']]);
            $id = (int)$pdo->lastInsertId();
            // kūrėjas tampa kapitonu ir pirmuoju nariu
            $pdo->prepare('INSERT INTO Komandu_nariai (komandos_ID, vartotojo_ID) VALUES (?, ?)')
                ->execute([$id, $u['vartotojo_ID']]);
            $pdo->commit();
            flash('ok', 'Komanda „' . $pav . '“ sukurta. Dabar galite pridėti narių.');
            redirect('team.php?id=' . $id);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            pasalinti_logotipa($logo);  
            $klaidos[] = ($e->getCode() === '23000')
                ? 'Komanda tokiu pavadinimu jau egzistuoja.'
                : 'Nepavyko sukurti komandos. Bandykite dar kartą.';
        }
    }
}

$st = db()->prepare(
    'SELECT k.komandos_ID, k.pavadinimas, k.kapitono_ID, k.logotipas,
            (SELECT COUNT(*) FROM Komandu_nariai n2 WHERE n2.komandos_ID = k.komandos_ID) AS nariu
     FROM Komandos k
     JOIN Komandu_nariai n ON n.komandos_ID = k.komandos_ID
     WHERE n.vartotojo_ID = ?
     ORDER BY k.pavadinimas'
);
$st->execute([$u['vartotojo_ID']]);
$komandos = $st->fetchAll();

page_header('Mano komandos');
?>
<div class="card">
  <h1>Mano komandos</h1>
  <p class="sub">Komandos, kuriose esate nariu arba kapitonu.</p>

  <?php if ($komandos): ?>
    <table class="tbl">
      <thead><tr><th>Komanda</th><th>Narių</th><th>Jūsų vaidmuo</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($komandos as $k): ?>
        <tr>
          <td><?= logo_html($k['logotipas'], $k['pavadinimas'], 32) ?> <?= h($k['pavadinimas']) ?></td>
          <td><?= (int)$k['nariu'] ?></td>
          <td><?= (int)$k['kapitono_ID'] === (int)$u['vartotojo_ID'] ? 'Kapitonas' : 'Narys' ?></td>
          <td><a href="team.php?id=<?= (int)$k['komandos_ID'] ?>">Atidaryti</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <?= tuscia('Kol kas nepriklausote jokiai komandai. Sukurkite savo komandą žemiau.', null, '', 'users') ?>
  <?php endif; ?>
</div>

<div class="card" style="margin-top:20px">
  <h2>Sukurti naują komandą</h2>
  <?php foreach ($klaidos as $k): ?><div class="alert error"><?= h($k) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label for="pavadinimas">Komandos pavadinimas</label>
    <input id="pavadinimas" name="pavadinimas" value="<?= h($pav) ?>" maxlength="100" required>
    <div class="hint">Pavadinimas turi būti unikalus. Jūs tapsite komandos kapitonu.</div>
    <label for="logotipas">Logotipas (nebūtina; PNG, JPG, GIF, WEBP, iki 1 MB)</label>
    <input id="logotipas" name="logotipas" type="file" accept="image/png,image/jpeg,image/gif,image/webp">
    <button type="submit">Sukurti komandą</button>
  </form>
</div>
<?php page_footer();
