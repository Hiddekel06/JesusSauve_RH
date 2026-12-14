{{-- Ajout manuel d'un pointage (téléphone déchargé, oubli…). Variables : $workers, $defaultDate --}}
<div x-data="{ open: {{ old('note') ? 'true' : 'false' }} }" class="mt-6">
    <button type="button" @click="open = !open" class="btn-secondary">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        Ajouter un pointage manuellement
    </button>
    <form x-show="open" x-cloak method="POST" action="{{ route('attendance.store') }}" class="card mt-3 grid grid-cols-1 items-end gap-4 p-5 md:grid-cols-6">
        @csrf
        <div class="md:col-span-2">
            <label class="label">Ouvrier</label>
            <select name="user_id" required class="input">
                @foreach($workers->sortBy('last_name') as $w)
                    <option value="{{ $w->id }}" @selected(old('user_id') == $w->id)>{{ $w->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Site</label>
            <select name="site_id" required class="input">
                @foreach($workers->flatMap(fn ($w) => $w->departments->pluck('site'))->filter()->unique('id') as $s)
                    <option value="{{ $s->id }}" @selected(old('site_id') == $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Date</label>
            <input type="date" name="date" value="{{ old('date', $defaultDate) }}" max="{{ now()->toDateString() }}" required class="input">
        </div>
        <div>
            <label class="label">Entrée</label>
            <input type="time" name="check_in" value="{{ old('check_in') }}" required class="input">
        </div>
        <div>
            <label class="label">Sortie</label>
            <input type="time" name="check_out" value="{{ old('check_out') }}" class="input">
        </div>
        <div class="md:col-span-5">
            <label class="label">Motif (obligatoire)</label>
            <input type="text" name="note" value="{{ old('note') }}" required maxlength="255" placeholder="Ex. : téléphone déchargé, présence constatée par le responsable" class="input">
        </div>
        <button class="btn-primary">Ajouter</button>
    </form>
</div>
