<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Surfsidemedia\Shoppingcart\Facades\Cart;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        config([
            'cart.tax' => 21, 'cart.shipping_fee' => 0, 'cart.free_shipping_from' => 0,
            'vnpay.vnp_TmnCode' => 'TESTCODE', 'vnpay.vnp_HashSecret' => 'TestKey',
            'vnpay.vnp_Url' => 'https://pay.example.test/start',
            'vnpay.vnp_ReturnUrl' => 'https://shop.example.test/payment/vnpay-return',
            'vnpay.api_url' => 'https://api.example.test/transaction', 'vnpay.merchant_ip' => '127.0.0.1',
        ]);
        $this->buyer = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'mobile' => '0123456789', 'password' => 'test']);
        $this->admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@example.test', 'mobile' => '0123456788', 'password' => 'test', 'utype' => 'ADM']);
        $brand = Brand::forceCreate(['name' => 'Brand', 'slug' => 'brand']);
        $category = Category::forceCreate(['name' => 'Category', 'slug' => 'category']);
        $this->product = Product::forceCreate([
            'name' => 'Test', 'slug' => 'serum', 'SKU' => 'TEST', 'regular_price' => 100000,
            'stock_status' => 'Có hàng', 'quantity' => 5, 'description' => 'Desc',
            'brand_id' => $brand->id, 'category_id' => $category->id, 'image' => 'test.jpg',
        ]);
        $this->actingAs($this->buyer);
        $this->add();
    }

    private function add(): void
    {
        Cart::instance('cart')->add(1, 'Test', 2, 100000)->associate(Product::class);
    }

    private function submit(string $mode = 'vnpay', array $extra = [])
    {
        return $this->post('/place-an-order', $extra + [
            'mode' => $mode, 'name' => 'Buyer', 'phone' => '0123456789', 'zip' => '123456',
            'state' => 'Test', 'city' => 'Test', 'address' => 'Test', 'locality' => 'Test', 'landmark' => 'Test',
        ]);
    }

    private function sendIpn(Transaction $payment, string $status = '00'): void
    {
        $fields = [
            'vnp_Amount' => (string) ((int) $payment->order->total * 100),
            'vnp_ResponseCode' => $status === '00' ? '00' : '24', 'vnp_TmnCode' => 'TESTCODE',
            'vnp_TransactionNo' => '12345', 'vnp_TransactionStatus' => $status, 'vnp_TxnRef' => $payment->vnp_ref,
        ];
        ksort($fields);
        $query = http_build_query($fields);
        $this->get('/payment/vnpay-ipn?'.$query.'&vnp_SecureHash='.hash_hmac('sha512', $query, 'TestKey'))->assertOk();
    }

    private function apiResponse(string $command, string $type, string $status, bool $valid = true): array
    {
        $data = [
            'vnp_ResponseId' => 'test', 'vnp_Command' => $command, 'vnp_ResponseCode' => '00',
            'vnp_Message' => 'ok', 'vnp_TmnCode' => 'TESTCODE', 'vnp_TxnRef' => Transaction::sole()->vnp_ref,
            'vnp_Amount' => 24200000, 'vnp_BankCode' => 'NCB', 'vnp_PayDate' => '20261225210000',
            'vnp_TransactionNo' => '98765', 'vnp_TransactionType' => $type, 'vnp_TransactionStatus' => $status,
            'vnp_OrderInfo' => 'Test',
        ];
        $data['vnp_SecureHash'] = hash_hmac('sha512', implode('|', $data).($command === 'querydr' ? '||' : ''), $valid ? 'TestKey' : 'wrong');

        return $data;
    }

    public function test_repeated_checkout_creates_one_order_and_one_payment(): void
    {
        $key = $this->get('/checkout')->assertOk()->viewData('checkoutKey');
        $this->submit('vnpay', ['checkout_key' => $key])->assertSessionHasNoErrors();
        $this->submit('vnpay', ['checkout_key' => $key])->assertRedirect(route('user.order.details', 1));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertEquals(3, $this->product->fresh()->quantity);
        $this->post('/account-orders/1/retry')->assertRedirect(Transaction::sole()->payment_url);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_retrying_checkout_with_the_last_coupon_does_not_reserve_a_second_order(): void
    {
        Coupon::forceCreate(['code' => 'LAST', 'type' => 'fixed', 'value' => 10000, 'cart_value' => 100000, 'usage_limit' => 1, 'expiry_date' => today()->addDay()->toDateString()]);
        $this->post('/cart/apply-coupon', ['coupon_code' => 'LAST']);
        $key = $this->get('/checkout')->viewData('checkoutKey');
        $this->submit('vnpay', ['checkout_key' => $key])->assertSessionHasNoErrors();
        $this->get('/cart')->assertOk();
        $this->get('/checkout')->assertRedirect(route('user.order.details', 1));
        $this->submit('cod')->assertRedirect(route('user.order.details', 1));
        $this->assertEquals(10000, Order::sole()->discount);
        $this->assertEquals(3, $this->product->fresh()->quantity);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_customer_cannot_cancel_another_order_or_restore_stock_twice(): void
    {
        $this->submit('cod');
        $this->actingAs($this->admin)->put('/account-order/cancel-order', ['order_id' => 1])->assertNotFound();
        $this->actingAs($this->buyer)->put('/account-order/cancel-order', ['order_id' => 1])->assertSessionHasNoErrors();
        $this->putJson('/account-order/cancel-order', ['order_id' => 1])->assertUnprocessable();
        $this->assertSame('canceled', Order::sole()->status);
        $this->assertEquals(5, $this->product->fresh()->quantity);
    }

    public function test_admin_cancel_and_delivery_rules(): void
    {
        $this->submit('cod');
        $this->actingAs($this->admin)->putJson('/admin/order/update-status', ['order_id' => 1, 'order_status' => 'delivered'])->assertUnprocessable();
        $this->put('/admin/order/update-status', ['order_id' => 1, 'order_status' => 'canceled'])->assertSessionHasNoErrors();
        $this->assertEquals(5, $this->product->fresh()->quantity);
        $this->assertSame('declined', Transaction::sole()->status);
    }

    public function test_cod_delivery_return_and_recorded_refund(): void
    {
        $this->submit('cod');
        $this->actingAs($this->admin);
        foreach (['confirmed', 'processing', 'shipping', 'delivered'] as $state) {
            $this->put('/admin/order/update-status', ['order_id' => 1, 'order_status' => $state])->assertSessionHasNoErrors();
            $this->assertSame($state, Order::sole()->status);
        }
        $this->assertSame('approved', Transaction::sole()->status);
        $this->post('/admin/order/1/refund', ['confirm' => 1])->assertSessionHasNoErrors();
        $this->assertSame('returned', Order::sole()->status);
        $this->assertSame('refunded', Transaction::sole()->status);
        $this->assertEquals(5, $this->product->fresh()->quantity);
        Http::assertNothingSent();
    }

    public function test_retry_reserves_again_without_losing_first_attempt(): void
    {
        $this->submit();
        $old = Transaction::sole();
        $this->sendIpn($old, '02');
        $this->actingAs($this->admin)->post('/account-orders/1/retry')->assertNotFound();
        $this->actingAs($this->buyer)->post('/account-orders/1/retry')->assertRedirect();
        $new = Order::sole()->transaction;
        $this->assertNotSame($old->vnp_ref, $new->vnp_ref);
        $this->assertSame('declined', $old->fresh()->status);
        $this->assertSame('pending', $new->status);
        $this->sendIpn($old, '02');
        $this->sendIpn($new);
        $this->assertSame('approved', $new->fresh()->status);
        $this->assertEquals(3, $this->product->fresh()->quantity);
        $this->postJson('/account-orders/1/retry')->assertUnprocessable();
        Mail::assertQueuedCount(1);
    }

    public function test_expired_unknown_or_unsigned_result_never_releases_stock(): void
    {
        $this->submit();
        Http::fakeSequence()->push($this->apiResponse('querydr', '01', '02', false))
            ->push($this->apiResponse('querydr', '01', '01'))
            ->push($this->apiResponse('querydr', '01', '02'));
        $this->artisan('vnpay:reconcile')->assertSuccessful();
        Http::assertNothingSent();
        $this->travel(16)->minutes();
        foreach ([1, 2] as $i) {
            $this->artisan('vnpay:reconcile')->assertSuccessful();
            $this->assertSame('pending', Transaction::sole()->status);
            $this->assertEquals(3, $this->product->fresh()->quantity);
            $this->travel(6)->minutes();
        }
        $this->artisan('vnpay:reconcile')->assertSuccessful();
        $this->assertSame('canceled', Order::sole()->status);
        $this->assertEquals(5, $this->product->fresh()->quantity);
    }

    public function test_signed_query_recovers_missing_ipn(): void
    {
        $this->submit();
        Http::fake(['*' => Http::response($this->apiResponse('querydr', '01', '00'))]);
        $this->travel(16)->minutes();
        $this->artisan('vnpay:reconcile')->assertSuccessful();
        $this->assertSame('approved', Transaction::sole()->status);
        $this->sendIpn(Transaction::sole());
        $this->assertEquals(3, $this->product->fresh()->quantity);
        Mail::assertQueuedCount(1);
    }

    public function test_refund_cannot_be_repeated_and_waits_for_signed_final_result(): void
    {
        $this->submit();
        $this->sendIpn(Transaction::sole());
        Http::fakeSequence()->push($this->apiResponse('refund', '02', '05'))->push($this->apiResponse('querydr', '02', '00'));
        $this->actingAs($this->admin)->get('/admin/order/1/details')->assertOk()->assertSee('Hoàn tiền');
        $this->post('/admin/order/1/refund', ['confirm' => 1])->assertSessionHasNoErrors();
        $this->assertSame('pending', Transaction::sole()->refund_status);
        $this->assertEquals(3, $this->product->fresh()->quantity);
        $this->postJson('/admin/order/1/refund', ['confirm' => 1])->assertUnprocessable();
        $this->travel(6)->minutes();
        $this->artisan('vnpay:reconcile')->assertSuccessful();
        $this->assertSame('refunded', Transaction::sole()->status);
        $this->assertSame('canceled', Order::sole()->status);
        $this->assertEquals(5, $this->product->fresh()->quantity);
        Http::assertSentCount(2);
    }

    public function test_coupon_limits_tax_and_delivery_use_the_same_totals(): void
    {
        config(['cart.tax' => 10, 'cart.shipping_fee' => 30000, 'cart.free_shipping_from' => 200000]);
        Coupon::forceCreate(['code' => 'TEST', 'type' => 'percent', 'value' => 10, 'cart_value' => 100000, 'per_user_limit' => 1, 'expiry_date' => today()->addDay()->toDateString()]);
        $this->post('/cart/apply-coupon', ['coupon_code' => 'TEST'])->assertSessionHas('discounts.total', '228000.00');
        $this->get('/cart')->assertOk()->assertSee('30,000');
        $this->get('/checkout')->assertOk()->assertSee('228000.00');
        $this->submit('cod')->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertEquals(228000, $order->total);
        $this->assertEquals(18000, $order->tax);
        $this->assertEquals(30000, $order->shipping_fee);
        $this->add();
        $this->post('/cart/apply-coupon', ['coupon_code' => 'TEST'])->assertSessionHas('error');
        $this->put('/account-order/cancel-order', ['order_id' => 1]);
        $this->post('/cart/apply-coupon', ['coupon_code' => 'TEST'])->assertSessionHas('discounts.total', '228000.00');
    }

    public function test_invalid_or_ambiguous_api_response_does_not_change_the_order(): void
    {
        $this->submit();
        Http::fakeSequence()->push(['vnp_ResponseCode' => '99'])
            ->push($this->apiResponse('querydr', '01', '00', false))->pushStatus(503);
        $this->travel(16)->minutes();
        for ($i = 0; $i < 3; $i++) {
            $this->artisan('vnpay:reconcile')->assertSuccessful();
            $this->travel(6)->minutes();
            $this->assertSame('query_unverified', Transaction::sole()->review_reason);
            $this->assertSame('pending', Transaction::sole()->status);
            $this->assertEquals(3, $this->product->fresh()->quantity);
        }
        Http::assertSentCount(3);
        $this->postJson('/account-orders/1/retry')->assertUnprocessable();
    }

    public function test_confirmed_refund_has_one_signed_request_and_one_stock_release(): void
    {
        $this->submit();
        $this->sendIpn(Transaction::sole());
        Http::fake(['*' => Http::response($this->apiResponse('refund', '02', '00'))]);
        $this->actingAs($this->admin)->postJson('/admin/order/1/refund')->assertUnprocessable();
        $this->post('/admin/order/1/refund', ['confirm' => 1])->assertSessionHasNoErrors();
        $this->postJson('/admin/order/1/refund', ['confirm' => 1])->assertUnprocessable();
        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $fields = ['RequestId', 'Version', 'Command', 'TmnCode', 'TransactionType', 'TxnRef', 'Amount', 'TransactionNo',
                'TransactionDate', 'CreateBy', 'CreateDate', 'IpAddr', 'OrderInfo'];
            $signature = hash_hmac('sha512', implode('|', array_map(fn ($field) => $request['vnp_'.$field], $fields)), 'TestKey');

            return $request['vnp_SecureHash'] === $signature && $request['vnp_Amount'] === 24200000
                && $request['vnp_TransactionType'] === '02' && $request['vnp_TransactionNo'] === '12345';
        });
        $this->assertSame('refunded', Transaction::sole()->status);
        $this->assertEquals(5, $this->product->fresh()->quantity);
    }

    public function test_refund_timeout_never_resends_money_or_releases_stock(): void
    {
        $this->submit();
        $this->sendIpn(Transaction::sole());
        Http::fakeSequence()->pushStatus(504)->push($this->apiResponse('querydr', '01', '00'));
        $this->actingAs($this->admin)->post('/admin/order/1/refund', ['confirm' => 1]);
        $this->travel(6)->minutes();
        $this->artisan('vnpay:reconcile')->assertSuccessful();
        $this->assertSame('pending', Transaction::sole()->refund_status);
        $this->assertSame('approved', Transaction::sole()->status);
        $this->assertEquals(3, $this->product->fresh()->quantity);
        $this->postJson('/admin/order/1/refund', ['confirm' => 1])->assertUnprocessable();
        Http::assertSentCount(2);
    }

    public function test_retry_fails_when_price_or_stock_changes(): void
    {
        $this->submit();
        $this->sendIpn(Transaction::sole(), '02');
        $this->product->forceFill(['quantity' => 1])->save();
        $this->postJson('/account-orders/1/retry')->assertUnprocessable();
        $this->product->forceFill(['quantity' => 5, 'regular_price' => 120000])->save();
        $this->postJson('/account-orders/1/retry')->assertUnprocessable();
        $this->assertSame('canceled', Order::sole()->status);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertEquals(5, $this->product->fresh()->quantity);
    }

    public function test_stale_checkout_never_charges_a_different_amount(): void
    {
        $key = $this->get('/checkout')->viewData('checkoutKey');
        config(['cart.shipping_fee' => 20000]);
        $this->submit('cod', ['checkout_key' => $key])->assertSessionHasErrors('mode');
        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(5, $this->product->fresh()->quantity);
        config(['cart.free_shipping_from' => 200000]);
        $this->assertEquals(0, $this->get('/checkout')->viewData('amounts')['shipping_fee']);
    }

    public function test_coupon_usage_cap_cannot_be_bypassed_by_another_account(): void
    {
        $this->actingAs($this->admin)->get('/admin/coupon/add')->assertOk();
        Coupon::forceCreate(['code' => 'LIMIT', 'type' => 'fixed', 'value' => 10000, 'cart_value' => 100000, 'usage_limit' => 1, 'expiry_date' => today()->addDay()->toDateString()]);
        $this->get('/admin/coupon/1/edit')->assertOk();
        $this->actingAs($this->buyer)->post('/cart/apply-coupon', ['coupon_code' => 'LIMIT']);
        $this->submit('cod')->assertSessionHasNoErrors();
        $this->actingAs($this->admin);
        $this->add();
        $this->post('/cart/apply-coupon', ['coupon_code' => 'LIMIT'])->assertSessionHas('error');
    }

    public function test_late_success_on_an_old_attempt_blocks_retry_and_fulfillment(): void
    {
        $this->submit();
        $old = Transaction::sole();
        $this->sendIpn($old, '02');
        $this->post('/account-orders/1/retry')->assertRedirect();
        $this->sendIpn($old);
        $this->assertSame('late_success', $old->fresh()->review_reason);
        $this->postJson('/account-orders/1/retry')->assertUnprocessable();
        $this->get('/account-orders/1/details')->assertOk()->assertSee('Cửa hàng cần đối soát');
        $this->sendIpn(Order::sole()->transaction);
        Mail::assertNothingOutgoing();
        $this->actingAs($this->admin)->putJson('/admin/order/update-status', [
            'order_id' => 1, 'order_status' => 'confirmed',
        ])->assertUnprocessable();
        $this->postJson('/admin/order/1/refund', ['confirm' => 1])->assertUnprocessable();
        $this->assertEquals(3, $this->product->fresh()->quantity);
        $this->assertDatabaseCount('transactions', 2);
        Http::assertNothingSent();
    }

    public function test_invalid_api_configuration_does_not_start_a_refund_or_release_stock(): void
    {
        $this->submit();
        config(['vnpay.merchant_ip' => '']);
        $this->travel(16)->minutes();
        $this->artisan('vnpay:reconcile')->expectsOutput('#1 review')->assertSuccessful();
        $this->assertSame('query_unverified', Transaction::sole()->review_reason);
        $this->sendIpn(Transaction::sole());
        $this->actingAs($this->admin)->postJson('/admin/order/1/refund', ['confirm' => 1])->assertUnprocessable();
        $this->assertNull(Transaction::sole()->refund_request_id);
        $this->assertNull(Transaction::sole()->refund_status);
        $this->assertSame('approved', Transaction::sole()->status);
        $this->assertEquals(3, $this->product->fresh()->quantity);
        Http::assertNothingSent();
    }
}
