<?php

namespace App\Http\Controllers\Testimonies;

use App\Exports\TestimoniesExport;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Testimony;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

class ExportController extends Controller
{
    public function excel(Request $request, Department $department): BinaryFileResponse
    {
        $filters = $request->only(TestimonyController::FILTERS);

        return Excel::download(new TestimoniesExport($department, $filters), 'temoignages_'.now()->format('Y-m-d').'.xlsx');
    }

    /**
     * Recueil mensuel : témoignages validés et archivés du mois (option : inclure ceux à vérifier).
     */
    public function pdf(Request $request, Department $department): Response
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'include_pending' => ['nullable', 'boolean'],
        ]);

        $month = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();
        $statuses = [Testimony::STATUS_VALIDATED, Testimony::STATUS_ARCHIVED];
        if ($request->boolean('include_pending')) {
            $statuses[] = Testimony::STATUS_TO_REVIEW;
        }

        $testimonies = $department->testimonies()
            ->filter(['month' => $data['month']])
            ->whereIn('status', $statuses)
            ->with(['category', 'audios'])
            ->orderBy('received_at')
            ->get();

        $pdf = Pdf::loadView('testimonies.exports.monthly-pdf', [
            'department' => $department,
            'month' => $month,
            'testimonies' => $testimonies,
            'includePending' => $request->boolean('include_pending'),
        ])->setPaper('a4');

        return $pdf->download('recueil_temoignages_'.$month->format('Y-m').'.pdf');
    }

    /** Archive .zip des audios originaux des témoignages filtrés. */
    public function audios(Request $request, Department $department): BinaryFileResponse|RedirectResponse
    {
        $testimonies = $department->testimonies()
            ->filter($request->only(TestimonyController::FILTERS))
            ->with('audios')->has('audios')->orderBy('received_at')->get();

        if ($testimonies->isEmpty()) {
            return back()->with('warning', 'Aucun audio pour ces critères.');
        }

        $disk = Storage::disk(config('testimonies.disk'));
        $zipPath = tempnam(sys_get_temp_dir(), 'audios_').'.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($testimonies as $testimony) {
            foreach ($testimony->audios as $index => $audio) {
                if (! $disk->exists($audio->path)) {
                    continue;
                }
                $witness = $testimony->witness_name ? '_'.str($testimony->witness_name)->slug() : '';
                $name = sprintf('%s/%s%s_%d.%s',
                    $testimony->received_at->format('Y-m'),
                    $testimony->reference,
                    $witness,
                    $index + 1,
                    pathinfo($audio->path, PATHINFO_EXTENSION)
                );
                $zip->addFile($disk->path($audio->path), $name);
            }
        }
        $zip->close();

        return response()->download($zipPath, 'audios_temoignages_'.now()->format('Y-m-d').'.zip')->deleteFileAfterSend();
    }
}
