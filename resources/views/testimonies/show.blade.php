<x-app-layout :title="$testimony->reference">
    <x-testimonies.header :department="$department" :title="$testimony->reference" :subtitle="($testimony->witness_name ?: 'Témoin non précisé').' · reçu le '.$testimony->received_at->format('d/m/Y à H:i')">
        <x-slot name="actions">
            @include('testimonies.partials.status-badge', ['status' => $testimony->status])
            @if ($canManage)
                @foreach (['validated' => ['Valider', 'btn-primary'], 'archived' => ['Archiver', 'btn-secondary'], 'to_review' => ['Repasser « à vérifier »', 'btn-secondary']] as $status => [$label, $classes])
                    @if ($testimony->status !== $status)
                        <form method="POST" action="{{ route('testimonies.status', [$department, $testimony]) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $status }}">
                            <button class="{{ $classes }}">{{ $label }}</button>
                        </form>
                    @endif
                @endforeach
            @endif
        </x-slot>
    </x-testimonies.header>

    @unless ($canEdit)
        <div class="alert-info mb-6">
            Ce témoignage est {{ mb_strtolower($testimony->statusLabel()) }} : seul un responsable peut encore le modifier.
        </div>
    @endunless

    <form id="testimony-form" method="POST" action="{{ route('testimonies.update', [$department, $testimony]) }}">
        @csrf @method('PUT')
    </form>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        {{-- Audios & transcriptions --}}
        <div class="space-y-6 xl:col-span-3">
            @forelse ($testimony->audios as $audio)
                <div class="card">
                    <div class="card-header flex-wrap">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                            </span>
                            <div class="min-w-0">
                                <p class="card-title">Vocal {{ $loop->iteration }} @if ($audio->durationLabel()) <span class="font-normal text-gray-400">· {{ $audio->durationLabel() }}</span> @endif</p>
                                <p class="card-subtitle truncate">{{ $audio->original_name }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @php
                                $tClass = ['done' => 'badge-brand', 'failed' => 'badge-red', 'processing' => 'badge-blue', 'pending' => 'badge-gray', 'disabled' => 'badge-gray'][$audio->transcription_status] ?? 'badge-gray';
                            @endphp
                            <span class="{{ $tClass }}">{{ $audio->statusLabel() }}</span>
                            <a href="{{ route('testimonies.audios.stream', [$department, $audio, 'download' => 1]) }}" class="btn-ghost btn-sm">Télécharger</a>
                        </div>
                    </div>

                    <div class="card-body space-y-4">
                        <audio controls preload="metadata" class="w-full" src="{{ route('testimonies.audios.stream', [$department, $audio]) }}"></audio>

                        @if ($audio->transcription_status === 'failed')
                            <div class="alert-error break-words text-xs">{{ \Illuminate\Support\Str::limit($audio->transcription_error, 400) }}</div>
                        @endif

                        @if (in_array($audio->transcription_status, ['done', 'failed', 'disabled', 'pending']))
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="label mb-0">
                                    Transcription
                                    @if ($audio->isEdited()) <span class="font-normal text-brand-700">· corrigée à la main</span> @endif
                                    @if ($audio->transcription_model) <span class="font-normal text-gray-400">· Whisper {{ $audio->transcription_model }}</span> @endif
                                </label>
                                @if ($audio->transcription_status !== 'processing')
                                    <form method="POST" action="{{ route('testimonies.audios.transcribe', [$department, $audio]) }}" @if($audio->isEdited()) data-confirm-title="Relancer la transcription ?" data-confirm="Votre correction manuelle sera conservée, seul le texte brut sera remplacé." data-confirm-button="Relancer" data-confirm-tone="warning" @endif>
                                        @csrf
                                        <button class="btn-ghost btn-sm">
                                            {{ $audio->transcription_status === 'done' ? 'Retranscrire' : 'Lancer la transcription' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <textarea form="testimony-form" name="transcriptions[{{ $audio->id }}]" rows="8" @disabled(! $canEdit)
                                      placeholder="{{ $audio->transcription_status === 'done' ? '' : 'Pas encore de transcription. Vous pouvez la saisir à la main.' }}"
                                      class="input leading-relaxed">{{ $audio->bestTranscription() }}</textarea>
                            @if ($audio->isEdited())
                                <details class="text-xs text-gray-500">
                                    <summary class="cursor-pointer font-medium text-gray-600 hover:text-gray-900">Voir le texte brut de Whisper</summary>
                                    <p class="mt-2 whitespace-pre-line rounded-lg bg-gray-50 p-3">{{ $audio->transcription_raw }}</p>
                                </details>
                            @endif
                        @else
                            <div class="alert-info">Transcription en cours… rechargez la page dans un instant.</div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="card card-body text-sm text-gray-500">
                    Témoignage écrit (aucun vocal).
                </div>
            @endforelse

            @if ($missingAudios > 0)
                <div class="alert-warning">
                    {{ $missingAudios }} vocal(aux) de ce témoignage n'étai(en)t pas dans l'export WhatsApp. S'il est retrouvé sur un téléphone, ajoutez-le ci-dessous.
                </div>
            @endif

            @if ($canEdit)
                <form method="POST" action="{{ route('testimonies.audios.store', [$department, $testimony]) }}" enctype="multipart/form-data"
                      class="flex flex-wrap items-center gap-3 rounded-xl border border-dashed border-gray-300 bg-white p-4" x-data="{ name: '' }">
                    @csrf
                    <label class="min-w-[200px] flex-1 cursor-pointer text-sm">
                        <span class="font-medium text-gray-900">Ajouter un audio</span>
                        <span class="block text-xs text-gray-500" x-text="name || 'opus, ogg, m4a, mp3, wav…'"></span>
                        <input type="file" name="audio" required accept=".opus,.ogg,.oga,.m4a,.mp3,.aac,.wav,.amr,.weba" class="hidden" @change="name = $event.target.files[0]?.name">
                    </label>
                    <button class="btn-secondary">Envoyer</button>
                </form>
            @endif

            @if ($testimony->messages->isNotEmpty())
                <details class="card">
                    <summary class="card-title cursor-pointer px-5 py-4">Messages WhatsApp d'origine ({{ $testimony->messages->count() }})</summary>
                    <div class="divide-y divide-gray-100 border-t border-gray-100">
                        @foreach ($testimony->messages as $message)
                            <div class="px-5 py-3 text-sm">
                                <p class="text-xs text-gray-500"><strong class="font-medium text-gray-800">{{ $message->sender }}</strong> · {{ $message->sent_at->format('d/m/Y H:i') }} · {{ $message->type }}</p>
                                @if ($message->body)<p class="mt-1 whitespace-pre-line text-gray-700">{{ $message->body }}</p>@endif
                                @if ($message->media_filename)<p class="mt-1 text-xs text-gray-400">Pièce jointe : {{ $message->media_filename }} {{ $message->media_path ? '' : '(absent de l\'export)' }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>

        {{-- Informations --}}
        <div class="space-y-6 xl:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Informations</h2></div>
                <div class="card-body space-y-4">
                    <fieldset @disabled(! $canEdit) class="space-y-4">
                        <div>
                            <label class="label" for="t-witness">Témoin</label>
                            <input id="t-witness" form="testimony-form" type="text" name="witness_name" value="{{ old('witness_name', $testimony->witness_name) }}" class="input">
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label" for="t-received">Reçu le</label>
                                <input id="t-received" form="testimony-form" type="datetime-local" name="received_at" value="{{ old('received_at', $testimony->received_at->format('Y-m-d\TH:i')) }}" required class="input">
                            </div>
                            <div>
                                <label class="label" for="t-posted">Posté par</label>
                                <input id="t-posted" form="testimony-form" type="text" name="posted_by" value="{{ old('posted_by', $testimony->posted_by) }}" class="input">
                            </div>
                        </div>
                        <div>
                            <label class="label" for="t-category">Catégorie</label>
                            <select id="t-category" form="testimony-form" name="testimony_category_id" class="input">
                                <option value="">Sans catégorie</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('testimony_category_id', $testimony->testimony_category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="t-content">Contenu écrit</label>
                            <textarea id="t-content" form="testimony-form" name="content" rows="8" class="input leading-relaxed">{{ old('content', $testimony->content) }}</textarea>
                        </div>
                        <div>
                            <label class="label" for="t-notes">Notes internes</label>
                            <textarea id="t-notes" form="testimony-form" name="notes" rows="3" class="input">{{ old('notes', $testimony->notes) }}</textarea>
                        </div>
                    </fieldset>
                </div>
                @if ($canEdit)
                    <div class="card-footer flex justify-end">
                        <button form="testimony-form" class="btn-primary">Enregistrer</button>
                    </div>
                @endif
            </div>

            <div class="card card-body">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Source</dt><dd class="text-right text-gray-900">{{ $testimony->source === 'whatsapp' ? 'Import WhatsApp' : 'Saisie manuelle' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Créé par</dt><dd class="text-right text-gray-900">{{ $testimony->creator?->full_name ?? '—' }} le {{ $testimony->created_at->format('d/m/Y') }}</dd></div>
                    @if ($testimony->validated_at)
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Validé par</dt><dd class="text-right text-gray-900">{{ $testimony->validator?->full_name ?? '—' }} le {{ $testimony->validated_at->format('d/m/Y') }}</dd></div>
                    @endif
                    @if ($testimony->archived_at)
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Archivé le</dt><dd class="text-right text-gray-900">{{ $testimony->archived_at->format('d/m/Y') }}</dd></div>
                    @endif
                </dl>
            </div>

            @if ($canManage)
                <form method="POST" action="{{ route('testimonies.destroy', [$department, $testimony]) }}" data-confirm-title="Supprimer ce témoignage ?" data-confirm="Ses messages WhatsApp retourneront dans le tri." data-confirm-button="Supprimer">
                    @csrf @method('DELETE')
                    <button class="btn-danger w-full">Supprimer le témoignage</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
