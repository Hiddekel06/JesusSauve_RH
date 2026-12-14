<x-app-layout>
    <div x-data="triage()" class="pb-28">
        <x-testimonies.header :department="$department" title="Tri des messages" subtitle="Rien ne devient témoignage sans décision humaine" />

        @if (session('created'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl text-sm font-medium flex flex-wrap items-center justify-between gap-2">
                <span>Témoignage <strong>{{ session('created.reference') }}</strong> créé.</span>
                <a href="{{ session('created.url') }}" class="text-xs font-black uppercase tracking-widest text-emerald-700 underline">Ouvrir la fiche</a>
            </div>
        @endif

        <!-- Filtres -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-6">
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Http\Controllers\Testimonies\TriageController::VIEWS as $key => $label)
                    <a href="{{ route('testimonies.triage.index', [$department, 'vue' => $key]) }}"
                       class="px-4 py-2 rounded-xl text-xs font-bold border transition-all {{ $view === $key ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-600 border-gray-100 hover:border-emerald-200' }}">
                        {{ $label }} <span class="ml-1 opacity-70">{{ (int) $counts->{$key} }}</span>
                    </a>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="vue" value="{{ $view }}">
                    <select name="expediteur" onchange="this.form.submit()" class="text-xs border border-gray-100 rounded-xl bg-white focus:ring-2 focus:ring-emerald-500 py-2">
                        <option value="">Tous les expéditeurs</option>
                        @foreach ($senders as $sender)
                            <option value="{{ $sender }}" @selected(request('expediteur') === $sender)>{{ $sender }}</option>
                        @endforeach
                    </select>
                </form>
                @if ($view !== 'ignores' && ($counts->tous - $counts->candidats) > 0)
                    <form method="POST" action="{{ route('testimonies.triage.ignore-rest', $department) }}"
                          onsubmit="return confirm('Ignorer les {{ $counts->tous - $counts->candidats }} messages non suggérés (Amen, salutations, annonces de réunion...) ? Ils resteront consultables dans « Ignorés ».')">
                        @csrf
                        <button class="px-4 py-2 rounded-xl text-xs font-bold bg-white border border-gray-100 text-gray-600 hover:bg-gray-50">
                            Ignorer les {{ $counts->tous - $counts->candidats }} non suggérés
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if ($view === 'candidats')
            <p class="text-xs text-gray-500 mb-4">
                Suggestions automatiques : annonces (« Azilar témoignage ») avec les messages qui suivent, vocaux, textes longs et textes contenant un mot-clé.
                Les autres messages sont dans « Tous les messages à trier ».
            </p>
        @endif

        <!-- Blocs -->
        <div class="space-y-4">
            @forelse ($blocks as $index => $block)
                @php $ids = collect($block['messages'])->pluck('id')->all(); @endphp
                <div class="bg-white border rounded-3xl shadow-sm overflow-hidden transition-all"
                     :class="isBlockSelected(@js($ids)) ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-gray-100'">
                    @if ($block['group'])
                        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 bg-indigo-50/60 border-b border-indigo-100">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="px-2 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-black uppercase tracking-wider">Annonce</span>
                                <span class="text-indigo-900">Témoin suggéré : <strong>{{ $block['witness'] ?: 'non précisé' }}</strong></span>
                            </div>
                            @if ($view !== 'ignores')
                                <button type="button" @click="quickCreate(@js($ids), @js($block['witness']))" class="text-[10px] font-black uppercase tracking-widest text-indigo-700 hover:text-indigo-900">
                                    Créer le témoignage →
                                </button>
                            @endif
                        </div>
                    @endif

                    <div class="divide-y divide-gray-50">
                        @foreach ($block['messages'] as $message)
                            <label class="flex gap-4 px-5 py-4 cursor-pointer hover:bg-emerald-50/30 transition-all">
                                <input type="checkbox" value="{{ $message->id }}" x-model.number="selected"
                                       @change="rememberWitness(@js($block['witness']))"
                                       class="mt-1 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                <div class="flex-1 min-w-0 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                        <span class="font-bold text-gray-900">{{ $message->sender ?? 'Système' }}</span>
                                        <span class="text-gray-400">{{ $message->sent_at->format('d/m/Y H:i') }}</span>
                                        @if ($message->reasonLabel())
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-bold">{{ $message->reasonLabel() }}</span>
                                        @endif
                                    </div>

                                    @if ($message->type === 'audio')
                                        @if ($message->media_path)
                                            <audio controls preload="none" class="w-full max-w-md h-10" src="{{ route('testimonies.messages.media', [$department, $message]) }}"></audio>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-xs text-red-600 bg-red-50 px-2 py-1 rounded-lg">🎙️ Vocal manquant dans l'export ({{ $message->media_filename ?? 'fichier inconnu' }})</span>
                                        @endif
                                    @elseif ($message->type === 'image' && $message->media_path)
                                        <a href="{{ route('testimonies.messages.media', [$department, $message]) }}" target="_blank" @click.stop>
                                            <img src="{{ route('testimonies.messages.media', [$department, $message]) }}" loading="lazy" class="max-h-40 rounded-xl border border-gray-100" alt="Image">
                                        </a>
                                    @elseif (in_array($message->type, ['image', 'video', 'document', 'sticker', 'media']))
                                        <span class="inline-flex text-xs text-gray-500 bg-gray-50 px-2 py-1 rounded-lg">
                                            📎 {{ ucfirst($message->type) }} {{ $message->media_path ? '' : '(absent de l\'export)' }} {{ $message->media_filename }}
                                        </span>
                                        @if ($message->media_path)
                                            <a href="{{ route('testimonies.messages.media', [$department, $message]) }}" target="_blank" class="text-xs text-emerald-700 underline" @click.stop>ouvrir</a>
                                        @endif
                                    @endif

                                    @if ($message->body)
                                        <p class="text-sm text-gray-700 whitespace-pre-line break-words">{{ $message->body }}</p>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="py-20 text-center bg-gray-50 rounded-[2.5rem] border-2 border-dashed border-gray-100">
                    <p class="text-gray-500 font-medium">
                        @if ($view === 'candidats') Aucune suggestion à trier. 🙌 @elseif ($view === 'tous') Tout est trié. @else Aucun message ignoré. @endif
                    </p>
                    @if ($view !== 'ignores')
                        <a href="{{ route('testimonies.imports.index', $department) }}" class="inline-block mt-4 text-xs font-black uppercase tracking-widest text-emerald-700">Importer un export WhatsApp →</a>
                    @endif
                </div>
            @endforelse
        </div>

        <div class="mt-8">{{ $messages->links() }}</div>

        <!-- Barre d'actions -->
        <div x-show="selected.length" x-cloak x-transition
             class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-[calc(100%-2rem)] max-w-2xl bg-gray-900 text-white rounded-3xl shadow-2xl px-5 py-4 flex flex-wrap items-center justify-between gap-3">
            <span class="text-sm font-bold"><span x-text="selected.length"></span> message(s) sélectionné(s)</span>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="selected = []" class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400 hover:text-white">Annuler</button>
                @if ($view === 'ignores')
                    <form method="POST" action="{{ route('testimonies.triage.restore', $department) }}">
                        @csrf
                        <template x-for="id in selected" :key="id"><input type="hidden" name="message_ids[]" :value="id"></template>
                        <button class="px-4 py-2 bg-white/10 hover:bg-white/20 rounded-2xl text-[10px] font-black uppercase tracking-widest">Remettre dans le tri</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('testimonies.triage.ignore', $department) }}">
                        @csrf
                        <template x-for="id in selected" :key="id"><input type="hidden" name="message_ids[]" :value="id"></template>
                        <button class="px-4 py-2 bg-white/10 hover:bg-white/20 rounded-2xl text-[10px] font-black uppercase tracking-widest">Ignorer</button>
                    </form>
                    <button type="button" @click="openModal = true" class="px-4 py-2 bg-emerald-500 hover:bg-emerald-400 rounded-2xl text-[10px] font-black uppercase tracking-widest">Créer un témoignage</button>
                @endif
            </div>
        </div>

        <!-- Modale de création -->
        <div x-show="openModal" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="openModal = false"></div>
            <div x-show="openModal" x-transition class="relative w-full max-w-lg bg-white rounded-[2.5rem] shadow-2xl p-8">
                <h3 class="text-xl font-black text-gray-900 uppercase tracking-tight">Nouveau témoignage</h3>
                <p class="text-xs text-gray-500 mt-1 mb-6">À partir de <span x-text="selected.length"></span> message(s). Il sera créé avec le statut « À vérifier » et les vocaux seront transcrits automatiquement.</p>

                <form method="POST" action="{{ route('testimonies.triage.create', $department) }}" class="space-y-5">
                    @csrf
                    <template x-for="id in selected" :key="id"><input type="hidden" name="message_ids[]" :value="id"></template>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Témoin (personne qui témoigne)</label>
                        <input type="text" name="witness_name" x-model="witness" placeholder="Ex. Azilar, sœur Marie…" class="w-full px-5 py-3 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-emerald-500 outline-none bg-gray-50/50 text-sm">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Catégorie</label>
                        <select name="testimony_category_id" class="w-full px-5 py-3 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-emerald-500 outline-none bg-gray-50/50 text-sm">
                            <option value="">À définir plus tard</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-50">
                        <button type="button" @click="openModal = false" class="text-xs font-black text-gray-400 uppercase tracking-widest">Annuler</button>
                        <button class="px-8 py-3 bg-gray-900 text-white rounded-2xl text-xs font-black shadow-xl hover:bg-gray-800 uppercase tracking-widest">Créer</button>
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
