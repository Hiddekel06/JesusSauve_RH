<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = Site::factory()->create();
        $this->super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
    }

    private function makeRole(string $slug, string $scope, array $permissions): Role
    {
        return Role::create(['slug' => $slug, 'name' => ucfirst($slug), 'scope' => $scope, 'permissions' => $permissions]);
    }

    public function test_default_roles_exist_with_their_previous_rights(): void
    {
        $this->assertEqualsCanonicalizing(
            ['super_admin', 'admin', 'responsible', 'pastor', 'deacon', 'member'],
            Role::pluck('slug')->all()
        );
        $this->assertSame('site', Role::firstWhere('slug', 'admin')->scope);
        $this->assertTrue(Role::firstWhere('slug', 'admin')->allows('members.assign_role'));
        $this->assertFalse(Role::firstWhere('slug', 'responsible')->allows('members.assign_role'));
        $this->assertFalse(Role::firstWhere('slug', 'member')->allows('members.view'));
    }

    public function test_only_super_admin_manages_roles(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);

        $this->actingAs($admin)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('roles.store'), ['name' => 'Pirate', 'scope' => 'church', 'permissions' => []])->assertForbidden();

        $this->actingAs($this->super)->get(route('roles.index'))->assertOk()->assertSee('Admin de site');
        $this->actingAs($this->super)->get(route('roles.create'))->assertOk();
        $this->actingAs($this->super)->get(route('roles.edit', Role::firstWhere('slug', 'admin')))->assertOk();
    }

    public function test_super_admin_creates_a_role_and_its_permissions_apply(): void
    {
        $this->actingAs($this->super)->post(route('roles.store'), [
            'name' => 'Secrétaire',
            'description' => 'Tient le fichier des membres',
            'scope' => 'site',
            'permissions' => ['members.view', 'members.export'],
        ])->assertRedirect();

        $role = Role::firstWhere('name', 'Secrétaire');
        $this->assertSame('secretaire', $role->slug);

        $secretary = User::factory()->create(['site_id' => $this->site->id, 'role' => 'secretaire']);
        $colleague = User::factory()->create(['site_id' => $this->site->id]);
        $outsider = User::factory()->create(['site_id' => Site::factory()->create()->id]);

        $this->actingAs($secretary)->get(route('members.index'))->assertOk()
            ->assertSee($colleague->email)->assertDontSee($outsider->email);
        $this->actingAs($secretary)->get(route('members.export'))->assertOk();
        $this->actingAs($secretary)->get(route('members.show', $outsider))->assertForbidden();
        // Pas de permission de modification ni de création.
        $this->actingAs($secretary)->put(route('members.update', $colleague), [
            'first_name' => 'X', 'last_name' => 'Y', 'email' => $colleague->email, 'gender' => 'M',
        ])->assertForbidden();
        $this->actingAs($secretary)->get(route('sites.index'))->assertForbidden();
        $this->actingAs($secretary)->get(route('attendance.team'))->assertForbidden();
    }

    public function test_updating_a_role_changes_access_immediately(): void
    {
        $pastor = User::factory()->create(['site_id' => $this->site->id, 'role' => 'pastor']);
        $this->actingAs($pastor)->get(route('members.index'))->assertForbidden();

        $this->actingAs($this->super)->put(route('roles.update', Role::firstWhere('slug', 'pastor')), [
            'name' => 'Pasteur', 'scope' => 'church', 'permissions' => ['members.view', 'dashboard.stats'],
        ])->assertRedirect();

        $this->actingAs($pastor->fresh())->get(route('members.index'))->assertOk();
    }

    public function test_super_admin_role_is_locked_and_system_roles_cannot_be_deleted(): void
    {
        $superRole = Role::firstWhere('slug', 'super_admin');
        $this->actingAs($this->super)->put(route('roles.update', $superRole), ['name' => 'X', 'scope' => 'self', 'permissions' => []])
            ->assertForbidden();
        $this->actingAs($this->super)->delete(route('roles.destroy', Role::firstWhere('slug', 'member')))->assertForbidden();
        $this->assertTrue($this->super->fresh()->hasPermission('members.edit'));
    }

    public function test_deleting_a_role_moves_its_members_to_another_role(): void
    {
        $role = $this->makeRole('tresorier', 'self', []);
        $user = User::factory()->create(['site_id' => $this->site->id, 'role' => 'tresorier']);

        $this->actingAs($this->super)->delete(route('roles.destroy', $role))->assertSessionHasErrors('replacement');
        $this->actingAs($this->super)->delete(route('roles.destroy', $role), ['replacement' => 'super_admin'])->assertSessionHasErrors('replacement');

        $this->actingAs($this->super)->delete(route('roles.destroy', $role), ['replacement' => 'deacon'])->assertRedirect(route('roles.index'));
        $this->assertModelMissing($role);
        $this->assertSame('deacon', $user->fresh()->role);
    }

    public function test_nobody_can_hand_out_more_rights_than_they_have(): void
    {
        // Rôle pouvant attribuer des rôles, mais sans l'export.
        $this->makeRole('chef', 'site', ['members.view', 'members.edit', 'members.assign_role']);
        $this->makeRole('assistant', 'site', ['members.view']);
        $chef = User::factory()->create(['site_id' => $this->site->id, 'role' => 'chef']);
        $target = User::factory()->create(['site_id' => $this->site->id]);

        $this->assertEqualsCanonicalizing(['assistant', 'chef', 'member', 'pastor', 'deacon'], array_keys($chef->assignableRoles()));

        $payload = ['first_name' => 'A', 'last_name' => 'B', 'email' => $target->email, 'gender' => 'M'];
        $this->actingAs($chef)->put(route('members.update', $target), $payload + ['role' => 'admin'])->assertSessionHasErrors('role');
        $this->actingAs($chef)->put(route('members.update', $target), $payload + ['role' => 'assistant'])->assertSessionHasNoErrors();
        $this->assertSame('assistant', $target->fresh()->role);

        // Et il ne touche pas à la fiche d'un admin, qui a plus de droits que lui.
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $this->actingAs($chef)->put(route('members.update', $admin), ['first_name' => 'A', 'last_name' => 'B', 'email' => $admin->email, 'gender' => 'M', 'role' => 'member'])
            ->assertForbidden();
    }

    public function test_church_scope_role_sees_every_site_and_pointage_follows_permissions(): void
    {
        $this->makeRole('inspecteur', 'church', ['members.view', 'attendance.team']);
        $inspector = User::factory()->create(['site_id' => $this->site->id, 'role' => 'inspecteur']);
        $far = User::factory()->create(['site_id' => Site::factory()->create()->id]);

        $this->actingAs($inspector)->get(route('members.index'))->assertOk()->assertSee($far->email);
        $this->actingAs($inspector)->get(route('attendance.team'))->assertOk();
        $this->actingAs($inspector)->get(route('attendance.export'))->assertForbidden();
        $this->actingAs($inspector)->get(route('attendance.sites'))->assertForbidden();
    }

    public function test_view_all_permission_opens_department_modules(): void
    {
        $this->seed(\Database\Seeders\DepartmentTypeSeeder::class);
        $type = \App\Models\DepartmentType::firstWhere('slug', 'intercession');
        $this->assertNotNull($type, 'Le type de département « intercession » doit exister.');
        $group = Department::factory()->create(['site_id' => $this->site->id, 'department_type_id' => $type->id]);

        $deacon = User::factory()->create(['site_id' => $this->site->id, 'role' => 'deacon']);
        $this->actingAs($deacon)->get(route('intercession.index', $group))->assertForbidden();
        $this->actingAs($deacon)->post(route('intercession.store', $group), ['type' => 'vision', 'content' => 'x', 'received_at' => now()->toDateString()])
            ->assertForbidden();

        Role::firstWhere('slug', 'deacon')->update(['scope' => 'site', 'permissions' => ['intercession.view_all']]);
        $this->actingAs($deacon->fresh())->get(route('intercession.index', $group))->assertOk();
    }
}
