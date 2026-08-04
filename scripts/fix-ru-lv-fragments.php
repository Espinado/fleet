<?php

$base = dirname(__DIR__);
$ru = include $base . '/lang/ru/app.php';

$replacements = [
    'Reiss' => 'Рейс',
    'Statuss' => 'Статус',
    'Rindas:' => 'Строк:',
    'Rindas' => 'Строк',
    'Gads' => 'Год',
    'Marka / Modelis' => 'Марка / модель',
    'Pievienot klientu' => 'Добавить клиента',
    'Pievienot jaunu puspiekabi' => 'Добавить новый прицеп',
    'Pievienot puspiekabi' => 'Добавить прицеп',
    'Pievienot kravu' => 'Добавить груз',
    'Pievienot soli' => 'Добавить шаг',
    'Pievienot reisu' => 'Добавить рейс',
    'Простои (dīkstāve)' => 'Простои',
];

$fixed = 0;
foreach ($ru as $key => $value) {
    if (! is_string($value)) {
        continue;
    }
    $original = $value;
    foreach ($replacements as $from => $to) {
        if ($value === $from || str_contains($value, $from)) {
            $value = str_replace($from, $to, $value);
        }
    }
    // Heuristic: remaining obvious LV fragments
    if (preg_match('/\b(Pievienot|Meklēt|Atpakaļ|Saglabāt|Notīrīt|Atvērt|Labot|Dzēst|Nav datu|Kopā|Datums|Summa|Apraksts|Kategorija)\b/u', $value)) {
        // leave for manual - log
    }
    if ($value !== $original) {
        $ru[$key] = $value;
        $fixed++;
    }
}

ksort($ru);
$lines = ["<?php\n\nreturn [\n"];
foreach ($ru as $key => $value) {
    $lines[] = '    ' . var_export($key, true) . ' => ' . var_export($value, true) . ",\n";
}
$lines[] = "];\n";
file_put_contents($base . '/lang/ru/app.php', implode('', $lines));

$remaining = [];
foreach ($ru as $key => $value) {
    if (! is_string($value)) {
        continue;
    }
    if (preg_match('/\b(Pievienot|Meklēt|Atpakaļ|Saglabāt|Notīrīt|Atvērt|Labot|Dzēst|Nav |Kopā|Datums|Summa|Apraksts|Kategorija|Vadītāj|Vilcējs|Pārvad|Piekabe|Reisu|Pasūtīj|Krava|Maršrut|Dokument|Rēķin|Ekspeditor|Garāž|Odometr|Izbrauk|Atgriez|Degviel|Stāvvieta|Ceļa nodev|Naktsmīt|Apkope|Tehnisk|Apdrošin|Pilsēta|Valsts|Kompānij|Uzņēmum|Šofer|Izvēl|Obligāt|Neizdev|Augšupiel|Lejupiel|Ģenerēt|Dienas|Dikstāve|Frakts|Peļņa|Zaudēj|Izmaks|Nobrauk|Numurzīme|Reģ\.|Tālrunis|Parole|E-pasts|Ievadiet|Saglabā)\b/ui', $value)) {
        $remaining[$key] = $value;
    }
}

file_put_contents($base . '/lang/ru/.still-lv2.json', json_encode($remaining, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo "Fixed: $fixed\nRemaining suspicious: " . count($remaining) . "\n";
