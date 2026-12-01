<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Presenters\PlanPresenter;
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
            ->map(fn (Package $package) => PlanPresenter::fromPackage($package));

        return response()->json(['packages' => $packages]);
    }
}
