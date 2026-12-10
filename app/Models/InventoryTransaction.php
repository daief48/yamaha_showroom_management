<?php

namespace App\Models;

use App\Enums\InventoryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryTransaction extends Model
{
    protected $fillable = ['inventoriable_type', 'inventoriable_id', 'type', 'quantity', 'balance_after', 'reference', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['type' => InventoryType::class, 'quantity' => 'integer', 'balance_after' => 'integer'];
    }

    /** Bike or Product. */
    public function inventoriable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
