<x-app-layout>
    <x-testimonies.header :department="$department" title="Paramètres du module" subtitle="Réservé aux responsables · s'applique aux prochains imports" />

    @php
        $input = 'w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none';
        $label = 'text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1';
    @endphp

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <form method="POST" action="{{ route('testimonies.settings.update', $department) }}" class="xl:col-span-2 space-y-6">
            @csrf @method('PUT')

            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm space-y-5">
                <div>
                    <h2 class="font-bold text-gray-900">Détection des témoignages</h2>
                    <p class="text-xs text-gray-500 mt-1">Ces règles servent uniquement à faire des suggestions dans l'écran de tri.</p>
                </div>
                <div class="space-y-1">
                    <label class="{{ $label }}">Mots d'annonce</label>
                    <textarea name="announcement_keywords" rows="2" class="{{ $input }}">{{ old('announcement_keywords', implode(', ', $settings['announcement_keywords'])) }}</textarea>
                    <p class="text-[11px] text-gray-500 ml-1">Un message court contenant l'un de ces mots est une annonce (« Azilar témoignage »). Le nom qui l'accompagne devient le témoin suggéré, et les messages suivants du même expéditeur y sont rattachés.</p>
                </div>
                <div class="space-y-1">
                    <label class="{{ $label }}">Mots-clés de détection</label>
                    <textarea name="detection_keywords" rows="3" class="{{ $input }}">{{ old('detection_keywords', implode(', ', $settings['detection_keywords'])) }}</textarea>
                    <p class="text-[11px] text-gray-500 ml-1">Séparés par des virgules. Accents et majuscules ignorés. Un message qui en contient un est suggéré.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="space-y-1">
                        <label class="{{ $label }}">Regroupement (min)</label>
                        <input type="number" name="grouping_window_minutes" min="1" max="1440" value="{{ old('grouping_window_minutes', $settings['grouping_window_minutes']) }}" class="{{ $input }}">
                        <p class="text-[11px] text-gray-500 ml-1">Délai max entre deux messages d'une même annonce.</p>
                    </div>
                    <div class="space-y-1">
                        <label class="{{ $label }}">Texte long (caractères)</label>
                        <input type="number" name="min_text_length" min="20" max="5000" value="{{ old('min_text_length', $settings['min_text_length']) }}" class="{{ $input }}">
                        <p class="text-[11px] text-gray-500 ml-1">Au-delà, un texte est suggéré.</p>
                    </div>
                    <div class="space-y-1">
                        <label class="{{ $label }}">Annonce max (caractères)</label>
                        <input type="number" name="announcement_max_length" min="20" max="500" value="{{ old('announcement_max_length', $settings['announcement_max_length']) }}" class="{{ $input }}">
                        <p class="text-[11px] text-gray-500 ml-1">Au-delà, ce n'est plus une simple annonce.</p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm space-y-5">
                <h2 class="font-bold text-gray-900">Transcription (Whisper local)</h2>
                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="whisper_enabled" value="1" @checked($settings['whisper_enabled']) class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        Transcription activée
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="whisper_auto" value="1" @checked($settings['whisper_auto']) class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        Transcrire automatiquement à la création
                    </label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="{{ $label }}">Modèle</label>
                        <select name="whisper_model" class="{{ $input }}">
                            @foreach ($models as $model)
                                <option value="{{ $model }}" @selected($settings['whisper_model'] === $model)>{{ $model }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-gray-500 ml-1">small : bon compromis. medium : plus précis, plus lent. Voir scripts/whisper/README.md.</p>
                    </div>
                    <div class="space-y-1">
                        <label class="{{ $label }}">Langue</label>
                        <input type="text" name="whisper_language" value="{{ old('whisper_language', $settings['whisper_language']) }}" placeholder="fr (vide = détection automatique)" class="{{ $input }}">
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm space-y-4">
                <h2 class="font-bold text-gray-900">Références</h2>
                <div class="space-y-1 max-w-xs">
                    <label class="{{ $label }}">Préfixe</label>
                    <input type="text" name="reference_prefix" maxlength="10" value="{{ old('reference_prefix', $settings['reference_prefix']) }}" class="{{ $input }} uppercase">
                    <p class="text-[11px] text-gray-500 ml-1">Exemple : {{ $settings['reference_prefix'] }}-{{ now()->format('Y-m') }}-0001</p>
                </div>
            </div>

            <button class="px-8 py-3 bg-gray-900 text-white rounded-2xl text-xs font-black shadow-xl hover:bg-gray-800 uppercase tracking-widest">Enregistrer les paramètres</button>
        </form>

        <!-- Catégories -->
        <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm space-y-4 h-fit">
            <h2 class="font-bold text-gray-900">Catégories</h2>
            <div class="space-y-2">
                @foreach ($categories as $category)
                    <div x-data="{ edit: false }" class="border border-gray-50 rounded-2xl p-3">
                        <div x-show="!edit" class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                @include('testimonies.partials.category-badge', ['category' => $category])
                                <span class="text-[11px] text-gray-400">{{ $category->testimonies_count }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="edit = true" class="text-[10px] font-black uppercase tracking-widest text-gray-500 hover:text-emerald-700">Modifier</button>
                                <form method="POST" action="{{ route('testimonies.categories.destroy', [$department, $category]) }}" onsubmit="return confirm('Supprimer « {{ $category->name }} » ? Les {{ $category->testimonies_count }} témoignage(s) concernés passeront en « Sans catégorie ».')">
                                    @csrf @method('DELETE')
                                    <button class="text-[10px] font-black uppercase tracking-widest text-red-500 hover:text-red-700">Supprimer</button>
                                </form>
                            </div>
                        </div>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('testimonies.categories.update', [$department, $category]) }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <input type="text" name="name" value="{{ $category->name }}" required class="flex-1 min-w-0 px-3 py-1.5 border border-gray-100 rounded-xl text-sm">
                            <select name="color" class="px-2 py-1.5 border border-gray-100 rounded-xl text-xs">
                                @foreach ($colors as $color)<option value="{{ $color }}" @selected($category->color === $color)>{{ $color }}</option>@endforeach
                            </select>
                            <button class="text-[10px] font-black uppercase tracking-widest text-emerald-700">OK</button>
                            <button type="button" @click="edit = false" class="text-[10px] font-black uppercase tracking-widest text-gray-400">×</button>
                        </form>
                    </div>
                @endforeach
            </div>
            <form method="POST" action="{{ route('testimonies.categories.store', $department) }}" class="flex flex-wrap items-center gap-2 pt-4 border-t border-gray-50">
                @csrf
                <input type="text" name="name" required placeholder="Nouvelle catégorie" class="flex-1 min-w-0 px-3 py-2 border border-gray-100 rounded-xl text-sm bg-gray-50/50">
                <select name="color" class="px-2 py-2 border border-gray-100 rounded-xl text-xs">
                    @foreach ($colors as $color)<option value="{{ $color }}">{{ $color }}</option>@endforeach
                </select>
                <button class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-[10px] font-black uppercase tracking-widest">Ajouter</button>
            </form>
        </div>
    </div>
</x-app-layout>
