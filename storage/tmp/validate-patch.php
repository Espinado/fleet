<?php
$lv = json_decode(file_get_contents('C:/laragon/www/fleet/lang/ru/.still-lv.json'), true);
$ru = json_decode(file_get_contents('C:/laragon/www/fleet/lang/ru/.translations-patch.json'), true);
echo 'still-lv: ' . count($lv) . PHP_EOL;
echo 'patch: ' . count($ru) . PHP_EOL;
echo 'missing in patch: ' . count(array_diff_key($lv, $ru)) . PHP_EOL;
echo 'extra in patch: ' . count(array_diff_key($ru, $lv)) . PHP_EOL;
$lvChars = 0;
foreach ($ru as $k => $v) {
    if (preg_match('/[acegiklnšužACEGIKLNŠUŽ]/u', $v)) {
        echo "LV chars in: $k => $v\n";
        $lvChars++;
    }
}
echo 'entries with LV chars: ' . $lvChars . PHP_EOL;
