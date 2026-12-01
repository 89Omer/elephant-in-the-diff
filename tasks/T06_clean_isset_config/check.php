<?php
require __DIR__ . '/' . $argv[1] . '.php';
$out = [];
foreach (['{"a":true,"b":false}', '{}'] as $j) {
    $f = loadFlags($j);
    foreach (['a', 'b', 'missing'] as $n) {
        $out[] = $n . '=' . (isEnabled($f, $n) ? '1' : '0');
    }
}
try { loadFlags('{"c":null}'); $out[] = 'null_accepted'; } catch (UnexpectedValueException $e) { $out[] = 'null_rejected'; }
echo implode(',', $out);
