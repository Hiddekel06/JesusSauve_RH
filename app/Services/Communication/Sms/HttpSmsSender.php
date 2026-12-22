<?php

namespace App\Services\Communication\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Fournisseur quelconque exposant une API HTTP.
 * Le corps (JSON) et l'URL peuvent contenir {to}, {message} et {sender}.
 */
class HttpSmsSender implements SmsSender
{
    public function __construct(
        private string $url,
        private string $method,
        private string $bodyTemplate,
        private ?string $headerName = null,
        private ?string $headerValue = null,
        private ?string $sender = null,
    ) {}

    public function send(string $to, string $message): void
    {
        if ($this->url === '') {
            throw new RuntimeException('Adresse de l\'API SMS non renseignée.');
        }
        $values = ['{to}' => $to, '{message}' => $message, '{sender}' => (string) $this->sender];
        $url = strtr($this->url, array_map('rawurlencode', $values));

        $request = Http::timeout(20)->acceptJson();
        if ($this->headerName && $this->headerValue) {
            $request = $request->withHeaders([$this->headerName => $this->headerValue]);
        }

        if (strtoupper($this->method) === 'GET') {
            $response = $request->get($url);
        } else {
            // Remplacement dans le JSON avec échappement correct des valeurs.
            $escaped = array_map(fn ($v) => substr(json_encode($v, JSON_UNESCAPED_UNICODE), 1, -1), $values);
            $body = json_decode(strtr($this->bodyTemplate ?: '{"to":"{to}","message":"{message}","sender":"{sender}"}', $escaped), true);
            if (! is_array($body)) {
                throw new RuntimeException('Le modèle de requête de l\'API SMS n\'est pas un JSON valide.');
            }
            $response = $request->post($url, $body);
        }

        if ($response->failed()) {
            throw new RuntimeException('API SMS : erreur '.$response->status().' '.mb_substr($response->body(), 0, 150));
        }
    }
}
