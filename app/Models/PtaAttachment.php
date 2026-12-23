<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Fichier joint à une activité du calendrier (disque privé, servi après contrôle d'accès). */
class PtaAttachment extends Model
{
    public const DISK = 'local';

    /** Types acceptés et nombre maximal de fichiers par activité. */
    public const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
    public const MAX_FILES = 5;
    public const MAX_KB = 10240;

    protected $fillable = ['pta_activity_id', 'original_name', 'path', 'mime', 'size', 'uploaded_by'];

    protected static function booted(): void
    {
        static::deleted(fn (PtaAttachment $file) => Storage::disk(self::DISK)->delete($file->path));
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(PtaActivity::class, 'pta_activity_id');
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    public function isImage(): bool
    {
        return in_array($this->extension(), ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    /** PDF et images s'ouvrent dans le navigateur ; les autres fichiers se téléchargent. */
    public function opensInBrowser(): bool
    {
        return $this->isImage() || $this->extension() === 'pdf';
    }

    public function sizeLabel(): string
    {
        return $this->size >= 1048576
            ? number_format($this->size / 1048576, 1, ',', ' ').' Mo'
            : max(1, (int) round($this->size / 1024)).' Ko';
    }

    public function toDetails(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name,
            'ext' => $this->extension(),
            'size' => $this->sizeLabel(),
            'image' => $this->isImage(),
            'url' => route('pta.attachments.show', $this),
        ];
    }
}
