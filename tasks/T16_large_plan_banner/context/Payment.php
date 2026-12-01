<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per successful charge. Recurring plans get a new row on each renewal,
 * so a lapsed subscriber's latest payment is simply an old one.
 *
 * @property int $id
 * @property int $user_id
 * @property int $package_id
 * @property int $amount_pence
 * @property string $status
 * @property \Illuminate\Support\Carbon $paid_at
 */
class Payment extends Model
{
    protected $casts = [
        'paid_at' => 'datetime',
        'amount_pence' => 'integer',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
