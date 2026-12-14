<?php

namespace App\Http\Controllers\Testimonies;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Testimony;
use App\Services\Testimonies\TestimonyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TestimonyController extends Controller
{
    public const FILTERS = ['q', 'status', 'category', 'posted_by', 'type', 'from', 'to', 'month'];

    public function index(Request $request, Department $department): View
    {
        $filters = $request->only(self::FILTERS);

        // Par défaut, les archives ne sont visibles que si on les demande.
        $query = $department->testimonies()->filter($filters)
            ->when(empty($filters['status']), fn ($q) => $q->where('status', '!=', Testimony::STATUS_ARCHIVED));

        return view('testimonies.index', [
            'department' => $department,
            'testimonies' => $query->with('category')->withCount('audios')
                ->latest('received_at')->paginate(20)->withQueryString(),
            'filters' => $filters,
            'categories' => $department->testimonyCategories,
            'posters' => $department->testimonies()->whereNotNull('posted_by')->distinct()->orderBy('posted_by')->pluck('posted_by'),
        ]);
    }

    public function create(Department $department): View
    {
        return view('testimonies.create', [
            'department' => $department,
            'categories' => $department->testimonyCategories,
        ]);
    }

    public function store(Request $request, Department $department, TestimonyService $service): RedirectResponse
    {
        $data = $request->validate($this->rules($department) + [
            'audio' => ['nullable', 'file', 'max:102400', 'extensions:opus,ogg,oga,m4a,mp3,aac,wav,amr,weba'],
        ]);

        if (empty($data['content']) && ! $request->hasFile('audio')) {
            return back()->withInput()->withErrors(['content' => 'Saisissez le texte du témoignage ou joignez un audio.']);
        }

        $testimony = $service->createManual($department, $data, $request->file('audio'), $request->user());

        return redirect()->route('testimonies.show', [$department, $testimony])->with('status', 'Témoignage créé.');
    }

    public function show(Department $department, Testimony $testimony): View
    {
        $testimony->load(['category', 'audios', 'messages', 'creator', 'validator']);

        return view('testimonies.show', [
            'department' => $department,
            'testimony' => $testimony,
            'categories' => $department->testimonyCategories,
            'canManage' => Gate::allows('testimonies.manage', $department),
            'canEdit' => $this->canEdit($department, $testimony),
            'missingAudios' => $testimony->messages->where('type', 'audio')->whereNull('media_path')->count(),
        ]);
    }

    public function update(Request $request, Department $department, Testimony $testimony): RedirectResponse
    {
        abort_unless($this->canEdit($department, $testimony), 403, 'Seul un responsable peut modifier un témoignage validé ou archivé.');

        $data = $request->validate($this->rules($department) + [
            'transcriptions' => ['nullable', 'array'],
            'transcriptions.*' => ['nullable', 'string'],
        ]);

        $testimony->update(collect($data)->except('transcriptions')->all());

        // Corrections manuelles des transcriptions (le texte brut de Whisper reste intact).
        foreach ($data['transcriptions'] ?? [] as $audioId => $text) {
            $audio = $testimony->audios()->find($audioId);
            if ($audio) {
                $text = trim((string) $text);
                $audio->update(['transcription' => ($text === '' || $text === $audio->transcription_raw) ? null : $text]);
            }
        }

        return back()->with('status', 'Modifications enregistrées.');
    }

    public function updateStatus(Request $request, Department $department, Testimony $testimony): RedirectResponse
    {
        Gate::authorize('testimonies.manage', $department);

        $data = $request->validate(['status' => ['required', Rule::in(array_keys(config('testimonies.statuses')))]]);

        $changes = ['status' => $data['status']];
        if ($data['status'] === Testimony::STATUS_VALIDATED) {
            $changes += ['validated_by' => $request->user()->id, 'validated_at' => now(), 'archived_at' => null];
        } elseif ($data['status'] === Testimony::STATUS_ARCHIVED) {
            // Archivage = étape finale après validation humaine.
            $changes += ['archived_at' => now()];
            if (! $testimony->validated_at) {
                $changes += ['validated_by' => $request->user()->id, 'validated_at' => now()];
            }
        } else {
            $changes += ['validated_by' => null, 'validated_at' => null, 'archived_at' => null];
        }

        $testimony->update($changes);

        return back()->with('status', 'Statut : '.config('testimonies.statuses.'.$data['status']).'.');
    }

    public function destroy(Department $department, Testimony $testimony, TestimonyService $service): RedirectResponse
    {
        Gate::authorize('testimonies.manage', $department);

        $service->delete($testimony);

        return redirect()->route('testimonies.index', $department)
            ->with('status', "Témoignage {$testimony->reference} supprimé. Ses messages WhatsApp sont revenus dans le tri.");
    }

    /** @return array<string, mixed> */
    private function rules(Department $department): array
    {
        return [
            'received_at' => ['required', 'date'],
            'posted_by' => ['nullable', 'string', 'max:255'],
            'witness_name' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'testimony_category_id' => ['nullable', Rule::exists('testimony_categories', 'id')->where('department_id', $department->id)],
        ];
    }

    private function canEdit(Department $department, Testimony $testimony): bool
    {
        return $testimony->status === Testimony::STATUS_TO_REVIEW || Gate::allows('testimonies.manage', $department);
    }
}
