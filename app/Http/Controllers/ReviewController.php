<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index($productId)
    {
        Product::findOrFail($productId);

        $reviews = Review::with('user:id,name')
            ->where('product_id', $productId)
            ->where('is_approved', true)
            ->latest()
            ->get();

        $avgRating = $reviews->avg('rating');

        return response()->json([
            'reviews' => $reviews,
            'average_rating' => $avgRating ? round($avgRating, 1) : 0,
            'total_reviews' => $reviews->count(),
        ]);
    }

    public function store(Request $request, $productId)
    {
        Product::findOrFail($productId);

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $review = Review::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'product_id' => $productId,
            ],
            [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'is_approved' => true,
            ]
        );

        return response()->json([
            'review' => $review->load('user:id,name'),
            'message' => 'Review saved successfully',
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        $review = Review::findOrFail($id);
        $user = $request->user();

        if ($review->user_id !== $user->id && ($user->role ?? null) !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $review->delete();

        return response()->json(['message' => 'Review deleted']);
    }
}
