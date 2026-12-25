<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Surfsidemedia\Shoppingcart\Facades\Cart;
use Tests\TestCase;

class CatalogSafetyTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private User $buyer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->buyer = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'mobile' => '0123456789', 'password' => 'test']);
        $this->admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@example.test', 'mobile' => '0123456788', 'password' => 'test', 'utype' => 'ADM']);
        $brand = Brand::forceCreate(['name' => 'Test Brand', 'slug' => 'test-brand']);
        $category = Category::forceCreate(['name' => 'Test Category', 'slug' => 'test-category']);
        $this->product = Product::forceCreate([
            'name' => 'Original serum', 'slug' => 'original-serum', 'SKU' => 'SERUM1',
            'regular_price' => 1500000, 'sale_price' => 1200000, 'stock_status' => 'Có hàng',
            'quantity' => 3, 'description' => 'Description', 'short_description' => 'Serum',
            'brand_id' => $brand->id, 'category_id' => $category->id, 'featured' => 0, 'image' => 'original.jpg',
        ]);
    }

    private function purchase(): Order
    {
        $this->actingAs($this->buyer)->post('/cart/add', [
            'id' => $this->product->id, 'quantity' => 1, 'price' => 1, 'name' => 'Changed',
        ])->assertSessionHasNoErrors();
        $this->post('/place-an-order', [
            'mode' => 'cod', 'name' => 'Buyer', 'phone' => '0123456789', 'zip' => '123456',
            'state' => 'Test', 'city' => 'Test', 'address' => 'Test', 'locality' => 'Test', 'landmark' => 'Test',
        ])->assertSessionHasNoErrors()->assertRedirect(route('cart.order.confirmation'));

        return Order::sole();
    }

    public function test_price_filters_use_actual_price_and_do_not_hide_expensive_products(): void
    {
        $this->get('/shop')->assertOk()->assertSee('Original serum');
        $this->get('/shop?brands=1&categories=1&size=102&min=0&max=1200000&order=3')
            ->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 1);
        $this->get('/shop?min=1300000')->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 0);
        $this->get('/shop/unknown-product')->assertNotFound();
    }

    public function test_malformed_filters_and_out_of_range_inputs_are_rejected(): void
    {
        foreach (['brands=abc', 'categories=1,xyz', 'size=103', 'order=7', 'min=9&max=1', 'min=-1', 'page=0', 'brands=999'] as $query) {
            $this->getJson('/shop?'.$query)->assertUnprocessable();
        }
        $this->getJson('/search?query[]=bad')->assertUnprocessable();
        $this->postJson('/cart/add', ['id' => 1, 'quantity' => 4])->assertUnprocessable();
        $this->get('/shop?brands=&categories=')->assertOk();
    }

    public function test_large_order_and_catalog_archive_preserve_customer_and_admin_history(): void
    {
        $order = $this->purchase();
        $this->assertEquals(1452000, $order->total);
        $line = $order->orderItems()->sole();
        $this->assertEquals(1200000, $line->price);
        $this->assertSame('Original serum', $line->product_snapshot['name']);
        $this->assertSame('original.jpg', $line->product_snapshot['image']);
        $this->product->forceFill(['name' => 'Changed serum', 'SKU' => 'NEW'])->save();
        $this->actingAs($this->admin)->delete('/admin/brand/1/delete')->assertRedirect();
        $this->delete('/admin/category/1/delete')->assertRedirect();
        $this->assertDatabaseHas('brands', ['id' => 1, 'deleted_at' => null]);
        $this->assertDatabaseHas('categories', ['id' => 1, 'deleted_at' => null]);
        $this->delete('/admin/product/1/delete')->assertRedirect();
        $this->delete('/admin/category/1/delete')->assertRedirect();
        $this->delete('/admin/brand/1/delete')->assertRedirect();
        foreach (['products', 'brands', 'categories'] as $table) {
            $this->assertSoftDeleted($table, ['id' => 1]);
        }
        $this->get('/shop/original-serum')->assertNotFound();
        $this->get('/admin/order/1/details')->assertOk()->assertSee('Original serum')->assertSee('SERUM1');
        $this->actingAs($this->buyer)->get('/account-orders/1/details')->assertOk()
            ->assertSee('Original serum')->assertSee('Test Brand')->assertSee('Test Category');
        $this->get('/order-confirmation')->assertOk()->assertSee('Original serum');
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_database_blocks_hard_deletes_of_referenced_records(): void
    {
        $order = $this->purchase();
        foreach ([$order, $this->product, $this->product->category, $this->product->brand, $this->buyer] as $model) {
            try {
                $model->getConnection()->table($model->getTable())->where('id', $model->id)->delete();
                $this->fail('Unexpected deletion of '.$model->getTable());
            } catch (QueryException $e) {
                $this->assertStringContainsString('FOREIGN KEY', $e->getMessage());
            }
        }
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_archived_products_cannot_be_ordered_or_moved_from_wishlist(): void
    {
        $this->actingAs($this->buyer)->post('/wishlist/add', ['id' => 1, 'quantity' => 1, 'price' => 1]);
        $row = Cart::instance('wishlist')->content()->first();
        $this->assertEquals(1200000, $row->price);
        $this->product->delete();
        $this->post('/wishlist/move-to-cart/'.$row->rowId)->assertNotFound();
        $this->post('/cart/add', ['id' => 1, 'quantity' => 1])->assertNotFound();
        $this->assertEquals(0, Cart::instance('cart')->count());
    }

    public function test_admin_validation_matches_create_update_and_upload_rules(): void
    {
        $data = $this->product->only('id', 'name', 'SKU', 'regular_price', 'sale_price', 'stock_status',
            'quantity', 'description', 'short_description', 'brand_id', 'category_id', 'featured');
        $this->actingAs($this->admin)->putJson('/admin/product/update', [
            'quantity' => 1.5, 'sale_price' => -1, 'brand_id' => 999, 'stock_status' => 'other',
            'images' => [UploadedFile::fake()->create('fake.jpg', 20, 'text/plain')],
        ] + $data)->assertUnprocessable()->assertJsonValidationErrors(['quantity', 'sale_price', 'brand_id', 'stock_status', 'images.0']);
        $this->put('/admin/product/update', $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.products'));
        $this->postJson('/admin/product/store', $data)->assertJsonValidationErrors(['id', 'slug']);
        $this->putJson('/admin/order/update-status', ['order_id' => 1, 'order_status' => 'invalid'])
            ->assertUnprocessable();
        $this->postJson('/admin/coupon/store', ['type' => 'percent', 'value' => 101])
            ->assertJsonValidationErrors('value');
    }

    public function test_existing_cart_quantity_cannot_exceed_available_stock(): void
    {
        $this->post('/cart/add', ['id' => 1, 'quantity' => 3])->assertSessionHasNoErrors();
        $line = Cart::instance('cart')->content()->sole();
        $this->putJson('/cart/increase-quantity/'.$line->rowId)->assertJsonValidationErrors('quantity');
        $this->postJson('/cart/add', ['id' => 1, 'quantity' => 1])->assertJsonValidationErrors('quantity');
        $this->assertEquals(3, Cart::instance('cart')->count());
        $this->delete('/cart/remove/unknown')->assertNotFound();
    }

    public function test_fixed_coupon_is_not_treated_as_percentage(): void
    {
        $this->actingAs($this->admin)->post('/admin/coupon/store', [
            'code' => 'TEST', 'type' => 'fixed', 'value' => 200000,
            'cart_value' => 1000000, 'expiry_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->buyer)->post('/cart/add', ['id' => 1, 'quantity' => 1]);
        $this->post('/cart/apply-coupon', ['coupon_code' => 'TEST'])
            ->assertSessionHas('discounts.discount', '200000.00')
            ->assertSessionHas('discounts.total', '1210000.00');
    }

    public function test_bad_address_rolls_back_and_preserves_inventory(): void
    {
        $this->actingAs($this->buyer)->post('/cart/add', ['id' => 1, 'quantity' => 1]);
        $this->postJson('/place-an-order', ['mode' => 'cod', 'name' => ['invalid'], 'state' => str_repeat('x', 256)])
            ->assertJsonValidationErrors(['name', 'state']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertEquals(3, $this->product->fresh()->quantity);
    }

    public function test_archived_filters_and_invalid_slides_are_rejected(): void
    {
        $this->actingAs($this->admin)->postJson('/admin/slide/store', ['link' => 'invalid', 'status' => 'other'])
            ->assertJsonValidationErrors(['link', 'status']);
        $this->product->delete();
        $this->product->brand->delete();
        $this->getJson('/shop?brands=1')->assertJsonValidationErrors('brands');
    }

    public function test_catalog_cache_reused_then_invalidated_on_price_change_archive_and_restore(): void
    {
        $catalog = app(\App\Services\CatalogData::class);
        $this->assertSame(1, $catalog->brands()->sole()->products_count);
        $this->assertEquals(1200000, $catalog->limits()->high);
        $this->assertSame(1, $catalog->categories()->sole()->products_count);
        $db = \Illuminate\Support\Facades\DB::connection();
        $db->enableQueryLog();
        $catalog->brands();
        $catalog->limits();
        $catalog->categories();
        $this->assertEmpty($db->getQueryLog());
        $db->disableQueryLog();
        $this->product->forceFill(['sale_price' => 900000])->save();
        $this->assertEquals(900000, $catalog->limits()->high);
        $this->product->delete();
        $this->assertSame(0, $catalog->brands()->sole()->products_count);
        $this->product->restore();
        $this->assertSame(1, $catalog->categories()->sole()->products_count);
    }

    public function test_listing_query_count_remains_constant_and_ratings_are_aggregated(): void
    {
        $count = function () {
            $this->get('/shop')->assertOk();
            $db = \Illuminate\Support\Facades\DB::connection();
            $db->flushQueryLog();
            $db->enableQueryLog();
            $this->get('/shop')->assertOk();
            $db->disableQueryLog();

            return count($db->getQueryLog());
        };
        $single = $count();
        foreach (range(2, 12) as $n) {
            $copy = $this->product->replicate();
            $copy->forceFill(['name' => 'Product '.$n, 'slug' => 'serum-'.$n, 'SKU' => 'ITEM'.$n])->save();
        }
        foreach ([3, 5] as $rating) {
            \App\Models\Comment::create(['product_id' => $copy->id, 'name' => 'Buyer', 'email' => 'test@example.test', 'review' => 'Ok', 'rating' => $rating]);
        }
        $this->assertSame($single, $count());
        $top = $this->get('/')->assertOk()->viewData('topRatedProducts');
        $this->assertCount(8, $top);
        $this->assertSame($copy->id, $top->first()->id);
        $this->assertEquals(4, $top->first()->averageRating());
        $this->assertFalse($top->first()->relationLoaded('comments'));
        $this->assertCount(8, $this->get('/shop/original-serum')->assertOk()->viewData('rproducts'));
    }

    public function test_admin_routes_are_callable_and_protected_after_split(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($route) => $route->named('admin.*'));
        $this->assertCount(39, $routes);
        foreach ($routes as $route) {
            $this->assertContains(\App\Http\Middleware\AuthAdmin::class, $route->middleware());
            $this->assertTrue(is_callable([$route->getController(), $route->getActionMethod()]), $route->getName());
        }
        $this->actingAs($this->buyer)->get('/admin/products')->assertRedirect(route('login'));
        $this->actingAs($this->admin)->get('/admin/products')->assertOk()->assertSee('Original serum');
        $this->getJson('/admin/search?query=serum')->assertOk()->assertJsonCount(1);
    }

    public function test_review_email_is_queued_only_for_valid_reviews(): void
    {
        $this->actingAs($this->buyer)->postJson('/product/1/comments', ['rating' => 7])->assertUnprocessable();
        Mail::assertNothingOutgoing();
        $this->post('/product/1/comments', ['name' => 'Reviewer', 'email' => 'review@example.test', 'review' => 'Ok', 'rating' => 4])->assertSessionHasNoErrors();
        Mail::assertNothingSent();
        Mail::assertQueued(\App\Mail\SendEmailNotification::class, fn ($mail) => $mail->hasTo('review@example.test') && $mail->afterCommit && $mail->tries === 3);
    }

    public function test_order_email_can_be_restored_by_the_queue_worker(): void
    {
        $order = $this->purchase();
        Mail::assertNothingSent();
        Mail::assertQueued(\App\Mail\OrderConfirmationMail::class, function ($mail) use ($order) {
            $restored = unserialize(serialize($mail));
            $this->assertSame($order->id, $restored->order->id);
            $this->assertStringContainsString('COD', $restored->render());

            return $mail->hasTo($this->buyer->email) && $mail->afterCommit;
        });
    }

    public function test_chat_context_contains_current_question_once_and_excludes_other_users(): void
    {
        config(['services.gemini.key' => 'fake']);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['candidates' => [['content' => ['parts' => [['text' => 'OK']]]]]])]);
        $this->actingAs($this->admin)->postJson('/chat/send', ['message' => 'private'])->assertOk();
        $this->actingAs($this->buyer)->postJson('/chat/send', ['message' => 'serum'])->assertJsonPath('bot.message', 'OK');
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request['contents'] === [['role' => 'user', 'parts' => [['text' => 'serum']]]]);
    }

    public function test_dashboard_always_returns_twelve_months_and_separates_prior_year(): void
    {
        $order = $this->purchase();
        $data = $this->actingAs($this->admin)->get('/admin')->assertOk();
        $amounts = explode(',', $data->viewData('OrderedAmountM'));
        $this->assertCount(12, $amounts);
        $this->assertEquals($order->total, $amounts[now()->month - 1]);
        $order->forceFill(['created_at' => now()->startOfYear()->subDay()])->save();
        $stats = app(\App\Services\DashboardStats::class)->overview();
        $this->assertEquals(0, $stats['TotalAmount']);
        $this->assertEquals(1, $stats['dashboarDatas'][0]->Total);
        $this->assertSame(1, $stats['orders']->first()->order_items_count);
    }
}
