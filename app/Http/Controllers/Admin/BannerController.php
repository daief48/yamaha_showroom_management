<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\System\BannerRequest;
use App\Models\Banner;
use App\Services\AuditLogger;
use App\Services\ImageUploader;

class BannerController extends Controller
{
    public function __construct(private ImageUploader $images) {}

    public function index()
    {
        return view('admin.banners.index', ['banners' => Banner::orderBy('sort')->orderBy('id')->paginate(20)]);
    }

    public function create()
    {
        return view('admin.banners.form', ['banner' => new Banner(['is_active' => true, 'sort' => (int) Banner::max('sort') + 1])]);
    }

    public function store(BannerRequest $request)
    {
        $data = $request->safe()->except('image');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;
        $data['image'] = $this->images->store($request->file('image'), 'uploads/banners');
        $banner = Banner::create($data);
        AuditLogger::log('banner.created', $banner);

        return redirect()->route('admin.banners.index')->with('success', 'Banner created.');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function update(BannerRequest $request, Banner $banner)
    {
        $data = $request->safe()->except('image');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;
        if ($request->hasFile('image')) {
            $data['image'] = $this->images->store($request->file('image'), 'uploads/banners', $banner->image);
        }
        $banner->update($data);
        AuditLogger::log('banner.updated', $banner);

        return redirect()->route('admin.banners.index')->with('success', 'Banner updated.');
    }

    public function destroy(Banner $banner)
    {
        $this->images->delete($banner->image);
        $banner->delete();
        AuditLogger::log('banner.deleted', $banner);

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted.');
    }
}
