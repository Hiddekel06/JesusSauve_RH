<?php

namespace App\Http\Controllers\Testimonies;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\WhatsappMessage;
use App\Services\Testimonies\TestimonyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Écran de tri : les messages importés deviennent des témoignages (ou sont ignorés)
 * uniquement par décision humaine.
 */
class TriageController extends Controller
{
    public const VIEWS = ['candidats' => 'Suggestions', 'tous' => 'Tous les messages à trier', 'ignores' => 'Ignorés'];

    public function index(Request $request, Department $department): View
    {
        $view = array_key_exists($request->query('vue'), self::VIEWS) ? $request->query('vue') : 'candidats';

        $query = WhatsappMessage::where('department_id', $department->id)
            ->when($view === 'candidats', fn ($q) => $q->where('triage_status', 'pending')->where('is_candidate', true))
            ->when($view === 'tous', fn ($q) => $q->where('triage_status', 'pending'))
            ->when($view === 'ignores', fn ($q) => $q->where('triage_status', 'ignored')->whereNotIn('type', ['system', 'deleted']))
            ->when($request->query('expediteur'), fn ($q, $v) => $q->where('sender', $v))
            ->orderBy('sent_at')->orderBy('id');

        $messages = $query->paginate(80)->withQueryString();

        // Regroupe les messages consécutifs d'une même annonce en un bloc.
        $blocks = [];
        foreach ($messages as $message) {
            $last = array_key_last($blocks);
            if ($message->suggested_group && $last !== null && $blocks[$last]['group'] === $message->suggested_group) {
                $blocks[$last]['messages'][] = $message;
            } else {
                $blocks[] = [
                    'group' => $message->suggested_group,
                    'witness' => $message->suggested_witness,
                    'messages' => [$message],
                ];
            }
        }

        $counts = WhatsappMessage::where('department_id', $department->id)
            ->selectRaw("sum(case when triage_status = 'pending' and is_candidate = 1 then 1 else 0 end) as candidats")
            ->selectRaw("sum(case when triage_status = 'pending' then 1 else 0 end) as tous")
            ->selectRaw("sum(case when triage_status = 'ignored' and type not in ('system','deleted') then 1 else 0 end) as ignores")
            ->first();

        return view('testimonies.triage.index', [
            'department' => $department,
            'view' => $view,
            'messages' => $messages,
            'blocks' => $blocks,
            'counts' => $counts,
            'senders' => WhatsappMessage::where('department_id', $department->id)->whereNotNull('sender')
                ->distinct()->orderBy('sender')->pluck('sender'),
            'categories' => $department->testimonyCategories,
        ]);
    }

    public function createTestimony(Request $request, Department $department, TestimonyService $service): RedirectResponse
    {
        $data = $request->validate([
            'message_ids' => ['required', 'array', 'min:1'],
            'message_ids.*' => ['integer'],
            'witness_name' => ['nullable', 'string', 'max:255'],
            'testimony_category_id' => ['nullable', Rule::exists('testimony_categories', 'id')->where('department_id', $department->id)],
        ], ['message_ids.required' => 'Sélectionnez au moins un message.']);

        $testimony = $service->createFromMessages(
            $department,
            $data['message_ids'],
            ['witness_name' => $data['witness_name'] ?? null, 'testimony_category_id' => $data['testimony_category_id'] ?? null],
            $request->user()
        );

        return back()->with('created', [
            'reference' => $testimony->reference,
            'url' => route('testimonies.show', [$department, $testimony]),
        ]);
    }

    public function ignore(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate(['message_ids' => ['required', 'array'], 'message_ids.*' => ['integer']]);

        $count = WhatsappMessage::where('department_id', $department->id)
            ->whereIn('id', $data['message_ids'])->where('triage_status', 'pending')
            ->update(['triage_status' => 'ignored']);

        return back()->with('status', "{$count} message(s) ignoré(s).");
    }

    /** Écarte d'un coup tous les messages à trier qui ne sont pas des suggestions ("Amen", "Bonjour"...). */
    public function ignoreNonCandidates(Department $department): RedirectResponse
    {
        $count = WhatsappMessage::where('department_id', $department->id)
            ->where('triage_status', 'pending')->where('is_candidate', false)
            ->update(['triage_status' => 'ignored']);

        return back()->with('status', "{$count} message(s) sans intérêt ignoré(s). Ils restent consultables dans « Ignorés ».");
    }

    public function restore(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate(['message_ids' => ['required', 'array'], 'message_ids.*' => ['integer']]);

        $count = WhatsappMessage::where('department_id', $department->id)
            ->whereIn('id', $data['message_ids'])->where('triage_status', 'ignored')
            ->update(['triage_status' => 'pending']);

        return back()->with('status', "{$count} message(s) remis dans le tri.");
    }

    /** Écoute d'un vocal (ou affichage d'une image) avant même la création du témoignage. */
    public function media(Department $department, WhatsappMessage $message): StreamedResponse
    {
        abort_unless($message->department_id === $department->id && $message->media_path, 404);

        return Storage::disk(config('testimonies.disk'))->response(
            $message->media_path,
            $message->media_filename,
            ['Cache-Control' => 'private, max-age=3600']
        );
    }
}
