<div class="w-full sm:w-56">
    <label class="label text-xs">Libellé</label>
    <input type="text" name="label" value="{{ $schedule?->label }}" required maxlength="100" placeholder="Ex. : Culte du dimanche" class="input">
</div>
<div class="w-full sm:w-44">
    <label class="label text-xs">Département</label>
    <select name="department_id" class="input">
        <option value="">Tous les ouvriers</option>
        @foreach($site->departments as $d)
            <option value="{{ $d->id }}" @selected($schedule?->department_id === $d->id)>{{ $d->name }}</option>
        @endforeach
    </select>
</div>
<div class="w-36">
    <label class="label text-xs">Jour</label>
    <select name="weekday" class="input">
        @foreach(config('attendance.weekdays') as $num => $day)
            <option value="{{ $num }}" @selected(($schedule?->weekday ?? 0) === $num)>{{ $day }}</option>
        @endforeach
    </select>
</div>
<div class="w-28">
    <label class="label text-xs">Début</label>
    <input type="time" name="start_time" value="{{ $schedule ? substr($schedule->start_time, 0, 5) : '08:00' }}" required class="input">
</div>
<div class="w-28">
    <label class="label text-xs">Fin</label>
    <input type="time" name="end_time" value="{{ $schedule ? substr($schedule->end_time, 0, 5) : '12:00' }}" required class="input">
</div>
<div class="w-24" title="Minutes de tolérance avant d'être compté en retard">
    <label class="label text-xs">Tolérance (min)</label>
    <input type="number" name="tolerance_minutes" value="{{ $schedule?->tolerance_minutes ?? 10 }}" min="0" max="240" required class="input">
</div>
<label class="flex items-center gap-2 pb-2.5 text-sm text-gray-700">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" @checked($schedule?->is_active ?? true) class="checkbox">
    Actif
</label>
