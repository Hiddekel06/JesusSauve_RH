<?php

namespace App\Services\Communication\Sms;

use Illuminate\Support\Facades\Log;

/** Mode test : n'envoie rien, écrit le SMS dans le journal de l'application. */
class LogSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        Log::info('[SMS test] '.$to.' : '.$message);
    }
}
