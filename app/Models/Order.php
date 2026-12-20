<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable=['user_id','order_number','sub_total','quantity','delivery_charge','status','total_amount','first_name','last_name','country','post_code','address1','address2','phone','email','payment_method','payment_status','shipping_id','shipping_charge','coupon','coupon_id'];

    protected $casts=['sub_total'=>'decimal:2','coupon'=>'decimal:2','total_amount'=>'decimal:2','shipping_charge'=>'decimal:2','quantity'=>'integer'];

    public function cart_info(){
        return $this->hasMany(Cart::class, 'order_id', 'id');
    }
    public static function getAllOrder($id){
        return Order::with('cart_info')->find($id);
    }

    public function belongsToUser($user): bool
    {
        return $user && (int) $this->user_id === (int) $user->id;
    }
    public static function countActiveOrder(){
        $data=Order::count();
        if($data){
            return $data;
        }
        return 0;
    }
    public function cart(){
        return $this->hasMany(Cart::class);
    }

    public function shipping(){
        return $this->belongsTo(Shipping::class,'shipping_id');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}
