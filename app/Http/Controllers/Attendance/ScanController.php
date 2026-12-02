<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceAttempt;
use App\Models\Site;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Page ouverte en scannant le QR code affiché à l'entrée du site. */
class ScanController extends Controller
{
    public function __construct(private AttendanceService $service) {}

    public function show(Request $request, string $token)
    {
        $site = Site::where('attendance_token', $token)->first();
        if (! $site) {
            return response()->view('attendance.scan-invalid', [], 404);
        }

        $this->service->closeForgotten();
        $user = $request->user();

        $open = $user->attendances()->open()->latest('check_in_at')->first();
        $action = ($open && $open->site_id === $site->id) ? 'out' : 'in';

        $today = $user->attendances()->with('site')
            ->where('site_id', $site->id)
            ->whereDate('date', now($site->tz())->toDateString())
            ->orderBy('check_in_at')
            ->get();

        return view('attendance.scan', [
            'site' => $site,
            'user' => $user,
            'action' => $action,
            'open' => $open?->load('site'),
            'today' => $today,
            'canScan' => $this->service->canScanAt($user, $site),
        ]);
    }

    public function store(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'action' => ['nullable', 'in:in,out'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $client = ['ip' => $request->ip(), 'user_agent' => (string) $request->userAgent()];
        $site = Site::where('attendance_token', $token)->first();

        if (! $site) {
            AttendanceAttempt::create([
                'user_id' => $request->user()->id,
                'reason' => 'invalid_qr',
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'ip' => $client['ip'],
                'user_agent' => mb_substr($client['user_agent'], 0, 255),
            ]);

            return response()->json(['status' => 'refused', 'reason' => 'invalid_qr', 'message' => "Ce QR code n'est plus valide. Demandez le nouveau QR code à votre responsable."], 404);
        }

        $result = $this->service->scan(
            $request->user(),
            $site,
            $data['action'] ?? null,
            isset($data['latitude']) ? (float) $data['latitude'] : null,
            isset($data['longitude']) ? (float) $data['longitude'] : null,
            isset($data['accuracy']) ? (float) $data['accuracy'] : null,
            $client,
        );

        return response()->json($result->toArray(), $result->status === 'refused' ? 422 : 200);
    }
}
