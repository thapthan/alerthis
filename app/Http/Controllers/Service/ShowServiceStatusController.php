<?php

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Services\AlertThis\InternalApiClient;
use Illuminate\Contracts\View\View;
use Throwable;

class ShowServiceStatusController extends Controller
{
    public function __invoke(string $token, InternalApiClient $client): View
    {
        try {
            $status = $client->serviceStatus($token);
            $error = null;
        } catch (Throwable) {
            $status = null;
            $error = 'ไม่สามารถแสดงข้อมูลบริการได้ในขณะนี้';
        }

        return view('service.show', [
            'status' => $status,
            'error' => $error,
        ]);
    }
}
