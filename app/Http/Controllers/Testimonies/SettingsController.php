<?php

namespace App\Http\Controllers\Testimonies;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\TestimonyCategory;
use App\Models\TestimonySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Paramètres du module, modifiables par les responsables (sans toucher au code).
 */
class SettingsController extends Controller
{
    public const WHISPER_MODELS = ['tiny', 'base', 'small', 'medium', 'large-v3'];

    public function edit(Department $department): View
    {
        Gate::authorize('testimonies.manage', $department);

        return view('testimonies.settings', [
            'department' => $department,
            'settings' => TestimonySetting::for($department)->values(),
            'categories' => $department->testimonyCategories()->withCount('testimonies')->get(),
            'models' => self::WHISPER_MODELS,
            'colors' => TestimonyCategory::COLORS,
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        Gate::authorize('testimonies.manage', $department);

        $data = $request->validate([
            'reference_prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'announcement_keywords' => ['required', 'string'],
            'detection_keywords' => ['nullable', 'string'],
            'min_text_length' => ['required', 'integer', 'min:20', 'max:5000'],
            'grouping_window_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'announcement_max_length' => ['required', 'integer', 'min:20', 'max:500'],
            'whisper_model' => ['required', Rule::in(self::WHISPER_MODELS)],
            'whisper_language' => ['nullable', 'string', 'max:5'],
        ]);

        $toList = fn (?string $text) => array_values(array_filter(array_map('trim', preg_split('/[\n,;]+/', (string) $text))));

        TestimonySetting::for($department)->update(['settings' => [
            'reference_prefix' => strtoupper($data['reference_prefix']),
            'announcement_keywords' => $toList($data['announcement_keywords']),
            'detection_keywords' => $toList($data['detection_keywords'] ?? ''),
            'min_text_length' => (int) $data['min_text_length'],
            'grouping_window_minutes' => (int) $data['grouping_window_minutes'],
            'announcement_max_length' => (int) $data['announcement_max_length'],
            'whisper_enabled' => $request->boolean('whisper_enabled'),
            'whisper_auto' => $request->boolean('whisper_auto'),
            'whisper_model' => $data['whisper_model'],
            'whisper_language' => $data['whisper_language'] ?: null,
        ]]);

        return back()->with('status', 'Paramètres enregistrés. Les règles de détection s\'appliquent aux prochains imports.');
    }

    public function storeCategory(Request $request, Department $department): RedirectResponse
    {
        Gate::authorize('testimonies.manage', $department);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('testimony_categories')->where('department_id', $department->id)],
            'color' => ['required', Rule::in(TestimonyCategory::COLORS)],
        ]);

        $department->testimonyCategories()->create($data + ['position' => (int) $department->testimonyCategories()->max('position') + 1]);

        return back()->with('status', 'Catégorie ajoutée.');
    }

    public function updateCategory(Request $request, Department $department, TestimonyCategory $category): RedirectResponse
    {
        Gate::authorize('testimonies.manage', $department);
        abort_unless($category->department_id === $department->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('testimony_categories')->where('department_id', $department->id)->ignore($category->id)],
            'color' => ['required', Rule::in(TestimonyCategory::COLORS)],
        ]);

        $category->update($data);

        return back()->with('status', 'Catégorie modifiée.');
    }

    public function destroyCategory(Department $department, TestimonyCategory $category): RedirectResponse
    {
        Gate::authorize('testimonies.manage', $department);
        abort_unless($category->department_id === $department->id, 404);

        // Les témoignages concernés passent en "Sans catégorie" (clé étrangère nullOnDelete).
        $category->delete();

        return back()->with('status', 'Catégorie supprimée.');
    }
}
