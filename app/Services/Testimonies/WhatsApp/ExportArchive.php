<?php

namespace App\Services\Testimonies\WhatsApp;

use RuntimeException;
use ZipArchive;

/**
 * Accès au contenu d'un export WhatsApp : archive .zip (texte + médias)
 * ou simple fichier .txt (export "sans médias").
 */
class ExportArchive
{
    private ?ZipArchive $zip = null;

    private ?string $chatEntry = null;

    /** @var array<string, string> nom de fichier en minuscules => nom de l'entrée dans le zip */
    private array $media = [];

    public function __construct(private string $path)
    {
        if (! is_file($path)) {
            throw new RuntimeException("Fichier introuvable : {$path}");
        }

        if ($this->isZip($path)) {
            $this->openZip();
        }
    }

    public function chatText(): string
    {
        if ($this->zip === null) {
            return (string) file_get_contents($this->path);
        }

        $content = $this->zip->getFromName($this->chatEntry);
        if ($content === false) {
            throw new RuntimeException('Impossible de lire la discussion dans l\'archive.');
        }

        return $content;
    }

    public function hasMedia(string $filename): bool
    {
        return isset($this->media[mb_strtolower(basename($filename))]);
    }

    /**
     * Extrait un média vers un fichier temporaire et renvoie son chemin (à supprimer par l'appelant).
     */
    public function extractMediaToTemp(string $filename): ?string
    {
        $entry = $this->media[mb_strtolower(basename($filename))] ?? null;
        if ($entry === null || $this->zip === null) {
            return null;
        }

        $stream = $this->zip->getStream($entry);
        if ($stream === false) {
            return null;
        }

        $temp = tempnam(sys_get_temp_dir(), 'wamedia_');
        $out = fopen($temp, 'wb');
        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);

        return $temp;
    }

    public function mediaCount(): int
    {
        return count($this->media);
    }

    public function close(): void
    {
        $this->zip?->close();
        $this->zip = null;
    }

    private function isZip(string $path): bool
    {
        $handle = fopen($path, 'rb');
        $magic = fread($handle, 4);
        fclose($handle);

        return $magic === "PK\x03\x04";
    }

    private function openZip(): void
    {
        $zip = new ZipArchive();
        if ($zip->open($this->path) !== true) {
            throw new RuntimeException('Archive .zip illisible ou corrompue.');
        }
        $this->zip = $zip;

        $texts = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = $stat['name'];
            if (str_ends_with($name, '/') || str_starts_with(basename($name), '.') || str_contains($name, '__MACOSX')) {
                continue;
            }

            if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'txt') {
                $texts[$name] = $stat['size'];
            }
            $this->media[mb_strtolower(basename($name))] = $name;
        }

        if ($texts === []) {
            throw new RuntimeException('Aucun fichier de discussion (.txt) dans l\'archive. Exportez la discussion depuis WhatsApp : ⋮ > Plus > Exporter la discussion.');
        }

        // iPhone : _chat.txt ; Android : "Discussion WhatsApp avec X.txt" / "WhatsApp Chat with X.txt".
        $preferred = array_filter(array_keys($texts), fn ($n) => preg_match('/(_chat\.txt$|whatsapp)/i', basename($n)));
        if ($preferred !== []) {
            $this->chatEntry = reset($preferred);
        } else {
            arsort($texts);
            $this->chatEntry = array_key_first($texts);
        }

        unset($this->media[mb_strtolower(basename($this->chatEntry))]);
    }
}
