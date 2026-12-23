<x-app-layout title="Aperçu de l'import">
    <x-page-header title="Aperçu de l'importation"
                   subtitle="Vérifiez les données avant de les enregistrer."
                   :back="route('members.index')" back-label="Annuler l'importation" />

    @php
        $ready = collect($data)->where('status', 'ready')->count();
        $statusBadges = [
            'ready' => ['badge-brand', 'Prêt'],
            'missing_site' => ['badge-red', 'Site inconnu'],
            'duplicate' => ['badge-amber', 'Déjà inscrit'],
            'invalid_email' => ['badge-red', 'Email invalide'],
        ];
    @endphp

    @if($ready)
        <form action="{{ route('members.import-store') }}" method="POST" class="card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-end">
            @csrf
            <div class="flex-1">
                <label class="label" for="import-password">Mot de passe provisoire des comptes importés</label>
                <input id="import-password" type="text" name="password" required minlength="8" autocomplete="off" class="input sm:max-w-xs" placeholder="Au moins 8 caractères">
                <p class="hint">Communiquez-le aux membres : chacun devra choisir son propre mot de passe à sa première connexion.</p>
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                Importer {{ $ready }} membre(s)
            </button>
        </form>
    @endif

    <div class="alert-info mb-6">
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
        <p>
            <strong class="font-medium text-gray-900">{{ $ready }} membre(s) prêt(s)</strong> sur {{ count($data) }} seront importés.
            Les autres lignes sont ignorées : « Site inconnu » (le nom du site doit correspondre exactement à celui enregistré, ex. « Maison Mére »),
            « Déjà inscrit » (adresse email déjà utilisée, ou en double dans le fichier) et « Email invalide ».
        </p>
    </div>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Statut</th>
                        <th>Membre</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Site détecté</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($data as $row)
                    <tr>
                        <td>
                            @php [$badgeClass, $badgeLabel] = $statusBadges[$row['status']] ?? ['badge-gray', $row['status']]; @endphp
                            <span class="{{ $badgeClass }}">{{ $badgeLabel }}</span>
                        </td>
                        <td>
                            <p class="font-medium text-gray-900">{{ $row['first_name'] }} {{ $row['last_name'] }}</p>
                            <p class="text-xs text-gray-500">{{ $row['gender'] === 'F' ? 'Femme' : 'Homme' }}</p>
                        </td>
                        <td>
                            <span class="{{ $row['email'] ? 'text-gray-900' : 'italic text-gray-400' }}">{{ $row['email'] ?? 'Non fourni' }}</span>
                        </td>
                        <td>{{ $row['phone'] ?? '—' }}</td>
                        <td>
                            <p class="{{ $row['site_found'] ? 'text-gray-900' : 'text-red-600' }}">{{ $row['site_name'] ?? 'Non spécifié' }}</p>
                            @if(!$row['site_found'])
                                <p class="text-xs text-red-500">Ce site n'existe pas dans le système</p>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
