<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = Site::factory()->create();
        $this->super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin', 'first_name' => 'Awa', 'last_name' => 'Diop']);
    }

    private const AGENT = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    public function test_successful_login_is_logged_with_ip_and_device(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '41.82.10.5'])->withHeader('User-Agent', self::AGENT)
            ->post('/login', ['email' => $this->super->email, 'password' => 'password']);

        $log = AuditLog::where('event', 'auth.login')->sole();
        $this->assertSame($this->super->id, $log->user_id);
        $this->assertSame('41.82.10.5', $log->ip);
        $this->assertSame('Safari · iPhone', $log->device());
        $this->assertTrue($log->isMobile());
        $this->assertNull($log->prop('new_ip'));
    }

    public function test_login_from_a_new_ip_is_flagged(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '41.82.10.5'])->post('/login', ['email' => $this->super->email, 'password' => 'password']);
        $this->post('/logout');
        $this->withServerVariables(['REMOTE_ADDR' => '102.164.3.9'])->post('/login', ['email' => $this->super->email, 'password' => 'password']);

        $this->assertTrue(AuditLog::where('event', 'auth.login')->latest('id')->first()->prop('new_ip'));
        $this->assertSame(1, AuditLog::where('event', 'auth.logout')->count());
    }

    public function test_refused_passwords_are_logged_without_the_password(): void
    {
        $this->post('/login', ['email' => $this->super->email, 'password' => 'mauvais-secret-123']);
        $this->post('/login', ['email' => 'inconnu@exemple.sn', 'password' => 'autre-secret-456']);

        $failed = AuditLog::where('event', 'auth.failed')->orderBy('id')->get();
        $this->assertCount(2, $failed);
        $this->assertSame($this->super->id, $failed[0]->user_id);
        $this->assertSame('password', $failed[0]->prop('reason'));
        $this->assertNull($failed[1]->user_id);
        $this->assertSame('inconnu@exemple.sn', $failed[1]->email);
        $this->assertSame('unknown_email', $failed[1]->prop('reason'));

        $everything = AuditLog::all()->toJson();
        $this->assertStringNotContainsString('mauvais-secret-123', $everything);
        $this->assertStringNotContainsString('autre-secret-456', $everything);
    }

    public function test_too_many_attempts_are_logged_as_lockout(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => $this->super->email, 'password' => 'faux']);
        }

        $this->assertSame(5, AuditLog::where('event', 'auth.failed')->count());
        $this->assertSame(1, AuditLog::where('event', 'auth.lockout')->count());
    }

    public function test_forbidden_page_is_logged(): void
    {
        $member = User::factory()->create(['site_id' => $this->site->id, 'role' => 'member']);

        $this->actingAs($member)->get(route('roles.index'))->assertForbidden();

        $log = AuditLog::where('event', 'access.denied')->sole();
        $this->assertSame($member->id, $log->user_id);
        $this->assertStringContainsString('/roles', $log->description);
    }

    public function test_role_change_and_role_edit_are_logged(): void
    {
        $member = User::factory()->create(['site_id' => $this->site->id, 'role' => 'member']);

        $this->actingAs($this->super)->put(route('members.update', $member), [
            'first_name' => $member->first_name, 'last_name' => $member->last_name, 'email' => $member->email,
            'phone' => $member->phone, 'gender' => $member->gender, 'role' => 'pastor', 'site_id' => $this->site->id,
        ])->assertRedirect();

        $log = AuditLog::where('event', 'members.role_changed')->sole();
        $this->assertSame(['from' => 'member', 'to' => 'pastor'], $log->properties);
        $this->assertTrue($log->subject->is($member));

        $role = Role::create(['slug' => 'secretaire', 'name' => 'Secrétaire', 'scope' => 'site', 'permissions' => ['members.view']]);
        $this->put(route('roles.update', $role), ['name' => 'Secrétaire', 'scope' => 'site', 'permissions' => ['members.view', 'members.export']]);

        $this->assertSame(['members.export'], AuditLog::where('event', 'roles.updated')->sole()->prop('added'));
    }

    public function test_page_is_reserved_to_church_scope_with_permission(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $this->actingAs($admin)->get(route('audit.index'))->assertForbidden();

        Role::create(['slug' => 'auditeur_site', 'name' => 'Auditeur site', 'scope' => 'site', 'permissions' => ['audit.view']]);
        $siteAuditor = User::factory()->create(['site_id' => $this->site->id, 'role' => 'auditeur_site']);
        $this->actingAs($siteAuditor)->get(route('audit.index'))->assertForbidden();

        Role::create(['slug' => 'auditeur', 'name' => 'Auditeur', 'scope' => 'church', 'permissions' => ['audit.view']]);
        $auditor = User::factory()->create(['site_id' => $this->site->id, 'role' => 'auditeur']);
        $this->actingAs($auditor)->get(route('audit.index'))->assertOk();
    }

    public function test_page_shows_events_filters_and_suspicious_ips(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '196.207.1.1'])->post('/login', ['email' => 'pirate'.$i.'@exemple.sn', 'password' => 'x']);
        }

        $this->actingAs($this->super)->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Journal d\'activité')
            ->assertSee('Adresses IP à surveiller')
            ->assertSee('196.207.1.1')
            ->assertSee('pirate0@exemple.sn')
            ->assertSee('Aucun compte à ce nom')
            ->assertSee('Connexion refusée')
            ->assertDontSee('auth.failed<');
        $this->get(route('audit.index', ['event' => 'auth.login']))->assertOk()->assertDontSee('pirate0@exemple.sn');

        $this->get(route('audit.index', ['ip' => '10.0.0.1']))->assertOk()->assertDontSee('pirate0@exemple.sn');
        $this->get(route('audit.index', ['q' => 'pirate3']))->assertOk()->assertSee('pirate3@exemple.sn')->assertDontSee('pirate1@exemple.sn');
        $this->get(route('audit.index', ['cat' => 'administration']))->assertOk()->assertDontSee('pirate0@exemple.sn');

        $csv = $this->get(route('audit.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('pirate4@exemple.sn', $csv);
        $this->assertSame(1, AuditLog::where('event', 'audit.exported')->count());
    }

    public function test_old_entries_are_pruned(): void
    {
        AuditLog::create(['event' => 'auth.login', 'user_id' => $this->super->id])->forceFill(['created_at' => now()->subDays(400)])->save();
        AuditLog::create(['event' => 'auth.login', 'user_id' => $this->super->id]);

        $this->artisan('model:prune', ['--model' => [AuditLog::class]])->assertSuccessful();

        $this->assertSame(1, AuditLog::count());
    }
}
