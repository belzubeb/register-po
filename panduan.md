# Panduan Penggunaan — Register PO v3 (Arsip)

Sistem Pengajuan dan Arsip (Proposal & PO) PT WOOIN.

## 👥 Peran Pengguna

### 1. Admin Departemen
- **Tugas**: Membuat pengajuan (PO/Proposal), menerbitkan nomor, mengunggah bukti tanda tangan, dan menutup arsip.
- **Wewenang**: 
  - Mengelola dokumen milik departemen sendiri.
  - Mengubah dokumen selama status **Draft**.
  - Menerbitkan nomor urut otomatis (**Terbit**).
  - Mengunggah maksimal 10 bukti tanda tangan per dokumen.
  - Menutup dokumen (**Closed**) jika minimal ada satu bukti.
  - Melakukan revisi atau pembatalan dokumen.

### 2. Developer
- **Tugas**: Memantau seluruh sistem, audit aktivitas, dan manajemen akun.
- **Wewenang**:
  - Melihat seluruh dokumen dari semua departemen (global read-only).
  - Mengunduh/mencetak PDF dokumen yang sudah terbit.
  - Melihat log aktivitas lengkap.
  - Menambah, mengubah, atau mereset password akun pengguna lain.

---

## 🔄 Alur Dokumen

1. **Draft**: Dokumen baru belum bernomor. Masih bisa diubah/dihapus.
2. **Terbit**: Nomor dokumen otomatis dibuat. Dokumen terkunci. PDF bisa diunduh untuk proses tanda tangan manual.
3. **Closed**: Status akhir setelah bukti scan tanda tangan diunggah. Arsip selesai.
4. **Batal**: Dokumen dibatalkan dengan alasan wajib. Nomor tetap tercatat tapi tidak bisa digunakan.
5. **Revisi**: Untuk status **Terbit**, nomor tetap sama, versi naik (`Rev. 1, 2, ...`).
6. **Buka Kembali**: Untuk status **Closed**, mengembalikan ke alur revisi dengan alasan wajib.

---

## 📝 Format Nomor Dokumen
`URUT/TGL/BLN/DEPT[-DEPT_TERKAIT]/TAHUN`
Contoh: `001/02/12/HRU-AKT/2026`

---

## 🔒 Keamanan Unggah Bukti
- **Folder**: `storage/attachments/` (Akses langsung ditolak).
- **Ukuran**: Maksimal 10 MB per berkas.
- **Batas**: Maksimal 10 berkas per dokumen.
- **Jenis**: PDF, JPG, PNG, WEBP, DOCX, XLSX, ZIP.
- **Validasi**: Sistem mengecek tipe asli berkas (MIME), bukan cuma ekstensinya.
