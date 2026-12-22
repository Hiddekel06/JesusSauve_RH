<?php

namespace Tests\Feature;

use App\Mail\MessageMail;
use App\Models\AppSetting;
use App\Models\Department;
use App\Models\Message;
use App\Models\PtaActivity;
use App\Models\PushSubscription;
use App\Models\Site;
use App\Models\User;
use App\Services\Communication\PtaNotifier;
use App\Services\Communication\PushSender;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CommunicationTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private Site $otherSite;
    /** @var array<int, array> notifications push « envoyées » pendant le test */
    private array $pushed = [];

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::flushCache();
        $this->site = Site::factory()->create();
        $this->otherSite = Site::factory()->create();

        $test = $this;
        $this->app->instance(PushSender::class, new class($test) extends PushSender
        {
            public function __construct(private $test) {}

            public function deliver(Collection $subscriptions, array $payload): array
            {
                $this->test->recordPush($subscriptions, $payload);

                return $subscriptions->mapWithKeys(fn ($s) => [$s->id => ! str_contains($s->endpoint, 'expired')])->all();
            }
        });
    }

    public function recordPush(Collection $subscriptions, array $payload): void
    {
        foreach ($subscriptions as $s) {
            $this->pushed[] = ['user_id' => $s->user_id, 'title' => $payload['title']];
        }
    }

    private function subscribe(User $user, string $endpoint = 'https://push.example/abc'): PushSubscription
    {
        return PushSubscription::create([
            'user_id' => $user->id, 'endpoint' => $endpoint.$user->id, 'endpoint_hash' => hash('sha256', $endpoint.$user->id),
            'public_key' => 'key', 'auth_token' => 'auth',
        ]);
    }

    public function test_sending_requires_the_permission(): void
    {
        $member = User::factory()->create(['site_id' => $this->site->id]);
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);

        $this->actingAs($member)->get(route('communication.index'))->assertForbidden();
        $this->actingAs($member)->post(route('communication.store'), ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->actingAs($admin)->get(route('communication.index'))->assertOk();
        $this->actingAs($admin)->get(route('communication.create'))->assertOk()->assertSee('Nouveau message');
        $this->actingAs($admin)->get(route('communication.settings'))->assertForbidden();
    }

    public function test_push_message_reaches_only_people_in_the_sender_scope(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $mine = User::factory()->count(2)->create(['site_id' => $this->site->id]);
        $other = User::factory()->create(['site_id' => $this->otherSite->id]);
        $this->subscribe($mine[0]);
        $this->subscribe($other);

        $this->actingAs($admin)->getJson(route('communication.preview', ['audience_type' => 'all']))
            ->assertOk()->assertJson(['total' => 3, 'push' => 1]);

        $response = $this->actingAs($admin)->post(route('communication.store'), [
            'title' => 'Répétition', 'body' => 'Samedi 15 h', 'audience_type' => 'all',
        ]);
        $message = Message::firstOrFail();
        $response->assertRedirect(route('communication.show', $message));

        $this->assertSame(3, $message->recipients_count); // l'admin et les 2 membres de son site
        $this->assertFalse($message->recipients()->where('user_id', $other->id)->exists());
        $this->assertSame(['push'], $message->fresh()->channels);
        $this->assertSame('sent', $message->fresh()->status);
        $this->assertSame([['user_id' => $mine[0]->id, 'title' => 'Répétition']], $this->pushed);
        $this->assertEquals(['sent' => 1, 'none' => 2], $message->fresh()->stats['push']);

        // Le destinataire la voit dans sa boîte, et l'ouverture la marque lue.
        $this->actingAs($mine[1])->get(route('notifications.index'))->assertOk()->assertSee('Samedi 15 h');
        $this->actingAs($mine[1])->get(route('notifications.show', $message))->assertRedirect();
        $this->assertNotNull($message->recipients()->where('user_id', $mine[1]->id)->value('read_at'));
        $this->actingAs($other)->get(route('notifications.show', $message))->assertNotFound();
    }

    public function test_targeting_departments_and_people(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
        $dept = Department::factory()->create(['site_id' => $this->site->id]);
        $choir = User::factory()->count(2)->create(['site_id' => $this->site->id]);
        $dept->users()->attach($choir->pluck('id'));
        $someone = User::factory()->create(['site_id' => $this->otherSite->id]);

        $this->actingAs($admin)->post(route('communication.store'), [
            'title' => 'Chorale', 'body' => 'Répétition', 'audience_type' => 'departments', 'audience_ids' => [$dept->id],
        ])->assertRedirect();
        $this->assertSame(2, Message::latest('id')->first()->recipients_count);
        $this->assertStringContainsString($dept->name, Message::latest('id')->first()->audienceLabel());

        $this->actingAs($admin)->post(route('communication.store'), [
            'title' => 'Perso', 'body' => 'Bonjour', 'audience_type' => 'users', 'audience_ids' => [$someone->id],
        ])->assertRedirect();
        $this->assertSame(1, Message::latest('id')->first()->recipients_count);

        $this->actingAs($admin)->post(route('communication.store'), ['title' => 'x', 'body' => 'y', 'audience_type' => 'sites'])
            ->assertSessionHasErrors('audience');
    }

    public function test_sms_and_email_only_when_configured_and_checked(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin', 'phone' => null]);
        $withPhone = User::factory()->create(['site_id' => $this->site->id, 'phone' => '07 01 02 03 04', 'email' => 'a@example.org']);

        $this->actingAs($admin)->post(route('communication.store'), [
            'title' => 'Info', 'body' => 'Texte', 'audience_type' => 'users', 'audience_ids' => [$withPhone->id], 'channels' => ['sms'],
        ])->assertSessionHasErrors('channels');

        AppSetting::put([
            'sms.enabled' => 1, 'sms.driver' => 'http', 'sms.country_code' => '+225', 'sms.sender_name' => 'EGLISE',
            'sms.http.url' => 'https://sms.example/send', 'sms.http.method' => 'POST',
            'sms.http.body' => '{"to":"{to}","text":"{message}","from":"{sender}"}',
            'sms.http.header_name' => 'Authorization', 'sms.http.header_value' => 'Bearer secret',
            'mail.enabled' => 1, 'mail.host' => 'smtp.example.org', 'mail.from_address' => 'eglise@example.org',
        ]);
        Http::fake(['sms.example/*' => Http::response(['ok' => true])]);
        Mail::fake();

        $this->actingAs($admin)->post(route('communication.store'), [
            'title' => 'Info', 'body' => 'Culte "spécial" demain', 'audience_type' => 'all', 'channels' => ['sms', 'email'],
        ])->assertRedirect();

        Http::assertSentCount(1); // l'admin n'a pas de numéro
        Http::assertSent(fn ($r) => $r['to'] === '+2250701020304' && $r['text'] === 'Info : Culte "spécial" demain'
            && $r['from'] === 'EGLISE' && $r->hasHeader('Authorization', 'Bearer secret'));
        Mail::assertSent(MessageMail::class, 2);

        $message = Message::firstOrFail();
        $this->assertEquals(['sent' => 1, 'none' => 1], $message->stats['sms']);
        $this->assertSame(['sent' => 2], $message->stats['email']);
        $this->actingAs($admin)->get(route('communication.show', $message))->assertOk()->assertSee('Lu dans l');
    }

    public function test_failed_sms_is_recorded_per_recipient(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin', 'phone' => '+22501020304']);
        AppSetting::put(['sms.enabled' => 1, 'sms.driver' => 'twilio', 'sms.twilio.sid' => 'AC1', 'sms.twilio.token' => 't', 'sms.twilio.from' => '+1555']);
        Http::fake(['api.twilio.com/*' => Http::response(['message' => 'Solde insuffisant'], 400)]);

        $this->actingAs($admin)->post(route('communication.store'), [
            'title' => 'Info', 'body' => 'Texte', 'audience_type' => 'users', 'audience_ids' => [$admin->id], 'channels' => ['sms'],
        ])->assertRedirect();

        $recipient = Message::firstOrFail()->recipients()->first();
        $this->assertSame('failed', $recipient->sms_status);
        $this->assertStringContainsString('Solde insuffisant', $recipient->error);
    }

    public function test_settings_are_super_admin_only_and_secrets_are_kept(): void
    {
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
        $this->actingAs($super)->get(route('communication.settings'))->assertOk();

        $this->actingAs($super)->put(route('communication.settings.update'), [
            'mail_enabled' => '1', 'mail_host' => 'smtp.gmail.com', 'mail_port' => 587, 'mail_security' => 'tls',
            'mail_username' => 'eglise@gmail.com', 'mail_password' => 'motdepasse', 'mail_from_address' => 'eglise@gmail.com',
            'sms_driver' => 'orange', 'sms_orange_client_id' => 'id', 'sms_orange_client_secret' => 'secret',
            'auto_pta_reminder' => '1', 'auto_reminder_hour' => 19,
        ])->assertRedirect();

        $this->assertSame('motdepasse', AppSetting::get('mail.password'));
        $this->assertSame('secret', AppSetting::get('sms.orange.client_secret'));
        $this->assertSame('0', AppSetting::get('sms.enabled'));
        $this->assertSame('0', AppSetting::get('auto.pta_new'));
        $this->assertNotSame('motdepasse', \DB::table('app_settings')->where('key', 'mail.password')->value('value'), 'Stocké chiffré.');

        // Champ secret laissé vide : l'ancienne valeur est conservée.
        $this->actingAs($super)->put(route('communication.settings.update'), [
            'mail_enabled' => '1', 'mail_host' => 'smtp.gmail.com', 'mail_from_address' => 'eglise@gmail.com', 'mail_password' => '',
        ]);
        $this->assertSame('motdepasse', AppSetting::get('mail.password'));
    }

    public function test_device_subscription(): void
    {
        $user = User::factory()->create(['site_id' => $this->site->id]);
        $payload = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/xyz', 'keys' => ['p256dh' => 'pk', 'auth' => 'ak'], 'contentEncoding' => 'aes128gcm'];

        $this->actingAs($user)->postJson(route('push.subscribe'), $payload)->assertOk();
        $this->actingAs($user)->postJson(route('push.subscribe'), $payload)->assertOk();
        $this->assertSame(1, $user->pushSubscriptions()->count());

        $this->actingAs($user)->deleteJson(route('push.unsubscribe'), ['endpoint' => $payload['endpoint']])->assertOk();
        $this->assertSame(0, $user->pushSubscriptions()->count());
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('vapid-public-key', false);
    }

    public function test_new_activity_notifies_the_concerned_people(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $member = User::factory()->create(['site_id' => $this->site->id]);
        $outsider = User::factory()->create(['site_id' => $this->otherSite->id]);

        $this->actingAs($admin)->postJson(route('pta.store'), [
            'title' => 'Journée de jeûne', 'level' => 'site', 'site_id' => $this->site->id,
            'start_date' => now()->addDays(3)->toDateString(), 'all_day' => true, 'notify' => true,
        ])->assertOk();

        $message = Message::where('source', 'pta_new')->firstOrFail();
        $this->assertSame('Nouvelle activité : Journée de jeûne', $message->title);
        $this->assertTrue($message->recipients()->where('user_id', $member->id)->exists());
        $this->assertFalse($message->recipients()->where('user_id', $outsider->id)->exists());

        // Sans la case cochée, rien n'est envoyé.
        $this->actingAs($admin)->postJson(route('pta.store'), [
            'title' => 'Réunion', 'level' => 'site', 'site_id' => $this->site->id, 'start_date' => now()->addDay()->toDateString(), 'all_day' => true,
        ])->assertOk();
        $this->assertSame(1, Message::count());
    }

    public function test_reminders_the_day_before_are_sent_once(): void
    {
        $member = User::factory()->create(['site_id' => $this->site->id]);
        $today = CarbonImmutable::parse('2027-03-05'); // vendredi
        PtaActivity::create(['title' => 'Culte', 'level' => 'church', 'status' => 'planned', 'start_date' => '2027-02-07', 'end_date' => '2027-02-07',
            'start_time' => '09:00', 'end_time' => '12:00', 'location' => 'Temple', 'recurrence' => 'weekly', 'recurrence_days' => [0]]);
        PtaActivity::create(['title' => 'Sortie', 'level' => 'church', 'status' => 'planned', 'start_date' => '2027-03-06', 'end_date' => '2027-03-06']);
        PtaActivity::create(['title' => 'Annulée', 'level' => 'church', 'status' => 'cancelled', 'start_date' => '2027-03-06', 'end_date' => '2027-03-06']);
        PtaActivity::create(['title' => 'Visite', 'level' => 'church', 'status' => 'planned', 'start_date' => '2027-03-07', 'end_date' => '2027-03-07']);

        $notifier = app(PtaNotifier::class);
        $this->assertSame(1, $notifier->remindTomorrow($today)); // samedi : la sortie
        $this->assertSame(0, $notifier->remindTomorrow($today), 'Pas de doublon.');
        $this->assertSame(2, $notifier->remindTomorrow($today->addDay())); // dimanche : le culte et la visite

        $culte = Message::where('title', 'Rappel : Culte')->firstOrFail();
        $this->assertSame('Demain · 09:00 – 12:00 · Temple · Toute l\'église', $culte->body);
        $this->assertTrue($culte->recipients()->where('user_id', $member->id)->exists());

        AppSetting::put(['auto.pta_reminder' => 0]);
        $this->assertSame(0, $notifier->remindTomorrow($today->addDays(8)));
    }
}
