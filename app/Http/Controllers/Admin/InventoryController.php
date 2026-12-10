<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InventoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\InventoryAdjustRequest;
use App\Models\Bike;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use RuntimeException;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'bikes' ? 'bikes' : 'parts';
        $filter = $request->query('filter');
        $q = $request->query('q');

        if ($tab === 'parts') {
            $items = Product::query()->with('category:id,name')->search($q)
                ->when($filter === 'low', fn ($w) => $w->lowStock()->where('stock', '>', 0))
                ->when($filter === 'out', fn ($w) => $w->where('stock', 0))
                ->orderBy('stock')->orderBy('name');
        } else {
            $items = Bike::query()->with('brand:id,name')->search($q)
                ->when($filter === 'low', fn ($w) => $w->where('stock', 1))
                ->when($filter === 'out', fn ($w) => $w->where('stock', 0))
                ->orderBy('stock')->orderBy('name');
        }

        return view('admin.inventory.index', [
            'tab' => $tab,
            'items' => $items->paginate(20)->withQueryString(),
            'counts' => [
                'parts_low' => Product::lowStock()->where('stock', '>', 0)->count(),
                'parts_out' => Product::where('stock', 0)->count(),
                'bikes_low' => Bike::where('stock', 1)->count(),
                'bikes_out' => Bike::where('stock', 0)->count(),
            ],
        ]);
    }

    public function adjust(InventoryAdjustRequest $request, InventoryService $inventory, string $type, int $id)
    {
        $item = $type === 'bike' ? Bike::findOrFail($id) : Product::findOrFail($id);
        $qty = (int) $request->validated('quantity');
        $action = $request->validated('action');
        $note = $request->validated('note');

        if ($action !== 'set' && $qty < 1) {
            return back()->withInput()->with('error', 'Enter a quantity of at least 1.');
        }

        $before = (int) $item->stock;
        try {
            match ($action) {
                'add' => $inventory->increase($item, $qty, InventoryType::Purchase, null, $note ?: 'Stock purchase', auth()->id()),
                'remove' => $inventory->decrease($item, $qty, InventoryType::Adjustment, null, $note ?: 'Stock removed', auth()->id()),
                'set' => $inventory->adjustTo($item, $qty, $note ?: 'Manual stock count', auth()->id()),
            };
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AuditLogger::log('stock_adjusted', $item, ['stock' => ['old' => $before, 'new' => (int) $item->stock], 'action' => $action, 'note' => $note]);

        return back()->with('success', "{$item->name}: stock {$before} → {$item->stock}.");
    }

    public function transactions(Request $request)
    {
        $transactions = $this->filtered($request)->paginate(25)->withQueryString();

        return view('admin.inventory.transactions', ['transactions' => $transactions, 'types' => InventoryType::options()]);
    }

    public function export(Request $request)
    {
        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Item type', 'Item', 'SKU', 'Type', 'Quantity', 'Balance after', 'Reference', 'Note', 'User']);
            $query->lazyById(500, 'inventory_transactions.id', 'id')->each(function ($t) use ($out) {
                $i = $t->inventoriable;
                fputcsv($out, [
                    $t->created_at?->format('Y-m-d H:i'), $t->inventoriable_type, $i?->name ?? 'Deleted item', $i?->sku,
                    $t->type->label(), $t->quantity, $t->balance_after, $t->reference, $t->note, $t->user?->name,
                ]);
            });
            fclose($out);
        }, 'inventory-ledger-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function filtered(Request $request)
    {
        return InventoryTransaction::query()
            ->with(['user:id,name', 'inventoriable' => function (MorphTo $m) {
                $m->constrain([Bike::class => fn ($q) => $q->withTrashed(), Product::class => fn ($q) => $q->withTrashed()]);
            }])
            ->when($request->query('type'), fn ($q, $v) => $q->where('type', $v))
            ->when(in_array($request->query('item_type'), ['bike', 'product'], true), fn ($q) => $q->where('inventoriable_type', $request->query('item_type')))
            ->when($request->query('item_id'), fn ($q, $v) => $q->where('inventoriable_id', (int) $v))
            ->when($request->query('q'), fn ($q, $v) => $q->where(function ($w) use ($v) {
                $w->whereHasMorph('inventoriable', [Bike::class, Product::class], fn ($m) => $m->withTrashed()->where('name', 'like', "%{$v}%"))
                    ->orWhere('reference', 'like', "%{$v}%");
            }))
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest('id');
    }
}
