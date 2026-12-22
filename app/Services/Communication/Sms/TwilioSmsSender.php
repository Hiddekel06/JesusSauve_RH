<?php

namespace App\Services\Communication\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TwilioSmsSender implements SmsSender
{
    public function __construct(private string $sid, private string $token, private string $from) {}

    public function send(string $to, string $message): void
    {
        $response = Http::asForm()->withBasicAuth($this->sid, $this->token)->timeout(20)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json", [
                'To' => $to, 'From' => $this->from, 'Body' => $message,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Twilio : '.($response->json('message') ?? 'erreur '.$response->status()));
        }
    }
}
