-- ============================================================================
-- SEED DATA v3 (Pengajuan dan Arsip) - Simple Email & Password
-- ============================================================================
-- Login memakai email (tanpa domain) dan password.
-- Super Admin : admin / admin  (role dev, akses semua departemen)
-- Admin dept  : admin.<kode> / admin  (satu akun per departemen)
-- Password di-hash bcrypt cost 10 (semua akun: "admin").
-- ============================================================================

-- Kosongkan data lama tanpa menghapus struktur
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE document_attachments;
TRUNCATE TABLE document_revisions;
TRUNCATE TABLE activity_logs;
TRUNCATE TABLE documents;
TRUNCATE TABLE number_counters;
TRUNCATE TABLE users;
TRUNCATE TABLE departments;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Departemen (10 departemen)
INSERT INTO departments (id, code, name) VALUES
(1, 'ACC',  'Acct'),
(2, 'HR',   'HR'),
(3, 'MAT',  'Material'),
(4, 'EXIM', 'Exim'),
(5, 'SLS',  'Sales'),
(6, 'PRD',  'Prod'),
(7, 'QA',   'QA'),
(8, 'RND',  'RND'),
(9, 'IT',   'IT'),
(10, 'WKS', 'WorkShop');

-- 2. Pengguna (1 Super Admin + 1 Admin per departemen)
-- Semua password: admin
-- Catatan: ID akun admin sengaja memakai nomor genap agar tetap cocok dengan
-- created_by di database/seed_dummy.sql.
INSERT INTO users (id, name, email, password, role, department_id) VALUES
-- Super Admin (pengganti akun dev): admin / admin
(1, 'Super Admin', 'admin', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'dev', NULL),

-- HR (admin.hr)
(2, 'Admin HR', 'admin.hr', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 2),

-- Acct (admin.acc)
(4, 'Admin ACC', 'admin.acc', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 1),

-- Material (admin.mat)
(6, 'Admin MAT', 'admin.mat', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 3),

-- Exim (admin.exim)
(8, 'Admin EXIM', 'admin.exim', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 4),

-- Sales (admin.sls)
(10, 'Admin SLS', 'admin.sls', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 5),

-- Prod (admin.prd)
(12, 'Admin PRD', 'admin.prd', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 6),

-- QA (admin.qa)
(14, 'Admin QA', 'admin.qa', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 7),

-- RND (admin.rnd)
(16, 'Admin RND', 'admin.rnd', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 8),

-- IT (admin.it)
(18, 'Admin IT', 'admin.it', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 9),

-- WorkShop (admin.wks)
(20, 'Admin WKS', 'admin.wks', '$2y$10$2Unlyz9SmK9M4w2SqokLbufbUVxpP1BijS6GN4i5HC9Z1TJGHkRCy', 'admin', 10);
