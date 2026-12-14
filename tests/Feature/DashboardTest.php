<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_sees_real_statistics(): void
    {
        $site = Site::factory()->create();
        $department = Department::factory()->create(['site_id' => $site->id]);
        $admin = User::factory()->create(['site_id' => $site->id, 'role' => 'admin']);
        User::factory()->count(3)->create(['site_id' => $site->id])
            ->each(fn ($u) => $u->departments()->attach($department));
        User::factory()->create(['site_id' => Site::factory()->create()->id]); // autre site : non compté

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Présents aujourd')
            ->assertViewHas('stats', fn ($stats) => $stats['members'] === 4 && $stats['workers'] === 3 && $stats['present'] === 0);
    }

    public function test_member_sees_personal_dashboard(): void
    {
        $member = User::factory()->create(['site_id' => Site::factory()->create()->id]);

        $this->actingAs($member)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mon pointage')
            ->assertViewHas('manager', false)
            ->assertDontSee('Derniers membres inscrits');
    }
}
