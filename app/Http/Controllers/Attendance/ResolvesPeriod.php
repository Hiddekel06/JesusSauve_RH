<?php

namespace App\Http\Controllers\Attendance;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

trait ResolvesPeriod
{
    /**
     * Période demandée : ?month=2026-12, ou ?from=…&to=…, sinon le mois en cours.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function period(Request $request): array
    {
        $tz = config('attendance.default_timezone');

        try {
            if ($request->filled('from') || $request->filled('to')) {
                $from = CarbonImmutable::parse($request->input('from', now($tz)->startOfMonth()->toDateString()), $tz)->startOfDay();
                $to = CarbonImmutable::parse($request->input('to', now($tz)->toDateString()), $tz)->startOfDay();
            } else {
                $month = CarbonImmutable::createFromFormat('Y-m', $request->input('month', now($tz)->format('Y-m')), $tz)->startOfMonth();
                $from = $month;
                $to = $month->endOfMonth()->startOfDay();
            }
        } catch (\Throwable) {
            $from = CarbonImmutable::now($tz)->startOfMonth();
            $to = $from->endOfMonth()->startOfDay();
        }

        if ($to->lessThan($from)) {
            [$from, $to] = [$to, $from];
        }

        // Une année maximum, pour garder des calculs raisonnables.
        if ($from->diffInDays($to) > 366) {
            $from = $to->subYear();
        }

        return [$from, $to];
    }
}
