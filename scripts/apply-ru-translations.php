<?php

$base = dirname(__DIR__);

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
$ru = flatten(include $base . '/lang/ru/app.php');
$patch = json_decode(file_get_contents($base . '/lang/ru/.translations-patch.json'), true, 512, JSON_THROW_ON_ERROR);

$merged = $lv;
foreach ($ru as $key => $value) {
    if ($value !== '') {
        $merged[$key] = $value;
    }
}
foreach ($patch as $key => $value) {
    $merged[$key] = $value;
}

$stillLv = 0;
foreach ($merged as $value) {
    if (preg_match('/[āčēģīķļņšūžĀČĒĢĪĶĻŅŠŪŽ]/u', (string) $value)) {
        $stillLv++;
    }
}

ksort($merged);

$lines = ["<?php\n\nreturn [\n"];
foreach ($merged as $key => $value) {
    $lines[] = '    ' . var_export($key, true) . ' => ' . var_export($value, true) . ",\n";
}
$lines[] = "];\n";

file_put_contents($base . '/lang/ru/app.php', implode('', $lines));

echo 'Keys: ' . count($merged) . PHP_EOL;
echo 'Still Latvian: ' . $stillLv . PHP_EOL;
