<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CouponRequest;
use App\Models\Coupon;

class CouponController extends Controller
{
    public function coupons()
    {
        $coupons = Coupon::orderBy('expiry_date', 'DESC')->paginate(12);

        return view('admin.coupons', compact('coupons'));
    }

    public function coupon_add()
    {
        return view('admin.coupon-add');
    }

    public function coupon_store(CouponRequest $request)
    {
        $coupon = new Coupon;
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->value = $request->value;
        $coupon->cart_value = $request->cart_value;
        $coupon->expiry_date = $request->expiry_date;
        $coupon->usage_limit = $request->usage_limit;
        $coupon->per_user_limit = $request->per_user_limit;
        $coupon->save();

        return redirect()->route('admin.coupons')->with('status', 'Mã giảm giá đã được thêm thành công!');
    }

    public function coupon_edit($id)
    {
        $coupon = Coupon::findOrFail($id);

        return view('admin.coupon-edit', compact('coupon'));
    }

    public function coupon_update(CouponRequest $request)
    {
        $coupon = Coupon::findOrFail($request->id);
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->value = $request->value;
        $coupon->cart_value = $request->cart_value;
        $coupon->expiry_date = $request->expiry_date;
        $coupon->usage_limit = $request->usage_limit;
        $coupon->per_user_limit = $request->per_user_limit;
        $coupon->save();

        return redirect()->route('admin.coupons')->with('status', 'Mã giảm giá đã được cập nhật thành công!');
    }

    public function coupon_delete($id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();

        return redirect()->route('admin.coupons')->with('status', 'Mã giảm giá đã được xóa thành công!');
    }
}
