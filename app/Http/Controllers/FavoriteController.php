<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Product;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $favorites = Favorite::with(['product.category', 'product.gallery', 'product.variants'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'favorites' => $favorites,
        ]);
    }

    public function toggle(Request $request, $productId)
    {
        Product::findOrFail($productId);
        $userId = $request->user()->id;

        $existing = Favorite::where('user_id', $userId)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json([
                'is_favorite' => false,
                'message' => 'Removed from favorites',
            ]);
        }

        $favorite = Favorite::create([
            'user_id' => $userId,
            'product_id' => $productId,
        ]);

        return response()->json([
            'is_favorite' => true,
            'favorite' => $favorite,
            'message' => 'Added to favorites',
        ], 201);
    }
}
