-- Migration v7: Lampiran terstruktur (tabel barang / document_lines)
-- Jalankan sekali pada database yang sudah ada. AMAN dijalankan ulang (idempoten).
--
-- Pilot: PRP dan PO, satu kolom qty (gabungan). Matriks per peminta belum termasuk.
-- Nominal per baris = qty * price (tidak disimpan). Grup via group_label.

SET @db := DATABASE();

-- Tabel document_lines
SET @tbl := (
    SELECT COUNT(*) FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'document_lines'
);
SET @sql := IF(@tbl = 0,
    'CREATE TABLE document_lines (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      document_id INT UNSIGNED NOT NULL,
      position INT UNSIGNED NOT NULL DEFAULT 0,
      group_label VARCHAR(120) NULL,
      name VARCHAR(255) NOT NULL,
      spec VARCHAR(255) NULL,
      brand VARCHAR(120) NULL,
      qty DECIMAL(15,2) NOT NULL DEFAULT 0,
      unit VARCHAR(20) NOT NULL DEFAULT '''',
      price DECIMAL(15,2) NOT NULL DEFAULT 0,
      remark VARCHAR(255) NULL,
      KEY idx_docline_doc_pos (document_id, position),
      CONSTRAINT fk_docline_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Index (document_id, position) - untuk DB yang tabelnya sudah ada tapi index belum
SET @idx := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'document_lines' AND INDEX_NAME = 'idx_docline_doc_pos'
);
SET @sql := IF(@idx = 0,
    'ALTER TABLE document_lines ADD INDEX idx_docline_doc_pos (document_id, position)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- FK (document_id) - untuk DB yang tabelnya sudah ada tapi FK belum
SET @fk := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'document_lines'
      AND CONSTRAINT_NAME = 'fk_docline_doc' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql := IF(@fk = 0,
    'ALTER TABLE document_lines ADD CONSTRAINT fk_docline_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
