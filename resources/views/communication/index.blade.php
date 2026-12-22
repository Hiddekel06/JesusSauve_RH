<x-app-layout title="Communication">
    <x-page-header title="Communication" subtitle="Envoyez une notification aux membres, et au besoin un SMS ou un email.">
        <x-slot name="actions">
            @can('roles.manage')
                <a href="{{ route('communication.settings') }}" class="btn-secondary">Paramètres d'envoi</a>
            @endcan
            <a href="{{ route('communication.create') }}" class="btn-primary">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Nouveau message
            </a>
        </x-slot>
    </x-page-header>

    <x-flash />

    @if(! $smsEnabled || ! $mailEnabled)
        <div class="alert-info mb-6 text-sm">
            <span class="flex-1">
                Les notifications sur l'application partent toujours.
                @if(! $smsEnabled && ! $mailEnabled) Les SMS et les emails ne sont pas encore configurés.
                @elseif(! $smsEnabled) Les SMS ne sont pas encore configurés.
                @else Les emails ne sont pas encore configurés. @endif
                @can('roles.manage') <a href="{{ route('communication.settings') }}" class="link">Configurer</a> @endcan
            </span>
        </div>
    @endif

    <div class="card overflow-hidden">
        @if($messages->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="font-medium text-gray-900">Aucun message envoyé pour l'instant</p>
                <p class="mt-1 text-sm text-gray-500">Prévenez un site, un département ou toute l'église en quelques secondes.</p>
                <a href="{{ route('communication.create') }}" class="btn-primary mt-5">Écrire un message</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Message</th><th>Destinataires</th><th>Canaux</th><th>Résultat</th><th>Date</th></tr></thead>
                    <tbody>
                        @foreach($messages as $message)
                            @php $stats = $message->stats ?? []; @endphp
                            <tr class="cursor-pointer" onclick="window.location='{{ route('communication.show', $message) }}'">
                                <td class="max-w-sm">
                                    <a href="{{ route('communication.show', $message) }}" class="font-medium text-gray-900 hover:underline">{{ $message->title }}</a>
                                    <p class="truncate text-xs text-gray-500">{{ $message->body }}</p>
                                </td>
                                <td>
                                    <p class="text-gray-800">{{ $message->audienceLabel() }}</p>
                                    <p class="text-xs text-gray-500">{{ $message->recipients_count }} personne{{ $message->recipients_count > 1 ? 's' : '' }}
                                        @if($message->source !== 'manual') · <span class="text-gray-400">{{ $message->sourceLabel() }}</span>@endif</p>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="badge-gray">Notification</span>
                                    @if($message->usesChannel('sms'))<span class="badge-gray">SMS</span>@endif
                                    @if($message->usesChannel('email'))<span class="badge-gray">Email</span>@endif
                                </td>
                                <td class="whitespace-nowrap text-xs text-gray-600">
                                    @if($message->status !== 'sent')
                                        <span class="badge-amber">Envoi en cours…</span>
                                    @else
                                        @foreach(['push' => 'Notif.', 'sms' => 'SMS', 'email' => 'Email'] as $channel => $label)
                                            @if(isset($stats[$channel]))
                                                <span class="mr-2">{{ $label }} <span class="font-semibold text-gray-900">{{ $stats[$channel]['sent'] ?? 0 }}</span>@if($stats[$channel]['failed'] ?? 0)<span class="text-red-600"> · {{ $stats[$channel]['failed'] }} échec{{ $stats[$channel]['failed'] > 1 ? 's' : '' }}</span>@endif</span>
                                            @endif
                                        @endforeach
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-gray-500">
                                    {{ $message->created_at->locale('fr')->isoFormat('D MMM, HH:mm') }}
                                    <p class="text-xs text-gray-400">{{ $message->sender?->full_name ?? 'Automatique' }}</p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($messages->hasPages())<div class="border-t border-gray-100 px-6 py-3">{{ $messages->links() }}</div>@endif
        @endif
    </div>
</x-app-layout>
