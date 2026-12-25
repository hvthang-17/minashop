@php
    $detail = request()->routeIs('shop.product.details') && isset($product);
    $title = $detail ? $product->displayName().' | Mina Shop' : match (true) {
        request()->routeIs('shop.index') => 'Cửa hàng mỹ phẩm | Mina Shop',
        request()->routeIs('cart.checkout') => 'Thanh toán | Mina Shop',
        request()->routeIs('cart.index') => 'Giỏ hàng | Mina Shop',
        default => 'Mina Shop | Mỹ phẩm và chăm sóc da',
    };
    $description = $detail ? \Illuminate\Support\Str::limit(strip_tags($product->short_description ?: $product->description),155) : 'Khám phá mỹ phẩm và sản phẩm chăm sóc da tại Mina Shop.';
    $canonical = $detail ? route('shop.product.details',$product->slug) : url()->current();
@endphp
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
@if($detail || request()->routeIs('home.index','shop.index'))
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
@elseif(!request()->routeIs('home.contact','home.about'))
    <meta name="robots" content="noindex,follow">
@endif
@if($detail)
    @php
        $available = !$product->isExpired() && $product->quantity > 0 && $product->stock_status === 'Có hàng';
        $schema = [
            '@context'=>'https://schema.org', '@type'=>'Product', 'name'=>$product->displayName(),
            'sku'=>$product->SKU, 'description'=>$description,
            'offers'=>['@type'=>'Offer','url'=>$canonical,'priceCurrency'=>'VND',
                'price'=>(string)($product->sale_price ?? $product->regular_price),
                'availability'=>'https://schema.org/'.($available ? 'InStock' : 'OutOfStock')],
        ];
        if ($product->image) $schema['image'] = asset('uploads/products/'.$product->image);
        if ($product->brand) $schema['brand'] = ['@type'=>'Brand','name'=>$product->brand->name];
        if ($product->comments->count()) $schema['aggregateRating'] = [
            '@type'=>'AggregateRating','ratingValue'=>round($product->averageRating(),2),'reviewCount'=>$product->comments->count()
        ];
    @endphp
    <meta property="og:type" content="product">
    @if($product->image)<meta property="og:image" content="{{ $schema['image'] }}">@endif
    @if($product->isExpired())<meta name="robots" content="noindex,follow">@endif
    <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endif
