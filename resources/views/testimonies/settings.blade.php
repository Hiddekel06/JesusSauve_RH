<x-app-layout title="Paramètres · Témoignages">
    <x-testimonies.header :department="$department" title="Paramètres du module" subtitle="Réservé aux responsables · s'applique aux prochains imports" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('testimonies.settings.update', $department) }}" class="space-y-6 xl:col-span-2">
            @csrf @method('PUT')

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Détection des témoignages</h2>
                        <p class="card-subtitle">Ces règles servent uniquement à faire des suggestions dans l'écran de tri.</p>
                    </div>
                </div>
                <div class="card-body space-y-5">
                    <div>
                        <label class="label" for="s-ann">Mots d'annonce</label>
                        <textarea id="s-ann" name="announcement_keywords" rows="2" class="input">{{ old('announcement_keywords', implode(', ', $settings['announcement_keywords'])) }}</textarea>
                        <p class="hint">Un message court contenant l'un de ces mots est une annonce (« Azilar témoignage »). Le nom qui l'accompagne devient le témoin suggéré, et les messages suivants du même expéditeur y sont rattachés.</p>
                    </div>
                    <div>
                        <label class="label" for="s-det">Mots-clés de détection</label>
                        <textarea id="s-det" name="detection_keywords" rows="3" class="input">{{ old('detection_keywords', implode(', ', $settings['detection_keywords'])) }}</textarea>
                        <p class="hint">Séparés par des virgules. Accents et majuscules ignorés. Un message qui en contient un est suggéré.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="label" for="s-group">Regroupement (min)</label>
                            <input id="s-group" type="number" name="grouping_window_minutes" min="1" max="1440" value="{{ old('grouping_window_minutes', $settings['grouping_window_minutes']) }}" class="input">
                            <p class="hint">Délai max entre deux messages d'une même annonce.</p>
                        </div>
                        <div>
                            <label class="label" for="s-long">Texte long (caractères)</label>
                            <input id="s-long" type="number" name="min_text_length" min="20" max="5000" value="{{ old('min_text_length', $settings['min_text_length']) }}" class="input">
                            <p class="hint">Au-delà, un texte est suggéré.</p>
                        </div>
                        <div>
                            <label class="label" for="s-annmax">Annonce max (caractères)</label>
                            <input id="s-annmax" type="number" name="announcement_max_length" min="20" max="500" value="{{ old('announcement_max_length', $settings['announcement_max_length']) }}" class="input">
                            <p class="hint">Au-delà, ce n'est plus une simple annonce.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Transcription (Whisper local)</h2></div>
                <div class="card-body space-y-5">
                    <div class="flex flex-wrap gap-6">
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="whisper_enabled" value="1" @checked($settings['whisper_enabled']) class="checkbox">
                            Transcription activée
                        </label>
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="whisper_auto" value="1" @checked($settings['whisper_auto']) class="checkbox">
                            Transcrire automatiquement à la création
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="s-model">Modèle</label>
                            <select id="s-model" name="whisper_model" class="input">
                                @foreach ($models as $model)
                                    <option value="{{ $model }}" @selected($settings['whisper_model'] === $model)>{{ $model }}</option>
                                @endforeach
                            </select>
                            <p class="hint">small : bon compromis. medium : plus précis, plus lent. Voir scripts/whisper/README.md.</p>
                        </div>
                        <div>
                            <label class="label" for="s-lang">Langue</label>
                            <input id="s-lang" type="text" name="whisper_language" value="{{ old('whisper_language', $settings['whisper_language']) }}" placeholder="fr (vide = détection automatique)" class="input">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Références</h2></div>
                <div class="card-body">
                    <div class="max-w-xs">
                        <label class="label" for="s-prefix">Préfixe</label>
                        <input id="s-prefix" type="text" name="reference_prefix" maxlength="10" value="{{ old('reference_prefix', $settings['reference_prefix']) }}" class="input uppercase">
                        <p class="hint">Exemple : {{ $settings['reference_prefix'] }}-{{ now()->format('Y-m') }}-0001</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button class="btn-primary">Enregistrer les paramètres</button>
            </div>
        </form>

        {{-- Catégories --}}
        <div class="card h-fit">
            <div class="card-header"><h2 class="card-title">Catégories</h2></div>
            <ul class="divide-y divide-gray-100">
                @foreach ($categories as $category)
                    <li x-data="{ edit: false }" class="px-5 py-3">
                        <div x-show="!edit" class="flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2">
                                @include('testimonies.partials.category-badge', ['category' => $category])
                                <span class="text-xs text-gray-400">{{ $category->testimonies_count }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="edit = true" class="btn-ghost btn-sm">Modifier</button>
                                <form method="POST" action="{{ route('testimonies.categories.destroy', [$department, $category]) }}" data-confirm-title="Supprimer « {{ $category->name }} » ?" data-confirm="Les {{ $category->testimonies_count }} témoignage(s) concernés passeront en « Sans catégorie »." data-confirm-button="Supprimer">
                                    @csrf @method('DELETE')
                                    <button class="btn-ghost btn-sm text-red-600 hover:bg-red-50 hover:text-red-700">Supprimer</button>
                                </form>
                            </div>
                        </div>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('testimonies.categories.update', [$department, $category]) }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <input type="text" name="name" value="{{ $category->name }}" required class="input min-w-0 flex-1">
                            <select name="color" class="input w-auto">
                                @foreach ($colors as $color)<option value="{{ $color }}" @selected($category->color === $color)>{{ $color }}</option>@endforeach
                            </select>
                            <button class="btn-primary btn-sm">OK</button>
                            <button type="button" @click="edit = false" class="btn-ghost btn-sm" aria-label="Annuler">✕</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('testimonies.categories.store', $department) }}" class="card-footer flex flex-wrap items-center gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Nouvelle catégorie" class="input min-w-0 flex-1">
                <select name="color" class="input w-auto">
                    @foreach ($colors as $color)<option value="{{ $color }}">{{ $color }}</option>@endforeach
                </select>
                <button class="btn-primary">Ajouter</button>
            </form>
        </div>
    </div>
</x-app-layout>
