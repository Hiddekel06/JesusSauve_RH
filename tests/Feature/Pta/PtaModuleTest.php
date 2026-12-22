<?php

namespace Tests\Feature\Pta;

use App\Models\Department;
use App\Models\PtaActivity;
use App\Models\PtaCategory;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PtaModuleTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private Site $otherSite;
    private Department $dept;
    private Department $otherDept;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-01-20 10:00:00');
        $this->site = Site::factory()->create();
        $this->otherSite = Site::factory()->create();
        $this->dept = Department::factory()->create(['site_id' => $this->site->id]);
        $this->otherDept = Department::factory()->create(['site_id' => $this->site->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function activity(array $attrs = []): PtaActivity
    {
        return PtaActivity::create($attrs + [
            'title' => 'Activité', 'level' => 'church', 'start_date' => '2027-01-10', 'end_date' => '2027-01-10', 'status' => 'planned',
        ]);
    }

    private function events(User $user, string $start = '2027-01-01', string $end = '2027-02-01', array $params = [])
    {
        $json = $this->actingAs($user)->getJson(route('pta.events', ['start' => $start, 'end' => $end] + $params))->assertOk()->json();

        // Même forme que côté navigateur : les infos de l'activité sont fusionnées dans chaque date.
        return collect($json['events'])->map(function ($e) use ($json) {
            $e['extendedProps'] = ($e['extendedProps'] ?? []) + ['status' => 'planned', 'auto' => false, 'note' => null]
                + $json['activities'][$e['extendedProps']['activityId']];

            return $e;
        });
    }

    private function payload(array $override = []): array
    {
        return $override + [
            'title' => 'Convention', 'level' => 'church', 'start_date' => '2027-03-05', 'end_date' => '2027-03-07', 'all_day' => true,
        ];
    }

    public function test_install_seeds_categories_and_gives_rights_to_default_roles(): void
    {
        $this->assertGreaterThanOrEqual(8, PtaCategory::count());
        $this->assertTrue(Role::firstWhere('slug', 'admin')->allows('pta.manage'));
        $this->assertTrue(Role::firstWhere('slug', 'admin')->allows('pta.categories'));
        $this->assertTrue(Role::firstWhere('slug', 'responsible')->allows('pta.manage'));
        $this->assertFalse(Role::firstWhere('slug', 'member')->allows('pta.manage'));
    }

    public function test_everyone_sees_the_calendar_but_only_their_scope(): void
    {
        $member = User::factory()->create(['site_id' => $this->site->id]);
        $member->departments()->attach($this->dept);

        $this->activity(['title' => 'Église']);
        $this->activity(['title' => 'Mon site', 'level' => 'site', 'site_id' => $this->site->id]);
        $this->activity(['title' => 'Autre site', 'level' => 'site', 'site_id' => $this->otherSite->id]);
        $this->activity(['title' => 'Mon département', 'level' => 'department', 'department_id' => $this->dept->id, 'site_id' => $this->site->id]);
        $this->activity(['title' => 'Autre département', 'level' => 'department', 'department_id' => $this->otherDept->id, 'site_id' => $this->site->id]);

        $this->actingAs($member)->get(route('pta.calendar'))->assertOk()->assertDontSee('Nouvelle activité');
        $titles = $this->events($member)->pluck('title')->sort()->values()->all();
        $this->assertSame(['Mon département', 'Mon site', 'Église'], $titles);

        $this->actingAs($member)->postJson(route('pta.store'), $this->payload())->assertForbidden();
        $this->assertFalse($this->events($member)->firstWhere('title', 'Église')['extendedProps']['canManage']);
    }

    public function test_responsible_manages_only_their_departments(): void
    {
        $responsible = User::factory()->create(['site_id' => $this->site->id, 'role' => 'responsible']);
        $responsible->departments()->attach($this->dept);

        $this->actingAs($responsible)->postJson(route('pta.store'), $this->payload(['level' => 'department', 'department_id' => $this->dept->id]))
            ->assertOk();
        $created = PtaActivity::firstWhere('title', 'Convention');
        $this->assertSame($this->site->id, $created->site_id, 'Le site est déduit du département.');

        $this->actingAs($responsible)->postJson(route('pta.store'), $this->payload(['level' => 'department', 'department_id' => $this->otherDept->id]))->assertForbidden();
        $this->actingAs($responsible)->postJson(route('pta.store'), $this->payload())->assertForbidden();
        $this->actingAs($responsible)->postJson(route('pta.store'), $this->payload(['level' => 'site', 'site_id' => $this->site->id]))->assertForbidden();

        $churchWide = $this->activity(['title' => 'Église']);
        $this->actingAs($responsible)->putJson(route('pta.update', $churchWide), $this->payload(['level' => 'department', 'department_id' => $this->dept->id]))
            ->assertForbidden();
    }

    public function test_site_admin_manages_their_site_and_its_departments(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);

        $this->actingAs($admin)->postJson(route('pta.store'), $this->payload(['level' => 'site', 'site_id' => $this->site->id]))->assertOk();
        $this->actingAs($admin)->postJson(route('pta.store'), $this->payload(['level' => 'department', 'department_id' => $this->otherDept->id]))->assertOk();
        $this->actingAs($admin)->postJson(route('pta.store'), $this->payload(['level' => 'site', 'site_id' => $this->otherSite->id]))->assertForbidden();
        $this->actingAs($admin)->postJson(route('pta.store'), $this->payload())->assertForbidden();
    }

    public function test_validation_messages(): void
    {
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
        $this->actingAs($super)->postJson(route('pta.store'), ['level' => 'site', 'start_date' => '2027-03-05', 'end_date' => '2027-03-01', 'all_day' => true])
            ->assertStatus(422)->assertJsonValidationErrors(['title', 'site_id', 'end_date']);
        $this->actingAs($super)->postJson(route('pta.store'), $this->payload(['all_day' => false, 'start_time' => '10:00', 'end_time' => '09:00', 'end_date' => '2027-03-05']))
            ->assertStatus(422)->assertJsonValidationErrors(['end_time']);
    }

    public function test_weekly_monthly_and_yearly_recurrences(): void
    {
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);

        $this->activity(['title' => 'Culte', 'start_date' => '2027-01-03', 'end_date' => '2027-01-03', 'recurrence' => 'weekly', 'recurrence_days' => [0]]);
        $this->activity(['title' => 'Prière', 'start_date' => '2027-01-01', 'end_date' => '2027-01-01', 'recurrence' => 'monthly_nth', 'recurrence_nth' => 1, 'recurrence_until' => '2027-06-30']);
        $this->activity(['title' => 'Jeûne', 'start_date' => '2027-01-31', 'end_date' => '2027-01-31', 'recurrence' => 'monthly_nth', 'recurrence_nth' => -1]);
        $this->activity(['title' => 'Bilan', 'start_date' => '2027-01-15', 'end_date' => '2027-01-15', 'recurrence' => 'monthly_day', 'recurrence_interval' => 2]);
        $this->activity(['title' => 'Anniversaire', 'start_date' => '2026-03-08', 'end_date' => '2026-03-08', 'recurrence' => 'yearly']);
        $this->activity(['title' => 'Réunion', 'start_date' => '2027-01-05', 'end_date' => '2027-01-05', 'recurrence' => 'weekly', 'recurrence_days' => [2, 4], 'recurrence_interval' => 2]);

        $year = $this->events($super, '2027-01-01', '2028-01-01');
        $dates = fn ($title) => $year->where('title', $title)->pluck('start')->values()->all();

        $this->assertCount(52, $dates('Culte'));
        $this->assertSame('2027-01-03', $dates('Culte')[0]);
        $this->assertSame(['2027-01-01', '2027-02-05', '2027-03-05', '2027-04-02', '2027-05-07', '2027-06-04'], $dates('Prière'));
        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-28'], array_slice($dates('Jeûne'), 0, 3));
        $this->assertSame(['2027-01-15', '2027-03-15', '2027-05-15', '2027-07-15', '2027-09-15', '2027-11-15'], $dates('Bilan'));
        $this->assertSame(['2027-03-08'], $dates('Anniversaire'));
        $this->assertSame(['2027-01-05', '2027-01-07', '2027-01-19', '2027-01-21'], array_slice($dates('Réunion'), 0, 4));
        $this->assertSame('Chaque semaine le dimanche', PtaActivity::firstWhere('title', 'Culte')->recurrenceLabel());
    }

    public function test_statuses_per_occurrence_and_late_detection(): void
    {
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
        $culte = $this->activity(['title' => 'Culte', 'start_date' => '2027-01-03', 'end_date' => '2027-01-03', 'recurrence' => 'weekly', 'recurrence_days' => [0]]);

        $this->actingAs($super)->patchJson(route('pta.status', $culte), ['date' => '2027-01-10', 'status' => 'done', 'note' => '120 présents'])->assertOk();
        $this->actingAs($super)->patchJson(route('pta.status', $culte), ['status' => 'done'])->assertStatus(422);

        $byDate = $this->events($super)->keyBy('start');
        $this->assertSame('late', $byDate['2027-01-03']['extendedProps']['status']);
        $this->assertSame('done', $byDate['2027-01-10']['extendedProps']['status']);
        $this->assertSame('120 présents', $byDate['2027-01-10']['extendedProps']['note']);
        $this->assertSame('planned', $byDate['2027-01-24']['extendedProps']['status']);

        $late = $this->events($super, '2027-01-01', '2027-02-01', ['status' => ['late']]);
        $this->assertSame(['2027-01-03', '2027-01-17'], $late->pluck('start')->all());

        $single = $this->activity(['title' => 'Formation']);
        $this->actingAs($super)->patchJson(route('pta.status', $single), ['status' => 'postponed', 'note' => 'Salle indisponible'])->assertOk();
        $this->assertSame('postponed', $single->fresh()->status);
    }

    public function test_auto_validation_marks_past_dates_done_until_disapproved(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $this->actingAs($admin)->postJson(route('pta.store'), [
            'title' => 'Culte', 'level' => 'site', 'site_id' => $this->site->id, 'start_date' => '2027-01-03', 'all_day' => true,
            'recurrence' => 'weekly', 'recurrence_days' => [0], 'recurrence_until' => '2027-01-31', 'auto_validate' => true,
        ])->assertOk();
        $culte = PtaActivity::firstWhere('title', 'Culte');
        $this->assertTrue($culte->auto_validate);

        $byDate = $this->events($admin)->keyBy('start');
        $this->assertSame('done', $byDate['2027-01-03']['extendedProps']['status']);
        $this->assertTrue($byDate['2027-01-03']['extendedProps']['auto']);
        $this->assertSame('planned', $byDate['2027-01-24']['extendedProps']['status'], 'Les dates à venir restent prévues.');
        $this->assertFalse($byDate['2027-01-24']['extendedProps']['auto']);

        // Désapprouver une date : elle n'a pas eu lieu.
        $this->actingAs($admin)->patchJson(route('pta.status', $culte), ['date' => '2027-01-10', 'status' => 'cancelled', 'note' => 'Pluies'])->assertOk();
        $this->assertSame('cancelled', $this->events($admin)->firstWhere('start', '2027-01-10')['extendedProps']['status']);

        $stats = $this->actingAs($admin)->get(route('pta.tracking', ['year' => 2027]))->viewData('stats');
        $this->assertSame(0, $stats['late']);
        $this->assertSame(2, $stats['done']);        // 3 et 17 janvier
        $this->assertSame(100, $stats['rate']);

        // Sans répétition, l'option est ignorée.
        $this->actingAs($admin)->putJson(route('pta.update', $culte), [
            'title' => 'Culte', 'level' => 'site', 'site_id' => $this->site->id, 'start_date' => '2027-01-03', 'all_day' => true, 'auto_validate' => false,
        ])->assertOk();
        $this->assertFalse($culte->fresh()->auto_validate);
    }

    public function test_drag_and_drop_moves_an_activity_or_a_single_occurrence(): void
    {
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
        $single = $this->activity(['title' => 'Retraite', 'start_date' => '2027-01-10', 'end_date' => '2027-01-11']);
        $culte = $this->activity(['title' => 'Culte', 'start_date' => '2027-01-03', 'end_date' => '2027-01-03', 'recurrence' => 'weekly', 'recurrence_days' => [0]]);

        // Journée entière : FullCalendar envoie une fin exclusive.
        $this->actingAs($super)->patchJson(route('pta.move', $single), ['date' => '2027-01-10', 'start' => '2027-01-14', 'end' => '2027-01-16', 'all_day' => true])->assertOk();
        $this->assertSame(['2027-01-14', '2027-01-15'], [$single->fresh()->start_date->toDateString(), $single->fresh()->end_date->toDateString()]);

        // Vers un créneau horaire.
        $this->actingAs($super)->patchJson(route('pta.move', $single), ['date' => '2027-01-14', 'start' => '2027-01-14T18:00:00', 'end' => '2027-01-14T20:30:00', 'all_day' => false])->assertOk();
        $this->assertSame('18:00', substr($single->fresh()->start_time, 0, 5));

        // Une seule date de la série.
        $this->actingAs($super)->patchJson(route('pta.move', $culte), ['date' => '2027-01-17', 'start' => '2027-01-16', 'all_day' => true])->assertOk();
        $starts = $this->events($super)->where('title', 'Culte')->pluck('start')->all();
        $this->assertSame(['2027-01-03', '2027-01-10', '2027-01-16', '2027-01-24', '2027-01-31'], $starts);
    }

    public function test_tracking_page_counts_planned_done_and_late(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $culte = $this->activity(['title' => 'Culte', 'level' => 'site', 'site_id' => $this->site->id, 'start_date' => '2027-01-03', 'end_date' => '2027-01-03', 'recurrence' => 'weekly', 'recurrence_days' => [0], 'recurrence_until' => '2027-01-31']);
        $this->actingAs($admin)->patchJson(route('pta.status', $culte), ['date' => '2027-01-03', 'status' => 'done'])->assertOk();
        $this->actingAs($admin)->patchJson(route('pta.status', $culte), ['date' => '2027-01-10', 'status' => 'cancelled'])->assertOk();

        $response = $this->actingAs($admin)->get(route('pta.tracking', ['year' => 2027]))->assertOk();
        $stats = $response->viewData('stats');
        $this->assertSame(4, $stats['total']);      // 5 dimanches - 1 annulé
        $this->assertSame(1, $stats['done']);
        $this->assertSame(1, $stats['late']);       // 17 janvier
        $this->assertSame(50, $stats['rate']);      // 1 réalisé sur 2 échus
        $response->assertSee('À mettre à jour');

        // Marquer réalisée depuis la page de suivi (formulaire classique).
        $this->actingAs($admin)->patch(route('pta.status', $culte), ['date' => '2027-01-17', 'status' => 'done'])->assertRedirect();
        $this->assertSame(0, $this->actingAs($admin)->get(route('pta.tracking', ['year' => 2027]))->viewData('stats')['late']);
    }

    public function test_bulk_validation_from_tracking(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);
        $culte = $this->activity(['title' => 'Culte', 'level' => 'site', 'site_id' => $this->site->id, 'start_date' => '2027-01-03', 'end_date' => '2027-01-03', 'recurrence' => 'weekly', 'recurrence_days' => [0]]);
        $single = $this->activity(['title' => 'Formation', 'level' => 'site', 'site_id' => $this->site->id, 'start_date' => '2027-01-08', 'end_date' => '2027-01-08']);
        $other = $this->activity(['title' => 'Ailleurs', 'level' => 'site', 'site_id' => $this->otherSite->id]);
        $this->actingAs($admin)->patchJson(route('pta.status', $culte), ['date' => '2027-01-03', 'status' => 'planned', 'note' => 'Bilan gardé']);

        $this->assertSame(4, $this->actingAs($admin)->get(route('pta.tracking', ['year' => 2027]))->viewData('stats')['late']); // 3, 10, 17 janv. + formation

        $this->actingAs($admin)->from(route('pta.tracking'))->patch(route('pta.status.bulk'), [
            'status' => 'done',
            'items' => ["{$culte->id}|2027-01-03", "{$culte->id}|2027-01-10", "{$single->id}|2027-01-08", "{$other->id}|2027-01-10"],
        ])->assertRedirect(route('pta.tracking'))->assertSessionHas('status', '3 activités marquées « réalisée ».');

        $this->assertSame('done', $single->fresh()->status);
        $this->assertSame('planned', $other->fresh()->status, 'Hors de sa portée : ignorée.');
        $this->assertSame('Bilan gardé', $culte->occurrences()->whereDate('date', '2027-01-03')->value('note'));
        $this->assertSame(1, $this->actingAs($admin)->get(route('pta.tracking', ['year' => 2027]))->viewData('stats')['late']); // 17 janvier

        $member = User::factory()->create(['site_id' => $this->site->id]);
        $this->actingAs($member)->patch(route('pta.status.bulk'), ['status' => 'done', 'items' => ["{$single->id}|2027-01-08"]])->assertForbidden();
        $this->actingAs($admin)->patchJson(route('pta.status.bulk'), ['status' => 'done', 'items' => []])->assertStatus(422);
    }

    public function test_categories_are_managed_with_permission(): void
    {
        $member = User::factory()->create(['site_id' => $this->site->id]);
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);

        $this->actingAs($member)->get(route('pta.categories.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('pta.categories.index'))->assertOk();
        $this->actingAs($admin)->post(route('pta.categories.store'), ['name' => 'Retraite', 'color' => 'plum'])->assertRedirect();
        $category = PtaCategory::firstWhere('name', 'Retraite');
        $activity = $this->activity(['pta_category_id' => $category->id]);

        $this->actingAs($admin)->delete(route('pta.categories.destroy', $category))->assertRedirect();
        $this->assertNull($activity->fresh()->pta_category_id);
    }

    public function test_pages_render(): void
    {
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
        $this->activity(['title' => 'Culte', 'start_date' => '2027-01-03', 'end_date' => '2027-01-03', 'recurrence' => 'weekly', 'recurrence_days' => [0]]);

        $this->actingAs($super)->get(route('pta.calendar'))->assertOk()->assertSee('Nouvelle activité')->assertSee('fullcalendar');
        $this->actingAs($super)->get(route('pta.tracking'))->assertOk();
        $this->actingAs($super)->get(route('dashboard'))->assertOk()->assertSee(route('pta.calendar'));
    }
}
