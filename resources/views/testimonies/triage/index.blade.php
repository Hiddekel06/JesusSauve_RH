<x-app-layout title="Tri des messages">
    <div x-data="triage()" class="pb-28">
        <x-testimonies.header :department="$department" title="Tri des messages" subtitle="Rien ne devient témoignage sans décision humaine" />

        @if (session('created'))
            <div class="alert-success mb-6 flex-wrap items-center justify-between">
                <span>Témoignage <strong class="font-semibold">{{ session('created.reference') }}</strong> créé.</span>
                <a href="{{ session('created.url') }}" class="link text-sm">Ouvrir la fiche</a>
            </div>
        @endif

        {{-- Filtres --}}
        <div class="mb-6 flex flex-col justify-between gap-3 md:flex-row md:items-center">
            <div class="inline-flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1">
                @foreach (\App\Http\Controllers\Testimonies\TriageController::VIEWS as $key => $label)
                    <a href="{{ route('testimonies.triage.index', [$department, 'vue' => $key]) }}"
                       class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors {{ $view === $key ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                        {{ $label }} <span class="ml-1 text-gray-400">{{ (int) $counts->{$key} }}</span>
                    </a>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="vue" value="{{ $view }}">
                    <select name="expediteur" onchange="this.form.submit()" class="input w-auto" aria-label="Expéditeur">
                        <option value="">Tous les expéditeurs</option>
                        @foreach ($senders as $sender)
                            <option value="{{ $sender }}" @selected(request('expediteur') === $sender)>{{ $sender }}</option>
                        @endforeach
                    </select>
                </form>
                @if ($view !== 'ignores' && ($counts->tous - $counts->candidats) > 0)
                    <form method="POST" action="{{ route('testimonies.triage.ignore-rest', $department) }}"
                          data-confirm-title="Ignorer les {{ $counts->tous - $counts->candidats }} messages non suggérés ?" data-confirm="Amen, salutations, annonces de réunion… Ils resteront consultables dans « Ignorés »." data-confirm-button="Ignorer" data-confirm-tone="warning">
                        @csrf
                        <button class="btn-secondary">
                            Ignorer les {{ $counts->tous - $counts->candidats }} non suggérés
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if ($view === 'candidats')
            <p class="mb-4 text-sm text-gray-500">
                Suggestions automatiques : annonces (« Azilar témoignage ») avec les messages qui suivent, vocaux, textes longs et textes contenant un mot-clé.
                Les autres messages sont dans « Tous les messages à trier ».
            </p>
        @endif

        {{-- Blocs --}}
        <div class="space-y-4">
            @forelse ($blocks as $index => $block)
                @php $ids = collect($block['messages'])->pluck('id')->all(); @endphp
                <div class="card overflow-hidden transition-shadow"
                     :class="isBlockSelected(@js($ids)) ? 'border-brand-400 ring-4 ring-brand-500/10' : ''">
                    @if ($block['group'])
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/70 px-5 py-3">
                            <div class="flex items-center gap-2 text-sm">
                                <span class="badge-gray">Annonce</span>
                                <span class="text-gray-600">Témoin suggéré : <strong class="font-medium text-gray-900">{{ $block['witness'] ?: 'non précisé' }}</strong></span>
                            </div>
                            @if ($view !== 'ignores')
                                <button type="button" @click="quickCreate(@js($ids), @js($block['witness']))" class="btn-secondary btn-sm">
                                    Créer le témoignage →
                                </button>
                            @endif
                        </div>
                    @endif

                    <div class="divide-y divide-gray-100">
                        @foreach ($block['messages'] as $message)
                            <label class="flex cursor-pointer gap-4 px-5 py-4 transition-colors hover:bg-gray-50/70">
                                <input type="checkbox" value="{{ $message->id }}" x-model.number="selected"
                                       @change="rememberWitness(@js($block['witness']))"
                                       class="checkbox mt-1">
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-medium text-gray-900">{{ $message->sender ?? 'Système' }}</span>
                                        <span class="text-gray-400">{{ $message->sent_at->format('d/m/Y H:i') }}</span>
                                        @if ($message->reasonLabel())
                                            <span class="badge-amber">{{ $message->reasonLabel() }}</span>
                                        @endif
                                    </div>

                                    @if ($message->type === 'audio')
                                        @if ($message->media_path)
                                            <audio controls preload="none" class="h-10 w-full max-w-md" src="{{ route('testimonies.messages.media', [$department, $message]) }}"></audio>
                                        @else
                                            <span class="badge-red">Vocal manquant dans l'export ({{ $message->media_filename ?? 'fichier inconnu' }})</span>
                                        @endif
                                    @elseif ($message->type === 'image' && $message->media_path)
                                        <a href="{{ route('testimonies.messages.media', [$department, $message]) }}" target="_blank" @click.stop>
                                            <img src="{{ route('testimonies.messages.media', [$department, $message]) }}" loading="lazy" class="max-h-40 rounded-lg border border-gray-200" alt="Image">
                                        </a>
                                    @elseif (in_array($message->type, ['image', 'video', 'document', 'sticker', 'media']))
                                        <span class="badge-gray">
                                            {{ ucfirst($message->type) }} {{ $message->media_path ? '' : '(absent de l\'export)' }} {{ $message->media_filename }}
                                        </span>
                                        @if ($message->media_path)
                                            <a href="{{ route('testimonies.messages.media', [$department, $message]) }}" target="_blank" class="link text-xs" @click.stop>ouvrir</a>
                                        @endif
                                    @endif

                                    @if ($message->body)
                                        <p class="whitespace-pre-line break-words text-sm text-gray-700">{{ $message->body }}</p>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center">
                    <p class="text-sm text-gray-500">
                        @if ($view === 'candidats') Aucune suggestion à trier. @elseif ($view === 'tous') Tout est trié. @else Aucun message ignoré. @endif
                    </p>
                    @if ($view !== 'ignores')
                        <a href="{{ route('testimonies.imports.index', $department) }}" class="btn-secondary mt-4">Importer un export WhatsApp →</a>
                    @endif
                </div>
            @endforelse
        </div>

        <div class="mt-8">{{ $messages->links() }}</div>

        {{-- Barre d'actions --}}
        <div x-show="selected.length" x-cloak x-transition
             class="fixed bottom-6 left-1/2 z-50 flex w-[calc(100%-2rem)] max-w-2xl -translate-x-1/2 flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200/80 bg-white px-5 py-3 shadow-pop">
            <span class="text-sm font-medium text-gray-900"><span x-text="selected.length"></span> message(s) sélectionné(s)</span>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="selected = []" class="btn-ghost">Annuler</button>
                @if ($view === 'ignores')
                    <form method="POST" action="{{ route('testimonies.triage.restore', $department) }}">
                        @csrf
                        <template x-for="id in selected" :key="id"><input type="hidden" name="message_ids[]" :value="id"></template>
                        <button class="btn-secondary">Remettre dans le tri</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('testimonies.triage.ignore', $department) }}">
                        @csrf
                        <template x-for="id in selected" :key="id"><input type="hidden" name="message_ids[]" :value="id"></template>
                        <button class="btn-secondary">Ignorer</button>
                    </form>
                    <button type="button" @click="openModal = true" class="btn-primary">Créer un témoignage</button>
                @endif
            </div>
        </div>

        {{-- Modale de création --}}
        <div x-show="openModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-[2px]" @click="openModal = false"></div>
            <div x-show="openModal" x-transition class="relative w-full max-w-lg rounded-2xl border border-gray-200/80 bg-white shadow-pop">
                <div class="px-6 pt-6">
                    <h3 class="text-lg font-semibold text-gray-900">Nouveau témoignage</h3>
                    <p class="mt-1 text-sm text-gray-500">À partir de <span x-text="selected.length"></span> message(s). Il sera créé avec le statut « À vérifier » et les vocaux seront transcrits automatiquement.</p>
                </div>

                <form method="POST" action="{{ route('testimonies.triage.create', $department) }}">
                    @csrf
                    <template x-for="id in selected" :key="id"><input type="hidden" name="message_ids[]" :value="id"></template>
                    <div class="space-y-4 p-6">
                        <div>
                            <label class="label" for="tri-witness">Témoin (personne qui témoigne)</label>
                            <input id="tri-witness" type="text" name="witness_name" x-model="witness" placeholder="Ex. Azilar, sœur Marie…" class="input">
                        </div>
                        <div>
                            <label class="label" for="tri-category">Catégorie</label>
                            <select id="tri-category" name="testimony_category_id" class="input">
                                <option value="">À définir plus tard</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 border-t border-gray-100 px-6 py-4">
                        <button type="button" @click="openModal = false" class="btn-ghost">Annuler</button>
                        <button class="btn-primary">Créer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function triage() {
                return {
                    selected: [],
                    witness: '',
                    openModal: false,
                    isBlockSelected(ids) {
                        return ids.some(id => this.selected.includes(id));
                    },
                    rememberWitness(name) {
                        if (name && !this.witness) this.witness = name;
                        if (!this.selected.length) this.witness = '';
                    },
                    quickCreate(ids, name) {
                        this.selected = ids;
                        this.witness = name || '';
                        this.openModal = true;
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
