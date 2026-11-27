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
        
        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', 'in:M,F'],
            'role' => ['required', 'string'],
            'password' => ['required', Rules\Password::defaults()],
        ];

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
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'site_id' => ($user->role === 'super_admin') ? $request->site_id : $user->site_id,
        ];

        User::create($userData);

        return redirect()->route('members.index')->with('status', 'member-created');
    }

    public function show(User $member)
    {
        $user = auth()->user();
        
        // Sécurité : l'admin ne peut voir que les membres de son site
        if ($user->role === 'admin' && $member->site_id !== $user->site_id) {
            abort(403);
        }
        
        // Sécurité : le responsable ne peut voir que les gens de son site
        if ($user->role === 'responsible' && $member->site_id !== $user->site_id) {
            abort(403);
        }

        $sites = Site::all();
        // Charger les départements du site du membre
        $departments = Department::where('site_id', $member->site_id)->get();

        return view('members.show', compact('member', 'sites', 'departments'));
    }

    public function update(Request $request, User $member)
    {
        $user = auth()->user();
        
        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$member->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', 'in:M,F'],
            'role' => ['required', 'string'],
        ];

        if ($user->role === 'super_admin') {
            $rules['site_id'] = ['required', 'exists:sites,id'];
        }

        $validated = $request->validate($rules);

        $member->update($validated);

        if ($request->has('departments')) {
            $member->departments()->sync($request->departments);
        } else {
            $member->departments()->detach();
        }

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
                    'site_id' => $row['site_id'],
                    'role' => 'member',
                    'password' => Hash::make('password'),
                ]);
            }
        }

        session()->forget('import_data');

        return redirect()->route('members.index')->with('status', 'members-imported');
    }
}
