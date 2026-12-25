<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    protected $fillable = [
        'user_id', 'tracking_id', 'status',
        'sender_name', 'sender_email', 'sender_address', 'sender_contact', 'dispatch_location',
        'receiver_name', 'receiver_address', 'receiver_email', 'receiver_contact', 'destination',
        'carrier_key', 'carrier_name',
        'package_description', 'weight', 'quantity', 'shipment_mode', 'payment_mode',
        'dispatch_date', 'estimated_delivery_date', 'delivery_time',
        'api_response',
    ];

    protected $casts = [
        'dispatch_date' => 'date',
        'estimated_delivery_date' => 'date',
        'api_response' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}