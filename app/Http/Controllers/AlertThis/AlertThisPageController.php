<?php

namespace App\Http\Controllers\AlertThis;

use App\Http\Controllers\Controller;
use App\Services\AlertThis\InternalApiClient;
use App\Services\AlertThis\PayloadCrypto;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class AlertThisPageController extends Controller
{
    public function __construct(
        private readonly InternalApiClient $client,
        private readonly PayloadCrypto $crypto,
    ) {}

    public function index(string $access): View
    {
        return $this->render($access);
    }

    public function visits(Request $request, string $access): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'cid' => ['required', 'digits:13'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        return $this->render($access, cid: (string) $request->input('cid'), loadVisits: true);
    }

    public function encryptedCid(string $access, string $encrypted): View
    {
        try {
            $cid = $this->crypto->decryptMysqlEncryptedCid($encrypted);

            return $this->render($access, cid: $cid, loadVisits: true, mode: 'qr');
        } catch (Throwable) {
            abort(404);
        }
    }

    public function status(Request $request, string $access): View|RedirectResponse
    {
        return $this->withVisitAction($request, $access, 'status');
    }

    public function detail(Request $request, string $access): View|RedirectResponse
    {
        return $this->withVisitAction($request, $access, 'detail');
    }

    public function timeline(Request $request, string $access): View|RedirectResponse
    {
        return $this->withVisitAction($request, $access, 'timeline');
    }

    private function withVisitAction(Request $request, string $access, string $action): View|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'cid' => ['required', 'digits:13'],
            'vn' => ['required', 'string', 'max:32'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $cid = (string) $request->input('cid');
        $vn = (string) $request->input('vn');
        $data = [];
        $error = null;

        try {
            if ($action === 'detail') {
                $detail = $this->client->serviceStatusByPayload($cid, vn: $vn);
                $data['status'] = $detail;
                $data['timeline'] = $detail;
            } else {
                $data[$action] = $action === 'status'
                    ? $this->client->status($cid, $vn)
                    : $this->client->timeline($cid, $vn);
            }
        } catch (Throwable) {
            $error = 'ไม่สามารถเรียกข้อมูลจาก AlertThis API ได้ในขณะนี้';
        }

        return $this->render($access, cid: $cid, loadVisits: true, selectedVn: $vn, error: $error, extra: $data);
    }

    private function render(
        string $access,
        ?string $cid = null,
        bool $loadVisits = false,
        ?string $selectedVn = null,
        ?string $error = null,
        string $mode = 'manual',
        array $extra = [],
    ): View {
        $visits = null;
        $serviceCards = [];

        if ($loadVisits && $cid !== null) {
            try {
                $visits = $this->client->visits($cid);
                $serviceCards = $this->serviceCards($cid, $visits);
            } catch (Throwable) {
                $error ??= 'ไม่สามารถค้นหารายการ VN วันนี้ได้';
            }
        }

        return view('alertthis.index', array_merge([
            'access' => $access,
            'cid' => $cid,
            'visits' => $visits,
            'serviceCards' => $serviceCards,
            'selectedVn' => $selectedVn,
            'error' => $error,
            'mode' => $mode,
        ], $extra));
    }

    private function serviceCards(string $cid, array $visits): array
    {
        return collect(data_get($visits, 'visits', []))
            ->map(function (array $visit) use ($cid, $visits): array {
                $vn = (string) data_get($visit, 'vn', '');
                $mainDep = data_get($visit, 'main_dep');
                $status = [];
                $statusError = null;

                if ($vn !== '') {
                    try {
                        $status = $this->client->status(
                            $cid,
                            $vn,
                            filled($mainDep) ? (string) $mainDep : null,
                        );
                    } catch (Throwable) {
                        $statusError = 'ไม่สามารถโหลดสถานะของ VN นี้ได้';
                    }
                }

                return [
                    'vn' => $vn,
                    'visit' => $visit,
                    'status' => $status,
                    'status_error' => $statusError,
                    'shared' => [
                        'ptname' => data_get(
                            $status,
                            'ptname',
                            data_get($status, 'summary.ptname', data_get($visit, 'ptname', data_get($visits, 'ptname', '-'))),
                        ),
                        'pttype' => data_get(
                            $status,
                            'pttype',
                            data_get($status, 'summary.pttype', data_get($visit, 'pttype', data_get($visits, 'pttype', '-'))),
                        ),
                        'vstdate' => data_get(
                            $status,
                            'vstdate',
                            data_get($status, 'summary.vstdate', data_get($visit, 'vstdate', data_get($visits, 'vstdate', '-'))),
                        ),
                        'vsttime' => data_get(
                            $status,
                            'vsttime',
                            data_get($status, 'summary.vsttime', data_get($visit, 'vsttime', data_get($visits, 'vsttime', '-'))),
                        ),
                    ],
                    'department' => data_get(
                        $status,
                        'department',
                        data_get($status, 'summary.department', data_get($visit, 'department', data_get($visit, 'main_dep', '-'))),
                    ),
                    'q_visit' => data_get($status, 'summary.q_visit', data_get($status, 'q_visit', '-')),
                    'current_service_point' => data_get($status, 'summary.current_service_point', data_get($status, 'current_service_point', '-')),
                    'current_status' => data_get($status, 'summary.current_status', data_get($status, 'current_status', '-')),
                    'waiting_before' => data_get($status, 'summary.doctor_waiting.waiting_before', data_get($status, 'doctor_waiting.waiting_before')),
                ];
            })
            ->values()
            ->all();
    }
}
