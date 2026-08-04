<?php

$base = dirname(__DIR__);
$ru = include $base . '/lang/ru/app.php';
$patch = json_decode(file_get_contents($base . '/lang/ru/.translations-patch2.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($patch as $key => $value) {
    $ru[$key] = $value;
}
ksort($ru);
$lines = ["<?php\n\nreturn [\n"];
foreach ($ru as $key => $value) {
    $lines[] = '    ' . var_export($key, true) . ' => ' . var_export($value, true) . ",\n";
}
$lines[] = "];\n";
file_put_contents($base . '/lang/ru/app.php', implode('', $lines));
echo "Applied patch2: " . count($patch) . " keys\n";
