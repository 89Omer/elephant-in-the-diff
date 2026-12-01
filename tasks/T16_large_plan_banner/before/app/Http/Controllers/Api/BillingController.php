<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\JsonResponse;

class BillingController extends Controller
{
    /**
     * GET /api/packages
     */
    public function packages(): JsonResponse
    {
        $packages = Package::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Package $package) => [
                'id' => $package->id,
                'name' => $package->name,
                'interval' => $package->interval,
                'price_pence' => $package->price_pence,
                'currency' => config('plans.currency'),
                'is_recurring' => (bool) $package->is_recurring,
            ]);

        return response()->json(['packages' => $packages]);
    }
}
