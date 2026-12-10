<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index()
    {
        return view('service.index', [
            'categories' => ServiceCategory::where('is_active', true)->withCount(['services' => fn ($q) => $q->active()->singles()])->orderBy('sort')->get(),
            'services' => Service::active()->singles()->orderBy('base_price')->take(6)->get(),
            'packages' => Service::active()->packages()->orderBy('base_price')->take(3)->get(),
        ]);
    }

    public function packages(Request $request)
    {
        $category = $request->query('category');
        $packages = Service::active()->packages()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderBy('base_price')->get();
        $singles = Service::active()->singles()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderBy('base_price')->get();
        $categories = Service::active()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return view('service.packages', compact('packages', 'singles', 'categories', 'category'));
    }

    public function show(Service $service)
    {
        abort_unless($service->is_active, 404);
        $related = Service::active()->where('id', '!=', $service->id)->where('is_package', $service->is_package)->take(3)->get();

        return view('service.show', compact('service', 'related'));
    }
}
