# Aturan Tim
- Cabang: `main` (dilindungi, hanya lewat PR), `develop` (integrasi), `feature/nama`, `bugfix/nama`.
- Commit: `jenis(modul): ringkasan`, contoh `feat(auth): tambah halaman login`.
- PR ke `develop`, maksimal sekitar 300 baris, minimal 1 reviewer menyetujui sebelum merge.
- Gaya kode PSR-12; kolom snake_case.
- `.env`, kata sandi, dan data pasien asli tidak boleh di-commit.

## Urutan modul (inkremental per use case)
1. Autentikasi  2. Pendaftaran dan antrean  3. Rekam medis  4. Farmasi  5. Kasir  6. Laporan
