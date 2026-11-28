<x-app-layout>
    <x-testimonies.header :department="$department" title="Saisir un témoignage" subtitle="Témoignage reçu hors WhatsApp (oral, papier, autre canal)" />

    <form method="POST" action="{{ route('testimonies.store', $department) }}" enctype="multipart/form-data" class="max-w-3xl bg-white border border-gray-100 rounded-3xl p-8 shadow-sm space-y-5" x-data="{ name: '' }">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Témoin</label>
                <input type="text" name="witness_name" value="{{ old('witness_name') }}" class="w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Reçu le</label>
                <input type="datetime-local" name="received_at" value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Transmis par</label>
                <input type="text" name="posted_by" value="{{ old('posted_by', auth()->user()->full_name) }}" class="w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Catégorie</label>
                <select name="testimony_category_id" class="w-full px-4 py-2.5 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="">Sans catégorie</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('testimony_category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="space-y-1">
            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Texte du témoignage</label>
            <textarea name="content" rows="8" class="w-full px-4 py-3 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm leading-relaxed focus:ring-2 focus:ring-emerald-500 outline-none">{{ old('content') }}</textarea>
        </div>
        <label class="flex items-center gap-3 p-4 border-2 border-dashed border-gray-200 rounded-2xl cursor-pointer hover:bg-gray-50">
            <span class="text-xl">🎙️</span>
            <span class="text-sm text-gray-600" x-text="name || 'Joindre un audio (facultatif) : il sera transcrit automatiquement'"></span>
            <input type="file" name="audio" accept=".opus,.ogg,.oga,.m4a,.mp3,.aac,.wav,.amr,.weba" class="hidden" @change="name = $event.target.files[0]?.name">
        </label>
        <div class="space-y-1">
            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Notes internes</label>
            <textarea name="notes" rows="2" class="w-full px-4 py-3 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">{{ old('notes') }}</textarea>
        </div>
        <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-50">
            <a href="{{ route('testimonies.index', $department) }}" class="text-xs font-black text-gray-400 uppercase tracking-widest">Annuler</a>
            <button class="px-8 py-3 bg-gray-900 text-white rounded-2xl text-xs font-black shadow-xl hover:bg-gray-800 uppercase tracking-widest">Enregistrer</button>
        </div>
    </form>
</x-app-layout>
