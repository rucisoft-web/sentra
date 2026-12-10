<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Entity;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DocumentNumbering;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Data awal produksi: daftar kontrak / SPK GPCH dari Excel "Update Data SPK 2022–2025–2026"
 * (sudah diolah ke database/data/kontrak-awal.json).
 *
 * Setiap baris menjadi satu dokumen berjenis "Kontrak Vendor / Sewa" tanpa file. File scan
 * diunggah belakangan dari halaman dokumen. Status ditentukan dari tanggal berakhir:
 *  - masih berlaku, atau berakhir kurang dari 12 bulan lalu  → Berlaku (published), agar muncul di
 *    pemantauan masa berlaku dan pengingat perpanjangan;
 *  - berakhir lebih dari 12 bulan lalu (atau dari binder 2022 tanpa tanggal) → Arsip Inaktif;
 *  - ditandai "Draft" di Excel → Draft.
 */
class InitialContractSeeder extends Seeder
{
    /** Pemilik & pencatat dokumen (Document Controller). Diisi oleh perintah sentra:install-production. */
    public static ?int $ownerId = null;

    public function run(): void
    {
        $owner = self::$ownerId ? User::find(self::$ownerId) : User::where('role', 'doc_controller')->orderBy('id')->first();
        if (! $owner) throw new RuntimeException('Belum ada pengguna Document Controller untuk menjadi pemilik dokumen.');

        $data = json_decode(file_get_contents(database_path('data/kontrak-awal.json')), true, flags: JSON_THROW_ON_ERROR);
        $entity = Entity::where('code', 'GPCH')->firstOrFail();
        $type = DocumentType::where('code', 'KTR')->with('category')->firstOrFail();
        $deps = Department::where('entity_id', $entity->id)->get()->keyBy('code');
        $today = today();
        $archiveBefore = $today->copy()->subMonths(12);
        $count = ['published' => 0, 'archived' => 0, 'draft' => 0];

        foreach ($data['records'] as $r) {
            $dep = $deps[$r['department']] ?? $deps['BOD'];
            $eff = $r['effective_at'] ? Carbon::parse($r['effective_at']) : null;
            $exp = $r['expires_at'] ? Carbon::parse($r['expires_at']) : null;

            if ($r['status_hint'] === 'draft') {
                $status = 'draft';
            } elseif ($exp) {
                $status = $exp->lt($archiveBefore) ? 'archived' : 'published';
            } elseif ($eff) {
                $status = $eff->lt($today->copy()->subYears(3)) ? 'archived' : 'published';
            } else {
                $status = str_starts_with($r['source_sheet'], 'Binder Putih') ? 'archived' : 'published';
            }

            $refs = $r['reference_numbers'];
            $desc = ($refs ? 'Nomor kontrak/referensi: '.implode('; ', $refs)."\n" : '').$r['description'];
            if ($r['review_flags']) $desc .= "\nPerlu dicek: ".implode('; ', $r['review_flags']);

            $year = $eff?->year ?? $exp?->year ?? (int) substr($r['location'], -4);
            $doc = Document::create([
                'code' => DocumentNumbering::next($entity, $dep, $type, $year),
                'title' => $r['title'],
                'description' => $desc,
                'entity_id' => $entity->id,
                'department_id' => $dep->id,
                'category_id' => $type->category_id,
                'type_id' => $type->id,
                'classification' => 'department',
                'owner_id' => $owner->id,
                'created_by' => $owner->id,
                'status' => $status,
                'effective_at' => $eff,
                'expires_at' => $exp,
                'retention_policy_id' => $type->category->retention_policy_id,
                'counterparty' => $r['counterparty'],
                'tags' => $r['tags'].', data awal',
                'published_at' => $status === 'draft' ? null : now(),
                'archived_at' => $status === 'archived' ? now() : null,
            ]);
            $doc->update(['retention_until' => $doc->fresh()->computeRetentionUntil()]);
            AuditLogger::log('document.created', $doc, 'Data awal diimpor dari Excel SPK: '.$doc->code,
                ['source_sheet' => $r['source_sheet'], 'source_no' => $r['source_no']], $owner->id);
            $count[$status]++;
        }

        $this->command?->info(sprintf('Kontrak awal diimpor: %d berlaku, %d arsip inaktif, %d draft.', $count['published'], $count['archived'], $count['draft']));
    }
}
