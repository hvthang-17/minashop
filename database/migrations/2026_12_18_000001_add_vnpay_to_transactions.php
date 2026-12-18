<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('mode', 16)->change();
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('vnp_ref', 64)->nullable()->unique();
            $table->string('vnp_transaction_no', 32)->nullable();
            $table->string('vnp_response', 2)->nullable();
            $table->timestamp('vnp_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('transactions')->where('mode', 'vnpay')->exists()) {
            throw new RuntimeException('Không thể xóa dữ liệu giao dịch VNPay.');
        }
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['vnp_ref']);
            $table->dropColumn(['vnp_ref', 'vnp_transaction_no', 'vnp_response', 'vnp_expires_at']);
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('mode', ['cod', 'card', 'paypal'])->change();
        });
    }
};
