<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Slide;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CatalogData
{
    private const KEYS = ['brands', 'categories', 'limits', 'slides'];

    private function remember(string $name, \Closure $read): mixed
    {
        if (DB::transactionLevel() > 0 && ! app()->runningUnitTests()) {
            return $read();
        }

        return Cache::remember('minashop.catalog.v2.'.today('Asia/Ho_Chi_Minh')->toDateString().$name, 300, $read);
    }

    public function brands(): Collection
    {
        return $this->remember('brands', fn () => Brand::withCount(['products' => fn ($q) => $q->inDate()])->orderBy('name')->get());
    }

    public function categories(): Collection
    {
        return $this->remember('categories', fn () => Category::withCount(['products' => fn ($q) => $q->inDate()])->orderBy('name')->get());
    }

    public function slides(): Collection
    {
        return $this->remember('slides', fn () => Slide::where('status', 1)->limit(3)->get());
    }

    public function limits(): Product
    {
        return $this->remember('limits', fn () => Product::inDate()->selectRaw('MIN(COALESCE(sale_price, regular_price)) as low, MAX(COALESCE(sale_price, regular_price)) as high')->first());
    }

    public static function invalidate(): void
    {
        DB::afterCommit(static function () {
            foreach (self::KEYS as $key) {
                Cache::forget('minashop.catalog.v2.'.today('Asia/Ho_Chi_Minh')->toDateString().$key);
            }
        });
    }
}
