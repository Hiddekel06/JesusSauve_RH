{{-- Historique d'un ouvrier : pointages + absences, du plus récent au plus ancien.
     Variables : $attendances, $absences, $summary, $canCorrect (bool) --}}
@php
    $items = $attendances->map(fn ($a) => ['date' => $a->date->toDateString(), 'sort' => $a->check_in_at->timestamp, 'attendance' => $a])
        ->concat($absences->map(fn ($x) => ['date' => $x['date'], 'sort' => \Carbon\Carbon::parse($x['date'].' '.$x['schedule']->start_time)->timestamp, 'absence' => $x]))
        ->sortByDesc('sort')
        ->groupBy('date');
    $canCorrect = $canCorrect ?? false;
@endphp

<div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-5">
    @foreach([
        ['Jours présents', $summary['days'], ''],
        ['Heures', \App\Models\Attendance::formatMinutes($summary['minutes']), ''],
        ['Retards', $summary['late'], $summary['late'] ? 'text-amber-600' : ''],
        ['Absences', $summary['absences'], $summary['absences'] ? 'text-red-600' : ''],
        ['Sorties oubliées', $summary['forgotten'], ''],
    ] as [$label, $value, $color])
        <div class="stat">
            <p class="stat-label">{{ $label }}</p>
            <p class="stat-value {{ $color }}">{{ $value }}</p>
        </div>
    @endforeach
</div>

<div class="card overflow-hidden">
    @forelse($items as $date => $dayItems)
        <div class="border-b border-gray-100 last:border-0">
            <div class="bg-gray-50/70 px-5 py-2 text-xs font-medium text-gray-500">
                {{ ucfirst(\Carbon\Carbon::parse($date)->locale('fr')->isoFormat('dddd D MMMM YYYY')) }}
            </div>
            @foreach($dayItems as $item)
                @if(isset($item['absence']))
                    <div class="flex flex-wrap items-center gap-2 px-5 py-3">
                        <span class="badge-red">Absent</span>
                        <span class="text-sm text-gray-700">{{ $item['absence']['schedule']->label }}</span>
                        <span class="text-xs text-gray-400">{{ $item['absence']['schedule']->timeRange() }} · {{ $item['absence']['schedule']->site->name }}</span>
                    </div>
                @else
                    @php $a = $item['attendance']; @endphp
                    <div x-data="{ edit: false }" class="px-5 py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-sm">
                                <span><span class="text-gray-500">Entrée</span> <span class="font-medium text-gray-900">{{ $a->localTime($a->check_in_at) }}</span></span>
                                <span><span class="text-gray-500">Sortie</span> <span class="font-medium text-gray-900">{{ $a->check_out_at ? $a->localTime($a->check_out_at) : '—' }}</span></span>
                                <span class="text-gray-500">{{ $a->durationLabel() }}</span>
                                <span class="text-xs text-gray-400">{{ $a->site->name }}@if($a->schedule) · {{ $a->schedule->label }}@endif</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if($a->isLate())
                                    <span class="badge-amber">Retard {{ $a->late_minutes }} min</span>
                                @endif
                                @if($a->isOpen())
                                    <span class="badge-brand">Présent</span>
                                @elseif($a->check_out_status === 'forgotten')
                                    <span class="badge-gray">Sortie oubliée</span>
                                @elseif($a->check_out_status === 'corrected')
                                    <span class="badge-gray" title="{{ $a->correction_note }}">Corrigé</span>
                                @endif
                                @if($canCorrect)
                                    <button type="button" @click="edit = !edit" class="btn-ghost btn-sm">Corriger</button>
                                @endif
                            </div>
                        </div>
                        @if($a->corrected_by)
                            <p class="mt-1 text-xs text-gray-400">Corrigé par {{ $a->corrector?->full_name }} : « {{ $a->correction_note }} »</p>
                        @endif
                        @if($canCorrect)
                            <form x-show="edit" x-cloak method="POST" action="{{ route('attendance.update', $a) }}" class="mt-3 grid grid-cols-2 items-end gap-3 rounded-lg border border-gray-200 bg-gray-50/70 p-3 md:grid-cols-5">
                                @csrf @method('PATCH')
                                <div>
                                    <label class="label text-xs">Entrée</label>
                                    <input type="time" name="check_in" value="{{ $a->localTime($a->check_in_at) }}" required class="input">
                                </div>
                                <div>
                                    <label class="label text-xs">Sortie</label>
                                    <input type="time" name="check_out" value="{{ $a->check_out_at ? $a->localTime($a->check_out_at) : '' }}" class="input">
                                </div>
                                <input type="hidden" name="check_out_date" value="{{ $a->check_out_at ? $a->check_out_at->copy()->timezone($a->site->tz())->toDateString() : $a->date->toDateString() }}">
                                <div class="col-span-2">
                                    <label class="label text-xs">Motif (obligatoire)</label>
                                    <input type="text" name="note" required maxlength="255" placeholder="Ex. : a oublié de pointer sa sortie" class="input">
                                </div>
                                <button class="btn-primary">Enregistrer</button>
                            </form>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    @empty
        <p class="empty">Aucun pointage sur cette période.</p>
    @endforelse
</div>
