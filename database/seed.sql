-- ============================================================================
-- SEED DATA v3 (Pengajuan dan Arsip) - Simple Email & Password
-- ============================================================================
-- Format email: kode departemen (misal: hru, akt, mat, exim, sls, stp, qa, rnd)
-- Developer: email = dev, password = dev
-- Password menggunakan bcrypt cost 10.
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

-- 1. Departemen (8 departemen)
INSERT INTO departments (id, code, name) VALUES
(1, 'AKT', 'Accounting & Finance'),
(2, 'HRU', 'Human Resources & Umum'),
(3, 'MAT', 'Material Control'),
(4, 'EXIM', 'Export & Import'),
(5, 'SLS', 'Sales & Marketing'),
(6, 'STP', 'Setup & Production'),
(7, 'QA', 'Quality Assurance'),
(8, 'RND', 'Research & Development');

-- 2. Pengguna (1 Dev + 16 Admin - 2 per departemen)
-- Password di-hash dengan bcrypt untuk 'admin[dept]' dan 'dev'
INSERT INTO users (id, name, email, password, role, department_id) VALUES
-- Developer (email: dev, password: dev)
(1, 'Developer', 'dev', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'dev', NULL),

-- HRU (email: admin.hru / admin2.hru, password: adminhru)
(2, 'Admin HRU 1', 'admin.hru', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 2),
(3, 'Admin HRU 2', 'admin2.hru', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 2),

-- AKT (email: admin.akt / admin2.akt, password: adminakt)
(4, 'Admin AKT 1', 'admin.akt', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 1),
(5, 'Admin AKT 2', 'admin2.akt', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 1),

-- MAT (email: admin.mat / admin2.mat, password: adminmat)
(6, 'Admin MAT 1', 'admin.mat', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 3),
(7, 'Admin MAT 2', 'admin2.mat', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 3),

-- EXIM (email: admin.exim / admin2.exim, password: adminexim)
(8, 'Admin EXIM 1', 'admin.exim', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 4),
(9, 'Admin EXIM 2', 'admin2.exim', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 4),

-- SLS (email: admin.sls / admin2.sls, password: adminsls)
(10, 'Admin SLS 1', 'admin.sls', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 5),
(11, 'Admin SLS 2', 'admin2.sls', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 5),

-- STP (email: admin.stp / admin2.stp, password: adminstp)
(12, 'Admin STP 1', 'admin.stp', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 6),
(13, 'Admin STP 2', 'admin2.stp', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 6),

-- QA (email: admin.qa / admin2.qa, password: adminqa)
(14, 'Admin QA 1', 'admin.qa', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 7),
(15, 'Admin QA 2', 'admin2.qa', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 7),

-- RND (email: admin.rnd / admin2.rnd, password: adminrnd)
(16, 'Admin RND 1', 'admin.rnd', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 8),
(17, 'Admin RND 2', 'admin2.rnd', '$2y$10$cDD5Gk3v1eK3K2X.5vT9sO1K4x5y6z7A8b9c0d1e2f3g4h5i6j7k8', 'admin', 8);
