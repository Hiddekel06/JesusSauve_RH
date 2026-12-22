<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSchedule;
use App\Models\Site;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use App\Services\Attendance\AttendanceScope;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Paramètres du pointage par site : position GPS, rayon, QR code, horaires. */
class SiteSettingsController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('attendance.sites');
        $user = $request->user();

        $sites = Site::withCount('attendanceSchedules')
            ->whereIn('id', AttendanceScope::sites($user)->filter(fn ($site) => AttendanceScope::canManageSite($user, $site))->pluck('id'))
            ->orderByDesc('is_headquarters')->orderBy('name')
            ->get();

        return view('attendance.sites.index', compact('sites'));
    }

    public function edit(Site $site)
    {
        Gate::authorize('attendance.site', $site);
        $site->load(['attendanceSchedules' => fn ($q) => $q->with('department')->orderBy('weekday')->orderBy('start_time'), 'departments']);

        return view('attendance.sites.edit', [
            'site' => $site,
            'qr' => $this->qrSvg($site->scanUrl(), 220),
            'timezones' => \DateTimeZone::listIdentifiers(),
            'isLocalUrl' => (bool) preg_match('#^https?://(localhost|127\.|\[::1\])#', $site->scanUrl()),
        ]);
    }

    public function update(Request $request, Site $site)
    {
        Gate::authorize('attendance.site', $site);

        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'attendance_radius' => ['required', 'integer', 'min:20', 'max:5000'],
            'attendance_max_accuracy' => ['required', 'integer', 'min:10', 'max:5000'],
            'timezone' => ['nullable', Rule::in(\DateTimeZone::listIdentifiers())],
            'attendance_enabled' => ['boolean'],
        ]);
        $data['attendance_enabled'] = $request->boolean('attendance_enabled');

        $site->update($data);

        return back()->with('status', 'Paramètres du pointage enregistrés.');
    }

    /** Nouveau QR code : l'ancien (affiché ou photographié) ne fonctionne plus. */
    public function regenerate(Site $site)
    {
        Gate::authorize('attendance.site', $site);
        $site->regenerateAttendanceToken();

        return back()->with('status', 'Nouveau QR code généré. Pensez à réimprimer l\'affiche.');
    }

    /** Affiche imprimable à coller à l'entrée du site. */
    public function poster(Site $site)
    {
        Gate::authorize('attendance.site', $site);

        return view('attendance.sites.poster', [
            'site' => $site,
            'qr' => $this->qrSvg($site->scanUrl(), 520),
        ]);
    }

    public function storeSchedule(Request $request, Site $site)
    {
        Gate::authorize('attendance.site', $site);
        $site->attendanceSchedules()->create($this->validateSchedule($request, $site));

        return back()->with('status', 'Horaire ajouté.');
    }

    public function updateSchedule(Request $request, AttendanceSchedule $schedule)
    {
        Gate::authorize('attendance.site', $schedule->site);
        $schedule->update($this->validateSchedule($request, $schedule->site));

        return back()->with('status', 'Horaire modifié.');
    }

    public function destroySchedule(AttendanceSchedule $schedule)
    {
        Gate::authorize('attendance.site', $schedule->site);
        $schedule->delete();

        return back()->with('status', 'Horaire supprimé.');
    }

    private function validateSchedule(Request $request, Site $site): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('site_id', $site->id)],
            'weekday' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'is_active' => ['boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function qrSvg(string $url, int $size): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd())))->writeString($url);

        return preg_replace('/^<\?xml.*?\?>\s*/', '', $svg);
    }
}
