-- Migration v6: Lampiran dokumen (terpisah dari bukti tanda tangan)
-- Jalankan sekali pada database yang sudah ada. AMAN dijalankan ulang (idempoten).
--
-- Menambah kolom `kind` pada document_attachments:
--   bukti    = bukti tanda tangan (perilaku lama)
--   lampiran = lampiran pendukung, mis. Excel ATK (baru)

SET @db := DATABASE();

-- Kolom kind
SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'document_attachments' AND COLUMN_NAME = 'kind'
);
SET @sql := IF(@col = 0,
    'ALTER TABLE document_attachments ADD COLUMN kind VARCHAR(10) NOT NULL DEFAULT ''bukti'' AFTER document_id',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Pastikan data lama (NULL/ kosong, bila ada) menjadi bukti
UPDATE document_attachments SET kind = 'bukti' WHERE kind IS NULL OR kind = '';

-- Index (document_id, kind)
SET @idx := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'document_attachments' AND INDEX_NAME = 'idx_att_doc_kind'
);
SET @sql := IF(@idx = 0,
    'ALTER TABLE document_attachments ADD INDEX idx_att_doc_kind (document_id, kind)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
