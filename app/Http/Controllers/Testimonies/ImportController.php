<?php

namespace App\Http\Controllers\Testimonies;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessWhatsAppImport;
use App\Models\Department;
use App\Models\WhatsappImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function index(Department $department): View
    {
        return view('testimonies.imports.index', [
            'department' => $department,
            'imports' => $department->whatsappImports()->with('user')->latest()->paginate(15),
            'maxUploadMb' => $this->maxUploadMb(),
        ]);
    }

    public function store(Request $request, Department $department): RedirectResponse
    {
        $request->validate([
            'archive' => ['required', 'file', 'max:'.config('testimonies.max_upload_kb'), 'extensions:zip,txt'],
        ], [
            'archive.extensions' => 'Le fichier doit être l\'export WhatsApp (.zip avec médias, ou .txt sans médias).',
            'archive.uploaded' => 'Le fichier est trop volumineux pour le serveur (limite PHP : '.ini_get('upload_max_filesize').'). Utilisez la commande php artisan temoignages:import.',
        ]);

        $file = $request->file('archive');
        $hash = hash_file('sha256', $file->getRealPath());

        $already = $department->whatsappImports()->where('file_hash', $hash)->where('status', 'completed')->first();
        if ($already) {
            return redirect()->route('testimonies.imports.show', [$department, $already])
                ->with('warning', 'Ce fichier exact a déjà été importé le '.$already->created_at->format('d/m/Y à H:i').'.');
        }

        $import = $department->whatsappImports()->create([
            'user_id' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'archive_path' => 'pending',
            'file_hash' => $hash,
            'status' => 'pending',
        ]);

        $path = $file->storeAs(
            sprintf('%s/%d/imports/%d', config('testimonies.root'), $department->id, $import->id),
            'export.'.strtolower($file->getClientOriginalExtension()),
            config('testimonies.disk')
        );
        $import->update(['archive_path' => $path]);

        ProcessWhatsAppImport::dispatch($import->id);

        return redirect()->route('testimonies.imports.show', [$department, $import])
            ->with('status', 'Import lancé. L\'analyse tourne en arrière-plan.');
    }

    public function show(Department $department, WhatsappImport $whatsappImport): View
    {
        return view('testimonies.imports.show', [
            'department' => $department,
            'import' => $whatsappImport->load('user'),
        ]);
    }

    /** Suivi en direct (rafraîchissement de la page de rapport). */
    public function status(Department $department, WhatsappImport $whatsappImport): JsonResponse
    {
        return response()->json([
            'status' => $whatsappImport->status,
            'done' => in_array($whatsappImport->status, ['completed', 'failed'], true),
        ]);
    }

    private function maxUploadMb(): int
    {
        $toBytes = function (string $value): int {
            $unit = strtolower(substr(trim($value), -1));
            $number = (int) $value;

            return match ($unit) {
                'g' => $number * 1024 ** 3,
                'm' => $number * 1024 ** 2,
                'k' => $number * 1024,
                default => $number,
            };
        };

        $limit = min(
            $toBytes(ini_get('upload_max_filesize')),
            $toBytes(ini_get('post_max_size')),
            config('testimonies.max_upload_kb') * 1024
        );

        return (int) floor($limit / 1024 / 1024);
    }
}
