<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Http\Requests\SearchRequest;
use App\Models\Contact;
use App\Models\Product;

class HomeController extends Controller
{
    public function index(\App\Services\CatalogData $catalog)
    {
        $slides = $catalog->slides();
        $categories = $catalog->categories();
        $sproducts = Product::inDate()->where('sale_price', '>', 0)->inRandomOrder()->limit(8)->get();
        $fproducts = Product::inDate()->where('featured', 1)->limit(8)->get();
        $topRatedProducts = Product::inDate()->withAvg('comments', 'rating')->orderByDesc('comments_avg_rating')->orderBy('id')->limit(8)->get();

        return view('index', compact('slides', 'categories', 'sproducts', 'fproducts', 'topRatedProducts'));
    }

    public function contact()
    {
        return view('contact');
    }

    public function contact_store(ContactRequest $request)
    {
        $contact = new Contact;
        $contact->name = $request->name;
        $contact->email = $request->email;
        $contact->phone = $request->phone;
        $contact->comment = $request->comment;
        $contact->save();

        return redirect()->back()->with('success', 'Tin nhắn của bạn đã được gửi thành công!');
    }

    public function search(SearchRequest $request)
    {
        $query = $request->validated()['query'];
        $results = Product::inDate()->where('name', 'LIKE', "%{$query}%")->limit(8)->get(['id', 'name', 'slug', 'image']);

        return response()->json($results);
    }

    public function sitemap()
    {
        return response()->stream(function () {
            echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            foreach (['home.index', 'shop.index', 'home.about', 'home.contact'] as $page) {
                echo '<url><loc>'.e(route($page)).'</loc></url>';
            }
            foreach (Product::inDate()->select('id', 'slug')->lazyById(500) as $product) {
                echo '<url><loc>'.e(route('shop.product.details', $product->slug)).'</loc></url>';
            }
            echo '</urlset>';
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function about()
    {
        return view('about');
    }
}
