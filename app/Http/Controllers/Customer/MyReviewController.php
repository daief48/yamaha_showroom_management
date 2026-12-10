<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewRequest;
use App\Models\Review;
use Illuminate\Http\Request;

class MyReviewController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function index(Request $request)
    {
        return view('customer.reviews.index', ['reviews' => $request->user()->reviews()->with('reviewable')->latest()->paginate(10)]);
    }

    public function edit(Review $review)
    {
        $this->authorize('update', $review);
        $review->load('reviewable');

        return view('customer.reviews.edit', compact('review'));
    }

    public function update(ReviewRequest $request, Review $review)
    {
        $this->authorize('update', $review);
        $auto = filter_var(setting('auto_approve_reviews', false), FILTER_VALIDATE_BOOL);
        $review->update($request->validated() + ['is_approved' => $auto]);

        return redirect()->route('customer.reviews.index')->with('success', setting('auto_approve_reviews') && filter_var(setting('auto_approve_reviews'), FILTER_VALIDATE_BOOL) ? 'Review updated.' : 'Review updated. It will appear again once approved.');
    }

    public function destroy(Review $review)
    {
        $this->authorize('delete', $review);
        $review->delete();

        return redirect()->route('customer.reviews.index')->with('success', 'Review deleted.');
    }
}
