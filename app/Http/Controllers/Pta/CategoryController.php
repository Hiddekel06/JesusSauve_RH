<?php

namespace App\Http\Controllers\Pta;

use App\Http\Controllers\Controller;
use App\Models\PtaCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Catégories d'activités du PTA (permission « pta.categories », voir les routes). */
class CategoryController extends Controller
{
    public function index()
    {
        return view('pta.categories', [
            'categories' => PtaCategory::withCount('activities')->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        PtaCategory::create($data + ['position' => (int) PtaCategory::max('position') + 1]);

        return back()->with('status', 'Catégorie « '.$data['name'].' » ajoutée.');
    }

    public function update(Request $request, PtaCategory $category)
    {
        $category->update($this->validated($request, $category));

        return back()->with('status', 'Catégorie « '.$category->name.' » enregistrée.');
    }

    public function destroy(PtaCategory $category)
    {
        $category->delete();

        return back()->with('status', 'Catégorie supprimée. Ses activités sont conservées, sans catégorie.');
    }

    private function validated(Request $request, ?PtaCategory $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('pta_categories', 'name')->ignore($category?->id)],
            'color' => ['required', Rule::in(array_keys(config('pta.colors')))],
        ], ['name.unique' => 'Cette catégorie existe déjà.']);
    }
}
