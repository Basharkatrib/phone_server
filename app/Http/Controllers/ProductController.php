<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category.parent', 'user:id,name,isAdmin,is_vip', 'gallery'])
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->category_id);
            })
            ->when($request->boolean('vendor_only'), function ($query) {
                $query->whereHas('user', function ($q) {
                    $q->where('isAdmin', false);
                });
            })
            ->get();

        $products->transform(fn ($product) => $this->present($product));

        return response()->json($products);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|unique:products,name|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'stock_quantity' => 'required|numeric|min:0',
            'brand' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,png,jpeg,webp|max:2048',
            'images' => 'nullable|array|max:8',
            'images.*' => 'image|mimes:jpg,png,jpeg,webp|max:2048',
            'category_id' => 'required|exists:categories,id',
        ], [
            'name.unique' => 'المنتج موجود سابقا يرجى اختيار اسم اخر',
            'name.required' => '.اسم المنتج مطلوب ',
            'category_id.required' => '.قسم المنتج مطلوب',
        ]);

        unset($data['image'], $data['images']);

        $category = \App\Models\Category::with('user')->find($data['category_id']);
        if (
            !auth()->user()->isAdmin &&
            $category &&
            $category->user_id &&
            $category->user_id !== auth()->id() &&
            !($category->user && $category->user->isAdmin)
        ) {
            return response()->json(['message' => 'لا يمكنك إضافة منتج إلى قسم خاص بمزود آخر'], 403);
        }

        $data['discount'] = ($request->filled('discount') && (float) $request->discount > 0)
            ? $request->discount
            : null;
        $data['user_id'] = auth()->id();
        $data['image'] = null;

        $incoming = ($request->hasFile('image') ? 1 : 0) + count($this->extraImageFiles($request));
        if ($incoming < 1) {
            throw ValidationException::withMessages([
                'images' => ['صورة المنتج مطلوبة'],
            ]);
        }
        if ($incoming > 8) {
            throw ValidationException::withMessages([
                'images' => ['الحد الأقصى لصور المنتج هو 8 صور'],
            ]);
        }

        $product = Product::create($data);
        $this->syncGallery($product, $request, true);
        $product->load(['category', 'user:id,name,isAdmin,is_vip', 'gallery']);

        return response()->json($this->present($product), 201);
    }

    public function update(Request $request, product $product)
    {
        if (!auth()->user()->isAdmin && $product->user_id !== auth()->id()) {
            return response()->json(['message' => 'غير مصرح لك بتعديل هذا المنتج'], 403);
        }

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'stock_quantity' => 'sometimes|required|numeric|min:0',
            'brand' => 'sometimes|required|string|max:255',
            'image' => 'nullable|image|mimes:jpg,png,jpeg,webp|max:2048',
            'images' => 'nullable|array|max:8',
            'images.*' => 'image|mimes:jpg,png,jpeg,webp|max:2048',
            'delete_image_ids' => 'nullable|array',
            'delete_image_ids.*' => 'integer',
            'cover_image_id' => 'nullable|integer',
            'category_id' => 'sometimes|required|exists:categories,id',
        ]);

        unset($data['image'], $data['images'], $data['delete_image_ids'], $data['cover_image_id']);

        if (array_key_exists('discount', $data)) {
            $data['discount'] = ($data['discount'] !== null && (float) $data['discount'] > 0)
                ? $data['discount']
                : null;
        }

        $this->syncGallery($product, $request, false);
        $product->update($data);
        $product->refresh()->load(['category', 'user:id,name,isAdmin,is_vip', 'gallery']);

        return response()->json($this->present($product));
    }

    public function destroy(Product $product)
    {
        if (!auth()->user()->isAdmin && $product->user_id !== auth()->id()) {
            return response()->json(['message' => 'غير مصرح لك بحذف هذا المنتج'], 403);
        }

        $product->load('gallery');
        foreach ($product->gallery as $image) {
            Storage::disk('public')->delete($image->path);
        }
        if ($product->getRawOriginal('image')) {
            Storage::disk('public')->delete($product->getRawOriginal('image'));
        }

        $product->delete();

        return response()->json(['massage' => 'product delete']);
    }

    public function advancedSearch(Request $request)
    {
        $filters = $request->only([
            'search',
            'category_id',
            'min_price',
            'max_price',
            'brand',
            'sort_by',
        ]);

        $products = Product::with(['category.parent', 'user:id,name,isAdmin,is_vip', 'gallery'])
            ->filter($filters)
            ->paginate(12);

        $products->getCollection()->transform(fn ($product) => $this->present($product));

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function updateStock(Request $request, int $id)
    {
        $request->validate([
            'stock_quantity' => 'required|integer|min:0',
        ], [
            'stock_quantity.required' => 'حقل كمية المخزون مطلوب.',
            'stock_quantity.integer' => 'يجب أن تكون الكمية رقماً صحيحاً.',
            'stock_quantity.min' => 'لا يمكن أن تكون كمية المخزون أقل من صفر.',
        ]);

        $product = Product::find($id);
        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'المنتج غير موجود.',
            ], 404);
        }
        if (!auth()->user()->isAdmin && $product->user_id !== auth()->id()) {
            return response()->json([
                'status' => 'error',
                'message' => 'غير مصرح لك بتعديل مخزون هذا المنتج.',
            ], 403);
        }
        $product->stock_quantity = $request->input('stock_quantity');
        $product->save();

        return response()->json([
            'status' => 'success',
            'message' => 'تم تحديث كمية المخزون بنجاح.',
            'data' => [
                'id_products' => $product->id,
                'name' => $product->name,
                'stock_quantity' => $product->stock_quantity,
            ],
        ], 200);
    }

    public function show(int $id)
    {
        $productData = Product::with(['category', 'user:id,name,isAdmin,is_vip', 'gallery'])->find($id);

        if (!$productData) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Product details retrieved successfully',
            'data' => $this->present($productData),
        ], 200);
    }

    public function myProducts()
    {
        $user = auth()->user();
        $products = Product::where('user_id', $user->id)
            ->with(['category', 'gallery'])
            ->get()
            ->map(fn ($product) => $this->present($product));

        return response()->json($products);
    }

    private function syncGallery(Product $product, Request $request, bool $mustHaveImage): void
    {
        $this->ensureGalleryFromCover($product);

        $deleteIds = collect($request->input('delete_image_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter();

        $remainingIds = $product->gallery()->pluck('id')->diff($deleteIds);
        $coverFile = $request->hasFile('image') ? $request->file('image') : null;
        $extraFiles = $this->extraImageFiles($request);
        $total = $remainingIds->count() + ($coverFile ? 1 : 0) + count($extraFiles);
        $touchesImages = $deleteIds->isNotEmpty() || $coverFile || count($extraFiles) > 0;

        if ($total > 8) {
            throw ValidationException::withMessages([
                'images' => ['الحد الأقصى لصور المنتج هو 8 صور'],
            ]);
        }

        if (($mustHaveImage || $touchesImages) && $total < 1) {
            throw ValidationException::withMessages([
                'images' => ['صورة المنتج مطلوبة'],
            ]);
        }

        if ($deleteIds->isNotEmpty()) {
            $rows = $product->gallery()->whereIn('id', $deleteIds)->get();
            foreach ($rows as $row) {
                Storage::disk('public')->delete($row->path);
                $row->delete();
            }
        }

        if ($coverFile) {
            $product->gallery()->increment('sort_order');
            $product->gallery()->create([
                'path' => $coverFile->store('myphotoproducts', 'public'),
                'sort_order' => 0,
            ]);
        }

        $nextOrder = $product->gallery()->exists()
            ? ((int) $product->gallery()->max('sort_order')) + 1
            : 0;

        foreach ($extraFiles as $offset => $file) {
            $product->gallery()->create([
                'path' => $file->store('myphotoproducts', 'public'),
                'sort_order' => $nextOrder + $offset,
            ]);
        }

        if (!$coverFile && $request->filled('cover_image_id')) {
            $this->makeCover($product, (int) $request->input('cover_image_id'));
        }

        $cover = $product->gallery()->orderBy('sort_order')->orderBy('id')->first();
        $product->image = $cover?->path;
        $product->save();
    }

    private function extraImageFiles(Request $request): array
    {
        $extraFiles = $request->file('images');

        return is_array($extraFiles) ? array_values($extraFiles) : [];
    }

    private function ensureGalleryFromCover(Product $product): void
    {
        if ($product->gallery()->exists()) {
            return;
        }

        $raw = $product->getRawOriginal('image');
        if (!$raw || str_starts_with((string) $raw, 'http')) {
            return;
        }

        $product->gallery()->create([
            'path' => $raw,
            'sort_order' => 0,
        ]);
    }

    private function makeCover(Product $product, int $imageId): void
    {
        $cover = $product->gallery()->whereKey($imageId)->first();
        if (!$cover) {
            return;
        }

        $ordered = $product->gallery()->orderBy('sort_order')->orderBy('id')->get();
        $sort = 0;
        $cover->update(['sort_order' => $sort++]);
        foreach ($ordered as $image) {
            if ($image->id === $cover->id) {
                continue;
            }
            $image->update(['sort_order' => $sort++]);
        }
    }

    private function present(Product $product): Product
    {
        $product->loadMissing(['gallery']);

        $images = $product->gallery->map(function ($image) {
            return [
                'id' => $image->id,
                'image' => $this->publicImageUrl($image->path),
            ];
        })->values();

        $rawCover = $product->getRawOriginal('image');
        if ($images->isEmpty() && $rawCover) {
            $images = collect([[
                'id' => null,
                'image' => $this->publicImageUrl($rawCover),
            ]]);
        }

        $product->image = $rawCover
            ? $this->publicImageUrl($rawCover)
            : ($images->first()['image'] ?? null);
        $product->unsetRelation('gallery');
        $product->setAttribute('images', $images->all());

        return $product;
    }

    private function publicImageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
