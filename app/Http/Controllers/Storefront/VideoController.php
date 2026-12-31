<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Video;
use Illuminate\Support\Facades\Schema;

class VideoController extends Controller
{
    public function index()
    {
        $videos = Schema::hasTable('videos') ? Video::active()->get() : collect();

        return view('storefront.videos.index', compact('videos'));
    }
}
