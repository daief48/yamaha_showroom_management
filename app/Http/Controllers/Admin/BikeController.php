<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BikeCondition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\BikeRequest;
use App\Models\Bike;
use App\Models\BikeCategory;
use App\Models\BikeImage;
use App\Models\Brand;
use App\Services\AuditLogger;
use App\Services\Catalog\GalleryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BikeController extends Controller
{
    public function __construct(private GalleryService $gallery) {}

    public function index(Request $request)
    {
        $bikes = Bike::query()->with(['brand', 'category'])
            ->search($request->query('q'))
            ->when($request->query('brand'), fn ($q, $v) => $q->where('brand_id', $v))
            ->when($request->query('category'), fn ($q, $v) => $q->where('bike_category_id', $v))
            ->when($request->query('condition'), fn ($q, $v) => $q->where('condition', $v))
            ->when($request->query('stock'), fn ($q, $v) => match ($v) {
                'in' => $q->where('stock', '>', 0),
                'low' => $q->whereBetween('stock', [1, 1]),
                'out' => $q->where('stock', 0),
                default => $q,
            })
            ->when($request->query('status'), fn ($q, $v) => $q->where('is_active', $v === 'active'))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.bikes.index', [
            'bikes' => $bikes,
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'categories' => BikeCategory::ordered()->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('admin.bikes.form', $this->formData(new Bike(['condition' => 'new', 'is_active' => true, 'stock' => 0])));
    }

    public function store(BikeRequest $request)
    {
        $bike = DB::transaction(function () use ($request) {
            $bike = Bike::create($this->attributes($request));
            $this->syncSpecs($bike, $request->validated('specs', []));
            $this->gallery->sync($bike, $request, 'uploads/bikes');

            return $bike;
        });
        AuditLogger::log('created', $bike, ['name' => $bike->name, 'price' => $bike->price]);

        return redirect()->route('admin.bikes.edit', $bike)->with('success', "Bike \"{$bike->name}\" created.");
    }

    public function edit(Bike $bike)
    {
        return view('admin.bikes.form', $this->formData($bike->load(['images', 'specifications'])));
    }

    public function update(BikeRequest $request, Bike $bike)
    {
        DB::transaction(function () use ($request, $bike) {
            $bike->fill($this->attributes($request, $bike));
            $changes = collect($bike->getDirty())->map(fn ($new, $k) => ['old' => $bike->getOriginal($k), 'new' => $new])->all();
            $bike->save();
            $this->syncSpecs($bike, $request->validated('specs', []));
            $this->gallery->sync($bike, $request, 'uploads/bikes');
            AuditLogger::log('updated', $bike, $changes);
        });

        return redirect()->route('admin.bikes.edit', $bike)->with('success', 'Bike updated.');
    }

    public function destroy(Bike $bike)
    {
        $name = $bike->name;
        $bike->delete(); // soft delete: bookings, orders & history keep their reference
        AuditLogger::log('deleted', $bike, ['name' => $name]);

        return redirect()->route('admin.bikes.index')->with('success', "Bike \"{$name}\" deleted.");
    }

    public function destroyImage(Bike $bike, int $image)
    {
        $img = $bike->images()->whereKey($image)->firstOrFail();
        $this->gallery->removeImage($bike, $img);

        return back()->with('success', 'Image removed.');
    }

    private function attributes(BikeRequest $request, ?Bike $bike = null): array
    {
        $data = $request->safe()->except(['thumbnail', 'images', 'remove_images', 'image_order', 'cover_image_id', 'specs']);
        if ($request->input('condition') !== BikeCondition::Used->value) {
            $data['used_km'] = $data['owner_count'] = $data['reg_year'] = null;
        }
        // stock changes on an existing bike must go through the inventory ledger
        if ($bike) {
            if ((int) $data['stock'] !== (int) $bike->stock) {
                app(\App\Services\InventoryService::class)->adjustTo($bike, (int) $data['stock'], 'Edited on bike form', auth()->id());
            }
            unset($data['stock']);
        }

        return $data;
    }

    private function syncSpecs(Bike $bike, array $specs): void
    {
        $bike->specifications()->delete();
        foreach (array_values($specs) as $i => $s) {
            $bike->specifications()->create(['group' => $s['group'] ?: 'General', 'key' => $s['key'], 'value' => $s['value'], 'sort' => $i]);
        }
    }

    private function formData(Bike $bike): array
    {
        return [
            'bike' => $bike,
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'categories' => BikeCategory::ordered()->get(['id', 'name']),
        ];
    }
}
