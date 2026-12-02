{{-- Historique d'un ouvrier : pointages + absences, du plus récent au plus ancien.
     Variables : $attendances, $absences, $summary, $canCorrect (bool) --}}
@php
    $items = $attendances->map(fn ($a) => ['date' => $a->date->toDateString(), 'sort' => $a->check_in_at->timestamp, 'attendance' => $a])
        ->concat($absences->map(fn ($x) => ['date' => $x['date'], 'sort' => \Carbon\Carbon::parse($x['date'].' '.$x['schedule']->start_time)->timestamp, 'absence' => $x]))
        ->sortByDesc('sort')
        ->groupBy('date');
    $canCorrect = $canCorrect ?? false;
@endphp

<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
    @foreach([
        ['Jours présents', $summary['days'], 'text-emerald-700'],
        ['Heures', \App\Models\Attendance::formatMinutes($summary['minutes']), 'text-gray-900'],
        ['Retards', $summary['late'], 'text-amber-600'],
        ['Absences', $summary['absences'], 'text-red-600'],
        ['Sorties oubliées', $summary['forgotten'], 'text-gray-500'],
    ] as [$label, $value, $color])
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
            <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">{{ $label }}</p>
            <p class="text-2xl font-bold {{ $color }} mt-1">{{ $value }}</p>
        </div>
    @endforeach
</div>

<div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
    @forelse($items as $date => $dayItems)
        <div class="border-b border-gray-50 last:border-0">
            <div class="px-5 py-2 bg-gray-50/70 text-xs font-bold uppercase tracking-widest text-gray-500">
                {{ \Carbon\Carbon::parse($date)->locale('fr')->isoFormat('dddd D MMMM YYYY') }}
            </div>
            @foreach($dayItems as $item)
                @if(isset($item['absence']))
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-red-50 text-red-600">Absent</span>
                            <span class="text-sm text-gray-700 ml-2">{{ $item['absence']['schedule']->label }}</span>
                            <span class="text-xs text-gray-400 ml-1">({{ $item['absence']['schedule']->timeRange() }} · {{ $item['absence']['schedule']->site->name }})</span>
                        </div>
                    </div>
                @else
                    @php $a = $item['attendance']; @endphp
                    <div x-data="{ edit: false }" class="px-5 py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                                <span><span class="text-gray-400">Entrée</span> <strong>{{ $a->localTime($a->check_in_at) }}</strong></span>
                                <span><span class="text-gray-400">Sortie</span> <strong>{{ $a->check_out_at ? $a->localTime($a->check_out_at) : '—' }}</strong></span>
                                <span class="text-gray-500">{{ $a->durationLabel() }}</span>
                                <span class="text-xs text-gray-400">{{ $a->site->name }}@if($a->schedule) · {{ $a->schedule->label }}@endif</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if($a->isLate())
                                    <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700">Retard {{ $a->late_minutes }} min</span>
                                @endif
                                @if($a->isOpen())
                                    <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700">Présent</span>
                                @elseif($a->check_out_status === 'forgotten')
                                    <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-600">Sortie oubliée</span>
                                @elseif($a->check_out_status === 'corrected')
                                    <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-600" title="{{ $a->correction_note }}">Corrigé</span>
                                @endif
                                @if($canCorrect)
                                    <button type="button" @click="edit = !edit" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">Corriger</button>
                                @endif
                            </div>
                        </div>
                        @if($a->corrected_by)
                            <p class="text-xs text-gray-400 mt-1">Corrigé par {{ $a->corrector?->full_name }} : « {{ $a->correction_note }} »</p>
                        @endif
                        @if($canCorrect)
                            <form x-show="edit" x-cloak method="POST" action="{{ route('attendance.update', $a) }}" class="mt-3 grid grid-cols-2 md:grid-cols-5 gap-2 items-end bg-gray-50 rounded-2xl p-3">
                                @csrf @method('PATCH')
                                <label class="text-xs text-gray-500">Entrée
                                    <input type="time" name="check_in" value="{{ $a->localTime($a->check_in_at) }}" required class="mt-1 w-full rounded-xl border-gray-200 text-sm">
                                </label>
                                <label class="text-xs text-gray-500">Sortie
                                    <input type="time" name="check_out" value="{{ $a->check_out_at ? $a->localTime($a->check_out_at) : '' }}" class="mt-1 w-full rounded-xl border-gray-200 text-sm">
                                </label>
                                <input type="hidden" name="check_out_date" value="{{ $a->check_out_at ? $a->check_out_at->copy()->timezone($a->site->tz())->toDateString() : $a->date->toDateString() }}">
                                <label class="text-xs text-gray-500 col-span-2">Motif (obligatoire)
                                    <input type="text" name="note" required maxlength="255" placeholder="Ex. : a oublié de pointer sa sortie" class="mt-1 w-full rounded-xl border-gray-200 text-sm">
                                </label>
                                <button class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold">Enregistrer</button>
                            </form>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    @empty
        <p class="p-10 text-center text-gray-400 text-sm">Aucun pointage sur cette période.</p>
    @endforelse
</div>
