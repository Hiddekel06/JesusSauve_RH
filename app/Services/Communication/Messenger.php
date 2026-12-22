<?php

namespace App\Services\Communication;

use App\Jobs\SendMessage;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Crée un message, enregistre ses destinataires et lance l'envoi en arrière-plan. */
class Messenger
{
    /**
     * @param  array  $audience  voir Audience
     * @param  string[]  $channels  push est toujours inclus ; sms et email s'ajoutent si demandés
     * @param  bool  $limitToSender  restreindre à la portée de l'expéditeur (envois manuels)
     */
    public function send(?User $sender, string $title, string $body, ?string $url, array $audience, array $channels = [],
        string $source = 'manual', ?string $sourceKey = null, bool $limitToSender = true): ?Message
    {
        if ($sourceKey && Message::where('source_key', $sourceKey)->exists()) {
            return null;
        }

        $recipientIds = Audience::query($audience, $limitToSender ? $sender : null)->pluck('users.id');
        if ($recipientIds->isEmpty()) {
            return null;
        }

        $channels = array_values(array_unique(array_merge(['push'], array_intersect($channels, ['sms', 'email']))));

        try {
            $message = DB::transaction(function () use ($sender, $title, $body, $url, $audience, $channels, $source, $sourceKey, $recipientIds) {
                $message = Message::create([
                    'sender_id' => $sender?->id,
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                    'audience' => ['type' => $audience['type'] ?? 'all', 'ids' => array_values((array) ($audience['ids'] ?? [])), 'label' => Audience::label($audience)],
                    'channels' => $channels,
                    'source' => $source,
                    'source_key' => $sourceKey,
                    'recipients_count' => $recipientIds->count(),
                ]);
                $now = now();
                foreach ($recipientIds->chunk(500) as $chunk) {
                    DB::table('message_recipients')->insert($chunk->map(fn ($id) => [
                        'message_id' => $message->id, 'user_id' => $id, 'created_at' => $now, 'updated_at' => $now,
                    ])->all());
                }

                return $message;
            });
        } catch (QueryException $e) {
            // Deux rappels identiques au même instant : la contrainte unique source_key protège du doublon.
            if ($sourceKey && Message::where('source_key', $sourceKey)->exists()) {
                return null;
            }
            throw $e;
        }

        SendMessage::dispatch($message->id);

        return $message;
    }
}
