<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Department;
use App\Models\Message;
use App\Models\PtaActivity;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Qui voit quoi, qui modifie qui : les failles corrigées ne doivent pas revenir. */
class AccessHardeningTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private Site $otherSite;
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $country = Country::create(['name' => 'Sénégal', 'code' => 'SN']);
        $this->site = Site::factory()->create(['name' => 'Maison Mère', 'country_id' => $country->id, 'is_headquarters' => true]);
        $this->otherSite = Site::factory()->create(['name' => 'Thiès', 'country_id' => $country->id]);
        $this->super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
    }

    private function role(string $slug, string $scope, array $permissions): Role
    {
        return Role::create(['slug' => $slug, 'name' => ucfirst($slug), 'scope' => $scope, 'permissions' => $permissions]);
    }

    private function memberPayload(User $member, array $override = []): array
    {
        return $override + [
            'first_name' => $member->first_name, 'last_name' => $member->last_name, 'email' => $member->email,
            'phone' => $member->phone, 'gender' => $member->gender ?? 'M', 'site_id' => $member->site_id,
        ];
    }

    public function test_public_registration_is_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@y.sn'])->assertNotFound();
    }

    public function test_account_created_by_an_admin_must_change_its_provisional_password(): void
    {
        $this->actingAs($this->super)->post(route('members.store'), [
            'first_name' => 'Awa', 'last_name' => 'Diop', 'email' => 'awa@exemple.sn', 'gender' => 'F',
            'password' => 'Provisoire2026', 'role' => 'member', 'site_id' => $this->site->id,
        ])->assertRedirect();
        $awa = User::firstWhere('email', 'awa@exemple.sn');
        $this->assertTrue($awa->must_change_password);

        $this->post('/logout');
        $this->post('/login', ['email' => 'awa@exemple.sn', 'password' => 'Provisoire2026']);
        $this->get(route('dashboard'))->assertRedirect(route('password.first'));
        $this->get(route('pta.calendar'))->assertRedirect(route('password.first'));
        $this->get(route('password.first'))->assertOk()->assertSee('Choisissez votre mot de passe');

        $this->put(route('password.first.update'), ['password' => 'Provisoire2026', 'password_confirmation' => 'Provisoire2026'])
            ->assertSessionHasErrors('password');
        $this->put(route('password.first.update'), ['password' => 'MonSecret!2027', 'password_confirmation' => 'MonSecret!2027'])
            ->assertRedirect(route('dashboard'));

        $this->assertFalse($awa->fresh()->must_change_password);
        $this->assertTrue(Hash::check('MonSecret!2027', $awa->fresh()->password));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_import_flags_duplicates_and_requires_a_provisional_password(): void
    {
        User::factory()->create(['email' => 'deja@exemple.sn', 'site_id' => $this->site->id]);
        $csv = "prenom,nom,email,telephone,site,genre\n"
            ."Moussa,Fall,moussa@exemple.sn,770000001,Maison Mère,M\n"
            ."Fatou,Sow,deja@exemple.sn,770000002,Maison Mère,F\n"
            ."Ibou,Ndiaye,moussa@exemple.sn,770000003,Maison Mère,M\n"
            ."Khady,Ba,pas-un-email,770000004,Maison Mère,F\n";

        $this->actingAs($this->super)->post(route('members.import-preview'), ['file' => UploadedFile::fake()->createWithContent('membres.csv', $csv)])
            ->assertOk()
            ->assertSee('Déjà inscrit')
            ->assertSee('Email invalide')
            ->assertSee('Importer 1 membre(s)');

        $this->post(route('members.import-store'), [])->assertOk()->assertSee('mot de passe provisoire');
        $this->assertNull(User::firstWhere('email', 'moussa@exemple.sn'));

        $this->post(route('members.import-store'), ['password' => 'Bienvenue2027'])->assertRedirect(route('members.index'));

        $moussa = User::firstWhere('email', 'moussa@exemple.sn');
        $this->assertTrue($moussa->must_change_password);
        $this->assertTrue(Hash::check('Bienvenue2027', $moussa->password));
        $this->assertFalse(Hash::check('password', $moussa->password));
        $this->assertSame(0, User::whereIn('first_name', ['Ibou', 'Khady', 'Fatou'])->count());
    }

    public function test_peers_cannot_edit_each_other_nor_themselves(): void
    {
        $this->role('chef', 'site', ['members.view', 'members.edit', 'members.assign_role']);
        $a = User::factory()->create(['site_id' => $this->site->id, 'role' => 'chef']);
        $b = User::factory()->create(['site_id' => $this->site->id, 'role' => 'chef']);
        $member = User::factory()->create(['site_id' => $this->site->id, 'role' => 'member']);

        $this->actingAs($a)->put(route('members.update', $b), $this->memberPayload($b, ['email' => 'pirate@exemple.sn', 'role' => 'member']))
            ->assertForbidden();
        $this->actingAs($a)->put(route('members.update', $a), $this->memberPayload($a, ['role' => 'chef']))->assertForbidden();
        $this->assertArrayNotHasKey('chef', $a->assignableRoles());

        $this->actingAs($a)->put(route('members.update', $member), $this->memberPayload($member, ['role' => 'chef']))
            ->assertSessionHasErrors('role');
        $this->actingAs($a)->put(route('members.update', $member), $this->memberPayload($member, ['role' => 'member', 'phone' => '771234567']))
            ->assertSessionHasNoErrors();
        $this->assertSame('771234567', $member->fresh()->phone);
    }

    public function test_a_role_outside_the_list_is_kept_when_saving(): void
    {
        $this->role('chef', 'site', ['members.view', 'members.edit', 'members.assign_role']);
        $chef = User::factory()->create(['site_id' => $this->site->id, 'role' => 'chef']);
        $orphan = User::factory()->create(['site_id' => $this->site->id, 'role' => 'ancien_role']);

        $this->actingAs($chef)->get(route('members.show', $orphan))->assertOk()->assertSee('(actuel)');
        $this->actingAs($chef)->put(route('members.update', $orphan), $this->memberPayload($orphan, ['role' => 'ancien_role', 'first_name' => 'Nouveau']))
            ->assertSessionHasNoErrors();
        $this->assertSame('ancien_role', $orphan->fresh()->role);
        $this->assertSame('Nouveau', $orphan->fresh()->first_name);
    }

    public function test_the_last_super_admin_cannot_be_demoted_or_deleted(): void
    {
        $this->actingAs($this->super)->put(route('members.update', $this->super), $this->memberPayload($this->super, ['role' => 'member']))
            ->assertSessionHasErrors('role');
        $this->assertTrue($this->super->fresh()->isSuperAdmin());

        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertModelExists($this->super);

        // Avec un second super admin, c'est possible.
        User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
        $this->put(route('members.update', $this->super), $this->memberPayload($this->super, ['role' => 'member']))->assertSessionHasNoErrors();
        $this->assertSame('member', $this->super->fresh()->role);
    }

    public function test_super_admin_is_hidden_from_other_roles_lists(): void
    {
        $this->role('chef', 'church', ['members.view']);
        $chef = User::factory()->create(['site_id' => $this->site->id, 'role' => 'chef']);

        $this->actingAs($chef)->get(route('members.index'))->assertOk()->assertDontSee($this->super->email);
        $this->actingAs($this->super)->get(route('members.index'))->assertOk()->assertSee($this->super->email);
    }

    public function test_nobody_corrects_their_own_attendance(): void
    {
        $this->role('corrector', 'site', ['attendance.team', 'attendance.correct']);
        $dept = Department::create(['name' => 'Accueil', 'site_id' => $this->site->id]);
        $corrector = User::factory()->create(['site_id' => $this->site->id, 'role' => 'corrector']);
        $corrector->departments()->attach($dept);
        $worker = User::factory()->create(['site_id' => $this->site->id, 'role' => 'member']);
        $worker->departments()->attach($dept);
        $payload = ['site_id' => $this->site->id, 'date' => now()->subDay()->toDateString(), 'check_in' => '09:00', 'check_out' => '12:00', 'note' => 'Oubli'];

        $this->actingAs($corrector)->post(route('attendance.store'), $payload + ['user_id' => $corrector->id])->assertForbidden();
        $this->actingAs($corrector)->post(route('attendance.store'), $payload + ['user_id' => $worker->id])->assertSessionHasNoErrors();
    }

    public function test_site_scope_cannot_make_its_site_the_headquarters(): void
    {
        $this->role('gestion', 'site', ['sites.view', 'sites.manage']);
        $this->role('equipe', 'departments', ['sites.view', 'sites.manage']);
        $manager = User::factory()->create(['site_id' => $this->otherSite->id, 'role' => 'gestion']);
        $payload = ['name' => 'Thiès Centre', 'country_id' => $this->otherSite->country_id, 'is_headquarters' => 1];

        $this->actingAs($manager)->put(route('sites.update', $this->otherSite), $payload)->assertRedirect();
        $this->assertSame('Thiès Centre', $this->otherSite->fresh()->name);
        $this->assertFalse($this->otherSite->fresh()->is_headquarters);
        $this->actingAs($manager)->put(route('sites.update', $this->site), $payload)->assertForbidden();

        $dept = Department::create(['name' => 'Louange', 'site_id' => $this->otherSite->id]);
        $team = User::factory()->create(['site_id' => $this->otherSite->id, 'role' => 'equipe']);
        $team->departments()->attach($dept);
        $this->actingAs($team)->put(route('sites.update', $this->otherSite), $payload)->assertForbidden();
    }

    public function test_message_links_stay_inside_the_application(): void
    {
        $this->actingAs($this->super)->post(route('communication.store'), [
            'title' => 'Info', 'body' => 'Cliquez', 'audience_type' => 'all', 'url' => 'https://pirate.example/connexion',
        ])->assertSessionHasErrors('url');
        $this->post(route('communication.store'), ['title' => 'Info', 'body' => 'Cliquez', 'audience_type' => 'all', 'url' => '//pirate.example'])
            ->assertSessionHasErrors('url');
        $this->post(route('communication.store'), ['title' => 'Info', 'body' => 'Cliquez', 'audience_type' => 'all', 'url' => '/pta'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Message::isInternalUrl(config('app.url').'/pta'));
        $this->assertFalse(Message::isInternalUrl('javascript:alert(1)'));
    }

    public function test_pta_responsible_must_be_in_scope(): void
    {
        $this->role('planif', 'site', ['pta.manage']);
        $planner = User::factory()->create(['site_id' => $this->site->id, 'role' => 'planif']);
        $outsider = User::factory()->create(['site_id' => $this->otherSite->id]);
        $local = User::factory()->create(['site_id' => $this->site->id]);
        $payload = ['title' => 'Veillée', 'level' => 'site', 'site_id' => $this->site->id, 'start_date' => '2027-03-05', 'all_day' => true];

        $this->actingAs($planner)->postJson(route('pta.store'), $payload + ['responsible_id' => $outsider->id])->assertUnprocessable();
        $this->actingAs($planner)->postJson(route('pta.store'), $payload + ['responsible_id' => $local->id])->assertOk();
        $this->assertSame($local->id, PtaActivity::firstWhere('title', 'Veillée')->responsible_id);
    }
}
