-- ============================================================================
-- Migrasi v2 -> v3: "Pengajuan dan Arsip"
--
-- Backup database DULU sebelum menjalankan file ini, misalnya:
--   mysqldump -u root register_po > backup_register_po_sebelum_v3.sql
--
-- Sifat file ini:
--   * AMAN dijalankan berkali-kali (idempotent).
--   * TIDAK menghapus tabel, kolom, maupun baris.
--   * Hanya menambah kolom/tabel yang belum ada, lalu menyeragamkan status.
--
-- Cara pakai: phpMyAdmin -> pilih database -> tab SQL -> tempel isi file ini.
-- ============================================================================
SET NAMES utf8mb4;
SET @db := DATABASE();

-- ---------------------------------------------------------------------------
-- 1. Kolom yang dipakai kode v3 tapi belum tentu ada di database lama
-- ---------------------------------------------------------------------------
-- documents.vendor_address
SET @sql := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE documents ADD COLUMN vendor_address TEXT NULL AFTER vendor',
    'DO 0')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'documents' AND COLUMN_NAME = 'vendor_address');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- documents.discount
SET @sql := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE documents ADD COLUMN discount DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER pay_type',
    'DO 0')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'documents' AND COLUMN_NAME = 'discount');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- documents.body (isi proposal dari editor WYSIWYG)
SET @sql := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE documents ADD COLUMN body LONGTEXT NULL AFTER w5',
    'DO 0')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'documents' AND COLUMN_NAME = 'body');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- documents.cancel_reason (alasan pembatalan, status batal)
SET @sql := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE documents ADD COLUMN cancel_reason TEXT NULL AFTER body',
    'DO 0')
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'documents' AND COLUMN_NAME = 'cancel_reason');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 2. Kolom lama yang sekarang DEPRECATED (sengaja dibiarkan, tidak dipakai)
--    local_by, local_at, korea_result, korea_by, korea_at, korea_note,
--    reject_reason  ->  tetap ada sebagai data historis.
-- ---------------------------------------------------------------------------

-- ---------------------------------------------------------------------------
-- 3. Tabel bukti tanda tangan
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS document_attachments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  document_id INT UNSIGNED NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(120) NOT NULL,
  mime VARCHAR(120) NOT NULL,
  size BIGINT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  uploaded_by INT UNSIGNED NULL,
  uploaded_at DATETIME NOT NULL,
  UNIQUE KEY uq_att_stored (stored_name),
  KEY idx_att_doc (document_id),
  CONSTRAINT fk_att_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
  CONSTRAINT fk_att_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- index bantu filter status (kalau belum ada)
SET @sql := (SELECT IF(COUNT(*) = 0,
    'ALTER TABLE documents ADD KEY idx_status (status)',
    'DO 0')
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'documents' AND INDEX_NAME = 'idx_status');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 4. Pemetaan status lama -> status baru
--
--    draft                                          -> draft
--    revision                                       -> terbit   (nomor sudah ada)
--    pending_local / approved_local /
--    rejected_local / rejected_korea                -> terbit
--    approved                                       -> closed   (dokumen warisan,
--                                                      belum ada bukti terunggah)
--
--    Nilai lain (kalau ada) dibiarkan; bisa diperiksa manual.
-- ---------------------------------------------------------------------------
UPDATE documents SET status = 'terbit'
  WHERE status IN ('revision', 'pending_local', 'approved_local', 'rejected_local', 'rejected_korea');

UPDATE documents SET status = 'closed'
  WHERE status = 'approved';

-- ---------------------------------------------------------------------------
-- 5. Peran: Manager dihapus. Akun manager lama TIDAK dihapus, hanya diubah
--    menjadi admin departemennya supaya tetap bisa masuk (bukan data hilang).
-- ---------------------------------------------------------------------------
UPDATE users SET role = 'admin' WHERE role = 'manager';

-- ---------------------------------------------------------------------------
-- 6. Verifikasi (hasil muncul di tab hasil phpMyAdmin)
-- ---------------------------------------------------------------------------
SELECT status, COUNT(*) AS jumlah FROM documents GROUP BY status ORDER BY status;
SELECT role, COUNT(*) AS jumlah FROM users GROUP BY role ORDER BY role;
