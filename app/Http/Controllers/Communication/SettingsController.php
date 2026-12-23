<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Mail\MessageMail;
use App\Models\AppSetting;
use App\Models\Message;
use App\Services\Audit\Audit;
use App\Services\Communication\CommunicationSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

/** Réglages des envois (serveur email, fournisseur SMS, automatismes) : super admin uniquement. */
class SettingsController extends Controller
{
    /** Champs secrets : laissés vides dans le formulaire, ils ne sont pas écrasés. */
    private const SECRETS = ['mail.password', 'sms.orange.client_secret', 'sms.twilio.token', 'sms.http.header_value'];

    public function __construct(private CommunicationSettings $settings) {}

    public function edit()
    {
        $keys = ['mail.enabled', 'mail.host', 'mail.port', 'mail.security', 'mail.username', 'mail.from_address', 'mail.from_name',
            'sms.enabled', 'sms.driver', 'sms.sender_name', 'sms.country_code',
            'sms.orange.client_id', 'sms.orange.sender_number', 'sms.twilio.sid', 'sms.twilio.from',
            'sms.http.url', 'sms.http.method', 'sms.http.body', 'sms.http.header_name',
            'auto.pta_new', 'auto.pta_reminder', 'auto.reminder_hour', 'auto.sms', 'auto.email'];
        $values = collect($keys)->mapWithKeys(fn ($k) => [$k => $this->settings->get($k)])->all();
        $secretsSet = collect(self::SECRETS)->mapWithKeys(fn ($k) => [$k => (bool) $this->settings->get($k)])->all();

        return view('communication.settings', [
            'values' => $values + ['auto.pta_new' => $this->settings->get('auto.pta_new', '1'), 'auto.pta_reminder' => $this->settings->get('auto.pta_reminder', '1')],
            'secretsSet' => $secretsSet,
            'drivers' => CommunicationSettings::SMS_DRIVERS,
            'smsEnabled' => $this->settings->smsEnabled(),
            'mailEnabled' => $this->settings->mailEnabled(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'mail_enabled' => ['boolean'],
            'mail_host' => ['nullable', 'required_if:mail_enabled,1', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_security' => ['nullable', Rule::in(['tls', 'ssl'])],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['nullable', 'required_if:mail_enabled,1', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:100'],
            'sms_enabled' => ['boolean'],
            'sms_driver' => ['nullable', Rule::in(array_keys(CommunicationSettings::SMS_DRIVERS))],
            'sms_sender_name' => ['nullable', 'string', 'max:30'],
            'sms_country_code' => ['nullable', 'regex:/^\+?\d{1,4}$/'],
            'sms_orange_client_id' => ['nullable', 'string', 'max:255'],
            'sms_orange_client_secret' => ['nullable', 'string', 'max:255'],
            'sms_orange_sender_number' => ['nullable', 'string', 'max:30'],
            'sms_twilio_sid' => ['nullable', 'string', 'max:255'],
            'sms_twilio_token' => ['nullable', 'string', 'max:255'],
            'sms_twilio_from' => ['nullable', 'string', 'max:30'],
            'sms_http_url' => ['nullable', 'url', 'max:500'],
            'sms_http_method' => ['nullable', Rule::in(['GET', 'POST'])],
            'sms_http_body' => ['nullable', 'string', 'max:2000', 'json'],
            'sms_http_header_name' => ['nullable', 'string', 'max:100'],
            'sms_http_header_value' => ['nullable', 'string', 'max:500'],
            'auto_pta_new' => ['boolean'],
            'auto_pta_reminder' => ['boolean'],
            'auto_reminder_hour' => ['nullable', 'integer', 'between:0,23'],
            'auto_sms' => ['boolean'],
            'auto_email' => ['boolean'],
        ], [
            'mail_host.required_if' => 'Indiquez le serveur SMTP.',
            'mail_from_address.required_if' => 'Indiquez l\'adresse d\'expédition.',
            'sms_http_body.json' => 'Le modèle doit être un JSON valide.',
        ]);

        $values = [];
        foreach ($data as $field => $value) {
            $key = preg_replace('/_/', '.', $field, 1);
            $key = match (true) {
                str_starts_with($field, 'sms_orange_'), str_starts_with($field, 'sms_twilio_'), str_starts_with($field, 'sms_http_')
                    => preg_replace('/^sms_(orange|twilio|http)_/', 'sms.$1.', $field),
                default => $key,
            };
            if (in_array($key, self::SECRETS, true) && ($value === null || $value === '')) {
                continue;
            }
            $values[$key] = is_bool($value) ? (int) $value : $value;
        }
        foreach (['mail_enabled', 'sms_enabled', 'auto_pta_new', 'auto_pta_reminder', 'auto_sms', 'auto_email'] as $flag) {
            $values[preg_replace('/_/', '.', $flag, 1)] = $request->boolean($flag) ? 1 : 0;
        }

        // Journal : seulement le nom des réglages modifiés, jamais leur valeur (identifiants, clés…).
        $changed = collect($values)->filter(fn ($v, $k) => (string) $this->settings->get($k) !== (string) $v)->keys()->values()->all();
        AppSetting::put($values);
        if ($changed) {
            Audit::record('settings.updated', null, count($changed).' réglage(s) modifié(s)', ['keys' => $changed]);
        }

        return back()->with('status', 'Paramètres enregistrés.');
    }

    public function testEmail(Request $request)
    {
        if (! $this->settings->mailEnabled()) {
            return back()->with('error', 'Activez et enregistrez d\'abord les réglages email.');
        }
        $message = new Message(['title' => 'Test d\'envoi', 'body' => 'Si vous lisez ce message, l\'envoi d\'emails fonctionne.', 'source' => 'manual']);
        $message->id = 0;

        try {
            $this->settings->mailer()->to($request->user()->email)->send(new MessageMail($message));
        } catch (Throwable $e) {
            return back()->with('error', 'Échec de l\'envoi : '.mb_substr($e->getMessage(), 0, 250));
        }

        return back()->with('status', 'Email de test envoyé à '.$request->user()->email.'.');
    }

    public function testSms(Request $request)
    {
        $request->validate(['phone' => ['required', 'string', 'max:30']], ['phone.required' => 'Indiquez le numéro de test.']);
        if (! $this->settings->smsEnabled()) {
            return back()->with('error', 'Activez et enregistrez d\'abord les réglages SMS.');
        }
        $phone = $this->settings->normalizePhone($request->input('phone'));
        if (! $phone) {
            return back()->with('error', 'Numéro invalide.');
        }

        try {
            $this->settings->smsSender()->send($phone, 'Jésus Sauve : test d\'envoi de SMS réussi.');
        } catch (Throwable $e) {
            return back()->with('error', 'Échec de l\'envoi : '.mb_substr($e->getMessage(), 0, 250));
        }

        return back()->with('status', 'SMS de test envoyé au '.$phone.'.');
    }
}
