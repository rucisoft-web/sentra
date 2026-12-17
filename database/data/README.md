# Data awal produksi

Letakkan `kontrak-awal.json` di folder ini sebelum menjalankan `php artisan sentra:install-production`.

File ini berisi daftar kontrak/SPK GPCH (nama mitra, alamat, kontak, nomor kontrak) hasil olahan Excel
"Update Data SPK 2022–2025–2026", sehingga **sengaja tidak disimpan di GitHub** (lihat `.gitignore`).
Unggah langsung ke server melalui File Manager cPanel.

Struktur tiap baris di `records`: `title`, `counterparty`, `department` (BOD/FIN/PUR), `effective_at`,
`expires_at` (YYYY-MM-DD atau null), `status_hint` (final/draft), `reference_numbers`, `tags`,
`description`, `review_flags`, `source_sheet`, `source_no`, `location`.
