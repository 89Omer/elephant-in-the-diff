<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $interval  one of config('plans.intervals')
 * @property int $price_pence
 * @property bool $is_recurring
 * @property bool $is_active
 * @property int $sort_order
 */
class Package extends Model
{
    protected $casts = [
        'is_recurring' => 'boolean',
        'is_active' => 'boolean',
        'price_pence' => 'integer',
    ];
}
