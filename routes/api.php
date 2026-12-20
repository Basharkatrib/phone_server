<?php


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CartController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SpecificationController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register',[UserController::class,'register']);
Route::post('/login',[UserController::class,'login']);
Route::post('/logout',[UserController::class,'logout'])->middleware('auth:sanctum');

Route::get('/category/show/{id}',[CategoryController::class,'show']);
Route::get('/category/index',[CategoryController::class,'index']);
Route::get('/categories/names', [CategoryController::class, 'getNames']);
Route::get('/product/show/{id}', [ProductController::class, 'show']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/specifications', [SpecificationController::class, 'index']);
Route::get('/products/{id}/reviews', [ReviewController::class, 'index']);

Route::middleware(['auth:sanctum','admin'])->prefix('admin')->group(function(){
    Route::get('index',[UserController::class,'index']);
    Route::put('users/{id}',[UserController::class,'updateUser']);
    Route::delete('users/{id}',[UserController::class,'destroy']);
    Route::put('update/{id}',[CategoryController::class,'update']);
    Route::post('store',[CategoryController::class,'store']);
    Route::delete('destroy/{id}',[CategoryController::class,'destroy']);
    Route::apiResource('products',ProductController::class);
    Route::patch('/products/{id}/update-stock', [ProductController::class, 'updateStock']);
    Route::get('orders',[OrderController::class,'allOrders']);
    Route::put('orders/{id}',[OrderController::class,'updateStatus']);
    Route::get('balance',[OrderController::class,'getAdminBalance']);
    // Review deposit requests
    Route::get('deposits',[DepositController::class,'index']);
    Route::put('deposits/{id}/approve',[DepositController::class,'approve']);
    Route::put('deposits/{id}/reject',[DepositController::class,'reject']);
    // Dynamic specifications management
    Route::post('specifications', [SpecificationController::class, 'store']);
    Route::put('specifications/{id}', [SpecificationController::class, 'update']);
    Route::delete('specifications/{id}', [SpecificationController::class, 'destroy']);
});
Route::middleware('auth:sanctum')->group(function(){
    Route::get('cart',[CartController::class,'index']);
    Route::post('cart/add/{id}',[CartController::class,'add']);
    Route::put('cart/apdate/{id}',[CartController::class,'update']);
    Route::delete('cart/{id}',[CartController::class,'destroy']);
    Route::put('cart/clear',[CartController::class,'clear']);
});
Route::middleware('auth:sanctum')->group(function(){
    Route::post('chackout',[OrderController::class,'chackout']);
    Route::post('myOrders',[OrderController::class,'myOrders']);
    Route::get('my-products',[ProductController::class,'myProducts']);
    Route::post('vip/subscribe',[UserController::class,'subscribeVip']);
    // Balance deposit via Sham Cash (create request + submit transaction + my deposits)
    Route::get('deposits',[DepositController::class,'myDeposits']);
    Route::post('deposits',[DepositController::class,'store']);
    Route::put('deposits/{id}/transaction',[DepositController::class,'submitTransaction']);
    // Favorites & Reviews
    Route::get('favorites', [FavoriteController::class, 'index']);
    Route::post('favorites/toggle/{productId}', [FavoriteController::class, 'toggle']);
    Route::post('products/{id}/reviews', [ReviewController::class, 'store']);
    Route::delete('reviews/{id}', [ReviewController::class, 'destroy']);
});
Route::middleware(['auth:sanctum','vip'])->prefix('vendor')->group(function(){
    Route::get('categories',[CategoryController::class,'vendorCategories']);
    Route::get('categories/names',[CategoryController::class,'vendorCategoryNames']);
    Route::post('categories',[CategoryController::class,'store']);
    Route::put('categories/{id}',[CategoryController::class,'update']);
    Route::delete('categories/{id}',[CategoryController::class,'destroy']);
    Route::get('products',[ProductController::class,'myProducts']);
    Route::post('products',[ProductController::class,'store']);
    Route::put('products/{product}',[ProductController::class,'update']);
    Route::delete('products/{product}',[ProductController::class,'destroy']);
    Route::patch('products/{id}/update-stock',[ProductController::class,'updateStock']);
    Route::get('orders',[OrderController::class,'vendorOrders']);
    Route::put('orders/{id}',[OrderController::class,'vendorUpdateStatus']);
});

Route::get('products/search',[ProductController::class,'advancedSearch']);
