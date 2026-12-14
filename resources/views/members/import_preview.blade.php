<x-app-layout title="Aperçu de l'import">
    <x-page-header title="Aperçu de l'importation"
                   subtitle="Vérifiez les données avant de les enregistrer."
                   :back="route('members.index')" back-label="Annuler l'importation">
        <x-slot name="actions">
            <form action="{{ route('members.import-store') }}" method="POST">
                @csrf
                <button type="submit" class="btn-primary">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    Confirmer l'importation
                </button>
            </form>
        </x-slot>
    </x-page-header>

    @php $ready = collect($data)->where('status', 'ready')->count(); @endphp

    <div class="alert-info mb-6">
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
        <p>
            <strong class="font-medium text-gray-900">{{ $ready }} membre(s) prêt(s)</strong> sur {{ count($data) }} seront importés.
            Les lignes « Site inconnu » sont ignorées : le nom du site dans le fichier doit correspondre exactement à celui enregistré (ex. « Maison Mére »).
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
                            @if($row['status'] === 'ready')
                                <span class="badge-brand">Prêt</span>
                            @else
                                <span class="badge-red">Site inconnu</span>
                            @endif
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
