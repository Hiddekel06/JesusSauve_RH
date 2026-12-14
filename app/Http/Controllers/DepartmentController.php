<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Site;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'site_id' => 'required|exists:sites,id',
            'department_type_id' => 'nullable|exists:department_types,id',
        ]);

        // Vérification de permission : seul super_admin ou admin du site concerné
        $user = auth()->user();
        if ($user->role !== 'super_admin' && ($user->role !== 'admin' || $user->site_id != $validated['site_id'])) {
            abort(403);
        }

        Department::create($validated);

        return back()->with('status', 'department-created');
    }
}
