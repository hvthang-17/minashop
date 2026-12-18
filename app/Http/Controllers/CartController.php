<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\VnPay;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Surfsidemedia\Shoppingcart\Facades\Cart;

class CartController extends Controller
{
    public function index()
    {
        $items = Cart::instance('cart')->content();

        return view('cart', compact('items'));
    }

    public function add_to_cart(Request $request)
    {
        $request->validate(['id' => 'required|integer', 'quantity' => 'required|integer|min:1']);
        $product = Product::findOrFail($request->id);
        Cart::instance('cart')->add($product->id, $product->name, (int) $request->quantity, $product->sale_price ?: $product->regular_price)->associate('App\Models\Product');

        return redirect()->back();
    }

    public function increase_cart_quantity($rowId)
    {
        $product = Cart::instance('cart')->get($rowId);
        $qty = $product->qty + 1;
        Cart::instance('cart')->update($rowId, $qty);

        return redirect()->back();
    }

    public function decrease_cart_quantity($rowId)
    {
        $product = Cart::instance('cart')->get($rowId);
        $qty = $product->qty - 1;
        Cart::instance('cart')->update($rowId, $qty);

        return redirect()->back();
    }

    public function remove_item($rowId)
    {
        Cart::instance('cart')->remove($rowId);

        return redirect()->back();
    }

    public function empty_cart()
    {
        Cart::instance('cart')->destroy();

        return redirect()->back();
    }

    public function apply_coupon_code(Request $request)
    {
        $coupon_code = $request->coupon_code;
        if (isset($coupon_code)) {
            $coupon = Coupon::where('code', $coupon_code)->where('expiry_date', '>=', Carbon::today())
                ->where('cart_value', '<=', str_replace(',', '', Cart::instance('cart')->subtotal()))->first();
            if (! $coupon) {
                return redirect()->back()->with('error', 'Mã giảm giá không hợp lệ!');
            } else {
                Session::put('coupon', [
                    'code' => $coupon->code,
                    'type' => $coupon->type,
                    'value' => $coupon->value,
                    'cart_value' => $coupon->cart_value,
                ]);
                $this->calculateDiscount();

                return redirect()->back()->with('success', 'Mã giảm giá đã được áp dụng!');
            }
        } else {
            return redirect()->back()->with('error', 'Mã giảm giá không hợp lệ!');
        }
    }

    public function calculateDiscount()
    {
        $discount = 0;

        // Kiểm tra session coupon và đảm bảo rằng không null
        if (Session::has('coupon') && Session::get('coupon') !== null) {
            $coupon = Session::get('coupon');

            // Kiểm tra loại mã giảm giá
            if ($coupon['type'] == 'Cố định') {
                $discount = $coupon['value'];
            } else {
                // $discount = (Cart::instance('cart')->subtotal() * $coupon['value']) / 100;
                $discount = (floatval(str_replace(',', '', Cart::instance('cart')->subtotal())) * $coupon['value']) / 100;
            }

            // Tính toán lại các giá trị sau giảm giá
            // $subtotalAfterDiscount = Cart::instance('cart')->subtotal() - $discount;
            $subtotalAfterDiscount = floatval(str_replace(',', '', Cart::instance('cart')->subtotal())) - $discount;
            $taxAfterDiscount = ($subtotalAfterDiscount * config('cart.tax')) / 100;
            $totalAfterDiscount = $subtotalAfterDiscount + $taxAfterDiscount;

            // Lưu lại các giá trị tính toán vào session
            Session::put('discounts', [
                'discount' => number_format(floatval($discount), 2, '.', ''),
                'subtotal' => number_format(floatval($subtotalAfterDiscount), 2, '.', ''),
                'tax' => number_format(floatval($taxAfterDiscount), 2, '.', ''),
                'total' => number_format(floatval($totalAfterDiscount), 2, '.', ''),
            ]);
        }
    }

    public function remove_coupon_code()
    {
        Session::forget('coupon');
        Session::forget('discounts');

        return back()->with('success', 'Mã giảm giá đã được gỡ bỏ!');
    }

    public function checkout()
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $address = Address::where('user_id', Auth::user()->id)->where('isdefault', 1)->first();

        return view('checkout', compact('address'));
    }

    public function place_an_order(Request $request, VnPay $gateway)
    {
        $request->validate(['mode' => 'required|in:cod,vnpay']);
        $items = Cart::instance('cart')->content();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        return DB::transaction(function () use ($items, $request, $gateway) {
            $user_id = $request->user()->id;
            $products = Product::whereIn('id', $items->pluck('id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $product = $products->get($item->id);
                if (! $product || $item->qty < 1 || $product->quantity < $item->qty
                    || (float) $item->price !== (float) ($product->sale_price ?: $product->regular_price)) {
                    throw ValidationException::withMessages(['mode' => 'Giá hoặc tồn kho đã thay đổi. Vui lòng cập nhật giỏ hàng.']);
                }
                $product->quantity -= $item->qty;
            }
            if (Session::has('coupon')) {
                $coupon = Coupon::where('code', session('coupon.code'))->where('expiry_date', '>=', today())
                    ->where('cart_value', '<=', str_replace(',', '', Cart::instance('cart')->subtotal()))->first();
                if (! $coupon) {
                    Session::forget(['coupon', 'discounts']);
                    throw ValidationException::withMessages(['mode' => 'Mã giảm giá không còn hợp lệ. Vui lòng kiểm tra tổng tiền.']);
                }
                Session::put('coupon', $coupon->only('code', 'type', 'value', 'cart_value'));
                $this->calculateDiscount();
            }

            $address = Address::where('user_id', $user_id)->where('isdefault', true)->first();

            if (! $address) {
                $request->validate([
                    'name' => 'required|max:100',
                    'phone' => 'required|numeric|digits:10',
                    'zip' => 'required|numeric|digits:6',
                    'state' => 'required',
                    'city' => 'required',
                    'address' => 'required',
                    'locality' => 'required',
                    'landmark' => 'required',
                ]);

                $address = new Address;
                $address->name = $request->name;
                $address->phone = $request->phone;
                $address->zip = $request->zip;
                $address->state = $request->state;
                $address->city = $request->city;
                $address->address = $request->address;
                $address->locality = $request->locality;
                $address->landmark = $request->landmark;
                $address->country = '';
                $address->user_id = $user_id;
                $address->isdefault = true;
                $address->save();
            }

            $this->setAmountforCheckout();

            $order = new Order;
            $order->user_id = $user_id;
            $order->subtotal = Session::get('checkout')['subtotal'];
            $order->discount = Session::get('checkout')['discount'];
            $order->tax = Session::get('checkout')['tax'];
            $order->total = (int) round(session('checkout.total'));
            if ($order->total < 0 || ($request->mode === 'vnpay' && $order->total < 5000)) {
                throw ValidationException::withMessages(['mode' => 'Vui lòng kiểm tra tổng tiền. VNPay yêu cầu tối thiểu 5.000 đồng.']);
            }
            $order->name = $address->name;
            $order->phone = $address->phone;
            $order->locality = $address->locality;
            $order->address = $address->address;
            $order->city = $address->city;
            $order->state = $address->state;
            $order->country = $address->country;
            $order->landmark = $address->landmark;
            $order->zip = $address->zip;
            $order->save();

            foreach ($items as $item) {
                $line = new OrderItem;
                $line->product_id = $item->id;
                $line->price = $item->price;
                $line->quantity = $item->qty;
                $order->orderItems()->save($line);
                $products[$item->id]->save();
            }

            $payment = new Transaction;
            $payment->user_id = $user_id;
            $payment->order_id = $order->id;
            $payment->mode = $request->mode;
            $payment->status = 'pending';
            if ($payment->mode === 'vnpay') {
                $url = $gateway->start($order, $payment, $request->ip());
                $payment->save();
                Session::put('vnp_cart', [$payment->vnp_ref, $this->cartSignature()]);

                return redirect()->away($url);
            }
            $payment->save();
            DB::afterCommit(fn () => $gateway->notifyBuyer($order));
            $this->clearCart();
            Session::put('order_id', $order->id);

            return redirect()->route('cart.order.confirmation');
        });
    }

    private function cartSignature(): string
    {
        return hash('sha256', serialize(Cart::instance('cart')->content()->map(
            fn ($item) => [$item->id, $item->qty, $item->price]
        )->all()));
    }

    private function clearCart(): void
    {
        Cart::instance('cart')->destroy();
        Session::forget(['checkout', 'coupon', 'discounts', 'vnp_cart']);
    }

    public function setAmountforCheckout()
    {
        if (! Cart::instance('cart')->content()->count() > 0) {
            Session::forget('checkout');

            return;
        }

        if (Session::has('coupon')) {
            Session::put('checkout', [
                'discount' => floatval(str_replace(',', '', Session::get('discounts')['discount'])),
                'subtotal' => floatval(str_replace(',', '', Session::get('discounts')['subtotal'])),
                'tax' => floatval(str_replace(',', '', Session::get('discounts')['tax'])),
                'total' => floatval(str_replace(',', '', Session::get('discounts')['total'])),
            ]);
        } else {
            Session::put('checkout', [
                'discount' => 0,
                'subtotal' => floatval(str_replace(',', '', Cart::instance('cart')->subtotal())),
                'tax' => floatval(str_replace(',', '', Cart::instance('cart')->tax())),
                'total' => floatval(str_replace(',', '', Cart::instance('cart')->total())),
            ]);
        }
    }

    public function order_confirmation()
    {
        if (Session::has('order_id')) {
            $order = Order::where('user_id', Auth::id())->findOrFail(Session::get('order_id'));

            return view('order-confirmation', compact('order'));
        }

        return redirect()->route('cart.index');
    }

    public function vnpayReturn(Request $request, VnPay $gateway)
    {
        $fields = $gateway->verify($request->query());
        $payment = $fields ? Transaction::where('mode', 'vnpay')->where('user_id', Auth::id())
            ->where('vnp_ref', $fields['vnp_TxnRef'])->first() : null;
        if (! $payment || $payment->vnp_ref !== $fields['vnp_TxnRef']
            || (string) ((int) $payment->order->total * 100) !== $fields['vnp_Amount']) {
            return view('payment.fail', ['message' => 'Không xác minh được giao dịch. Hãy đăng nhập và kiểm tra đơn hàng trước khi thanh toán lại.']);
        }
        if (! $gateway->successful($fields) || $payment->status === 'declined') {
            return view('payment.fail', ['message' => $fields['vnp_ResponseCode'] === '24'
                ? 'Bạn đã hủy thanh toán VNPay.' : 'Thanh toán chưa thành công. Mã phản hồi '.$fields['vnp_ResponseCode']]);
        }
        if (session('vnp_cart') === [$payment->vnp_ref, $this->cartSignature()]) {
            $this->clearCart();
        }
        if ($payment->status !== 'approved') {
            return view('payment.fail', ['pending' => true, 'message' => 'Đơn #'.$payment->order_id.' đang chờ xác nhận từ VNPay. Vui lòng không thanh toán lại.']);
        }
        Session::put('order_id', $payment->order_id);

        return redirect()->route('cart.order.confirmation');
    }

    public function vnpayIPN(Request $request, VnPay $gateway)
    {
        try {
            $fields = $gateway->verify($request->query());
            $code = $fields ? $gateway->confirm($fields) : '97';
        } catch (\Throwable $error) {
            report($error);
            $code = '99';
        }
        $messages = ['00' => 'Confirm Success', '01' => 'Order not found', '02' => 'Order already confirmed',
            '04' => 'Invalid amount', '97' => 'Invalid signature', '99' => 'Unknown error'];

        return response()->json(['RspCode' => $code, 'Message' => $messages[$code]]);
    }
}
