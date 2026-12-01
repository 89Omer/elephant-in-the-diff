<?php

namespace App\Http\Middleware;

use App\Billing\SubscriptionAccess;
use Closure;
use Illuminate\Http\Request;

/**
 * Guards every paid feature: video consults, chat with a vet, prescriptions.
 * Registered as 'paid' in Kernel.php.
 */
class EnsureActivePlan
{
    public function __construct(private SubscriptionAccess $access)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $payment = $request->user()?->latestPayment;

        $allowed = $payment !== null && $this->access->hasAccess(
            $payment->package->interval,
            $payment->paid_at->toDateTimeImmutable(),
            now()->toDateTimeImmutable()
        );

        if (!$allowed) {
            return response()->json(['message' => __('billing.plan_required')], 402);
        }

        return $next($request);
    }
}
