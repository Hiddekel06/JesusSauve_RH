<?php

namespace Tests\Feature\Pta;

use App\Models\PtaActivity;
use App\Models\PtaAttachment;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PtaAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private Site $otherSite;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(PtaAttachment::DISK);
        $this->site = Site::factory()->create();
        $this->otherSite = Site::factory()->create();
        $this->admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
    }

    private function activity(array $attrs = []): PtaActivity
    {
        return PtaActivity::create($attrs + [
            'title' => 'Convention', 'level' => 'site', 'site_id' => $this->site->id,
            'start_date' => '2027-03-05', 'end_date' => '2027-03-05', 'status' => 'planned',
        ]);
    }

    public function test_manager_attaches_files_visible_in_activity_details(): void
    {
        $activity = $this->activity();

        $this->actingAs($this->admin)->post(route('pta.attachments.store', $activity), [
            'files' => [UploadedFile::fake()->create('programme.pdf', 300, 'application/pdf'), UploadedFile::fake()->image('affiche.jpg')],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonCount(2, 'attachments');

        $this->assertSame(2, $activity->attachments()->count());
        $pdf = $activity->attachments()->firstWhere('original_name', 'programme.pdf');
        Storage::disk(PtaAttachment::DISK)->assertExists($pdf->path);
        $this->assertStringStartsWith('pta-attachments/', $pdf->path);

        $json = $this->getJson(route('pta.events', ['start' => '2027-03-01', 'end' => '2027-04-01']))->assertOk()->json();
        $files = $json['activities'][$activity->id]['attachments'];
        $this->assertSame(['programme.pdf', 'affiche.jpg'], array_column($files, 'name'));
        $this->assertTrue($files[1]['image']);
    }

    public function test_members_who_see_the_activity_can_open_files_others_cannot(): void
    {
        $activity = $this->activity();
        $file = $activity->attachments()->create([
            'original_name' => 'programme.pdf', 'path' => UploadedFile::fake()->create('p.pdf', 10, 'application/pdf')->store('pta-attachments/'.$activity->id, PtaAttachment::DISK),
            'mime' => 'application/pdf', 'size' => 10240,
        ]);

        $member = User::factory()->create(['site_id' => $this->site->id, 'role' => 'member']);
        $outsider = User::factory()->create(['site_id' => $this->otherSite->id, 'role' => 'member']);

        $this->actingAs($member)->get(route('pta.attachments.show', $file))->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="programme.pdf"');
        $this->actingAs($member)->get(route('pta.attachments.show', [$file, 'telecharger' => 1]))->assertOk()->assertDownload('programme.pdf');
        $this->actingAs($outsider)->get(route('pta.attachments.show', $file))->assertForbidden();

        // Un simple membre ne peut ni ajouter ni retirer de fichier.
        $this->actingAs($member)->post(route('pta.attachments.store', $activity), ['files' => [UploadedFile::fake()->create('x.pdf', 10)]], ['Accept' => 'application/json'])
            ->assertForbidden();
        $this->actingAs($member)->deleteJson(route('pta.attachments.destroy', $file))->assertForbidden();
    }

    public function test_file_types_size_and_count_are_limited(): void
    {
        $activity = $this->activity();
        $post = fn (array $files) => $this->actingAs($this->admin)->post(route('pta.attachments.store', $activity), ['files' => $files], ['Accept' => 'application/json']);

        $post([UploadedFile::fake()->create('virus.exe', 10)])->assertUnprocessable();
        $post([UploadedFile::fake()->create('page.html', 10, 'text/html')])->assertUnprocessable();
        $post([UploadedFile::fake()->create('enorme.pdf', 11000, 'application/pdf')])->assertUnprocessable();

        $post(array_map(fn ($i) => UploadedFile::fake()->create("doc$i.pdf", 10, 'application/pdf'), range(1, 4)))->assertOk();
        $post([UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('files');
        $this->assertSame(4, $activity->attachments()->count());
    }

    public function test_removing_a_file_or_the_activity_deletes_stored_files(): void
    {
        $activity = $this->activity();
        $this->actingAs($this->admin)->post(route('pta.attachments.store', $activity), [
            'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertOk();
        [$a, $b] = $activity->attachments()->get()->all();

        $this->deleteJson(route('pta.attachments.destroy', $a))->assertOk();
        Storage::disk(PtaAttachment::DISK)->assertMissing($a->path);

        $this->deleteJson(route('pta.destroy', $activity))->assertOk();
        Storage::disk(PtaAttachment::DISK)->assertMissing($b->path);
        $this->assertSame(0, PtaAttachment::count());
    }
}
