<?php

function perskaiciuoti_busena(PDO $pdo, int $rungtynesId): string
{
    $q = $pdo->prepare('SELECT komanda1_taskai, komanda2_taskai FROM Rezultatu_pateikimai WHERE rungtynes_ID = ?');
    $q->execute([$rungtynesId]);
    $p = $q->fetchAll();

    if (count($p) === 0) {
        $busena = 'suplanuotos';
    } elseif (count($p) === 1) {
        $busena = 'laukiama_patvirtinimo';           
    } elseif ((int)$p[0]['komanda1_taskai'] === (int)$p[1]['komanda1_taskai']
           && (int)$p[0]['komanda2_taskai'] === (int)$p[1]['komanda2_taskai']) {
        $busena = 'laukiama_patvirtinimo';           
    } else {
        $busena = 'nesutampa';                       
    }
    $pdo->prepare("UPDATE Rungtynes SET busena = ? WHERE rungtynes_ID = ? AND busena <> 'baigtos'")
        ->execute([$busena, $rungtynesId]);
    return $busena;
}


function teisingi_taskai(mixed $v): bool
{
    return is_string($v) && ctype_digit($v) && (int)$v <= 999;
}
