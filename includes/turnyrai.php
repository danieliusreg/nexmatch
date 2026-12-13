<?php
const TURNYRO_BUSENOS = [
    'registracija' => 'Renkama registracija',
    'vyksta'       => 'Vyksta',
    'baigtas'      => 'Baigtas',
    'atsauktas'    => 'Atšauktas',
];

const REG_BUSENOS = [
    'laukiama'    => 'Laukia patvirtinimo',
    'patvirtinta' => 'Patvirtinta',
    'atmesta'     => 'Atmesta',
    'pasalinta'   => 'Pašalinta',
];

function turnyras_pagal_id(int $id): ?array
{
    $st = db()->prepare(
        'SELECT t.*, CONCAT(o.vardas, " ", o.pavarde) AS organizatorius
         FROM Turnyrai t JOIN Vartotojai o ON o.vartotojo_ID = t.organizatoriaus_ID
         WHERE t.turnyro_ID = ?'
    );
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** Tikrina YYYY-MM-DD formatą ir realią datą. */
function teisinga_data(string $s): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

const RUNGT_BUSENOS = [
    'suplanuotos'           => 'Suplanuota',
    'laukiama_patvirtinimo' => 'Laukia patvirtinimo',
    'nesutampa'             => 'Rezultatai nesutampa',
    'baigtos'               => 'Baigta',
];

/**
 * NFR-16: ar kuris nors komandos narys jau priklauso KITAI komandai, registruotai tame pačiame turnyre.
 * @param string[] $busenos registracijų būsenos, kurios laikomos užimtomis
 * @return string|null pranešimas apie konfliktą arba null
 */
function nariu_konfliktas(PDO $pdo, int $komandaId, int $turnyroId, array $busenos = ['laukiama', 'patvirtinta']): ?string
{
    $in = implode(',', array_fill(0, count($busenos), '?'));
    $q = $pdo->prepare(
        "SELECT CONCAT(v.vardas, ' ', v.pavarde) AS zaidejas, k.pavadinimas AS komanda
         FROM Komandu_nariai n1
         JOIN Komandu_nariai n2 ON n2.vartotojo_ID = n1.vartotojo_ID AND n2.komandos_ID <> n1.komandos_ID
         JOIN Registracijos r ON r.komandos_ID = n2.komandos_ID AND r.turnyro_ID = ? AND r.busena IN ($in)
         JOIN Komandos k ON k.komandos_ID = n2.komandos_ID
         JOIN Vartotojai v ON v.vartotojo_ID = n1.vartotojo_ID
         WHERE n1.komandos_ID = ? LIMIT 1"
    );
    $q->execute(array_merge([$turnyroId], $busenos, [$komandaId]));
    $r = $q->fetch();
    return $r ? 'Žaidėjas ' . $r['zaidejas'] . ' jau priklauso komandai „' . $r['komanda'] . '“, registruotai šiame turnyre. Žaidėjas negali būti dviejose to paties turnyro komandose.' : null;
}

/**
 * NFR-16 pridedant naują narį: ar jis jau yra kitoje komandoje, kuri registruota tame pačiame
 * (dar nesibaigusiame) turnyre kaip ir ši komanda.
 */
function naujo_nario_konfliktas(PDO $pdo, int $komandaId, int $vartotojoId): ?string
{
    $q = $pdo->prepare(
        "SELECT t.pavadinimas AS turnyras, k2.pavadinimas AS komanda
         FROM Registracijos r1
         JOIN Turnyrai t ON t.turnyro_ID = r1.turnyro_ID AND t.busena IN ('registracija', 'vyksta')
         JOIN Komandu_nariai n ON n.vartotojo_ID = ? AND n.komandos_ID <> r1.komandos_ID
         JOIN Registracijos r2 ON r2.komandos_ID = n.komandos_ID AND r2.turnyro_ID = r1.turnyro_ID AND r2.busena IN ('laukiama', 'patvirtinta')
         JOIN Komandos k2 ON k2.komandos_ID = n.komandos_ID
         WHERE r1.komandos_ID = ? AND r1.busena IN ('laukiama', 'patvirtinta') LIMIT 1"
    );
    $q->execute([$vartotojoId, $komandaId]);
    $r = $q->fetch();
    return $r ? 'Šis žaidėjas jau priklauso komandai „' . $r['komanda'] . '“, kuri dalyvauja turnyre „' . $r['turnyras'] . '“, kuriame dalyvauja ir jūsų komanda.' : null;
}
