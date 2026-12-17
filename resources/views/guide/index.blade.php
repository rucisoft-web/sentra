@extends('layouts.app')
@section('title', 'Panduan Penggunaan')
@section('header')
    <div class="section-title">Bantuan</div>
    <h1 class="text-2xl font-bold text-marun-800">Panduan Penggunaan SENTRA</h1>
    <p class="text-sm text-slate-500">Untuk semua pengguna. Bagian pertama menyesuaikan peran Anda; panduan peran lain tetap bisa dibaca di bawah.</p>
@endsection
@section('actions')
    <button onclick="window.print()" class="btn btn-outline btn-sm">Cetak</button>
@endsection
@section('content')
@php
    $S = $sections;
    $fig = fn ($file, $caption, $narrow = false) => '<figure class="my-3'.($narrow ? ' max-w-xs' : '').'"><a href="'.asset('images/panduan/'.$file.'.jpg').'" target="_blank" title="Buka ukuran penuh"><img src="'.asset('images/panduan/'.$file.'.jpg').'" alt="'.e($caption).'" loading="lazy" class="w-full rounded-lg border border-slate-200 shadow-sm"></a><figcaption class="text-xs text-slate-500 mt-1">Gambar: '.e($caption).'</figcaption></figure>';
    $h = fn ($id) => '<h2 id="'.$id.'" class="text-xl font-bold text-marun-800 mb-3 guide-anchor">'.e($S[$id]).'</h2>';
@endphp
<div class="grid lg:grid-cols-4 gap-5 items-start">
    {{-- Daftar isi --}}
    <nav class="guide-toc card p-4 text-sm lg:sticky lg:top-24 space-y-1">
        <div class="section-title mb-2">Daftar isi</div>
        <a href="#peran-saya" class="block py-1 font-semibold text-navy-700 hover:underline">Peran Anda</a>
        <a href="#semua-peran" class="block py-1 text-slate-600 hover:underline">Panduan per peran</a>
        @foreach($S as $id => $label)
            <a href="#{{ $id }}" class="block py-1 text-slate-600 hover:underline">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="lg:col-span-3 space-y-5 guide">
        {{-- Peran saya --}}
        <section id="peran-saya" class="card card-accent border-l-gold-500 p-5 guide-anchor">
            <div class="section-title mb-1">Peran Anda</div>
            <h2 class="text-xl font-bold text-marun-800">{{ $user->roleLabel() }}</h2>
            <p class="text-sm text-slate-600 mt-1">{{ $user->name }} · {{ $user->department?->name }}</p>
            @if($myGuide)
                <p class="text-sm text-slate-700 mt-3">{{ $myGuide['summary'] }}</p>
                <ul class="list-disc pl-5 text-sm text-slate-700 mt-2 space-y-1">
                    @foreach($myGuide['tasks'] as $t)<li>{{ $t }}</li>@endforeach
                </ul>
                <div class="flex flex-wrap gap-2 mt-3">
                    <a href="#mulai" class="btn btn-outline btn-sm">{{ $S['mulai'] }}</a>
                    @foreach($myGuide['sections'] as $sec)<a href="#{{ $sec }}" class="btn btn-outline btn-sm">{{ $S[$sec] }}</a>@endforeach
                </div>
            @endif
        </section>

        {{-- Semua peran --}}
        <section id="semua-peran" class="card p-5 guide-anchor">
            <h2 class="text-xl font-bold text-marun-800 mb-1">Panduan per peran</h2>
            <p class="text-sm text-slate-600 mb-3">Setiap akun memiliki satu peran. Peran menentukan menu dan tombol yang muncul. Klik nama peran untuk membuka ringkasannya.</p>
            <div class="divide-y divide-slate-100">
                @foreach($roleGuides as $role => $g)
                <details class="py-2" @if($role === $user->role) open @endif>
                    <summary class="cursor-pointer font-semibold text-navy-700">{{ $roles[$role] ?? $role }} @if($role === $user->role)<span class="badge bg-gold-100 text-gold-600 ml-2">peran Anda</span>@endif</summary>
                    <p class="text-sm text-slate-700 mt-2">{{ $g['summary'] }}</p>
                    <ul class="list-disc pl-5 text-sm text-slate-700 mt-1 space-y-1">@foreach($g['tasks'] as $t)<li>{{ $t }}</li>@endforeach</ul>
                    <div class="text-xs text-slate-500 mt-2">Bagian terkait:
                        @foreach($g['sections'] as $sec)<a href="#{{ $sec }}" class="underline mr-2">{{ $S[$sec] }}</a>@endforeach
                    </div>
                </details>
                @endforeach
            </div>
        </section>

        {{-- 1. Mulai --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('mulai') !!}
            <p><b>Login.</b> Buka alamat SENTRA, klik <i>Masuk</i>, lalu isi email kantor dan kata sandi. Akun dibuat oleh IT Admin; kata sandi pertama adalah kata sandi sementara.</p>
            {!! $fig('login', 'Halaman login SENTRA') !!}
            <p><b>Ganti kata sandi.</b> Segera setelah login pertama, buka menu <a href="{{ route('account.password') }}" class="underline">Akun Saya</a> dan ganti kata sandi sementara (minimal 10 karakter). Lupa kata sandi? Hubungi IT Admin.</p>
            {!! $fig('akun-saya', 'Menu Akun Saya untuk mengganti kata sandi') !!}
            <div id="mfa" class="guide-anchor">
                <p><b>Verifikasi MFA (kode autentikator).</b> Aksi penting seperti mempublikasikan atau menyetujui dokumen, membuka dokumen Sangat Rahasia, ekspor, pemusnahan dan menu Administrasi meminta kode 6 digit. Verifikasi berlaku {{ config('archive.mfa_ttl_minutes') }} menit.</p>
                <ol class="list-decimal pl-5 space-y-1 mt-1">
                    <li>Pasang <b>Google Authenticator</b> atau <b>Microsoft Authenticator</b> di ponsel.</li>
                    <li>Saat SENTRA pertama kali meminta kode, halaman verifikasi menampilkan <i>kunci penyiapan</i>. Di aplikasi pilih <i>Tambah akun → Masukkan kunci penyiapan</i>, lalu ketik kunci tersebut (jenis: berbasis waktu).</li>
                    <li>Masukkan 6 digit kode dari aplikasi. Setelah berhasil, kunci tidak ditampilkan lagi.</li>
                    <li>Ganti/kehilangan ponsel? Minta IT Admin melakukan <i>Reset MFA</i>, lalu ulangi langkah 2.</li>
                </ol>
            {!! $fig('mfa', 'Halaman verifikasi MFA dengan kunci penyiapan untuk pertama kali') !!}
            </div>
            <p><b>Tampilan.</b> Menu ada di sisi kiri (di ponsel: tombol ☰). Lonceng di kanan atas berisi notifikasi: tugas review, pengingat masa berlaku, dan keputusan permintaan akses. Menu yang tidak sesuai peran Anda tidak ditampilkan.</p>
            {!! $fig('dashboard', 'Dashboard: ringkasan tugas, dokumen yang akan berakhir, dan action item') !!}
            {!! $fig('ponsel', 'Tampilan di ponsel: menu di tombol ☰ dan navigasi bawah', true) !!}
        </section>

        {{-- 2. Cari --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('cari') !!}
            <p><b>Pencarian cepat.</b> Ketik nomor dokumen, judul, nama mitra, atau kata di dalam isi file pada kotak pencarian di bagian atas. Menu <i>Pencarian</i> menyediakan filter lanjutan dan bisa disimpan sebagai pencarian favorit.</p>
            {!! $fig('pencarian', 'Hasil pencarian dengan filter') !!}
            <p><b>Repository.</b> Daftar semua dokumen yang boleh Anda lihat, dengan filter departemen, jenis, status dan klasifikasi. Menu <i>Modul</i> (Legal & Perizinan, Kebijakan & SOP, Finance & Tax, dan lain-lain) menampilkan dokumen per bidang.</p>
            {!! $fig('repository', 'Repository: daftar dokumen yang dapat Anda akses') !!}
            <p><b>Nomor dokumen</b> berformat <span class="doc-code">ENTITAS/DEPARTEMEN/JENIS/TAHUN/URUT</span>, contoh <span class="doc-code">GPCH/PUR/KTR/2025/003</span>.</p>
            <p><b>Status dokumen:</b></p>
            <ul class="list-disc pl-5 space-y-1">
                <li><b>Draft</b>: baru didaftarkan atau sedang direvisi, belum sah.</li>
                <li><b>Diajukan / Dalam Review</b>: menunggu keputusan reviewer dan approver.</li>
                <li><b>Perlu Revisi / Ditolak</b>: dikembalikan ke pemilik untuk diperbaiki.</li>
                <li><b>Berlaku (Published)</b>: versi resmi yang boleh dipakai.</li>
                <li><b>Digantikan / Arsip Inaktif</b>: tidak berlaku lagi tetapi disimpan sesuai jadwal retensi.</li>
                <li><b>Layak Musnah / Dimusnahkan</b>: masa simpan habis; pemusnahan melalui persetujuan ganda.</li>
            </ul>
            <p>Di halaman dokumen, klik <i>Buka versi berlaku</i> (atau <i>Preview</i> pada daftar versi) untuk membaca tanpa mengunduh. Tombol unduh hanya muncul bila klasifikasi dan hak akses Anda mengizinkan. Setiap pembukaan dokumen tercatat di audit trail.</p>
            {!! $fig('detail-dokumen', 'Halaman detail dokumen: status, klasifikasi, sisa masa berlaku, metadata dan versi') !!}
        </section>

        {{-- 3. Daftar --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('daftar') !!}
            <p>Peran yang bisa mendaftarkan dokumen: Document Controller, Legal, Finance, HR, Kepala Departemen, Staf, dan BOD/GM.</p>
            <ol class="list-decimal pl-5 space-y-1">
                <li>Klik <b>+ Daftarkan Dokumen</b> (di Dashboard atau Repository).</li>
                <li>Isi metadata wajib: judul, deskripsi singkat, entitas, departemen pemilik, jenis dokumen, klasifikasi, dan pemilik/PIC. Nomor dokumen boleh dikosongkan agar dibuat otomatis.</li>
                <li>Untuk kontrak dan izin, isi juga pihak terkait (counterparty), nilai kontrak, kewajiban, tanggal efektif dan <b>tanggal berakhir</b> agar pengingat otomatis berjalan.</li>
                <li>Unggah file (PDF, Word, Excel, gambar; maks. {{ round(config('archive.max_upload_kb') / 1024) }} MB). File pertama menjadi versi 0.1 berstatus Draft.</li>
                <li>Simpan, lalu ajukan untuk review (lihat bagian berikut).</li>
            </ol>
            {!! $fig('daftar-dokumen', 'Formulir Daftarkan Dokumen') !!}
            <p><b>Merevisi dokumen.</b> Di halaman dokumen klik <i>Check-out untuk revisi</i> agar orang lain tidak mengubah bersamaan. Unggah file baru lewat <i>Unggah versi baru (check-in)</i>, pilih Minor (perbaikan kecil, mis. 1.1) atau Major (perubahan isi, mis. 2.0), dan tulis catatan perubahan. Batalkan dengan <i>Lepas check-out</i>. Gunakan <i>Bandingkan</i> untuk melihat perbedaan antarversi.</p>
        </section>

        {{-- 4. Review --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('review') !!}
            <ol class="list-decimal pl-5 space-y-1">
                <li><b>Ajukan.</b> Pemilik dokumen klik <i>Ajukan</i>, memilih reviewer (boleh lebih dari satu), satu approver, mode serial (berurutan) atau paralel, dan batas waktu (SLA) dalam hari. Pengaju tidak boleh menjadi reviewer/approver dokumennya sendiri.</li>
                <li><b>Review & persetujuan.</b> Reviewer dan approver menerima notifikasi dan tugas di menu <i>Tugas Saya</i>. Pilihan: <i>Setujui</i>, <i>Revisi</i> (kembali ke pemilik dengan catatan) atau <i>Tolak</i>. Persetujuan akhir memerlukan MFA. Bila berhalangan, gunakan <i>Delegasikan</i> ke rekan.</li>
                <li><b>Eskalasi.</b> Tugas yang melewati SLA otomatis dieskalasi ke kepala departemen / GM.</li>
                <li><b>Publikasi.</b> Setelah disetujui, Document Controller klik <i>Publikasikan (MFA)</i>. Versi tersebut terkunci dan menjadi <b>Berlaku</b>; versi berlaku sebelumnya otomatis menjadi Digantikan.</li>
            </ol>
            {!! $fig('ajukan-review', 'Kotak Ajukan review & pengesahan di halaman dokumen (kanan)') !!}
            {!! $fig('tugas-saya', 'Menu Tugas Saya: tombol Setujui, Revisi, Tolak dan Delegasikan') !!}
        </section>

        {{-- 5. Masa berlaku --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('masa-berlaku') !!}
            <p>Dokumen yang memiliki tanggal berakhir (kontrak, izin, sertifikat, polis) menampilkan label sisa hari: hijau (lebih dari 90 hari), kuning (≤ 90), oranye (≤ 60), merah (≤ 30) dan merah tua <i>Lewat N hari</i> bila sudah berakhir.</p>
            <p>Setiap pagi sistem mengirim notifikasi pengingat <b>90, 60 dan 30 hari</b> sebelum berakhir, serta saat sudah lewat, kepada pemilik dokumen, kepala departemen, dan tim Legal.</p>
            <p><b>Perpanjangan.</b> Setelah kontrak/izin baru ditandatangani: daftarkan sebagai dokumen baru (atau versi baru bila nomor tetap sama), isi tanggal berlaku yang baru, lalu tambahkan relasi <i>perpanjangan dari</i> ke dokumen lama. Document Controller kemudian mengarsipkan dokumen lama sebagai <i>Digantikan</i>.</p>
            <p>Menu <i>Legal & Perizinan</i> merangkum semua izin dan kontrak yang akan atau sudah berakhir.</p>
            {!! $fig('legal-perizinan', 'Menu Legal & Perizinan: pemantauan masa berlaku izin dan kontrak') !!}
        </section>

        {{-- 6. Data awal --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('data-awal') !!}
            <p>Saat SENTRA mulai dipakai, daftar kontrak & SPK dari Excel <i>Update Data SPK 2022–2025–2026</i> (Binder Putih, Binder Hijau, SPK Accounting, SPK Purchasing) sudah dimasukkan sebagai dokumen berjenis <b>Kontrak Vendor / Sewa</b> dengan tag <span class="doc-code">data awal</span>.</p>
            <ul class="list-disc pl-5 space-y-1">
                <li>Kontrak yang masih berlaku atau berakhir kurang dari 12 bulan lalu berstatus <b>Berlaku</b> agar ikut dipantau dan diingatkan perpanjangannya.</li>
                <li>Kontrak yang berakhir lebih dari 12 bulan lalu berstatus <b>Arsip Inaktif</b>; yang di Excel masih berupa draft berstatus <b>Draft</b>.</li>
                <li>Departemen pemilik: binder Kantor GM → Direksi & GM, SPK Accounting → Finance & Accounting, SPK Purchasing → Purchasing.</li>
                <li>Deskripsi dokumen memuat isi asli Excel (alamat, kontak, nomor, catatan) dan baris <b>Perlu dicek</b> bila ada data yang meragukan, misalnya tanggal tidak lengkap atau mitra yang tercatat di dua tempat.</li>
            </ul>
            <p><b>Melengkapi (Document Controller):</b> cari dokumen dengan tag <span class="doc-code">data awal</span>, buka satu per satu, lalu pakai kotak <i>Lampirkan scan dokumen asli</i> untuk mengunggah scan kontrak bertanda tangan. File langsung menjadi versi berlaku v1.0 (memerlukan MFA). Perbaiki metadata yang salah lewat <i>Ubah metadata</i> dengan menuliskan alasan perubahan.</p>
            {!! $fig('data-awal', 'Dokumen data awal dengan kotak Lampirkan scan dokumen asli (contoh, bukan data nyata)') !!}
        </section>

        {{-- 7. Kebijakan --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('kebijakan') !!}
            <p>Kebijakan, SOP dan peraturan perusahaan tertentu wajib dibaca. Pada dokumen tersebut muncul kotak konfirmasi; setelah membaca, klik <b>Saya telah membaca & memahami</b>. Konfirmasi berlaku per versi, sehingga versi baru perlu dikonfirmasi ulang.</p>
            {!! $fig('konfirmasi-baca', 'Kotak konfirmasi baca pada kebijakan/SOP wajib baca') !!}
            <p>Pemilik dokumen, HR, BOD/GM dan Document Controller dapat melihat rekap siapa saja yang sudah dan belum membaca. Dokumen dengan siklus review (mis. SOP setiap 12 bulan) akan ditandai bila sudah lewat tanggal review.</p>
        </section>

        {{-- 8. Rapat --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('rapat') !!}
            <p>Menu <i>Rapat & Keputusan</i> menyimpan risalah rapat, keputusan dan dokumen terkait. Owner, BOD/GM dan Document Controller melihat semua rapat; pengguna lain hanya rapat yang melibatkan mereka.</p>
            <p>Setiap keputusan dapat memiliki <i>Action Item</i> dengan PIC dan tenggat. PIC memperbarui status dan progres di menu <i>Action Item</i>.</p>
            {!! $fig('rapat', 'Menu Rapat & Keputusan') !!}
        </section>

        {{-- 9. Akses --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('akses') !!}
            <p><b>Klasifikasi</b> menentukan siapa yang boleh membaca:</p>
            <ul class="list-disc pl-5 space-y-1">
                <li><b>Publik Internal</b>: seluruh karyawan yang memiliki akun.</li>
                <li><b>Terbatas Departemen</b>: departemen pemilik dan peran terkait.</li>
                <li><b>Rahasia</b>: peran tertentu dan individu yang diberi akses.</li>
                <li><b>Sangat Rahasia</b>: hanya individu dalam daftar (whitelist), dan selalu meminta MFA.</li>
            </ul>
            <p>Bila dokumen terkunci, Anda tetap melihat metadata dasarnya dan dapat klik <b>Kirim permintaan</b> dengan alasan kebutuhan dan batas waktu. Pemilik dokumen, kepala departemennya, atau Document Controller memutuskan di menu <i>Permintaan Akses</i>. Akses yang disetujui berakhir otomatis pada tanggal yang diminta.</p>
            {!! $fig('permintaan-akses', 'Menu Permintaan Akses') !!}
        </section>

        {{-- 10. Retensi --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('retensi') !!}
            <p>Setiap jenis dokumen memiliki jadwal retensi (mis. kontrak disimpan 10 tahun sejak berakhir). Sistem mengevaluasi setiap malam dan menandai dokumen yang masa simpannya habis sebagai <b>Layak Musnah</b>.</p>
            <ul class="list-disc pl-5 space-y-1">
                <li><b>Legal hold</b>: Legal atau Document Controller memasangnya pada dokumen yang terkait sengketa/pemeriksaan sehingga dokumen tidak bisa dimusnahkan. Hanya Legal yang dapat melepasnya.</li>
                <li><b>Pemusnahan</b>: Document Controller mengusulkan → Legal menyetujui tahap pertama → BOD/GM menyetujui tahap kedua (orang berbeda) → Document Controller mengeksekusi dengan MFA. Berita acara pemusnahan bisa dicetak; metadata tetap tersimpan.</li>
            </ul>
            {!! $fig('retensi', 'Menu Retensi & Legal Hold') !!}
        </section>

        {{-- 11. Laporan --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('laporan') !!}
            <p><i>Laporan & KPI</i> (Owner, BOD/GM, Document Controller, Legal, Auditor) menampilkan kelengkapan arsip, dokumen yang akan berakhir, kinerja SLA persetujuan, dan arsip yang metadatanya belum lengkap. Ekspor massal memerlukan izin ekspor khusus dan MFA.</p>
            {!! $fig('laporan', 'Laporan & KPI') !!}
            <p><i>Audit Trail</i> mencatat setiap aktivitas (melihat, mengunduh, mengubah, menyetujui, menolak akses) dalam rantai hash yang tidak dapat diubah. Klik <i>Verifikasi integritas rantai</i> untuk memastikan log tidak dimanipulasi.</p>
            {!! $fig('audit-trail', 'Audit Trail dengan verifikasi integritas rantai') !!}
        </section>

        {{-- 12. Admin --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('admin') !!}
            <ul class="list-disc pl-5 space-y-1">
                <li><b>Pengguna & Peran</b>: tambah pengguna (nama, email, peran, entitas, departemen); sistem menampilkan kata sandi sementara sekali, jadi sampaikan lewat kanal aman. Akun auditor/tamu wajib memiliki tanggal kedaluwarsa.</li>
                <li>Ubah peran, departemen, izin ekspor, atau nonaktifkan akun (sesi aktif langsung diputus).</li>
                <li><b>Reset kata sandi</b> dan <b>Reset MFA</b> untuk pengguna yang lupa kata sandi atau mengganti ponsel.</li>
                <li><b>Master Data</b>: departemen, jenis dokumen, kategori dan jadwal retensi.</li>
                <li><b>Integrasi & API</b>: token untuk service account sistem lain (Asset Care, CRM, BSC, VHP).</li>
            </ul>
            {!! $fig('admin-pengguna', 'Menu Pengguna & Peran (IT Admin): tambah pengguna, reset kata sandi dan MFA') !!}
            <p>Catatan: IT Admin mengelola sistem tetapi tidak otomatis dapat membaca isi dokumen (prinsip least privilege).</p>
        </section>

        {{-- 13. FAQ --}}
        <section class="card p-5 text-sm text-slate-700 space-y-3">
            {!! $h('faq') !!}
            <p><b>Kenapa tombol atau menu tertentu tidak muncul?</b> Menu dan tombol menyesuaikan peran dan hak akses Anda. Hubungi IT Admin bila peran Anda perlu diubah.</p>
            <p><b>Kode MFA selalu salah.</b> Pastikan jam di ponsel diatur otomatis (waktu jaringan). Bila tetap gagal, minta IT Admin reset MFA.</p>
            <p><b>Dokumen saya masih Draft padahal sudah diunggah.</b> Dokumen baru sah setelah diajukan, disetujui, dan dipublikasikan Document Controller.</p>
            <p><b>Salah mengisi data pada dokumen yang sudah berlaku.</b> Minta Document Controller mengubah metadata; perubahan akan dicatat beserta alasannya.</p>
            <p><b>Siapa yang dihubungi?</b> Masalah akun/login: IT Admin. Masalah isi dan status dokumen: Document Controller (Corporate Secretary).</p>
        </section>
    </div>
</div>
@endsection
