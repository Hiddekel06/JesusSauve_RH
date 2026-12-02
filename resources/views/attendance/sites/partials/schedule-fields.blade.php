<label class="w-full sm:w-56 text-xs font-semibold text-gray-500">Libellé
    <input type="text" name="label" value="{{ $schedule?->label }}" required maxlength="100" placeholder="Ex. : Culte du dimanche" class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
</label>
<label class="w-full sm:w-44 text-xs font-semibold text-gray-500">Département
    <select name="department_id" class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
        <option value="">Tous les ouvriers</option>
        @foreach($site->departments as $d)
            <option value="{{ $d->id }}" @selected($schedule?->department_id === $d->id)>{{ $d->name }}</option>
        @endforeach
    </select>
</label>
<label class="w-36 text-xs font-semibold text-gray-500">Jour
    <select name="weekday" class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
        @foreach(config('attendance.weekdays') as $num => $day)
            <option value="{{ $num }}" @selected(($schedule?->weekday ?? 0) === $num)>{{ $day }}</option>
        @endforeach
    </select>
</label>
<label class="w-28 text-xs font-semibold text-gray-500">Début
    <input type="time" name="start_time" value="{{ $schedule ? substr($schedule->start_time, 0, 5) : '08:00' }}" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
</label>
<label class="w-28 text-xs font-semibold text-gray-500">Fin
    <input type="time" name="end_time" value="{{ $schedule ? substr($schedule->end_time, 0, 5) : '12:00' }}" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
</label>
<label class="w-24 text-xs font-semibold text-gray-500" title="Minutes de tolérance avant d'être compté en retard">Tolér. (min)
    <input type="number" name="tolerance_minutes" value="{{ $schedule?->tolerance_minutes ?? 10 }}" min="0" max="240" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
</label>
<label class="flex items-center gap-2 text-xs font-semibold text-gray-500 pb-2">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" @checked($schedule?->is_active ?? true) class="rounded border-gray-300 text-emerald-600">
    Actif
</label>
