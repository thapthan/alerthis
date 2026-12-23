<?php

use App\Http\Controllers\AlertThis\AlertThisPageController;
use App\Http\Controllers\CeoSchedule\CeoScheduleController;
use App\Http\Middleware\CeoSchedulePin;
use App\Http\Controllers\Service\ShowServiceStatusController;
use App\Http\Controllers\TthisShop\ProductMediaController;
use App\Http\Controllers\TthisShop\ShopApiController;
use App\Http\Controllers\TthisShop\TthisShopAdminController;
use App\Http\Controllers\TthisShop\TthisShopReviewController;
use App\Http\Controllers\TthisShop\ShopPageController;
use App\Http\Middleware\TthisShopAdminAccess;
use App\Http\Middleware\TthisShopPublicAccess;
use Illuminate\Support\Facades\Route;

Route::get('/css/tthisshop.css', fn () => response()->file(resource_path('css/tthisshop.css'), [
    'Content-Type' => 'text/css; charset=UTF-8',
    'Cache-Control' => 'public, max-age=300',
]));
Route::get('/css/tthisshop-payment.css', fn () => response()->file(resource_path('css/tthisshop-payment.css'), [
    'Content-Type' => 'text/css; charset=UTF-8',
    'Cache-Control' => 'public, max-age=300',
]));
Route::get('/js/tthisshop.js', fn () => response()->file(resource_path('js/tthisshop.js'), [
    'Content-Type' => 'text/javascript; charset=UTF-8',
    'Cache-Control' => 'public, max-age=300',
]));

Route::get('/', function () {
    return view('welcome');
})->middleware('no-store');

Route::get('/admin/thaid/callback', [TthisShopAdminController::class, 'callback'])
    ->middleware('no-store')
    ->name('tthisshop.admin.thaid.callback');

Route::middleware('no-store')->controller(CeoScheduleController::class)->group(function (): void {
    Route::get('/AhvCSA27LubiThtVVgF80vQUufMRKiYL', 'login')->name('ceo-schedule.login');
    Route::post('/AhvCSA27LubiThtVVgF80vQUufMRKiYL', 'authenticate')->middleware('throttle:ceo-schedule-login')->name('ceo-schedule.authenticate');

    Route::middleware(CeoSchedulePin::class)->group(function (): void {
        Route::get('/jpovmHp86QMIibY0a1d20EuQ3jHswOBc', 'today')->name('ceo-schedule.today');
        Route::get('/gykedhKipKax1KGMZHkVO653IOz9lFey', 'calendar')->name('ceo-schedule.calendar');
        Route::post('/jpovmHp86QMIibY0a1d20EuQ3jHswOBc/lock', 'lock')->name('ceo-schedule.lock');
        Route::post('/jpovmHp86QMIibY0a1d20EuQ3jHswOBc/api/daily', 'daily')->name('ceo-schedule.daily');
        Route::post('/jpovmHp86QMIibY0a1d20EuQ3jHswOBc/api/monthly-summary', 'summary')->name('ceo-schedule.summary');
        Route::post('/jpovmHp86QMIibY0a1d20EuQ3jHswOBc/api/monthly-list', 'monthly')->name('ceo-schedule.monthly');
    });
});

Route::get('/s/{token}', ShowServiceStatusController::class)
    ->where('token', '[A-Za-z0-9_-]+')
    ->middleware('no-store')
    ->name('service.show');

Route::prefix('{shopAccess}')->where(['shopAccess' => '[A-Za-z0-9_-]{32,256}'])->middleware(['no-store', TthisShopPublicAccess::class])->group(function (): void {
    Route::controller(TthisShopAdminController::class)->prefix('admin')->group(function (): void {
        Route::get('/login', 'login')->name('tthisshop.admin.login');
        Route::post('/login', 'start')->name('tthisshop.admin.start');
        Route::middleware(TthisShopAdminAccess::class)->group(function (): void {
            Route::get('/', 'index')->name('tthisshop.admin.index');
            Route::post('/logout', 'logout')->name('tthisshop.admin.logout');
            Route::get('/api/orders', [TthisShopReviewController::class, 'orders'])->middleware('throttle:shop-track');
            Route::get('/api/orders/{order}', [TthisShopReviewController::class, 'order'])->whereNumber('order')->middleware('throttle:shop-track');
            Route::get('/api/orders/{order}/slip', [TthisShopReviewController::class, 'slip'])->whereNumber('order')->middleware('throttle:shop-review-slip');
            Route::post('/api/orders/{order}/transition', [TthisShopReviewController::class, 'transition'])->whereNumber('order')->middleware('throttle:shop-create');
        });
    });

    Route::controller(ShopPageController::class)->group(function (): void {
        Route::get('/', 'catalog')->name('shop.catalog');
        Route::get('/products/{product}', 'product')->whereNumber('product')->name('shop.product');
        Route::get('/cart', 'cart')->name('shop.cart');
        Route::get('/checkout', 'checkout')->name('shop.checkout');
        Route::get('/track', 'track')->name('shop.track');
    });
    Route::prefix('api')->controller(ShopApiController::class)->group(function (): void {
        Route::get('/catalog', 'catalog')->middleware('throttle:60,1');
        Route::post('/orders/create', 'create')->middleware('throttle:shop-create');
        Route::post('/orders/submit', 'submit')->middleware('throttle:shop-create');
        Route::post('/orders/get', 'get')->middleware('throttle:shop-track');
        Route::post('/orders/slip', 'slip')->middleware('throttle:shop-slip');
        Route::post('/orders/track', 'trackByPhone')->middleware('throttle:shop-track-phone');
    });
});

Route::prefix('internal/tthisshop/media/products')
    ->middleware(['tthisshop.internal', 'throttle:shop-media'])
    ->controller(ProductMediaController::class)
    ->group(function (): void {
        Route::post('/upload', 'upload');
        Route::post('/commit', 'commit');
    });

Route::post('/internal/tthisshop/orders/track', [ShopApiController::class, 'trackByPhone'])
    ->middleware('throttle:shop-track-phone');

Route::post('/internal/tthisshop/orders/slip', [ShopApiController::class, 'slip'])
    ->middleware('throttle:shop-slip');

Route::prefix('/{access}/alertthis')
    ->where(['access' => '[^/]+'])
    ->middleware(['no-store', 'alertthis.web'])
    ->controller(AlertThisPageController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('alertthis.index');
        Route::post('/visits', 'visits')->name('alertthis.visits');
        Route::post('/detail', 'detail')->name('alertthis.detail');
        Route::post('/status', 'status')->name('alertthis.status');
        Route::post('/timeline', 'timeline')->name('alertthis.timeline');
        Route::get('/{encrypted}', 'encryptedCid')
            ->where('encrypted', '[A-Za-z0-9_-]{43}')
            ->name('alertthis.encrypted-cid');
    });
