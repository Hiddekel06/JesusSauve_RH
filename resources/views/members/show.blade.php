<x-app-layout :title="$member->full_name">
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('members.index') }}" class="back-link">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
            Retour à la liste
        </a>

        {{-- En-tête du membre --}}
        <div class="card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
            <span class="avatar avatar-lg">{{ $member->initials() }}</span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="page-title truncate">{{ $member->full_name }}</h1>
                    <span class="{{ $member->roleModel?->grantedPermissions()->isNotEmpty() ? 'badge-brand' : 'badge-gray' }}">{{ $member->roleLabel() }}</span>
                </div>
                <p class="page-subtitle truncate">{{ $member->email }} · {{ $member->site->name ?? 'Sans site' }}</p>
            </div>
        </div>

        <x-flash :messages="['member-updated' => 'Profil mis à jour avec succès.']" />

        @unless($canEdit)
            <div class="alert-info mb-6">Vous pouvez consulter cette fiche, mais pas la modifier.</div>
        @endunless

        <form action="{{ route('members.update', $member) }}" method="POST" class="grid grid-cols-1 gap-6 pb-12 lg:grid-cols-3">
            @csrf
            @method('PUT')
            <fieldset @disabled(! $canEdit) class="contents">

            <div class="space-y-6 lg:col-span-2">
                {{-- Identité --}}
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Identité & contact</h2>
                    </div>
                    <div class="card-body grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label class="label" for="m-first">Prénom</label>
                            <input id="m-first" type="text" name="first_name" value="{{ old('first_name', $member->first_name) }}" required class="input">
                        </div>
                        <div>
                            <label class="label" for="m-last">Nom</label>
                            <input id="m-last" type="text" name="last_name" value="{{ old('last_name', $member->last_name) }}" required class="input">
                        </div>
                        <div>
                            <label class="label" for="m-email">Email</label>
                            <input id="m-email" type="email" name="email" value="{{ old('email', $member->email) }}" required class="input">
                        </div>
                        <div>
                            <label class="label" for="m-phone">Téléphone</label>
                            <input id="m-phone" type="text" name="phone" value="{{ old('phone', $member->phone) }}" class="input">
                        </div>
                        <div>
                            <label class="label" for="m-gender">Genre</label>
                            <select id="m-gender" name="gender" required class="input">
                                <option value="M" {{ $member->gender === 'M' ? 'selected' : '' }}>Homme</option>
                                <option value="F" {{ $member->gender === 'F' ? 'selected' : '' }}>Femme</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Départements --}}
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Service & départements</h2>
                            <p class="card-subtitle">Départements auxquels ce membre participe dans son site.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @forelse($departments as $dept)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 px-3 py-2.5 transition-colors hover:bg-gray-50 has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50/50">
                                <input type="checkbox" name="departments[]" value="{{ $dept->id }}"
                                    {{ $member->departments->contains($dept->id) ? 'checked' : '' }}
                                    @disabled(! $editableDepartmentIds->contains($dept->id))
                                    class="checkbox">
                                <span class="text-sm text-gray-700">{{ $dept->name }}</span>
                            </label>
                            @empty
                            <div class="col-span-full rounded-lg border border-dashed border-gray-200 py-6 text-center text-sm text-gray-500">
                                Aucun département disponible pour ce site.
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                {{-- Administration --}}
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Administration</h2>
                    </div>
                    <div class="card-body space-y-5">
                        <div>
                            <label class="label" for="m-role">Rôle</label>
                            @if($assignableRoles)
                                <select id="m-role" name="role" required class="input">
                                    @unless(array_key_exists($member->role, $assignableRoles))
                                        {{-- Rôle actuel hors de la liste : conservé tel quel tant qu'on n'en choisit pas un autre --}}
                                        <option value="{{ $member->role }}" selected>{{ $member->roleLabel() }} (actuel)</option>
                                    @endunless
                                    @foreach($assignableRoles as $value => $label)
                                        <option value="{{ $value }}" @selected(old('role', $member->role) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('role')<p class="error">{{ $message }}</p>@enderror
                            @else
                                <p class="input bg-gray-50 text-gray-600">{{ $member->roleLabel() }}</p>
                                <p class="hint">Votre rôle ne permet pas de changer celui-ci.</p>
                            @endif
                        </div>

                        <div {{ ! Auth::user()->hasChurchScope() ? 'style=display:none' : '' }}>
                            <label class="label" for="m-site">Site de rattachement</label>
                            <select id="m-site" name="site_id" required class="input">
                                @foreach($sites as $site)
                                    <option value="{{ $site->id }}" {{ $member->site_id == $site->id ? 'selected' : '' }}>{{ $site->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if($canEdit)
                            <button type="submit" class="btn-primary w-full">Enregistrer les modifications</button>
                        @endif
                    </div>
                </div>

                {{-- Compte --}}
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Compte</h2>
                    </div>
                    <dl class="divide-y divide-gray-100 text-sm">
                        <div class="flex items-center justify-between px-5 py-3">
                            <dt class="text-gray-500">Inscrit le</dt>
                            <dd class="font-medium text-gray-900">{{ $member->created_at->format('d/m/Y') }}</dd>
                        </div>
                        <div class="flex items-center justify-between px-5 py-3">
                            <dt class="text-gray-500">Email vérifié</dt>
                            <dd>
                                @if($member->email_verified_at)
                                    <span class="badge-brand">Oui</span>
                                @else
                                    <span class="badge-gray">Non</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
            </fieldset>
        </form>
    </div>
</x-app-layout>
