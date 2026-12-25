<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShopFilterRequest;
use App\Models\Product;

class ShopController extends Controller
{
    public function index(ShopFilterRequest $request, \App\Services\CatalogData $catalog)
    {
        $filters = $request->validated();
        $size = (int) ($filters['size'] ?? 12);
        $order = (int) ($filters['order'] ?? -1);
        $f_brands = implode(',', $filters['brands'] ?? []);
        $f_categories = implode(',', $filters['categories'] ?? []);
        $limits = $catalog->limits();
        $sliderMin = min(100000, $limits->low ?? 100000, $filters['min'] ?? 100000, $filters['max'] ?? 100000);
        $sliderMax = max(1000000, $limits->high ?? 1000000, $filters['max'] ?? 1000000, $filters['min'] ?? 1000000);
        $min_price = $filters['min'] ?? $sliderMin;
        $max_price = $filters['max'] ?? $sliderMax;
        $brands = $catalog->brands();
        $categories = $catalog->categories();

        $query = Product::inDate()->with('category')->withCount('comments')->withAvg('comments', 'rating')
            ->when($filters['brands'] ?? [], fn ($query, $ids) => $query->whereIn('brand_id', $ids))
            ->when($filters['categories'] ?? [], fn ($query, $ids) => $query->whereIn('category_id', $ids));

        if (isset($filters['min'])) {
            $query->whereRaw('COALESCE(sale_price, regular_price) >= CAST(? AS DECIMAL(15,2))', [$min_price]);
        }
        if (isset($filters['max'])) {
            $query->whereRaw('COALESCE(sale_price, regular_price) <= CAST(? AS DECIMAL(15,2))', [$max_price]);
        }
        match ($order) {
            1 => $query->latest(),
            2 => $query->oldest(),
            3 => $query->orderByRaw('COALESCE(sale_price, regular_price) ASC'),
            4 => $query->orderByRaw('COALESCE(sale_price, regular_price) DESC'),
            default => null,
        };
        $products = $query->orderByDesc('id')->paginate($size)->appends([
            'size' => $size, 'order' => $order, 'brands' => $f_brands, 'categories' => $f_categories,
            'min' => $filters['min'] ?? null, 'max' => $filters['max'] ?? null,
        ]);

        return view('shop', compact('products', 'size', 'order', 'brands', 'f_brands', 'categories', 'f_categories', 'min_price', 'max_price', 'sliderMin', 'sliderMax'));
    }

    public function product_details($product_slug)
    {
        $product = Product::with(['brand', 'category', 'comments'])->where('slug', $product_slug)->firstOrFail();
        $rproducts = Product::inDate()->with('category')->where('category_id', $product->category_id)->whereKeyNot($product->id)->limit(8)->get();

        $variants = $product->variant_group ? Product::inDate()->where('brand_id', $product->brand_id)->where('category_id', $product->category_id)
            ->where('variant_group', $product->variant_group)->orderBy('variant_label')->get() : collect();

        return view('details', compact('product', 'rproducts', 'variants'));
    }
}
