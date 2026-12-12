<?php

namespace App\Models;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
//use App\Models\CartItem;
use App\Models\Category;
//use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class product extends Model
{

public function scopeFilter( Builder $query, array $filters)
{
    if (!empty($filters['search'])) {
        $query->where(function ($q) use ($filters) {
            $q->where('name', 'LIKE', "%{$filters['search']}%")
              ->orWhere('description', 'LIKE', "%{$filters['search']}%")
              ->orWhere('brand', 'LIKE', "%{$filters['search']}%");
        });
    }
    if (!empty($filters['category_id'])) {
        $query->whereHas('category', function ($q) use ($filters) {
            $q->where('id', $filters['category_id']);
        });
    }
    if (!empty($filters['min_price'])) {
        $query->where('price', '>=', $filters['min_price']);
    }
    if (!empty($filters['max_price'])) {
        $query->where('price', '<=', $filters['max_price']);
    }
    if (!empty($filters['brand'])) {
        $query->where('brand', $filters['brand']);
    }
    if (!empty($filters['sort_by'])) {
        switch ($filters['sort_by']) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            case 'latest':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }
    }

    return $query;
}




    use HasFactory;

    protected $fillable = ['name','description','price','category','stock_quantity','discount','image','brand','category_id','user_id'];
    //المنتج ينتمي لقسم واحد
    public function category (){
        return $this->belongsTo(Category::class);
    }

    //المنتج ينتمي لمستخدم واحد
    public function user(){
        return $this->belongsTo(User::class);
    }

    public function gallery()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }
     //
    public function orders(){
        return $this->belongsToMany(Order::class,'order_items')->withPivot('quantity','price_at_purchase')->withTimestamps();
    }
    //
     public function carts()
    {
      return $this->belongsToMany(Cart::class,'cart_items')->withPivot('quantity')->withTimestamps();
    }


}
