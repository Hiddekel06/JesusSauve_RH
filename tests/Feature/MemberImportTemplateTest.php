<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MemberImportTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_downloads_fills_and_imports_back(): void
    {
        $site = Site::factory()->create(['name' => 'Maison Mère']);
        $admin = User::factory()->create(['site_id' => $site->id, 'role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('members.import-template'));
        $response->assertOk()->assertDownload('modele_import_membres.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        $book = IOFactory::load($path);
        $this->assertSame(['Membres', 'Mode d\'emploi', 'Listes'], $book->getSheetNames());
        $sheet = $book->getSheet(0);
        $this->assertSame(['Prénom', 'Nom', 'Email', 'Téléphone', 'Genre', 'Site'], $sheet->rangeToArray('A1:F1')[0]);
        $this->assertSame('Maison Mère', $book->getSheetByName('Listes')->getCell('A1')->getValue());
        $this->assertSame('list', $sheet->getCell('F2')->getDataValidation()->getType());

        // On remplit une ligne et on réimporte le fichier tel quel.
        $sheet->fromArray(['Aminata', 'Diop', 'aminata@exemple.org', '+221771234567', 'Femme', 'Maison Mère'], null, 'A2');
        IOFactory::createWriter($book, 'Xlsx')->save($path);

        $this->actingAs($admin)
            ->post(route('members.import-preview'), ['file' => new UploadedFile($path, 'membres.xlsx', null, null, true)])
            ->assertOk()->assertSee('Aminata');

        $rows = session('import_data');
        $this->assertCount(1, $rows, 'Seul l\'onglet « Membres » doit être lu.');
        $this->assertSame('F', $rows[0]['gender']);
        $this->assertSame($site->id, $rows[0]['site_id']);
        @unlink($path);
    }

    public function test_template_requires_import_permission(): void
    {
        $member = User::factory()->create(['site_id' => Site::factory()->create()->id]);
        $this->actingAs($member)->get(route('members.import-template'))->assertForbidden();
    }
}
