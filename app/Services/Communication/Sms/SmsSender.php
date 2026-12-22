<?php

namespace App\Services\Communication\Sms;

interface SmsSender
{
    /** Envoie un SMS. $to est au format international (+XXX…). Lève une exception en cas d'échec. */
    public function send(string $to, string $message): void;
}
