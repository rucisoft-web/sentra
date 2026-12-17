<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Document;
use App\Models\Entity;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Totp;
use Database\Seeders\InitialContractSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Pemasangan produksi: data referensi GPCH + akun nyata pertama + data awal kontrak dari Excel SPK.
 * Tidak membuat akun demo (@gpch.test) maupun dokumen contoh.
 */
class InstallProduction extends Command
{
    protected $signature = 'sentra:install-production
        {--dc-name= : Nama Document Controller (pemilik data awal)}
        {--dc-email= : Email Document Controller}
        {--admin-name= : Nama IT Admin (pengelola akun pengguna)}
        {--admin-email= : Email IT Admin}
        {--no-contracts : Jangan impor data awal kontrak}';

    protected $description = 'Isi database kosong untuk produksi: data referensi, akun Document Controller & IT Admin, dan data awal kontrak/SPK';

    public function handle(): int
    {
        if (User::exists() || Document::exists() || Entity::exists()) {
            $this->error('Database sudah berisi data. Perintah ini hanya untuk database kosong.');
            $this->line('Kosongkan dulu dengan: php artisan migrate:fresh --force  (SEMUA data akan terhapus)');
            return self::FAILURE;
        }

        $dataFile = database_path('data/kontrak-awal.json');
        if (! $this->option('no-contracts') && ! is_file($dataFile)) {
            $this->error('File data awal tidak ditemukan: database/data/kontrak-awal.json');
            $this->line('Unggah file tersebut ke folder database/data/ (tidak disimpan di GitHub karena berisi data bisnis), atau jalankan dengan --no-contracts.');
            return self::FAILURE;
        }

        $this->info('Akun 1 — Document Controller (Corporate Secretary): pemilik data awal, mengelola & mempublikasikan dokumen.');
        $dc = $this->askAccount('dc', 'Document Controller');
        if (! $dc) return self::FAILURE;
        $this->info('Akun 2 — IT Admin: membuat & mengelola akun pengguna lain.');
        $admin = $this->askAccount('admin', 'IT Admin', [$dc['email']]);
        if (! $admin) return self::FAILURE;

        DB::transaction(function () use ($dc, $admin) {
            $this->callSilently('db:seed', ['--class' => ReferenceDataSeeder::class, '--force' => true]);
            $gpch = Entity::where('code', 'GPCH')->firstOrFail();
            $corsec = Department::where('entity_id', $gpch->id)->where('code', 'CORSEC')->firstOrFail();
            $it = Department::where('entity_id', $gpch->id)->where('code', 'IT')->firstOrFail();

            $dcUser = $this->createUser($dc, 'doc_controller', 'Corporate Secretary & Document Controller', $corsec);
            $adminUser = $this->createUser($admin, 'it_admin', 'IT Admin (Admin Sistem)', $it);
            $corsec->update(['head_user_id' => $dcUser->id]);
            $it->update(['head_user_id' => $adminUser->id]);
            AuditLogger::log('system.installed', null, 'SENTRA dipasang untuk produksi', [], $adminUser->id);

            if (! $this->option('no-contracts')) {
                InitialContractSeeder::$ownerId = $dcUser->id;
                $seeder = new InitialContractSeeder();
                $seeder->setCommand($this);
                $seeder->run();
            }
        });

        $this->newLine();
        $this->info('✓ SENTRA siap dipakai untuk produksi.');
        $this->line('  Login dengan email & kata sandi di atas. Kode MFA memakai aplikasi autentikator; secret tampil di halaman verifikasi MFA saat login pertama.');
        $this->line('  Pastikan ARCHIVE_DEMO_MODE=false di file .env.');
        return self::SUCCESS;
    }

    private function askAccount(string $key, string $label, array $taken = []): ?array
    {
        $name = $this->option("{$key}-name") ?: $this->ask("Nama lengkap {$label}");
        $email = $this->option("{$key}-email") ?: $this->ask("Email {$label}");
        $password = $this->secret("Kata sandi {$label} (min. 10 karakter)");
        $confirm = $this->secret('Ulangi kata sandi');

        $v = Validator::make(compact('name', 'email', 'password'), [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', function ($a, $val, $fail) use ($taken) {
                if (in_array(strtolower((string) $val), array_map('strtolower', $taken), true)) $fail('Email harus berbeda untuk tiap akun.');
                if (str_ends_with(strtolower((string) $val), '.test')) $fail('Gunakan email asli, bukan email demo (.test).');
            }],
            'password' => 'required|string|min:10',
        ]);
        if ($v->fails() || $password !== $confirm) {
            foreach ($v->errors()->all() as $e) $this->error($e);
            if ($password !== $confirm) $this->error('Kata sandi tidak sama.');
            return null;
        }
        return compact('name', 'email', 'password');
    }

    private function createUser(array $a, string $role, string $position, Department $dep): User
    {
        return User::create([
            'name' => $a['name'], 'email' => strtolower($a['email']), 'password' => $a['password'],
            'position' => $position, 'role' => $role, 'entity_id' => $dep->entity_id, 'department_id' => $dep->id,
            'is_active' => true, 'mfa_secret' => Totp::generateSecret(), 'email_verified_at' => now(),
            'can_bulk_export' => $role === 'doc_controller',
        ]);
    }
}
