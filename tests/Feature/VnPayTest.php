<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Surfsidemedia\Shoppingcart\Facades\Cart;
use Tests\TestCase;

class VnPayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['vnpay.vnp_TmnCode' => 'TESTCODE',
            'vnpay.vnp_HashSecret' => 'TestKey', 'vnpay.vnp_ReturnUrl' => 'https://shop.test/payment/vnpay-return',
            'vnpay.vnp_Url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html']);
        Mail::fake();
        $this->actingAs(User::create(['name' => 'Test', 'email' => 'shop@example.org', 'mobile' => '0123456789', 'password' => 'test']));
        Product::forceCreate(['name' => 'Test', 'slug' => 'test', 'description' => 'test', 'regular_price' => 100000,
            'SKU' => 'test', 'quantity' => 5, 'stock_status' => 'Có hàng']);
        Cart::instance('cart')->add(1, 'Test', 2, 100000);
    }

    private function checkout(string $mode = 'vnpay')
    {
        return $this->post('/place-an-order', ['mode' => $mode, 'name' => 'Test', 'phone' => '0123456789',
            'zip' => '123456', 'state' => 'test', 'city' => 'test', 'address' => 'test', 'locality' => 'test', 'landmark' => 'test']);
    }

    private function start(): array
    {
        $response = $this->checkout()->assertSessionHasNoErrors()->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $fields);
        $hash = $fields['vnp_SecureHash'];
        unset($fields['vnp_SecureHash']);
        ksort($fields);
        $this->assertSame(hash_hmac('sha512', http_build_query($fields), 'TestKey'), $hash);
        $this->assertSame('24200000', $fields['vnp_Amount']);
        Mail::assertNothingOutgoing();

        return ['vnp_TmnCode' => 'TESTCODE', 'vnp_Amount' => $fields['vnp_Amount'], 'vnp_TxnRef' => $fields['vnp_TxnRef'],
            'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => '1234567'];
    }

    private function signed(array $fields): string
    {
        ksort($fields);
        $query = http_build_query($fields);

        return '?'.$query.'&vnp_SecureHash='.hash_hmac('sha512', $query, 'TestKey');
    }

    public function test_only_ipn_confirms_once(): void
    {
        $query = $this->signed($this->start());
        $this->get('/payment/vnpay-return'.$query)->assertOk()->assertViewHas('pending', true);
        $this->assertSame('pending', Transaction::first()->status);
        $this->get('/payment/vnpay-ipn'.$query)->assertJson(['RspCode' => '00']);
        $this->get('/payment/vnpay-ipn'.$query)->assertJson(['RspCode' => '02']);
        $this->get('/payment/vnpay-return'.$query)->assertRedirect(route('cart.order.confirmation'));
        $this->assertSame('approved', Transaction::first()->status);
        $this->assertEquals(3, Product::first()->quantity);
        Mail::assertQueuedCount(1);
    }

    public function test_invalid_notifications_leave_order_unchanged(): void
    {
        $fields = $this->start();
        $url = '/payment/vnpay-ipn';
        $this->get($url.$this->signed($fields).'x')->assertJson(['RspCode' => '97']);
        $this->get($url.$this->signed(['vnp_TmnCode' => 'OTHER'] + $fields))->assertJson(['RspCode' => '97']);
        $this->get($url.$this->signed(['vnp_Amount' => '1'] + $fields))->assertJson(['RspCode' => '04']);
        $this->get($url.$this->signed(['vnp_TxnRef' => 'other'] + $fields))->assertJson(['RspCode' => '01']);
        $this->assertSame('pending', Transaction::first()->status);
        Mail::assertNothingOutgoing();
    }

    public function test_failed_payment_restores_inventory_once(): void
    {
        $url = '/payment/vnpay-ipn'.$this->signed(['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02'] + $this->start());
        $this->get($url)->assertJson(['RspCode' => '00']);
        $this->get($url)->assertJson(['RspCode' => '02']);
        $this->assertSame('declined', Transaction::first()->status);
        $this->assertSame('canceled', Transaction::first()->order->status);
        $this->assertEquals(5, Product::first()->quantity);
        Mail::assertNothingOutgoing();
    }

    public function test_missing_secret_rolls_back_checkout(): void
    {
        config(['vnpay.vnp_HashSecret' => '']);
        $this->checkout()->assertSessionHasErrors('mode');
        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(5, Product::first()->quantity);
    }

    public function test_cod_still_works(): void
    {
        $this->checkout('cod')->assertRedirect(route('cart.order.confirmation'));
        $this->assertSame('cod', Transaction::first()->mode);
        Mail::assertQueuedCount(1);
    }

    public function test_return_preserves_new_cart_items(): void
    {
        $query = $this->signed($this->start());
        Cart::instance('cart')->add(2, 'New', 1, 50000);
        $this->get('/payment/vnpay-ipn'.$query)->assertJson(['RspCode' => '00']);
        $this->get('/payment/vnpay-return'.$query)->assertRedirect(route('cart.order.confirmation'));
        $this->assertEquals(3, Cart::instance('cart')->count());
    }

    public function test_pending_return_keeps_cart_until_delayed_ipn_confirms_payment(): void
    {
        $query = $this->signed($this->start());
        $this->get('/payment/vnpay-return'.$query)->assertViewHas('pending', true);
        $this->assertEquals(2, Cart::instance('cart')->count());
        $this->get('/payment/vnpay-ipn'.$query)->assertJson(['RspCode' => '00']);
        $this->get('/checkout')->assertRedirect(route('cart.order.confirmation'));
        $this->assertEquals(0, Cart::instance('cart')->count());
    }

    public function test_price_change_blocks_payment(): void
    {
        Product::whereKey(1)->update(['regular_price' => 150000]);
        $this->checkout()->assertSessionHasErrors('mode');
        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(5, Product::first()->quantity);
    }

    public function test_non_success_status_cannot_approve_payment(): void
    {
        $query = $this->signed(['vnp_TransactionStatus' => '02'] + $this->start());
        $this->get('/payment/vnpay-ipn'.$query)->assertJson(['RspCode' => '00']);
        $this->assertSame('declined', Transaction::first()->status);
        Mail::assertNothingOutgoing();
    }
}
