<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'driver_id',
        'delivery_cost',
        'part_cost',
        'full_cost',
        'status',
        'cancel_by',
        'cancel_reason',
        'confirmation_email_sent_at'
    ];

    public function orderItems() : HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function user() : BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function driver() : BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

}
