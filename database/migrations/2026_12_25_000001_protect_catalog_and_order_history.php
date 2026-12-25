<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MONEY = [
        'products' => ['regular_price', 'sale_price'],
        'coupons' => ['value', 'cart_value'],
        'orders' => ['subtotal', 'discount', 'tax', 'total'],
        'order_items' => ['price'],
    ];

    private const REFERENCES = [
        'products' => ['category_id' => 'categories', 'brand_id' => 'brands'],
        'orders' => ['user_id' => 'users'],
        'order_items' => ['product_id' => 'products', 'order_id' => 'orders'],
        'transactions' => ['order_id' => 'orders', 'user_id' => 'users'],
    ];

    public function up(): void
    {
        foreach (['brands', 'categories', 'products'] as $name) {
            if (! Schema::hasColumn($name, 'deleted_at')) {
                Schema::table($name, fn (Blueprint $table) => $table->softDeletes());
            }
        }
        $this->resizeMoney(15);
        $this->references('restrict');

        if (! Schema::hasColumn('order_items', 'product_snapshot')) {
            Schema::table('order_items', fn (Blueprint $table) => $table->json('product_snapshot')->nullable());
        }

        // Historical prices are already on the lines. Only catalog metadata needs backfilling.
        DB::table('order_items as i')
            ->join('products as p', 'p.id', '=', 'i.product_id')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->whereNull('i.product_snapshot')
            ->select('i.id', 'p.name', 'p.SKU', 'p.image', 'b.name as brand', 'c.name as category')
            ->chunkById(250, function ($lines) {
                foreach ($lines as $line) {
                    $snapshot = (array) $line;
                    unset($snapshot['id']);
                    DB::table('order_items')->where('id', $line->id)->update([
                        'product_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    ]);
                }
            }, 'i.id', 'id');
    }

    private function resizeMoney(int $precision): void
    {
        // SQLite uses dynamic precision and does not enforce DECIMAL widths.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        foreach (self::MONEY as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns, $precision) {
                foreach ($columns as $column) {
                    $money = $table->decimal($column, $precision, 2);
                    if ($column === 'sale_price') {
                        $money->nullable();
                    }
                    if ($column === 'discount') {
                        $money->default(0);
                    }
                    $money->change();
                }
            });
        }
    }

    private function references(string $action): void
    {
        foreach (self::REFERENCES as $name => $columns) {
            $keys = collect(Schema::getForeignKeys($name));
            Schema::table($name, function (Blueprint $table) use ($keys, $columns, $action) {
                foreach ($columns as $column => $target) {
                    $key = $keys->first(fn ($key) => $key['columns'] === [$column]);
                    if ($key && strtolower($key['on_delete']) === $action) {
                        continue;
                    }
                    if ($key) {
                        $table->dropForeign($key['name'] ?: [$column]);
                    }
                    $table->foreign($column)->references('id')->on($target)->onDelete($action);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['brands', 'categories', 'products'] as $name) {
            if (DB::table($name)->whereNotNull('deleted_at')->exists()) {
                throw new RuntimeException('Rollback would restore archived catalog entries.');
            }
        }
        foreach (self::MONEY as $name => $columns) {
            foreach ($columns as $column) {
                if (DB::table($name)->whereNotBetween($column, [-999999.99, 999999.99])->exists()) {
                    throw new RuntimeException('Rollback would truncate monetary values.');
                }
            }
        }
        if (DB::table('order_items')->whereNotNull('product_snapshot')->exists()) {
            throw new RuntimeException('Rollback would discard order history. Restore a verified backup instead.');
        }
        $this->references('cascade');
        $this->resizeMoney(8);
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('product_snapshot'));
        foreach (['products', 'brands', 'categories'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropSoftDeletes());
        }
    }
};
