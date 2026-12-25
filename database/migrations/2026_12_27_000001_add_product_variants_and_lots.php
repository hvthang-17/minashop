<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('variant_group', 80)->nullable();
            $table->string('variant_label', 100)->nullable();
            $table->string('lot_number', 80)->nullable();
            $table->date('expires_on')->nullable()->index();
            $table->string('origin', 100)->nullable();
            $table->string('skin_type', 150)->nullable();
            $table->text('ingredients')->nullable();
            $table->index(['variant_group', 'brand_id']);
        });
    }

    public function down(): void
    {
        $fields = ['variant_group', 'variant_label', 'lot_number', 'expires_on', 'origin', 'skin_type', 'ingredients'];
        foreach ($fields as $field) {
            if (DB::table('products')->whereNotNull($field)->exists()) {
                throw new RuntimeException('Rollback would discard product information.');
            }
        }
        Schema::table('products', function (Blueprint $table) use ($fields) {
            $table->dropIndex(['variant_group', 'brand_id']);
            $table->dropIndex(['expires_on']);
            $table->dropColumn($fields);
        });
    }
};
