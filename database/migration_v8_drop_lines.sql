-- Migration v8: Hapus tabel document_lines (lampiran grid terstruktur v7)
-- Jalankan pada database yang sudah ada. AMAN dijalankan ulang (idempoten).

DROP TABLE IF EXISTS document_lines;
