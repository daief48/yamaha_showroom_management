<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\System\VideoRequest;
use App\Models\Video;
use App\Services\AuditLogger;
use App\Services\ImageUploader;

class VideoController extends Controller
{
    public function __construct(private ImageUploader $images) {}

    public function index()
    {
        return view('admin.videos.index', ['videos' => Video::orderBy('sort')->orderBy('id')->paginate(20)]);
    }

    public function create()
    {
        return view('admin.videos.form', ['video' => new Video(['is_active' => true, 'sort' => (int) Video::max('sort') + 1])]);
    }

    public function store(VideoRequest $request)
    {
        $data = $request->safe()->except('thumbnail');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $this->images->store($request->file('thumbnail'), 'uploads/videos');
        }
        $video = Video::create($data);
        AuditLogger::log('video.created', $video);

        return redirect()->route('admin.videos.index')->with('success', 'Video created.');
    }

    public function edit(Video $video)
    {
        return view('admin.videos.form', compact('video'));
    }

    public function update(VideoRequest $request, Video $video)
    {
        $data = $request->safe()->except('thumbnail');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $this->images->store($request->file('thumbnail'), 'uploads/videos', $video->thumbnail);
        }
        $video->update($data);
        AuditLogger::log('video.updated', $video);

        return redirect()->route('admin.videos.index')->with('success', 'Video updated.');
    }

    public function destroy(Video $video)
    {
        $this->images->delete($video->thumbnail);
        $video->delete();
        AuditLogger::log('video.deleted', $video);

        return redirect()->route('admin.videos.index')->with('success', 'Video deleted.');
    }
}
