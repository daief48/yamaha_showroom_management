<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\System\FaqRequest;
use App\Models\Faq;
use App\Services\AuditLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Facades\DB;

class FaqController extends Controller
{
    public function index()
    {
        return view('admin.faqs.index', ['faqs' => Faq::orderBy('sort')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.faqs.form', ['faq' => new Faq(['is_active' => true])]);
    }

    public function store(FaqRequest $request)
    {
        $faq = Faq::create([
            'question' => $request->question,
            'answer' => HtmlSanitizer::clean($request->answer),
            'is_active' => $request->boolean('is_active'),
            'sort' => (int) Faq::max('sort') + 1,
        ]);
        AuditLogger::log('faq.created', $faq);

        return redirect()->route('admin.faqs.index')->with('success', 'FAQ added.');
    }

    public function edit(Faq $faq)
    {
        return view('admin.faqs.form', compact('faq'));
    }

    public function update(FaqRequest $request, Faq $faq)
    {
        $faq->update([
            'question' => $request->question,
            'answer' => HtmlSanitizer::clean($request->answer),
            'is_active' => $request->boolean('is_active'),
        ]);
        AuditLogger::log('faq.updated', $faq);

        return redirect()->route('admin.faqs.index')->with('success', 'FAQ updated.');
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();
        AuditLogger::log('faq.deleted', $faq);

        return redirect()->route('admin.faqs.index')->with('success', 'FAQ deleted.');
    }

    /** Swap position with the neighbour; normalises sort values first so ties never block moves. */
    public function move(Faq $faq, string $direction)
    {
        DB::transaction(function () use ($faq, $direction) {
            $ids = Faq::orderBy('sort')->orderBy('id')->lockForUpdate()->pluck('id')->all();
            $i = array_search($faq->id, $ids, true);
            $j = $direction === 'up' ? $i - 1 : $i + 1;
            if ($i === false || ! isset($ids[$j])) {
                return;
            }
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $pos => $id) {
                Faq::whereKey($id)->update(['sort' => $pos + 1]);
            }
        });

        return back();
    }
}
