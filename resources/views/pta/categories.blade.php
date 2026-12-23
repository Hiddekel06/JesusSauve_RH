@php $colors = config('pta.colors'); @endphp
<x-app-layout title="Catégories du calendrier">
    <x-pta.nav title="Catégories du calendrier" subtitle="Les couleurs aident à repérer d'un coup d'œil le type d'activité." />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="divide-y divide-gray-100">
                @foreach($categories as $category)
                    <form method="POST" action="{{ route('pta.categories.update', $category) }}"
                          x-data="{ color: @js($category->color) }" class="flex flex-wrap items-center gap-3 px-6 py-3">
                        @csrf @method('PUT')
                        <span class="h-3 w-3 shrink-0 rounded-full" :style="`background:${@js(collect($colors)->map(fn ($c) => $c['hex']))[color]}`"></span>
                        <input name="name" value="{{ $category->name }}" required maxlength="60" class="input min-w-0 flex-1 sm:max-w-xs">
                        <select name="color" x-model="color" class="input w-36">
                            @foreach($colors as $key => $c)
                                <option value="{{ $key }}">{{ $c['label'] }}</option>
                            @endforeach
                        </select>
                        <span class="w-24 text-xs text-gray-500">{{ $category->activities_count }} activité(s)</span>
                        <button class="btn-secondary btn-sm">Enregistrer</button>
                        <button form="del-{{ $category->id }}" class="btn-ghost btn-sm text-red-600 hover:bg-red-50">Supprimer</button>
                    </form>
                    <form id="del-{{ $category->id }}" method="POST" action="{{ route('pta.categories.destroy', $category) }}" class="hidden"
                          data-confirm-title="Supprimer la catégorie « {{ $category->name }} » ?" data-confirm="Ses activités seront conservées, sans catégorie." data-confirm-button="Supprimer">
                        @csrf @method('DELETE')
                    </form>
                @endforeach
            </div>
        </div>

        <div class="card self-start">
            <div class="card-header"><h2 class="card-title">Nouvelle catégorie</h2></div>
            <form method="POST" action="{{ route('pta.categories.store') }}" class="card-body space-y-4" x-data="{ color: 'green' }">
                @csrf
                <div>
                    <label class="label" for="c-name">Nom</label>
                    <input id="c-name" name="name" required maxlength="60" class="input" placeholder="Ex. Retraite spirituelle">
                </div>
                <div>
                    <p class="label">Couleur</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($colors as $key => $c)
                            <label class="cursor-pointer" title="{{ $c['label'] }}">
                                <input type="radio" name="color" value="{{ $key }}" x-model="color" class="peer sr-only">
                                <span class="block h-8 w-8 rounded-full ring-2 ring-transparent ring-offset-2 peer-checked:ring-gray-900" style="background: {{ $c['hex'] }}"></span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <button class="btn-primary w-full">Ajouter</button>
            </form>
        </div>
    </div>
</x-app-layout>
