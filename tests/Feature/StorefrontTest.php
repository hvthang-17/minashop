<?php

namespace Tests\Feature;

use App\Mail\OrderStatusMail;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DashboardStats;
use App\Services\OrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private User $admin;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        $this->admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@example.test', 'mobile' => '0123456788', 'password' => 'test', 'utype' => 'ADM']);
        $this->buyer = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'mobile' => '0123456789', 'password' => 'test']);
        $this->actingAs($this->buyer);
        $this->product = Product::forceCreate([
            'name' => 'Serum', 'slug' => 'serum', 'SKU' => 'S1', 'regular_price' => 150000, 'sale_price' => 100000,
            'quantity' => 4, 'stock_status' => 'Có hàng', 'description' => 'Mô tả', 'short_description' => 'Serum cấp ẩm',
            'image' => 'test.jpg', 'featured' => 1, 'variant_group' => 'SER', 'variant_label' => '50 ml', 'lot_number' => 'LOT-A',
            'expires_on' => today('Asia/Ho_Chi_Minh')->addDays(10)->toDateString(),
            'brand_id' => Brand::forceCreate(['name' => 'Brand', 'slug' => 'brand'])->id,
            'category_id' => Category::forceCreate(['name' => 'Category', 'slug' => 'category'])->id,
        ]);
    }

    private function checkout()
    {
        return $this->post('/place-an-order', ['mode' => 'cod', 'name' => 'Buyer', 'phone' => '0123456789', 'zip' => '123456',
            'state' => 'Hà Nội', 'city' => 'Hà Nội', 'address' => 'Test', 'locality' => 'Test', 'landmark' => 'Test']);
    }

    public function test_admin_can_add_and_link_variants_with_independent_stock_and_prices(): void
    {
        $this->actingAs($this->admin)->get('/admin/product/add')->assertOk()->assertSee('variant_group');
        $this->get('/admin/product/1/edit')->assertOk()->assertSee('LOT-A');
        $data = $this->product->only('name', 'short_description', 'description', 'regular_price', 'stock_status', 'quantity', 'featured', 'category_id', 'brand_id', 'variant_group');
        $this->postJson('/admin/product/store', ['SKU' => 'S1', 'expires_on' => '2026-02-31'] + $data)
            ->assertJsonValidationErrors(['variant_label', 'SKU', 'expires_on']);
        $this->post('/admin/product/store', ['SKU' => 'S2', 'variant_label' => '100 ml', 'lot_number' => 'LOT-B', 'skin_type' => 'Da khô'] + $data)->assertSessionHasNoErrors();
        $other = Product::where('SKU', 'S2')->firstOrFail();
        $this->get('/shop/serum')->assertOk()->assertSee('100 ml')->assertSee(route('shop.product.details', $other->slug));
        $this->get('/shop/'.$other->slug)->assertOk()->assertSee('Da khô');
        $this->actingAs($this->buyer)->post('/cart/add', ['id' => $other->id, 'quantity' => 1]);
        $this->checkout()->assertSessionHasNoErrors();
        $line = Order::sole()->orderItems()->sole();
        $this->assertSame('LOT-B', $line->product_snapshot['lot']);
        $this->assertSame('100 ml', $line->product_snapshot['variant']);
        $this->assertEquals(150000, $line->price);
        $this->assertEquals(3, $other->fresh()->quantity);
        $this->assertEquals(4, $this->product->fresh()->quantity);
    }

    public function test_expiry_is_rechecked_between_cart_and_checkout_even_with_cached_catalog(): void
    {
        $this->get('/shop')->assertOk()->assertSee('Serum');
        $this->post('/cart/add', ['id' => 1, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->travel(11)->days();
        $this->checkout()->assertSessionHasErrors('mode');
        $this->postJson('/cart/add', ['id' => 1, 'quantity' => 1])->assertJsonValidationErrors('quantity');
        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(4, $this->product->fresh()->quantity);
        $this->assertEquals(0, $this->get('/shop')->viewData('products')->total());
        $this->get('/shop/serum')->assertSee('đã hết hạn')->assertSee('OutOfStock')->assertDontSee('name="addtocart-form"', false);
        $this->assertStringNotContainsString('/shop/serum', $this->get('/sitemap.xml')->streamedContent());
    }

    public function test_changing_a_lot_after_cart_add_requires_new_consent(): void
    {
        $this->post('/cart/add', ['id' => 1, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->product->forceFill(['lot_number' => 'LOT-NEW'])->save();
        $this->checkout()->assertSessionHasErrors('mode');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(4, $this->product->fresh()->quantity);
    }

    public function test_product_metadata_matches_the_offer_and_cannot_break_out_of_json(): void
    {
        $this->product->forceFill(['name' => 'Serum </script><script>test</script>'])->save();
        $html = $this->get('/shop/serum')->assertOk()->assertSee('rel="canonical"', false)->getContent();
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $match);
        $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Product', $schema['@type']);
        $this->assertSame('S1', $schema['sku']);
        $this->assertEquals(100000, $schema['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $schema['offers']['availability']);
        $this->assertStringContainsString('/shop/serum', $this->get('/sitemap.xml')->streamedContent());
    }

    public function test_chat_uses_live_inventory_and_falls_back_when_api_is_disabled(): void
    {
        config(['services.gemini.key' => '']);
        $this->postJson('/chat/send', ['message' => 'serum'])->assertOk()->assertJsonPath('products.0.price', '100.000 đ');
        $this->product->forceFill(['quantity' => 0])->save();
        $this->postJson('/chat/send', ['message' => 'serum'])->assertJsonCount(0, 'products');
        config(['services.gemini.key' => 'test', 'services.gemini.daily_limit' => 0]);
        $this->postJson('/chat/send', ['message' => 'serum'])->assertOk();
        $this->postJson('/chat/send', ['message' => 'chẩn đoán viêm da'])->assertJsonPath('bot.message', fn ($reply) => str_contains($reply, 'bác sĩ'));
        Http::assertNothingSent();
    }

    public function test_chat_rechecks_products_after_provider_delay(): void
    {
        config(['services.gemini.key' => 'test', 'services.gemini.daily_limit' => 1]);
        Http::fake(function () {
            $this->product->forceFill(['quantity' => 0])->save();

            return Http::response(['candidates' => [['content' => ['parts' => [['text' => 'old stock']]]]]]);
        });
        $this->postJson('/chat/send', ['message' => 'serum'])->assertOk()->assertJsonCount(0, 'products')->assertDontSee('old stock');
        $this->postJson('/chat/send', ['message' => 'serum'])->assertOk();
        Http::assertSentCount(1);
    }

    public function test_dashboard_counts_only_paid_orders_and_status_messages_are_queued_once(): void
    {
        $this->post('/cart/add', ['id' => 1, 'quantity' => 1]);
        $this->checkout()->assertSessionHasNoErrors();
        $order = Order::sole();
        $stats = app(DashboardStats::class);
        $this->assertEquals(0, $stats->overview()['income']->n);
        $this->assertCount(1, $stats->overview()['expiry']);
        $this->actingAs($this->admin);
        foreach (['confirmed', 'processing', 'shipping', 'delivered'] as $target) {
            app(OrderWorkflow::class)->transition($order->id, $target);
        }
        $this->putJson('/admin/order/update-status', ['order_id' => $order->id, 'order_status' => 'delivered'])->assertUnprocessable();
        Mail::assertQueued(OrderStatusMail::class, 4);
        Mail::assertQueued(OrderStatusMail::class, fn ($mail) => $mail->hasTo($this->buyer->email) && $mail->status === 'delivered' && str_contains($mail->render(), 'Đã giao'));
        $data = $stats->overview();
        $this->assertEquals($order->total, $data['income']->cod);
        $this->assertEquals(1, $data['best']->sole()->sold);
        $this->post('/admin/order/'.$order->id.'/refund', ['confirm' => 1])->assertSessionHasNoErrors();
        $this->assertEquals(0, $stats->overview()['income']->n);
        Mail::assertQueued(OrderStatusMail::class, fn ($mail) => $mail->refunded && $mail->status === 'returned');
    }
}
