<?php


namespace App\Http\Controllers;



use App\Models\Cart;
use App\Models\User;
//use App\Models\Product;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller ;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function chackout(Request $request){
        $user= Auth::user();
        
        $total=0;
        $productsToOrder = [];
        
        // Check if cart items are provided in request
        if ($request->has('cart_items') && count($request->cart_items) > 0) {
            // Handle cart items from request
            foreach($request->cart_items as $item){
                $product = \App\Models\Product::find($item['id']);
                if($product){
                    $price = ($product->discount && (float) $product->discount > 0) ? $product->discount : $product->price;
                    $quantity = $item['quantity'];
                    $total += $price * $quantity;
                    $productsToOrder[] = [
                        'product' => $product,
                        'quantity' => $quantity,
                        'price' => $price
                    ];
                }
            }
            
            if(empty($productsToOrder)){
                return response()->json([ 'status'=>false,'message'=>'السلة فارغة' ], 400);
            }
        } else {
            // Fall back to database cart
            $cartItems=Cart::with('products')->where('user_id',$user->id)->get();
            if ($cartItems->isEmpty()){
                return response()->json([ 'status'=>false,'message'=>'السلة فارغة' ], 400);
            }
            
            foreach($cartItems as $cart){
                foreach($cart->products as $product){
                    $price = ($product->discount && (float) $product->discount > 0) ? $product->discount : $product->price;
                    $quantity=$product->pivot->quantity;
                    $total+= $price*$quantity;
                    $productsToOrder[] = [
                        'product' => $product,
                        'quantity' => $quantity,
                        'price' => $price
                    ];
                }
            }
        }
        if ($user->userBalance< $total){
            return response()->json([
                'userbalance'=>$user->userBalance,
                'price'=>$total,
                'status'=>false, 'massage'=>'الرصيد غير متوغر' ],400 );
        }
        DB::beginTransaction();
        try{
            $balanceBefore= $user->userBalance;
             $balanceAfter= $balanceBefore - $total;
            /**@var \App\Models\User $user */
            $user->decrement('userBalance', $total);
            $order=Order::create([
                'user_id'=>$user->id,
                'total_price'=>$total,
                'status'=>'pending',
               'userBalanceBefore'=> $balanceBefore,
                'userBalanceAfter'=> $balanceAfter,
                'payment_method'=>'balance',
            ]);

            foreach($productsToOrder as $item){
                $product = $item['product'];
                DB::table('order_items')->insert([
                    'order_id'=>$order->id,
                    'product_id'=>$product->id,
                    'quantity'=> $item['quantity'],
                    'price_at_purchase'=>$item['price'],
                    'created_at'=>now(),
                    'updated_at'=>now(),
                ]);
                $product->decrement('stock_quantity', (int) $item['quantity']);
            }
            $admin = User::where('isAdmin', true)->first();
            $ownerPayouts = [];
            foreach ($productsToOrder as $item) {
                $product = $item['product'];
                $itemTotal = $item['price'] * $item['quantity'];
                $ownerId = $product->user_id ?: ($admin ? $admin->id : null);
                if ($ownerId) {
                    $ownerPayouts[$ownerId] = ($ownerPayouts[$ownerId] ?? 0) + $itemTotal;
                }
            }
            foreach ($ownerPayouts as $ownerId => $payoutAmount) {
                User::where('id', $ownerId)->increment('userBalance', $payoutAmount);
            }
        $order->load('products');
          Cart::where('user_id',$user->id)->delete();
        DB::commit();
        
        // Refresh user to get updated balance
        $user->refresh();
        
        return response()->json([
            'status'=>true,
            'massage'=>' تم انشاء الطلب بنجاح وتحويل المبلغ الى حساب الادمن',
            'data'=> $order,
            'new_balance' => $user->userBalance
        ], 201);
        }catch(\Exception $e){
            DB::rollback();
            return response()->json([
                 'status'=>false,
                'message'=>$e->getMessage()
            ], 500);
         }
    }
    // عرض طلبات المستخدمين
    public function myOrders(){
        $orders=Order::where('user_id',Auth::id())->with(['user','products'])->get();
         return response()->json([
            'status'=>true,
            'data'=>$orders
            ], 200);
    }

    //admin
    public function allOrders(){
      $orders = Order::with(['user', 'products.user:id,name,isAdmin,is_vip'])->latest()->get();
       return response()->json([
            'status'=>true,
            'data'=>$orders
            ], 200);
    }

    // VIP Partner Vendor - orders containing the vendor's products
    public function vendorOrders()
    {
        $vendorId = Auth::id();

        $orders = Order::whereHas('products', function ($query) use ($vendorId) {
                $query->where('products.user_id', $vendorId);
            })
            ->with([
                'user:id,name,email',
                'products' => function ($query) use ($vendorId) {
                    $query->where('products.user_id', $vendorId);
                },
            ])
            ->latest()
            ->get();

        $orders->transform(function ($order) {
            $vendorTotal = $order->products->sum(function ($product) {
                $qty = $product->pivot->quantity ?? 1;
                $price = $product->pivot->price_at_purchase ?? $product->price;
                return $qty * $price;
            });
            $order->vendor_total = round($vendorTotal, 2);
            return $order;
        });

        return response()->json([
            'status' => true,
            'data'   => $orders,
        ], 200);
    }

    // VIP Partner Vendor - update the status of an order that contains their own products only
    public function vendorUpdateStatus(Request $request, int $id)
    {
        $vendorId = Auth::id();

        $request->validate([
            'status' => 'required|in:pending,completed,processing,cancelled',
        ]);

        $order = Order::whereHas('products', function ($query) use ($vendorId) {
            $query->where('products.user_id', $vendorId);
        })->find($id);

        if (!$order) {
            return response()->json([
                'status'  => false,
                'message' => 'Order not found or does not contain any of your products.',
            ], 404);
        }

        $order->update([
            'status' => $request->status,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Order status updated successfully.',
            'data'    => $order,
        ], 200);
    }

    public function updateStatus(Request $request, int $id){
      $order=Order::find($id);
        if (!$order){
         return response()->json([
              'status'=>false,
            'message'=>'الطلب غير موجود'
         ], 404);
        }
        $request->validate([
            'status'=>'required|in:pending,completed,processing,cancelled'
        ]);
        $order->update([
            'status'=>$request->status
        ]);
        return response()->json([
             'status'=>true,
            'massage'=>'تم تحديث الطلب بنجاح',
            'data'=> $order
        ]);
         }
    
    public function getAdminBalance(){
        $admin = User::where('isAdmin', true)->first();
        if (!$admin) {
            return response()->json([
                'status' => false,
                'message' => 'Admin not found'
            ], 404);
        }
        
        return response()->json([
            'status' => true,
            'balance' => $admin->userBalance
        ], 200);
    }
    }

