-- =============================================================================
-- Migrasi: Tambah kolom tujuan_lokasi pada pengiriman & hapus bukti_pembayaran
-- Tanggal: 02 Desember 2026
-- Database: beautyland (MySQL 8.0 / MariaDB, InnoDB)
-- =============================================================================

ALTER TABLE `pengiriman`
  ADD COLUMN `tujuan_lokasi` VARCHAR(255) DEFAULT NULL AFTER `alamat_tujuan`;

ALTER TABLE `transaksi`
  DROP COLUMN `bukti_pembayaran`;
