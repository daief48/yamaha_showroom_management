<?php

namespace App\Services;

use App\Enums\InventoryType;
use App\Models\InventoryTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Safe stock mutations. Always call inside (or let it open) a DB transaction.
 * $item is a Product or Bike. $quantity is a positive number; direction comes from $type.
 */
class InventoryService
{
    /** Decrease stock with a row lock; throws RuntimeException when insufficient (prevents overselling). */
    public function decrease(Model $item, int $quantity, InventoryType $type, ?string $reference = null, ?string $note = null, ?int $userId = null): InventoryTransaction
    {
        return DB::transaction(function () use ($item, $quantity, $type, $reference, $note, $userId) {
            $locked = $item::query()->lockForUpdate()->findOrFail($item->getKey());
            if ($locked->stock < $quantity) {
                throw new RuntimeException("Insufficient stock for {$locked->name} (available {$locked->stock}).");
            }
            $locked->decrement('stock', $quantity);
            $item->stock = $locked->stock; // already decremented in-memory by decrement()

            return $this->record($locked, -$quantity, $type, $item->stock, $reference, $note, $userId);
        });
    }

    /** Increase stock (purchase, return, cancelled order restock). */
    public function increase(Model $item, int $quantity, InventoryType $type, ?string $reference = null, ?string $note = null, ?int $userId = null): InventoryTransaction
    {
        return DB::transaction(function () use ($item, $quantity, $type, $reference, $note, $userId) {
            $locked = $item::query()->lockForUpdate()->findOrFail($item->getKey());
            $locked->increment('stock', $quantity);
            $item->stock = $locked->stock; // already incremented in-memory by increment()

            return $this->record($locked, $quantity, $type, $item->stock, $reference, $note, $userId);
        });
    }

    /** Set absolute stock level (manual adjustment). */
    public function adjustTo(Model $item, int $newStock, ?string $note = null, ?int $userId = null): InventoryTransaction
    {
        return DB::transaction(function () use ($item, $newStock, $note, $userId) {
            $locked = $item::query()->lockForUpdate()->findOrFail($item->getKey());
            $delta = $newStock - $locked->stock;
            $locked->update(['stock' => $newStock]);
            $item->stock = $newStock;

            return $this->record($locked, $delta, InventoryType::Adjustment, $newStock, null, $note, $userId);
        });
    }

    private function record(Model $item, int $delta, InventoryType $type, int $balance, ?string $ref, ?string $note, ?int $userId): InventoryTransaction
    {
        return InventoryTransaction::create([
            'inventoriable_type' => $item->getMorphClass(),
            'inventoriable_id' => $item->getKey(),
            'type' => $type,
            'quantity' => $delta,
            'balance_after' => $balance,
            'reference' => $ref,
            'note' => $note,
            'user_id' => $userId ?? auth()->id(),
        ]);
    }
}
