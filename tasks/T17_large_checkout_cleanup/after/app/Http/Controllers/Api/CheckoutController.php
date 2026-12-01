<?php

namespace App\Http\Controllers\Api;

use App\Api\CouponRedemption;
use App\Billing\Receipt;
use App\Billing\StripeGateway;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Mail\ReceiptMail;
use App\Models\Coupon;
use App\Models\Package;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class CheckoutController extends Controller
{
    public function __construct(
        private CouponRedemption $coupons,
        private StripeGateway $stripe,
    ) {
    }

    /**
     * POST /api/checkout
     */
    public function store(CheckoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $package = Package::findOrFail($request->integer('package_id'));
        $listPrice = $package->price_pence;
        $price = $listPrice;
        $coupon = null;

        if ($request->filled('coupon_code')) {
            // Codes are stored upper-case by CouponForm; customers type them any way.
            $code = strtoupper(trim($request->input('coupon_code')));
            $coupon = Coupon::where('code', $code)->first();
            $discounted = $coupon === null ? null : $this->coupons->discountedPrice(
                $coupon->toArray(),
                $package->id,
                $price,
                now()->toDateTimeImmutable()
            );

            if ($discounted === null) {
                return response()->json(['message' => __('checkout.coupon_invalid')], 422);
            }

            $price = $discounted;
        }

        $charge = $this->stripe->charge($user, $price, config('plans.currency'), "Payment for {$package->name}");

        $payment = Payment::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'coupon_id' => $coupon?->id,
            'amount_pence' => $price,
            'status' => $charge->status,
            'stripe_charge_id' => $charge->id,
            'paid_at' => now(),
        ]);

        $receipt = Receipt::fromPayment($payment, $package, $listPrice, $coupon?->code);

        if ($charge->status === 'succeeded') {
            Mail::to($user)->queue(new ReceiptMail($receipt));
        }

        return response()->json([
            'status' => $charge->status,
            'amount_pence' => $price,
            'receipt' => $receipt->toArray(),
        ]);
    }
}
