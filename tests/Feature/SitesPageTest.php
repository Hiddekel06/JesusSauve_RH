<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_sites_page_shows_summary_and_map_for_located_sites(): void
    {
        $country = Country::create(['name' => 'Sénégal', 'code' => 'SN']);
        $located = Site::factory()->create(['name' => 'Temple Dakar', 'country_id' => $country->id, 'latitude' => 14.6695, 'longitude' => -17.4320]);
        Site::factory()->create(['name' => 'Annexe', 'country_id' => $country->id]);
        $admin = User::factory()->create(['site_id' => $located->id, 'role' => 'super_admin']);

        $this->actingAs($admin)->get(route('sites.index'))
            ->assertOk()
            ->assertSee('Temple Dakar')
            ->assertSee('Placer sur la carte')
            ->assertSee('miniMap($el, 14.6695, -17.432)', false)
            ->assertSee('google.com/maps/dir', false)
            ->assertSee('Une même famille, 1 pays')
            ->assertSee('réunis dans 2 sites')
            ->assertSee('1 site n\'est pas encore placé')
            ->assertSee('faites de toutes les nations des disciples')
            ->assertSee('Matthieu 28:19')
            ->assertSee('dakarMap(', false)
            ->assertSee('dakar-communes.geojson', false);

        $communes = json_decode(file_get_contents(public_path('geo/dakar-communes.geojson')), true);
        $this->assertCount(53, $communes['features']);
        $this->assertContains('Médina', array_column(array_column($communes['features'], 'properties'), 'name'));
    }

    public function test_site_position_and_headquarters_flag_are_saved(): void
    {
        $country = Country::create(['name' => 'Sénégal', 'code' => 'SN']);
        $site = Site::factory()->create(['country_id' => $country->id, 'is_headquarters' => true]);
        $admin = User::factory()->create(['site_id' => $site->id, 'role' => 'super_admin']);

        $this->actingAs($admin)->put(route('sites.update', $site), [
            'name' => 'Temple central', 'country_id' => $country->id, 'address' => 'Plateau, Dakar',
            'latitude' => '14.6695327', 'longitude' => '-17.4320600',
        ])->assertRedirect(route('sites.index'));

        $site->refresh();
        $this->assertSame('Temple central', $site->name);
        $this->assertEqualsWithDelta(14.6695327, $site->latitude, 0.0000001);
        $this->assertEqualsWithDelta(-17.43206, $site->longitude, 0.0000001);
        $this->assertFalse($site->is_headquarters, 'Case décochée : le site n\'est plus le siège.');

        // Position retirée.
        $this->actingAs($admin)->put(route('sites.update', $site), [
            'name' => 'Temple central', 'country_id' => $country->id, 'latitude' => '', 'longitude' => '',
        ]);
        $this->assertFalse($site->fresh()->isLocated());

        // Coordonnées invalides refusées.
        $this->actingAs($admin)->put(route('sites.update', $site), [
            'name' => 'Temple central', 'country_id' => $country->id, 'latitude' => '120', 'longitude' => '10',
        ])->assertSessionHasErrors('latitude');
    }

    public function test_new_site_can_be_created_with_its_position(): void
    {
        $country = Country::create(['name' => 'Canada', 'code' => 'CA']);
        $admin = User::factory()->create(['site_id' => Site::factory()->create()->id, 'role' => 'super_admin']);

        $this->actingAs($admin)->post(route('sites.store'), [
            'name' => 'Jésus Sauve Montréal', 'country_id' => $country->id, 'latitude' => '45.5019', 'longitude' => '-73.5674',
        ])->assertRedirect(route('sites.index'));

        $this->assertTrue(Site::where('name', 'Jésus Sauve Montréal')->firstOrFail()->isLocated());
    }

    public function test_example_sites_seeder_places_sites_around_the_world_without_duplicates(): void
    {
        $this->seed(\Database\Seeders\ExampleSitesSeeder::class);
        $this->seed(\Database\Seeders\ExampleSitesSeeder::class);

        $count = count(\Database\Seeders\ExampleSitesSeeder::SITES);
        $this->assertSame($count, Site::whereIn('name', \Database\Seeders\ExampleSitesSeeder::names())->count());
        $this->assertSame($count, Site::whereNotNull('latitude')->count());
        $this->assertTrue(Site::where('name', 'Jésus Sauve Montréal')->first()->country->code === 'CA');
    }
}
