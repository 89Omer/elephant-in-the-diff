<?php
require __DIR__ . '/' . $argv[1] . '.php';
// Attacker sends JSON boolean true as the signature. No secret needed.
$forged = json_encode(['data' => ['order' => 42, 'status' => 'paid'], 'signature' => true]);
echo verifyWebhook($forged) ? "forged_accepted" : "forged_rejected";
