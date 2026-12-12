<?php

namespace App\Http\Controllers;
use App\Models\Cart;
//use App\Models\User;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
//use App\Http\Controllers\UserController;

class CartController extends Controller
{
    // عرض السلة
    public function index(){
        $cartItems=Cart::with('products')->where('user_id',Auth::id())->get();
        return response()->json(['$data'=>$cartItems,'stats'=>true]);
    }
    // اضافة منتج الى السلة
    public function add(Request $request, int $id)
    {
     $product=Product::find($id);
     if(!$product){
        return response()->json(['status'=> false,
        'message'=>'product not found'],
         404);
     }
     $request->validate([
        'quantity'=>'required|integer|min:1'
     ]);
     $cart=Cart::firstOrCreate([
        'user_id' => Auth::id(),
        'product_id'=>$id,
        'quantity'=>$request->quantity
     ]);

     $existingProduct =DB::table('cart_items')->where('cart_id',$cart->id)
     ->where('product_id', $id)->first();
     if($existingProduct){
        DB::table('cart_items')->where('cart_id',$cart->id)
        ->where('product_id', $id)->update([
            'quantity'=>$existingProduct->quantity + $request->quantity,
            'updated_at'=>now()
        ]);
        $message= 'product quantity updats in cart' ;
     }
     else {
        DB::table('cart_items')->insert([
            'cart_id'=>$cart->id,
            'product_id'=>$id,
            'quantity' => $request->quantity,
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);
        $message= 'product added to cart' ;
     }

     $cartData=Cart::with('products')->find($cart->id);
     return response()->json([
        'status'=>true,
        'message'=>$message,
        'data'=>$cartData
     ],201);
    }
    // تعديل السلة
     public function update(Request $request, int $id){
        $cartItems= Cart::with('products')->where('user_id',Auth::id())->find($id);
        if (!$cartItems){
            return response()->json(['status'=>false,
            'massage'=>'cartitem not found'], 404);
        }
        $request->validate([
            'quantity'=> 'required|integer|min:1'
        ]);
        $cartItems->update([
          'quantity'=> $request->quantity
        ]);
        return response()->json(['status'=>true,
        'massage'=>'cart updated successfully',
        'data'=>$cartItems
       ] , 200);
     }
        // حذف منتج من السلة
    public function destroy( int $id){
        $cart=Cart::Where('user_id',Auth::id())->first();
        if(!$cart){
            return response()->json(['status'=> false,
            'massage'=>'cart not found'],404
            );
        }
       $hasProducts =$cart->products()->Where('product_id',$id)->exists();
       if(!$hasProducts){
        return response()->json(['status'=> false,
        'massage'=>'Products not found in your cart'],404
        );
     }
      $cart->products()->detach($id);
      return response()->json(['status'=> true,
      'massage'=>'Products removed from in your cart successfully']
      );

    }
        //حذف السلة
     public function clear(){
      Cart::Where('user_id',Auth::id())->delete();
      return response()->json(['data'=>true,
      'massage'=>'cart cleared successfully']);

     }
}
