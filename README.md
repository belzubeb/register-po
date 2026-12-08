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


---

## Lampiran Dokumen / Excel ATK (v6)

- Dokumen bisa memiliki **lampiran pendukung** (mis. Excel PO ATK bulanan) yang terpisah dari **bukti tanda tangan**.
- Lampiran bisa diunggah sejak status **Draft** (juga saat Terbit/Selesai). Bukti tanda tangan tetap hanya saat Terbit/Selesai.
- Syarat menutup dokumen menjadi **Selesai** tetap: minimal **1 bukti tanda tangan**. Lampiran saja tidak cukup.
- Batas **10 berkas per jenis** (lampiran dan bukti dihitung terpisah).
- Form PO punya tombol **"Isi template ATK"** (JS saja, tidak menyimpan otomatis) untuk mengisi subjek periode berjalan dan 6 baris akun ATK.
- Lampiran/bukti hanya bisa diunduh oleh user yang berhak melihat harga dokumen (pemilik departemen / dev).

### Migrasi database v6 (WAJIB sebelum pakai fitur ini)

> **BACKUP DATABASE dulu sebelum migrasi.**

Jalankan pada database yang sudah ada (aman dijalankan ulang/idempoten):

```bash
mysql -u root -p register_po < database/migration_v6_lampiran.sql
```

Migrasi ini hanya menambah kolom `kind` pada `document_attachments` (default `bukti`) dan index `(document_id, kind)`. Data lama tetap utuh dan otomatis dianggap bukti.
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

Password bawaan seluruh akun seed: **`admin`**

### 1. Super Admin (Akses Semua Departemen)
- Login: `admin`
- Akses: Semua dokumen, cetak/unduh PDF, log aktivitas, buat/ubah/reset akun. Tidak bisa buat/ubah dokumen.

### 2. Admin Departemen (10 Akun, 1 per Departemen)
- Acct: `admin.acc`
- HR: `admin.hr`
- Material: `admin.mat`
- Exim: `admin.exim`
- Sales: `admin.sls`
- Prod: `admin.prd`
- QA: `admin.qa`
- RND: `admin.rnd`
- IT: `admin.it`
- WorkShop: `admin.wks`

---

## 📁 Struktur Keamanan Lampiran

Berkas bukti tanda tangan disimpan di `storage/attachments/` di luar direktori `public/`.
Akses langsung ke direktori tersebut ditolak oleh `.htaccess` (`Require all denied`).
Unduhan wajib melalui *controller* aplikasi yang memverifikasi sesi login dan hak akses dokumen.
