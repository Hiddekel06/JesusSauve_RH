<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\Site;
use App\Models\Department;
use App\Exports\MembersExport;
use App\Exports\MembersImportTemplate;
use App\Imports\MembersImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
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

        User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'gender' => $validated['gender'],
            'role' => $validated['role'] ?? Role::DEFAULT,
            'password' => Hash::make($validated['password']),
            'site_id' => $user->hasChurchScope() ? $validated['site_id'] : $user->site_id,
        ]);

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

        // Sans « changer le rôle », le rôle ne bouge pas ; sinon seulement parmi les rôles autorisés.
        if ($assignable) {
            $rules['role'] = ['required', Rule::in(array_keys($assignable))];
        }

        if ($user->hasChurchScope()) {
            $rules['site_id'] = ['required', 'exists:sites,id'];
        }

        $validated = $request->validate($rules);

        $member->update($validated);

        // Départements : seuls ceux que l'utilisateur gère changent, les autres sont conservés.
        $editable = $this->manageableDepartmentIds($user, $member);
        $requested = collect($request->input('departments', []))->map(fn ($id) => (int) $id)->intersect($editable);
        $kept = $member->departments()->pluck('departments.id')->diff($editable);
        $member->departments()->sync($kept->merge($requested)->unique()->values()->all());

        return redirect()->route('members.show', $member)->with('status', 'member-updated');
    }

    public function export(Request $request)
    {
        $filters = $request->only(['search', 'site_id', 'role']);
        $user = auth()->user();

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

        foreach ($data as $row) {
            if ($row['site_id']) {
                User::create([
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'gender' => $row['gender'] ?? 'M',
                    // Hors périmètre « toute l'église », les membres importés restent sur le site de l'importateur.
                    'site_id' => auth()->user()->hasChurchScope() ? $row['site_id'] : auth()->user()->site_id,
                    'role' => Role::DEFAULT,
                    'password' => Hash::make('password'),
                ]);
            }
        }

        session()->forget('import_data');

        return redirect()->route('members.index')->with('status', 'members-imported');
    }
}
