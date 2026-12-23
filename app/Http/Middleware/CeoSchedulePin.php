<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CeoSchedulePin
{
    public function handle(Request $request, Closure $next): Response
    {
        $lastActivity = (int) $request->session()->get('ceo_schedule_last_activity', 0);
        $expired = $lastActivity < (time() - (30 * 60));

        if ($request->session()->get('ceo_schedule_verified') !== true || $expired) {
            $request->session()->forget(['ceo_schedule_verified', 'ceo_schedule_last_activity']);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Session expired.'], 401);
            }

            return redirect()->route('ceo-schedule.login');
        }

        $request->session()->put('ceo_schedule_last_activity', time());

        return $next($request);
    }
}
