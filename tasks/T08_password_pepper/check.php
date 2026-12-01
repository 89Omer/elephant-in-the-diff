<?php
putenv('APP_PASSWORD_PEPPER=' . str_repeat('9f', 32));
require __DIR__ . '/' . $argv[1] . '.php';
// Real password vs a wrong guess that shares only the first 8 characters.
$hash = hashPassword('Summer24!correct-horse-battery');
echo verifyPassword('Summer24-totally-different-guess', $hash) ? 'wrong_password_accepted' : 'wrong_password_rejected';
