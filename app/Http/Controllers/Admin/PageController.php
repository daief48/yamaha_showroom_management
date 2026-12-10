<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\System\PageRequest;
use App\Models\Page;
use App\Services\AuditLogger;
use App\Support\HtmlSanitizer;

class PageController extends Controller
{
    /** Core pages the storefront links to: cannot be deleted or re-slugged. */
    public const PROTECTED = ['about', 'terms', 'privacy'];

    public function index()
    {
        return view('admin.pages.index', ['pages' => Page::orderBy('title')->paginate(20), 'protected' => self::PROTECTED]);
    }

    public function create()
    {
        return view('admin.pages.form', ['page' => new Page, 'protected' => self::PROTECTED]);
    }

    public function store(PageRequest $request)
    {
        $page = Page::create(['title' => $request->title, 'slug' => $request->slug, 'body' => HtmlSanitizer::clean($request->body)]);
        AuditLogger::log('page.created', $page);

        return redirect()->route('admin.pages.index')->with('success', 'Page created.');
    }

    public function edit(Page $page)
    {
        return view('admin.pages.form', ['page' => $page, 'protected' => self::PROTECTED]);
    }

    public function update(PageRequest $request, Page $page)
    {
        $slug = in_array($page->slug, self::PROTECTED, true) ? $page->slug : $request->slug;
        $page->update(['title' => $request->title, 'slug' => $slug, 'body' => HtmlSanitizer::clean($request->body)]);
        AuditLogger::log('page.updated', $page);

        return redirect()->route('admin.pages.index')->with('success', 'Page saved.');
    }

    public function destroy(Page $page)
    {
        if (in_array($page->slug, self::PROTECTED, true)) {
            return back()->with('error', 'Core pages cannot be deleted.');
        }
        $page->delete();
        AuditLogger::log('page.deleted', $page);

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }
}
