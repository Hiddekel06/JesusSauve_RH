<x-app-layout>
    <div class="space-y-8">
        <!-- Breadcrumbs -->
        <a href="{{ route('members.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-600 hover:text-emerald-700 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7 7-7"/></svg>
            Annuler l'importation
        </a>

        <div class="bg-white p-8 rounded-3xl border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Prévisualisation de l'importation</h1>
                    <p class="text-sm text-gray-500 mt-1">Vérifiez les données avant l'insertion finale en base de données.</p>
                </div>
                <form action="{{ route('members.import-store') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-6 py-3 bg-emerald-600 text-white rounded-2xl text-sm font-black shadow-lg shadow-emerald-100 hover:bg-emerald-700 transition-all uppercase tracking-widest">
                        Confirmer l'importation
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Statut</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Membre</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Email</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Téléphone</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Site Détecté</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($data as $row)
                        <tr>
                            <td class="px-6 py-4">
                                @if($row['status'] === 'ready')
                                    <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-black rounded-lg uppercase tracking-tighter">PRÊT</span>
                                @else
                                    <span class="px-2 py-1 bg-rose-100 text-rose-700 text-[10px] font-black rounded-lg uppercase tracking-tighter">SITE INCONNU</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-gray-900">{{ $row['first_name'] }} {{ $row['last_name'] }}</p>
                                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-tighter">{{ $row['gender'] === 'F' ? 'Femme' : 'Homme' }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm {{ $row['email'] ? 'text-gray-900' : 'text-gray-400 italic' }}">
                                    {{ $row['email'] ?? 'Non fourni' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-700">
                                {{ $row['phone'] ?? '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold {{ $row['site_found'] ? 'text-emerald-600' : 'text-rose-500' }}">
                                        {{ $row['site_name'] ?? 'Non spécifié' }}
                                    </span>
                                    @if(!$row['site_found'])
                                        <span class="text-[9px] text-rose-400 font-bold uppercase tracking-tighter italic">Ce site n'existe pas dans le système</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-amber-50 border border-amber-100 p-6 rounded-3xl flex items-start gap-4">
            <div class="w-10 h-10 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-900 uppercase tracking-widest">Informations sur l'importation</h4>
                <p class="text-xs text-amber-800/80 mt-1 leading-relaxed">
                    Les membres marqués comme <span class="font-bold">"PRÊT"</span> seront importés. 
                    Ceux avec un <span class="font-bold">"SITE INCONNU"</span> seront ignorés car le système ne sait pas à quel campus les rattacher. 
                    Veuillez vous assurer que le nom du site dans Excel correspond exactement au nom enregistré dans le système (ex: "Maison Mére").
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
