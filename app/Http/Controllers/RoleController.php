<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\Audit\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Rôles et permissions (super admin uniquement, voir la route). */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->get()
            ->sortBy(fn (Role $role) => [$role->isSuperAdmin() ? 0 : 1, -$role->scopeRank(), $role->name])
            ->values();

        return view('roles.index', [
            'roles' => $roles,
            'catalogCount' => count(Role::catalog()),
        ]);
    }

    public function create()
    {
        return view('roles.form', ['role' => new Role(['scope' => 'self', 'permissions' => []])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $role = Role::create($data + ['slug' => $this->uniqueSlug($data['name'])]);
        Audit::record('roles.created', $role, $role->name, ['scope' => $role->scope, 'permissions' => $role->permissions]);

        return redirect()->route('roles.edit', $role)->with('status', 'Rôle « '.$role->name.' » créé.');
    }

    public function edit(Role $role)
    {
        $role->loadCount('users');

        return view('roles.form', [
            'role' => $role,
            'replacements' => Role::whereKeyNot($role->id)->where('slug', '!=', Role::SUPER_ADMIN)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        // Le super admin garde toujours tous les droits : son rôle n'est pas modifiable.
        abort_if($role->isSuperAdmin(), 403);

        $before = ['scope' => $role->scope, 'permissions' => $role->permissions ?? []];
        $role->update($this->validated($request, $role));

        $added = array_values(array_diff($role->permissions ?? [], $before['permissions']));
        $removed = array_values(array_diff($before['permissions'], $role->permissions ?? []));
        Audit::record('roles.updated', $role, $role->name, array_filter([
            'added' => $added,
            'removed' => $removed,
            'scope' => $role->scope !== $before['scope'] ? [$before['scope'], $role->scope] : null,
        ]));

        return redirect()->route('roles.edit', $role)->with('status', 'Rôle « '.$role->name.' » enregistré.');
    }

    public function destroy(Request $request, Role $role)
    {
        abort_if($role->is_system, 403);

        $count = $role->users()->count();
        if ($count > 0) {
            $request->validate([
                'replacement' => ['required', Rule::exists('roles', 'slug')->whereNot('id', $role->id)->whereNot('slug', Role::SUPER_ADMIN)],
            ], ['replacement.required' => 'Choisissez le rôle à donner aux '.$count.' membre(s) concerné(s).']);

            User::where('role', $role->slug)->update(['role' => $request->input('replacement')]);
        }

        $role->delete();
        Audit::record('roles.deleted', null, $role->name, array_filter(['members_moved' => $count, 'replacement' => $request->input('replacement')]));

        return redirect()->route('roles.index')->with('status', 'Rôle « '.$role->name.' » supprimé.');
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'scope' => ['required', Rule::in(array_keys(Role::scopes()))],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in(array_keys(Role::catalog()))],
        ], [
            'name.unique' => 'Un rôle porte déjà ce nom.',
        ]);

        $data['permissions'] = array_values(array_unique($data['permissions'] ?? []));

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'role';
        $slug = $base;
        for ($i = 2; Role::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'_'.$i;
        }

        return $slug;
    }
}
