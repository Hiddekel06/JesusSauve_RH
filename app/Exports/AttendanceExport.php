<?php

namespace App\Exports;

use App\Models\Attendance;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Export Excel du pointage : une feuille Synthèse et une feuille Détail. */
class AttendanceExport implements Export, WithMultipleSheets
{
    /** @param Collection<int, array> $rows résultat de AttendanceReport::team() */
    public function __construct(private Collection $rows, private CarbonImmutable $from, private CarbonImmutable $to) {}

    public function sheets(): array
    {
        $period = $this->from->format('d/m/Y').' au '.$this->to->format('d/m/Y');

        $summary = $this->rows->map(fn ($row) => [
            $row['worker']->last_name,
            $row['worker']->first_name,
            $row['worker']->departments->pluck('name')->join(', '),
            $row['summary']['days'],
            Attendance::formatMinutes($row['summary']['minutes']),
            $row['summary']['late'],
            $row['summary']['late_minutes'],
            $row['summary']['absences'],
            $row['summary']['forgotten'],
        ])->all();

        $detail = [];
        foreach ($this->rows as $row) {
            $worker = $row['worker'];
            foreach ($row['attendances'] as $a) {
                $detail[] = [
                    $a->date->format('d/m/Y'),
                    $worker->full_name,
                    $a->site->name,
                    $a->schedule?->label ?? '',
                    $a->localTime($a->check_in_at),
                    $a->check_out_at ? $a->localTime($a->check_out_at) : '',
                    $a->durationMinutes() !== null ? Attendance::formatMinutes($a->durationMinutes()) : '',
                    $a->isLate() ? $a->late_minutes : '',
                    $a->isOpen() ? 'Présent' : $a->checkOutLabel(),
                    $a->check_in_distance,
                    $a->corrector?->full_name ?? '',
                    $a->correction_note ?? '',
                ];
            }
            foreach ($row['absences'] as $absence) {
                $detail[] = [
                    CarbonImmutable::parse($absence['date'])->format('d/m/Y'),
                    $worker->full_name,
                    $absence['schedule']->site->name,
                    $absence['schedule']->label,
                    '', '', '', '', 'ABSENT', '', '', '',
                ];
            }
        }
        usort($detail, fn ($a, $b) => [CarbonImmutable::createFromFormat('d/m/Y', $a[0])->format('Ymd'), $a[1]]
            <=> [CarbonImmutable::createFromFormat('d/m/Y', $b[0])->format('Ymd'), $b[1]]);

        return [
            new AttendanceSheet("Synthèse", $summary, [
                'Nom', 'Prénom', 'Départements', 'Jours présents', 'Heures', 'Retards', 'Minutes de retard', 'Absences', 'Sorties oubliées',
            ], "Pointage du $period"),
            new AttendanceSheet('Détail', $detail, [
                'Date', 'Ouvrier', 'Site', 'Horaire', 'Entrée', 'Sortie', 'Durée', 'Retard (min)', 'Statut', 'Distance entrée (m)', 'Corrigé par', 'Note',
            ]),
        ];
    }
}
