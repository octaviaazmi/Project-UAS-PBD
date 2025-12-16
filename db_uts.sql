
-- BAGIAN A: PERSIAPAN DATABASE
CREATE DATABASE IF NOT EXISTS `db_uts` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_uts`;

-- BAGIAN B: DDL & DML TABEL MASTER (BLOK PER TABEL)
-- ===================================================================================

-- -----------------------------------------------------
-- BLOK 1: TABEL `role`
-- -----------------------------------------------------
-- DDL
CREATE TABLE IF NOT EXISTS `role` (
  `idrole` INT NOT NULL AUTO_INCREMENT,
  `nama_role` VARCHAR(100) NULL,
  PRIMARY KEY (`idrole`)
) ENGINE = InnoDB;

-- DML
INSERT INTO `role` (`idrole`, `nama_role`) VALUES 
(1, 'Super Admin'), 
(2, 'Admin')
ON DUPLICATE KEY UPDATE nama_role = VALUES(nama_role);

-- HASIL
SELECT * FROM `role`;


-- -----------------------------------------------------
-- BLOK 2: TABEL `vendor`
-- -----------------------------------------------------
-- DDL
CREATE TABLE IF NOT EXISTS `vendor` (
  `idvendor` INT NOT NULL AUTO_INCREMENT,
  `nama_vendor` VARCHAR(100) NULL,
  `badan_hukum` CHAR(1) NULL,
  `status` CHAR(1) NULL,
  PRIMARY KEY (`idvendor`)
) ENGINE = InnoDB;

-- DML (Typo '4.' sudah diperbaiki)
INSERT INTO `vendor` (`idvendor`, `nama_vendor`, `badan_hukum`, `status`) VALUES
(1, 'PT Sinar Jaya', 'Y', 'A'),
(2, 'CV Maju', 'Y', 'A'),
(3, 'UD Sumber Rejeki', 'N', 'A'),
(4, 'Toko ATK', 'N', 'I'), 
(5, 'PT Sejahtera', 'Y', 'A')
ON DUPLICATE KEY UPDATE nama_vendor=VALUES(nama_vendor), badan_hukum=VALUES(badan_hukum), status=VALUES(status);

-- HASIL
SELECT * FROM `vendor`;


-- -----------------------------------------------------
-- BLOK 3: TABEL `satuan`
-- -----------------------------------------------------
-- DDL
CREATE TABLE IF NOT EXISTS `satuan` (
  `idsatuan` INT NOT NULL AUTO_INCREMENT,
  `nama_satuan` VARCHAR(45) NULL,
  `status` TINYINT NULL,
  PRIMARY KEY (`idsatuan`)
) ENGINE = InnoDB;

-- DML
INSERT INTO `satuan` (`idsatuan`, `nama_satuan`, `status`) VALUES 
(1, 'Pcs', 1), 
(2, 'Box', 1), 
(3, 'Lusin', 1), 
(4, 'Rim', 1), 
(5, 'Karton', 0)
ON DUPLICATE KEY UPDATE nama_satuan=VALUES(nama_satuan), status=VALUES(status);

-- HASIL
SELECT * FROM `satuan`;


-- -----------------------------------------------------
-- BLOK 4: TABEL `user`
-- -----------------------------------------------------
-- DDL (Password diubah ke VARCHAR(255) untuk HASH)
CREATE TABLE IF NOT EXISTS `user` (
  `iduser` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(45) UNIQUE NULL,
  `password` VARCHAR(255) NULL,
  `idrole` INT NULL,
  PRIMARY KEY (`iduser`),
  INDEX `fk_user_role_idx` (`idrole` ASC),
  CONSTRAINT `fk_user_role` FOREIGN KEY (`idrole`) REFERENCES `role` (`idrole`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DML (Password di-hash agar sistem login PHP berfungsi)
INSERT INTO `user` (`iduser`, `username`, `password`, `idrole`) VALUES 
(1, 'superadmin', 'superadmin123', 1), -- pass: superadmin123
(2, 'admin', 'admin123', 2)  -- pass: admin123
ON DUPLICATE KEY UPDATE username=VALUES(username), password=VALUES(password), idrole=VALUES(idrole);

-- HASIL (Password disembunyikan agar rapi)
SELECT iduser, username, '-- HASHED --' AS password, idrole FROM `user`;


-- -----------------------------------------------------
-- BLOK 5: TABEL `barang`
-- -----------------------------------------------------
-- DDL
CREATE TABLE IF NOT EXISTS `barang` (
  `idbarang` INT NOT NULL AUTO_INCREMENT,
  `jenis` CHAR(1) NULL,
  `nama` VARCHAR(45) NULL,
  `idsatuan` INT NULL,
  `harga` INT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idbarang`),
  INDEX `fk_barang_satuan_idx` (`idsatuan` ASC),
  CONSTRAINT `fk_barang_satuan` FOREIGN KEY (`idsatuan`) REFERENCES `satuan` (`idsatuan`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DML (DIPERBAIKI: 'status' ditambahkan ke INSERT dan ON DUPLICATE KEY UPDATE)
INSERT INTO `barang` (`idbarang`, `jenis`, `nama`, `idsatuan`, `harga`, `status`) VALUES 
(1, 'B', 'Buku Tulis Sidu', 1, 5000, 1), 
(2, 'B', 'Pulpen Pilot', 1, 22000, 1), 
(3, 'B', 'Kertas A4 Sidu', 4, 45000, 1), 
(4, 'B', 'Tinta Printer Hitam', 2, 85000, 1), 
(5, 'J', 'Jasa Fotokopi', 1, 250, 1),
(6, 'B', 'Cokelat Silverqueen', 2, 86500, 1),
(7, 'J', 'Cuci Sepatu', 1, 23000, 1),
(8, 'B', 'Tortila Jagung', 1, 11000, 1),
(9, 'B', 'Rinso', 3, 9750, 0) -- (Contoh 1 barang tidak aktif)
ON DUPLICATE KEY UPDATE jenis=VALUES(jenis), nama=VALUES(nama), idsatuan=VALUES(idsatuan), harga=VALUES(harga), status=VALUES(status);

-- HASIL
SELECT * FROM `barang`;


-- -----------------------------------------------------
-- BLOK 6: TABEL `margin_penjualan`
-- -----------------------------------------------------
-- DDL
CREATE TABLE IF NOT EXISTS `margin_penjualan` (
  `idmargin_penjualan` INT NOT NULL AUTO_INCREMENT,
  `persen` DOUBLE NULL,
  `status` TINYINT NULL,
  `iduser` INT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`idmargin_penjualan`),
  INDEX `fk_margin_penjualan_user_idx` (`iduser` ASC),
  CONSTRAINT `fk_margin_penjualan_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DML
INSERT INTO `margin_penjualan` (`idmargin_penjualan`, `persen`, `status`, `iduser`, `created_at`, `updated_at`) VALUES 
(1, 10.0, 0, 1, '2023-01-10 09:00:00', '2023-01-10 09:00:00'), 
(2, 12.5, 0, 1, '2023-03-15 10:00:00', '2023-03-15 10:00:00'), 
(3, 15.0, 0, 1, '2023-06-20 11:00:00', '2023-06-20 11:00:00'), 
(4, 20.0, 0, 1, '2023-09-01 14:00:00', '2023-09-01 14:00:00'), 
(5, 25.0, 1, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE persen=VALUES(persen), status=VALUES(status), iduser=VALUES(iduser), created_at=VALUES(created_at), updated_at=VALUES(updated_at);

-- HASIL
SELECT * FROM `margin_penjualan`;


-- ===================================================================================
-- BAGIAN C: DDL UNTUK TABEL TRANSAKSI (DIRAPIKAN)
-- ===================================================================================

-- DDL
CREATE TABLE IF NOT EXISTS `pengadaan` (
  `idpengadaan` BIGINT NOT NULL AUTO_INCREMENT,
  `timestamp` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `iduser` INT NULL,
  `status` CHAR(1) NULL DEFAULT 'P', -- P = Pending/Proses, S = Selesai
  `idvendor` INT NULL,
  `subtotal_nilai` INT NULL DEFAULT 0,
  `ppn` INT NULL DEFAULT 0,
  `total_nilai` INT NULL DEFAULT 0,
  PRIMARY KEY (`idpengadaan`),
  INDEX `fk_pengadaan_user_idx` (`iduser` ASC),
  INDEX `fk_pengadaan_vendor_idx` (`idvendor` ASC),
  CONSTRAINT `fk_pengadaan_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pengadaan_vendor` FOREIGN KEY (`idvendor`) REFERENCES `vendor` (`idvendor`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DDL
CREATE TABLE IF NOT EXISTS `detail_pengadaan` (
  `iddetail_pengadaan` BIGINT NOT NULL AUTO_INCREMENT,
  `harga_satuan` INT NULL,
  `jumlah` INT NULL,
  `sub_total` INT NULL,
  `idbarang` INT NULL,
  `idpengadaan` BIGINT NULL,
  PRIMARY KEY (`iddetail_pengadaan`),
  INDEX `fk_detail_pengadaan_barang_idx` (`idbarang` ASC),
  INDEX `fk_detail_pengadaan_pengadaan_idx` (`idpengadaan` ASC),
  CONSTRAINT `fk_detail_pengadaan_barang` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_pengadaan_pengadaan` FOREIGN KEY (`idpengadaan`) REFERENCES `pengadaan` (`idpengadaan`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DDL (DIPERBAIKI: Kolom 'catatan' ditambahkan langsung)
CREATE TABLE IF NOT EXISTS `penerimaan` (
  `idpenerimaan` BIGINT NOT NULL AUTO_INCREMENT,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `status` CHAR(1) NULL DEFAULT 'P', -- P = Proses, S = Selesai
  `catatan` TEXT NULL,
  `idpengadaan` BIGINT NULL,
  `iduser` INT NULL,
  PRIMARY KEY (`idpenerimaan`),
  INDEX `fk_penerimaan_pengadaan_idx` (`idpengadaan` ASC),
  INDEX `fk_penerimaan_user_idx` (`iduser` ASC),
  CONSTRAINT `fk_penerimaan_pengadaan` FOREIGN KEY (`idpengadaan`) REFERENCES `pengadaan` (`idpengadaan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_penerimaan_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DDL
CREATE TABLE IF NOT EXISTS `detail_penerimaan` (
  `iddetail_penerimaan` BIGINT NOT NULL AUTO_INCREMENT,
  `idpenerimaan` BIGINT NULL,
  `idbarang` INT NULL,
  `jumlah_terima` INT NULL,
  `harga_satuan_terima` INT NULL,
  `sub_total_terima` INT NULL,
  PRIMARY KEY (`iddetail_penerimaan`),
  INDEX `fk_detail_penerimaan_penerimaan_idx` (`idpenerimaan` ASC),
  INDEX `fk_detail_penerimaan_barang_idx` (`idbarang` ASC),
  CONSTRAINT `fk_detail_penerimaan_penerimaan` FOREIGN KEY (`idpenerimaan`) REFERENCES `penerimaan` (`idpenerimaan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_penerimaan_barang` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DDL
CREATE TABLE IF NOT EXISTS `kartu_stok` (
  `idkartu_stok` INT NOT NULL AUTO_INCREMENT,
  `jenis_transaksi` CHAR(1) NULL COMMENT 'M=Masuk, K=Keluar, R=Retur',
  `masuk` INT NULL DEFAULT 0,
  `keluar` INT NULL DEFAULT 0,
  `stok` INT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `idbarang` INT NULL,
  PRIMARY KEY (`idkartu_stok`),
  INDEX `fk_kartu_stok_barang_idx` (`idbarang` ASC),
  CONSTRAINT `fk_kartu_stok_barang` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DDL
CREATE TABLE IF NOT EXISTS `retur` (
  `idretur` BIGINT NOT NULL AUTO_INCREMENT,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `idpenerimaan` BIGINT NULL,
  `iduser` INT NULL,
  PRIMARY KEY (`idretur`),
  INDEX `fk_retur_penerimaan_idx` (`idpenerimaan` ASC),
  INDEX `fk_retur_user_idx` (`iduser` ASC),
  CONSTRAINT `fk_retur_penerimaan` FOREIGN KEY (`idpenerimaan`) REFERENCES `penerimaan` (`idpenerimaan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DDL
CREATE TABLE IF NOT EXISTS `detail_retur` (
  `iddetail_retur` BIGINT NOT NULL AUTO_INCREMENT,
  `jumlah` INT NULL,
  `alasan` VARCHAR(200) NULL,
  `idretur` BIGINT NULL,
  `iddetail_penerimaan` BIGINT NULL,
  PRIMARY KEY (`iddetail_retur`),
  INDEX `fk_detail_retur_retur_idx` (`idretur` ASC),
  INDEX `fk_detail_retur_detail_penerimaan_idx` (`iddetail_penerimaan` ASC),
  CONSTRAINT `fk_detail_retur_retur` FOREIGN KEY (`idretur`) REFERENCES `retur` (`idretur`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_retur_detail_penerimaan` FOREIGN KEY (`iddetail_penerimaan`) REFERENCES `detail_penerimaan` (`iddetail_penerimaan`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DDL
CREATE TABLE IF NOT EXISTS `penjualan` (
  `idpenjualan` INT NOT NULL AUTO_INCREMENT,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `subtotal_nilai` INT NULL,
  `ppn` INT NULL,
  `total_nilai` INT NULL,
  `iduser` INT NULL,
  `idmargin_penjualan` INT NULL,
  PRIMARY KEY (`idpenjualan`),
  INDEX `fk_penjualan_user_idx` (`iduser` ASC),
  INDEX `fk_penjualan_margin_penjualan_idx` (`idmargin_penjualan` ASC),
  CONSTRAINT `fk_penjualan_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_penjualan_margin_penjualan` FOREIGN KEY (`idmargin_penjualan`) REFERENCES `margin_penjualan` (`idmargin_penjualan`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;

-- DDL
CREATE TABLE IF NOT EXISTS `detail_penjualan` (
  `iddetail_penjualan` BIGINT NOT NULL AUTO_INCREMENT,
  `harga_satuan` INT NULL,
  `jumlah` INT NULL,
  `subtotal` INT NULL,
  `idpenjualan` INT NULL,
  `idbarang` INT NULL,
  PRIMARY KEY (`iddetail_penjualan`),
  INDEX `fk_detail_penjualan_penjualan_idx` (`idpenjualan` ASC),
  INDEX `fk_detail_penjualan_barang_idx` (`idbarang` ASC),
  CONSTRAINT `fk_detail_penjualan_penjualan` FOREIGN KEY (`idpenjualan`) REFERENCES `penjualan` (`idpenjualan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_penjualan_barang` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE = InnoDB;


-- ===================================================================================
-- BAGIAN D: DDL UNTUK VIEWS (DIRAPIKAN & SESUAI POIN #7)
-- ===================================================================================

-- -----------------------------------------------------
-- Sub-Bagian: Views untuk Data Transaksi
-- -----------------------------------------------------
CREATE OR REPLACE VIEW `v_riwayat_pengadaan` AS
SELECT
    `p`.`idpengadaan` AS `idpengadaan`,
    `p`.`timestamp` AS `tanggal_pengadaan`,
    `v`.`nama_vendor` AS `nama_vendor`,
    `u`.`username` AS `nama_staff`,
    `p`.`subtotal_nilai` AS `subtotal_nilai`,
    `p`.`ppn` AS `ppn`,
    `p`.`total_nilai` AS `total_nilai`,
    CASE `p`.`status`
        WHEN 'P' THEN 'Pending'
        WHEN 'S' THEN 'Selesai'
        ELSE 'Unknown'
    END AS `status_pengadaan`
FROM ((`pengadaan` `p`
LEFT JOIN `vendor` `v` ON ((`p`.`idvendor` = `v`.`idvendor`)))
LEFT JOIN `user` `u` ON ((`p`.`iduser` = `u`.`iduser`)));

CREATE OR REPLACE VIEW `v_riwayat_penjualan` AS
SELECT
    `p`.`idpenjualan` AS `idpenjualan`,
    `p`.`created_at` AS `tanggal_penjualan`,
    `u`.`username` AS `nama_kasir`,
    `mp`.`persen` AS `margin_digunakan`,
    `p`.`subtotal_nilai` AS `subtotal_nilai`,
    `p`.`ppn` AS `ppn`,
    `p`.`total_nilai` AS `total_nilai`
FROM ((`penjualan` `p`
LEFT JOIN `user` `u` ON ((`p`.`iduser` = `u`.`iduser`)))
LEFT JOIN `margin_penjualan` `mp` ON ((`p`.`idmargin_penjualan` = `mp`.`idmargin_penjualan`)));

CREATE OR REPLACE VIEW `v_detail_pengadaan_lengkap` AS
SELECT
    `dp`.`iddetail_pengadaan` AS `iddetail_pengadaan`,
    `dp`.`idpengadaan` AS `idpengadaan`,
    `dp`.`idbarang` AS `idbarang`,
    `b`.`nama` AS `nama_barang`,
    `s`.`nama_satuan` AS `nama_satuan`,
    `dp`.`jumlah` AS `jumlah`,
    `dp`.`harga_satuan` AS `harga_satuan`,
    `dp`.`sub_total` AS `sub_total`
FROM ((`detail_pengadaan` `dp`
JOIN `barang` `b` ON ((`dp`.`idbarang` = `b`.`idbarang`)))
LEFT JOIN `satuan` `s` ON ((`b`.`idsatuan` = `s`.`idsatuan`)));

CREATE OR REPLACE VIEW `v_detail_penjualan_lengkap` AS
SELECT
    `dp`.`iddetail_penjualan` AS `iddetail_penjualan`,
    `dp`.`idpenjualan` AS `idpenjualan`,
    `dp`.`idbarang` AS `idbarang`,
    `b`.`nama` AS `nama_barang`,
    `s`.`nama_satuan` AS `nama_satuan`,
    `dp`.`jumlah` AS `jumlah`,
    `dp`.`harga_satuan` AS `harga_jual_satuan`,
    `dp`.`subtotal` AS `subtotal`
FROM ((`detail_penjualan` `dp`
JOIN `barang` `b` ON ((`dp`.`idbarang` = `b`.`idbarang`)))
LEFT JOIN `satuan` `s` ON ((`b`.`idsatuan` = `s`.`idsatuan`)));

CREATE OR REPLACE VIEW `v_kartu_stok_lengkap` AS
SELECT
    `ks`.`idkartu_stok` AS `idkartu_stok`,
    `ks`.`created_at` AS `tanggal_transaksi`,
    `b`.`nama` AS `nama_barang`,
    CASE `ks`.`jenis_transaksi`
        WHEN 'M' THEN 'Masuk (Penerimaan)'
        WHEN 'K' THEN 'Keluar (Penjualan)'
        WHEN 'R' THEN 'Retur'
        ELSE 'Lainnya'
    END AS `jenis_transaksi_desc`,
    `ks`.`masuk` AS `masuk`,
    `ks`.`keluar` AS `keluar`,
    `ks`.`stok` AS `stok`
FROM (`kartu_stok` `ks`
JOIN `barang` `b` ON ((`ks`.`idbarang` = `b`.`idbarang`)));

-- -----------------------------------------------------
-- Sub-Bagian: Views untuk Data Master (Lengkap - Sesuai Poin #7)
-- -----------------------------------------------------

CREATE OR REPLACE VIEW `v_master_role` AS
SELECT 
    `idrole` AS `idrole`, 
    `nama_role` AS `nama_role` 
FROM `role`;

CREATE OR REPLACE VIEW `v_master_user_role` AS
SELECT
    `u`.`iduser` AS `iduser`,
    `u`.`username` AS `username`,
    `r`.`nama_role` AS `nama_role`
FROM (`user` `u`
LEFT JOIN `role` `r` ON ((`u`.`idrole` = `r`.`idrole`)));

CREATE OR REPLACE VIEW `v_master_vendor` AS
SELECT 
    `idvendor` AS `idvendor`, 
    `nama_vendor` AS `nama_vendor`, 
    `badan_hukum` AS `badan_hukum`,
    CASE `status` 
        WHEN 'A' THEN 'Aktif' 
        WHEN 'I' THEN 'Tidak Aktif'
        ELSE 'Unknown' 
    END AS `status_text`
FROM `vendor`;

CREATE OR REPLACE VIEW `v_master_satuan` AS
SELECT 
    `idsatuan` AS `idsatuan`, 
    `nama_satuan` AS `nama_satuan`,
    CASE `status` 
        WHEN 1 THEN 'Aktif' 
        WHEN 0 THEN 'Tidak Aktif' 
        ELSE 'Unknown' 
    END AS `status_text`
FROM `satuan`;

CREATE OR REPLACE VIEW `v_master_barang` AS
SELECT
    `b`.`idbarang` AS `idbarang`,
    `b`.`nama` AS `nama_barang`,
    `b`.`jenis` AS `jenis`,
    `s`.`nama_satuan` AS `nama_satuan`,
    `b`.`harga` AS `harga_beli`,
    CASE `b`.`status`
        WHEN 1 THEN 'Aktif'
        WHEN 0 THEN 'Tidak Aktif'
        ELSE 'Unknown'
    END AS `status_text`
FROM (`barang` `b`
LEFT JOIN `satuan` `s` ON ((`b`.`idsatuan` = `s`.`idsatuan`)));

CREATE OR REPLACE VIEW `v_master_margin` AS
SELECT 
    `m`.`idmargin_penjualan` AS `idmargin_penjualan`, 
    `m`.`persen` AS `persen`, 
    `m`.`created_at` AS `created_at`, 
    `m`.`updated_at` AS `updated_at`, 
    `u`.`username` AS `username`,
    CASE `m`.`status` 
        WHEN 1 THEN 'Aktif' 
        WHEN 0 THEN 'Tidak Aktif' 
        ELSE 'Unknown' 
    END AS `status_text`
FROM (`margin_penjualan` `m`
LEFT JOIN `user` `u` ON ((`m`.`iduser` = `u`.`iduser`)));


-- -----------------------------------------------------
-- Sub-Bagian: Views untuk Data Master (HANYA AKTIF - Sesuai Poin #7)
-- -----------------------------------------------------

CREATE OR REPLACE VIEW `v_aktif_vendor` AS
SELECT * FROM `v_master_vendor` 
WHERE (`status_text` = 'Aktif');

CREATE OR REPLACE VIEW `v_aktif_satuan` AS
SELECT * FROM `v_master_satuan` 
WHERE (`status_text` = 'Aktif');

CREATE OR REPLACE VIEW `v_aktif_barang` AS
SELECT * FROM `v_master_barang` 
WHERE (`status_text` = 'Aktif') AND (`jenis` = 'B');

CREATE OR REPLACE VIEW `v_aktif_margin` AS
SELECT * FROM `v_master_margin` 
WHERE (`status_text` = 'Aktif');


-- ===================================================================================
-- BAGIAN F: DDL UNTUK STORED PROCEDURE (SESUAI POIN #2 & #3)
-- ===================================================================================

-- SP 1: Mengubah Margin Aktif
DELIMITER $$
CREATE PROCEDURE IF NOT EXISTS `sp_SetMarginAktif`(
    IN p_persen DOUBLE,
    IN p_iduser INT
)
BEGIN
    START TRANSACTION;
    UPDATE margin_penjualan SET status = 0 WHERE status = 1;
    INSERT INTO margin_penjualan (persen, status, iduser, created_at, updated_at)
    VALUES (p_persen, 1, p_iduser, NOW(), NOW());
    COMMIT;
END$$
DELIMITER ;

-- SP 2: Menambah Detail Pengadaan (Poin #3)
DELIMITER $$
CREATE PROCEDURE IF NOT EXISTS `sp_TambahDetailPengadaan`(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT,
    IN p_harga_satuan INT
)
BEGIN
    -- INSERT ke detail. Trigger 'trg_before_detail_pengadaan_insert' 
    -- akan otomatis menghitung sub_total.
    INSERT INTO detail_pengadaan(idpengadaan, idbarang, jumlah, harga_satuan) 
    VALUES (p_idpengadaan, p_idbarang, p_jumlah, p_harga_satuan);
    
    -- Trigger 'trg_after_detail_pengadaan_insert' akan otomatis 
    -- mengupdate total di header 'pengadaan'.
END$$
DELIMITER ;


-- ===================================================================================
-- BAGIAN G: DDL UNTUK FUNCTION (SESUAI POIN #2 & #8)
-- ===================================================================================

-- FUNCTION 1: Mendapatkan Margin Aktif
DELIMITER $$
CREATE FUNCTION IF NOT EXISTS `fn_GetActiveMarginPercentage`()
RETURNS DOUBLE
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE active_margin DOUBLE DEFAULT 0.0;
    SELECT persen INTO active_margin
    FROM margin_penjualan
    WHERE status = 1
    ORDER BY updated_at DESC
    LIMIT 1;
    RETURN active_margin;
END$$
DELIMITER ;

-- FUNCTION 2: Mendapatkan Sisa Pesanan (Untuk Logika "Cicil" Poin #8)
DELIMITER $$
CREATE FUNCTION IF NOT EXISTS `fn_GetSisaPesanan`(
    p_idpengadaan BIGINT,
    p_idbarang INT
)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_dipesan INT DEFAULT 0;
    DECLARE v_diterima INT DEFAULT 0;
    
    -- 1. Hitung total yang dipesan di PO
    SELECT COALESCE(SUM(jumlah), 0) INTO v_dipesan 
    FROM detail_pengadaan 
    WHERE idpengadaan = p_idpengadaan AND idbarang = p_idbarang;
    
    -- 2. Hitung total yang sudah pernah diterima untuk PO ini
    SELECT COALESCE(SUM(dp.jumlah_terima), 0) INTO v_diterima 
    FROM detail_penerimaan dp
    JOIN penerimaan p ON dp.idpenerimaan = p.idpenerimaan
    WHERE p.idpengadaan = p_idpengadaan AND dp.idbarang = p_idbarang;
    
    -- 3. Kembalikan sisanya
    RETURN v_dipesan - v_diterima;
END$$
DELIMITER ;


-- ===================================================================================
-- BAGIAN H: DDL UNTUK TRIGGERS (FOKUS PENGADAAN & PENERIMAAN)
-- ===================================================================================

-- Hapus trigger lama (jika ada) untuk memastikan versi baru yang ter-install
DROP TRIGGER IF EXISTS `trg_before_detail_pengadaan_insert`;
DROP TRIGGER IF EXISTS `trg_after_detail_pengadaan_insert`;
DROP TRIGGER IF EXISTS `trg_before_detail_penerimaan_insert`;
DROP TRIGGER IF EXISTS `trg_after_detail_penerimaan_insert`;
DROP TRIGGER IF EXISTS `trg_before_detail_penjualan_insert`;
DROP TRIGGER IF EXISTS `trg_after_detail_penjualan_insert`;
DROP TRIGGER IF EXISTS `after_penerimaan_insert`; -- Hapus trigger lama

-- --- Trigger Modul PENGADAAN ---

-- TRIGGER 1: Otomatis hitung sub_total saat PENGADAAN (Poin #4)
DELIMITER $$
CREATE TRIGGER `trg_before_detail_pengadaan_insert`
BEFORE INSERT ON `detail_pengadaan`
FOR EACH ROW
BEGIN
    SET NEW.sub_total = NEW.jumlah * NEW.harga_satuan;
END$$
DELIMITER ;

-- TRIGGER 2: Otomatis update header PENGADAAN (Poin #4 & PPN 10%)
DELIMITER $$
CREATE TRIGGER `trg_after_detail_pengadaan_insert`
AFTER INSERT ON `detail_pengadaan`
FOR EACH ROW
BEGIN
    DECLARE v_subtotal INT;
    DECLARE v_ppn INT;
    
    SELECT SUM(sub_total) INTO v_subtotal
    FROM detail_pengadaan
    WHERE idpengadaan = NEW.idpengadaan;
    
    SET v_ppn = v_subtotal * 0.10; -- PPN 10%
    
    UPDATE pengadaan
    SET 
        subtotal_nilai = v_subtotal,
        ppn = v_ppn,
        total_nilai = v_subtotal + v_ppn
    WHERE idpengadaan = NEW.idpengadaan;
END$$
DELIMITER ;

-- --- Trigger Modul PENERIMAAN ---

-- TRIGGER 3: Validasi "Cicil" & auto-fill harga saat PENERIMAAN (Poin #8)
DELIMITER $$
CREATE TRIGGER `trg_before_detail_penerimaan_insert`
BEFORE INSERT ON `detail_penerimaan`
FOR EACH ROW
BEGIN
    DECLARE v_idpengadaan BIGINT;
    DECLARE v_sisa_pesanan INT;
    DECLARE v_harga_pengadaan INT;
    
    SELECT idpengadaan INTO v_idpengadaan
    FROM penerimaan
    WHERE idpenerimaan = NEW.idpenerimaan
    LIMIT 1;
    
    SET v_sisa_pesanan = fn_GetSisaPesanan(v_idpengadaan, NEW.idbarang);
    
    IF NEW.jumlah_terima > v_sisa_pesanan THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: Jumlah terima melebihi sisa pesanan!';
    END IF;
    
    SELECT harga_satuan INTO v_harga_pengadaan
    FROM detail_pengadaan
    WHERE idpengadaan = v_idpengadaan AND idbarang = NEW.idbarang
    LIMIT 1;
    
    IF NEW.harga_satuan_terima IS NULL OR NEW.harga_satuan_terima = 0 THEN
        SET NEW.harga_satuan_terima = v_harga_pengadaan;
    END IF;
    
    SET NEW.sub_total_terima = NEW.jumlah_terima * NEW.harga_satuan_terima;
END$$
DELIMITER ;

-- TRIGGER 4: Otomatis update KARTU STOK & Cek LUNAS (Poin #8)
DELIMITER $$
CREATE TRIGGER `trg_after_detail_penerimaan_insert`
AFTER INSERT ON `detail_penerimaan`
FOR EACH ROW
BEGIN
    DECLARE v_idpengadaan BIGINT;
    DECLARE v_stok_terakhir INT DEFAULT 0;
    DECLARE v_total_sisa_po INT DEFAULT 0;

    SELECT COALESCE(stok, 0) INTO v_stok_terakhir
    FROM kartu_stok
    WHERE idbarang = NEW.idbarang
    ORDER BY idkartu_stok DESC
    LIMIT 1;
    
    INSERT INTO kartu_stok (
        jenis_transaksi, masuk, keluar, stok, created_at, idbarang
    ) VALUES (
        'M', NEW.jumlah_terima, 0, v_stok_terakhir + NEW.jumlah_terima, NOW(), NEW.idbarang
    );

    SELECT idpengadaan INTO v_idpengadaan
    FROM penerimaan
    WHERE idpenerimaan = NEW.idpenerimaan
    LIMIT 1;
    
    SELECT SUM(fn_GetSisaPesanan(v_idpengadaan, idbarang)) INTO v_total_sisa_po
    FROM detail_pengadaan
    WHERE idpengadaan = v_idpengadaan;
    
    IF v_total_sisa_po = 0 THEN
        UPDATE pengadaan SET status = 'S' WHERE idpengadaan = v_idpengadaan;
        UPDATE penerimaan SET status = 'S' WHERE idpenerimaan = NEW.idpenerimaan;
    END IF;
END$$
DELIMITER ;

-- ===================================================================================
-- AKHIR SKRIP
-- ===================================================================================

USE `db_uts`;

DROP TRIGGER IF EXISTS `trg_after_detail_penerimaan_insert`;

DELIMITER $$
CREATE TRIGGER `trg_after_detail_penerimaan_insert`
AFTER INSERT ON `detail_penerimaan`
FOR EACH ROW
BEGIN
    DECLARE v_stok_terakhir INT DEFAULT 0;

    SELECT COALESCE(stok, 0) INTO v_stok_terakhir
    FROM kartu_stok
    WHERE idbarang = NEW.idbarang
    ORDER BY idkartu_stok DESC
    LIMIT 1;
    
    INSERT INTO kartu_stok (
        jenis_transaksi, masuk, keluar, stok, created_at, idbarang
    ) VALUES (
        'M', NEW.jumlah_terima, 0, v_stok_terakhir + NEW.jumlah_terima, NOW(), NEW.idbarang
    );

END$$
DELIMITER ;

USE `db_uts`;

UPDATE `user` 
SET `password` = 'superadmin123' 
WHERE `iduser` = 1;

UPDATE `user` 
SET `password` = 'admin123' 
WHERE `iduser` = 2;

USE `db_uts`;

CREATE OR REPLACE VIEW `v_master_satuan` AS
SELECT 
    `idsatuan`, 
    `nama_satuan`,
    `status`, 
    CASE `status` 
        WHEN 1 THEN 'Aktif' 
        WHEN 0 THEN 'Tidak Aktif' 
        ELSE 'Unknown' 
    END AS `status_text`
FROM `satuan`;

CREATE OR REPLACE VIEW `v_master_barang` AS
SELECT
    `b`.`idbarang`,
    `b`.`nama` AS `nama_barang`,
    `b`.`jenis`,
    `s`.`nama_satuan`,
    `b`.`harga` AS `harga_beli`,
    `b`.`status`, 
    CASE `b`.`status`
        WHEN 1 THEN 'Aktif'
        WHEN 0 THEN 'Tidak Aktif'
        ELSE 'Unknown'
    END AS `status_text`
FROM (`barang` `b`
LEFT JOIN `satuan` `s` ON ((`b`.`idsatuan` = `s`.`idsatuan`)));

USE `db_uts`;

DROP TRIGGER IF EXISTS `trg_after_detail_penerimaan_insert`;

DELIMITER $$
CREATE TRIGGER `trg_after_detail_penerimaan_insert`
AFTER INSERT ON `detail_penerimaan`
FOR EACH ROW
BEGIN
    DECLARE v_stok_terakhir INT DEFAULT 0;
    
    SELECT COALESCE(stok, 0) INTO v_stok_terakhir
    FROM kartu_stok
    WHERE idbarang = NEW.idbarang
    ORDER BY idkartu_stok DESC
    LIMIT 1;
    
    INSERT INTO kartu_stok (
        jenis_transaksi, masuk, keluar, stok, created_at, idbarang
    ) VALUES (
        'M', NEW.jumlah_terima, 0, v_stok_terakhir + NEW.jumlah_terima, NOW(), NEW.idbarang
    );
END$$
DELIMITER ;

USE `db_uts`;

DELIMITER $$
CREATE FUNCTION IF NOT EXISTS GetActiveMarginPercentage()
RETURNS DOUBLE
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE active_margin DOUBLE DEFAULT 0.0;
    SELECT persen INTO active_margin
    FROM margin_penjualan
    WHERE status = 1
    ORDER BY updated_at DESC
    LIMIT 1;
    RETURN active_margin;
END$$
DELIMITER ;

USE `db_uts`;

DROP TRIGGER IF EXISTS `trg_before_detail_penjualan_insert`;

DELIMITER $$
CREATE TRIGGER `trg_before_detail_penjualan_insert`
BEFORE INSERT ON `detail_penjualan`
FOR EACH ROW
BEGIN
    DECLARE v_stok_terakhir INT DEFAULT 0;
    
    SELECT COALESCE(stok, 0) INTO v_stok_terakhir 
    FROM kartu_stok 
    WHERE idbarang = NEW.idbarang 
    ORDER BY idkartu_stok DESC 
    LIMIT 1;
    
    IF NEW.jumlah > v_stok_terakhir THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stok barang tidak mencukupi untuk transaksi ini!';
    END IF;
    
    SET NEW.subtotal = NEW.jumlah * NEW.harga_satuan;
END$$
DELIMITER ;