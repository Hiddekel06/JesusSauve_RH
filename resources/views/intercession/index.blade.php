<x-app-layout :title="'Intercession · '.$department->name">
    <div x-data="{ showWordModal: false }">
        <x-page-header :title="$department->name" subtitle="Intercession · visions et songes reçus"
                       :back="route('sites.show', $department->site_id)" back-label="Retour au site">
            <x-slot name="actions">
                <button type="button" @click="showWordModal = true" class="btn-primary">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Renseigner une parole
                </button>
            </x-slot>
        </x-page-header>

        <x-flash :messages="['word-added' => 'La parole a été enregistrée avec succès.']" />

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse($words as $word)
            <article class="card flex flex-col p-5">
                <div class="flex items-center justify-between">
                    <span class="{{ $word->type === 'vision' ? 'badge-blue' : 'badge-amber' }}">{{ ucfirst($word->type) }}</span>
                    <time class="text-xs text-gray-500">{{ $word->received_at->format('d/m/Y') }}</time>
                </div>
                <p class="mt-4 flex-1 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $word->content }}</p>
                <div class="mt-5 flex items-center gap-3 border-t border-gray-100 pt-4">
                    <span class="avatar avatar-sm">{{ $word->user->initials() }}</span>
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ $word->user->full_name }}</p>
                        <p class="text-xs text-gray-500">Reçu par</p>
                    </div>
                </div>
            </article>
            @empty
            <div class="card col-span-full border-dashed p-12 text-center text-sm text-gray-500">
                Aucune parole renseignée pour le moment.
            </div>
            @endforelse
        </div>

        <div class="mt-6">
            {{ $words->links() }}
        </div>

        {{-- Nouvelle parole --}}
        <div x-show="showWordModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
            <div class="flex min-h-screen items-end justify-center px-4 pb-6 pt-10 sm:items-center">
                <div x-show="showWordModal" x-transition.opacity @click="showWordModal = false" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[2px]"></div>

                <div x-show="showWordModal" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200/80 bg-white text-left shadow-pop">
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Nouvelle parole reçue</h3>
                        <button type="button" @click="showWordModal = false" class="btn-ghost btn-icon" aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <form action="{{ route('intercession.store', $department) }}" method="POST">
                        @csrf
                        <div class="space-y-5 px-6 py-5">
                            <div>
                                <span class="label">Type de révélation</span>
                                <div class="grid grid-cols-2 gap-3">
                                    <label class="flex cursor-pointer items-center justify-center rounded-lg border border-gray-200 px-4 py-3 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50 has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-800">
                                        <input type="radio" name="type" value="vision" required class="sr-only">
                                        Vision
                                    </label>
                                    <label class="flex cursor-pointer items-center justify-center rounded-lg border border-gray-200 px-4 py-3 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50 has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-800">
                                        <input type="radio" name="type" value="songe" required class="sr-only">
                                        Songe
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label for="received_at" class="label">Date de réception</label>
                                <input type="date" name="received_at" id="received_at" required value="{{ date('Y-m-d') }}" class="input">
                            </div>

                            <div>
                                <label for="content" class="label">Contenu de la parole</label>
                                <textarea name="content" id="content" rows="5" required placeholder="Décrivez ce que vous avez vu ou entendu…" class="input"></textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                            <button type="button" @click="showWordModal = false" class="btn-ghost">Annuler</button>
                            <button type="submit" class="btn-primary">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
