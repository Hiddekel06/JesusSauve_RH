<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\AttendanceSchedule;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceModuleTest extends TestCase
{
    use RefreshDatabase;

    // Point de référence du site (Dakar) et un point à ~50 m / ~2 km.
    private const LAT = 14.7167;
    private const LNG = -17.4677;
    private const NEAR_LAT = 14.71715;   // ~50 m au nord
    private const FAR_LAT = 14.735;      // ~2 km au nord

    private Site $site;
    private Department $department;
    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();
        config(['attendance.default_timezone' => 'UTC']);
        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00:00')); // un dimanche

        $this->site = Site::factory()->create([
            'latitude' => self::LAT, 'longitude' => self::LNG,
            'attendance_radius' => 150, 'attendance_max_accuracy' => 100,
        ]);
        $this->department = Department::factory()->create(['site_id' => $this->site->id, 'name' => 'Accueil']);
        $this->worker = User::factory()->create(['site_id' => $this->site->id]);

        $this->travelTo(now()->subWeeks(3));
        $this->worker->departments()->attach($this->department);
        $this->travelBack();
        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00:00'));
    }

    private function scan(User $user, array $payload = [], ?Site $site = null)
    {
        $site ??= $this->site;

        return $this->actingAs($user)->postJson(route('attendance.scan.store', $site->attendanceToken()), $payload + [
            'latitude' => self::NEAR_LAT, 'longitude' => self::LNG, 'accuracy' => 20,
        ]);
    }

    public function test_worker_checks_in_then_out_inside_the_zone(): void
    {
        $this->actingAs($this->worker)->get(route('attendance.scan', $this->site->attendanceToken()))
            ->assertOk()->assertSee('Pointer mon entrée');

        $this->scan($this->worker, ['action' => 'in'])->assertOk()->assertJson(['status' => 'done', 'action' => 'in']);

        $attendance = Attendance::sole();
        $this->assertTrue($attendance->isOpen());
        $this->assertSame('2026-12-06', $attendance->date->toDateString());
        $this->assertLessThan(150, $attendance->check_in_distance);

        // Double appui sur « entrée » : rien n'est créé.
        $this->scan($this->worker, ['action' => 'in'])->assertOk()->assertJson(['status' => 'noop']);
        $this->assertSame(1, Attendance::count());

        // Sortie trop rapprochée : refusée et journalisée.
        $this->scan($this->worker, ['action' => 'out'])->assertStatus(422)->assertJson(['reason' => 'too_soon']);

        $this->travel(3)->hours();
        $this->scan($this->worker, ['action' => 'out'])->assertOk()->assertJson(['status' => 'done', 'action' => 'out']);

        $attendance->refresh();
        $this->assertSame(Attendance::OUT_SCANNED, $attendance->check_out_status);
        $this->assertSame(180, $attendance->durationMinutes());
    }

    public function test_scan_outside_the_zone_is_refused_and_logged(): void
    {
        $this->scan($this->worker, ['latitude' => self::FAR_LAT])
            ->assertStatus(422)->assertJson(['status' => 'refused', 'reason' => 'out_of_zone']);

        $this->assertSame(0, Attendance::count());
        $attempt = AttendanceAttempt::sole();
        $this->assertSame('out_of_zone', $attempt->reason);
        $this->assertSame($this->worker->id, $attempt->user_id);
        $this->assertGreaterThan(1500, $attempt->distance);
    }

    public function test_missing_or_imprecise_location_is_refused(): void
    {
        $this->scan($this->worker, ['latitude' => null, 'longitude' => null])->assertStatus(422)->assertJson(['reason' => 'no_location']);
        $this->scan($this->worker, ['accuracy' => 500])->assertStatus(422)->assertJson(['reason' => 'low_accuracy']);

        $this->assertSame(0, Attendance::count());
        $this->assertSame(2, AttendanceAttempt::count());
    }

    public function test_member_without_department_cannot_check_in(): void
    {
        $member = User::factory()->create(['site_id' => $this->site->id]);

        $this->scan($member)->assertStatus(422)->assertJson(['reason' => 'not_worker']);
        $this->assertSame(0, Attendance::count());
    }

    public function test_invalid_qr_code_is_refused(): void
    {
        $this->actingAs($this->worker)->get(route('attendance.scan', 'faux-jeton'))->assertNotFound();
        $this->actingAs($this->worker)->postJson(route('attendance.scan.store', 'faux-jeton'), ['latitude' => self::LAT, 'longitude' => self::LNG])
            ->assertNotFound();
        $this->assertSame('invalid_qr', AttendanceAttempt::sole()->reason);
    }

    public function test_old_qr_code_stops_working_after_regeneration(): void
    {
        $old = $this->site->attendanceToken();
        $this->site->regenerateAttendanceToken();

        $this->actingAs($this->worker)->get(route('attendance.scan', $old))->assertNotFound();
    }

    public function test_late_arrival_is_flagged(): void
    {
        $this->travelTo(now()->subWeek());
        AttendanceSchedule::create([
            'site_id' => $this->site->id, 'label' => 'Culte du dimanche', 'weekday' => 0,
            'start_time' => '08:30', 'end_time' => '12:00', 'tolerance_minutes' => 10,
        ]);
        $this->travelBack();
        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00:00'));

        $this->scan($this->worker)->assertOk();

        $attendance = Attendance::sole();
        $this->assertSame(30, $attendance->late_minutes);
        $this->assertSame('Culte du dimanche', $attendance->schedule->label);
    }

    public function test_on_time_arrival_is_not_late(): void
    {
        AttendanceSchedule::create([
            'site_id' => $this->site->id, 'label' => 'Culte', 'weekday' => 0,
            'start_time' => '08:55', 'end_time' => '12:00', 'tolerance_minutes' => 10,
        ]);

        $this->scan($this->worker)->assertOk();
        $this->assertSame(0, Attendance::sole()->late_minutes);
    }

    public function test_absences_are_computed_from_schedules(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00:00'));
        AttendanceSchedule::create([
            'site_id' => $this->site->id, 'department_id' => $this->department->id, 'label' => 'Culte', 'weekday' => 0,
            'start_time' => '08:00', 'end_time' => '12:00', 'tolerance_minutes' => 10,
        ]);
        $this->travelBack();
        $this->travelTo(CarbonImmutable::parse('2026-12-06 09:00:00'));

        // Présent le dimanche 29/11, absent le 22/11, et aujourd'hui (06/12) pas encore pointé.
        app(AttendanceService::class)->createCheckIn($this->worker, $this->site, CarbonImmutable::parse('2026-11-29 08:05:00'));

        $responsible = User::factory()->create(['site_id' => $this->site->id, 'role' => 'responsible']);
        $responsible->departments()->attach($this->department);

        $this->actingAs($responsible)
            ->get(route('attendance.history', ['from' => '2026-11-01', 'to' => '2026-12-06']))
            ->assertOk()
            ->assertViewHas('rows', function ($rows) {
                $row = $rows->firstWhere('worker.id', $this->worker->id);

                // 22/11 et 06/12 (commencé à 08:00, tolérance passée à 09:00) manqués ; 29/11 présent.
                return $row['summary']['absences'] === 2 && $row['summary']['days'] === 1;
            });

        $this->actingAs($responsible)->get(route('attendance.team'))
            ->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->firstWhere('worker.id', $this->worker->id)['state'] === 'absent');
    }

    public function test_forgotten_check_out_is_closed_the_next_day(): void
    {
        app(AttendanceService::class)->createCheckIn($this->worker, $this->site, CarbonImmutable::parse('2026-12-05 18:00:00'));

        $this->actingAs($this->worker)->get(route('attendance.mine'))->assertOk()->assertSee('Sortie oubliée');

        $attendance = Attendance::sole();
        $this->assertSame(Attendance::OUT_FORGOTTEN, $attendance->check_out_status);
        $this->assertNull($attendance->check_out_at);

        // Le lendemain, un nouveau scan crée bien une nouvelle entrée.
        $this->scan($this->worker)->assertOk()->assertJson(['action' => 'in']);
        $this->assertSame(2, Attendance::count());
    }

    public function test_responsible_corrects_a_forgotten_check_out(): void
    {
        $attendance = app(AttendanceService::class)->createCheckIn($this->worker, $this->site, CarbonImmutable::parse('2026-12-05 18:00:00'));
        app(AttendanceService::class)->closeForgotten();

        $responsible = User::factory()->create(['site_id' => $this->site->id, 'role' => 'responsible']);
        $responsible->departments()->attach($this->department);

        $this->actingAs($responsible)->patch(route('attendance.update', $attendance), [
            'check_in' => '18:00', 'check_out' => '21:30', 'note' => 'Oubli de sortie confirmé',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertSame(Attendance::OUT_CORRECTED, $attendance->check_out_status);
        $this->assertSame(210, $attendance->durationMinutes());
        $this->assertSame($responsible->id, $attendance->corrected_by);
    }

    public function test_responsible_adds_a_manual_attendance(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);

        $this->actingAs($admin)->post(route('attendance.store'), [
            'user_id' => $this->worker->id, 'site_id' => $this->site->id, 'date' => '2026-12-04',
            'check_in' => '17:00', 'check_out' => '19:00', 'note' => 'Téléphone déchargé',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attendance = Attendance::sole();
        $this->assertSame(120, $attendance->durationMinutes());
        $this->assertSame(Attendance::OUT_CORRECTED, $attendance->check_out_status);
    }

    public function test_access_rules(): void
    {
        $otherSite = Site::factory()->create();
        $otherDepartment = Department::factory()->create(['site_id' => $otherSite->id]);
        $outsider = User::factory()->create(['site_id' => $otherSite->id]);
        $outsider->departments()->attach($otherDepartment);

        $responsible = User::factory()->create(['site_id' => $this->site->id, 'role' => 'responsible']);
        $responsible->departments()->attach($this->department);
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);

        // Un simple ouvrier : seulement son historique.
        $this->actingAs($this->worker)->get(route('attendance.mine'))->assertOk();
        $this->actingAs($this->worker)->get(route('attendance.team'))->assertForbidden();
        $this->actingAs($this->worker)->get(route('attendance.sites'))->assertForbidden();

        // Le responsable voit ses ouvriers, pas ceux d'un autre département.
        $this->actingAs($responsible)->get(route('attendance.worker', $this->worker))->assertOk();
        $this->actingAs($responsible)->get(route('attendance.worker', $outsider))->assertForbidden();
        $this->actingAs($responsible)->get(route('attendance.team'))
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('worker.id')->contains($this->worker->id)
                && ! $rows->pluck('worker.id')->contains($outsider->id));
        $this->actingAs($responsible)->get(route('attendance.sites.edit', $this->site))->assertForbidden();

        // L'admin de site gère son site, pas les autres.
        $this->actingAs($admin)->get(route('attendance.sites.edit', $this->site))->assertOk();
        $this->actingAs($admin)->get(route('attendance.sites.edit', $otherSite))->assertForbidden();
        $this->actingAs($admin)->get(route('attendance.worker', $outsider))->assertForbidden();
    }

    public function test_all_pages_render(): void
    {
        $super = User::factory()->create(['site_id' => $this->site->id, 'role' => 'super_admin']);
        AttendanceSchedule::create([
            'site_id' => $this->site->id, 'label' => 'Culte', 'weekday' => 0,
            'start_time' => '08:00', 'end_time' => '12:00', 'tolerance_minutes' => 10,
        ]);
        $this->scan($this->worker)->assertOk();
        $this->scan($this->worker, ['latitude' => self::FAR_LAT]);

        $this->actingAs($super);
        $this->get(route('attendance.mine'))->assertOk();
        $this->get(route('attendance.team'))->assertOk()->assertSee($this->worker->last_name);
        $this->get(route('attendance.history'))->assertOk();
        $this->get(route('attendance.worker', $this->worker))->assertOk();
        $this->get(route('attendance.attempts'))->assertOk()->assertSee('Hors de la zone');
        $this->get(route('attendance.sites'))->assertOk();
        $this->get(route('attendance.sites.edit', $this->site))->assertOk()->assertSee('<svg', false);
        $this->get(route('attendance.sites.poster', $this->site))->assertOk();
        $this->get(route('attendance.export'))->assertOk()->assertDownload();
    }

    public function test_site_settings_and_schedules_are_saved(): void
    {
        $admin = User::factory()->create(['site_id' => $this->site->id, 'role' => 'admin']);

        $this->actingAs($admin)->put(route('attendance.sites.update', $this->site), [
            'latitude' => '14.70', 'longitude' => '-17.45', 'attendance_radius' => 200,
            'attendance_max_accuracy' => 80, 'timezone' => 'Africa/Dakar', 'attendance_enabled' => '1',
        ])->assertSessionHasNoErrors();

        $this->site->refresh();
        $this->assertSame(200, $this->site->attendance_radius);
        $this->assertSame('Africa/Dakar', $this->site->tz());

        $this->actingAs($admin)->post(route('attendance.schedules.store', $this->site), [
            'label' => 'Répétition', 'department_id' => $this->department->id, 'weekday' => 6,
            'start_time' => '16:00', 'end_time' => '18:00', 'tolerance_minutes' => 15, 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Répétition', AttendanceSchedule::sole()->label);
    }
}
