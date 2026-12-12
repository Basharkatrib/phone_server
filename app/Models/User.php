<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Cart;
use App\Models\Order;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class User extends Authenticatable
{

    use HasFactory, Notifiable ,HasApiTokens;
   // protected $table= 'users';
    //protected $primaryKey = 'id_users';
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'isAdmin',
        'is_vip',
        'vip_subscribed_at',
        'userBalance',
    ];


    protected $hidden = [
        'password',
        'remember_token',
    ];


    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'isAdmin' => 'boolean',
            'is_vip' => 'boolean',
            'vip_subscribed_at' => 'datetime',
        ];
    }
    public function products()
    {
        return $this->hasMany(Product::class, 'user_id');
    }

    public function categories()
    {
        return $this->hasMany(Category::class, 'user_id');
    }
    public function cart()
    {
      return $this->hasOne(Cart::class);
    }
    public function orders()
    {
      return $this->hasMany(Order::class,'user_id');
    }

}
