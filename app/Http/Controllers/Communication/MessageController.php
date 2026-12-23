<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Message;
use App\Models\PushSubscription;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use App\Services\Communication\Audience;
use App\Services\Communication\CommunicationSettings;
use App\Services\Communication\Messenger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MessageController extends Controller
{
    public function __construct(private CommunicationSettings $settings) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $messages = Message::with('sender:id,first_name,last_name')
            ->when(! $user->hasChurchScope(), fn ($q) => $q->where('sender_id', $user->id))
            ->latest()->paginate(20);

        return view('communication.index', [
            'messages' => $messages,
            'smsEnabled' => $this->settings->smsEnabled(),
            'mailEnabled' => $this->settings->mailEnabled(),
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();

        return view('communication.create', [
            'sites' => $user->limitSites(Site::query())->orderBy('name')->get(['id', 'name']),
            'departments' => $user->limitDepartments(Department::query())->with('site:id,name')->orderBy('name')->get(['id', 'name', 'site_id']),
            'roles' => Role::orderBy('name')->get(['slug', 'name']),
            'smsEnabled' => $this->settings->smsEnabled(),
            'mailEnabled' => $this->settings->mailEnabled(),
            'reach' => $user->limitUsers(User::query())->count(),
        ]);
    }

    /** Nombre de destinataires, et combien sont joignables par chaque canal. */
    public function preview(Request $request)
    {
        $audience = $this->audience($request, false);
        $query = Audience::query($audience, $request->user());

        return response()->json([
            'total' => (clone $query)->count(),
            'phone' => (clone $query)->whereNotNull('phone')->where('phone', '!=', '')->count(),
            'email' => (clone $query)->whereNotNull('email')->where('email', '!=', '')->count(),
            'push' => PushSubscription::whereIn('user_id', (clone $query)->select('users.id'))->distinct()->count('user_id'),
        ]);
    }

    /** Recherche de personnes (dans sa portée) pour un envoi individuel. */
    public function people(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $request->user()->limitUsers($query = User::query());

        return response()->json($query
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w
                ->where('first_name', 'like', "%$q%")->orWhere('last_name', 'like', "%$q%")
                ->orWhere('email', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->orderBy('first_name')->limit(15)
            ->get(['users.id', 'first_name', 'last_name', 'phone', 'email'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->full_name, 'hint' => $u->phone ?: $u->email]));
    }

    public function store(Request $request, Messenger $messenger)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
            'url' => ['nullable', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (! \App\Models\Message::isInternalUrl($value)) {
                    $fail('Le lien doit mener à une page de l\'application (ex. /pta).');
                }
            }],
            'channels' => ['nullable', 'array'],
            'channels.*' => [Rule::in(['sms', 'email'])],
        ], [
            'title.required' => 'Donnez un titre au message.',
            'body.required' => 'Écrivez le message.',
        ]);
        $audience = $this->audience($request, true);
        $channels = $data['channels'] ?? [];

        if (in_array('sms', $channels, true) && ! $this->settings->smsEnabled()) {
            throw ValidationException::withMessages(['channels' => 'Les SMS ne sont pas encore configurés.']);
        }
        if (in_array('email', $channels, true) && ! $this->settings->mailEnabled()) {
            throw ValidationException::withMessages(['channels' => 'L\'envoi d\'emails n\'est pas encore configuré.']);
        }

        $message = $messenger->send($request->user(), $data['title'], $data['body'], $data['url'] ?? null, $audience, $channels);
        if (! $message) {
            throw ValidationException::withMessages(['audience' => 'Aucun destinataire ne correspond à ce choix.']);
        }

        return redirect()->route('communication.show', $message)
            ->with('status', 'Message en cours d\'envoi à '.$message->recipients_count.' personne'.($message->recipients_count > 1 ? 's' : '').'.');
    }

    public function show(Request $request, Message $message)
    {
        $user = $request->user();
        abort_unless($user->hasChurchScope() || $message->sender_id === $user->id, 403);

        $filter = $request->input('filtre');
        $recipients = $message->recipients()->with('user:id,first_name,last_name,phone,email')
            ->when($filter === 'echecs', fn ($q) => $q->where(fn ($w) => $w->where('push_status', 'failed')->orWhere('sms_status', 'failed')->orWhere('email_status', 'failed')))
            ->when($filter === 'non-lus', fn ($q) => $q->whereNull('read_at'))
            ->orderBy('id')->paginate(50)->withQueryString();

        return view('communication.show', [
            'message' => $message->load('sender:id,first_name,last_name'),
            'recipients' => $recipients,
            'readCount' => $message->recipients()->whereNotNull('read_at')->count(),
            'filter' => $filter,
        ]);
    }

    private function audience(Request $request, bool $strict): array
    {
        $type = $request->input('audience_type', 'all');
        if (! in_array($type, Audience::TYPES, true)) {
            $type = 'all';
        }
        $ids = array_values(array_filter((array) $request->input('audience_ids', []), fn ($v) => $v !== null && $v !== ''));
        if ($strict && $type !== 'all' && ! $ids) {
            throw ValidationException::withMessages(['audience' => 'Choisissez au moins un destinataire.']);
        }

        return ['type' => $type, 'ids' => $ids];
    }
}
