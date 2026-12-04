# Register Proposal dan PO — v3 Pengajuan & Arsip

Sistem register dan pengajuan dokumen **Purchase Order (PO)** dan **Proposal (PRP)** berbasis PHP murni untuk PT WOOIN.

## ⚠️ Peringatan Penting Sebelum Migrasi

> **SELALU CADANGKAN (BACKUP) DATABASE SEBELUM MENJALANKAN SCRIPT MIGRASI.**
> Jangan pernah menjalankan migrasi langsung di database produksi tanpa backup teruji.

---

## 🚀 Panduan Instalasi Baru

1. Buat database baru di MySQL/MariaDB, misalnya `register_po` dengan *collation* `utf8mb4_unicode_ci`.
2. Impor skema awal:
   ```bash
   mysql -u root -p register_po < database/schema.sql
   ```
3. Impor data awal (1 Developer + 16 Admin 8 Departemen):
   ```bash
   mysql -u root -p register_po < database/seed.sql
   ```
4. Salin `app/config.sample.php` menjadi `app/config.php` lalu sesuaikan kredensial database.
5. Pastikan folder `storage/attachments/` tersedia dan dapat ditulis oleh web server (`chmod 775` atau `777`).

---

## 🔄 Panduan Migrasi dari Versi Lama (v1/v2 ke v3)

1. **Buat backup database lama terlebih dahulu.**
2. Jalankan script migrasi v3 yang bersifat idempoten:
   ```bash
   mysql -u root -p register_po < database/migration_v3_arsip.sql
   ```
3. Migrasi ini akan:
   - Menyelaraskan status lama (`approved` → `closed`, `revision/pending/rejected` → `terbit`).
   - Mengonversi akun `manager` lama menjadi `admin` departemen.
   - Menambahkan tabel `document_revisions`, `document_attachments`, dan `activity_logs`.
   - Mengamankan struktur database tanpa menghapus data lama.

---

## 💰 PPN, Faktur Pajak, dan Diskon (v4)

- **PPN opsional** untuk PO maupun Proposal: isi persen (0–100), kosongkan/0 jika tanpa PPN. PPN dihitung dari subtotal setelah diskon.
- **Faktur pajak opsional**: isi nomor faktur pajak (maks. 60 karakter), boleh bersamaan dengan PPN.
- **Diskon PO**: pilih tipe **Rp** (potongan langsung) atau **%** (persen dari subtotal), lalu isi nilainya.
- **Format otomatis**: input harga dan diskon Rp otomatis memakai pemisah ribuan (mis. `1.500.000`), server tetap menerima angka mentah.
- Total akhir = subtotal − diskon + PPN.

Jika database sudah ada (upgrade dari v3), jalankan migrasi:

```bash
mysql -u root -p register_po < database/migration_v4_ppn_diskon.sql
```

---

## ⚙️ Konfigurasi PHP & Server (`php.ini`)

Pastikan direktif `php.ini` dikonfigurasi sesuai kebutuhan pengunggahan bukti tanda tangan:

```ini
upload_max_filesize = 10M
post_max_size = 12M
file_uploads = On
max_file_uploads = 10
```

- **Maksimal ukuran berkas**: 10 MB per file.
- **Maksimal jumlah berkas**: 10 berkas per dokumen.
- **Jenis berkas yang diizinkan**: PDF, PNG, JPG, JPEG, WEBP, DOC, DOCX, XLS, XLSX, ZIP.

---

## 📄 Generator PDF, Pratinjau & Cetak

- **Preview & Cetak**: tombol ini membuka pratinjau dokumen A4 di tab baru. Dari toolbar pratinjau bisa langsung **Cetak** (dialog print browser) atau **Download PDF**, tanpa harus mengunduh dulu. Toolbar otomatis hilang saat dicetak.
- **Dengan Composer**: Jika paket `dompdf/dompdf` terpasang via `composer install`, penekanan tombol *Download PDF* akan langsung mengunduh berkas `.pdf`.
- **Tanpa Composer (Fallback Cetak Browser)**: Jika Dompdf tidak terpasang (misalnya akibat pembatasan keamanan paket Composer), aplikasi secara otomatis membuka halaman khusus cetak A4 portrait. Gunakan fitur *Print* / *Save as PDF* browser.

---

## 👥 Akun Bawaan (Seed)

Password bawaan seluruh akun seed: **`ganti-ini-2026`**

### 1. Developer (Global Read-Only & Manajemen Akun)
- Email: `dev@example.test`
- Akses: Semua dokumen, cetak/unduh PDF, log aktivitas, buat/ubah/reset akun. Tidak bisa buat/ubah dokumen.

### 2. Admin Departemen (16 Akun, 8 Departemen x 2)
- HRU: `admin1.hru@example.test`, `admin2.hru@example.test`
- AKT: `admin1.akt@example.test`, `admin2.akt@example.test`
- MAT: `admin1.mat@example.test`, `admin2.mat@example.test`
- EXIM: `admin1.exim@example.test`, `admin2.exim@example.test`
- SLS: `admin1.sls@example.test`, `admin2.sls@example.test`
- STP: `admin1.stp@example.test`, `admin2.stp@example.test`
- QA: `admin1.qa@example.test`, `admin2.qa@example.test`
- RND: `admin1.rnd@example.test`, `admin2.rnd@example.test`

---

## 📁 Struktur Keamanan Lampiran

Berkas bukti tanda tangan disimpan di `storage/attachments/` di luar direktori `public/`.
Akses langsung ke direktori tersebut ditolak oleh `.htaccess` (`Require all denied`).
Unduhan wajib melalui *controller* aplikasi yang memverifikasi sesi login dan hak akses dokumen.
