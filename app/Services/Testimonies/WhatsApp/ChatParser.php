<?php

namespace App\Services\Testimonies\WhatsApp;

use Carbon\CarbonImmutable;

/**
 * Lit le fichier texte d'un export WhatsApp (Android ou iPhone, FR ou EN).
 *
 * Formats reconnus (exemples) :
 *   Android : 27/11/2026 21:20 - Azilar: Témoignage
 *             11/27/26, 9:20 PM - Azilar: Testimony
 *             PTT-20261127-WA0003.opus (fichier joint)
 *   iPhone  : [27/11/2026 21:20:27] Azilar: Témoignage
 *             [27/11/2026, 21:20:27] Azilar: ‎<pièce jointe : 00000012-AUDIO-2026-11-27-21-20-27.opus>
 *
 * Une ligne qui ne commence pas par une date est la suite du message précédent.
 */
class ChatParser
{
    private const INVISIBLE = '/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u';

    private const DATE = '(?<d1>\d{1,4})[\/.\-](?<d2>\d{1,2})[\/.\-](?<d3>\d{1,4})';

    private const TIME = '(?<h>\d{1,2})[:.h](?<i>\d{2})(?:[:.](?<s>\d{2}))?(?:\s?(?<ampm>[AaPp]\.?\s?[Mm]\.?))?';

    private const IOS_HEADER = '/^\[' . self::DATE . ',?\s+' . self::TIME . '\]\s(?<rest>.*)$/su';

    private const ANDROID_HEADER = '/^' . self::DATE . ',?\s+(?:à\s+)?' . self::TIME . '\s+[-–]\s(?<rest>.*)$/su';

    private const AUDIO_EXT = ['opus', 'ogg', 'oga', 'm4a', 'mp3', 'aac', 'wav', 'amr', 'weba'];
    private const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic'];
    private const VIDEO_EXT = ['mp4', '3gp', 'mov', 'mkv', 'avi'];

    /** Plateforme détectée lors du dernier parse() : android, ios ou null. */
    public ?string $platform = null;

    /**
     * @return list<ParsedMessage>
     */
    public function parse(string $content, string $timezone = 'UTC'): array
    {
        $lines = explode("\n", $this->normalize($content));

        // 1er passage : repérer les en-têtes pour déterminer l'ordre jour/mois.
        $headers = [];
        $iosCount = 0;
        foreach ($lines as $index => $line) {
            // On ne retire que les caractères invisibles de début de ligne : celui placé
            // après "Expéditeur: " sert à repérer les messages système iPhone.
            $clean = preg_replace('/^[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]+/u', '', $line);
            if (preg_match(self::IOS_HEADER, $clean, $m)) {
                $headers[$index] = $m;
                $iosCount++;
            } elseif (preg_match(self::ANDROID_HEADER, $clean, $m)) {
                $headers[$index] = $m;
            }
        }

        $this->platform = $headers === [] ? null : ($iosCount > count($headers) / 2 ? 'ios' : 'android');
        $dateOrder = $this->guessDateOrder($headers);

        // 2e passage : construire les messages (avec les lignes de continuation).
        $raw = [];
        $current = null;
        foreach ($lines as $index => $line) {
            if (isset($headers[$index])) {
                if ($current !== null) {
                    $raw[] = $current;
                }
                $m = $headers[$index];
                $current = [
                    'sentAt' => $this->buildDate($m, $dateOrder, $timezone),
                    'rest' => $m['rest'],
                ];
            } elseif ($current !== null) {
                $current['rest'] .= "\n" . $line;
            }
        }
        if ($current !== null) {
            $raw[] = $current;
        }

        $messages = [];
        foreach ($raw as $item) {
            if ($item['sentAt'] === null) {
                continue;
            }
            $messages[] = $this->buildMessage($item['sentAt'], rtrim($item['rest']));
        }

        return $messages;
    }

    private function normalize(string $content): string
    {
        // Encodages exotiques (UTF-16 avec BOM, ANSI) -> UTF-8.
        if (str_starts_with($content, "\xFF\xFE") || str_starts_with($content, "\xFE\xFF")) {
            $content = mb_convert_encoding($content, 'UTF-8', 'UTF-16');
        } elseif (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $content = preg_replace('/^\x{FEFF}/u', '', $content);
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        // Espaces insécables (fréquents avant AM/PM ou dans les dates iOS).
        return str_replace(["\u{202F}", "\u{00A0}"], ' ', $content);
    }

    /**
     * @param  array<int, array<string, string>>  $headers
     */
    private function guessDateOrder(array $headers): string
    {
        $dmy = 0;
        $mdy = 0;
        foreach ($headers as $m) {
            if (strlen($m['d1']) === 4) {
                return 'ymd';
            }
            if ((int) $m['d1'] > 12) {
                $dmy++;
            } elseif ((int) $m['d2'] > 12) {
                $mdy++;
            }
        }

        // Par défaut jour/mois (format français).
        return $mdy > $dmy ? 'mdy' : 'dmy';
    }

    /**
     * @param  array<string, string>  $m
     */
    private function buildDate(array $m, string $order, string $timezone): ?CarbonImmutable
    {
        [$a, $b, $c] = [(int) $m['d1'], (int) $m['d2'], (int) $m['d3']];
        [$year, $month, $day] = match ($order) {
            'ymd' => [$a, $b, $c],
            'mdy' => [$c, $a, $b],
            default => [$c, $b, $a],
        };
        if ($year < 100) {
            $year += 2000;
        }

        $hour = (int) $m['h'];
        $ampm = strtolower(str_replace(['.', ' '], '', $m['ampm'] ?? ''));
        if ($ampm === 'pm' && $hour < 12) {
            $hour += 12;
        } elseif ($ampm === 'am' && $hour === 12) {
            $hour = 0;
        }

        if (! checkdate($month, $day, $year) || $hour > 23) {
            return null;
        }

        return CarbonImmutable::create($year, $month, $day, $hour, (int) $m['i'], (int) ($m['s'] ?? 0), $timezone);
    }

    private function buildMessage(CarbonImmutable $sentAt, string $rest): ParsedMessage
    {
        // "Expéditeur: contenu". Sans ":" c'est un message système (ajout d'un membre, etc.).
        if (! preg_match('/^(?<sender>[^:\n]{1,100}?):\s(?<body>.*)$/su', $rest, $m)) {
            return new ParsedMessage($sentAt, null, preg_replace(self::INVISIBLE, '', $rest), 'system');
        }

        $sender = trim(preg_replace(self::INVISIBLE, '', $m['sender']));
        $rawBody = $m['body'];
        $body = trim(preg_replace(self::INVISIBLE, '', $rawBody));

        // Marqueur "modifié" : sans intérêt et rendrait le dédoublonnage instable.
        $body = trim(preg_replace('/\s*<\s*(ce message a été modifié|this message was edited|message modifié)\s*>$/iu', '', $body));

        if (preg_match('/^(ce message a été supprimé|vous avez supprimé ce message|this message was deleted|you deleted this message)\.?$/iu', $body)) {
            return new ParsedMessage($sentAt, $sender, $body, 'deleted');
        }

        // Pièce jointe iPhone : <pièce jointe : fichier.opus> / <attached: fichier.opus>
        if (preg_match('/^<\s*(?:attached|pi[eè]ce jointe|fichier joint|joint)\s*:\s*(?<file>[^>]+?)\s*>\s*(?<caption>.*)$/isu', $body, $a)) {
            return $this->mediaMessage($sentAt, $sender, $a['file'], $a['caption']);
        }

        // Pièce jointe Android : fichier.opus (fichier joint)
        if (preg_match('/^(?<file>[^\s<>]+\.[a-z0-9]{2,5})\s+\((?:fichier joint|file attached|pi[eè]ce jointe|archivo adjunto|arquivo anexado|datei angehängt)\)\s*(?<caption>.*)$/isu', $body, $a)) {
            return $this->mediaMessage($sentAt, $sender, $a['file'], $a['caption']);
        }

        // Média exclu de l'export : <Médias omis>, audio omis, image absente, ...
        if (preg_match('/^<?\s*(?<kind>m[ée]dias?|media|audio|image|photo|vid[ée]o|sticker|autocollant|document|gif|fichier)\s+(?:omis|omise?s?|omitted|absente?|exclue?s?|manquante?)\s*>?$/iu', $body, $o)) {
            return new ParsedMessage($sentAt, $sender, '', $this->kindToType($o['kind']), null, true);
        }

        // iOS préfixe les messages système d'un caractère invisible (chiffrement, création du groupe...).
        if (preg_match('/^' . "\u{200E}" . '/u', ltrim($rawBody))) {
            return new ParsedMessage($sentAt, $sender, $body, 'system');
        }

        return new ParsedMessage($sentAt, $sender, $body, 'text');
    }

    private function mediaMessage(CarbonImmutable $sentAt, string $sender, string $file, string $caption): ParsedMessage
    {
        $file = trim($file);

        return new ParsedMessage($sentAt, $sender, trim($caption), $this->typeFromFilename($file), $file);
    }

    public function typeFromFilename(string $file): string
    {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $name = strtoupper(basename($file));

        return match (true) {
            in_array($ext, self::AUDIO_EXT, true), str_starts_with($name, 'PTT-'), str_contains($name, '-AUDIO-') => 'audio',
            $ext === 'webp' && str_starts_with($name, 'STK-'), str_contains($name, '-STICKER-') => 'sticker',
            in_array($ext, self::IMAGE_EXT, true) => 'image',
            in_array($ext, self::VIDEO_EXT, true) => 'video',
            default => 'document',
        };
    }

    private function kindToType(string $kind): string
    {
        $kind = mb_strtolower($kind);

        return match (true) {
            $kind === 'audio' => 'audio',
            in_array($kind, ['image', 'photo', 'gif'], true) => 'image',
            str_starts_with($kind, 'vid') => 'video',
            in_array($kind, ['sticker', 'autocollant'], true) => 'sticker',
            $kind === 'document', $kind === 'fichier' => 'document',
            default => 'media',
        };
    }
}
