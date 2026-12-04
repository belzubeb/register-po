-- Migration v4: PPN, Faktur Pajak, Diskon Tipe (Rp/%)
-- Jalankan sekali pada database yang sudah ada.

ALTER TABLE documents
  ADD COLUMN discount_type VARCHAR(10) NOT NULL DEFAULT 'amount' AFTER discount,
  ADD COLUMN ppn_percent DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER discount_type,
  ADD COLUMN tax_invoice_no VARCHAR(60) NULL AFTER ppn_percent;