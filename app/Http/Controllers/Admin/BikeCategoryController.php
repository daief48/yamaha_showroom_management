<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\BikeCategoryRequest;
use App\Models\BikeCategory;
use App\Services\AuditLogger;
use App\Services\ImageUploader;
use Illuminate\Http\Request;

class BikeCategoryController extends Controller
{
    public function __construct(private ImageUploader $uploader) {}

    public function index(Request $request)
    {
        $categories = BikeCategory::query()->withCount('bikes')
            ->when($request->query('q'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->when($request->query('status'), fn ($q, $v) => $q->where('is_active', $v === 'active'))
            ->ordered()->paginate(15)->withQueryString();

        return view('admin.bike-categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.bike-categories.form', ['category' => new BikeCategory(['is_active' => true, 'sort' => 0])]);
    }

    public function store(BikeCategoryRequest $request)
    {
        $data = $request->safe()->except('image');
        if ($request->hasFile('image')) {
            $data['image'] = $this->uploader->store($request->file('image'), 'uploads/categories');
        }
        $category = BikeCategory::create($data);
        AuditLogger::log('created', $category, ['name' => $category->name]);

        return redirect()->route('admin.bike-categories.index')->with('success', "Category \"{$category->name}\" created.");
    }

    public function edit(BikeCategory $bikeCategory)
    {
        return view('admin.bike-categories.form', ['category' => $bikeCategory]);
    }

    public function update(BikeCategoryRequest $request, BikeCategory $bikeCategory)
    {
        $data = $request->safe()->except('image');
        if ($request->hasFile('image')) {
            $data['image'] = $this->uploader->store($request->file('image'), 'uploads/categories', $bikeCategory->image);
        }
        $bikeCategory->update($data);
        AuditLogger::log('updated', $bikeCategory, $bikeCategory->getChanges());

        return redirect()->route('admin.bike-categories.index')->with('success', 'Category updated.');
    }

    public function destroy(BikeCategory $bikeCategory)
    {
        $n = $bikeCategory->bikes()->withTrashed()->count();
        if ($n) {
            return back()->with('error', "\"{$bikeCategory->name}\" has {$n} bike(s). Move them to another category first, or mark it inactive.");
        }
        $this->uploader->delete($bikeCategory->image);
        $bikeCategory->delete();
        AuditLogger::log('deleted', $bikeCategory, ['name' => $bikeCategory->name]);

        return redirect()->route('admin.bike-categories.index')->with('success', 'Category deleted.');
    }
}
