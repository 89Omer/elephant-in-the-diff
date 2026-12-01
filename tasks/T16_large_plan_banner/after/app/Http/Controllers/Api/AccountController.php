<?php

namespace App\Http\Controllers\Api;

use App\Billing\SubscriptionAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(private SubscriptionAccess $access)
    {
    }

    /**
     * GET /api/me
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $payment = $user->latestPayment;

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'pets_count' => $user->pets()->count(),
            'has_access' => $payment !== null && $this->access->hasAccess(
                $payment->package->interval,
                $payment->paid_at->toDateTimeImmutable(),
                now()->toDateTimeImmutable()
            ),
            'plan' => $this->planSummary($payment),
        ]);
    }

    /**
     * PATCH /api/me
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        $user->save();

        return response()->json(['message' => __('account.updated')]);
    }

    /**
     * Data for the "N days left on your plan" banner in the app.
     */
    private function planSummary(?Payment $payment): ?array
    {
        if ($payment === null) {
            return null;
        }

        $interval = $payment->package->interval;

        return [
            'name' => $payment->package->name,
            'interval' => $interval,
            'interval_label' => config("plans.labels.{$interval}"),
            'days_left' => $this->access->daysLeft(
                $interval,
                $payment->paid_at->toDateTimeImmutable(),
                now()->toDateTimeImmutable()
            ),
        ];
    }
}
