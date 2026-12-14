{{-- Choix de période (mois ou dates) + filtres site/département facultatifs. --}}
<form method="GET" class="filters">
    <div>
        <label class="label" for="pf-from">Du</label>
        <input id="pf-from" type="date" name="from" value="{{ $from->toDateString() }}" class="input">
    </div>
    <div>
        <label class="label" for="pf-to">Au</label>
        <input id="pf-to" type="date" name="to" value="{{ $to->toDateString() }}" class="input">
    </div>
    @isset($sites)
        @if($sites->count() > 1)
            <div>
                <label class="label" for="pf-site">Site</label>
                <select id="pf-site" name="site_id" class="input">
                    <option value="">Tous</option>
                    @foreach($sites as $s)
                        <option value="{{ $s->id }}" @selected($siteId == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    @endisset
    @isset($departments)
        <div>
            <label class="label" for="pf-dept">Département</label>
            <select id="pf-dept" name="department_id" class="input">
                <option value="">Tous</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" @selected($departmentId == $d->id)>{{ $d->name }}@if(($sites ?? collect())->count() > 1) ({{ $d->site->name }})@endif</option>
                @endforeach
            </select>
        </div>
    @endisset
    <button class="btn-primary">Afficher</button>
    @php $prev = $from->subMonthNoOverflow()->startOfMonth(); $next = $from->addMonthNoOverflow()->startOfMonth(); @endphp
    <div class="ml-auto flex gap-1">
        <a href="{{ request()->fullUrlWithQuery(['from' => $prev->toDateString(), 'to' => $prev->endOfMonth()->toDateString()]) }}" class="btn-ghost btn-sm">← {{ ucfirst($prev->locale('fr')->isoFormat('MMM')) }}</a>
        <a href="{{ request()->fullUrlWithQuery(['from' => $next->toDateString(), 'to' => $next->endOfMonth()->toDateString()]) }}" class="btn-ghost btn-sm">{{ ucfirst($next->locale('fr')->isoFormat('MMM')) }} →</a>
    </div>
</form>
