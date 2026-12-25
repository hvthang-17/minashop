<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([\App\Models\Brand::class, \App\Models\Category::class, \App\Models\Product::class, \App\Models\Slide::class] as $model) {
            $model::saved(static function ($record) {
                if (! $record instanceof \App\Models\Product || $record->wasRecentlyCreated || $record->wasChanged(['brand_id', 'category_id', 'regular_price', 'sale_price', 'expires_on', 'deleted_at'])) {
                    \App\Services\CatalogData::invalidate();
                }
            });
            $model::deleted(static fn () => \App\Services\CatalogData::invalidate());
        }
    }
}
