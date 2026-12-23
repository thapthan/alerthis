<?php

namespace App\Http\Controllers\TthisShop;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ShopPageController extends Controller
{
    public function catalog(string $shopAccess): View { return view('tthisshop.shop', ['initialPage' => 'catalog', 'shopAccess' => $shopAccess]); }
    public function product(string $shopAccess, int $product): View { return view('tthisshop.shop', ['initialPage' => 'product', 'productId' => $product, 'shopAccess' => $shopAccess]); }
    public function cart(string $shopAccess): View { return view('tthisshop.shop', ['initialPage' => 'cart', 'shopAccess' => $shopAccess]); }
    public function checkout(string $shopAccess): View { return view('tthisshop.shop', ['initialPage' => 'checkout', 'shopAccess' => $shopAccess]); }
    public function track(string $shopAccess): View { return view('tthisshop.shop', ['initialPage' => 'track', 'shopAccess' => $shopAccess]); }
}
