<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ops\ReviewReplyRequest;
use App\Models\Review;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = Review::query()->with(['user:id,name', 'reviewable'])
            ->when($request->string('status')->toString() === 'pending', fn ($q) => $q->where('is_approved', false))
            ->when($request->string('status')->toString() === 'approved', fn ($q) => $q->where('is_approved', true))
            ->when($request->filled('rating'), fn ($q) => $q->where('rating', $request->integer('rating')))
            ->when($request->filled('type'), fn ($q) => $q->where('reviewable_type', $request->string('type')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.trim($request->string('q')).'%';
                $q->where(fn ($w) => $w->where('title', 'like', $t)->orWhere('body', 'like', $t)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $t)));
            })
            ->latest()->paginate(15)->withQueryString();

        return view('admin.reviews.index', ['reviews' => $reviews, 'pendingCount' => Review::where('is_approved', false)->count()]);
    }

    public function approve(Review $review)
    {
        $review->update(['is_approved' => true]);
        AuditLogger::log('review.approved', $review);

        return back()->with('success', 'Review approved and now public.');
    }

    public function reject(Review $review)
    {
        $review->update(['is_approved' => false]);
        AuditLogger::log('review.rejected', $review);

        return back()->with('success', 'Review hidden from the storefront.');
    }

    public function reply(ReviewReplyRequest $request, Review $review)
    {
        $reply = trim((string) $request->validated('admin_reply'));
        $review->forceFill(['admin_reply' => $reply ?: null, 'admin_replied_at' => $reply ? now() : null])->save();

        return back()->with('success', $reply ? 'Reply saved.' : 'Reply removed.');
    }

    public function destroy(Review $review)
    {
        $review->delete();
        AuditLogger::log('review.deleted', $review);

        return back()->with('success', 'Review deleted.');
    }
}
