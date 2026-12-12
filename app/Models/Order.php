<?php

namespace App\Models;
use App\Models\User;
use App\Models\Product;
//use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Model;
class Order extends Model
{
     protected $fillable = [ 'user_id','total_price','userBalanceBefore','userBalanceAfter','status'];
    public function user()
    {
      return $this->belongsTo(User::class);
    }
    public function products(){
    return $this->belongsToMany(Product::class,'order_items')->withPivot('quantity','price_at_purchase')->withTimestamps();;
    }


}
