<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\DocumentCategory;
use App\Models\DocumentType;
use App\Models\Entity;
use App\Models\RetentionPolicy;
use Illuminate\Database\Seeder;

/**
 * Data referensi yang dipakai di demo MAUPUN produksi: entitas, departemen, jadwal retensi,
 * kategori dan jenis dokumen Grand Pasundan Convention Hotel. Tidak membuat pengguna atau dokumen.
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $gpch = Entity::create(['code' => 'GPCH', 'name' => 'PT Grand Pasundan Convention Hotel', 'address' => 'Jl. Peta No. 147–149, Bandung, Jawa Barat']);
        $gbk = Entity::create(['code' => 'GBK', 'name' => 'GBK — Entitas Afiliasi Grup', 'address' => 'Bandung, Jawa Barat']);

        $deps = [];
        foreach ([
            'BOD' => 'Direksi & General Manager', 'CORSEC' => 'Corporate Secretary', 'LEG' => 'Legal & Compliance',
            'FIN' => 'Finance & Accounting', 'HRD' => 'Human Resources', 'ENG' => 'Engineering', 'FO' => 'Front Office',
            'FNB' => 'Food & Beverage', 'HK' => 'Housekeeping', 'SM' => 'Sales & Marketing', 'IT' => 'Information Technology',
            'SEC' => 'Security & Safety', 'PUR' => 'Purchasing',
        ] as $code => $name) {
            $deps[$code] = Department::create(['entity_id' => $gpch->id, 'code' => $code, 'name' => $name]);
        }
        $deps['GBK-BOD'] = Department::create(['entity_id' => $gbk->id, 'code' => 'BOD', 'name' => 'Direksi GBK']);
        $deps['GBK-FIN'] = Department::create(['entity_id' => $gbk->id, 'code' => 'FIN', 'name' => 'Keuangan GBK']);

        // ---------- Jadwal retensi ----------
        $r = [];
        foreach ([
            ['RET-PERM-LEG', 'Legalitas korporasi (akta, NIB)', 'Legal', 'effective', null, 'permanent', 'UU 8/1997 Dokumen Perusahaan; UU 40/2007 PT — dokumen pendirian disimpan permanen.'],
            ['RET-IZN-10', 'Perizinan & sertifikat', 'Legal', 'expiry', 10, 'destroy', 'Disimpan 10 tahun sejak berakhir sebagai bukti kepatuhan.'],
            ['RET-KON-10', 'Kontrak & perjanjian', 'Legal', 'expiry', 10, 'destroy', 'UU 8/1997 Ps. 11 — bukti hak & kewajiban 10 tahun.'],
            ['RET-POL-10', 'Kebijakan perusahaan', 'Kebijakan', 'superseded', 10, 'review', 'Disimpan 10 tahun setelah dicabut, lalu ditinjau.'],
            ['RET-SOP-5', 'SOP & instruksi kerja', 'SOP', 'superseded', 5, 'destroy', 'Versi tidak berlaku disimpan 5 tahun.'],
            ['RET-ORG-PERM', 'Keputusan direksi, risalah & organisasi', 'Board', 'effective', null, 'permanent', 'Arsip vital tata kelola — permanen.'],
            ['RET-FIN-10', 'Dokumen keuangan & perpajakan', 'Finance', 'effective', 10, 'destroy', 'UU 8/1997; UU KUP Ps. 28 ayat (11) — 10 tahun.'],
            ['RET-MKT-KON-5', 'Kontrak korporat & proposal', 'Marketing', 'expiry', 5, 'destroy', 'Kebutuhan bisnis — 5 tahun sejak berakhir.'],
            ['RET-MKT-3', 'Materi & laporan kampanye', 'Marketing', 'effective', 3, 'destroy', 'Kebutuhan bisnis — 3 tahun.'],
            ['RET-HR-10', 'Dokumen SDM & personel', 'HR', 'effective', 10, 'destroy', 'UU 13/2003 & UU 27/2022 PDP — minimisasi data.'],
            ['RET-OPS-5', 'Teknik, aset & operasional', 'Operasional', 'superseded', 5, 'destroy', 'Kebutuhan operasional — 5 tahun setelah tidak berlaku.'],
        ] as [$code, $name, $cat, $trig, $years, $act, $basis]) {
            $r[$code] = RetentionPolicy::create(['code' => $code, 'name' => $name, 'category' => $cat, 'trigger' => $trig,
                'period_years' => $years, 'disposal_action' => $act, 'legal_basis' => $basis]);
        }

        $c = [];
        foreach ([
            ['LEG-PER', 'Perizinan & Legalitas', 'legal', 'RET-IZN-10'], ['LEG-KON', 'Kontrak & Perjanjian', 'legal', 'RET-KON-10'],
            ['POL', 'Kebijakan Perusahaan', 'policy', 'RET-POL-10'], ['SOP', 'SOP & Instruksi Kerja', 'policy', 'RET-SOP-5'],
            ['ORG', 'Struktur Organisasi & Peraturan', 'policy', 'RET-ORG-PERM'], ['BRD', 'Risalah & Keputusan Direksi', 'board', 'RET-ORG-PERM'],
            ['FIN', 'Laporan Keuangan', 'finance', 'RET-FIN-10'], ['TAX', 'Perpajakan', 'finance', 'RET-FIN-10'],
            ['BUD', 'Anggaran & Evaluasi Kinerja', 'finance', 'RET-FIN-10'], ['MKT-KON', 'Kontrak Korporat & Proposal', 'marketing', 'RET-MKT-KON-5'],
            ['MKT-CMP', 'Kampanye & Evaluasi Marketing', 'marketing', 'RET-MKT-3'], ['HR-DOC', 'Dokumen SDM & Personel', 'hr', 'RET-HR-10'],
            ['OPS', 'Teknik, Aset & Operasional', 'operations', 'RET-OPS-5'],
        ] as [$code, $name, $mod, $ret]) {
            $c[$code] = DocumentCategory::create(['code' => $code, 'name' => $name, 'module' => $mod, 'retention_policy_id' => $r[$ret]->id]);
        }

        foreach ([
            // code, nama, kategori, expiry, review, material, ack, siklus review (bulan)
            ['AKT', 'Akta Pendirian / Perubahan', 'LEG-PER', false, false, true, false, null],
            ['NIB', 'Nomor Induk Berusaha', 'LEG-PER', false, false, false, false, null],
            ['IZN', 'Izin / Sertifikat Standar Usaha', 'LEG-PER', true, false, false, false, null],
            ['SLF', 'Sertifikat Laik Fungsi', 'LEG-PER', true, false, false, false, null],
            ['SRT', 'Sertifikat (Halal, K3, CHSE, Proteksi)', 'LEG-PER', true, false, false, false, null],
            ['KTR', 'Kontrak Vendor / Sewa', 'LEG-KON', true, false, true, false, null],
            ['NDA', 'Perjanjian Kerahasiaan', 'LEG-KON', true, false, true, false, null],
            ['KBJ', 'Kebijakan', 'POL', false, true, true, true, 24],
            ['SOP', 'Standard Operating Procedure', 'SOP', false, true, false, true, 12],
            ['IK', 'Instruksi Kerja', 'SOP', false, true, false, false, 24],
            ['ORG', 'Struktur Organisasi', 'ORG', false, true, false, false, 12],
            ['PP', 'Peraturan Perusahaan', 'ORG', true, false, true, true, null],
            ['NOT', 'Notulen / Risalah Rapat', 'BRD', false, false, false, false, null],
            ['SKD', 'Surat Keputusan Direksi', 'BRD', false, false, true, false, null],
            ['KJS', 'Kajian Strategis', 'BRD', false, false, true, false, null],
            ['LK', 'Laporan Keuangan', 'FIN', false, false, true, false, null],
            ['SPT', 'SPT / Laporan Pajak', 'TAX', false, false, false, false, null],
            ['ANG', 'Anggaran (RKAP)', 'BUD', false, false, true, false, null],
            ['EVL', 'Laporan Evaluasi Kinerja', 'BUD', false, false, false, false, null],
            ['KKP', 'Kontrak Korporat', 'MKT-KON', true, false, true, false, null],
            ['PRP', 'Proposal Penjualan', 'MKT-KON', false, false, false, false, null],
            ['KMP', 'Materi & Laporan Kampanye', 'MKT-CMP', false, false, false, false, null],
            ['PDM', 'Pedoman SDM', 'HR-DOC', false, true, true, false, 24],
            ['PRS', 'Dokumen Personel', 'HR-DOC', false, false, false, false, null],
            ['GRS', 'Garansi & Manual Teknis', 'OPS', false, false, false, false, null],
            ['SKL', 'Sertifikat Kalibrasi / Inspeksi', 'OPS', true, false, false, false, null],
            ['GBR', 'Gambar Teknis', 'OPS', false, false, false, false, null],
            ['LOP', 'Laporan Operasional', 'OPS', false, false, false, false, null],
        ] as [$code, $name, $cat, $exp, $rev, $mat, $ack, $cycle]) {
            DocumentType::create(['code' => $code, 'name' => $name, 'category_id' => $c[$cat]->id, 'requires_expiry' => $exp,
                'requires_review' => $rev, 'is_material' => $mat, 'requires_acknowledgement' => $ack, 'review_cycle_months' => $cycle]);
        }
    }
}
