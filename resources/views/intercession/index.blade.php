<x-app-layout>
    <div x-data="{ showWordModal: false }" class="space-y-8">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4 text-left">
                <a href="{{ route('sites.show', $department->site_id) }}" class="w-12 h-12 bg-white border border-emerald-100 rounded-2xl flex items-center justify-center shadow-sm hover:bg-gray-50 transition-all">
                    <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7 7-7"/></svg>
                </a>
                <div class="text-left">
                    <h1 class="text-2xl font-bold text-gray-900">{{ $department->name }}</h1>
                    <p class="text-sm text-gray-500 uppercase font-black tracking-widest">Module Intercession : Visions & Songes</p>
                </div>
            </div>
            <button @click="showWordModal = true" class="px-6 py-2.5 bg-gray-900 text-white rounded-2xl text-xs font-black shadow-xl hover:bg-gray-800 transition-all flex items-center gap-2 uppercase tracking-widest">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Renseigner une parole
            </button>
        </div>

        @if (session('status') === 'word-added')
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-2xl relative text-sm font-medium">
                La parole a été enregistrée avec succès.
            </div>
        @endif

        <!-- Words Timeline/Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($words as $word)
            <div class="bg-white p-8 border border-gray-100 shadow-sm rounded-3xl flex flex-col justify-between group hover:shadow-md transition-all">
                <div>
                    <div class="flex items-center justify-between mb-6">
                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest {{ $word->type === 'vision' ? 'bg-indigo-100 text-indigo-700 border border-indigo-200' : 'bg-amber-100 text-amber-700 border border-amber-200' }}">
                            {{ $word->type }}
                        </span>
                        <span class="text-[10px] font-black text-gray-400 uppercase tracking-tighter">{{ $word->received_at->format('d/m/Y') }}</span>
                    </div>
                    <p class="text-gray-700 leading-relaxed italic text-sm">"{{ $word->content }}"</p>
                </div>
                
                <div class="mt-8 pt-6 border-t border-gray-50 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-[10px] font-black text-gray-500 uppercase">
                        {{ substr($word->user->first_name, 0, 1) }}{{ substr($word->user->last_name, 0, 1) }}
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-900 leading-none">{{ $word->user->full_name }}</p>
                        <p class="text-[9px] text-gray-400 uppercase font-black mt-1">Reçu par</p>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-span-full py-20 text-center bg-gray-50 rounded-[2.5rem] border-2 border-dashed border-gray-100 text-gray-400 font-medium">
                Aucune parole renseignée pour le moment.
            </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $words->links() }}
        </div>

        <!-- Create Word Modal -->
        <div x-show="showWordModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showWordModal" @click="showWordModal = false" class="fixed inset-0 transition-opacity bg-black/50 backdrop-blur-sm"></div>

                <div x-show="showWordModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" class="inline-block w-full max-w-lg p-10 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-[2.5rem]">
                    <div class="flex items-center justify-between mb-8">
                        <h3 class="text-xl font-black text-gray-900 uppercase tracking-tight">Nouvelle parole reçue</h3>
                        <button @click="showWordModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <form action="{{ route('intercession.store', $department) }}" method="POST" class="space-y-6 text-left">
                        @csrf
                        <div class="space-y-6">
                            <div class="space-y-2">
                                <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Type de révélation</label>
                                <div class="grid grid-cols-2 gap-4">
                                    <label class="relative flex items-center justify-center p-4 border border-gray-100 rounded-2xl cursor-pointer hover:bg-gray-50 transition-all has-[:checked]:bg-indigo-50 has-[:checked]:border-indigo-200 group">
                                        <input type="radio" name="type" value="vision" required class="hidden">
                                        <span class="text-xs font-black uppercase tracking-widest text-gray-500 group-has-[:checked]:text-indigo-700">Vision</span>
                                    </label>
                                    <label class="relative flex items-center justify-center p-4 border border-gray-100 rounded-2xl cursor-pointer hover:bg-gray-50 transition-all has-[:checked]:bg-amber-50 has-[:checked]:border-amber-200 group">
                                        <input type="radio" name="type" value="songe" required class="hidden">
                                        <span class="text-xs font-black uppercase tracking-widest text-gray-500 group-has-[:checked]:text-amber-700">Songe</span>
                                    </label>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label for="received_at" class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Date de réception</label>
                                <input type="date" name="received_at" id="received_at" required value="{{ date('Y-m-d') }}" class="w-full px-5 py-3 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-emerald-500 outline-none transition-all bg-gray-50/50">
                            </div>

                            <div class="space-y-2">
                                <label for="content" class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Contenu de la parole</label>
                                <textarea name="content" id="content" rows="4" required placeholder="Décrivez ce que vous avez vu ou entendu..." class="w-full px-5 py-3 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-emerald-500 outline-none transition-all bg-gray-50/50 text-sm"></textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-4 pt-8 border-t border-gray-50">
                            <button type="button" @click="showWordModal = false" class="text-xs font-black text-gray-400 uppercase tracking-widest">Annuler</button>
                            <button type="submit" class="px-8 py-3 bg-gray-900 text-white rounded-2xl text-xs font-black shadow-xl hover:bg-gray-800 transition-all uppercase tracking-widest">
                                Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
