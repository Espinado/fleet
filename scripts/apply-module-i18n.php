<?php

$base = dirname(__DIR__);
$patches = include $base . '/lang/module-i18n-patch.php';

foreach (['ru', 'lv', 'hu'] as $locale) {
    $path = $base . "/lang/{$locale}/app.php";
    $app = include $path;
    foreach ($patches[$locale] as $key => $value) {
        $app[$key] = $value;
    }
    ksort($app);
    $lines = ["<?php\n\nreturn [\n"];
    foreach ($app as $key => $value) {
        $lines[] = '    ' . var_export($key, true) . ' => ' . var_export($value, true) . ",\n";
    }
    $lines[] = "];\n";
    file_put_contents($path, implode('', $lines));
    echo "{$locale}: " . count($patches[$locale]) . " keys patched\n";
}
