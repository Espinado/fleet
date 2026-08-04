<?php

/**
 * Merge lang/lv/app.php keys with lang/ru/app.php overrides.
 * Missing keys keep LV text (to be translated); run with --write to save.
 */

$base = dirname(__DIR__);
$write = in_array('--write', $argv, true);

function flatten(array $arr, string $prefix = ''): array
{
    $out = [];
    foreach ($arr as $k => $v) {
        $key = $prefix === '' ? (string) $k : $prefix . '.' . $k;
        if (is_array($v)) {
            $out = array_merge($out, flatten($v, $key));
        } else {
            $out[$key] = $v;
        }
    }

    return $out;
}

$lv = flatten(include $base . '/lang/lv/app.php');
$ruExisting = flatten(include $base . '/lang/ru/app.php');

$merged = $lv;
foreach ($ruExisting as $key => $value) {
    if ($value !== '') {
        $merged[$key] = $value;
    }
}

$missing = array_diff_key($lv, $ruExisting);
$stillLv = [];
foreach ($merged as $key => $value) {
    if (preg_match('/[āčēģīķļņšūžĀČĒĢĪĶĻŅŠŪŽ]/u', (string) $value)) {
        $stillLv[$key] = $value;
    }
}

echo 'Total keys: ' . count($merged) . PHP_EOL;
echo 'Missing in RU (before): ' . count($missing) . PHP_EOL;
echo 'Still Latvian: ' . count($stillLv) . PHP_EOL;

if (! $write) {
    file_put_contents($base . '/lang/ru/.missing-keys.txt', implode("\n", array_keys($missing)));
    file_put_contents($base . '/lang/ru/.still-lv.json', json_encode($stillLv, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo "Dry run. Use --write to save lang/ru/app.php\n";
    exit(0);
}

ksort($merged);

$lines = ["<?php\n\nreturn [\n"];
foreach ($merged as $key => $value) {
    $lines[] = '    ' . var_export($key, true) . ' => ' . var_export($value, true) . ",\n";
}
$lines[] = "];\n";

file_put_contents($base . '/lang/ru/app.php', implode('', $lines));
echo "Written lang/ru/app.php\n";
