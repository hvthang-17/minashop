<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    public function available(?int $buyer, float $gross): bool
    {
        if ($this->expiry_date < today()->toDateString() || $gross < $this->cart_value || $this->value <= 0) {
            return false;
        }
        $used = Order::where('coupon_id', $this->id)->where('status', '<>', 'canceled');
        if ($this->usage_limit && (clone $used)->count() >= $this->usage_limit) {
            return false;
        }

        return ! $buyer || ! $this->per_user_limit || $used->where('user_id', $buyer)->count() < $this->per_user_limit;
    }

    public function discountFor(float $gross): float
    {
        $amount = $this->type === 'fixed' ? $this->value : $gross * $this->value / 100;

        return min($gross, max(0, round($amount, 2)));
    }
}
