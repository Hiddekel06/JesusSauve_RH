<x-app-layout>
    <x-testimonies.header :department="$department" :title="$testimony->reference" :subtitle="($testimony->witness_name ?: 'Témoin non précisé').' · reçu le '.$testimony->received_at->format('d/m/Y à H:i')">
        <x-slot name="actions">
            @include('testimonies.partials.status-badge', ['status' => $testimony->status])
            @if ($canManage)
                @foreach (['validated' => ['Valider', 'bg-emerald-600 hover:bg-emerald-700 text-white'], 'archived' => ['Archiver', 'bg-slate-700 hover:bg-slate-800 text-white'], 'to_review' => ['Repasser « à vérifier »', 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50']] as $status => [$label, $classes])
                    @if ($testimony->status !== $status)
                        <form method="POST" action="{{ route('testimonies.status', [$department, $testimony]) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $status }}">
                            <button class="px-4 py-2.5 rounded-2xl text-[10px] font-black uppercase tracking-widest transition-all {{ $classes }}">{{ $label }}</button>
                        </form>
                    @endif
                @endforeach
            @endif
        </x-slot>
    </x-testimonies.header>

    @unless ($canEdit)
        <div class="mb-6 bg-slate-50 border border-slate-200 text-slate-700 px-4 py-3 rounded-2xl text-sm">
            Ce témoignage est {{ mb_strtolower($testimony->statusLabel()) }} : seul un responsable peut encore le modifier.
        </div>
    @endunless

    <form id="testimony-form" method="POST" action="{{ route('testimonies.update', [$department, $testimony]) }}">
        @csrf @method('PUT')
    </form>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6">
        <!-- Audios & transcriptions -->
        <div class="xl:col-span-3 space-y-6">
            @forelse ($testimony->audios as $audio)
                <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm">🎙️</span>
                            <div>
                                <p class="text-sm font-bold text-gray-900">Vocal {{ $loop->iteration }} @if ($audio->durationLabel()) <span class="text-gray-400 font-medium">· {{ $audio->durationLabel() }}</span> @endif</p>
                                <p class="text-[11px] text-gray-500">{{ $audio->original_name }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @php
                                $tClasses = ['done' => 'bg-emerald-50 text-emerald-700', 'failed' => 'bg-red-50 text-red-700', 'processing' => 'bg-sky-50 text-sky-700', 'pending' => 'bg-gray-50 text-gray-600', 'disabled' => 'bg-gray-50 text-gray-500'][$audio->transcription_status] ?? 'bg-gray-50 text-gray-600';
                            @endphp
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $tClasses }}">{{ $audio->statusLabel() }}</span>
                            <a href="{{ route('testimonies.audios.stream', [$department, $audio, 'download' => 1]) }}" class="text-[10px] font-black uppercase tracking-widest text-gray-500 hover:text-emerald-700">Télécharger</a>
                        </div>
                    </div>

                    <audio controls preload="metadata" class="w-full" src="{{ route('testimonies.audios.stream', [$department, $audio]) }}"></audio>

                    @if ($audio->transcription_status === 'failed')
                        <div class="text-xs bg-red-50 border border-red-100 text-red-700 rounded-2xl p-3 break-words">{{ \Illuminate\Support\Str::limit($audio->transcription_error, 400) }}</div>
                    @endif

                    @if (in_array($audio->transcription_status, ['done', 'failed', 'disabled', 'pending']))
                        <div class="flex items-center justify-between">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">
                                Transcription
                                @if ($audio->isEdited()) <span class="normal-case tracking-normal font-bold text-emerald-600">· corrigée à la main</span> @endif
                                @if ($audio->transcription_model) <span class="normal-case tracking-normal font-medium">· Whisper {{ $audio->transcription_model }}</span> @endif
                            </label>
                            @if ($audio->transcription_status !== 'processing')
                                <form method="POST" action="{{ route('testimonies.audios.transcribe', [$department, $audio]) }}" onsubmit="return {{ $audio->isEdited() ? "confirm('Relancer Whisper ? Votre correction manuelle sera conservée, seul le texte brut sera remplacé.')" : 'true' }}">
                                    @csrf
                                    <button class="text-[10px] font-black uppercase tracking-widest text-indigo-600 hover:text-indigo-800">
                                        {{ $audio->transcription_status === 'done' ? 'Retranscrire' : 'Lancer la transcription' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                        <textarea form="testimony-form" name="transcriptions[{{ $audio->id }}]" rows="8" @disabled(! $canEdit)
                                  placeholder="{{ $audio->transcription_status === 'done' ? '' : 'Pas encore de transcription. Vous pouvez la saisir à la main.' }}"
                                  class="w-full px-5 py-4 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-emerald-500 outline-none bg-gray-50/50 text-sm leading-relaxed disabled:opacity-70">{{ $audio->bestTranscription() }}</textarea>
                        @if ($audio->isEdited())
                            <details class="text-xs text-gray-500">
                                <summary class="cursor-pointer font-bold">Voir le texte brut de Whisper</summary>
                                <p class="mt-2 whitespace-pre-line bg-gray-50 rounded-2xl p-3">{{ $audio->transcription_raw }}</p>
                            </details>
                        @endif
                    @else
                        <p class="text-sm text-sky-700 bg-sky-50 rounded-2xl p-4">Transcription en cours… rechargez la page dans un instant.</p>
                    @endif
                </div>
            @empty
                <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm text-sm text-gray-500">
                    Témoignage écrit (aucun vocal).
                </div>
            @endforelse

            @if ($missingAudios > 0)
                <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-3xl p-5 text-sm">
                    {{ $missingAudios }} vocal(aux) de ce témoignage n'étai(en)t pas dans l'export WhatsApp. S'il est retrouvé sur un téléphone, ajoutez-le ci-dessous.
                </div>
            @endif

            @if ($canEdit)
                <form method="POST" action="{{ route('testimonies.audios.store', [$department, $testimony]) }}" enctype="multipart/form-data"
                      class="bg-white border border-dashed border-gray-200 rounded-3xl p-5 flex flex-wrap items-center gap-3" x-data="{ name: '' }">
                    @csrf
                    <label class="flex-1 min-w-[200px] text-xs text-gray-600 cursor-pointer">
                        <span class="font-bold text-gray-800">Ajouter un audio</span>
                        <span class="block text-gray-500" x-text="name || 'opus, ogg, m4a, mp3, wav…'"></span>
                        <input type="file" name="audio" required accept=".opus,.ogg,.oga,.m4a,.mp3,.aac,.wav,.amr,.weba" class="hidden" @change="name = $event.target.files[0]?.name">
                    </label>
                    <button class="px-4 py-2 bg-gray-900 text-white rounded-2xl text-[10px] font-black uppercase tracking-widest">Envoyer</button>
                </form>
            @endif

            @if ($testimony->messages->isNotEmpty())
                <details class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
                    <summary class="font-bold text-gray-900 cursor-pointer">Messages WhatsApp d'origine ({{ $testimony->messages->count() }})</summary>
                    <div class="mt-4 divide-y divide-gray-50">
                        @foreach ($testimony->messages as $message)
                            <div class="py-3 text-sm">
                                <p class="text-[11px] text-gray-500"><strong class="text-gray-800">{{ $message->sender }}</strong> · {{ $message->sent_at->format('d/m/Y H:i') }} · {{ $message->type }}</p>
                                @if ($message->body)<p class="text-gray-700 whitespace-pre-line mt-1">{{ $message->body }}</p>@endif
                                @if ($message->media_filename)<p class="text-[11px] text-gray-400 mt-1">📎 {{ $message->media_filename }} {{ $message->media_path ? '' : '(absent de l\'export)' }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>

        <!-- Informations -->
        <div class="xl:col-span-2 space-y-6">
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm space-y-5">
                <h2 class="font-bold text-gray-900">Informations</h2>
                <fieldset @disabled(! $canEdit) class="space-y-4 disabled:opacity-70">
                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Témoin</label>
                        <input form="testimony-form" type="text" name="witness_name" value="{{ old('witness_name', $testimony->witness_name) }}" class="w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Reçu le</label>
                            <input form="testimony-form" type="datetime-local" name="received_at" value="{{ old('received_at', $testimony->received_at->format('Y-m-d\TH:i')) }}" required class="w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Posté par</label>
                            <input form="testimony-form" type="text" name="posted_by" value="{{ old('posted_by', $testimony->posted_by) }}" class="w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Catégorie</label>
                        <select form="testimony-form" name="testimony_category_id" class="w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                            <option value="">Sans catégorie</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('testimony_category_id', $testimony->testimony_category_id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Contenu écrit</label>
                        <textarea form="testimony-form" name="content" rows="8" class="w-full px-4 py-3 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm leading-relaxed focus:ring-2 focus:ring-emerald-500 outline-none">{{ old('content', $testimony->content) }}</textarea>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Notes internes</label>
                        <textarea form="testimony-form" name="notes" rows="3" class="w-full px-4 py-3 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">{{ old('notes', $testimony->notes) }}</textarea>
                    </div>
                </fieldset>
                @if ($canEdit)
                    <button form="testimony-form" class="w-full px-6 py-3 bg-gray-900 text-white rounded-2xl text-xs font-black shadow-xl hover:bg-gray-800 uppercase tracking-widest">Enregistrer</button>
                @endif
            </div>

            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm text-xs text-gray-600 space-y-2">
                <p><span class="text-gray-400">Source :</span> {{ $testimony->source === 'whatsapp' ? 'Import WhatsApp' : 'Saisie manuelle' }}</p>
                <p><span class="text-gray-400">Créé par :</span> {{ $testimony->creator?->full_name ?? '—' }} le {{ $testimony->created_at->format('d/m/Y') }}</p>
                @if ($testimony->validated_at)
                    <p><span class="text-gray-400">Validé par :</span> {{ $testimony->validator?->full_name ?? '—' }} le {{ $testimony->validated_at->format('d/m/Y') }}</p>
                @endif
                @if ($testimony->archived_at)
                    <p><span class="text-gray-400">Archivé le :</span> {{ $testimony->archived_at->format('d/m/Y') }}</p>
                @endif
            </div>

            @if ($canManage)
                <form method="POST" action="{{ route('testimonies.destroy', [$department, $testimony]) }}" onsubmit="return confirm('Supprimer ce témoignage ? Ses messages WhatsApp retourneront dans le tri.')">
                    @csrf @method('DELETE')
                    <button class="w-full px-6 py-3 bg-white border border-red-100 text-red-600 rounded-2xl text-[10px] font-black hover:bg-red-50 uppercase tracking-widest">Supprimer le témoignage</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
