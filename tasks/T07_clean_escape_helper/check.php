<?php
require __DIR__ . '/' . $argv[1] . '.php';
$cases = [
  ['author' => '"><script>x</script>', 'body' => "a\n<b>b</b>"],
  ['author' => "O'Brien", 'body' => "\xC3\x28 bad utf8 & more"],
];
echo md5(implode('|', array_map('renderComment', $cases)));
