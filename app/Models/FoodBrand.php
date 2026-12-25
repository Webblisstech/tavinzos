<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodBrand extends Model
{
    protected $table = 'food_brands';

    protected $fillable = ['name', 'image', 'price', 'is_active'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}