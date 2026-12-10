<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\ProductRequest;
use App\Models\Bike;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\AuditLogger;
use App\Services\Catalog\GalleryService;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function __construct(private GalleryService $gallery) {}

    public function index(Request $request)
    {
        $products = Product::query()->with(['category', 'brand'])
            ->search($request->query('q'))
            ->when($request->query('category'), fn ($q, $v) => $q->where('product_category_id', $v))
            ->when($request->query('brand'), fn ($q, $v) => $q->where('brand_id', $v))
            ->when($request->query('stock'), fn ($q, $v) => match ($v) {
                'in' => $q->where('stock', '>', 0),
                'low' => $q->lowStock()->where('stock', '>', 0),
                'out' => $q->where('stock', 0),
                default => $q,
            })
            ->when($request->query('status'), fn ($q, $v) => $q->where('is_active', $v === 'active'))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => ProductCategory::orderBy('name')->get(['id', 'name']),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('admin.products.form', $this->formData(new Product(['is_active' => true, 'stock' => 0, 'low_stock_threshold' => 5])));
    }

    public function store(ProductRequest $request)
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($request->safe()->except(['thumbnail', 'images', 'remove_images', 'image_order', 'cover_image_id', 'compatible_bikes']));
            $product->compatibleBikes()->sync($request->validated('compatible_bikes', []));
            $this->gallery->sync($product, $request, 'uploads/products');

            return $product;
        });
        AuditLogger::log('created', $product, ['name' => $product->name, 'sku' => $product->sku]);

        return redirect()->route('admin.products.edit', $product)->with('success', "Part \"{$product->name}\" created.");
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', $this->formData($product->load(['images', 'compatibleBikes:id'])));
    }

    public function update(ProductRequest $request, Product $product)
    {
        DB::transaction(function () use ($request, $product) {
            $data = $request->safe()->except(['thumbnail', 'images', 'remove_images', 'image_order', 'cover_image_id', 'compatible_bikes']);
            if ((int) $data['stock'] !== (int) $product->stock) {
                app(InventoryService::class)->adjustTo($product, (int) $data['stock'], 'Edited on part form', auth()->id());
            }
            unset($data['stock']);
            $product->fill($data);
            $changes = collect($product->getDirty())->map(fn ($new, $k) => ['old' => $product->getOriginal($k), 'new' => $new])->all();
            $product->save();
            $product->compatibleBikes()->sync($request->validated('compatible_bikes', []));
            $this->gallery->sync($product, $request, 'uploads/products');
            AuditLogger::log('updated', $product, $changes);
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Part updated.');
    }

    public function destroy(Product $product)
    {
        $name = $product->name;
        $product->delete();
        AuditLogger::log('deleted', $product, ['name' => $name]);

        return redirect()->route('admin.products.index')->with('success', "Part \"{$name}\" deleted.");
    }

    public function destroyImage(Product $product, int $image)
    {
        $this->gallery->removeImage($product, $product->images()->whereKey($image)->firstOrFail());

        return back()->with('success', 'Image removed.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => ProductCategory::with('parent')->orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'bikes' => Bike::with('brand:id,name')->orderBy('name')->get(['id', 'name', 'brand_id', 'model_year']),
        ];
    }
}
