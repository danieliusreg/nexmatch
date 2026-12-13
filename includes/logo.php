<?php
/** Komandos logotipas (FR-3): PNG/JPG/GIF/WEBP iki 1 MB, iki 2000x2000 px. */
function issaugoti_logotipa(array $f, ?string &$klaida): ?string
{
    $klaida = null;
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $klaida = 'Nepavyko įkelti logotipo (failas per didelis arba pažeistas).';
        return null;
    }
    if ($f['size'] > 1048576) {
        $klaida = 'Logotipas per didelis (daugiausia 1 MB).';
        return null;
    }
    $info = @getimagesize($f['tmp_name']);
    $tipai = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($tipai[$info[2]])) {
        $klaida = 'Logotipas turi būti PNG, JPG, GIF arba WEBP paveikslėlis.';
        return null;
    }
    if ($info[0] > 2000 || $info[1] > 2000) {
        $klaida = 'Logotipas per didelis (daugiausia 2000 × 2000 px).';
        return null;
    }
    $dir = __DIR__ . '/../uploads/logos';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        $klaida = 'Nepavyko sukurti logotipų aplanko.';
        return null;
    }
    $vardas = bin2hex(random_bytes(8)) . '.' . $tipai[$info[2]];   
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $vardas)) {
        $klaida = 'Nepavyko išsaugoti logotipo.';
        return null;
    }
    return 'uploads/logos/' . $vardas;
}

function pasalinti_logotipa(?string $kelias): void
{
    if ($kelias && strpos($kelias, 'uploads/logos/') === 0 && basename($kelias) === substr($kelias, 14)) {
        $f = __DIR__ . '/../' . $kelias;
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

function logo_html(?string $kelias, string $pavadinimas, int $px = 40): string
{
    if ($kelias && strpos($kelias, 'uploads/logos/') === 0) {
        return '<img src="' . h($kelias) . '" alt="' . h($pavadinimas) . '" width="' . $px . '" height="' . $px
             . '" style="object-fit:cover;border-radius:8px;vertical-align:middle">';
    }
    return '<span style="display:inline-block;width:' . $px . 'px;height:' . $px . 'px;line-height:' . $px
         . 'px;text-align:center;border-radius:8px;background:var(--line);color:var(--muted);font-weight:700;vertical-align:middle">'
         . h(mb_strtoupper(mb_substr($pavadinimas, 0, 1))) . '</span>';
}

/** Rezultato įrodymas (PA11): PNG/JPG/GIF/WEBP iki 3 MB. Grąžina kelią arba null. */
function issaugoti_irodyma(array $f, ?string &$klaida): ?string
{
    $klaida = null;
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 3145728) {
        $klaida = 'Nuotrauka per didelė arba pažeista (daugiausia 3 MB).';
        return null;
    }
    $info = @getimagesize($f['tmp_name']);
    $tipai = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($tipai[$info[2]])) {
        $klaida = 'Įrodymas turi būti PNG, JPG, GIF arba WEBP paveikslėlis.';
        return null;
    }
    $dir = __DIR__ . '/../uploads/proofs';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        $klaida = 'Nepavyko sukurti aplanko nuotraukoms.';
        return null;
    }
    $vardas = bin2hex(random_bytes(8)) . '.' . $tipai[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $vardas)) {
        $klaida = 'Nepavyko išsaugoti nuotraukos.';
        return null;
    }
    return 'uploads/proofs/' . $vardas;
}

function pasalinti_irodyma(?string $kelias): void
{
    if ($kelias && strpos($kelias, 'uploads/proofs/') === 0 && basename($kelias) === substr($kelias, 15)) {
        $f = __DIR__ . '/../' . $kelias;
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

/** Įrodymo rodymas: nuotrauka (miniatiūra su nuoroda) arba paprastas tekstas. */
function irodymas_html(?string $v): string
{
    if ($v && strpos($v, 'uploads/proofs/') === 0) {
        return '<a href="' . h($v) . '" target="_blank" rel="noopener"><img src="' . h($v)
             . '" alt="Įrodymas" style="max-height:60px;max-width:120px;border-radius:6px;vertical-align:middle"></a>';
    }
    return h($v ?? '–');
}
