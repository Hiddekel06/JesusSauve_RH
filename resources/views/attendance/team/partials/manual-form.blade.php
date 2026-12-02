{{-- Ajout manuel d'un pointage (téléphone déchargé, oubli…). Variables : $workers, $defaultDate --}}
<div x-data="{ open: false }" class="mt-6">
    <button type="button" @click="open = !open" class="text-sm font-bold text-emerald-700 hover:text-emerald-800">
        + Ajouter un pointage manuellement
    </button>
    <form x-show="open" x-cloak method="POST" action="{{ route('attendance.store') }}"
          class="mt-3 bg-white rounded-3xl border border-gray-100 shadow-sm p-5 grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
        @csrf
        <label class="text-xs font-semibold text-gray-500 md:col-span-2">Ouvrier
            <select name="user_id" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
                @foreach($workers->sortBy('last_name') as $w)
                    <option value="{{ $w->id }}" @selected(old('user_id') == $w->id)>{{ $w->full_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-gray-500">Site
            <select name="site_id" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
                @foreach($workers->flatMap(fn ($w) => $w->departments->pluck('site'))->filter()->unique('id') as $s)
                    <option value="{{ $s->id }}" @selected(old('site_id') == $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-gray-500">Date
            <input type="date" name="date" value="{{ old('date', $defaultDate) }}" max="{{ now()->toDateString() }}" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
        </label>
        <label class="text-xs font-semibold text-gray-500">Entrée
            <input type="time" name="check_in" value="{{ old('check_in') }}" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
        </label>
        <label class="text-xs font-semibold text-gray-500">Sortie
            <input type="time" name="check_out" value="{{ old('check_out') }}" class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
        </label>
        <label class="text-xs font-semibold text-gray-500 md:col-span-5">Motif (obligatoire)
            <input type="text" name="note" value="{{ old('note') }}" required maxlength="255" placeholder="Ex. : téléphone déchargé, présence constatée par le responsable" class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
        </label>
        <button class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold">Ajouter</button>
    </form>
</div>
