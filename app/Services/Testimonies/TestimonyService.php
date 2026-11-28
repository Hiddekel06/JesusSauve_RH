<?php

namespace App\Services\Testimonies;

use App\Jobs\TranscribeTestimonyAudio;
use App\Models\Department;
use App\Models\Testimony;
use App\Models\TestimonyAudio;
use App\Models\TestimonySetting;
use App\Models\User;
use App\Models\WhatsappMessage;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TestimonyService
{
    /**
     * Crée un témoignage à partir de messages WhatsApp sélectionnés dans l'écran de tri.
     *
     * @param  list<int>  $messageIds
     * @param  array{witness_name?: ?string, testimony_category_id?: ?int, posted_by?: ?string}  $attributes
     */
    public function createFromMessages(Department $department, array $messageIds, array $attributes, User $user): Testimony
    {
        $testimony = DB::transaction(function () use ($department, $messageIds, $attributes, $user) {
            /** @var Collection<int, WhatsappMessage> $messages */
            $messages = WhatsappMessage::where('department_id', $department->id)
                ->whereIn('id', $messageIds)
                ->where('triage_status', 'pending')
                ->orderBy('sent_at')->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($messages->isEmpty()) {
                throw ValidationException::withMessages(['message_ids' => 'Ces messages ont déjà été traités.']);
            }

            // Le contenu écrit = les textes, sans la simple annonce ("Azilar témoignage").
            $content = $messages
                ->filter(fn ($m) => $m->type === 'text' && $m->candidate_reason !== 'announcement' && $m->body)
                ->pluck('body')
                ->implode("\n\n");

            // Les légendes éventuelles des médias complètent le texte.
            $captions = $messages->filter(fn ($m) => $m->type !== 'text' && $m->body)->pluck('body')->implode("\n");
            $content = trim($content."\n\n".$captions);

            $witness = $attributes['witness_name']
                ?? $messages->pluck('suggested_witness')->filter()->first();

            $testimony = Testimony::create([
                'department_id' => $department->id,
                'reference' => $this->nextReference($department, $messages->first()->sent_at),
                'received_at' => $messages->first()->sent_at,
                'posted_by' => $attributes['posted_by'] ?? $messages->first()->sender,
                'witness_name' => $witness ?: null,
                'content' => $content !== '' ? $content : null,
                'testimony_category_id' => $attributes['testimony_category_id'] ?? null,
                'status' => Testimony::STATUS_TO_REVIEW,
                'source' => 'whatsapp',
                'created_by' => $user->id,
            ]);

            $position = 0;
            foreach ($messages->where('type', 'audio') as $message) {
                if ($message->media_path === null) {
                    continue; // vocal absent de l'export : signalé sur la fiche via les messages liés
                }
                $testimony->audios()->create([
                    'whatsapp_message_id' => $message->id,
                    'path' => $message->media_path,
                    'original_name' => $message->media_filename ?? basename($message->media_path),
                    'mime' => $this->mimeFor($message->media_path),
                    'size' => Storage::disk(config('testimonies.disk'))->size($message->media_path),
                    'hash' => $message->media_hash,
                    'position' => $position++,
                    'transcription_status' => 'pending',
                ]);
            }

            WhatsappMessage::whereIn('id', $messages->pluck('id'))
                ->update(['triage_status' => 'linked', 'testimony_id' => $testimony->id]);

            return $testimony;
        });

        $this->queueTranscriptions($testimony);

        return $testimony;
    }

    /**
     * Témoignage saisi à la main (reçu hors WhatsApp), avec audio facultatif.
     *
     * @param  array<string, mixed>  $data
     */
    public function createManual(Department $department, array $data, ?UploadedFile $audio, User $user): Testimony
    {
        $testimony = DB::transaction(function () use ($department, $data, $audio, $user) {
            $receivedAt = \Illuminate\Support\Carbon::parse($data['received_at']);
            $testimony = Testimony::create([
                'department_id' => $department->id,
                'reference' => $this->nextReference($department, $receivedAt),
                'received_at' => $receivedAt,
                'posted_by' => $data['posted_by'] ?? null,
                'witness_name' => $data['witness_name'] ?? null,
                'content' => $data['content'] ?? null,
                'testimony_category_id' => $data['testimony_category_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => Testimony::STATUS_TO_REVIEW,
                'source' => 'manual',
                'created_by' => $user->id,
            ]);

            if ($audio) {
                $this->attachUploadedAudio($testimony, $audio);
            }

            return $testimony;
        });

        $this->queueTranscriptions($testimony);

        return $testimony;
    }

    public function attachUploadedAudio(Testimony $testimony, UploadedFile $file): TestimonyAudio
    {
        $hash = hash_file('sha256', $file->getRealPath());
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = sprintf('%s/%d/media/%s/%s.%s', config('testimonies.root'), $testimony->department_id, substr($hash, 0, 2), $hash, $ext);

        $disk = Storage::disk(config('testimonies.disk'));
        if (! $disk->exists($path)) {
            $disk->putFileAs(dirname($path), $file, basename($path));
        }

        return $testimony->audios()->create([
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'hash' => $hash,
            'position' => (int) $testimony->audios()->max('position') + 1,
            'transcription_status' => 'pending',
        ]);
    }

    /**
     * Suppression (réversible) : les messages WhatsApp liés retournent dans le tri.
     */
    public function delete(Testimony $testimony): void
    {
        DB::transaction(function () use ($testimony) {
            WhatsappMessage::where('testimony_id', $testimony->id)
                ->update(['triage_status' => 'pending', 'testimony_id' => null]);
            $testimony->delete();
        });
    }

    public function queueTranscriptions(Testimony $testimony): void
    {
        $settings = TestimonySetting::for($testimony->department)->values();

        foreach ($testimony->audios()->where('transcription_status', 'pending')->get() as $audio) {
            if (! $settings['whisper_enabled']) {
                $audio->update(['transcription_status' => 'disabled']);
            } elseif ($settings['whisper_auto']) {
                TranscribeTestimonyAudio::dispatch($audio->id);
            }
        }
    }

    /**
     * Référence lisible et unique : PRÉFIXE-AAAA-MM-0001 (numérotée par mois de réception).
     */
    public function nextReference(Department $department, CarbonInterface $date): string
    {
        $prefix = strtoupper(trim(TestimonySetting::for($department)->value('reference_prefix', 'TEM'))) ?: 'TEM';
        $base = sprintf('%s-%s-', $prefix, $date->format('Y-m'));

        $last = Testimony::withTrashed()
            ->where('reference', 'like', $base.'%')
            ->lockForUpdate()
            ->pluck('reference')
            ->map(fn ($ref) => (int) substr($ref, strlen($base)))
            ->max() ?? 0;

        return $base.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    private function mimeFor(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'opus', 'ogg', 'oga' => 'audio/ogg',
            'm4a', 'aac' => 'audio/mp4',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'amr' => 'audio/amr',
            'weba' => 'audio/webm',
            default => 'application/octet-stream',
        };
    }
}
