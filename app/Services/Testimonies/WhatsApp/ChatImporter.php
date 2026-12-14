<?php

namespace App\Services\Testimonies\WhatsApp;

use App\Models\TestimonySetting;
use App\Models\WhatsappImport;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Traite un export WhatsApp déjà stocké : lecture, dédoublonnage, copie des
 * médias, détection des témoignages probables, rapport.
 *
 * Ré-importer un export plus récent de la même discussion est prévu : seuls
 * les messages jamais vus sont ajoutés (empreinte unique par message).
 */
class ChatImporter
{
    public function __construct(private ChatParser $parser) {}

    public function run(WhatsappImport $import): void
    {
        $import->update(['status' => 'processing', 'started_at' => now(), 'error' => null]);
        $disk = Storage::disk(config('testimonies.disk'));
        $archive = null;

        try {
            $department = $import->department;
            $settings = TestimonySetting::for($department)->values();

            $archive = new ExportArchive($disk->path($import->archive_path));
            $messages = $this->parser->parse($archive->chatText(), config('app.timezone'));

            if ($messages === []) {
                throw new RuntimeException('Aucun message reconnu dans le fichier. Vérifiez qu\'il s\'agit bien d\'un export de discussion WhatsApp.');
            }

            // Détection sur toute la discussion (contexte complet), appliquée aux seuls nouveaux messages.
            $detections = (new TestimonyDetector($settings))->detect($messages);

            $known = WhatsappMessage::where('department_id', $department->id)
                ->pluck('fingerprint')->flip()->all();

            $stats = [
                'messages_total' => count($messages),
                'messages_new' => 0,
                'duplicates' => 0,
                'system' => 0,
                'media_found' => 0,
                'media_missing' => 0,
                'audios' => 0,
                'candidates' => 0,
                'announcements' => 0,
                'archive_media' => $archive->mediaCount(),
            ];

            $occurrences = [];
            $rows = [];
            $now = now();

            foreach ($messages as $i => $message) {
                $key = $this->fingerprintKey($message);
                $occurrence = $occurrences[$key] = ($occurrences[$key] ?? -1) + 1;
                $fingerprint = hash('sha256', $key.'|'.$occurrence);

                if (isset($known[$fingerprint])) {
                    $stats['duplicates']++;

                    continue;
                }
                $known[$fingerprint] = true;
                $stats['messages_new']++;

                [$mediaPath, $mediaHash, $mediaMissing] = [null, null, false];
                if ($message->isMedia()) {
                    [$mediaPath, $mediaHash] = $this->storeMedia($archive, $message, $department->id);
                    $mediaMissing = $mediaPath === null;
                    $stats[$mediaMissing ? 'media_missing' : 'media_found']++;
                }
                if ($message->type === 'audio') {
                    $stats['audios']++;
                }
                if ($message->isSystem()) {
                    $stats['system']++;
                }

                $detection = $detections[$i] ?? null;
                if ($detection !== null) {
                    $stats['candidates']++;
                    if ($detection['reason'] === 'announcement') {
                        $stats['announcements']++;
                    }
                }

                $rows[] = [
                    'department_id' => $department->id,
                    'whatsapp_import_id' => $import->id,
                    'sent_at' => $message->sentAt->format('Y-m-d H:i:s'),
                    'sender' => $message->sender !== null ? Str::limit($message->sender, 250, '') : null,
                    'body' => $message->body !== '' ? $message->body : null,
                    'type' => $message->type,
                    'media_filename' => $message->mediaFilename !== null ? Str::limit($message->mediaFilename, 250, '') : null,
                    'media_path' => $mediaPath,
                    'media_hash' => $mediaHash,
                    'media_missing' => $mediaMissing,
                    'fingerprint' => $fingerprint,
                    'is_candidate' => $detection !== null,
                    'candidate_reason' => $detection['reason'] ?? null,
                    'suggested_group' => $detection['group'] ?? null,
                    'suggested_witness' => $detection['witness'] ?? null,
                    // Messages système / supprimés : écartés d'office du tri.
                    'triage_status' => $message->isSystem() ? 'ignored' : 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) >= 500) {
                    WhatsappMessage::insertOrIgnore($rows);
                    $rows = [];
                }
            }

            if ($rows !== []) {
                WhatsappMessage::insertOrIgnore($rows);
            }

            $import->update([
                'status' => 'completed',
                'platform' => $this->parser->platform,
                'stats' => $stats,
                'period_start' => $messages[0]->sentAt,
                'period_end' => end($messages)->sentAt,
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $import->update(['status' => 'failed', 'error' => $e->getMessage(), 'finished_at' => now()]);

            throw $e;
        } finally {
            $archive?->close();
        }
    }

    /**
     * Clé stable d'un message d'un export à l'autre. On ignore volontairement :
     *  - les secondes (Android ne les donne pas, iPhone oui) ;
     *  - le nom du fichier média (numéroté différemment à chaque export iPhone)
     *    et la nature exacte du média (absent d'un export "sans médias").
     * Le compteur d'occurrence ajouté ensuite distingue deux vocaux envoyés dans la même minute.
     */
    private function fingerprintKey(ParsedMessage $message): string
    {
        $type = $message->isMedia() ? 'media' : $message->type;
        $body = $message->isMedia() ? '' : preg_replace('/\s+/u', ' ', mb_strtolower(trim($message->body)));

        return implode('|', [
            $message->sentAt->format('Y-m-d H:i'),
            mb_strtolower(trim((string) $message->sender)),
            $type,
            $body,
        ]);
    }

    /**
     * Copie le média (original, non modifié) dans le stockage privé, nommé par son empreinte.
     *
     * @return array{0: ?string, 1: ?string} [chemin, sha256]
     */
    private function storeMedia(ExportArchive $archive, ParsedMessage $message, int $departmentId): array
    {
        if ($message->mediaOmitted || $message->mediaFilename === null) {
            return [null, null];
        }

        $temp = $archive->extractMediaToTemp($message->mediaFilename);
        if ($temp === null) {
            return [null, null];
        }

        try {
            $hash = hash_file('sha256', $temp);
            $ext = strtolower(pathinfo($message->mediaFilename, PATHINFO_EXTENSION)) ?: 'bin';
            $path = sprintf('%s/%d/media/%s/%s.%s', config('testimonies.root'), $departmentId, substr($hash, 0, 2), $hash, $ext);

            $disk = Storage::disk(config('testimonies.disk'));
            if (! $disk->exists($path)) {
                $stream = fopen($temp, 'rb');
                $disk->writeStream($path, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            return [$path, $hash];
        } finally {
            @unlink($temp);
        }
    }
}
