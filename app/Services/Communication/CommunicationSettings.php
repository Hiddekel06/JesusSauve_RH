<?php

namespace App\Services\Communication;

use App\Models\AppSetting;
use App\Services\Communication\Sms\HttpSmsSender;
use App\Services\Communication\Sms\LogSmsSender;
use App\Services\Communication\Sms\OrangeSmsSender;
use App\Services\Communication\Sms\SmsSender;
use App\Services\Communication\Sms\TwilioSmsSender;
use Illuminate\Support\Facades\Mail;

/**
 * Réglages des canaux d'envoi, saisis par le super admin dans l'application
 * (pas dans le fichier .env) et stockés chiffrés dans app_settings.
 */
class CommunicationSettings
{
    public const MAILER = 'church';

    public const SMS_DRIVERS = [
        'log' => 'Mode test (aucun SMS envoyé, écrit dans le journal)',
        'orange' => 'Orange SMS API',
        'twilio' => 'Twilio',
        'http' => 'Autre fournisseur (API HTTP)',
    ];

    public function get(string $key, mixed $default = null): mixed
    {
        return AppSetting::get($key, $default);
    }

    public function flag(string $key, bool $default = false): bool
    {
        return (bool) (int) $this->get($key, $default ? '1' : '0');
    }

    // ---- Email ----

    public function mailEnabled(): bool
    {
        return $this->flag('mail.enabled') && $this->get('mail.host') && $this->get('mail.from_address');
    }

    /** Déclare le serveur SMTP saisi dans l'application et renvoie le mailer à utiliser. */
    public function mailer(): \Illuminate\Contracts\Mail\Mailer
    {
        $security = $this->get('mail.security', 'tls');
        config([
            'mail.mailers.'.self::MAILER => [
                'transport' => 'smtp',
                'scheme' => $security === 'ssl' ? 'smtps' : 'smtp',
                'host' => $this->get('mail.host'),
                'port' => (int) $this->get('mail.port', $security === 'ssl' ? 465 : 587),
                'username' => $this->get('mail.username'),
                'password' => $this->get('mail.password'),
                'timeout' => 20,
            ],
        ]);
        Mail::purge(self::MAILER);

        $mailer = Mail::mailer(self::MAILER);
        $mailer->alwaysFrom($this->get('mail.from_address'), $this->get('mail.from_name', config('app.name')));

        return $mailer;
    }

    // ---- SMS ----

    public function smsEnabled(): bool
    {
        return $this->flag('sms.enabled') && array_key_exists($this->get('sms.driver', ''), self::SMS_DRIVERS);
    }

    public function smsSender(): SmsSender
    {
        return match ($this->get('sms.driver', 'log')) {
            'orange' => new OrangeSmsSender(
                (string) $this->get('sms.orange.client_id'),
                (string) $this->get('sms.orange.client_secret'),
                (string) $this->get('sms.orange.sender_number'),
                $this->get('sms.sender_name'),
            ),
            'twilio' => new TwilioSmsSender(
                (string) $this->get('sms.twilio.sid'),
                (string) $this->get('sms.twilio.token'),
                (string) ($this->get('sms.twilio.from') ?: $this->get('sms.sender_name')),
            ),
            'http' => new HttpSmsSender(
                (string) $this->get('sms.http.url'),
                (string) $this->get('sms.http.method', 'POST'),
                (string) $this->get('sms.http.body', ''),
                $this->get('sms.http.header_name'),
                $this->get('sms.http.header_value'),
                $this->get('sms.sender_name'),
            ),
            default => new LogSmsSender,
        };
    }

    /** Numéro au format international (+XXX…), en ajoutant l'indicatif par défaut si besoin. */
    public function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', (string) $phone);
        if ($digits === '' || strlen(ltrim($digits, '+')) < 6) {
            return null;
        }
        if (str_starts_with($digits, '+')) {
            return '+'.ltrim($digits, '+');
        }
        if (str_starts_with($digits, '00')) {
            return '+'.substr($digits, 2);
        }
        $code = ltrim((string) $this->get('sms.country_code', ''), '+');

        return $code !== '' && ! str_starts_with($digits, $code) ? '+'.$code.$digits : '+'.$digits;
    }

    // ---- Notifications push ----

    /** Clés VAPID du serveur, générées automatiquement la première fois. */
    public function vapid(): array
    {
        if (! $this->get('push.public_key') || ! $this->get('push.private_key')) {
            AppSetting::put(self::createVapidKeys());
        }

        return [
            'subject' => $this->get('mail.from_address') ? 'mailto:'.$this->get('mail.from_address') : config('app.url'),
            'publicKey' => $this->get('push.public_key'),
            'privateKey' => $this->get('push.private_key'),
        ];
    }

    /** Paire de clés P-256 au format attendu par Web Push (sans dépendre de la configuration OpenSSL du système). */
    public static function createVapidKeys(): array
    {
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        $key = @openssl_pkey_new($options);
        if (! $key && ($config = self::openSslConfigPath())) {
            $key = openssl_pkey_new($options + ['config' => $config]);
        }
        if (! $key) {
            throw new \RuntimeException('Impossible de créer les clés des notifications push (OpenSSL).');
        }
        $ec = openssl_pkey_get_details($key)['ec'];
        $pad = fn (string $bin) => str_pad($bin, 32, "\0", STR_PAD_LEFT);
        $b64 = fn (string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

        return [
            'push.public_key' => $b64("\x04".$pad($ec['x']).$pad($ec['y'])),
            'push.private_key' => $b64($pad($ec['d'])),
        ];
    }

    /** Fichier de configuration OpenSSL utilisable (variable d'environnement, ou celui fourni avec PHP / XAMPP). */
    public static function openSslConfigPath(): ?string
    {
        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY).'/extras/ssl/openssl.cnf',
            dirname(PHP_BINARY, 2).'/apache/conf/openssl.cnf',
        ]);
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    // ---- Automatismes ----

    /** Canaux ajoutés au push pour les messages automatiques (rappels, nouvelle activité). */
    public function automaticChannels(): array
    {
        return array_values(array_filter([
            'push',
            $this->flag('auto.sms') ? 'sms' : null,
            $this->flag('auto.email') ? 'email' : null,
        ]));
    }
}
