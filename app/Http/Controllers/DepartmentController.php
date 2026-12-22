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

        // Permission « departments.manage » (route) + site dans le périmètre (église ou son site).
        $user = auth()->user();
        abort_unless(
            in_array($user->accessScope(), ['church', 'site'], true) && $user->canReachSite(Site::findOrFail($validated['site_id'])),
            403
        );

        Department::create($validated);

        return back()->with('status', 'department-created');
    }
}
