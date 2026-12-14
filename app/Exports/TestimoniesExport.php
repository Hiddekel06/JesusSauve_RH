<?php

namespace App\Exports;

use App\Models\Department;
use App\Models\Testimony;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TestimoniesExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(private Department $department, private array $filters = []) {}

    public function query(): Builder
    {
        return Testimony::query()
            ->where('department_id', $this->department->id)
            ->filter($this->filters)
            ->with(['category', 'audios'])
            ->orderBy('received_at');
    }

    public function headings(): array
    {
        return ['Référence', 'Date de réception', 'Témoin', 'Posté par', 'Catégorie', 'Statut',
            'Type', 'Nb audios', 'Durée audio (s)', 'Contenu écrit', 'Transcription', 'Notes', 'Validé le'];
    }

    public function map(mixed $testimony): array
    {
        $transcription = $testimony->audios->map(fn ($a) => $a->bestTranscription())->filter()->implode("\n\n");

        return [
            $testimony->reference,
            $testimony->received_at->format('d/m/Y H:i'),
            $testimony->witness_name,
            $testimony->posted_by,
            $testimony->category?->name,
            $testimony->statusLabel(),
            $testimony->audios->isNotEmpty() ? 'Audio' : 'Écrit',
            $testimony->audios->count(),
            $testimony->audios->sum('duration_seconds') ?: null,
            $testimony->content,
            $transcription,
            $testimony->notes,
            $testimony->validated_at?->format('d/m/Y'),
        ];
    }
}
