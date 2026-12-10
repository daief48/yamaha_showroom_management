<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\BrandRequest;
use App\Models\Brand;
use App\Services\AuditLogger;
use App\Services\ImageUploader;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(private ImageUploader $uploader) {}

    public function index(Request $request)
    {
        $brands = Brand::query()->withCount(['bikes', 'products'])
            ->when($request->query('q'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->when($request->query('status'), fn ($q, $v) => $q->where('is_active', $v === 'active'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.brands.index', compact('brands'));
    }

    public function create()
    {
        return view('admin.brands.form', ['brand' => new Brand(['is_active' => true])]);
    }

    public function store(BrandRequest $request)
    {
        $data = $request->safe()->except('logo');
        if ($request->hasFile('logo')) {
            $data['logo'] = $this->uploader->store($request->file('logo'), 'uploads/brands', null, 'logo');
        }
        $brand = Brand::create($data);
        AuditLogger::log('created', $brand, ['name' => $brand->name]);

        return redirect()->route('admin.brands.index')->with('success', "Brand \"{$brand->name}\" created.");
    }

    public function edit(Brand $brand)
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(BrandRequest $request, Brand $brand)
    {
        $data = $request->safe()->except('logo');
        if ($request->hasFile('logo')) {
            $data['logo'] = $this->uploader->store($request->file('logo'), 'uploads/brands', $brand->logo, 'logo');
        }
        $brand->update($data);
        AuditLogger::log('updated', $brand, $brand->getChanges());

        return redirect()->route('admin.brands.index')->with('success', 'Brand updated.');
    }

    public function destroy(Brand $brand)
    {
        $bikes = $brand->bikes()->withTrashed()->count();
        $products = $brand->products()->withTrashed()->count();
        if ($bikes || $products) {
            return back()->with('error', "\"{$brand->name}\" is used by {$bikes} bike(s) and {$products} part(s). Reassign or remove them first, or mark the brand inactive.");
        }
        $this->uploader->delete($brand->logo);
        $brand->delete();
        AuditLogger::log('deleted', $brand, ['name' => $brand->name]);

        return redirect()->route('admin.brands.index')->with('success', 'Brand deleted.');
    }
}
