@props(['status' => null])
@switch($status)
    @case('sent')<span class="badge-brand">Envoyé</span>@break
    @case('failed')<span class="badge-red">Échec</span>@break
    @case('none')<span class="text-xs text-gray-400" title="Pas d'appareil, de numéro ou d'email">—</span>@break
    @default<span class="text-xs text-gray-300">·</span>
@endswitch
