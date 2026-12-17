<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Instalasi produksi (tanpa data demo), data awal kontrak, panduan, MFA pertama kali & lampiran scan data awal. */
class ProductionInstallTest extends TestCase
{
    use RefreshDatabase;

    private string $dataFile;
    private ?string $backup = null;

    protected function setUp(): void
    {
        // Kelas uji lain mungkin sudah mengisi data demo: mulai dari database kosong seperti server produksi baru.
        \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        parent::setUp();
        $this->dataFile = database_path('data/kontrak-awal.json');
        if (is_file($this->dataFile)) $this->backup = file_get_contents($this->dataFile);
        @mkdir(dirname($this->dataFile), 0777, true);
        file_put_contents($this->dataFile, json_encode(['records' => [
            $this->rec('Pengadaan Sayur — CV Uji Satu', 'PUR', today()->subMonths(2)->toDateString(), today()->addMonths(10)->toDateString()),
            $this->rec('Pest Control — PT Uji Dua', 'BOD', '2018-01-01', '2019-12-31'),
            $this->rec('Fasilitas Karaoke — Uji Tiga', 'FIN', null, null, 'draft'),
            $this->rec('Sewa Mesin — PT Uji Empat', 'FIN', '2025-06-01', today()->subMonths(3)->toDateString()),
        ], 'skipped' => []]));
    }

    protected function tearDown(): void
    {
        $this->backup !== null ? file_put_contents($this->dataFile, $this->backup) : @unlink($this->dataFile);
        parent::tearDown();
        // Kelas uji lain memakai data demo: paksa migrasi + seeding ulang untuk kelas berikutnya.
        \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
    }

    private function rec(string $title, string $dep, ?string $eff, ?string $exp, string $hint = 'final'): array
    {
        return ['source_sheet' => 'SPK di Purchasing', 'source_no' => 1, 'source_row' => 4, 'department' => $dep, 'location' => 'SPK di Purchasing — Kontrak 2026',
            'title' => $title, 'counterparty' => explode(' — ', $title)[1], 'subject' => 'x', 'reference_numbers' => ['0001 / GPCH - KONT / X / 2025'],
            'effective_at' => $eff, 'expires_at' => $exp, 'status_hint' => $hint, 'tags' => 'spk purchasing', 'description' => 'Mitra: uji',
            'review_flags' => [], 'raw' => []];
    }

    private function install(): void
    {
        $this->artisan('sentra:install-production', ['--dc-name' => 'Doc Controller', '--dc-email' => 'dc@gpchotel.com', '--admin-name' => 'IT Admin', '--admin-email' => 'it@gpchotel.com'])
            ->expectsQuestion('Kata sandi Document Controller (min. 10 karakter)', 'RahasiaSekali1')
            ->expectsQuestion('Ulangi kata sandi', 'RahasiaSekali1')
            ->expectsQuestion('Kata sandi IT Admin (min. 10 karakter)', 'RahasiaSekali2')
            ->expectsQuestion('Ulangi kata sandi', 'RahasiaSekali2')
            ->assertSuccessful();
    }

    public function test_install_production_creates_real_accounts_and_initial_contracts_without_demo_data(): void
    {
        $this->install();

        $this->assertSame(2, User::count());
        $this->assertSame(0, User::where('email', 'like', '%.test')->count());
        $this->assertSame(4, Document::count());
        $this->assertSame('published', Document::where('title', 'like', '%Uji Satu%')->value('status'));
        $this->assertSame('archived', Document::where('title', 'like', '%Uji Dua%')->value('status'));
        $this->assertSame('draft', Document::where('title', 'like', '%Uji Tiga%')->value('status'));
        $this->assertSame('published', Document::where('title', 'like', '%Uji Empat%')->value('status'), 'baru lewat < 12 bulan tetap dipantau');
        $this->assertStringStartsWith('GPCH/PUR/KTR/', Document::where('title', 'like', '%Uji Satu%')->value('code'));

        // tidak bisa dijalankan dua kali
        $this->artisan('sentra:install-production')->assertFailed();
    }

    public function test_live_landing_and_login_have_no_demo_wording(): void
    {
        config(['archive.demo_mode' => false]);
        foreach (['/', '/login'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/demo/i', strip_tags($html), "Teks 'demo' masih tampil di {$url}");
        }
        $this->get('/')->assertSee('Masuk ke SENTRA');
    }

    public function test_guide_mfa_enrollment_password_change_and_scan_attachment(): void
    {
        config(['archive.demo_mode' => false]);
        Storage::fake(config('archive.disk'));
        $this->install();
        $dc = User::where('email', 'dc@gpchotel.com')->first();
        $admin = User::where('email', 'it@gpchotel.com')->first();

        $this->actingAs($dc)->get('/panduan')->assertOk()->assertSee('Panduan Penggunaan SENTRA')->assertSee('Lampirkan scan dokumen asli')->assertSee('images/panduan/login.jpg');
        $this->actingAs($admin)->get('/panduan')->assertOk()->assertSee('IT Admin');

        // kunci penyiapan MFA tampil sampai verifikasi pertama
        $this->actingAs($dc)->get('/mfa')->assertOk()->assertSee('Pasang aplikasi autentikator');
        $this->actingAs($dc)->post('/mfa', ['code' => \App\Services\Totp::code($dc->mfa_secret)])->assertRedirect();
        $this->assertNotNull($dc->fresh()->mfa_confirmed_at);
        $this->actingAs($dc)->get('/mfa')->assertOk()->assertDontSee('Pasang aplikasi autentikator');

        // ganti kata sandi sendiri
        $this->actingAs($dc)->put('/akun/kata-sandi', ['current_password' => 'RahasiaSekali1', 'password' => 'KataSandiBaru99', 'password_confirmation' => 'KataSandiBaru99'])->assertSessionHas('success');

        // lampirkan scan untuk data awal (perlu MFA)
        $doc = Document::where('title', 'like', '%Uji Satu%')->first();
        $this->actingAs($dc)->withSession(['mfa_verified_at' => now()->timestamp])
            ->post("/documents/{$doc->id}/attach-scan", ['file' => UploadedFile::fake()->createWithContent('scan.pdf', '%PDF-1.4 uji')])
            ->assertSessionHas('success');
        $doc->refresh();
        $this->assertNotNull($doc->current_version_id);
        $this->assertSame('final', $doc->currentVersion->status);
        $this->assertSame('published', $doc->status);
        // tidak bisa dilampirkan dua kali
        $this->actingAs($dc)->withSession(['mfa_verified_at' => now()->timestamp])
            ->post("/documents/{$doc->id}/attach-scan", ['file' => UploadedFile::fake()->createWithContent('scan2.pdf', '%PDF-1.4 uji')])
            ->assertStatus(422);

        // IT Admin reset MFA
        $this->actingAs($admin)->withSession(['mfa_verified_at' => now()->timestamp])->post("/admin/users/{$dc->id}/reset-mfa")->assertSessionHas('success');
        $this->assertNull($dc->fresh()->mfa_confirmed_at);
    }
}
