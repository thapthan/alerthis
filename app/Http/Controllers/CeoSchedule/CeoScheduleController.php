<?php

namespace App\Http\Controllers\CeoSchedule;

use App\Http\Controllers\Controller;
use App\Services\CeoSchedule\CeoScheduleApiClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class CeoScheduleController extends Controller
{
    public function login(): View { return view('ceo-schedule.login'); }

    public function authenticate(Request $request): RedirectResponse
    {
        $request->validate(['pin' => ['required', 'digits:5']]);
        $pin = (string) env('CEO_SCHEDULE_PIN', '');
        if ($pin === '' || ! hash_equals($pin, (string) $request->input('pin'))) {
            return back()->withErrors(['pin' => 'รหัส PIN ไม่ถูกต้อง'])->onlyInput('pin');
        }
        $request->session()->regenerate();
        $request->session()->put('ceo_schedule_verified', true);
        $request->session()->put('ceo_schedule_last_activity', time());
        return redirect()->route('ceo-schedule.today');
    }

    public function today(): View { return view('ceo-schedule.index', ['initialDate' => now('Asia/Bangkok')->toDateString(), 'calendar' => false]); }
    public function calendar(): View { return view('ceo-schedule.index', ['initialDate' => now('Asia/Bangkok')->toDateString(), 'calendar' => true]); }

    public function lock(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('ceo-schedule.login');
    }

    public function daily(Request $request, CeoScheduleApiClient $client): JsonResponse { return $this->respond($request, $client, 'daily'); }
    public function summary(Request $request, CeoScheduleApiClient $client): JsonResponse { return $this->respond($request, $client, 'summary'); }
    public function monthly(Request $request, CeoScheduleApiClient $client): JsonResponse { return $this->respond($request, $client, 'monthly'); }

    private function respond(Request $request, CeoScheduleApiClient $client, string $kind): JsonResponse
    {
        $rules = $kind === 'daily'
            ? ['date' => ['required', 'date_format:Y-m-d'], 'page' => ['nullable', 'integer', 'min:1']]
            : ['month' => ['required', 'date_format:Y-m'], 'page' => ['nullable', 'integer', 'min:1']];
        $validated = Validator::make($request->all(), $rules)->validate();
        try {
            $data = match ($kind) {
                'daily' => $client->daily($validated['date'], (int) ($validated['page'] ?? 1)),
                'summary' => $client->monthlySummary($validated['month']),
                'monthly' => $client->monthlyList($validated['month'], (int) ($validated['page'] ?? 1)),
            };
            return response()->json(['data' => $this->safeData($data)]);
        } catch (Throwable) {
            return response()->json(['message' => 'ไม่สามารถโหลดกำหนดการได้'], 503);
        }
    }

    private function safeData(array $data): array
    {
        $items = collect($data['items'] ?? [])->map(fn ($item) => array_intersect_key((array) $item, array_flip([
            'event_id', 'event_type', 'appointment_subtype', 'title', 'starts_at', 'ends_at', 'location_text', 'event_status', 'row_version', 'contact_name', 'contact_organisation',
        ])))->values()->all();
        return [
            'executive' => ['display_name' => (string) data_get($data, 'executive.display_name', '')],
            'items' => $items,
            'pagination' => (array) ($data['pagination'] ?? []),
            'days' => collect($data['days'] ?? [])->map(fn ($day) => array_intersect_key((array) $day, array_flip(['event_date', 'internal_count', 'external_count', 'schedule_count', 'total_count'])))->values()->all(),
        ];
    }
}
