<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Écrit dans le journal d'activité. N'y mettez jamais de mot de passe, de jeton ni de secret.
 * Une erreur d'écriture ne doit jamais bloquer l'action de la personne : elle est seulement signalée dans les logs.
 */
class Audit
{
    public static function record(string $event, ?Model $subject = null, ?string $description = null, array $properties = [], ?User $user = null, ?string $email = null): ?AuditLog
    {
        try {
            $request = request();
            $user ??= Auth::user();

            return AuditLog::create([
                'event' => $event,
                'user_id' => $user?->getKey(),
                'email' => $email !== null ? Str::limit(Str::lower(trim($email)), 250, '') : null,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'description' => $description !== null ? Str::limit($description, 495) : null,
                'properties' => $properties ?: null,
                'ip' => $request?->ip(),
                'user_agent' => $request ? Str::limit((string) $request->userAgent(), 495, '') ?: null : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Journal d\'activité : écriture impossible ('.$event.') : '.$e->getMessage());

            return null;
        }
    }
}
