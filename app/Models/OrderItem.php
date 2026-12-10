<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'orderable_type', 'orderable_id', 'name', 'sku', 'price', 'qty', 'total'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'total' => 'decimal:2', 'qty' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function orderable(): MorphTo
    {
        return $this->morphTo();
    }
}
