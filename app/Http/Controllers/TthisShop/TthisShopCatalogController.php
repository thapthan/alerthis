<?php

namespace App\Http\Controllers\TthisShop;

use App\Http\Controllers\Controller;
use App\Services\TthisShop\TthisShopCatalogService;
use Illuminate\Http\JsonResponse;
use Throwable;

class TthisShopCatalogController extends Controller
{
    public function __construct(private readonly TthisShopCatalogService $catalog) {}

    public function __invoke(): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'data' => $this->catalog->catalog()]);
        } catch (Throwable $exception) {
            return response()->json(['success' => false, 'error' => [
                'code' => 'SHOP_SERVICE_UNAVAILABLE',
                'message' => 'ไม่สามารถโหลดข้อมูลร้านค้าได้ในขณะนี้ กรุณาลองใหม่อีกครั้ง',
            ]], 503);
        }
    }
}
