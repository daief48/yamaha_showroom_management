<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BikeSpecification extends Model
{
    protected $fillable = ['bike_id', 'group', 'key', 'value', 'sort'];

    public function bike(): BelongsTo
    {
        return $this->belongsTo(Bike::class);
    }
}
