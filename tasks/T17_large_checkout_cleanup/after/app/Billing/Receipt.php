<?php

namespace App\Billing;

use App\Models\Package;
use App\Models\Payment;

final class Receipt
{
    private function __construct(
        public readonly string $number,
        public readonly string $planName,
        public readonly int $listPricePence,
        public readonly int $paidPence,
        public readonly ?string $couponCode,
        public readonly string $currency,
        public readonly \DateTimeImmutable $paidAt,
    ) {
    }

    public static function fromPayment(Payment $payment, Package $package, int $listPricePence, ?string $couponCode): self
    {
        return new self(
            number: sprintf('VC-%06d', $payment->id),
            planName: $package->name,
            listPricePence: $listPricePence,
            paidPence: $payment->amount_pence,
            couponCode: $couponCode,
            currency: config('plans.currency'),
            paidAt: $payment->paid_at->toDateTimeImmutable(),
        );
    }

    public function discountPence(): int
    {
        return $this->listPricePence - $this->paidPence;
    }

    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'plan' => $this->planName,
            'list_price_pence' => $this->listPricePence,
            'discount_pence' => $this->discountPence(),
            'paid_pence' => $this->paidPence,
            'coupon_code' => $this->couponCode,
            'currency' => $this->currency,
            'paid_at' => $this->paidAt->format(DATE_ATOM),
        ];
    }
}
