<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Keep historical "ordered" rows intact. New orders use "pending".
            $table->string('status', 24)->default('pending')->change();
            $table->string('checkout_key', 64)->nullable()->unique();
            $table->timestamp('stock_released_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->decimal('shipping_fee', 15, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->string('coupon_code')->nullable();
            $table->index(['coupon_id', 'user_id', 'status']);
        });
        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_user_limit')->nullable();
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('vnp_created', 14)->nullable();
            $table->string('vnp_merchant', 32)->nullable();
            $table->text('payment_url')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->string('review_reason', 100)->nullable();
            $table->string('refund_request_id', 32)->nullable()->unique();
            $table->string('refund_status', 24)->nullable();
            $table->string('refund_no', 64)->nullable();
            $table->unsignedBigInteger('refund_by')->nullable();
            $table->timestamp('refund_requested_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->index(['mode', 'status', 'vnp_expires_at']);
        });
    }

    public function down(): void
    {
        if (DB::table('orders')->whereNotNull('checkout_key')->orWhereNotNull('stock_released_at')
            ->orWhereNotIn('status', ['ordered', 'delivered', 'canceled'])->exists()
            || DB::table('transactions')->whereNotNull('refund_request_id')->orWhereNotNull('checked_at')->exists()
            || DB::table('coupons')->whereNotNull('usage_limit')->orWhereNotNull('per_user_limit')->exists()) {
            throw new RuntimeException('Rollback would discard order, coupon or payment history.');
        }
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['mode', 'status', 'vnp_expires_at']);
            $table->dropUnique(['refund_request_id']);
            $table->dropColumn(['vnp_created', 'vnp_merchant', 'payment_url', 'checked_at', 'review_reason',
                'refund_request_id', 'refund_status', 'refund_no', 'refund_by', 'refund_requested_at', 'refunded_at']);
        });
        Schema::table('coupons', fn (Blueprint $table) => $table->dropColumn(['usage_limit', 'per_user_limit']));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['checkout_key']);
            $table->dropIndex(['coupon_id', 'user_id', 'status']);
            $table->dropColumn(['checkout_key', 'stock_released_at', 'returned_at', 'shipping_fee', 'tax_rate', 'coupon_id', 'coupon_code']);
            $table->enum('status', ['ordered', 'delivered', 'canceled'])->default('ordered')->change();
        });
    }
};
