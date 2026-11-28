<?php

namespace Tests\Feature\Testimonies;

use App\Models\Department;
use App\Models\Site;
use App\Models\Testimony;
use App\Models\User;
use App\Models\WhatsappImport;
use App\Models\WhatsappMessage;
use App\Services\Testimonies\Transcription\Transcriber;
use App\Services\Testimonies\Transcription\TranscriptionResult;
use Database\Seeders\DepartmentTypeSeeder;
use Database\Seeders\MediaDepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class TestimonyModuleTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private User $member;

    private User $responsible;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        // Whisper remplacé par une fausse transcription (pas de Python en test).
        $this->app->instance(Transcriber::class, new class implements Transcriber
        {
            public function transcribe(string $absolutePath, string $model, ?string $language): TranscriptionResult
            {
                return new TranscriptionResult('Gloire à Dieu, je suis guérie.', 'fr', 42.4, $model);
            }
        });

        $this->seed(DepartmentTypeSeeder::class);
        Site::create(['name' => 'Maison Mére', 'is_headquarters' => true]);
        $this->seed(MediaDepartmentSeeder::class);

        $this->department = Department::where('name', 'Médias')->firstOrFail();
        $this->member = User::factory()->create(['role' => 'member']);
        $this->responsible = User::factory()->create(['role' => 'responsible']);
        $this->member->departments()->attach($this->department);
        $this->responsible->departments()->attach($this->department);
    }

    private function makeZip(string $chat, array $media = []): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'wa').'.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('Discussion WhatsApp avec Témoignages JS.txt', $chat);
        foreach ($media as $name) {
            $zip->addFromString($name, 'fake-audio-'.$name);
        }
        $zip->close();

        return new UploadedFile($path, 'WhatsApp Chat - Témoignages JS.zip', 'application/zip', null, true);
    }

    private function androidChat(): string
    {
        return file_get_contents(base_path('tests/Fixtures/whatsapp/android_fr.txt'));
    }

    private function importAndroid(): WhatsappImport
    {
        $this->actingAs($this->member)->post(route('testimonies.imports.store', $this->department), [
            'archive' => $this->makeZip($this->androidChat(), ['PTT-20261127-WA0003.opus', 'PTT-20261127-WA0004.opus', 'PTT-20261127-WA0005.opus']),
        ])->assertRedirect();

        return WhatsappImport::latest('id')->firstOrFail();
    }

    public function test_only_department_members_can_access_the_module(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->get(route('testimonies.dashboard', $this->department))->assertForbidden();
        $this->actingAs($this->member)->get(route('testimonies.dashboard', $this->department))->assertOk();

        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->get(route('testimonies.dashboard', $this->department))->assertOk();
    }

    public function test_module_is_refused_on_a_department_without_the_feature(): void
    {
        $other = Department::create(['name' => 'Accueil', 'site_id' => $this->department->site_id]);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get(route('testimonies.dashboard', $other))->assertForbidden();
    }

    public function test_import_parses_stores_media_and_suggests_testimonies(): void
    {
        $import = $this->importAndroid();

        $this->assertSame('completed', $import->status, (string) $import->error);
        $this->assertSame(16, $import->stat('messages_new'));
        $this->assertSame(3, $import->stat('media_found'));
        $this->assertSame(4, $import->stat('media_missing')); // WA0006 (image), WA0007, WA0008 + "<Médias omis>"
        $this->assertSame(2, $import->stat('announcements'));

        $audio = WhatsappMessage::where('media_filename', 'PTT-20261127-WA0003.opus')->first();
        $this->assertNotNull($audio->media_path);
        Storage::disk('local')->assertExists($audio->media_path);

        // Messages système écartés d'office.
        $this->assertSame(0, WhatsappMessage::where('type', 'system')->where('triage_status', 'pending')->count());
    }

    public function test_reimporting_skips_duplicates_and_adds_only_new_messages(): void
    {
        $this->importAndroid();

        // Même fichier : refusé.
        $this->actingAs($this->member)->post(route('testimonies.imports.store', $this->department), [
            'archive' => $this->makeZip($this->androidChat(), ['PTT-20261127-WA0003.opus', 'PTT-20261127-WA0004.opus', 'PTT-20261127-WA0005.opus']),
        ])->assertSessionHas('warning');

        // Export suivant de la même discussion, avec un nouveau message.
        $next = $this->androidChat()."28/11/2026 08:00 - Fatou: Nouveau témoignage demain\n";
        $this->actingAs($this->member)->post(route('testimonies.imports.store', $this->department), [
            'archive' => $this->makeZip($next),
        ]);

        $second = WhatsappImport::latest('id')->first();
        $this->assertSame(1, $second->stat('messages_new'));
        $this->assertSame(16, $second->stat('duplicates'));
        $this->assertSame(17, WhatsappMessage::count());
    }

    public function test_triage_creates_a_testimony_with_audios_and_transcription(): void
    {
        $this->importAndroid();
        $group = WhatsappMessage::where('suggested_witness', 'Azilar')->orderBy('sent_at')->pluck('id')->all();
        $this->assertCount(3, $group);

        $this->actingAs($this->member)->post(route('testimonies.triage.create', $this->department), [
            'message_ids' => $group,
            'witness_name' => 'Azilar',
        ])->assertSessionHas('created');

        $testimony = Testimony::with('audios')->firstOrFail();
        $this->assertSame('TEM-2026-11-0001', $testimony->reference);
        $this->assertSame('Azilar', $testimony->witness_name);
        $this->assertSame('Fatou', $testimony->posted_by);
        $this->assertSame('to_review', $testimony->status);
        $this->assertCount(2, $testimony->audios);
        $this->assertSame('done', $testimony->audios[0]->transcription_status);
        $this->assertSame('Gloire à Dieu, je suis guérie.', $testimony->audios[0]->transcription_raw);
        $this->assertSame(42, $testimony->audios[0]->duration_seconds);
        $this->assertSame(3, WhatsappMessage::where('triage_status', 'linked')->count());

        // La fiche, la liste et la recherche dans les transcriptions fonctionnent.
        $this->actingAs($this->member)->get(route('testimonies.show', [$this->department, $testimony]))->assertOk()->assertSee('Azilar');
        $this->actingAs($this->member)->get(route('testimonies.index', [$this->department, 'q' => 'guérie']))->assertOk()->assertSee('TEM-2026-11-0001');
        $this->actingAs($this->member)->get(route('testimonies.audios.stream', [$this->department, $testimony->audios[0]]))->assertOk();
    }

    public function test_written_testimony_content_excludes_the_announcement(): void
    {
        $this->importAndroid();
        $ids = WhatsappMessage::where('suggested_witness', 'sœur Marie Diop')->pluck('id')->all();

        $this->actingAs($this->member)->post(route('testimonies.triage.create', $this->department), ['message_ids' => $ids]);

        $testimony = Testimony::firstOrFail();
        $this->assertSame('sœur Marie Diop', $testimony->witness_name);
        $this->assertStringStartsWith('Je rends gloire à Dieu', $testimony->content);
        $this->assertStringNotContainsString('Témoignage de', $testimony->content);
    }

    public function test_manual_transcription_correction_keeps_whisper_raw_text(): void
    {
        $this->importAndroid();
        $ids = WhatsappMessage::where('suggested_witness', 'Azilar')->pluck('id')->all();
        $this->actingAs($this->member)->post(route('testimonies.triage.create', $this->department), ['message_ids' => $ids]);
        $testimony = Testimony::with('audios')->first();
        $audio = $testimony->audios[0];

        $this->actingAs($this->member)->put(route('testimonies.update', [$this->department, $testimony]), [
            'received_at' => $testimony->received_at->format('Y-m-d H:i'),
            'witness_name' => 'Azilar Mbemba',
            'transcriptions' => [$audio->id => 'Gloire à Dieu, je suis complètement guérie.'],
        ])->assertSessionHasNoErrors();

        $audio->refresh();
        $this->assertSame('Gloire à Dieu, je suis complètement guérie.', $audio->transcription);
        $this->assertSame('Gloire à Dieu, je suis guérie.', $audio->transcription_raw);
        $this->assertTrue($audio->isEdited());
        $this->assertSame('Azilar Mbemba', $testimony->fresh()->witness_name);
    }

    public function test_only_managers_validate_archive_and_delete(): void
    {
        $this->importAndroid();
        $ids = WhatsappMessage::where('suggested_witness', 'Azilar')->pluck('id')->all();
        $this->actingAs($this->member)->post(route('testimonies.triage.create', $this->department), ['message_ids' => $ids]);
        $testimony = Testimony::first();

        $this->actingAs($this->member)->patch(route('testimonies.status', [$this->department, $testimony]), ['status' => 'validated'])->assertForbidden();

        $this->actingAs($this->responsible)->patch(route('testimonies.status', [$this->department, $testimony]), ['status' => 'validated']);
        $this->assertSame('validated', $testimony->fresh()->status);
        $this->assertSame($this->responsible->id, $testimony->fresh()->validated_by);

        // Un membre ne modifie plus un témoignage validé.
        $this->actingAs($this->member)->put(route('testimonies.update', [$this->department, $testimony]), [
            'received_at' => now()->format('Y-m-d H:i'),
        ])->assertForbidden();

        $this->actingAs($this->responsible)->patch(route('testimonies.status', [$this->department, $testimony]), ['status' => 'archived']);
        $this->assertNotNull($testimony->fresh()->archived_at);

        // Suppression : les messages retournent dans le tri.
        $this->actingAs($this->member)->delete(route('testimonies.destroy', [$this->department, $testimony]))->assertForbidden();
        $this->actingAs($this->responsible)->delete(route('testimonies.destroy', [$this->department, $testimony]))->assertRedirect();
        $this->assertSoftDeleted($testimony);
        $this->assertSame(0, WhatsappMessage::where('triage_status', 'linked')->count());
    }

    public function test_ignore_and_restore_messages(): void
    {
        $this->importAndroid();
        $pendingBefore = WhatsappMessage::where('triage_status', 'pending')->count();

        $this->actingAs($this->member)->post(route('testimonies.triage.ignore-rest', $this->department));
        $this->assertSame(WhatsappMessage::where('is_candidate', true)->count(), WhatsappMessage::where('triage_status', 'pending')->count());

        $id = WhatsappMessage::where('triage_status', 'ignored')->where('type', 'text')->value('id');
        $this->actingAs($this->member)->post(route('testimonies.triage.restore', $this->department), ['message_ids' => [$id]]);
        $this->assertSame('pending', WhatsappMessage::find($id)->triage_status);
        $this->assertLessThan($pendingBefore, WhatsappMessage::where('triage_status', 'pending')->count());
    }

    public function test_all_module_pages_render(): void
    {
        $import = $this->importAndroid();
        $ids = WhatsappMessage::where('suggested_witness', 'Azilar')->pluck('id')->all();
        $this->actingAs($this->member)->post(route('testimonies.triage.create', $this->department), ['message_ids' => $ids]);

        foreach (['testimonies.dashboard', 'testimonies.index', 'testimonies.create', 'testimonies.imports.index'] as $route) {
            $this->actingAs($this->member)->get(route($route, $this->department))->assertOk();
        }
        foreach (['candidats', 'tous', 'ignores'] as $view) {
            $this->actingAs($this->member)->get(route('testimonies.triage.index', [$this->department, 'vue' => $view]))->assertOk();
        }
        $this->actingAs($this->member)->get(route('testimonies.imports.show', [$this->department, $import]))->assertOk();
        $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->assertSee('Témoignages');

        // Paramètres : responsables uniquement.
        $this->actingAs($this->member)->get(route('testimonies.settings.edit', $this->department))->assertForbidden();
        $this->actingAs($this->responsible)->get(route('testimonies.settings.edit', $this->department))->assertOk();
    }

    public function test_exports(): void
    {
        $this->importAndroid();
        $ids = WhatsappMessage::where('suggested_witness', 'Azilar')->pluck('id')->all();
        $this->actingAs($this->member)->post(route('testimonies.triage.create', $this->department), ['message_ids' => $ids]);
        Testimony::first()->update(['status' => 'validated']);

        $this->actingAs($this->member)->get(route('testimonies.exports.excel', $this->department))->assertOk();
        $this->actingAs($this->member)->get(route('testimonies.exports.pdf', [$this->department, 'month' => '2026-11']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->member)->get(route('testimonies.exports.audios', $this->department))->assertOk();
    }

    public function test_manual_testimony_and_settings(): void
    {
        $this->actingAs($this->responsible)->put(route('testimonies.settings.update', $this->department), [
            'reference_prefix' => 'tm',
            'announcement_keywords' => "témoignage\ntestimony",
            'detection_keywords' => 'miracle, guéri',
            'min_text_length' => 300,
            'grouping_window_minutes' => 20,
            'announcement_max_length' => 100,
            'whisper_model' => 'medium',
            'whisper_language' => 'fr',
            'whisper_enabled' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->member)->post(route('testimonies.store', $this->department), [
            'received_at' => '2026-10-05 10:00',
            'witness_name' => 'Jean',
            'content' => 'Le Seigneur a pourvu.',
        ])->assertRedirect();

        $this->assertSame('TM-2026-10-0001', Testimony::first()->reference);
    }
}
