<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::with(['products' => fn ($products) => $products->withCardData()])->get();
        $bestSellingProducts = Product::select('products.*')
        ->join('order_items', 'products.id', '=', 'order_items.product_id')
        ->selectRaw('SUM(order_items.quantity) as total_sold')
        ->withCardData()
        ->groupBy('products.id', 'products.name', 'products.slug', 'products.category_id', 'products.description', 'products.price', 'products.stock', 'products.status', 'products.unit', 'products.created_at', 'products.updated_at')
        ->orderBy('total_sold', 'desc')
        ->limit(10)
        ->get();
        return view('clients.pages.home', compact('categories', 'bestSellingProducts'));
    }
}
