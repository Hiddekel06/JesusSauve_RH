<section class="space-y-5">
    <header>
        <h2 class="text-base font-semibold text-gray-900">Supprimer le compte</h2>
        <p class="mt-1 text-sm text-gray-500">La suppression est définitive : toutes les données liées à votre compte seront effacées.</p>
    </header>

    <button type="button" class="btn-danger"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Supprimer mon compte</button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-base font-semibold text-gray-900">Voulez-vous vraiment supprimer votre compte ?</h2>
            <p class="mt-1 text-sm text-gray-500">Cette action est définitive. Saisissez votre mot de passe pour confirmer.</p>

            <div class="mt-5">
                <x-input-label for="password" value="Mot de passe" class="sr-only" />
                <x-text-input id="password" name="password" type="password" class="sm:w-3/4" placeholder="Mot de passe" />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <x-secondary-button x-on:click="$dispatch('close')">Annuler</x-secondary-button>
                <x-danger-button>Supprimer le compte</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
