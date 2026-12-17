<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Totp;
use Illuminate\Console\Command;

class ResetMfa extends Command
{
    protected $signature = 'archive:reset-mfa {email : Email pengguna}';
    protected $description = 'Reset MFA pengguna (mis. ponsel hilang/ganti): buat kunci baru yang tampil lagi di halaman verifikasi MFA';

    public function handle(): int
    {
        $u = User::where('email', $this->argument('email'))->first();
        if (! $u) { $this->error('Pengguna tidak ditemukan.'); return self::FAILURE; }
        $u->forceFill(['mfa_secret' => Totp::generateSecret(), 'mfa_confirmed_at' => null])->save();
        AuditLogger::log('admin.user_updated', $u, 'MFA direset melalui CLI');
        $this->info("MFA {$u->email} direset. Kunci baru tampil saat pengguna membuka halaman verifikasi MFA.");
        return self::SUCCESS;
    }
}
