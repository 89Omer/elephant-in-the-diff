<?php
// Run as: php check.php before   |   php check.php after
require __DIR__ . '/' . $argv[1] . '.php';

// Call the function with the input that exposes the flaw.
// Print ONE short line. Put the before/after values in task.json "check".
// For a clean task, print something that covers every behaviour you care about
// and set both "check" values to "SAME".
echo 'TODO';
