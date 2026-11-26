<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Precio ponderado especial para una marca en una puerta.
 * Si existe, reemplaza a brands.weighted_price para esa combinación.
 */
class DoorWeightedPrice extends Model
{
    protected $fillable = [
        'brand',
        'point_of_sale',
        'weighted_price',
    ];
}
