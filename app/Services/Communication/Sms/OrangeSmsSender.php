<?php

namespace App\Services\Communication\Sms;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Orange SMS API (developer.orange.com) : jeton OAuth puis envoi depuis le numéro de l'expéditeur. */
class OrangeSmsSender implements SmsSender
{
    public function __construct(
        private string $clientId,
        private string $clientSecret,
        private string $senderNumber,
        private ?string $senderName = null,
    ) {}

    public function send(string $to, string $message): void
    {
        $sender = 'tel:+'.ltrim(preg_replace('/[^\d+]/', '', $this->senderNumber), '+');
        $payload = ['outboundSMSMessageRequest' => array_filter([
            'address' => 'tel:'.$to,
            'senderAddress' => $sender,
            'senderName' => $this->senderName ?: null,
            'outboundSMSTextMessage' => ['message' => $message],
        ])];

        $response = Http::withToken($this->token())->timeout(20)
            ->post('https://api.orange.com/smsmessaging/v1/outbound/'.rawurlencode($sender).'/requests', $payload);

        if ($response->failed()) {
            if ($response->status() === 401) {
                Cache::forget($this->cacheKey());
            }
            throw new RuntimeException('Orange : '.($response->json('requestError.serviceException.text')
                ?? $response->json('requestError.policyException.text') ?? $response->json('message') ?? 'erreur '.$response->status()));
        }
    }

    private function token(): string
    {
        return Cache::remember($this->cacheKey(), now()->addMinutes(50), function () {
            $response = Http::asForm()->withBasicAuth($this->clientId, $this->clientSecret)->timeout(20)
                ->post('https://api.orange.com/oauth/v3/token', ['grant_type' => 'client_credentials']);
            if ($response->failed() || ! $response->json('access_token')) {
                throw new RuntimeException('Orange : identifiants refusés ('.$response->status().').');
            }

            return $response->json('access_token');
        });
    }

    private function cacheKey(): string
    {
        return 'orange-sms-token-'.md5($this->clientId);
    }
}
