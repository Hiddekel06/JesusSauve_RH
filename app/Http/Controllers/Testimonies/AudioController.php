<?php

namespace App\Http\Controllers\Testimonies;

use App\Http\Controllers\Controller;
use App\Jobs\TranscribeTestimonyAudio;
use App\Models\Department;
use App\Models\Testimony;
use App\Models\TestimonyAudio;
use App\Services\Testimonies\TestimonyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AudioController extends Controller
{
    /** Lecture / téléchargement de l'audio original (jamais exposé publiquement). */
    public function stream(Request $request, Department $department, TestimonyAudio $audio): StreamedResponse
    {
        $this->ensureBelongs($department, $audio);
        $disk = Storage::disk(config('testimonies.disk'));
        $name = $audio->testimony->reference.'_'.($audio->position + 1).'.'.pathinfo($audio->path, PATHINFO_EXTENSION);

        return $request->boolean('download')
            ? $disk->download($audio->path, $name)
            : $disk->response($audio->path, $name, ['Content-Type' => $audio->mime ?? 'audio/ogg', 'Cache-Control' => 'private, max-age=3600']);
    }

    public function transcribe(Department $department, TestimonyAudio $audio): RedirectResponse
    {
        $this->ensureBelongs($department, $audio);

        $audio->update(['transcription_status' => 'pending', 'transcription_error' => null]);
        TranscribeTestimonyAudio::dispatch($audio->id);

        return back()->with('status', 'Transcription relancée. Rechargez la page dans quelques instants.');
    }

    public function store(Request $request, Department $department, Testimony $testimony, TestimonyService $service): RedirectResponse
    {
        $request->validate([
            'audio' => ['required', 'file', 'max:102400', 'extensions:opus,ogg,oga,m4a,mp3,aac,wav,amr,weba'],
        ]);

        $service->attachUploadedAudio($testimony, $request->file('audio'));
        $service->queueTranscriptions($testimony);

        return back()->with('status', 'Audio ajouté.');
    }

    private function ensureBelongs(Department $department, TestimonyAudio $audio): void
    {
        abort_unless($audio->testimony && $audio->testimony->department_id === $department->id, 404);
    }
}
