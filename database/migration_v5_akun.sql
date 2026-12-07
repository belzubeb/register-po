-- ============================================================================
-- Migrasi v5: perubahan departemen & akun
-- Jalankan di phpMyAdmin (tab SQL) pada database yang SUDAH ADA ISINYA.
-- Tidak menghapus dokumen. ID departemen & ID user dipertahankan supaya
-- relasi dokumen (department_id, created_by, activity_logs) tetap utuh.
--
-- Hasil akhir akun:
--   admin                 / admin   -> Super Admin (role dev, semua dept)
--   admin.<kode>          / admin   -> admin tiap departemen (1 akun/dept)
-- Akun admin2.* dihapus; dokumen yang dibuatnya dipindah ke admin dept.
-- ============================================================================
SET NAMES utf8mb4;
START TRANSACTION;

-- ---------------------------------------------------------------------------
-- 1. Rename departemen lama (id tetap)
--    AKT -> ACC (Acct)      HRU -> HR (HR)         MAT -> MAT (Material)
--    EXIM -> EXIM (Exim)    SLS -> SLS (Sales)     STP -> PRD (Prod)
--    QA -> QA (QA)          RND -> RND (RND)
-- ---------------------------------------------------------------------------
UPDATE departments SET code = 'ACC',  name = 'Acct'     WHERE id = 1;
UPDATE departments SET code = 'HR',   name = 'HR'       WHERE id = 2;
UPDATE departments SET code = 'MAT',  name = 'Material' WHERE id = 3;
UPDATE departments SET code = 'EXIM', name = 'Exim'     WHERE id = 4;
UPDATE departments SET code = 'SLS',  name = 'Sales'    WHERE id = 5;
UPDATE departments SET code = 'PRD',  name = 'Prod'     WHERE id = 6;
UPDATE departments SET code = 'QA',   name = 'QA'       WHERE id = 7;
UPDATE departments SET code = 'RND',  name = 'RND'      WHERE id = 8;

-- ---------------------------------------------------------------------------
-- 2. Tambah departemen baru: IT dan WorkShop
-- ---------------------------------------------------------------------------
INSERT INTO departments (code, name) VALUES ('IT', 'IT'), ('WKS', 'WorkShop')
    ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ---------------------------------------------------------------------------
-- 3. Super Admin (pengganti akun dev): username admin / password admin
-- ---------------------------------------------------------------------------
UPDATE users
   SET name = 'Super Admin', email = 'admin', role = 'dev', department_id = NULL,
       password = '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy'
 WHERE role = 'dev';

-- ---------------------------------------------------------------------------
-- 4. Rename akun admin utama tiap departemen -> admin.<kode>, password admin
-- ---------------------------------------------------------------------------
UPDATE users u
  JOIN departments d ON d.id = u.department_id
   SET u.name     = CONCAT('Admin ', d.code),
       u.email    = CONCAT('admin.', LOWER(d.code)),
       u.password = '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy'
 WHERE u.role = 'admin'
   AND u.email NOT LIKE 'admin2.%';

-- ---------------------------------------------------------------------------
-- 5. Pastikan setiap departemen punya akun admin.<kode>
--    (termasuk IT & WKS yang baru ditambahkan)
-- ---------------------------------------------------------------------------
INSERT INTO users (name, email, password, role, department_id)
SELECT CONCAT('Admin ', d.code), CONCAT('admin.', LOWER(d.code)),
       '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', d.id
  FROM departments d
 WHERE NOT EXISTS (
       SELECT 1 FROM users u
        WHERE u.department_id = d.id
          AND u.role = 'admin'
          AND u.email NOT LIKE 'admin2.%'
 );

-- ---------------------------------------------------------------------------
-- 6. Pindahkan jejak akun admin2.* ke admin.<kode> sebelum dihapus
--    (documents.created_by memakai FK tanpa ON DELETE, jadi wajib dipindah)
-- ---------------------------------------------------------------------------
UPDATE documents doc
  JOIN users u ON u.id = doc.created_by
  JOIN users p ON p.department_id = u.department_id
              AND p.role = 'admin'
              AND p.email NOT LIKE 'admin2.%'
   SET doc.created_by = p.id
 WHERE u.email LIKE 'admin2.%';

UPDATE document_revisions r
  JOIN users u ON u.id = r.created_by
  JOIN users p ON p.department_id = u.department_id
              AND p.role = 'admin'
              AND p.email NOT LIKE 'admin2.%'
   SET r.created_by = p.id
 WHERE u.email LIKE 'admin2.%';

UPDATE activity_logs a
  JOIN users u ON u.id = a.user_id
  JOIN users p ON p.department_id = u.department_id
              AND p.role = 'admin'
              AND p.email NOT LIKE 'admin2.%'
   SET a.user_id = p.id
 WHERE u.email LIKE 'admin2.%';

UPDATE document_attachments att
  JOIN users u ON u.id = att.uploaded_by
  JOIN users p ON p.department_id = u.department_id
              AND p.role = 'admin'
              AND p.email NOT LIKE 'admin2.%'
   SET att.uploaded_by = p.id
 WHERE u.email LIKE 'admin2.%';

-- ---------------------------------------------------------------------------
-- 7. Hapus semua akun admin2.*
-- ---------------------------------------------------------------------------
DELETE FROM users WHERE email LIKE 'admin2.%';

COMMIT;
