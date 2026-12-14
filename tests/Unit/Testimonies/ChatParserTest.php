<?php

namespace Tests\Unit\Testimonies;

use App\Services\Testimonies\WhatsApp\ChatParser;
use App\Services\Testimonies\WhatsApp\TestimonyDetector;
use Tests\TestCase;

class ChatParserTest extends TestCase
{
    private function parse(string $fixture): array
    {
        return (new ChatParser())->parse(file_get_contents(__DIR__.'/../../Fixtures/whatsapp/'.$fixture));
    }

    private function detector(): TestimonyDetector
    {
        return new TestimonyDetector(config('testimonies.defaults'));
    }

    public function test_android_export_is_parsed(): void
    {
        $parser = new ChatParser();
        $messages = $parser->parse(file_get_contents(__DIR__.'/../../Fixtures/whatsapp/android_fr.txt'));

        $this->assertSame('android', $parser->platform);
        $this->assertCount(16, $messages);

        // Messages système (chiffrement, création du groupe).
        $this->assertSame('system', $messages[0]->type);
        $this->assertSame('system', $messages[1]->type);

        // Annonce puis vocal joint.
        $this->assertSame('Fatou', $messages[2]->sender);
        $this->assertSame('Azilar témoignage', $messages[2]->body);
        $this->assertSame('2026-11-27 09:15', $messages[2]->sentAt->format('Y-m-d H:i'));
        $this->assertSame('audio', $messages[3]->type);
        $this->assertSame('PTT-20261127-WA0003.opus', $messages[3]->mediaFilename);

        // Message sur plusieurs lignes.
        $this->assertStringContainsString("chômage,\nj'ai enfin reçu", $messages[7]->body);
        $this->assertStringEndsWith('Merci pour vos prières !', $messages[7]->body);

        // Média omis, image avec légende, message supprimé, expéditeur = numéro.
        $this->assertTrue($messages[10]->mediaOmitted);
        $this->assertSame('image', $messages[11]->type);
        $this->assertSame('Photo du certificat', $messages[11]->body);
        $this->assertSame('deleted', $messages[12]->type);
        $this->assertSame('+221 77 123 45 67', $messages[13]->sender);
    }

    public function test_iphone_export_is_parsed(): void
    {
        $parser = new ChatParser();
        $messages = $parser->parse(file_get_contents(__DIR__.'/../../Fixtures/whatsapp/ios_fr.txt'));

        $this->assertSame('ios', $parser->platform);
        $this->assertCount(7, $messages);
        $this->assertSame('system', $messages[0]->type);
        $this->assertSame('2026-11-27 09:16:42', $messages[2]->sentAt->format('Y-m-d H:i:s'));
        $this->assertSame('audio', $messages[2]->type);
        $this->assertSame('00000012-AUDIO-2026-11-27-09-16-42.opus', $messages[2]->mediaFilename);
        $this->assertSame("Dieu a guéri mon dos\ndepuis dimanche !", $messages[4]->body);
        $this->assertSame('audio', $messages[5]->type);
        $this->assertTrue($messages[5]->mediaOmitted);
        // Le marqueur « modifié » est retiré.
        $this->assertSame('Merci pour le partage', $messages[6]->body);
    }

    public function test_english_12_hour_format_is_parsed(): void
    {
        $messages = $this->parse('android_en.txt');

        $this->assertSame('2026-11-27 09:15', $messages[0]->sentAt->format('Y-m-d H:i'));
        $this->assertSame('2026-11-27 21:16', $messages[1]->sentAt->format('Y-m-d H:i'));
        $this->assertSame('2026-11-27 00:30', $messages[2]->sentAt->format('Y-m-d H:i'));
        $this->assertSame('audio', $messages[1]->type);
        $this->assertTrue($messages[2]->mediaOmitted);
    }

    public function test_announcements_group_following_messages_and_extract_witness(): void
    {
        $messages = $this->parse('android_fr.txt');
        $results = $this->detector()->detect($messages);

        // « Azilar témoignage » + 2 vocaux de Fatou (le « Amen » de Moussa entre les deux ne coupe pas).
        $this->assertSame('announcement', $results[2]['reason']);
        $this->assertSame('Azilar', $results[2]['witness']);
        $this->assertSame('announced', $results[3]['reason']);
        $this->assertSame('announced', $results[5]['reason']);
        $this->assertSame($results[2]['group'], $results[5]['group']);
        $this->assertArrayNotHasKey(4, $results); // « Amen »

        // « Témoignage de sœur Marie Diop 🙌 » + texte qui suit.
        $this->assertSame('sœur Marie Diop', $results[6]['witness']);
        $this->assertSame('announced', $results[7]['reason']);

        // Hors annonce : vocal isolé et mot-clé ; rien pour l'annonce de réunion ni le message supprimé.
        $this->assertArrayNotHasKey(8, $results);
        $this->assertSame('audio', $results[9]['reason']);
        $this->assertArrayNotHasKey(12, $results);
        $this->assertSame('keyword', $results[13]['reason']);
    }

    public function test_witness_extraction_variants(): void
    {
        $detector = $this->detector();

        $this->assertSame('Azilar', $detector->extractWitness('Azilar témoignage'));
        $this->assertSame('frère Paul', $detector->extractWitness('Témoignage frère Paul'));
        $this->assertSame('Maman Rose', $detector->extractWitness('📢 TEMOIGNAGE DE Maman Rose :'));
        $this->assertNull($detector->extractWitness('Témoignage'));
        $this->assertNull($detector->extractWitness('Témoignage 🙏🙏'));
    }

    public function test_grouping_window_closes_the_announcement(): void
    {
        $content = "27/11/2026 09:00 - Fatou: Azilar témoignage\n"
            ."27/11/2026 11:00 - Fatou: PTT-20261127-WA0001.opus (fichier joint)\n";
        $results = $this->detector()->detect((new ChatParser())->parse($content));

        // Deux heures plus tard : le vocal n'est plus rattaché, mais reste suggéré seul.
        $this->assertSame('audio', $results[1]['reason']);
        $this->assertNull($results[1]['group']);
    }
}
