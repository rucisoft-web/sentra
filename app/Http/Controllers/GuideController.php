<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

/** Panduan penggunaan SENTRA — terbuka untuk semua peran. Bagian peran pengguna ditampilkan paling atas. */
class GuideController extends Controller
{
    /** Ringkasan tugas tiap peran + bagian panduan yang paling relevan (anchor). */
    public const ROLE_GUIDES = [
        'owner' => [
            'summary' => 'Memantau kesehatan arsip perusahaan dan dokumen tata kelola tanpa mengelola dokumen sehari-hari.',
            'tasks' => [
                'Lihat Dashboard untuk ringkasan dokumen berlaku, yang akan berakhir, dan yang terlambat direview.',
                'Buka Rapat & Keputusan untuk risalah, keputusan direksi dan tindak lanjutnya.',
                'Pantau Laporan & KPI serta Retensi & Legal Hold.',
                'Telusuri Audit Trail bila perlu memeriksa siapa melakukan apa.',
            ],
            'sections' => ['cari', 'rapat', 'laporan'],
        ],
        'bod_gm' => [
            'summary' => 'Menyetujui (approve) dokumen penting, memimpin rapat & keputusan, dan menjadi penyetuju kedua pemusnahan arsip.',
            'tasks' => [
                'Buka Tugas Saya setiap hari: setujui, minta revisi, atau tolak dokumen yang diajukan (persetujuan memerlukan MFA).',
                'Delegasikan tugas bila sedang berhalangan.',
                'Kelola Rapat & Keputusan dan pantau Action Item.',
                'Setujui tahap kedua usulan pemusnahan arsip (setelah Legal).',
                'Dapat mendaftarkan dokumen baru.',
            ],
            'sections' => ['review', 'rapat', 'retensi', 'laporan'],
        ],
        'doc_controller' => [
            'summary' => 'Pengelola utama arsip: mendaftarkan, mempublikasikan, mengarsipkan dokumen, dan merawat data awal.',
            'tasks' => [
                'Publikasikan dokumen yang sudah disetujui (tombol Publikasikan, memerlukan MFA).',
                'Lengkapi data awal kontrak: lampirkan scan dokumen asli dan periksa catatan "Perlu dicek".',
                'Ubah metadata dokumen final (wajib mengisi alasan perubahan).',
                'Arsipkan atau tandai dokumen yang digantikan versi/dokumen baru.',
                'Mengusulkan dan mengeksekusi pemusnahan arsip yang sudah disetujui ganda.',
                'Memutuskan permintaan akses (kecuali dokumen Sangat Rahasia).',
            ],
            'sections' => ['daftar', 'review', 'data-awal', 'masa-berlaku', 'akses', 'retensi', 'laporan'],
        ],
        'legal' => [
            'summary' => 'Menjaga kepatuhan izin, sertifikat dan kontrak, serta mengendalikan legal hold dan pemusnahan.',
            'tasks' => [
                'Pantau menu Legal & Perizinan: izin/kontrak yang akan berakhir dan yang sudah lewat.',
                'Menerima notifikasi pengingat 90/60/30 hari sebelum dokumen berakhir.',
                'Pasang dan lepas legal hold pada dokumen yang terkait sengketa/pemeriksaan.',
                'Menjadi penyetuju pertama usulan pemusnahan arsip.',
                'Mendaftarkan dokumen dan menjadi reviewer/approver bila ditunjuk.',
            ],
            'sections' => ['masa-berlaku', 'daftar', 'review', 'retensi'],
        ],
        'finance' => [
            'summary' => 'Mengelola dokumen keuangan, pajak dan anggaran.',
            'tasks' => [
                'Daftarkan laporan keuangan, SPT, anggaran dan dokumen pendukung di menu Finance & Tax.',
                'Ajukan dokumen untuk review dan tindak lanjuti permintaan revisi.',
                'Kerjakan tugas review/persetujuan yang ditujukan kepada Anda di Tugas Saya.',
            ],
            'sections' => ['daftar', 'review', 'cari'],
        ],
        'hr' => [
            'summary' => 'Mengelola dokumen SDM, peraturan perusahaan dan memantau konfirmasi baca karyawan.',
            'tasks' => [
                'Daftarkan pedoman SDM, struktur organisasi dan dokumen personel di menu SDM & Organisasi.',
                'Pantau rekap acknowledgement (siapa yang sudah membaca kebijakan/SOP wajib).',
                'Kerjakan tugas review/persetujuan di Tugas Saya.',
            ],
            'sections' => ['daftar', 'review', 'kebijakan'],
        ],
        'dept_head' => [
            'summary' => 'Kepala departemen: pemilik dokumen departemen dan reviewer pertama.',
            'tasks' => [
                'Daftarkan dan perbarui dokumen departemen Anda (SOP, laporan, kontrak operasional).',
                'Review dokumen yang diajukan staf Anda di Tugas Saya.',
                'Putuskan permintaan akses ke dokumen departemen Anda.',
                'Tindak lanjuti pengingat masa berlaku dokumen milik departemen.',
            ],
            'sections' => ['daftar', 'review', 'akses', 'masa-berlaku'],
        ],
        'staff' => [
            'summary' => 'Mengunggah dan mencari dokumen untuk pekerjaan sehari-hari.',
            'tasks' => [
                'Cari dokumen yang berlaku lewat kotak pencarian atau Repository.',
                'Daftarkan dokumen baru (otomatis berstatus Draft) lalu ajukan untuk review.',
                'Baca dan konfirmasi kebijakan/SOP wajib baca.',
                'Ajukan permintaan akses bila dokumen yang Anda butuhkan terkunci.',
            ],
            'sections' => ['cari', 'daftar', 'kebijakan', 'akses'],
        ],
        'it_admin' => [
            'summary' => 'Mengelola akun pengguna, peran, master data dan integrasi. Tidak otomatis bisa membaca isi dokumen.',
            'tasks' => [
                'Buat akun pengguna baru di Pengguna & Peran, lalu sampaikan kata sandi sementara melalui kanal aman.',
                'Ubah peran/departemen, nonaktifkan akun karyawan yang keluar.',
                'Reset kata sandi atau MFA pengguna yang lupa / ganti ponsel.',
                'Kelola master data (departemen, jenis dokumen, retensi) dan token API integrasi.',
                'Periksa Audit Trail dan verifikasi integritas rantai log.',
            ],
            'sections' => ['admin', 'laporan'],
        ],
        'auditor' => [
            'summary' => 'Akses baca terbatas sesuai mandat audit dan masa berlaku akun.',
            'tasks' => [
                'Baca dokumen dalam kategori yang tercantum di mandat audit Anda.',
                'Gunakan Laporan & KPI, Retensi dan Audit Trail sebagai bahan pemeriksaan.',
                'Akses berakhir otomatis pada tanggal yang ditetapkan IT Admin.',
            ],
            'sections' => ['cari', 'laporan'],
        ],
        'service' => [
            'summary' => 'Akun integrasi antar-sistem (Asset Care, CRM, dsb.). Tidak dipakai untuk login manusia.',
            'tasks' => ['Hanya mengakses SENTRA melalui API dengan token yang diterbitkan IT Admin.'],
            'sections' => ['admin'],
        ],
    ];

    public const SECTIONS = [
        'mulai' => 'Mulai: login, MFA & akun',
        'cari' => 'Mencari & membaca dokumen',
        'daftar' => 'Mendaftarkan dokumen & mengunggah versi',
        'review' => 'Review, persetujuan & publikasi',
        'masa-berlaku' => 'Masa berlaku & pengingat',
        'data-awal' => 'Data awal kontrak/SPK',
        'kebijakan' => 'Kebijakan, SOP & konfirmasi baca',
        'rapat' => 'Rapat, keputusan & action item',
        'akses' => 'Klasifikasi & permintaan akses',
        'retensi' => 'Retensi, legal hold & pemusnahan',
        'laporan' => 'Laporan, KPI & audit trail',
        'admin' => 'Administrasi (IT Admin)',
        'faq' => 'Pertanyaan umum',
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        return view('guide.index', [
            'user' => $user,
            'roles' => User::ROLES,
            'roleGuides' => self::ROLE_GUIDES,
            'sections' => self::SECTIONS,
            'myGuide' => self::ROLE_GUIDES[$user->role] ?? null,
        ]);
    }
}
