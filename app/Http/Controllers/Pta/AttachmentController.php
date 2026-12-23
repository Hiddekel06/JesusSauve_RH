<?php

namespace App\Http\Controllers\Pta;

use App\Http\Controllers\Controller;
use App\Models\PtaActivity;
use App\Models\PtaAttachment;
use App\Services\Pta\PtaAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Pièces jointes d'une activité : ajoutées par ceux qui gèrent l'activité, visibles par ceux qui la voient. */
class AttachmentController extends Controller
{
    public function store(Request $request, PtaActivity $activity)
    {
        abort_unless(PtaAccess::canManageActivity($request->user(), $activity), 403);

        $request->validate([
            'files' => ['required', 'array', 'max:'.PtaAttachment::MAX_FILES],
            'files.*' => ['file', 'max:'.PtaAttachment::MAX_KB, 'mimes:'.implode(',', PtaAttachment::EXTENSIONS)],
        ], [
            'files.*.max' => 'Chaque fichier doit faire moins de 10 Mo.',
            'files.*.mimes' => 'Formats acceptés : PDF, images (JPG, PNG, WebP), Word, Excel, PowerPoint.',
        ]);

        $files = $request->file('files');
        if ($activity->attachments()->count() + count($files) > PtaAttachment::MAX_FILES) {
            throw ValidationException::withMessages(['files' => 'Une activité peut avoir au plus '.PtaAttachment::MAX_FILES.' pièces jointes.']);
        }

        foreach ($files as $file) {
            $activity->attachments()->create([
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
                'path' => $file->store('pta-attachments/'.$activity->id, PtaAttachment::DISK),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);
        }

        return response()->json([
            'message' => count($files) > 1 ? count($files).' pièces jointes ajoutées.' : 'Pièce jointe ajoutée.',
            'attachments' => $activity->attachments()->get()->map->toDetails(),
        ]);
    }

    public function show(Request $request, PtaAttachment $attachment)
    {
        abort_unless(PtaAccess::visible($request->user())->whereKey($attachment->pta_activity_id)->exists(), 403);
        abort_unless(Storage::disk(PtaAttachment::DISK)->exists($attachment->path), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        $path = Storage::disk(PtaAttachment::DISK)->path($attachment->path);

        return $attachment->opensInBrowser() && ! $request->boolean('telecharger')
            ? response()->file($path, $headers + [
                'Content-Type' => $attachment->mime ?: 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="'.addcslashes($attachment->original_name, '"\\').'"',
            ])
            : response()->download($path, $attachment->original_name, $headers);
    }

    public function destroy(Request $request, PtaAttachment $attachment)
    {
        abort_unless(PtaAccess::canManageActivity($request->user(), $attachment->activity), 403);
        $attachment->delete();

        return response()->json(['message' => 'Pièce jointe retirée.']);
    }
}
