{{-- Choix de période (mois ou dates) + filtres site/département facultatifs. --}}
<form method="GET" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-3">
    <label class="text-xs font-semibold text-gray-500">Du
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block rounded-xl border-gray-200 text-sm">
    </label>
    <label class="text-xs font-semibold text-gray-500">Au
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block rounded-xl border-gray-200 text-sm">
    </label>
    @isset($sites)
        @if($sites->count() > 1)
            <label class="text-xs font-semibold text-gray-500">Site
                <select name="site_id" class="mt-1 block rounded-xl border-gray-200 text-sm">
                    <option value="">Tous</option>
                    @foreach($sites as $s)
                        <option value="{{ $s->id }}" @selected($siteId == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    @endisset
    @isset($departments)
        <label class="text-xs font-semibold text-gray-500">Département
            <select name="department_id" class="mt-1 block rounded-xl border-gray-200 text-sm">
                <option value="">Tous</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" @selected($departmentId == $d->id)>{{ $d->name }}@if(($sites ?? collect())->count() > 1) ({{ $d->site->name }})@endif</option>
                @endforeach
            </select>
        </label>
    @endisset
    <button class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold">Afficher</button>
    @php $prev = $from->subMonthNoOverflow()->startOfMonth(); $next = $from->addMonthNoOverflow()->startOfMonth(); @endphp
    <div class="flex gap-1 ml-auto text-sm">
        <a href="{{ request()->fullUrlWithQuery(['from' => $prev->toDateString(), 'to' => $prev->endOfMonth()->toDateString()]) }}" class="px-3 py-2 rounded-xl border border-gray-200 hover:bg-gray-50">← {{ $prev->locale('fr')->isoFormat('MMM') }}</a>
        <a href="{{ request()->fullUrlWithQuery(['from' => $next->toDateString(), 'to' => $next->endOfMonth()->toDateString()]) }}" class="px-3 py-2 rounded-xl border border-gray-200 hover:bg-gray-50">{{ $next->locale('fr')->isoFormat('MMM') }} →</a>
    </div>
</form>
