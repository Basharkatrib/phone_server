<?php

namespace App\Models;
use App\Models\User;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
class Cart extends Model
{
    protected $fillable = ['user_id','product_id','quantity'];
    public function user()
    {
      return $this->belongsTo(User::class);
    }


    public function products()
    {
      return $this->belongsToMany(Product::class,'cart_items')
      ->withPivot('quantity')->withTimestamps();
    }

}
