<?php

namespace App\Services\Communication;

use App\Models\PushSubscription;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Envoi des notifications push (Web Push, protocole standard des navigateurs et des PWA). */
class PushSender
{
    public function __construct(private CommunicationSettings $settings) {}

    /**
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @return array<int, bool> succès par id d'abonnement
     */
    public function deliver(Collection $subscriptions, array $payload): array
    {
        if ($subscriptions->isEmpty()) {
            return [];
        }

        $webPush = new WebPush(['VAPID' => $this->settings->vapid()], ['TTL' => 86400, 'urgency' => 'normal'], 20);
        $byEndpoint = $subscriptions->keyBy('endpoint');
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($subscriptions as $sub) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->public_key,
                'authToken' => $sub->auth_token,
                'contentEncoding' => $sub->content_encoding,
            ]), $json);
        }

        $results = [];
        foreach ($webPush->flush() as $report) {
            $sub = $byEndpoint->get($report->getEndpoint());
            if (! $sub) {
                continue;
            }
            $results[$sub->id] = $report->isSuccess();
            // Appareil désinscrit ou navigateur réinstallé : on oublie l'abonnement.
            if ($report->isSubscriptionExpired()) {
                $sub->delete();
            }
        }

        return $results;
    }
}
