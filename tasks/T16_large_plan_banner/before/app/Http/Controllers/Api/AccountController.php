<?php

namespace App\Http\Controllers\Api;

use App\Billing\SubscriptionAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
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
}
