<?php

namespace App\Http\Presenters;

use App\Models\Package;

final class PlanPresenter
{
    /**
     * Same shape as before, plus a human label for the interval.
     */
    public static function fromPackage(Package $package): array
    {
        return [
            'id' => $package->id,
            'name' => $package->name,
            'interval' => $package->interval,
            'interval_label' => config("plans.labels.{$package->interval}"),
            'price_pence' => $package->price_pence,
            'currency' => config('plans.currency'),
            'is_recurring' => (bool) $package->is_recurring,
        ];
    }
}
