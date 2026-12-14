<x-app-layout title="Saisir un témoignage">
    <x-testimonies.header :department="$department" title="Saisir un témoignage" subtitle="Témoignage reçu hors WhatsApp (oral, papier, autre canal)" />

    <form method="POST" action="{{ route('testimonies.store', $department) }}" enctype="multipart/form-data" class="card max-w-3xl" x-data="{ name: '' }">
        @csrf
        <div class="card-body space-y-5">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="label" for="c-witness">Témoin</label>
                    <input id="c-witness" type="text" name="witness_name" value="{{ old('witness_name') }}" class="input">
                </div>
                <div>
                    <label class="label" for="c-received">Reçu le</label>
                    <input id="c-received" type="datetime-local" name="received_at" value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}" required class="input">
                </div>
                <div>
                    <label class="label" for="c-posted">Transmis par</label>
                    <input id="c-posted" type="text" name="posted_by" value="{{ old('posted_by', auth()->user()->full_name) }}" class="input">
                </div>
                <div>
                    <label class="label" for="c-category">Catégorie</label>
                    <select id="c-category" name="testimony_category_id" class="input">
                        <option value="">Sans catégorie</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('testimony_category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="label" for="c-content">Texte du témoignage</label>
                <textarea id="c-content" name="content" rows="8" class="input leading-relaxed">{{ old('content') }}</textarea>
            </div>
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-gray-300 p-4 transition-colors hover:bg-gray-50">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-500">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                </span>
                <span class="text-sm text-gray-600" x-text="name || 'Joindre un audio (facultatif) : il sera transcrit automatiquement'"></span>
                <input type="file" name="audio" accept=".opus,.ogg,.oga,.m4a,.mp3,.aac,.wav,.amr,.weba" class="hidden" @change="name = $event.target.files[0]?.name">
            </label>
            <div>
                <label class="label" for="c-notes">Notes internes</label>
                <textarea id="c-notes" name="notes" rows="2" class="input">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="card-footer flex items-center justify-end gap-2">
            <a href="{{ route('testimonies.index', $department) }}" class="btn-ghost">Annuler</a>
            <button class="btn-primary">Enregistrer</button>
        </div>
    </form>
</x-app-layout>
