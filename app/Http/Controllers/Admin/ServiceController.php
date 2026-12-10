<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ops\ServiceCategoryRequest;
use App\Http\Requests\Admin\Ops\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\AuditLogger;
use App\Services\ImageUploader;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $services = Service::query()->with('serviceCategory')->withCount('bookings')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.trim($request->string('q')).'%'))
            ->when($request->filled('type'), fn ($q) => $q->where('is_package', $request->string('type') === 'package'))
            ->when($request->filled('category'), fn ($q) => $q->where('service_category_id', $request->integer('category')))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->orderByDesc('is_package')->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.services.index', ['services' => $services, 'categories' => ServiceCategory::orderBy('sort')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.services.form', ['service' => new Service(['is_active' => true, 'duration_minutes' => 60]), 'categories' => ServiceCategory::active()->orderBy('name')->get()]);
    }

    public function store(ServiceRequest $request, ImageUploader $images)
    {
        $data = $this->payload($request);
        if ($request->hasFile('image')) {
            $data['image'] = $images->store($request->file('image'), 'services');
        }
        $service = Service::create($data);
        AuditLogger::log('service.created', $service);

        return redirect()->route('admin.services.index')->with('success', "Service \"{$service->name}\" created.");
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', ['service' => $service, 'categories' => ServiceCategory::active()->orderBy('name')->get()]);
    }

    public function update(ServiceRequest $request, Service $service, ImageUploader $images)
    {
        $data = $this->payload($request);
        if ($request->hasFile('image')) {
            $data['image'] = $images->store($request->file('image'), 'services', $service->image);
        }
        $service->update($data);
        AuditLogger::log('service.updated', $service);

        return redirect()->route('admin.services.index')->with('success', 'Service updated.');
    }

    public function destroy(Service $service)
    {
        if ($service->bookings()->exists()) {
            $service->update(['is_active' => false]);

            return back()->with('warning', 'This service has bookings, so it was deactivated instead of deleted.');
        }
        $service->delete();
        AuditLogger::log('service.deleted', $service);

        return redirect()->route('admin.services.index')->with('success', 'Service deleted.');
    }

    private function payload(ServiceRequest $request): array
    {
        $data = collect($request->validated())->except('image')->all();
        $data['includes'] = $data['is_package'] ? array_values($data['includes'] ?? []) : null;
        $data['category'] = ($data['service_category_id'] ?? null) ? ServiceCategory::find($data['service_category_id'])?->name : null;

        return $data;
    }

    // ---- Categories ----
    public function categories()
    {
        return view('admin.services.categories', ['categories' => ServiceCategory::withCount('services')->orderBy('sort')->orderBy('name')->get()]);
    }

    public function storeCategory(ServiceCategoryRequest $request)
    {
        ServiceCategory::create($request->validated() + ['sort' => 0]);

        return back()->with('success', 'Category added.');
    }

    public function updateCategory(ServiceCategoryRequest $request, ServiceCategory $category)
    {
        $category->update($request->validated());
        Service::where('service_category_id', $category->id)->update(['category' => $category->name]);

        return back()->with('success', 'Category updated.');
    }

    public function destroyCategory(ServiceCategory $category)
    {
        if ($category->services()->exists()) {
            return back()->with('error', 'Move or delete the services in this category first.');
        }
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
