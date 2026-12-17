<?php

namespace Database\Seeders;

use App\Models\AuditMandate;
use App\Models\Department;
use App\Models\DocumentCategory;
use App\Models\DocumentType;
use App\Models\Entity;
use App\Models\RetentionPolicy;
use App\Models\User;
use App\Services\Totp;
use Illuminate\Database\Seeder;

/** Master data: entitas, departemen, pengguna demo, taksonomi, retensi & mandat auditor — kasus Grand Pasundan Convention Hotel. */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);

        $gpch = Entity::where('code', 'GPCH')->first();
        $gbk = Entity::where('code', 'GBK')->first();
        $deps = Department::with('entity')->get()
            ->keyBy(fn ($d) => ($d->entity->code === 'GBK' ? 'GBK-' : '').$d->code)->all();
        $c = DocumentCategory::all()->keyBy('code')->all();

        $users = [
            // key, nama, email, jabatan, peran, departemen, kepala?, ekstra
            ['owner', 'Ir. H. Dadang Suryana', 'owner@gpch.test', 'Owner / Komisaris Utama', 'owner', 'BOD', false],
            ['gm', 'Rina Kartikasari', 'gm@gpch.test', 'General Manager', 'bod_gm', 'BOD', true],
            ['director', 'Budi Santoso', 'direktur@gpch.test', 'Direktur Operasional', 'bod_gm', 'BOD', false],
            ['doccon', 'Siti Nurhaliza', 'corsec@gpch.test', 'Corporate Secretary & Document Controller', 'doc_controller', 'CORSEC', true],
            ['legal', 'Andi Pratama, S.H.', 'legal@gpch.test', 'Legal & Compliance Manager', 'legal', 'LEG', true],
            ['finance', 'Dewi Lestari, S.E.', 'finance@gpch.test', 'Finance & Tax Manager', 'finance', 'FIN', true],
            ['hr', 'Yusuf Maulana', 'hr@gpch.test', 'HR Manager', 'hr', 'HRD', true],
            ['eng', 'Agus Setiawan', 'engineering@gpch.test', 'Chief Engineer', 'dept_head', 'ENG', true],
            ['fo', 'Maya Anggraini', 'fo@gpch.test', 'Front Office Manager', 'dept_head', 'FO', true],
            ['fnb', 'Hendra Wijaya', 'fnb@gpch.test', 'F&B Manager', 'dept_head', 'FNB', true],
            ['hk', 'Ratna Sari', 'hk@gpch.test', 'Executive Housekeeper', 'dept_head', 'HK', true],
            ['sales', 'Lina Marlina', 'sales@gpch.test', 'Director of Sales & Marketing', 'dept_head', 'SM', true],
            ['security', 'Bambang Sutrisno', 'security@gpch.test', 'Chief Security & Safety', 'dept_head', 'SEC', true],
            ['engstaff', 'Rizky Ramadhan', 'rizky@gpch.test', 'Engineering Supervisor', 'staff', 'ENG', false],
            ['salesstaff', 'Putri Ayu Lestari', 'putri@gpch.test', 'Sales Executive', 'staff', 'SM', false],
            ['fostaff', 'Dimas Prakoso', 'dimas@gpch.test', 'Guest Service Agent', 'staff', 'FO', false],
            ['hkstaff', 'Nurul Hidayah', 'nurul@gpch.test', 'Room Attendant Supervisor', 'staff', 'HK', false],
            ['it', 'Fajar Nugroho', 'it@gpch.test', 'IT Manager (Admin Sistem)', 'it_admin', 'IT', true],
            ['auditor', 'Drs. Hartono Wibisono, Ak.', 'auditor@kap-mitra.test', 'Auditor Eksternal — KAP Mitra Audit', 'auditor', 'FIN', false],
            ['auditor_old', 'Sri Wahyuni', 'sri.audit@gpch.test', 'Internal Auditor (penugasan selesai)', 'auditor', 'FIN', false],
            ['gbk', 'Teguh Hidayat', 'teguh@gbk.test', 'Finance Officer GBK', 'finance', 'GBK-FIN', false],
            ['svc_asset', 'Service — GPCH Asset Care', 'svc-assetcare@gpch.test', 'Service account integrasi', 'service', 'IT', false],
            ['svc_crm', 'Service — CRM GPCH', 'svc-crm@gpch.test', 'Service account integrasi', 'service', 'IT', false],
        ];

        $u = [];
        foreach ($users as [$key, $name, $email, $pos, $role, $dep, $head]) {
            $d = $deps[$dep];
            $u[$key] = User::create([
                'name' => $name, 'email' => $email, 'password' => 'password', 'position' => $pos, 'role' => $role,
                'entity_id' => $d->entity_id, 'department_id' => $d->id, 'is_active' => true,
                'mfa_secret' => Totp::generateSecret(), 'email_verified_at' => now(),
                'can_bulk_export' => in_array($key, ['doccon', 'gm']),
                'access_expires_at' => match ($key) { 'auditor' => today()->addDays(20)->endOfDay(), 'auditor_old' => today()->subDays(10), default => null },
                'last_login_at' => in_array($role, ['service']) ? null : now()->subHours(rand(1, 72)),
            ]);
            if ($head) $d->update(['head_user_id' => $u[$key]->id]);
        }
        $deps['GBK-BOD']->update(['head_user_id' => $u['director']->id]);
        $deps['GBK-FIN']->update(['head_user_id' => $u['gbk']->id]);
        $u['svc_asset']->update(['api_token' => hash('sha256', 'demo-assetcare-token-0123456789')]);

        // ---------- Mandat auditor ----------
        AuditMandate::create([
            'auditor_id' => $u['auditor']->id, 'mandate_number' => 'MND/KAP/2026/07', 'purpose' => 'Audit laporan keuangan tahun buku 2026 (interim)',
            'category_ids' => [$c['FIN']->id, $c['TAX']->id, $c['BUD']->id, $c['LEG-KON']->id], 'department_ids' => null,
            'starts_at' => today()->subDays(10), 'ends_at' => today()->addDays(20), 'granted_by' => $u['gm']->id,
        ]);
        AuditMandate::create([
            'auditor_id' => $u['auditor_old']->id, 'mandate_number' => 'MND/IA/2026/03', 'purpose' => 'Audit internal kepatuhan perizinan',
            'category_ids' => [$c['LEG-PER']->id], 'department_ids' => null,
            'starts_at' => today()->subDays(60), 'ends_at' => today()->subDays(10), 'granted_by' => $u['gm']->id,
        ]);
    }
}
