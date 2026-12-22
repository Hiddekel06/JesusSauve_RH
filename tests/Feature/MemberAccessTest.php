<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAccessTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = Site::factory()->create();
        $this->member = User::factory()->create(['site_id' => $this->site->id]);
    }

    private function payload(User $target, array $extra = []): array
    {
        return array_merge([
            'first_name' => $target->first_name, 'last_name' => $target->last_name,
            'email' => $target->email, 'phone' => $target->phone, 'gender' => $target->gender,
        ], $extra);
    }

    public function test_simple_member_cannot_access_members_pages(): void
    {
        $other = User::factory()->create(['site_id' => $this->site->id]);

        $this->actingAs($this->member)->get(route('members.index'))->assertForbidden();
        $this->actingAs($this->member)->get(route('members.show', $other))->assertForbidden();
        $this->actingAs($this->member)->get(route('members.export'))->assertForbidden();
        $this->actingAs($this->member)->put(route('members.update', $other), $this->payload($other))->assertForbidden();
    }

    public function test_admin_cannot_update_a_member_of_another_site(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $outsider = User::factory()->create(['site_id' => Site::factory()->create()->id]);

        $this->actingAs($admin)->put(route('members.update', $outsider), $this->payload($outsider, ['first_name' => 'Pirate', 'role' => 'member']))
            ->assertForbidden();
        $this->assertNotSame('Pirate', $outsider->fresh()->first_name);
    }

    public function test_admin_cannot_promote_to_super_admin_nor_edit_a_super_admin(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);

        $this->actingAs($admin)->put(route('members.update', $this->member), $this->payload($this->member, ['role' => 'super_admin']))
            ->assertSessionHasErrors('role');
        $this->assertSame('member', $this->member->fresh()->role);

        $this->actingAs($admin)->put(route('members.update', $super), $this->payload($super, ['role' => 'member']))
            ->assertForbidden();

        $this->actingAs($admin)->put(route('members.update', $this->member), $this->payload($this->member, ['role' => 'responsible']))
            ->assertSessionHasNoErrors();
        $this->assertSame('responsible', $this->member->fresh()->role);
    }

    public function test_responsible_cannot_change_roles_and_only_manages_own_departments(): void
    {
        $mine = Department::factory()->create(['site_id' => $this->site->id]);
        $notMine = Department::factory()->create(['site_id' => $this->site->id]);
        $responsible = User::factory()->create(['site_id' => $this->site->id, 'role' => 'responsible']);
        $responsible->departments()->attach($mine);
        $this->member->departments()->attach([$mine->id, $notMine->id]);

        // Il retire le membre de son département : l'autre département n'est pas touché.
        $this->actingAs($responsible)->put(route('members.update', $this->member), $this->payload($this->member, [
            'role' => 'admin', 'departments' => [],
        ]))->assertSessionHasNoErrors();

        $this->member->refresh();
        $this->assertSame('member', $this->member->role);
        $this->assertEqualsCanonicalizing([$notMine->id], $this->member->departments()->pluck('departments.id')->all());

        // Un nouveau venu du site (sans département) peut être intégré à son département.
        $newcomer = User::factory()->create(['site_id' => $this->site->id]);
        $this->actingAs($responsible)->put(route('members.update', $newcomer), $this->payload($newcomer, ['departments' => [$mine->id, $notMine->id]]))
            ->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$mine->id], $newcomer->departments()->pluck('departments.id')->all());
    }

    public function test_only_admins_create_departments(): void
    {
        $responsible = User::factory()->create(['site_id' => $this->site->id, 'role' => 'responsible']);
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $data = ['name' => 'Accueil', 'site_id' => $this->site->id];

        $this->actingAs($this->member)->post(route('departments.store'), $data)->assertForbidden();
        $this->actingAs($responsible)->post(route('departments.store'), $data)->assertForbidden();
        $this->actingAs($admin)->post(route('departments.store'), $data)->assertRedirect();
        $this->assertSame(1, Department::count());
    }

    public function test_site_edit_button_is_only_shown_to_super_admin(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);

        $this->actingAs($admin)->get(route('sites.index'))->assertOk()->assertDontSee('title="Modifier le site"', false);
        $this->actingAs($super)->get(route('sites.index'))->assertOk()->assertSee('title="Modifier le site"', false);
    }
}
