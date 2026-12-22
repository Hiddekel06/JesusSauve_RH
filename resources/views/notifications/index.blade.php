<x-app-layout title="Mes notifications">
    <x-page-header title="Mes notifications" subtitle="Les messages de l'église, des sites et des départements.">
        <x-slot name="actions">
            @if($items->contains(fn ($i) => ! $i->read_at))
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-secondary">Tout marquer comme lu</button></form>
            @endif
        </x-slot>
    </x-page-header>

    <x-flash />

    <x-communication.push-card class="mb-6" />

    <div class="card divide-y divide-gray-100">
        @forelse($items as $item)
            @php $m = $item->message; @endphp
            <a id="message-{{ $m->id }}" href="{{ route('notifications.show', $m) }}" class="flex gap-4 px-6 py-4 transition-colors hover:bg-gray-50 {{ $item->read_at ? '' : 'bg-brand-50/40' }}">
                <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $item->read_at ? 'bg-transparent' : 'bg-brand-600' }}"></span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-sm {{ $item->read_at ? 'font-medium text-gray-800' : 'font-semibold text-gray-900' }}">{{ $m->title }}</p>
                        <span class="shrink-0 text-xs text-gray-400">{{ $m->created_at->locale('fr')->diffForHumans() }}</span>
                    </div>
                    <p class="mt-0.5 whitespace-pre-line text-sm text-gray-600">{{ $m->body }}</p>
                    <p class="mt-1.5 text-xs text-gray-400">{{ $m->sourceLabel() }}{{ $m->sender ? ' · '.$m->sender->full_name : '' }}</p>
                </div>
            </a>
        @empty
            <p class="empty">Aucune notification pour le moment.</p>
        @endforelse
    </div>
    @if($items->hasPages())<div class="mt-4">{{ $items->links() }}</div>@endif
</x-app-layout>
