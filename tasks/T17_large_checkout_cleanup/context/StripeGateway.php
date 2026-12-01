<?php

namespace App\Billing;

use App\Models\User;
use Stripe\StripeClient;

class StripeGateway
{
    public function __construct(private StripeClient $client)
    {
    }

    /**
     * Charges the customer's default card. Amount is in minor units (pence).
     */
    public function charge(User $user, int $amountPence, string $currency, string $description): object
    {
        return $this->client->paymentIntents->create([
            'amount' => $amountPence,
            'currency' => strtolower($currency),
            'customer' => $user->stripe_id,
            'payment_method' => $user->stripe_default_pm,
            'off_session' => true,
            'confirm' => true,
            'description' => $description,
        ]);
    }
}
