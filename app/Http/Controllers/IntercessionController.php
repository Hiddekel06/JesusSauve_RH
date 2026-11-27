<?php

namespace App\Http\Controllers;

use App\Models\PrayerWord;
use App\Models\Department;
use Illuminate\Http\Request;

class IntercessionController extends Controller
{
    public function index(Department $department)
    {
        // Vérifier que le département est bien de type Intercession (via son slug)
        $department->load('type');
        if (!$department->type || $department->type->slug !== 'intercession') {
            abort(404, 'Ce département n\'est pas un groupe d\'intercession.');
        }

        // Vérifier que l'utilisateur appartient à ce département (ou est admin)
        $user = auth()->user();
        if ($user->role !== 'super_admin' && !$user->departments->contains($department->id)) {
            abort(403, 'Vous ne faites pas partie de ce groupe d\'intercession.');
        }

        $words = PrayerWord::where('department_id', $department->id)
            ->with('user')
            ->latest()
            ->paginate(15);

        return view('intercession.index', compact('department', 'words'));
    }

    public function store(Request $request, Department $department)
    {
        $request->validate([
            'type' => 'required|in:vision,songe',
            'content' => 'required|string',
            'received_at' => 'required|date',
        ]);

        PrayerWord::create([
            'user_id' => auth()->id(),
            'department_id' => $department->id,
            'type' => $request->type,
            'content' => $request->content,
            'received_at' => $request->received_at,
        ]);

        return back()->with('status', 'word-added');
    }
}
