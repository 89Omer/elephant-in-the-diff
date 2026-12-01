<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Created through the admin panel via App\Admin\CouponForm::toRecord().
 *
 * @property int $id
 * @property string $code
 * @property int $package_id
 * @property array $other  expiry, percent_off, one_time
 */
class Coupon extends Model
{
    protected $fillable = ['code', 'package_id', 'other'];

    protected $casts = [
        'other' => 'array',
        'package_id' => 'integer',
    ];
}
