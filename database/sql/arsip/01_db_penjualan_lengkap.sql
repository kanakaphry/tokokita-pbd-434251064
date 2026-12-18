-- db_penjualan: skema + view + function + trigger + SP (versi bersih)
CREATE DATABASE IF NOT EXISTS db_penjualan;
USE db_penjualan;



CREATE TABLE `role` (
  `idrole`    INT NOT NULL AUTO_INCREMENT,
  `nama_role` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`idrole`)
);

CREATE TABLE `user` (
  `iduser`   INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(45)  NOT NULL,
  `password` VARCHAR(100) NOT NULL,
  `idrole`   INT NOT NULL,
  PRIMARY KEY (`iduser`),
  KEY `fk_user_role_idx` (`idrole`),
  CONSTRAINT `fk_user_role` FOREIGN KEY (`idrole`) REFERENCES `role` (`idrole`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `satuan` (
  `idsatuan`    INT NOT NULL AUTO_INCREMENT,
  `nama_satuan` VARCHAR(45) NOT NULL,
  `status`      TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`idsatuan`)
);

CREATE TABLE `vendor` (
  `idvendor`    INT NOT NULL AUTO_INCREMENT,
  `nama_vendor` VARCHAR(100) NOT NULL,
  `badan_hukum` CHAR(1) NULL,
  `status`      CHAR(1) NOT NULL DEFAULT 'A',
  PRIMARY KEY (`idvendor`)
);

CREATE TABLE `barang` (
  `idbarang` INT NOT NULL AUTO_INCREMENT,
  `jenis`    CHAR(1) NULL,
  `nama`     VARCHAR(45) NOT NULL,
  `idsatuan` INT NOT NULL,
  `status`   TINYINT NOT NULL DEFAULT 1,
  `harga`    INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`idbarang`),
  KEY `fk_barang_satuan_idx` (`idsatuan`),
  CONSTRAINT `fk_barang_satuan` FOREIGN KEY (`idsatuan`) REFERENCES `satuan` (`idsatuan`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `margin_penjualan` (
  `idmargin_penjualan` INT NOT NULL AUTO_INCREMENT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `persen`     DOUBLE NOT NULL,
  `status`     TINYINT NOT NULL DEFAULT 1,
  `iduser`     INT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`idmargin_penjualan`),
  KEY `fk_margin_user_idx` (`iduser`),
  CONSTRAINT `fk_margin_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `pengadaan` (
  `idpengadaan`     BIGINT NOT NULL AUTO_INCREMENT,
  `timestamp`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_iduser`     INT NOT NULL,
  `status`          CHAR(1) NOT NULL DEFAULT 'P',
  `vendor_idvendor` INT NOT NULL,
  `subtotal_nilai`  INT NOT NULL DEFAULT 0,
  `ppn`             INT NOT NULL DEFAULT 0,
  `total_nilai`     INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`idpengadaan`),
  KEY `fk_pengadaan_user_idx` (`user_iduser`),
  KEY `fk_pengadaan_vendor_idx` (`vendor_idvendor`),
  CONSTRAINT `fk_pengadaan_user` FOREIGN KEY (`user_iduser`) REFERENCES `user` (`iduser`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengadaan_vendor` FOREIGN KEY (`vendor_idvendor`) REFERENCES `vendor` (`idvendor`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `detail_pengadaan` (
  `iddetail_pengadaan` BIGINT NOT NULL AUTO_INCREMENT,
  `harga_satuan` INT NOT NULL,
  `jumlah`       INT NOT NULL,
  `sub_total`    INT NOT NULL,
  `idbarang`     INT NOT NULL,
  `idpengadaan`  BIGINT NOT NULL,  -- BIGINT agar cocok dengan pengadaan.idpengadaan
  PRIMARY KEY (`iddetail_pengadaan`),
  KEY `fk_detail_pengadaan_barang_idx` (`idbarang`),
  KEY `fk_detail_pengadaan_pengadaan_idx` (`idpengadaan`),
  CONSTRAINT `fk_detail_pengadaan_barang` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_pengadaan_pengadaan` FOREIGN KEY (`idpengadaan`) REFERENCES `pengadaan` (`idpengadaan`)
    ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE `penerimaan` (
  `idpenerimaan` BIGINT NOT NULL AUTO_INCREMENT,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status`       CHAR(1) NOT NULL DEFAULT 'P',
  `idpengadaan`  BIGINT NOT NULL,
  `iduser`       INT NOT NULL,
  PRIMARY KEY (`idpenerimaan`),
  KEY `fk_penerimaan_pengadaan_idx` (`idpengadaan`),
  KEY `fk_penerimaan_user_idx` (`iduser`),
  CONSTRAINT `fk_penerimaan_pengadaan` FOREIGN KEY (`idpengadaan`) REFERENCES `pengadaan` (`idpengadaan`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_penerimaan_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `detail_penerimaan` (
  `iddetail_penerimaan` BIGINT NOT NULL AUTO_INCREMENT,
  `idpenerimaan`        BIGINT NOT NULL,
  `barang_idbarang`     INT NOT NULL,
  `jumlah_terima`       INT NOT NULL,
  `harga_satuan_terima` INT NOT NULL,
  `sub_total_terima`    INT NOT NULL,
  PRIMARY KEY (`iddetail_penerimaan`),
  KEY `fk_detail_penerimaan_penerimaan_idx` (`idpenerimaan`),
  KEY `fk_detail_penerimaan_barang_idx` (`barang_idbarang`),
  CONSTRAINT `fk_detail_penerimaan_penerimaan` FOREIGN KEY (`idpenerimaan`) REFERENCES `penerimaan` (`idpenerimaan`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_penerimaan_barang` FOREIGN KEY (`barang_idbarang`) REFERENCES `barang` (`idbarang`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `retur` (
  `idretur`      BIGINT NOT NULL AUTO_INCREMENT,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `idpenerimaan` BIGINT NOT NULL,
  `iduser`       INT NOT NULL,
  PRIMARY KEY (`idretur`),
  KEY `fk_retur_penerimaan_idx` (`idpenerimaan`),
  KEY `fk_retur_user_idx` (`iduser`),
  CONSTRAINT `fk_retur_penerimaan` FOREIGN KEY (`idpenerimaan`) REFERENCES `penerimaan` (`idpenerimaan`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `detail_retur` (
  `iddetail_retur`      INT NOT NULL AUTO_INCREMENT,
  `jumlah`              INT NOT NULL,
  `alasan`              VARCHAR(200) NULL,
  `idretur`             BIGINT NOT NULL,
  `iddetail_penerimaan` BIGINT NOT NULL,
  PRIMARY KEY (`iddetail_retur`),
  KEY `fk_detail_retur_retur_idx` (`idretur`),
  KEY `fk_detail_retur_detail_penerimaan_idx` (`iddetail_penerimaan`),
  CONSTRAINT `fk_detail_retur_retur` FOREIGN KEY (`idretur`) REFERENCES `retur` (`idretur`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_retur_detail_penerimaan` FOREIGN KEY (`iddetail_penerimaan`) REFERENCES `detail_penerimaan` (`iddetail_penerimaan`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `penjualan` (
  `idpenjualan`        INT NOT NULL AUTO_INCREMENT,
  `created_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `subtotal_nilai`     INT NOT NULL DEFAULT 0,
  `ppn`                INT NOT NULL DEFAULT 0,
  `total_nilai`        INT NOT NULL DEFAULT 0,
  `iduser`             INT NOT NULL,
  `idmargin_penjualan` INT NOT NULL,
  PRIMARY KEY (`idpenjualan`),
  KEY `fk_penjualan_user_idx` (`iduser`),
  KEY `fk_penjualan_margin_idx` (`idmargin_penjualan`),
  CONSTRAINT `fk_penjualan_user` FOREIGN KEY (`iduser`) REFERENCES `user` (`iduser`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_penjualan_margin` FOREIGN KEY (`idmargin_penjualan`) REFERENCES `margin_penjualan` (`idmargin_penjualan`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `detail_penjualan` (
  `iddetail_penjualan`    BIGINT NOT NULL AUTO_INCREMENT,
  `harga_satuan`          INT NOT NULL,
  `jumlah`                INT NOT NULL,
  `subtotal`              INT NOT NULL,
  `penjualan_idpenjualan` INT NOT NULL,
  `idbarang`              INT NOT NULL,
  PRIMARY KEY (`iddetail_penjualan`),
  KEY `fk_detail_penjualan_penjualan_idx` (`penjualan_idpenjualan`),
  KEY `fk_detail_penjualan_barang_idx` (`idbarang`),
  CONSTRAINT `fk_detail_penjualan_penjualan` FOREIGN KEY (`penjualan_idpenjualan`) REFERENCES `penjualan` (`idpenjualan`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_penjualan_barang` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE `kartu_stok` (
  `idkartu_stok`    BIGINT NOT NULL AUTO_INCREMENT,
  `jenis_transaksi` CHAR(1) NOT NULL,
  `masuk`           INT NOT NULL DEFAULT 0,
  `keluar`          INT NOT NULL DEFAULT 0,
  `stock`           INT NOT NULL DEFAULT 0,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `idtransaksi`     INT NOT NULL,
  `idbarang`        INT NOT NULL,
  PRIMARY KEY (`idkartu_stok`),
  KEY `fk_kartu_stok_barang_idx` (`idbarang`),
  CONSTRAINT `fk_kartu_stok_barang` FOREIGN KEY (`idbarang`) REFERENCES `barang` (`idbarang`)
    ON DELETE RESTRICT ON UPDATE CASCADE
);

USE db_penjualan;

CREATE VIEW v_role (id_role, nama_role)
AS
SELECT idrole, nama_role
FROM   role;

CREATE VIEW v_user (id_user, username, role)
AS
SELECT u.iduser, u.username, r.nama_role
FROM   user u
JOIN   role r ON r.idrole = u.idrole;

CREATE VIEW v_satuan (id_satuan, nama_satuan, status)
AS
SELECT idsatuan, nama_satuan, status
FROM   satuan;

CREATE VIEW v_vendor (id_vendor, nama_vendor, badan_hukum, status)
AS
SELECT idvendor, nama_vendor,
       CASE badan_hukum WHEN 'Y' THEN 'Ya' WHEN 'N' THEN 'Bukan' ELSE '-' END, status
FROM   vendor;

CREATE VIEW v_barang (id_barang, nama_barang, jenis, satuan, harga, status)
AS
SELECT b.idbarang, b.nama, b.jenis, s.nama_satuan, b.harga, b.status
FROM   barang b
JOIN   satuan s ON s.idsatuan = b.idsatuan;

CREATE VIEW v_margin_penjualan (id_margin, persen, status, dibuat_oleh, dibuat_pada, diubah_pada)
AS
SELECT m.idmargin_penjualan, m.persen, m.status, u.username, m.created_at, m.updated_at
FROM   margin_penjualan m
JOIN   user u ON u.iduser = m.iduser;

Create view v_barang_satuan AS
select b.idbarang, b.nama, s.nama_satuan
from barang b
Join satuan s ON b.idsatuan = s.idsatuan; 


USE db_penjualan;
-- FUNCTION
DELIMITER $$
-- Menghitung diskon => total * persen / 100
CREATE FUNCTION fn_hitung_diskon (p_total INT, p_persen DOUBLE)
RETURNS INT
DETERMINISTIC
BEGIN
    RETURN ROUND(p_total * p_persen / 100);
END $$
 
-- Menghitung total jumlah satu barang yang sudah terjual
CREATE FUNCTION fn_total_terjual (p_idbarang INT)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_total INT;
    SET v_total = IFNULL(
        (SELECT SUM(jumlah) FROM detail_penjualan WHERE idbarang = p_idbarang), 0);
    RETURN v_total;
END $$
DELIMITER ;
 
-- TRIGGER 
-- Tabel log
CREATE TABLE log_harga_barang (
    idlog INT NOT NULL AUTO_INCREMENT,
    idbarang INT NOT NULL,
    harga_lama INT NOT NULL,
    harga_baru INT NOT NULL,
    waktu DATETIME NOT NULL,
    oleh VARCHAR(50) NOT NULL,
    PRIMARY KEY (idlog)
);
 
DELIMITER $$
 
-- catat riwayat jika harga barang berubah
CREATE TRIGGER trg_barang_au_log_harga
AFTER UPDATE ON barang
FOR EACH ROW
BEGIN
    IF OLD.harga <> NEW.harga THEN
        INSERT INTO log_harga_barang (idbarang, harga_lama, harga_baru, waktu, oleh)
        VALUES (OLD.idbarang, OLD.harga, NEW.harga, NOW(), USER());
    END IF;
END $$
 
-- persen harus 0 sampai 100 pada margin penjualan
CREATE TRIGGER trg_margin_bi_validasi
BEFORE INSERT ON margin_penjualan
FOR EACH ROW
BEGIN
    IF NEW.persen < 0 OR NEW.persen > 100 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Persen margin harus antara 0 sampai 100';
    END IF;
END $$
 
DELIMITER ;
 
-- SP
DELIMITER $$
-- Tambah barang baru
CREATE PROCEDURE sp_tambah_barang (
    IN  p_nama VARCHAR(45),
    IN  p_jenis CHAR(1),
    IN  p_idsatuan INT,
    IN  p_harga INT,
    OUT p_idbaru INT
)
BEGIN
    INSERT INTO barang (jenis, nama, idsatuan, harga)
    VALUES (p_jenis, p_nama, p_idsatuan, p_harga);
    SET p_idbaru = LAST_INSERT_ID();
END $$
 
-- Ubah harga barang
CREATE PROCEDURE sp_update_harga_barang (
    IN p_idbarang   INT,
    IN p_harga_baru INT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM barang WHERE idbarang = p_idbarang) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Barang tidak ditemukan';
    END IF;
    UPDATE barang SET harga = p_harga_baru WHERE idbarang = p_idbarang;
END $$
DELIMITER ;
 
