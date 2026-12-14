<?php

namespace App\Services\Testimonies\WhatsApp;

use Illuminate\Support\Str;

/**
 * Repère les messages qui ressemblent à des témoignages. Ne décide rien :
 * il fait des suggestions, la décision finale reste humaine (écran de tri).
 *
 * Règles :
 *  1. Annonce : message court contenant un mot-clé ("Azilar témoignage",
 *     "Témoignage de sœur Marie"). Le nom annoncé devient le témoin suggéré.
 *  2. Les messages suivants du MÊME expéditeur (texte, vocal, vidéo, image)
 *     postés dans la fenêtre de regroupement sont rattachés à l'annonce.
 *  3. Hors annonce : tout vocal, tout texte long et tout texte contenant
 *     un mot-clé de détection est proposé seul.
 */
class TestimonyDetector
{
    /** @var list<string> */
    private array $announcementKeywords;

    /** @var list<string> */
    private array $detectionKeywords;

    private int $minTextLength;

    private int $windowMinutes;

    private int $announcementMaxLength;

    /**
     * @param  array<string, mixed>  $settings  voir config('testimonies.defaults')
     */
    public function __construct(array $settings)
    {
        $this->announcementKeywords = $this->normalizeList($settings['announcement_keywords'] ?? []);
        $this->detectionKeywords = $this->normalizeList($settings['detection_keywords'] ?? []);
        $this->minTextLength = (int) ($settings['min_text_length'] ?? 250);
        $this->windowMinutes = (int) ($settings['grouping_window_minutes'] ?? 30);
        $this->announcementMaxLength = (int) ($settings['announcement_max_length'] ?? 120);
    }

    /**
     * @param  list<ParsedMessage>  $messages  dans l'ordre chronologique
     * @return array<int, array{reason: string, group: ?string, witness: ?string}> indexé comme $messages
     */
    public function detect(array $messages): array
    {
        $results = [];
        $open = null; // annonce en cours : ['group', 'sender', 'last', 'witness']

        foreach ($messages as $i => $message) {
            if ($message->isSystem()) {
                continue;
            }

            if ($this->isAnnouncement($message)) {
                $open = [
                    'group' => (string) Str::uuid(),
                    'sender' => $message->sender,
                    'last' => $message->sentAt,
                    'witness' => $this->extractWitness($message->body),
                ];
                $results[$i] = ['reason' => 'announcement', 'group' => $open['group'], 'witness' => $open['witness']];

                continue;
            }

            if ($open !== null
                && $message->sender === $open['sender']
                && in_array($message->type, ['text', 'audio', 'video', 'image'], true)
                && $open['last']->diffInMinutes($message->sentAt) <= $this->windowMinutes
            ) {
                $open['last'] = $message->sentAt;
                $results[$i] = ['reason' => 'announced', 'group' => $open['group'], 'witness' => $open['witness']];

                continue;
            }

            // La fenêtre est dépassée : l'annonce est close. (Les réactions des
            // autres membres entre-temps, "Amen", ne la ferment pas.)
            if ($open !== null && $open['last']->diffInMinutes($message->sentAt) > $this->windowMinutes) {
                $open = null;
            }

            if ($reason = $this->standaloneReason($message)) {
                $results[$i] = ['reason' => $reason, 'group' => null, 'witness' => null];
            }
        }

        return $results;
    }

    public function isAnnouncement(ParsedMessage $message): bool
    {
        if ($message->type !== 'text' || $message->body === '' || mb_strlen($message->body) > $this->announcementMaxLength) {
            return false;
        }

        $text = $this->normalize($message->body);
        foreach ($this->announcementKeywords as $keyword) {
            if (preg_match('/(^|\W)' . preg_quote($keyword, '/') . '($|\W)/u', $text)) {
                return true;
            }
        }

        return false;
    }

    /**
     * "Azilar témoignage" -> "Azilar" ; "Témoignage de sœur Marie 🙏" -> "sœur Marie" ; "Témoignage" -> null.
     */
    public function extractWitness(string $body): ?string
    {
        $text = $body;
        foreach ($this->announcementKeywords as $keyword) {
            // Comparaison insensible aux accents : on construit un motif tolérant.
            $pattern = '/' . $this->accentInsensitivePattern($keyword) . 's?/iu';
            $text = preg_replace($pattern, ' ', $text);
        }

        // Retire emojis, ponctuation et chiffres ; garde lettres, apostrophes, tirets et points.
        $text = preg_replace("/[^\p{L}\p{M}\s'’.\-]/u", ' ', $text);
        $text = preg_replace('/\s+/u', ' ', trim($text));

        // Mots de liaison en début/fin : "de", "du", "d'", "la", "le", "audio", "vocal", "suivant"...
        $text = preg_replace("/^(?:(?:de|du|des|d'|d’|la|le|les|par|pour|voici|un|une|audio|vocal|ecrit|écrit)\s*)+/iu", '', $text);
        $text = preg_replace("/(?:\s+(?:suivant|suivante|ci-dessous|ci-après|audio|vocal|en|du|jour))+$/iu", '', $text);
        $text = trim($text, " .-'’");

        if (mb_strlen($text) < 2 || mb_strlen($text) > 60 || ! preg_match('/\p{L}/u', $text)) {
            return null;
        }

        return $text;
    }

    private function standaloneReason(ParsedMessage $message): ?string
    {
        if ($message->type === 'audio') {
            return 'audio';
        }

        if ($message->type !== 'text' || $message->body === '') {
            return null;
        }

        if (mb_strlen($message->body) >= $this->minTextLength) {
            return 'long_text';
        }

        $text = $this->normalize($message->body);
        foreach ($this->detectionKeywords as $keyword) {
            if (str_contains($text, $keyword)) {
                return 'keyword';
            }
        }

        return null;
    }

    private function normalize(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }

    /**
     * @param  array<int, mixed>  $list
     * @return list<string>
     */
    private function normalizeList(array $list): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($k) => $this->normalize(trim((string) $k)),
            $list
        ))));
    }

    private function accentInsensitivePattern(string $asciiKeyword): string
    {
        $map = ['a' => '[aàâä]', 'e' => '[eéèêë]', 'i' => '[iîï]', 'o' => '[oôö]', 'u' => '[uùûü]', 'c' => '[cç]'];
        $out = '';
        foreach (mb_str_split($asciiKeyword) as $char) {
            $out .= $map[$char] ?? preg_quote($char, '/');
        }

        return $out;
    }
}
