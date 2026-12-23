<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Audit\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Première connexion avec un mot de passe provisoire : la personne choisit le sien. */
class FirstPasswordController extends Controller
{
    public function edit(Request $request)
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.first-password');
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'password' => ['required', Password::defaults(), 'confirmed'],
        ], [
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ]);

        // Le mot de passe provisoire ne peut pas être gardé.
        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'Choisissez un mot de passe différent du mot de passe provisoire.']);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        Audit::record('auth.password_changed', null, 'Mot de passe provisoire remplacé (première connexion)');

        return redirect()->route('dashboard')->with('status', 'Votre mot de passe est enregistré. Bienvenue !');
    }
}
