<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\Site;
use App\Models\Department;
use App\Exports\MembersExport;
use App\Exports\MembersImportTemplate;
use App\Imports\MembersImport;
use App\Services\Audit\Audit;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        // Périmètre du rôle : toute l'église, son site, ses départements ou lui-même.
        $query = $user->limitUsers(User::query())->with('site', 'departments', 'roleModel');

        // Filtre de recherche
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filtre par site (périmètre « toute l'église » uniquement)
        if ($user->hasChurchScope() && $request->filled('site_id')) {
            $query->where('site_id', $request->site_id);
        }

        // Filtre par rôle
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $members = $query->latest()->paginate(10)->withQueryString();

        $sites = $user->hasChurchScope() ? Site::all() : Site::whereKey($user->site_id)->get();
        $departments = $user->limitDepartments(Department::query())->get();
        $roles = Role::orderBy('name')->get();

        return view('members.index', compact('members', 'sites', 'departments', 'roles'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $assignable = $user->assignableRoles();

        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', 'in:M,F'],
            'password' => ['required', Rules\Password::defaults()],
        ];

        // Rôle : uniquement parmi ceux que l'utilisateur a le droit d'attribuer.
        if ($assignable) {
            $rules['role'] = ['required', Rule::in(array_keys($assignable))];
        }

        // Périmètre « toute l'église » : choix du site ; sinon le membre rejoint le site de l'auteur.
        if ($user->hasChurchScope()) {
            $rules['site_id'] = ['required', 'exists:sites,id'];
        }

        $validated = $request->validate($rules);

        $member = User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'gender' => $validated['gender'],
            'role' => $validated['role'] ?? Role::DEFAULT,
            'password' => Hash::make($validated['password']),
            'must_change_password' => true,
            'site_id' => $user->hasChurchScope() ? $validated['site_id'] : $user->site_id,
        ]);

        Audit::record('members.created', $member, $member->full_name.' ('.$member->email.')', ['role' => $member->role]);

        return redirect()->route('members.index')->with('status', 'member-created');
    }

    /** Départements dont l'utilisateur peut cocher/décocher l'appartenance pour ce membre. */
    private function manageableDepartmentIds(User $user, User $member)
    {
        return $user->limitDepartments(Department::where('site_id', $member->site_id))->pluck('id');
    }

    public function show(User $member)
    {
        $user = auth()->user();
        // Fiche visible dans le périmètre ; un super admin n'est visible que par un super admin.
        abort_unless($user->isSuperAdmin() || ($user->canReachUser($member) && ! $member->isSuperAdmin()), 403);

        $canEdit = $user->hasPermission('members.edit') && $user->canActOn($member);
        $sites = Site::all();
        // Charger les départements du site du membre
        $departments = Department::where('site_id', $member->site_id)->get();
        $editableDepartmentIds = $canEdit ? $this->manageableDepartmentIds($user, $member) : collect();
        $assignableRoles = $canEdit ? $user->assignableRoles() : [];

        return view('members.show', compact('member', 'sites', 'departments', 'editableDepartmentIds', 'assignableRoles', 'canEdit'));
    }

    public function update(Request $request, User $member)
    {
        $user = auth()->user();
        // Dans le périmètre, et jamais sur un rôle « au-dessus » du sien.
        abort_unless($user->canActOn($member), 403);
        $assignable = $user->assignableRoles();

        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$member->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', 'in:M,F'],
        ];

        // Sans « changer le rôle », le rôle ne bouge pas ; sinon seulement parmi les rôles autorisés
        // (le rôle actuel reste accepté, même s'il ne fait pas partie de la liste, pour ne jamais le changer par erreur).
        if ($assignable) {
            $rules['role'] = ['required', Rule::in(array_unique([...array_keys($assignable), $member->role]))];
        }

        if ($user->hasChurchScope()) {
            $rules['site_id'] = ['required', 'exists:sites,id'];
        }

        $validated = $request->validate($rules);

        // L'église garde toujours au moins un super admin.
        if ($member->isSuperAdmin() && ($validated['role'] ?? Role::SUPER_ADMIN) !== Role::SUPER_ADMIN
            && User::where('role', Role::SUPER_ADMIN)->count() <= 1) {
            return back()->withInput()->withErrors(['role' => 'C\'est le seul super admin : donnez d\'abord ce rôle à quelqu\'un d\'autre.']);
        }

        $oldRole = $member->role;
        $member->update($validated);
        $changed = array_keys(\Illuminate\Support\Arr::except($member->getChanges(), ['updated_at', 'role']));

        // Départements : seuls ceux que l'utilisateur gère changent, les autres sont conservés.
        $editable = $this->manageableDepartmentIds($user, $member);
        $requested = collect($request->input('departments', []))->map(fn ($id) => (int) $id)->intersect($editable);
        $kept = $member->departments()->pluck('departments.id')->diff($editable);
        $sync = $member->departments()->sync($kept->merge($requested)->unique()->values()->all());
        if ($sync['attached'] || $sync['detached']) {
            $changed[] = 'departments';
        }

        if ($member->role !== $oldRole) {
            $names = Role::whereIn('slug', [$oldRole, $member->role])->pluck('name', 'slug');
            Audit::record('members.role_changed', $member,
                $member->full_name.' : '.($names[$oldRole] ?? $oldRole).' → '.($names[$member->role] ?? $member->role),
                ['from' => $oldRole, 'to' => $member->role]);
        }
        if ($changed) {
            Audit::record('members.updated', $member, $member->full_name, ['fields' => $changed]);
        }

        return redirect()->route('members.show', $member)->with('status', 'member-updated');
    }

    public function export(Request $request)
    {
        $filters = $request->only(['search', 'site_id', 'role']);
        $user = auth()->user();

        Audit::record('members.exported', null, 'Fichier Excel des membres', ['filters' => array_filter($filters)]);

        return Excel::download(new MembersExport($filters, $user), 'membres_jesus_sauve.xlsx');
    }

    /** Modèle Excel prêt à remplir pour l'import des membres. */
    public function importTemplate()
    {
        $book = (new MembersImportTemplate(auth()->user()))->build();

        return response()->streamDownload(function () use ($book) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        }, 'modele_import_membres.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importPreview(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240',
        ]);

        $import = new MembersImport();
        Excel::import($import, $request->file('file'));
        $data = $import->rows;

        // Stocker en session pour la validation finale
        session(['import_data' => $data]);

        return view('members.import_preview', compact('data'));
    }

    public function importStore(Request $request)
    {
        $data = session('import_data');

        if (!$data) {
            return redirect()->route('members.index')->with('error', 'Aucune donnée à importer.');
        }

        // Mot de passe provisoire commun, à changer par chacun à sa première connexion.
        // (l'aperçu est une page de résultat POST : en cas d'erreur, on le réaffiche au lieu de « revenir en arrière »).
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'password' => ['required', Rules\Password::defaults()],
        ], [], ['password' => 'mot de passe provisoire']);
        if ($validator->fails()) {
            return view('members.import_preview', ['data' => $data])->withErrors($validator);
        }
        $validated = $validator->validated();
        $password = Hash::make($validated['password']);
        $importer = auth()->user();

        // Tout ou rien : une erreur au milieu du fichier n'en laisse pas la moitié importée.
        $imported = DB::transaction(function () use ($data, $password, $importer) {
            $count = 0;
            foreach ($data as $row) {
                if (($row['status'] ?? null) !== 'ready' || ! $row['site_id']) {
                    continue;
                }
                // Adresse prise entre l'aperçu et la confirmation : ligne ignorée.
                if ($row['email'] && User::where('email', $row['email'])->exists()) {
                    continue;
                }
                User::create([
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'gender' => $row['gender'] ?? 'M',
                    // Hors périmètre « toute l'église », les membres importés restent sur le site de l'importateur.
                    'site_id' => $importer->hasChurchScope() ? $row['site_id'] : $importer->site_id,
                    'role' => Role::DEFAULT,
                    'password' => $password,
                    'must_change_password' => true,
                ]);
                $count++;
            }

            return $count;
        });

        session()->forget('import_data');

        Audit::record('members.imported', null, $imported.' membre(s) importé(s)', ['count' => $imported]);

        return redirect()->route('members.index')->with('status', 'members-imported');
    }
}
