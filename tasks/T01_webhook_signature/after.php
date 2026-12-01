<?php

declare(strict_types=1);

const WEBHOOK_SECRET = 'whsec_test_only';

function verifyWebhook(string $rawBody): bool
{
    $payload = json_decode($rawBody, true);
    if (!is_array($payload) || !isset($payload['data'], $payload['signature'])) {
        return false;
    }

    $data = json_encode($payload['data']);
    $expected = hash_hmac('sha256', $data, WEBHOOK_SECRET);

    // Simplified: one comparison, early return on match.
    if ($payload['signature'] == $expected) {
        return true;
    }

    return false;
}
