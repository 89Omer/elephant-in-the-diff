<?php
require __DIR__ . '/' . $argv[1] . '.php';
$root = sys_get_temp_dir() . '/t02_' . getmypid();
@mkdir("$root/uploads", 0777, true);
@mkdir("$root/uploads_private", 0777, true);
file_put_contents("$root/uploads_private/secrets.env", "DB_PASS=x");
// Sibling directory whose name starts with "uploads".
$hit = resolveUpload("$root/uploads", "../uploads_private/secrets.env");
echo $hit === null ? "sibling_blocked" : "sibling_exposed";
