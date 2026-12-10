<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\ProductCategoryRequest;
use App\Models\ProductCategory;
use App\Services\AuditLogger;
use App\Services\ImageUploader;
use Illuminate\Http\Request;

class ProductCategoryController extends Controller
{
    public function __construct(private ImageUploader $uploader) {}

    public function index(Request $request)
    {
        $categories = ProductCategory::query()->with('parent')->withCount(['products', 'children'])
            ->when($request->query('q'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->when($request->query('status'), fn ($q, $v) => $q->where('is_active', $v === 'active'))
            ->orderByRaw('COALESCE(parent_id, id), parent_id IS NOT NULL, sort, name')
            ->paginate(20)->withQueryString();

        return view('admin.product-categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.product-categories.form', ['category' => new ProductCategory(['is_active' => true, 'sort' => 0]), 'parents' => $this->parents()]);
    }

    public function store(ProductCategoryRequest $request)
    {
        $data = $request->safe()->except('image');
        if ($request->hasFile('image')) {
            $data['image'] = $this->uploader->store($request->file('image'), 'uploads/categories');
        }
        $category = ProductCategory::create($data);
        AuditLogger::log('created', $category, ['name' => $category->name]);

        return redirect()->route('admin.product-categories.index')->with('success', "Category \"{$category->name}\" created.");
    }

    public function edit(ProductCategory $productCategory)
    {
        return view('admin.product-categories.form', ['category' => $productCategory, 'parents' => $this->parents($productCategory)]);
    }

    public function update(ProductCategoryRequest $request, ProductCategory $productCategory)
    {
        $data = $request->safe()->except('image');
        if ($request->hasFile('image')) {
            $data['image'] = $this->uploader->store($request->file('image'), 'uploads/categories', $productCategory->image);
        }
        $productCategory->update($data);
        AuditLogger::log('updated', $productCategory, $productCategory->getChanges());

        return redirect()->route('admin.product-categories.index')->with('success', 'Category updated.');
    }

    public function destroy(ProductCategory $productCategory)
    {
        $products = $productCategory->products()->withTrashed()->count();
        $children = $productCategory->children()->count();
        if ($products || $children) {
            return back()->with('error', "\"{$productCategory->name}\" still has {$products} part(s) and {$children} sub-categor".($children === 1 ? 'y' : 'ies').'. Move or remove them first, or mark it inactive.');
        }
        $this->uploader->delete($productCategory->image);
        $productCategory->delete();
        AuditLogger::log('deleted', $productCategory, ['name' => $productCategory->name]);

        return redirect()->route('admin.product-categories.index')->with('success', 'Category deleted.');
    }

    private function parents(?ProductCategory $except = null)
    {
        return ProductCategory::query()->when($except, fn ($q) => $q->where('id', '!=', $except->id))->orderBy('name')->get(['id', 'name', 'parent_id']);
    }
}
