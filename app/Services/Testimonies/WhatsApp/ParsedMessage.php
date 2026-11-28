<?php

namespace App\Services\Testimonies\WhatsApp;

use Carbon\CarbonImmutable;

/**
 * Un message lu dans le fichier texte d'un export WhatsApp.
 */
final class ParsedMessage
{
    public function __construct(
        public CarbonImmutable $sentAt,
        public ?string $sender,
        public string $body,
        /** text, audio, image, video, document, sticker, media, system, deleted */
        public string $type = 'text',
        public ?string $mediaFilename = null,
        /** Le média a été exclu de l'export ("<Médias omis>"). */
        public bool $mediaOmitted = false,
    ) {}

    public function isMedia(): bool
    {
        return in_array($this->type, ['audio', 'image', 'video', 'document', 'sticker', 'media'], true);
    }

    public function isSystem(): bool
    {
        return in_array($this->type, ['system', 'deleted'], true);
    }
}
