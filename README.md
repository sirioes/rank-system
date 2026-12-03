# Rekap Belanja Dashboard

Dashboard web lokal untuk merekap **total belanja guide per nomor telepon** dan meranking-nya.

- Satu file Excel (`.xlsx`) = satu cabang. Setiap cabang punya ranking sendiri.
- Ranking semua cabang bisa **digabung** menjadi satu file Excel (rank dihitung ulang).
- Data bisa dihapus per cabang atau dibersihkan seluruhnya.

Logika pemrosesan data berasal dari script CLI lama dan dipindahkan ke PHP dengan perilaku yang identik, lalu disajikan lewat REST API dan dashboard React.

## Status

Tahap awal: struktur repo dan dokumen panduan. Kode aplikasi belum ada.
Rencana kerja lengkap ada di `CLAUDE.md` (hanya ada di komputer pengembang).

## Stack

| Bagian | Teknologi |
|---|---|
| Frontend | React + Vite + TypeScript, Tailwind CSS |
| Backend | PHP 8.4+, Laravel, OpenSpout |
| Database | SQLite (file lokal) |
| Menjalankan | Localhost saja, tanpa hosting |

## Repo ini publik: soal rahasia dan data

- **Tidak ada rahasia di repo.** Konfigurasi sensitif hanya ada di file `.env` lokal (diabaikan git). Lihat `.env.example` untuk daftar variabelnya.
- **Tidak ada data nyata di repo.** File Excel, database, dan folder upload diabaikan git. Data uji harus fiktif.
- Setelah clone, jalankan `pip install pre-commit && pre-commit install` satu kali. Hook ini memindai rahasia (gitleaks) dan memvalidasi pesan commit.
- Menemukan celah keamanan? Jangan buka issue publik. Hubungi pemilik repo secara langsung.

## Keamanan penggunaan lokal

Aplikasi tidak memiliki login karena hanya dirancang untuk dibuka di komputer sendiri. Server berjalan di `127.0.0.1` dan **tidak boleh** dijalankan dengan `--host=0.0.0.0`. Untuk akses dari komputer lain, autentikasi harus ditambahkan terlebih dahulu.

## Alur Git

- Branch: `main` (stabil), `develop` (integrasi), dan `feature/<nama>` untuk setiap fitur.
- Fitur dikerjakan di `feature/*` yang dibuat dari `develop`. Setelah selesai, buat PR ke `develop`; `develop` di-merge ke `main` saat siap rilis.
- Pesan commit memakai Conventional Commits berbahasa Inggris, mis. `feat(core): normalize phone numbers`.
- Kode ditulis tanpa komentar.

## Menjalankan secara lokal

Menyusul setelah backend dan frontend selesai dibuat.
