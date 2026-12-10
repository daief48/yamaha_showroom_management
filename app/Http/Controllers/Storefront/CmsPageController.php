<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;

/** Renders pages managed in Admin > Content > Pages (terms, privacy and any custom page). */
class CmsPageController extends Controller
{
    public function show(string $slug)
    {
        $page = Page::where('slug', $slug)->firstOrFail();

        return view('storefront.page', compact('page'));
    }
}
