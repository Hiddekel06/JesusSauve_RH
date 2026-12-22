<?php

namespace App\Jobs;

use App\Mail\MessageMail;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\PushSubscription;
use App\Services\Communication\CommunicationSettings;
use App\Services\Communication\PushSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Envoie un message à ses destinataires : push sur leurs appareils, puis SMS et email si demandés. */
class SendMessage implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public int $messageId) {}

    public function handle(CommunicationSettings $settings, PushSender $push): void
    {
        $message = Message::find($this->messageId);
        if (! $message || $message->status === 'sent') {
            return;
        }
        $message->update(['status' => 'sending']);

        $payload = [
            'title' => $message->title,
            'body' => $message->body,
            'url' => route('notifications.show', $message),
            'tag' => 'message-'.$message->id,
        ];
        $wantsSms = $message->usesChannel('sms');
        $wantsEmail = $message->usesChannel('email');
        $sms = $wantsSms && $settings->smsEnabled() ? $settings->smsSender() : null;
        $mailer = $wantsEmail && $settings->mailEnabled() ? $settings->mailer() : null;
        $smsText = $this->smsText($message);

        $message->recipients()->with('user:id,email,phone')->chunkById(200, function ($recipients) use ($message, $payload, $push, $settings, $wantsSms, $wantsEmail, $sms, $mailer, $smsText) {
            $subscriptions = PushSubscription::whereIn('user_id', $recipients->pluck('user_id'))->get();
            $pushResults = $push->deliver($subscriptions, $payload);
            $subsByUser = $subscriptions->groupBy('user_id');

            foreach ($recipients as $recipient) {
                /** @var MessageRecipient $recipient */
                $errors = [];
                $userSubs = $subsByUser->get($recipient->user_id, collect());
                $recipient->push_status = $userSubs->isEmpty() ? 'none'
                    : ($userSubs->contains(fn ($s) => $pushResults[$s->id] ?? false) ? 'sent' : 'failed');

                if ($wantsSms) {
                    $phone = $settings->normalizePhone($recipient->user?->phone);
                    if (! $phone) {
                        $recipient->sms_status = 'none';
                    } elseif (! $sms) {
                        $recipient->sms_status = 'failed';
                        $errors[] = 'SMS non configurés.';
                    } else {
                        try {
                            $sms->send($phone, $smsText);
                            $recipient->sms_status = 'sent';
                        } catch (Throwable $e) {
                            $recipient->sms_status = 'failed';
                            $errors[] = mb_substr($e->getMessage(), 0, 300);
                        }
                    }
                }

                if ($wantsEmail) {
                    $email = $recipient->user?->email;
                    if (! $email) {
                        $recipient->email_status = 'none';
                    } elseif (! $mailer) {
                        $recipient->email_status = 'failed';
                        $errors[] = 'Email non configuré.';
                    } else {
                        try {
                            $mailer->to($email)->send(new MessageMail($message));
                            $recipient->email_status = 'sent';
                        } catch (Throwable $e) {
                            $recipient->email_status = 'failed';
                            $errors[] = mb_substr($e->getMessage(), 0, 300);
                        }
                    }
                }

                $recipient->error = $errors ? implode(' · ', array_unique($errors)) : null;
                $recipient->save();
            }
        });

        $message->update(['status' => 'sent', 'sent_at' => now(), 'stats' => $this->stats($message)]);
    }

    public function failed(?Throwable $e): void
    {
        Message::whereKey($this->messageId)->update(['status' => 'sent', 'sent_at' => now()]);
    }

    private function smsText(Message $message): string
    {
        $text = $message->title.' : '.$message->body;

        return mb_strlen($text) > 459 ? mb_substr($text, 0, 456).'…' : $text;
    }

    private function stats(Message $message): array
    {
        $stats = [];
        foreach (['push', 'sms', 'email'] as $channel) {
            if (! $message->usesChannel($channel)) {
                continue;
            }
            $stats[$channel] = $message->recipients()->selectRaw("{$channel}_status as s, count(*) as n")
                ->groupBy("{$channel}_status")->pluck('n', 's')->map(fn ($n) => (int) $n)->all();
        }

        return $stats;
    }
}
