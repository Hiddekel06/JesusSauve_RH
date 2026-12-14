<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Site;
use App\Models\Department;
use App\Exports\MembersExport;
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
        $query = User::query()->with('site', 'departments');

        if ($user->role === 'super_admin') {
            // Voit tout
        } elseif ($user->role === 'admin') {
            // Voit tout son site
            $query->where('site_id', $user->site_id);
        } elseif ($user->role === 'responsible') {
            // Ne voit que les membres qui partagent au moins un de SES départements
            $myDeptIds = $user->departments->pluck('id');
            $query->where('site_id', $user->site_id)
                  ->whereHas('departments', function($q) use ($myDeptIds) {
                      $q->whereIn('departments.id', $myDeptIds);
                  });
        }

        // Filtre de recherche
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filtre par site (uniquement pour super_admin)
        if ($user->role === 'super_admin' && $request->filled('site_id')) {
            $query->where('site_id', $request->site_id);
        }

        // Filtre par rôle
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $members = $query->latest()->paginate(10)->withQueryString();

        if ($user->role === 'super_admin') {
            $sites = Site::all();
            $departments = Department::all();
        } else {
            $sites = Site::where('id', $user->site_id)->get();
            // Si responsable, il ne peut assigner que ses propres départements
            if ($user->role === 'responsible') {
                $departments = $user->departments;
            } else {
                $departments = Department::where('site_id', $user->site_id)->get();
            }
        }

        return view('members.index', compact('members', 'sites', 'departments'));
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

        // Seul le super_admin peut choisir le site, l'admin est forcé sur le sien
        if ($user->role === 'super_admin') {
            $rules['site_id'] = ['required', 'exists:sites,id'];
        }

        $validated = $request->validate($rules);

        $userData = [
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'gender' => $validated['gender'],
            'role' => $validated['role'] ?? 'member',
            'password' => Hash::make($validated['password']),
            'site_id' => ($user->role === 'super_admin') ? $request->site_id : $user->site_id,
        ];

        User::create($userData);

        return redirect()->route('members.index')->with('status', 'member-created');
    }

    /**
     * Un admin de site et un responsable ne gèrent que les membres de leur site ;
     * seul un super admin peut modifier un super admin.
     */
    private function authorizeMember(User $user, User $member): void
    {
        if ($user->role !== 'super_admin' && (int) $member->site_id !== (int) $user->site_id) {
            abort(403);
        }
        if ($member->role === 'super_admin' && $user->role !== 'super_admin') {
            abort(403);
        }
    }

    /** Départements dont l'utilisateur peut cocher/décocher l'appartenance pour ce membre. */
    private function manageableDepartmentIds(User $user, int $siteId)
    {
        $query = Department::where('site_id', $siteId);
        if ($user->role === 'responsible') {
            $query->whereIn('id', $user->departments()->pluck('departments.id'));
        }

        return $query->pluck('id');
    }

    public function show(User $member)
    {
        $user = auth()->user();
        $this->authorizeMember($user, $member);

        $sites = Site::all();
        // Charger les départements du site du membre
        $departments = Department::where('site_id', $member->site_id)->get();
        $editableDepartmentIds = $this->manageableDepartmentIds($user, (int) $member->site_id);
        $assignableRoles = $user->assignableRoles();

        return view('members.show', compact('member', 'sites', 'departments', 'editableDepartmentIds', 'assignableRoles'));
    }

    public function update(Request $request, User $member)
    {
        $user = auth()->user();
        $this->authorizeMember($user, $member);
        $assignable = $user->assignableRoles();

        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$member->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', 'in:M,F'],
        ];

        // Le responsable ne change pas les rôles ; les autres seulement parmi les rôles autorisés.
        if ($assignable) {
            $rules['role'] = ['required', Rule::in(array_keys($assignable))];
        }

        if ($user->role === 'super_admin') {
            $rules['site_id'] = ['required', 'exists:sites,id'];
        }

        $validated = $request->validate($rules);

        $member->update($validated);

        // Départements : seuls ceux que l'utilisateur gère changent, les autres sont conservés.
        $editable = $this->manageableDepartmentIds($user, (int) $member->site_id);
        $requested = collect($request->input('departments', []))->map(fn ($id) => (int) $id)->intersect($editable);
        // (Pour un admin, tous les départements du site sont modifiables : rien d'autre n'est conservé.)
        $kept = $user->role === 'responsible'
            ? $member->departments()->pluck('departments.id')->diff($editable)
            : collect();
        $member->departments()->sync($kept->merge($requested)->unique()->values()->all());

        return redirect()->route('members.show', $member)->with('status', 'member-updated');
    }
    public function export(Request $request)
    {
        $filters = $request->only(['search', 'site_id', 'role']);
        $user = auth()->user();
        
        return Excel::download(new MembersExport($filters, $user), 'membres_jesus_sauve.xlsx');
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
                    // Hors super admin, les membres importés restent sur le site de l'importateur.
                    'site_id' => auth()->user()->role === 'super_admin' ? $row['site_id'] : auth()->user()->site_id,
                    'role' => 'member',
                    'password' => Hash::make('password'),
                ]);
            }
        }

        session()->forget('import_data');

        return redirect()->route('members.index')->with('status', 'members-imported');
    }
}
