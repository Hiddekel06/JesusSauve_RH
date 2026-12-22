<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Country;
use App\Models\DepartmentType;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        // Sites du périmètre du rôle, le siège en premier.
        $query = $user->limitSites(Site::query())->with(['country'])->withCount(['users', 'departments'])
            ->orderBy('is_headquarters', 'desc')
            ->orderBy('created_at', 'desc');

        $sites = $query->get();
        $countries = Country::orderBy('name')->get();
            
        return view('sites.index', compact('sites', 'countries'));
    }

    public function store(Request $request)
    {
        // Créer un site : permission « sites.manage » avec le périmètre « toute l'église ».
        abort_unless(auth()->user()->hasChurchScope(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id',
            'address' => 'nullable|string|max:255',
            'is_headquarters' => 'boolean',
        ]);

        Site::create($validated);

        return redirect()->route('sites.index')->with('status', 'site-created');
    }

    public function update(Request $request, Site $site)
    {
        abort_unless(auth()->user()->canReachSite($site), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id',
            'address' => 'nullable|string|max:255',
            'is_headquarters' => 'boolean',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('sites-logos', 'public');
            $validated['logo_path'] = $path;
        }

        $site->update($validated);

        return redirect()->route('sites.index')->with('status', 'site-updated');
    }

    public function show(Site $site)
    {
        abort_unless(auth()->user()->canReachSite($site), 403);

        $site->load(['departments' => function($query) {
            $query->withCount('users')->with('type');
        }]);

        $departmentTypes = DepartmentType::orderBy('name')->get();

        return view('sites.show', compact('site', 'departmentTypes'));
    }
}
