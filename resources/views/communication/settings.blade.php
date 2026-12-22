@php
    $v = fn ($k, $d = '') => old(str_replace('.', '_', $k), $values[$k] ?? $d);
    $secret = fn ($k) => $secretsSet[$k] ? 'Enregistré — laisser vide pour ne pas changer' : '';
@endphp
<x-app-layout title="Paramètres d'envoi">
    <x-page-header title="Paramètres d'envoi" subtitle="Serveur email, fournisseur SMS et notifications automatiques. Les identifiants sont stockés chiffrés.">
        <x-slot name="actions">
            <a href="{{ route('communication.index') }}" class="btn-secondary">Retour aux messages</a>
        </x-slot>
    </x-page-header>

    <x-flash />

    <form method="POST" action="{{ route('communication.settings.update') }}" class="space-y-6"
          x-data="{ mail: {{ $v('mail.enabled') ? 'true' : 'false' }}, sms: {{ $v('sms.enabled') ? 'true' : 'false' }}, driver: @js($v('sms.driver', 'log')) }">
        @csrf @method('PUT')

        {{-- Notifications push --}}
        <div class="card p-6">
            <div class="flex items-start gap-4">
                <span class="badge-brand mt-0.5">Actif</span>
                <div>
                    <h2 class="card-title">Notifications sur l'application</h2>
                    <p class="mt-1 text-sm text-gray-600">Elles partent automatiquement avec chaque message, vers tous les appareils où la personne les a activées. Rien à configurer : les clés de sécurité sont générées par l'application.</p>
                    <p class="mt-1 text-xs text-gray-500">Elles nécessitent l'adresse sécurisée (https) de l'application, une fois en ligne.</p>
                </div>
            </div>
        </div>

        {{-- Email --}}
        <div class="card">
            <div class="card-header">
                <div><h2 class="card-title">Email</h2><p class="card-subtitle">Serveur SMTP de l'église (Gmail, Outlook, hébergeur…).</p></div>
                <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" name="mail_enabled" value="1" x-model="mail" class="checkbox"> Activé
                    @if($mailEnabled)<span class="badge-brand">Prêt</span>@endif
                </label>
            </div>
            <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-6" :class="!mail && 'opacity-60'">
                <div class="sm:col-span-3"><label class="label" for="mh">Serveur SMTP</label><input id="mh" name="mail_host" value="{{ $v('mail.host') }}" class="input" placeholder="smtp.gmail.com"></div>
                <div class="sm:col-span-1"><label class="label" for="mp">Port</label><input id="mp" name="mail_port" type="number" value="{{ $v('mail.port', 587) }}" class="input"></div>
                <div class="sm:col-span-2"><label class="label" for="ms">Sécurité</label>
                    <select id="ms" name="mail_security" class="input">
                        <option value="tls" @selected($v('mail.security', 'tls') === 'tls')>TLS (port 587)</option>
                        <option value="ssl" @selected($v('mail.security') === 'ssl')>SSL (port 465)</option>
                    </select></div>
                <div class="sm:col-span-3"><label class="label" for="mu">Identifiant</label><input id="mu" name="mail_username" value="{{ $v('mail.username') }}" class="input" autocomplete="off"></div>
                <div class="sm:col-span-3"><label class="label" for="mpw">Mot de passe</label><input id="mpw" name="mail_password" type="password" class="input" autocomplete="new-password" placeholder="{{ $secret('mail.password') }}"></div>
                <div class="sm:col-span-3"><label class="label" for="mf">Adresse d'expédition</label><input id="mf" name="mail_from_address" type="email" value="{{ $v('mail.from_address') }}" class="input" placeholder="communication@eglise.org"></div>
                <div class="sm:col-span-3"><label class="label" for="mn">Nom affiché</label><input id="mn" name="mail_from_name" value="{{ $v('mail.from_name', 'Jésus Sauve') }}" class="input"></div>
                <p class="hint sm:col-span-6">Avec Gmail, utilisez un « mot de passe d'application » (compte Google → Sécurité), pas votre mot de passe habituel.</p>
            </div>
        </div>

        {{-- SMS --}}
        <div class="card">
            <div class="card-header">
                <div><h2 class="card-title">SMS</h2><p class="card-subtitle">Fournisseur et identifiants de votre compte SMS.</p></div>
                <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" name="sms_enabled" value="1" x-model="sms" class="checkbox"> Activé
                    @if($smsEnabled)<span class="badge-brand">Prêt</span>@endif
                </label>
            </div>
            <div class="card-body space-y-4" :class="!sms && 'opacity-60'">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div><label class="label" for="sd">Fournisseur</label>
                        <select id="sd" name="sms_driver" x-model="driver" class="input">
                            @foreach($drivers as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                        </select></div>
                    <div><label class="label" for="sn">Nom de l'expéditeur</label><input id="sn" name="sms_sender_name" value="{{ $v('sms.sender_name') }}" maxlength="11" class="input" placeholder="JESUSSAUVE"><p class="hint">11 caractères max., si votre fournisseur l'autorise.</p></div>
                    <div><label class="label" for="sc">Indicatif par défaut</label><input id="sc" name="sms_country_code" value="{{ $v('sms.country_code') }}" class="input" placeholder="+225"><p class="hint">Ajouté aux numéros enregistrés sans indicatif.</p></div>
                </div>

                <div x-show="driver === 'log'" class="alert-info text-sm">Aucun SMS n'est envoyé : chaque SMS est écrit dans le journal de l'application. Pratique pour essayer sans frais.</div>

                <div x-show="driver === 'orange'" x-cloak class="grid grid-cols-1 gap-4 rounded-xl bg-gray-50 p-4 sm:grid-cols-3">
                    <div><label class="label" for="oi">Client ID</label><input id="oi" name="sms_orange_client_id" value="{{ $v('sms.orange.client_id') }}" class="input" autocomplete="off"></div>
                    <div><label class="label" for="os">Client secret</label><input id="os" name="sms_orange_client_secret" type="password" class="input" autocomplete="new-password" placeholder="{{ $secret('sms.orange.client_secret') }}"></div>
                    <div><label class="label" for="on">Numéro de l'expéditeur</label><input id="on" name="sms_orange_sender_number" value="{{ $v('sms.orange.sender_number') }}" class="input" placeholder="+2250000"></div>
                    <p class="hint sm:col-span-3">Identifiants de votre application sur developer.orange.com (offre « SMS »).</p>
                </div>

                <div x-show="driver === 'twilio'" x-cloak class="grid grid-cols-1 gap-4 rounded-xl bg-gray-50 p-4 sm:grid-cols-3">
                    <div><label class="label" for="ti">Account SID</label><input id="ti" name="sms_twilio_sid" value="{{ $v('sms.twilio.sid') }}" class="input" autocomplete="off"></div>
                    <div><label class="label" for="tt">Auth token</label><input id="tt" name="sms_twilio_token" type="password" class="input" autocomplete="new-password" placeholder="{{ $secret('sms.twilio.token') }}"></div>
                    <div><label class="label" for="tf">Numéro ou nom d'envoi</label><input id="tf" name="sms_twilio_from" value="{{ $v('sms.twilio.from') }}" class="input" placeholder="+1…"></div>
                </div>

                <div x-show="driver === 'http'" x-cloak class="space-y-4 rounded-xl bg-gray-50 p-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-[8rem_minmax(0,1fr)]">
                        <div><label class="label" for="hm">Méthode</label>
                            <select id="hm" name="sms_http_method" class="input">
                                <option value="POST" @selected($v('sms.http.method', 'POST') === 'POST')>POST</option>
                                <option value="GET" @selected($v('sms.http.method') === 'GET')>GET</option>
                            </select></div>
                        <div><label class="label" for="hu">Adresse de l'API</label><input id="hu" name="sms_http_url" value="{{ $v('sms.http.url') }}" class="input" placeholder="https://api.fournisseur.com/sms/send"></div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label class="label" for="hh">En-tête d'authentification</label><input id="hh" name="sms_http_header_name" value="{{ $v('sms.http.header_name') }}" class="input" placeholder="Authorization"></div>
                        <div><label class="label" for="hv">Valeur</label><input id="hv" name="sms_http_header_value" type="password" class="input" autocomplete="new-password" placeholder="{{ $secret('sms.http.header_value') ?: 'Bearer votre-cle' }}"></div>
                    </div>
                    <div><label class="label" for="hb">Corps de la requête (JSON)</label>
                        <textarea id="hb" name="sms_http_body" rows="3" class="input font-mono text-xs" placeholder='{"to": "{to}", "message": "{message}", "from": "{sender}"}'>{{ $v('sms.http.body') }}</textarea>
                        <p class="hint">Utilisez {to}, {message} et {sender} : ils seront remplacés à chaque envoi (aussi dans l'adresse, pour GET).</p></div>
                </div>
            </div>
        </div>

        {{-- Automatismes --}}
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Notifications automatiques</h2><p class="card-subtitle">Envoyées par l'application, liées au calendrier.</p></div></div>
            <div class="card-body space-y-3">
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" name="auto_pta_reminder" value="1" class="checkbox mt-0.5" @checked($v('auto.pta_reminder', '1'))>
                    <span><span class="block text-sm font-medium text-gray-900">Rappel la veille d'une activité</span>
                        <span class="block text-xs text-gray-500">Les personnes concernées (église, site ou département) sont prévenues la veille, à
                            <select name="auto_reminder_hour" class="inline-block rounded-md border-gray-200 py-0 pl-2 pr-7 text-xs">
                                @foreach(range(6, 21) as $h)<option value="{{ $h }}" @selected((int) $v('auto.reminder_hour', 18) === $h)>{{ $h }} h</option>@endforeach
                            </select>.</span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" name="auto_pta_new" value="1" class="checkbox mt-0.5" @checked($v('auto.pta_new', '1'))>
                    <span><span class="block text-sm font-medium text-gray-900">Nouvelle activité au calendrier</span>
                        <span class="block text-xs text-gray-500">Proposé dans le formulaire de création (case « Prévenir les personnes concernées »).</span></span>
                </label>
                <div class="rounded-xl bg-gray-50 p-4">
                    <p class="text-sm font-medium text-gray-900">Canaux des messages automatiques</p>
                    <p class="text-xs text-gray-500">La notification part toujours. Vous pouvez ajouter :</p>
                    <div class="mt-2 flex gap-5 text-sm">
                        <label class="flex items-center gap-2"><input type="checkbox" name="auto_sms" value="1" class="checkbox" @checked($v('auto.sms'))> SMS</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="auto_email" value="1" class="checkbox" @checked($v('auto.email'))> Email</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end"><button class="btn-primary">Enregistrer les paramètres</button></div>
    </form>

    {{-- Tests --}}
    <div class="card mt-6">
        <div class="card-header"><div><h2 class="card-title">Tester</h2><p class="card-subtitle">Enregistrez d'abord, puis vérifiez que tout part bien.</p></div></div>
        <div class="card-body grid grid-cols-1 gap-6 sm:grid-cols-2">
            <form method="POST" action="{{ route('communication.settings.test-email') }}" class="flex items-end gap-2">
                @csrf
                <div class="flex-1"><p class="label">Email</p><p class="text-sm text-gray-600">Envoyé à {{ auth()->user()->email }}</p></div>
                <button class="btn-secondary" @disabled(! $mailEnabled)>Envoyer un test</button>
            </form>
            <form method="POST" action="{{ route('communication.settings.test-sms') }}" class="flex items-end gap-2">
                @csrf
                <div class="flex-1"><label class="label" for="tp">SMS</label><input id="tp" name="phone" value="{{ auth()->user()->phone }}" class="input" placeholder="Numéro"></div>
                <button class="btn-secondary" @disabled(! $smsEnabled)>Envoyer un test</button>
            </form>
        </div>
    </div>
</x-app-layout>
