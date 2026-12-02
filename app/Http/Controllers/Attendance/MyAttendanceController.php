<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Services\Attendance\AttendanceReport;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\Request;

/** « Mon pointage » : l'historique personnel de chaque ouvrier. */
class MyAttendanceController extends Controller
{
    use ResolvesPeriod;

    public function index(Request $request, AttendanceReport $report, AttendanceService $service)
    {
        $service->closeForgotten();
        [$from, $to] = $this->period($request);
        $user = $request->user()->load('departments.site');

        return view('attendance.mine', [
            'from' => $from,
            'to' => $to,
            'month' => $from->format('Y-m'),
            'open' => $user->attendances()->open()->with('site')->first(),
            'isWorker' => $user->departments->isNotEmpty(),
        ] + $report->forWorker($user, $from, $to));
    }
}
