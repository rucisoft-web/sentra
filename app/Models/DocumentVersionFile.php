<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lampiran tambahan dari sebuah versi dokumen. Terkunci bersama versinya. */
class DocumentVersionFile extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::updating(function (DocumentVersionFile $f) {
            if ($f->version?->locked && $f->isDirty(['object_key', 'checksum', 'size', 'mime']) && $f->object_key !== null) {
                throw new \RuntimeException('Lampiran versi final terkunci dan tidak dapat ditimpa. Buat versi baru.');
            }
        });
    }

    public function version() { return $this->belongsTo(DocumentVersion::class, 'document_version_id'); }

    public function sizeLabel(): string
    {
        $s = $this->size;
        return $s >= 1048576 ? round($s / 1048576, 1).' MB' : max(1, round($s / 1024)).' KB';
    }

    public function isPreviewable(): bool
    {
        return in_array($this->mime, ['application/pdf', 'image/png', 'image/jpeg', 'text/plain']);
    }
}
