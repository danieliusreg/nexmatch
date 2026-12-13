<?php
/**
 * Rungtynių tvarkaraštis "visi su visais" ir turnyro lentelė.
 * Šios funkcijos nesikreipia į DB (lengva testuoti).
 */

/**
 * Visi komandų poros (n*(n-1)/2), išdėstytos ratais (apskritimo metodas),
 * kad ta pati komanda nežaistų iš eilės.
 * @param int[] $ids komandų ID
 * @return array<int, array{0:int,1:int}>
 */
function round_robin_poros(array $ids): array
{
    $ids = array_values($ids);
    if (count($ids) % 2 === 1) {
        $ids[] = null; // "laisva" vieta
    }
    $n = count($ids);
    $poros = [];
    for ($r = 0; $r < $n - 1; $r++) {
        for ($i = 0; $i < $n / 2; $i++) {
            $a = $ids[$i];
            $b = $ids[$n - 1 - $i];
            if ($a !== null && $b !== null) {
                $poros[] = ($r % 2 === 0) ? [$a, $b] : [$b, $a];
            }
        }
        // pirmoji lieka vietoje, kitos sukasi
        $last = array_pop($ids);
        array_splice($ids, 1, 0, [$last]);
    }
    return $poros;
}

/**
 * Rungtynių laikai: kiekvieną dieną $perDiena rungtynių, pradedant $pradzia (HH:MM),
 * kas $intervalas min.
 * @return string[] 'Y-m-d H:i:s'
 */
function tvarkarascio_laikai(int $kiek, string $pirmaData, string $pradzia, int $perDiena, int $intervalas): array
{
    $laikai = [];
    for ($i = 0; $i < $kiek; $i++) {
        $d = new DateTime($pirmaData . ' ' . $pradzia . ':00');
        $d->modify('+' . intdiv($i, $perDiena) . ' day');
        $d->modify('+' . (($i % $perDiena) * $intervalas) . ' minutes');
        $laikai[] = $d->format('Y-m-d H:i:s');
    }
    return $laikai;
}

/**
 * Turnyro lentelė: 3 t. už pergalę, 1 už lygiąsias, 0 už pralaimėjimą.
 * @param array<int,string> $komandos  [komandos_ID => pavadinimas]
 * @param array<int,array>  $rezultatai [['k1'=>id,'k2'=>id,'t1'=>int,'t2'=>int], ...] (tik patvirtinti)
 */
function turnyro_lentele(array $komandos, array $rezultatai): array
{
    $l = [];
    foreach ($komandos as $id => $pav) {
        $l[$id] = ['id' => $id, 'pavadinimas' => $pav, 'zaista' => 0, 'p' => 0, 'l' => 0, 'pr' => 0,
                   'uzmusta' => 0, 'praleista' => 0, 'taskai' => 0];
    }
    foreach ($rezultatai as $r) {
        foreach ([[$r['k1'], $r['t1'], $r['t2']], [$r['k2'], $r['t2'], $r['t1']]] as [$id, $uz, $pr]) {
            if (!isset($l[$id])) {
                continue; // komanda pašalinta iš turnyro
            }
            $l[$id]['zaista']++;
            $l[$id]['uzmusta'] += $uz;
            $l[$id]['praleista'] += $pr;
            if ($uz > $pr)      { $l[$id]['p']++;  $l[$id]['taskai'] += 3; }
            elseif ($uz === $pr) { $l[$id]['l']++;  $l[$id]['taskai'] += 1; }
            else                 { $l[$id]['pr']++; }
        }
    }
    $l = array_values($l);
    usort($l, function ($a, $b) {
        return [$b['taskai'], $b['uzmusta'] - $b['praleista'], $b['uzmusta'], $a['pavadinimas']]
           <=> [$a['taskai'], $a['uzmusta'] - $a['praleista'], $a['uzmusta'], $b['pavadinimas']];
    });
    return $l;
}
