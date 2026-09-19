<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmationMail;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Surfsidemedia\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    public function index()
    {
        $items = Cart::instance('cart')->content();
        return view('cart', compact('items'));
    }

    public function add_to_cart(Request $request)
    {
        Cart::instance('cart')->add($request->id, $request->name, $request->quantity, $request->price)->associate('App\Models\Product');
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
        if(isset($coupon_code))
        {
            $coupon = Coupon::where('code', $coupon_code)->where('expiry_date', '>=', Carbon::today())
            ->where('cart_value', '<=', Cart::instance('cart')->subtotal())->first();
            if(!$coupon)
            {
                return redirect()->back()->with('error','Mã giảm giá không hợp lệ!');
            }
            else
            {
                Session::put('coupon', [
                    'code'=> $coupon->code,
                    'type'=> $coupon->type,
                    'value'=> $coupon->value,
                    'cart_value'=> $coupon->cart_value
                ]);
                $this->calculateDiscount();
                return redirect()->back()->with('success','Mã giảm giá đã được áp dụng!');
            }
        }
        else
        {
            return redirect()->back()->with('error','Mã giảm giá không hợp lệ!');
        }
    }
    public function calculateDiscount()
    {
        $discount = 0;

        // Kiểm tra session coupon và đảm bảo rằng không null
        if(Session::has('coupon') && Session::get('coupon') !== null)
        {
            $coupon = Session::get('coupon');

            // Kiểm tra loại mã giảm giá
            if($coupon['type'] == 'Cố định')
            {
                $discount = $coupon['value'];
            }
            else
            {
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
                'total' => number_format(floatval($totalAfterDiscount), 2, '.', '')
            ]);
        }
    }

    public function remove_coupon_code()
    {
        Session::forget('coupon');
        Session::forget('discounts');
        return back()->with('success','Mã giảm giá đã được gỡ bỏ!');
    }

    public function checkout()
    {
        if(!Auth::check())
        {
            return redirect()->route('login');
        }

        $address = Address::where('user_id', Auth::user()->id)->where('isdefault',1)->first();
        return view('checkout', compact('address'));
    }

    public function place_an_order(Request $request)
    {
        $user_id = Auth::user()->id;

        foreach (Cart::instance('cart')->content() as $item) {
        $product = Product::find($item->id);

    if (!$product) {
        return view('order-error', [
            'message' => 'Sản phẩm "' . $item->name . '" không tồn tại trong hệ thống.'
        ]);
    }

    if ($product->quantity < $item->qty) {
        return view('order-error', [
            'message' => 'Sản phẩm ' . $item->name . ' chỉ còn lại ' . $product->quantity . ' sản phẩm, không đủ số lượng bạn yêu cầu.'
        ]);
    }
}

        $address = Address::where('user_id',$user_id)->where('isdefault',true)->first();

        if(!$address)
        {
            $request->validate([
                'name' => 'required|max:100',
                'phone' => 'required|numeric|digits:10',
                'zip' => 'required|numeric|digits:6',
                'state' => 'required',
                'city'=> 'required',
                'address'=> 'required',
                'locality'=> 'required',
                'landmark'=> 'required',
            ]);

            $address = new Address();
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

        $order = new Order();
        $order->user_id= $user_id;
        $order->subtotal = Session::get('checkout')['subtotal'];
        $order->discount = Session::get('checkout')['discount'];
        $order->tax = Session::get('checkout')['tax'];
        $order->total = Session::get('checkout')['total'];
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

        if (isset(Auth::user()->email)) {
            Mail::to(Auth::user()->email)->send(new OrderConfirmationMail($order));
        }

        foreach(Cart::instance('cart')->content() as $item)
        {
            $orderItem= new OrderItem();
            $orderItem->product_id = $item->id;
            $orderItem->order_id = $order->id;
            $orderItem->price = $item->price;
            $orderItem->quantity = $item->qty;
            $orderItem->save();

            $product = Product::find($item->id);
            if ($product) {
                $product->quantity = $product->quantity - $item->qty;
                $product->save();
            }

        }

        if($request->mode == 'card')
        {

        }
        elseif($request->mode == 'paypal')
        {
            return $this->processVNPayPayment($order);
        }
        elseif($request->mode == 'cod')
        {
            $transaction = new Transaction();
            $transaction->user_id = $user_id;
            $transaction->order_id = $order->id;
            $transaction->mode = $request->mode;
            $transaction->status = "pending";
            $transaction->save();
        }


        Cart::instance('cart')->destroy();
        Session:: forget('checkout');
        Session:: forget('coupon');
        Session:: forget('discounts');
        Session::put('order_id', $order->id);
        return redirect()->route('cart.order.confirmation', compact('order'));
    }

public function setAmountforCheckout()
{
    if (!Cart::instance('cart')->content()->count() > 0) {
        Session::forget('checkout');
        return;
    }

    if (Session::has('coupon')) {
        Session::put('checkout', [
            'discount' => floatval(str_replace(',', '', Session::get('discounts')['discount'])),
            'subtotal' => floatval(str_replace(',', '', Session::get('discounts')['subtotal'])),
            'tax'      => floatval(str_replace(',', '', Session::get('discounts')['tax'])),
            'total'    => floatval(str_replace(',', '', Session::get('discounts')['total'])),
        ]);
    } else {
        Session::put('checkout', [
            'discount' => 0,
            'subtotal' => floatval(str_replace(',', '', Cart::instance('cart')->subtotal())),
            'tax'      => floatval(str_replace(',', '', Cart::instance('cart')->tax())),
            'total'    => floatval(str_replace(',', '', Cart::instance('cart')->total())),
        ]);
    }
}

    public function order_confirmation()
    {
        if(Session::has('order_id'))
        {
            $order = Order::find(Session::get('order_id'));
            return view('order-confirmation', compact('order'));
        }
        return redirect()->route('cart.index');
    }

    private function buildVnpHashData(array $params): string
{
    // Sắp xếp theo key tăng dần
    ksort($params);

    $hashData = [];
    foreach ($params as $key => $value) {
        // VNPAY yêu cầu phải urlencode cả key và value
        $hashData[] = urlencode($key) . "=" . urlencode($value);
    }

    return implode('&', $hashData);
}

    private function calcVnpSecureHash(array $params, string $secret): string
    {
        $hashData = $this->buildVnpHashData($params);
        // HMAC SHA512 với secret key
        return hash_hmac('sha512', $hashData, $secret);
    }
    public function processVNPayPayment($order)
    {
        $vnp_TmnCode   = config('vnpay.vnp_TmnCode');
        $vnp_HashSecret = config('vnpay.vnp_HashSecret');
        $vnp_Url       = config('vnpay.vnp_Url');
        $vnp_ReturnUrl = config('vnpay.vnp_ReturnUrl');

        Log::info('====== VNPAY DEBUG START ======');

        // Chuẩn hóa số tiền
        $totalAmount = $order->total;
        if (is_string($totalAmount)) {
            $totalAmount = str_replace([',', ' ', 'VNĐ', '₫', '.'], '', $totalAmount);
        }
        $totalAmount = floatval($totalAmount);
        $vnp_Amount  = intval($totalAmount * 100);

        $vnp_TxnRef   = $order->id . '_' . rand(1000, 9999);
        $vnp_OrderInfo = 'Order#' . $order->id;
        $vnp_OrderType = 'billpayment';
        $vnp_Locale    = 'vn';
        $vnp_IpAddr    = $_SERVER['REMOTE_ADDR'];

        $inputData = [
            "vnp_Version"   => "2.1.0",
            "vnp_TmnCode"   => $vnp_TmnCode,
            "vnp_Amount"    => $vnp_Amount,
            "vnp_Command"   => "pay",
            "vnp_CreateDate"=> date('YmdHis'),
            "vnp_CurrCode"  => "VND",
            "vnp_IpAddr"    => $vnp_IpAddr,
            "vnp_Locale"    => $vnp_Locale,
            "vnp_OrderInfo" => $vnp_OrderInfo,
            "vnp_OrderType" => $vnp_OrderType,
            "vnp_ReturnUrl" => $vnp_ReturnUrl,
            "vnp_TxnRef"    => $vnp_TxnRef,
        ];

        // Tạo secure hash
        $vnpSecureHash = $this->calcVnpSecureHash($inputData, $vnp_HashSecret);

        // Build query string đồng bộ
        $query = $this->buildVnpHashData($inputData);
        $vnp_Url .= '?' . $query . '&vnp_SecureHash=' . $vnpSecureHash;

        Log::info('8. URL cuối cùng:', ['url' => $vnp_Url]);
        Log::info('====== VNPAY DEBUG END ======');

        // Lưu transaction
        try {
            $transaction = new Transaction();
            $transaction->user_id = Auth::id();
            $transaction->order_id = $order->id;
            $transaction->mode = 'paypal';
            $transaction->status = "pending";
            $transaction->save();
        } catch (\Exception $e) {
            Log::error('Lỗi lưu transaction: ' . $e->getMessage());
        }

        return redirect($vnp_Url);
    }
    public function vnpayReturn(Request $request)
{
    $data = $request->all();

    // Lấy các tham số bắt đầu bằng vnp_
    $inputData = [];
    foreach ($data as $key => $value) {
        if (str_starts_with($key, 'vnp_')) {
            $inputData[$key] = $value;
        }
    }

    // Hash do VNPAY gửi về
    $receivedHash = $inputData['vnp_SecureHash'] ?? '';

    // Loại bỏ các tham số không tính hash
    unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);

    // Tính hash lại từ dữ liệu
    $computedHash = $this->calcVnpSecureHash($inputData, config('vnpay.vnp_HashSecret'));

    // Log để debug
    Log::info('[VNPAY RETURN] inputData=' . json_encode($inputData));
    Log::info("[VNPAY RETURN] receivedHash={$receivedHash} | computedHash={$computedHash}");

    // Kiểm tra chữ ký & ResponseCode
    if ($computedHash === $receivedHash && ($request->vnp_ResponseCode ?? '') === '00') {
        $orderId = explode('_', $inputData['vnp_TxnRef'])[0] ?? null;

        if ($orderId) {
            $transaction = Transaction::where('order_id', $orderId)->where('mode', 'paypal')->first();
            if ($transaction) {
                $transaction->status = 'approved';
                $transaction->save();

                $order = Order::find($transaction->order_id);
                if ($order) {
                    $order->status = 'ordered';
                    $order->save();

                    if (Auth::check() && Auth::user()->email) {
                         Mail::to(Auth::user()->email)->send(new OrderConfirmationMail($order));
                    }

                    Cart::instance('cart')->destroy();
                    Session::forget(['checkout', 'coupon', 'discounts']);
                    Session::put('order_id', $order->id);

                    return redirect()->route('cart.order.confirmation', ['order' => $order->id]);
                }
            }
        }
    }

    Log::error('[VNPAY RETURN] SecureHash invalid hoặc thanh toán thất bại', $data);

    return view('payment.fail', compact('data'));
}

    public function vnpayIPN(Request $request)
    {
        Log::info('VNPAY IPN Received:', $request->all());

        $inputData = [];
        foreach ($request->all() as $key => $value) {
            if (substr($key, 0, 4) == "vnp_") {
                $inputData[$key] = $value;
            }
        }

        $vnp_SecureHash = $inputData['vnp_SecureHash'] ?? '';
        $computedHash   = $this->calcVnpSecureHash($inputData, config('vnpay.vnp_HashSecret'));

        Log::info('[VNPAY IPN] receivedHash=' . $vnp_SecureHash . ' | computedHash=' . $computedHash);

        $returnData = [];
        if ($computedHash === $vnp_SecureHash) {
            $orderId = explode('_', $inputData['vnp_TxnRef'])[0];
            $order = Order::find($orderId);

            if ($order) {
                if ($inputData['vnp_ResponseCode'] == '00') {
                    $order->status = 'ordered';
                    $order->save();

                    $transaction = Transaction::where('order_id', $orderId)->first();
                    if ($transaction) {
                        $transaction->status = 'approved';
                        $transaction->save();
                    }

                    $returnData['RspCode'] = '00';
                    $returnData['Message'] = 'Confirm Success';
                } else {
                    $returnData['RspCode'] = '00';
                    $returnData['Message'] = 'Confirm Success';
                }
            } else {
                $returnData['RspCode'] = '01';
                $returnData['Message'] = 'Order not found';
            }
        } else {
            $returnData['RspCode'] = '97';
            $returnData['Message'] = 'Invalid signature';
        }

        return response()->json($returnData);
    }

}


