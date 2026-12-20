<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable=['code','type','value','status','expires_at','max_uses'];

    protected $casts=['value'=>'decimal:2','expires_at'=>'datetime','max_uses'=>'integer','times_used'=>'integer'];

    public static function findByCode($code){
        return self::where('code',$code)->first();
    }

    /**
     * Active, not expired and not used up.
     */
    public function isUsable(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        if ($this->max_uses !== null && $this->times_used >= $this->max_uses) {
            return false;
        }

        return true;
    }

    /**
     * Discount for a given subtotal. Never negative and never more than
     * the subtotal, so a coupon can't push an order below zero.
     */
    public function discount($total){
        $total = max((float) $total, 0);

        if($this->type=="fixed"){
            $discount = (float) $this->value;
        }
        elseif($this->type=="percent"){
            $discount = min(max((float) $this->value, 0), 100) / 100 * $total;
        }
        else{
            $discount = 0;
        }

        return round(min(max($discount, 0), $total), 2);
    }
}
