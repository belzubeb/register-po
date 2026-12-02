-- ============================================================================
-- Data awal (seed) untuk instalasi baru.
-- Jalankan SETELAH database/schema.sql.
--
-- Akun:
--   * 1 akun DEV  : memantau semua dokumen, mengelola akun. Tidak bisa membuat
--                   atau mengubah dokumen.
--   * 16 akun ADMIN: 2 admin per departemen (8 departemen).
--
-- PASSWORD SEMUA AKUN CONTOH:  ganti-ini-2026
--   WAJIB diganti sebelum dipakai sungguhan (lewat menu Pengguna, login dev).
-- ============================================================================
SET NAMES utf8mb4;

INSERT INTO departments (code, name) VALUES
 ('AKT','Akunting'),
 ('HRU','HR dan Utility'),
 ('MAT','Material'),
 ('EXIM','Exim'),
 ('SLS','Sales'),
 ('STP','Stamping'),
 ('QA','QA'),
 ('RND','RnD');

-- Password: ganti-ini-2026
INSERT INTO users (name, email, password, role, department_id) VALUES
 ('Developer','dev@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','dev',NULL),

 ('Admin AKT 1','admin1.akt@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='AKT')),
 ('Admin AKT 2','admin2.akt@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='AKT')),

 ('Admin HRU 1','admin1.hru@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='HRU')),
 ('Admin HRU 2','admin2.hru@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='HRU')),

 ('Admin MAT 1','admin1.mat@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='MAT')),
 ('Admin MAT 2','admin2.mat@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='MAT')),

 ('Admin EXIM 1','admin1.exim@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='EXIM')),
 ('Admin EXIM 2','admin2.exim@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='EXIM')),

 ('Admin SLS 1','admin1.sls@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='SLS')),
 ('Admin SLS 2','admin2.sls@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='SLS')),

 ('Admin STP 1','admin1.stp@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='STP')),
 ('Admin STP 2','admin2.stp@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='STP')),

 ('Admin QA 1','admin1.qa@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='QA')),
 ('Admin QA 2','admin2.qa@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='QA')),

 ('Admin RND 1','admin1.rnd@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='RND')),
 ('Admin RND 2','admin2.rnd@example.test','$2y$10$cDDahPpHFOyKrGWJSNO0k.IvnwaKH.DHPpKiSVhDuhAc4b.Ve.Amu','admin',(SELECT id FROM departments WHERE code='RND'));

SELECT role, COUNT(*) AS jumlah FROM users GROUP BY role;
