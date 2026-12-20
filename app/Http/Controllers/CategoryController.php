<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class CategoryController extends Controller
{
    /**
     * جلب أسماء الأقسام ومعرفاتها فقط
     */
    public function getNames()
    {
        $categories = Category::select('id', 'name')->get();

        if ($categories->isEmpty()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'لا توجد أقسام مضافة حالياً.',
                'data'    => []
            ], 200);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'تم جلب أسماء الأقسام بنجاح.',
            'data'    => $categories
        ], 200);
    }

    public function index()
    {
        $categories = Category::withCount('products')
            ->with(['user:id,name,isAdmin,is_vip', 'parent:id,name', 'children:id,parent_id,name'])
            ->get();

        $categories->map(function ($category) {
            $category->image = $this->publicImageUrl($category->image);
            return $category;
        });

        return response()->json($categories);
    }

    public function vendorCategories()
    {
        $categories = Category::where('user_id', auth()->id())
            ->withCount('products')
            ->with(['parent:id,name', 'children:id,parent_id,name'])
            ->latest()
            ->get();

        $categories->map(function ($category) {
            $category->image = $this->publicImageUrl($category->image);
            return $category;
        });

        return response()->json($categories);
    }

    public function vendorCategoryNames()
    {
        $userId = auth()->id();

        $categories = Category::select('id', 'name', 'user_id')
            ->where(function ($query) use ($userId) {
                $query->whereNull('user_id')
                    ->orWhere('user_id', $userId)
                    ->orWhereHas('user', function ($q) {
                        $q->where('isAdmin', true);
                    });
            })
            ->orderBy('name')
            ->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'تم جلب أسماء الأقسام بنجاح.',
            'data'    => $categories,
        ], 200);
    }

    // show
    public function show(Category $category, int $id)
    {
        // جلب القسم مع المنتجات واختيار أعمدة محددة للمنتج لتحسين الأداء
        $categoryData = Category::with(['products' => function ($query) {
            $query->select('id', 'category_id', 'name', 'price', 'image');
        }])->find($id);

        // التحقق من وجود القسم
        if (!$categoryData) {
            return response()->json(['message' => 'القسم غير موجود'], 404);
        }

        // إرجاع القسم وبياناته وبداخلها المنتجات المفلترة
        return response()->json([
            'category' => $categoryData
        ], 200);
    }

    // store
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255|unique:categories,name',
            'parent_id'   => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpg,png,jpeg,webp|max:2048'
        ], [
            'name.unique' => 'هذا القسم موجود بالفعل يرجى اختيار اسم آخر.',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('myphotocategories', 'public');
            $data['image'] = $path;
        }

        $data['user_id'] = auth()->id();
        $category = Category::create($data);
        $category->load('user:id,name,isAdmin,is_vip');
        $category->image = $this->publicImageUrl($category->image);

        return response()->json($category, 201);
    }

    // update
    public function update(Request $request, int $id)
    {
        $category = Category::findOrFail($id);

        if (!auth()->user()->isAdmin && $category->user_id !== auth()->id()) {
            return response()->json(['message' => 'غير مصرح لك بتعديل هذا القسم'], 403);
        }

        $data = $request->validate([
            'name'        => 'sometimes|required|string|max:255|unique:categories,name,' . $id,
            'parent_id'   => 'nullable|exists:categories,id|not_in:' . $id,
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpg,png,jpeg,webp|max:2048',
        ], [
            'name.unique' => 'هذا القسم موجود بالفعل يرجى اختيار اسم آخر.',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('myphotocategories', 'public');
            $data['image'] = $path;
        }

        $category->update($data);
        $category->refresh()->load('user:id,name,isAdmin,is_vip');
        $category->image = $this->publicImageUrl($category->image);

        return response()->json($category);
    }

    // destroy
    public function destroy(int $id)
    {
        $category = Category::findOrFail($id);

        if (!auth()->user()->isAdmin && $category->user_id !== auth()->id()) {
            return response()->json(['message' => 'غير مصرح لك بحذف هذا القسم'], 403);
        }

        $category->delete();

        return response()->json(['massage' => 'Category delete']);
    }

    /**
     * يرجع الرابط كما هو إذا كان كاملاً (مثل Unsplash)،
     * وإلا يبني رابط التخزين المحلي.
     */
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