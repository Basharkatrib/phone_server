<?php

namespace App\Http\Controllers;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
//use Illuminate\Http\Support\Facades\Validator;
class ProductController extends Controller
{

public function index(Request $request)
{
    $products = Product::with(['category', 'user:id,name,isAdmin,is_vip'])
        ->when($request->filled('category_id'), function ($query) use ($request) {
            $query->where('category_id', $request->category_id);
        })
        ->when($request->boolean('vendor_only'), function ($query) {
            $query->whereHas('user', function ($q) {
                $q->where('isAdmin', false);
            });
        })
        ->get();

        $products->transform(function ($product) {
        $product->image = $product->image
            ? asset('storage/'. $product->image)
            : null;

        return $product;
    });

    return response()->json($products);
}
    public function store(Request $request)
    {
      $data=$request->validate([
        'name'=>'required|string|unique:products,name|max:255',
        'description'=>'nullable|string',
        'price'=>'required|numeric|min:0',
        'discount'=>'nullable|numeric|min:0',
        'stock_quantity'=>'required|numeric|min:0',
        'brand'=>'required|string|max:255',
        'image'=>'required|image|mimes:jpg,png,jpeg,webp|max:2048',
        'category_id'=>'required|exists:categories,id'
        ],[
            'name.unique'=>'المنتج موجود سابقا يرجى اختيار اسم اخر',
            'name.required'=>'.اسم المنتج مطلوب ',
            'category_id.required'=>'.قسم المنتج مطلوب',
        ]
        );
         if ($request->hasFile('image')){
           $path= $request->file('image')->store('myphotoproducts','public');
           $data['image']=$path;
        }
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
        $product=Product::create($data);
        $product->load(['category', 'user:id,name,isAdmin,is_vip']);
        return response()->json($product,201);

    }
     public function update(Request $request,product $product)
     {
        if (!auth()->user()->isAdmin && $product->user_id !== auth()->id()) {
            return response()->json(['message' => 'غير مصرح لك بتعديل هذا المنتج'], 403);
        }

        $data=$request->validate([
        'name'          =>'sometimes|required|string|max:255',
        'description'   =>'nullable|string',
        'price'         =>'sometimes|required|numeric|min:0',
        'discount'      =>'nullable|numeric|min:0',
        'stock_quantity'=>'sometimes|required|numeric|min:0',
        'brand'         =>'sometimes|required|string|max:255',
        'image'         =>'nullable',
        'category_id'   =>'sometimes|required|exists:categories,id'
        ]);
         if ($request->hasFile('image')){
           $path= $request->file('image')->store('myphotoproducts','public');
           $data['image']=$path;
        }
        if (array_key_exists('discount', $data)) {
            $data['discount'] = ($data['discount'] !== null && (float) $data['discount'] > 0)
                ? $data['discount']
                : null;
        }
        $product->update($data);
        $product->refresh()->load(['category', 'user:id,name,isAdmin,is_vip']);
        return response()->json($product);
     }
      public function destroy( Product $product)
    {
     if (!auth()->user()->isAdmin && $product->user_id !== auth()->id()) {
         return response()->json(['message' => 'غير مصرح لك بحذف هذا المنتج'], 403);
     }
     $product->delete();
     return response()->json(['massage'=>'product delete']);
    }


public function advancedSearch(Request $request)
{
    $filters = $request->only([
        'search',
        'category_id',
        'min_price',
        'max_price',
        'brand',
        'sort_by'
    ]);
    $products = Product::filter($filters)->paginate(12);
    return response()->json([
        'success' => true,
        'data' => $products
    ]);
}
    public function updateStock(Request $request, int $id)
    {
        $request->validate([
            'stock_quantity' => 'required|integer|min:0',
        ], [
            'stock_quantity.required' => 'حقل كمية المخزون مطلوب.',
            'stock_quantity.integer'  => 'يجب أن تكون الكمية رقماً صحيحاً.',
            'stock_quantity.min'      => 'لا يمكن أن تكون كمية المخزون أقل من صفر.',
        ]);

        $product = Product::find($id);
        if (!$product) {
            return response()->json([
                'status'  => 'error',
                'message' => 'المنتج غير موجود.'
            ], 404);
        }
        if (!auth()->user()->isAdmin && $product->user_id !== auth()->id()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'غير مصرح لك بتعديل مخزون هذا المنتج.'
            ], 403);
        }
        $product->stock_quantity = $request->input('stock_quantity');
        $product->save();
        return response()->json([
            'status'  => 'success',
            'message' => 'تم تحديث كمية المخزون بنجاح.',
            'data'    => [
                'id_products'    => $product->id,
                'name'           => $product->name,
                'stock_quantity' => $product->stock_quantity
            ]
        ], 200);
    }

public function show(int $id)
{
    $productData = Product::with(['category', 'user:id,name,isAdmin,is_vip'])->find($id);

    if (!$productData) {
        return response()->json([
            'status' => false,
            'message' => 'Product not found'
        ], 404);
    }

$productData->image = $productData->image
        ? asset('storage/' . $productData->image)
        : null;

    return response()->json([
        'status' => true,
        'message' => 'Product details retrieved successfully',
        'data' => $productData
    ], 200);
}

public function myProducts()
{
    $user = auth()->user();
    $products = Product::where('user_id', $user->id)->with('category')->get();

    $products->transform(function ($product) {
        // Return the relative path as-is, let frontend construct full URL
        return $product;
    });

    return response()->json($products);
}

}


