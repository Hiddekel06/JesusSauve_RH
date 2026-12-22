@php
    $stats = $message->stats ?? [];
    $total = $message->recipients_count;
    $cards = ['push' => 'Notification', 'sms' => 'SMS', 'email' => 'Email'];
    $noneHint = ['push' => 'sans appareil activé', 'sms' => 'sans numéro', 'email' => 'sans email'];
@endphp
<x-app-layout title="{{ $message->title }}">
    <x-page-header :title="$message->title" subtitle="{{ $message->sourceLabel() }} · {{ $message->audienceLabel() }} · {{ $message->created_at->locale('fr')->isoFormat('dddd D MMMM YYYY, HH:mm') }}{{ $message->sender ? ' · par '.$message->sender->full_name : '' }}">
        <x-slot name="actions">
            <a href="{{ route('communication.index') }}" class="btn-secondary">Tous les messages</a>
        </x-slot>
    </x-page-header>

    <x-flash />

    @if($message->status !== 'sent')
        <div class="alert-info mb-6" x-data x-init="setTimeout(() => location.reload(), 4000)">
            <span class="flex-1">Envoi en cours… La page se met à jour toute seule.</span>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach($cards as $channel => $label)
            @continue(! $message->usesChannel($channel))
            @php $s = $stats[$channel] ?? []; @endphp
            <div class="stat">
                <p class="stat-label">{{ $label }}</p>
                <p class="stat-value mt-2">{{ $s['sent'] ?? 0 }}<span class="text-base font-normal text-gray-400"> / {{ $total }}</span></p>
                <p class="stat-hint">
                    @if($s['failed'] ?? 0)<span class="text-red-600">{{ $s['failed'] }} échec{{ $s['failed'] > 1 ? 's' : '' }}</span> · @endif
                    {{ $s['none'] ?? 0 }} {{ $noneHint[$channel] }}
                </p>
            </div>
        @endforeach
        <div class="stat">
            <p class="stat-label">Lu dans l'application</p>
            <p class="stat-value mt-2">{{ $readCount }}<span class="text-base font-normal text-gray-400"> / {{ $total }}</span></p>
            <p class="stat-hint">{{ $total ? round($readCount / $total * 100) : 0 }} % des destinataires</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card self-start p-6">
            <p class="section-title mb-2">Message</p>
            <p class="whitespace-pre-line text-sm leading-relaxed text-gray-800">{{ $message->body }}</p>
            @if($message->url)<p class="mt-4 text-xs text-gray-500">Lien : <span class="text-gray-700">{{ $message->url }}</span></p>@endif
        </div>

        <div class="card overflow-hidden lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">Destinataires</h2>
                <div class="flex gap-1 text-sm">
                    @foreach([null => 'Tous', 'echecs' => 'Échecs', 'non-lus' => 'Non lus'] as $key => $label)
                        <a href="{{ route('communication.show', [$message] + ($key ? ['filtre' => $key] : [])) }}"
                           class="rounded-full px-3 py-1 {{ $filter == $key ? 'bg-brand-800 text-white' : 'text-gray-600 hover:bg-gray-100' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Personne</th><th>Notif.</th>@if($message->usesChannel('sms'))<th>SMS</th>@endif @if($message->usesChannel('email'))<th>Email</th>@endif<th>Lu</th></tr></thead>
                    <tbody>
                        @forelse($recipients as $r)
                            <tr>
                                <td>
                                    <p class="font-medium text-gray-900">{{ $r->user?->full_name ?? 'Compte supprimé' }}</p>
                                    @if($r->error)<p class="max-w-xs truncate text-xs text-red-600" title="{{ $r->error }}">{{ $r->error }}</p>@endif
                                </td>
                                <td><x-communication.channel-status :status="$r->push_status" /></td>
                                @if($message->usesChannel('sms'))<td><x-communication.channel-status :status="$r->sms_status" /></td>@endif
                                @if($message->usesChannel('email'))<td><x-communication.channel-status :status="$r->email_status" /></td>@endif
                                <td class="whitespace-nowrap text-xs text-gray-500">{{ $r->read_at ? $r->read_at->locale('fr')->isoFormat('D MMM, HH:mm') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Personne dans cette liste.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($recipients->hasPages())<div class="border-t border-gray-100 px-6 py-3">{{ $recipients->links() }}</div>@endif
        </div>
    </div>
</x-app-layout>
