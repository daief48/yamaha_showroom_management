<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GoogleReview;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class GoogleReviewController extends Controller
{
    public function index()
    {
        return view('admin.google-reviews.index', [
            'reviews' => GoogleReview::orderBy('sort')->latest('id')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('admin.google-reviews.form', [
            'review' => new GoogleReview(['is_active' => true, 'rating' => 5, 'source' => 'google', 'sort' => (int) GoogleReview::max('sort') + 1]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reviewer_name' => 'required|string|max:100',
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'required|string|max:2000',
            'source' => 'nullable|string|in:google,admin',
            'reviewed_at' => 'nullable|date',
            'sort' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;
        $data['source'] = $data['source'] ?? 'google';

        $review = GoogleReview::create($data);
        AuditLogger::log('google_review.created', $review);

        return redirect()->route('admin.google-reviews.index')->with('success', 'Review added.');
    }

    public function edit(GoogleReview $google_review)
    {
        return view('admin.google-reviews.form', ['review' => $google_review]);
    }

    public function update(Request $request, GoogleReview $google_review)
    {
        $data = $request->validate([
            'reviewer_name' => 'required|string|max:100',
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'required|string|max:2000',
            'source' => 'nullable|string|in:google,admin',
            'reviewed_at' => 'nullable|date',
            'sort' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;

        $google_review->update($data);
        AuditLogger::log('google_review.updated', $google_review);

        return redirect()->route('admin.google-reviews.index')->with('success', 'Review updated.');
    }

    public function destroy(GoogleReview $google_review)
    {
        $google_review->delete();
        AuditLogger::log('google_review.deleted', $google_review);

        return redirect()->route('admin.google-reviews.index')->with('success', 'Review deleted.');
    }
}
