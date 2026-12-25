<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\AuthAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');
Route::pattern('order_id', '[0-9]+');
Route::pattern('productId', '[0-9]+');

Auth::routes();

Route::get('/', [HomeController::class, 'index'])->name('home.index');
Route::get('/sitemap.xml', [HomeController::class, 'sitemap'])->name('sitemap');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{product_slug}', [ShopController::class, 'product_details'])->name('shop.product.details');
Route::put('/cart/increase-quantity/{rowId}', [CartController::class, 'increase_cart_quantity'])->name('cart.qty.increase');
Route::put('/cart/decrease-quantity/{rowId}', [CartController::class, 'decrease_cart_quantity'])->name('cart.qty.decrease');
Route::delete('/cart/remove/{rowId}', [CartController::class, 'remove_item'])->name('cart.item.remove');
Route::delete('/cart/clear', [CartController::class, 'empty_cart'])->name('cart.empty');

Route::post('/cart/apply-coupon', [CartController::class, 'apply_coupon_code'])->name('cart.coupon.apply');
Route::delete('/cart/remove-coupon', [CartController::class, 'remove_coupon_code'])->name('cart.coupon.remove');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add_to_cart'])->name('cart.add');

Route::post('/wishlist/add', [WishlistController::class, 'add_to_wishlist'])->name('wishlist.add');
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::delete('/wishlist/item/remove/{rowId}', [WishlistController::class, 'remove_item'])->name('wishlist.item.remove');
Route::delete('/wishlist/clear', [WishlistController::class, 'empty_wishlist'])->name('wishlist.items.clear');
Route::post('/wishlist/move-to-cart/{rowId}', [WishlistController::class, 'move_to_cart'])->name('wishlist.move.to.cart');

Route::get('/checkout', [CheckoutController::class, 'checkout'])->name('cart.checkout');
Route::post('/place-an-order', [CheckoutController::class, 'place_an_order'])->middleware('auth')->name('cart.place.an.order');
Route::get('/order-confirmation', [CheckoutController::class, 'order_confirmation'])->middleware('auth')->name('cart.order.confirmation');
Route::get('/payment/vnpay-return', [PaymentController::class, 'vnpayReturn'])->name('payment.vnpay.return');
Route::get('/payment/vnpay-ipn', [PaymentController::class, 'vnpayIPN'])->name('payment.vnpay-ipn');

Route::get('/contact-us', [HomeController::class, 'contact'])->name('home.contact');
Route::post('/contact/store', [HomeController::class, 'contact_store'])->middleware('throttle:5,1,contact')->name('home.contact.store');

Route::get('/search', [HomeController::class, 'search'])->name('home.search');

Route::get('/about', [HomeController::class, 'about'])->name('home.about');
Route::get('chat/messages', [ChatController::class, 'fetchMessages']);
Route::post('/chat/send', [ChatController::class, 'sendMessage'])->middleware('throttle:20,1,chat');

Route::middleware(['auth'])->group(function () {
    Route::get('/account-dashboard', [UserController::class, 'index'])->name('user.index');
    Route::get('/account-orders', [UserController::class, 'orders'])->name('user.orders');
    Route::get('/account-orders/{order_id}/details', [UserController::class, 'order_details'])->name('user.order.details');
    Route::post('/account-orders/{order_id}/retry', [UserController::class, 'retryPayment'])->middleware('throttle:6,1,retry')->name('user.order.retry');
    Route::put('/account-order/cancel-order', [UserController::class, 'order_cancel'])->name('user.order.cancel');
    Route::post('/product/{productId}/comments', [UserController::class, 'comment_store'])->middleware('throttle:10,1,comments')->name('comments.store');
});

Route::middleware(['auth', AuthAdmin::class])->group(function () {
    Route::get('/admin', [Admin\DashboardController::class, 'index'])->name('admin.index');
    Route::get('/admin/brands', [Admin\BrandController::class, 'brands'])->name('admin.brands');
    Route::get('/admin/brand/add', [Admin\BrandController::class, 'add_brand'])->name('admin.brand.add');
    Route::post('/admin/brand/store', [Admin\BrandController::class, 'brand_store'])->name('admin.brand.store');
    Route::get('/admin/brand/edit/{id}', [Admin\BrandController::class, 'brand_edit'])->name('admin.brand.edit');
    Route::put('/admin/brand/update', [Admin\BrandController::class, 'brand_update'])->name('admin.brand.update');
    Route::delete('/admin/brand/{id}/delete', [Admin\BrandController::class, 'brand_delete'])->name('admin.brand.delete');

    Route::get('/admin/categories', [Admin\CategoryController::class, 'categories'])->name('admin.categories');
    Route::get('/admin/category/add', [Admin\CategoryController::class, 'category_add'])->name('admin.category.add');
    Route::post('/admin/category/store', [Admin\CategoryController::class, 'category_store'])->name('admin.category.store');
    Route::get('/admin/category/{id}/edit', [Admin\CategoryController::class, 'category_edit'])->name('admin.category.edit');
    Route::put('/admin/category/update', [Admin\CategoryController::class, 'category_update'])->name('admin.category.update');
    Route::delete('/admin/category/{id}/delete', [Admin\CategoryController::class, 'category_delete'])->name('admin.category.delete');

    Route::get('/admin/products', [Admin\ProductController::class, 'products'])->name('admin.products');
    Route::get('/admin/product/add', [Admin\ProductController::class, 'product_add'])->name('admin.product.add');
    Route::post('/admin/product/store', [Admin\ProductController::class, 'product_store'])->name('admin.product.store');
    Route::get('/admin/product/{id}/edit', [Admin\ProductController::class, 'product_edit'])->name('admin.product.edit');
    Route::put('/admin/product/update', [Admin\ProductController::class, 'product_update'])->name('admin.product.update');
    Route::delete('/admin/product/{id}/delete', [Admin\ProductController::class, 'product_delete'])->name('admin.product.delete');

    Route::get('/admin/coupons', [Admin\CouponController::class, 'coupons'])->name('admin.coupons');
    Route::get('/admin/coupon/add', [Admin\CouponController::class, 'coupon_add'])->name('admin.coupon.add');
    Route::post('/admin/coupon/store', [Admin\CouponController::class, 'coupon_store'])->name('admin.coupon.store');
    Route::get('/admin/coupon/{id}/edit', [Admin\CouponController::class, 'coupon_edit'])->name('admin.coupon.edit');
    Route::put('/admin/coupon/update', [Admin\CouponController::class, 'coupon_update'])->name('admin.coupon.update');
    Route::delete('/admin/coupon/{id}/delete', [Admin\CouponController::class, 'coupon_delete'])->name('admin.coupon.delete');

    Route::get('/admin/orders', [Admin\OrderController::class, 'orders'])->name('admin.orders');
    Route::get('/admin/order/{order_id}/details', [Admin\OrderController::class, 'order_details'])->name('admin.order.details');
    Route::post('/admin/order/{order_id}/refund', [Admin\OrderController::class, 'refund'])->middleware('throttle:5,1,refund')->name('admin.order.refund');
    Route::put('/admin/order/update-status', [Admin\OrderController::class, 'update_order_status'])->name('admin.order.status.update');

    Route::get('/admin/slides', [Admin\SlideController::class, 'slides'])->name('admin.slides');
    Route::get('/admin/slide/add', [Admin\SlideController::class, 'slide_add'])->name('admin.slide.add');
    Route::post('/admin/slide/store', [Admin\SlideController::class, 'slide_store'])->name('admin.slide.store');
    Route::get('/admin/slide/{id}/edit', [Admin\SlideController::class, 'slide_edit'])->name('admin.slide.edit');
    Route::put('/admin/slide/update', [Admin\SlideController::class, 'slide_update'])->name('admin.slide.update');
    Route::delete('/admin/slide/{id}/delete', [Admin\SlideController::class, 'slide_delete'])->name('admin.slide.delete');

    Route::get('/admin/contact', [Admin\ContactController::class, 'contacts'])->name('admin.contacts');
    Route::delete('/admin/contact/{id}/delete', [Admin\ContactController::class, 'contact_delete'])->name('admin.contact.delete');

    Route::get('/admin/users', [Admin\UserController::class, 'list_user'])->name('admin.users');

    Route::get('/admin/search', [HomeController::class, 'search'])->name('admin.search');

});
