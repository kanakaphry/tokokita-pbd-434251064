DROP DATABASE IF EXISTS db_penjualan;
CREATE DATABASE db_penjualan;
USE db_penjualan;

CREATE TABLE role (
  idrole INT NOT NULL AUTO_INCREMENT,
  nama_role VARCHAR(100) NOT NULL,
  status TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idrole),
  UNIQUE KEY uq_role_nama (nama_role),
  CONSTRAINT chk_role_status CHECK (status IN (0, 1))
);

CREATE TABLE user (
  iduser INT NOT NULL AUTO_INCREMENT,
  username VARCHAR(45) NOT NULL,
  password VARCHAR(100) NOT NULL,
  idrole INT NOT NULL,
  status TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (iduser),
  UNIQUE KEY uq_user_username (username),
  KEY idx_user_role (idrole),
  CONSTRAINT fk_user_role FOREIGN KEY (idrole) REFERENCES role (idrole)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_user_status CHECK (status IN (0, 1))
);

CREATE TABLE satuan (
  idsatuan INT NOT NULL AUTO_INCREMENT,
  nama_satuan VARCHAR(45) NOT NULL,
  status TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (idsatuan),
  UNIQUE KEY uq_satuan_nama (nama_satuan),
  CONSTRAINT chk_satuan_status CHECK (status IN (0, 1))
) ;

CREATE TABLE vendor (
  idvendor INT NOT NULL AUTO_INCREMENT,
  nama_vendor VARCHAR(100) NOT NULL,
  badan_hukum CHAR(1) NULL,
  status CHAR(1) NOT NULL DEFAULT 'A',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (idvendor),
  UNIQUE KEY uq_vendor_nama (nama_vendor),
  CONSTRAINT chk_vendor_badan_hukum CHECK (badan_hukum IS NULL OR badan_hukum IN ('Y', 'N')),
  CONSTRAINT chk_vendor_status CHECK (status IN ('A', 'N'))
) ;

CREATE TABLE barang (
  idbarang INT NOT NULL AUTO_INCREMENT,
  jenis CHAR(1) NULL,
  nama VARCHAR(45) NOT NULL,
  idsatuan INT NOT NULL,
  status TINYINT NOT NULL DEFAULT 1,
  harga BIGINT NOT NULL DEFAULT 0 COMMENT 'harga pokok / harga beli terakhir',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (idbarang),
  UNIQUE KEY uq_barang_nama (nama),
  KEY idx_barang_satuan (idsatuan),
  CONSTRAINT fk_barang_satuan FOREIGN KEY (idsatuan) REFERENCES satuan (idsatuan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_barang_status CHECK (status IN (0, 1)),
  CONSTRAINT chk_barang_harga CHECK (harga >= 0)
) ;

CREATE TABLE margin_penjualan (
  idmargin_penjualan INT NOT NULL AUTO_INCREMENT,
  persen DECIMAL(5,2) NOT NULL,
  status TINYINT NOT NULL DEFAULT 1,
  iduser INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (idmargin_penjualan),
  UNIQUE KEY uq_margin_persen (persen),
  KEY idx_margin_user (iduser),
  CONSTRAINT fk_margin_user FOREIGN KEY (iduser) REFERENCES user (iduser)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_margin_persen CHECK (persen >= 0 AND persen <= 100),
  CONSTRAINT chk_margin_status CHECK (status IN (0, 1))
) ;

CREATE TABLE pengadaan (
  idpengadaan BIGINT NOT NULL AUTO_INCREMENT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  user_iduser INT NOT NULL,
  vendor_idvendor INT NOT NULL,
  status CHAR(1) NOT NULL DEFAULT 'P' COMMENT 'P=pending, S=selesai, B=batal',
  ppn_persen DECIMAL(5,2) NOT NULL DEFAULT 11.00,
  subtotal_nilai BIGINT NOT NULL DEFAULT 0,
  ppn BIGINT NOT NULL DEFAULT 0,
  total_nilai BIGINT NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NULL,
  PRIMARY KEY (idpengadaan),
  KEY idx_pengadaan_user (user_iduser),
  KEY idx_pengadaan_vendor (vendor_idvendor),
  KEY idx_pengadaan_status (status),
  KEY idx_pengadaan_tanggal (created_at),
  CONSTRAINT fk_pengadaan_user FOREIGN KEY (user_iduser) REFERENCES user (iduser)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_pengadaan_vendor FOREIGN KEY (vendor_idvendor) REFERENCES vendor (idvendor)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_pengadaan_status CHECK (status IN ('P', 'S', 'B')),
  CONSTRAINT chk_pengadaan_ppn CHECK (ppn_persen >= 0 AND ppn_persen <= 100),
  CONSTRAINT chk_pengadaan_nilai CHECK (subtotal_nilai >= 0 AND ppn >= 0 AND total_nilai >= 0)
) ;

CREATE TABLE detail_pengadaan (
  iddetail_pengadaan BIGINT NOT NULL AUTO_INCREMENT,
  idpengadaan BIGINT NOT NULL,
  idbarang INT NOT NULL,
  harga_satuan BIGINT NOT NULL,
  jumlah INT NOT NULL,
  sub_total BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (iddetail_pengadaan),
  UNIQUE KEY uq_detail_pengadaan_barang (idpengadaan, idbarang),
  KEY idx_detail_pengadaan_barang (idbarang),
  CONSTRAINT fk_detail_pengadaan_pengadaan FOREIGN KEY (idpengadaan) REFERENCES pengadaan (idpengadaan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_detail_pengadaan_barang FOREIGN KEY (idbarang) REFERENCES barang (idbarang)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_detail_pengadaan CHECK (harga_satuan >= 0 AND jumlah > 0 AND sub_total >= 0)
) ;

CREATE TABLE penerimaan (
  idpenerimaan BIGINT NOT NULL AUTO_INCREMENT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  idpengadaan BIGINT NOT NULL,
  iduser INT NOT NULL,
  status CHAR(1) NOT NULL DEFAULT 'P' COMMENT 'P=proses, S=selesai, B=batal',
  subtotal_nilai BIGINT NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NULL,
  PRIMARY KEY (idpenerimaan),
  KEY idx_penerimaan_pengadaan (idpengadaan),
  KEY idx_penerimaan_user (iduser),
  KEY idx_penerimaan_tanggal (created_at),
  CONSTRAINT fk_penerimaan_pengadaan FOREIGN KEY (idpengadaan) REFERENCES pengadaan (idpengadaan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_penerimaan_user FOREIGN KEY (iduser) REFERENCES user (iduser)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_penerimaan_status CHECK (status IN ('P', 'S', 'B')),
  CONSTRAINT chk_penerimaan_nilai CHECK (subtotal_nilai >= 0)
) ;

CREATE TABLE detail_penerimaan (
  iddetail_penerimaan BIGINT NOT NULL AUTO_INCREMENT,
  idpenerimaan BIGINT NOT NULL,
  idbarang INT NOT NULL,
  jumlah_terima INT NOT NULL,
  harga_satuan_terima BIGINT NOT NULL,
  sub_total_terima BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (iddetail_penerimaan),
  UNIQUE KEY uq_detail_penerimaan_barang (idpenerimaan, idbarang),
  KEY idx_detail_penerimaan_barang (idbarang),
  CONSTRAINT fk_detail_penerimaan_penerimaan FOREIGN KEY (idpenerimaan) REFERENCES penerimaan (idpenerimaan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_detail_penerimaan_barang FOREIGN KEY (idbarang) REFERENCES barang (idbarang)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_detail_penerimaan CHECK (jumlah_terima > 0 AND harga_satuan_terima >= 0 AND sub_total_terima >= 0)
) ;

CREATE TABLE `retur` (
  idretur BIGINT NOT NULL AUTO_INCREMENT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  idpenerimaan BIGINT NOT NULL,
  iduser INT NOT NULL,
  status CHAR(1) NOT NULL DEFAULT 'P' COMMENT 'P=proses, S=selesai, B=batal',
  total_nilai BIGINT NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NULL,
  PRIMARY KEY (idretur),
  KEY idx_retur_penerimaan (idpenerimaan),
  KEY idx_retur_user (iduser),
  KEY idx_retur_tanggal (created_at),
  CONSTRAINT fk_retur_penerimaan FOREIGN KEY (idpenerimaan) REFERENCES penerimaan (idpenerimaan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_retur_user FOREIGN KEY (iduser) REFERENCES user (iduser)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_retur_status CHECK (status IN ('P', 'S', 'B')),
  CONSTRAINT chk_retur_nilai CHECK (total_nilai >= 0)
) ;

CREATE TABLE detail_retur (
  iddetail_retur BIGINT NOT NULL AUTO_INCREMENT,
  idretur BIGINT NOT NULL,
  iddetail_penerimaan BIGINT NOT NULL,
  jumlah INT NOT NULL,
  harga_satuan BIGINT NOT NULL DEFAULT 0,
  sub_total BIGINT NOT NULL DEFAULT 0,
  alasan VARCHAR(200) NULL,
  PRIMARY KEY (iddetail_retur),
  UNIQUE KEY uq_detail_retur_baris (idretur, iddetail_penerimaan),
  KEY idx_detail_retur_penerimaan (iddetail_penerimaan),
  CONSTRAINT fk_detail_retur_retur FOREIGN KEY (idretur) REFERENCES `retur` (idretur)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_detail_retur_detail_penerimaan FOREIGN KEY (iddetail_penerimaan) REFERENCES detail_penerimaan (iddetail_penerimaan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_detail_retur CHECK (jumlah > 0 AND harga_satuan >= 0 AND sub_total >= 0)
) ;

CREATE TABLE penjualan (
  idpenjualan BIGINT NOT NULL AUTO_INCREMENT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  iduser INT NOT NULL,
  idmargin_penjualan INT NOT NULL,
  margin_persen DECIMAL(5,2) NOT NULL COMMENT 'snapshot margin saat transaksi',
  status CHAR(1) NOT NULL DEFAULT 'P' COMMENT 'P=proses, S=selesai, B=batal',
  ppn_persen DECIMAL(5,2) NOT NULL DEFAULT 11.00,
  diskon_persen DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  subtotal_nilai BIGINT NOT NULL DEFAULT 0,
  diskon_nilai BIGINT NOT NULL DEFAULT 0,
  ppn BIGINT NOT NULL DEFAULT 0,
  total_nilai BIGINT NOT NULL DEFAULT 0,
  metode_bayar VARCHAR(20) NOT NULL DEFAULT 'Tunai',
  jumlah_bayar BIGINT NOT NULL DEFAULT 0,
  kembalian BIGINT NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NULL,
  PRIMARY KEY (idpenjualan),
  KEY idx_penjualan_user (iduser),
  KEY idx_penjualan_margin (idmargin_penjualan),
  KEY idx_penjualan_status (status),
  KEY idx_penjualan_tanggal (created_at),
  CONSTRAINT fk_penjualan_user FOREIGN KEY (iduser) REFERENCES user (iduser)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_penjualan_margin FOREIGN KEY (idmargin_penjualan) REFERENCES margin_penjualan (idmargin_penjualan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_penjualan_status CHECK (status IN ('P', 'S', 'B')),
  CONSTRAINT chk_penjualan_persen CHECK (margin_persen >= 0 AND margin_persen <= 100 AND ppn_persen >= 0 AND ppn_persen <= 100 AND diskon_persen >= 0 AND diskon_persen <= 100),
  CONSTRAINT chk_penjualan_nilai CHECK (subtotal_nilai >= 0 AND diskon_nilai >= 0 AND ppn >= 0 AND total_nilai >= 0 AND jumlah_bayar >= 0 AND kembalian >= 0),
  CONSTRAINT chk_penjualan_metode CHECK (metode_bayar IN ('Tunai', 'Transfer', 'Kartu'))
) ;

CREATE TABLE detail_penjualan (
  iddetail_penjualan BIGINT NOT NULL AUTO_INCREMENT,
  penjualan_idpenjualan BIGINT NOT NULL,
  idbarang INT NOT NULL,
  jumlah INT NOT NULL,
  harga_pokok BIGINT NOT NULL COMMENT 'snapshot harga pokok saat jual',
  harga_satuan BIGINT NOT NULL COMMENT 'harga jual setelah margin',
  subtotal BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (iddetail_penjualan),
  UNIQUE KEY uq_detail_penjualan_barang (penjualan_idpenjualan, idbarang),
  KEY idx_detail_penjualan_barang (idbarang),
  CONSTRAINT fk_detail_penjualan_penjualan FOREIGN KEY (penjualan_idpenjualan) REFERENCES penjualan (idpenjualan)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_detail_penjualan_barang FOREIGN KEY (idbarang) REFERENCES barang (idbarang)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_detail_penjualan CHECK (jumlah > 0 AND harga_pokok >= 0 AND harga_satuan >= 0 AND subtotal >= 0)
) ;

CREATE TABLE kartu_stok (
  idkartu_stok BIGINT NOT NULL AUTO_INCREMENT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  idbarang INT NOT NULL,
  jenis_transaksi CHAR(1) NOT NULL COMMENT 'M=masuk, J=jual, R=retur, K=koreksi',
  masuk INT NOT NULL DEFAULT 0,
  keluar INT NOT NULL DEFAULT 0,
  stock BIGINT NOT NULL DEFAULT 0,
  idtransaksi BIGINT NOT NULL,
  keterangan VARCHAR(200) NULL,
  PRIMARY KEY (idkartu_stok),
  UNIQUE KEY uq_kartu_stok_sumber (jenis_transaksi, idtransaksi, idbarang),
  KEY idx_kartu_stok_barang (idbarang, idkartu_stok),
  KEY idx_kartu_stok_tanggal (created_at),
  CONSTRAINT fk_kartu_stok_barang FOREIGN KEY (idbarang) REFERENCES barang (idbarang)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_kartu_stok_jenis CHECK (jenis_transaksi IN ('M', 'J', 'R', 'K')),
  CONSTRAINT chk_kartu_stok_jumlah CHECK (masuk >= 0 AND keluar >= 0 AND stock >= 0 AND (masuk > 0 OR keluar > 0))
) ;

CREATE TABLE log_harga_barang (
  idlog BIGINT NOT NULL AUTO_INCREMENT,
  idbarang INT NOT NULL,
  harga_lama BIGINT NOT NULL,
  harga_baru BIGINT NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  oleh VARCHAR(100) NOT NULL,
  sumber VARCHAR(20) NOT NULL DEFAULT 'manual',
  PRIMARY KEY (idlog),
  KEY idx_log_harga_barang (idbarang, waktu),
  CONSTRAINT fk_log_harga_barang FOREIGN KEY (idbarang) REFERENCES barang (idbarang)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_log_harga CHECK (harga_lama >= 0 AND harga_baru >= 0),
  CONSTRAINT chk_log_sumber CHECK (sumber IN ('manual', 'penerimaan'))
) ;

-- =====================================================================
-- 2. FUNCTION
-- =====================================================================

DROP FUNCTION IF EXISTS fn_hitung_diskon;
DELIMITER $$
CREATE FUNCTION fn_hitung_diskon (p_total BIGINT, p_persen DECIMAL(5,2))
RETURNS BIGINT
DETERMINISTIC
BEGIN
  IF p_total < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Total diskon tidak boleh negatif';
  END IF;
  IF p_persen < 0 OR p_persen > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Persen diskon harus antara 0 sampai 100';
  END IF;
  RETURN ROUND(p_total * p_persen / 100);
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS fn_harga_jual;
DELIMITER $$
CREATE FUNCTION fn_harga_jual (p_harga_pokok BIGINT, p_margin_persen DECIMAL(5,2))
RETURNS BIGINT
DETERMINISTIC
BEGIN
  IF p_harga_pokok < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga pokok tidak boleh negatif';
  END IF;
  IF p_margin_persen < 0 OR p_margin_persen > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Margin harus antara 0 sampai 100';
  END IF;
  RETURN ROUND(p_harga_pokok * (1 + p_margin_persen / 100));
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS fn_stok_barang;
DELIMITER $$
CREATE FUNCTION fn_stok_barang (p_idbarang INT)
RETURNS BIGINT
READS SQL DATA
BEGIN
  DECLARE v_stok BIGINT;
  SELECT COALESCE(SUM(masuk) - SUM(keluar), 0)
    INTO v_stok
    FROM kartu_stok
   WHERE idbarang = p_idbarang;
  RETURN v_stok;
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS fn_total_terjual;
DELIMITER $$
CREATE FUNCTION fn_total_terjual (p_idbarang INT)
RETURNS BIGINT
READS SQL DATA
BEGIN
  DECLARE v_total BIGINT;
  SELECT COALESCE(SUM(dp.jumlah), 0)
    INTO v_total
    FROM detail_penjualan dp
    JOIN penjualan p ON p.idpenjualan = dp.penjualan_idpenjualan
   WHERE dp.idbarang = p_idbarang
     AND p.status = 'S';
  RETURN v_total;
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS fn_total_diterima;
DELIMITER $$
CREATE FUNCTION fn_total_diterima (p_idbarang INT)
RETURNS BIGINT
READS SQL DATA
BEGIN
  DECLARE v_total BIGINT;
  SELECT COALESCE(SUM(dp.jumlah_terima), 0)
    INTO v_total
    FROM detail_penerimaan dp
    JOIN penerimaan p ON p.idpenerimaan = dp.idpenerimaan
   WHERE dp.idbarang = p_idbarang
     AND p.status <> 'B';
  RETURN v_total;
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS fn_total_retur;
DELIMITER $$
CREATE FUNCTION fn_total_retur (p_idbarang INT)
RETURNS BIGINT
READS SQL DATA
BEGIN
  DECLARE v_total BIGINT;
  SELECT COALESCE(SUM(dr.jumlah), 0)
    INTO v_total
    FROM detail_retur dr
    JOIN `retur` r ON r.idretur = dr.idretur
    JOIN detail_penerimaan dp ON dp.iddetail_penerimaan = dr.iddetail_penerimaan
   WHERE dp.idbarang = p_idbarang
     AND r.status = 'S';
  RETURN v_total;
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS fn_sisa_pengadaan;
DELIMITER $$
CREATE FUNCTION fn_sisa_pengadaan (p_idpengadaan BIGINT, p_idbarang INT)
RETURNS BIGINT
READS SQL DATA
BEGIN
  DECLARE v_pesan BIGINT DEFAULT 0;
  DECLARE v_terima BIGINT DEFAULT 0;
  SELECT COALESCE(SUM(jumlah), 0)
    INTO v_pesan
    FROM detail_pengadaan
   WHERE idpengadaan = p_idpengadaan
     AND idbarang = p_idbarang;
  SELECT COALESCE(SUM(dpr.jumlah_terima), 0)
    INTO v_terima
    FROM detail_penerimaan dpr
    JOIN penerimaan pr ON pr.idpenerimaan = dpr.idpenerimaan
   WHERE pr.idpengadaan = p_idpengadaan
     AND pr.status <> 'B'
     AND dpr.idbarang = p_idbarang;
  RETURN GREATEST(0, v_pesan - v_terima);
END$$
DELIMITER ;

DROP FUNCTION IF EXISTS fn_sisa_retur;
DELIMITER $$
CREATE FUNCTION fn_sisa_retur (p_iddetail_penerimaan BIGINT)
RETURNS BIGINT
READS SQL DATA
BEGIN
  DECLARE v_terima BIGINT DEFAULT 0;
  DECLARE v_retur BIGINT DEFAULT 0;
  SELECT COALESCE(SUM(jumlah_terima), 0)
    INTO v_terima
    FROM detail_penerimaan
   WHERE iddetail_penerimaan = p_iddetail_penerimaan;
  SELECT COALESCE(SUM(dr.jumlah), 0)
    INTO v_retur
    FROM detail_retur dr
    JOIN `retur` r ON r.idretur = dr.idretur
   WHERE dr.iddetail_penerimaan = p_iddetail_penerimaan
     AND r.status = 'S';
  RETURN GREATEST(0, v_terima - v_retur);
END$$
DELIMITER ;

-- =====================================================================
-- 3. VIEW
-- =====================================================================

CREATE OR REPLACE VIEW v_role (id_role, nama_role, status, status_label) AS
SELECT idrole, nama_role, status,
       CASE WHEN status = 1 THEN 'Aktif' ELSE 'Nonaktif' END
FROM role;

CREATE OR REPLACE VIEW v_user (id_user, username, role, status, status_label) AS
SELECT u.iduser, u.username, r.nama_role, u.status,
       CASE WHEN u.status = 1 THEN 'Aktif' ELSE 'Nonaktif' END
FROM user u
JOIN role r ON r.idrole = u.idrole;

CREATE OR REPLACE VIEW v_satuan (id_satuan, nama_satuan, status, status_label) AS
SELECT idsatuan, nama_satuan, status,
       CASE WHEN status = 1 THEN 'Aktif' ELSE 'Nonaktif' END
FROM satuan;

CREATE OR REPLACE VIEW v_vendor (id_vendor, nama_vendor, badan_hukum, status, status_label) AS
SELECT idvendor, nama_vendor,
       CASE badan_hukum WHEN 'Y' THEN 'Ya' WHEN 'N' THEN 'Bukan' ELSE '-' END,
       status,
       CASE status WHEN 'A' THEN 'Aktif' WHEN 'N' THEN 'Nonaktif' ELSE status END
FROM vendor;

CREATE OR REPLACE VIEW v_barang (id_barang, nama_barang, jenis, satuan, harga, status, status_label) AS
SELECT b.idbarang, b.nama, b.jenis, s.nama_satuan, b.harga, b.status,
       CASE WHEN b.status = 1 THEN 'Aktif' ELSE 'Nonaktif' END
FROM barang b
JOIN satuan s ON s.idsatuan = b.idsatuan;

CREATE OR REPLACE VIEW v_barang_satuan AS
SELECT b.idbarang, b.nama, s.nama_satuan
FROM barang b
JOIN satuan s ON s.idsatuan = b.idsatuan;

CREATE OR REPLACE VIEW v_margin_penjualan (id_margin, persen, status, dibuat_oleh, dibuat_pada, diubah_pada, status_label) AS
SELECT m.idmargin_penjualan, m.persen, m.status, u.username, m.created_at, m.updated_at,
       CASE WHEN m.status = 1 THEN 'Aktif' ELSE 'Nonaktif' END
FROM margin_penjualan m
JOIN user u ON u.iduser = m.iduser;

CREATE OR REPLACE VIEW v_stok_barang (id_barang, nama_barang, satuan, harga, stok, total_terjual, total_diterima, total_retur, status, status_label) AS
SELECT b.idbarang, b.nama, s.nama_satuan, b.harga,
       fn_stok_barang(b.idbarang),
       fn_total_terjual(b.idbarang),
       fn_total_diterima(b.idbarang),
       fn_total_retur(b.idbarang),
       b.status,
       CASE WHEN b.status = 1 THEN 'Aktif' ELSE 'Nonaktif' END
FROM barang b
JOIN satuan s ON s.idsatuan = b.idsatuan;

CREATE OR REPLACE VIEW v_pengadaan (id_pengadaan, waktu, dibuat_oleh, vendor, status, status_label, subtotal, ppn, total, jumlah_item, total_dipesan, total_diterima, sisa) AS
SELECT p.idpengadaan, p.created_at, u.username, v.nama_vendor, p.status,
       CASE p.status WHEN 'P' THEN 'Pending/Proses' WHEN 'S' THEN 'Selesai' WHEN 'B' THEN 'Batal' ELSE p.status END,
       p.subtotal_nilai, p.ppn, p.total_nilai,
       (SELECT COUNT(*) FROM detail_pengadaan dp WHERE dp.idpengadaan = p.idpengadaan),
       (SELECT COALESCE(SUM(dp.jumlah), 0) FROM detail_pengadaan dp WHERE dp.idpengadaan = p.idpengadaan),
       (SELECT COALESCE(SUM(dpr.jumlah_terima), 0)
          FROM detail_penerimaan dpr
          JOIN penerimaan pr ON pr.idpenerimaan = dpr.idpenerimaan
         WHERE pr.idpengadaan = p.idpengadaan AND pr.status <> 'B'),
       GREATEST(0,
         (SELECT COALESCE(SUM(dp.jumlah), 0) FROM detail_pengadaan dp WHERE dp.idpengadaan = p.idpengadaan)
         - (SELECT COALESCE(SUM(dpr.jumlah_terima), 0)
              FROM detail_penerimaan dpr
              JOIN penerimaan pr ON pr.idpenerimaan = dpr.idpenerimaan
             WHERE pr.idpengadaan = p.idpengadaan AND pr.status <> 'B'))
FROM pengadaan p
JOIN user u ON u.iduser = p.user_iduser
JOIN vendor v ON v.idvendor = p.vendor_idvendor;

CREATE OR REPLACE VIEW v_detail_pengadaan (id_detail, id_pengadaan, id_barang, barang, harga_satuan, jumlah, sub_total, jumlah_diterima, sisa) AS
SELECT dp.iddetail_pengadaan, dp.idpengadaan, dp.idbarang, b.nama, dp.harga_satuan, dp.jumlah, dp.sub_total,
       (SELECT COALESCE(SUM(dpr.jumlah_terima), 0)
          FROM detail_penerimaan dpr
          JOIN penerimaan pr ON pr.idpenerimaan = dpr.idpenerimaan
         WHERE pr.idpengadaan = dp.idpengadaan AND pr.status <> 'B' AND dpr.idbarang = dp.idbarang),
       fn_sisa_pengadaan(dp.idpengadaan, dp.idbarang)
FROM detail_pengadaan dp
JOIN barang b ON b.idbarang = dp.idbarang;

CREATE OR REPLACE VIEW v_penerimaan (id_penerimaan, waktu, id_pengadaan, vendor, diterima_oleh, status, status_label, subtotal, jumlah_item) AS
SELECT pr.idpenerimaan, pr.created_at, pr.idpengadaan, v.nama_vendor, u.username, pr.status,
       CASE pr.status WHEN 'P' THEN 'Proses' WHEN 'S' THEN 'Selesai' WHEN 'B' THEN 'Batal' ELSE pr.status END,
       pr.subtotal_nilai,
       (SELECT COUNT(*) FROM detail_penerimaan d WHERE d.idpenerimaan = pr.idpenerimaan)
FROM penerimaan pr
JOIN pengadaan p ON p.idpengadaan = pr.idpengadaan
JOIN vendor v ON v.idvendor = p.vendor_idvendor
JOIN user u ON u.iduser = pr.iduser;

CREATE OR REPLACE VIEW v_detail_penerimaan (id_detail, id_penerimaan, barang, jumlah_terima, harga_satuan, sub_total, jumlah_retur, sisa_retur) AS
SELECT d.iddetail_penerimaan, d.idpenerimaan, b.nama, d.jumlah_terima, d.harga_satuan_terima, d.sub_total_terima,
       (SELECT COALESCE(SUM(dr.jumlah), 0)
          FROM detail_retur dr
          JOIN `retur` r ON r.idretur = dr.idretur
         WHERE dr.iddetail_penerimaan = d.iddetail_penerimaan AND r.status = 'S'),
       fn_sisa_retur(d.iddetail_penerimaan)
FROM detail_penerimaan d
JOIN barang b ON b.idbarang = d.idbarang;

CREATE OR REPLACE VIEW v_retur (id_retur, waktu, id_penerimaan, vendor, dibuat_oleh, status, status_label, total, jumlah_item) AS
SELECT r.idretur, r.created_at, r.idpenerimaan, v.nama_vendor, u.username, r.status,
       CASE r.status WHEN 'P' THEN 'Proses' WHEN 'S' THEN 'Selesai' WHEN 'B' THEN 'Batal' ELSE r.status END,
       r.total_nilai,
       (SELECT COUNT(*) FROM detail_retur d WHERE d.idretur = r.idretur)
FROM `retur` r
JOIN penerimaan pr ON pr.idpenerimaan = r.idpenerimaan
JOIN pengadaan p ON p.idpengadaan = pr.idpengadaan
JOIN vendor v ON v.idvendor = p.vendor_idvendor
JOIN user u ON u.iduser = r.iduser;

CREATE OR REPLACE VIEW v_detail_retur (id_detail, id_retur, barang, jumlah, harga_satuan, sub_total, alasan) AS
SELECT dr.iddetail_retur, dr.idretur, b.nama, dr.jumlah, dr.harga_satuan, dr.sub_total, dr.alasan
FROM detail_retur dr
JOIN detail_penerimaan dp ON dp.iddetail_penerimaan = dr.iddetail_penerimaan
JOIN barang b ON b.idbarang = dp.idbarang;

CREATE OR REPLACE VIEW v_penjualan (id_penjualan, waktu, kasir, margin_persen, subtotal, diskon, ppn, total, status, status_label, metode_bayar, jumlah_bayar, kembalian, total_hpp, laba, total_qty) AS
SELECT p.idpenjualan, p.created_at, u.username, p.margin_persen,
       p.subtotal_nilai, p.diskon_nilai, p.ppn, p.total_nilai, p.status,
       CASE p.status WHEN 'P' THEN 'Proses' WHEN 'S' THEN 'Selesai' WHEN 'B' THEN 'Batal' ELSE p.status END,
       p.metode_bayar, p.jumlah_bayar, p.kembalian,
       COALESCE(h.total_hpp, 0),
       p.subtotal_nilai - p.diskon_nilai - COALESCE(h.total_hpp, 0),
       COALESCE(h.jumlah_item, 0)
FROM penjualan p
JOIN user u ON u.iduser = p.iduser
LEFT JOIN (
  SELECT penjualan_idpenjualan,
         SUM(harga_pokok * jumlah) AS total_hpp,
         SUM(jumlah) AS jumlah_item
  FROM detail_penjualan
  GROUP BY penjualan_idpenjualan
) h ON h.penjualan_idpenjualan = p.idpenjualan;

CREATE OR REPLACE VIEW v_detail_penjualan (id_detail, id_penjualan, barang, harga_pokok, harga_satuan, jumlah, subtotal, laba) AS
SELECT dp.iddetail_penjualan, dp.penjualan_idpenjualan, b.nama,
       dp.harga_pokok, dp.harga_satuan, dp.jumlah, dp.subtotal,
       (dp.harga_satuan - dp.harga_pokok) * dp.jumlah
FROM detail_penjualan dp
JOIN barang b ON b.idbarang = dp.idbarang;

CREATE OR REPLACE VIEW v_kartu_stok (id_kartu, waktu, id_barang, barang, jenis_transaksi, jenis_label, masuk, keluar, stok, id_transaksi, keterangan) AS
SELECT k.idkartu_stok, k.created_at, k.idbarang, b.nama, k.jenis_transaksi,
       CASE k.jenis_transaksi
         WHEN 'M' THEN 'Masuk (penerimaan)'
         WHEN 'J' THEN 'Keluar (penjualan)'
         WHEN 'R' THEN 'Keluar (retur vendor)'
         WHEN 'K' THEN 'Koreksi'
         ELSE k.jenis_transaksi
       END,
       k.masuk, k.keluar, k.stock, k.idtransaksi, k.keterangan
FROM kartu_stok k
JOIN barang b ON b.idbarang = k.idbarang;

CREATE OR REPLACE VIEW v_log_harga_barang (id_log, waktu, barang, harga_lama, harga_baru, oleh, sumber) AS
SELECT l.idlog, l.waktu, b.nama, l.harga_lama, l.harga_baru, l.oleh, l.sumber
FROM log_harga_barang l
JOIN barang b ON b.idbarang = l.idbarang;

CREATE OR REPLACE VIEW v_dashboard_ringkasan
(total_barang, barang_aktif, total_vendor, total_user,
 jumlah_pengadaan, nilai_pengadaan, pengadaan_pending,
 jumlah_penjualan, omzet_penjualan, laba_penjualan,
 barang_stok_habis, barang_stok_rendah) AS
SELECT
  (SELECT COUNT(*) FROM barang),
  (SELECT COUNT(*) FROM barang WHERE status = 1),
  (SELECT COUNT(*) FROM vendor WHERE status = 'A'),
  (SELECT COUNT(*) FROM user WHERE status = 1),
  (SELECT COUNT(*) FROM pengadaan WHERE status = 'S'),
  (SELECT COALESCE(SUM(total_nilai), 0) FROM pengadaan WHERE status = 'S'),
  (SELECT COUNT(*) FROM pengadaan WHERE status = 'P'),
  (SELECT COUNT(*) FROM penjualan WHERE status = 'S'),
  (SELECT COALESCE(SUM(total_nilai), 0) FROM penjualan WHERE status = 'S'),
  (SELECT COALESCE(SUM(p.subtotal_nilai - p.diskon_nilai - COALESCE(h.total_hpp, 0)), 0)
     FROM penjualan p
     LEFT JOIN (
       SELECT penjualan_idpenjualan, SUM(harga_pokok * jumlah) AS total_hpp
       FROM detail_penjualan
       GROUP BY penjualan_idpenjualan
     ) h ON h.penjualan_idpenjualan = p.idpenjualan
    WHERE p.status = 'S'),
  (SELECT COUNT(*) FROM v_stok_barang WHERE stok <= 0),
  (SELECT COUNT(*) FROM v_stok_barang WHERE stok > 0 AND stok <= 5);

-- =====================================================================
-- 4. PROCEDURE
-- =====================================================================

DROP PROCEDURE IF EXISTS sp_tambah_barang;
DELIMITER $$
CREATE PROCEDURE sp_tambah_barang (
  IN p_nama VARCHAR(45),
  IN p_jenis CHAR(1),
  IN p_idsatuan INT,
  IN p_harga BIGINT,
  IN p_status TINYINT,
  OUT p_idbaru INT
)
BEGIN
  DECLARE v_satuan INT DEFAULT 0;

  IF p_nama IS NULL OR TRIM(p_nama) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nama barang wajib diisi';
  END IF;
  IF p_harga < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga barang tidak boleh negatif';
  END IF;
  IF p_status NOT IN (0, 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status barang harus 0 atau 1';
  END IF;
  IF EXISTS (SELECT 1 FROM barang WHERE nama = p_nama) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nama barang sudah dipakai';
  END IF;

  SELECT COUNT(*) INTO v_satuan FROM satuan WHERE idsatuan = p_idsatuan AND status = 1;
  IF v_satuan = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Satuan tidak ditemukan atau nonaktif';
  END IF;

  INSERT INTO barang (jenis, nama, idsatuan, harga, status)
  VALUES (NULLIF(p_jenis, ''), p_nama, p_idsatuan, p_harga, p_status);
  SET p_idbaru = LAST_INSERT_ID();
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_ubah_barang;
DELIMITER $$
CREATE PROCEDURE sp_ubah_barang (
  IN p_idbarang INT,
  IN p_nama VARCHAR(45),
  IN p_jenis CHAR(1),
  IN p_idsatuan INT,
  IN p_harga BIGINT,
  IN p_status TINYINT
)
BEGIN
  DECLARE v_satuan INT DEFAULT 0;

  IF p_harga < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga barang tidak boleh negatif';
  END IF;
  IF p_status NOT IN (0, 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status barang harus 0 atau 1';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM barang WHERE idbarang = p_idbarang) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak ditemukan';
  END IF;
  IF EXISTS (SELECT 1 FROM barang WHERE nama = p_nama AND idbarang <> p_idbarang) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nama barang sudah dipakai barang lain';
  END IF;

  SELECT COUNT(*) INTO v_satuan FROM satuan WHERE idsatuan = p_idsatuan AND status = 1;
  IF v_satuan = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Satuan tidak ditemukan atau nonaktif';
  END IF;

  UPDATE barang
     SET nama = p_nama,
         jenis = NULLIF(p_jenis, ''),
         idsatuan = p_idsatuan,
         harga = p_harga,
         status = p_status
   WHERE idbarang = p_idbarang;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_update_harga_barang;
DELIMITER $$
CREATE PROCEDURE sp_update_harga_barang (
  IN p_idbarang INT,
  IN p_harga_baru BIGINT
)
BEGIN
  IF p_harga_baru < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga barang tidak boleh negatif';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM barang WHERE idbarang = p_idbarang) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak ditemukan';
  END IF;
  UPDATE barang SET harga = p_harga_baru WHERE idbarang = p_idbarang;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_recalc_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_recalc_pengadaan (IN p_idpengadaan BIGINT)
BEGIN
  DECLARE v_subtotal BIGINT DEFAULT 0;
  DECLARE v_ppn BIGINT DEFAULT 0;
  DECLARE v_total BIGINT DEFAULT 0;
  DECLARE v_persen DECIMAL(5,2) DEFAULT 0;

  SELECT COALESCE(SUM(sub_total), 0) INTO v_subtotal
    FROM detail_pengadaan WHERE idpengadaan = p_idpengadaan;
  SELECT ppn_persen INTO v_persen FROM pengadaan WHERE idpengadaan = p_idpengadaan;
  SET v_ppn = ROUND(v_subtotal * COALESCE(v_persen, 0) / 100);
  SET v_total = v_subtotal + v_ppn;
  UPDATE pengadaan
     SET subtotal_nilai = v_subtotal,
         ppn = v_ppn,
         total_nilai = v_total
   WHERE idpengadaan = p_idpengadaan;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_recalc_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_recalc_penerimaan (IN p_idpenerimaan BIGINT)
BEGIN
  DECLARE v_subtotal BIGINT DEFAULT 0;
  SELECT COALESCE(SUM(sub_total_terima), 0) INTO v_subtotal
    FROM detail_penerimaan WHERE idpenerimaan = p_idpenerimaan;
  UPDATE penerimaan SET subtotal_nilai = v_subtotal WHERE idpenerimaan = p_idpenerimaan;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_recalc_retur;
DELIMITER $$
CREATE PROCEDURE sp_recalc_retur (IN p_idretur BIGINT)
BEGIN
  DECLARE v_total BIGINT DEFAULT 0;
  SELECT COALESCE(SUM(sub_total), 0) INTO v_total
    FROM detail_retur WHERE idretur = p_idretur;
  UPDATE `retur` SET total_nilai = v_total WHERE idretur = p_idretur;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_recalc_penjualan;
DELIMITER $$
CREATE PROCEDURE sp_recalc_penjualan (IN p_idpenjualan BIGINT)
BEGIN
  DECLARE v_subtotal BIGINT DEFAULT 0;
  DECLARE v_diskon BIGINT DEFAULT 0;
  DECLARE v_ppn BIGINT DEFAULT 0;
  DECLARE v_total BIGINT DEFAULT 0;
  DECLARE v_diskon_persen DECIMAL(5,2) DEFAULT 0;
  DECLARE v_ppn_persen DECIMAL(5,2) DEFAULT 0;

  SELECT COALESCE(SUM(subtotal), 0) INTO v_subtotal
    FROM detail_penjualan WHERE penjualan_idpenjualan = p_idpenjualan;
  SELECT diskon_persen, ppn_persen
    INTO v_diskon_persen, v_ppn_persen
    FROM penjualan WHERE idpenjualan = p_idpenjualan;
  SET v_diskon = fn_hitung_diskon(v_subtotal, COALESCE(v_diskon_persen, 0));
  SET v_ppn = ROUND((v_subtotal - v_diskon) * COALESCE(v_ppn_persen, 0) / 100);
  SET v_total = v_subtotal - v_diskon + v_ppn;
  UPDATE penjualan
     SET subtotal_nilai = v_subtotal,
         diskon_nilai = v_diskon,
         ppn = v_ppn,
         total_nilai = v_total
   WHERE idpenjualan = p_idpenjualan;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_buat_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_buat_pengadaan (
  IN p_iduser INT,
  IN p_idvendor INT,
  IN p_ppn_persen DECIMAL(5,2),
  IN p_catatan VARCHAR(255),
  OUT p_idpengadaan BIGINT
)
BEGIN
  IF p_ppn_persen < 0 OR p_ppn_persen > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'PPN harus antara 0 sampai 100';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM user WHERE iduser = p_iduser AND status = 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User tidak ditemukan atau nonaktif';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM vendor WHERE idvendor = p_idvendor AND status = 'A') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vendor tidak ditemukan atau nonaktif';
  END IF;

  INSERT INTO pengadaan (user_iduser, vendor_idvendor, status, ppn_persen, catatan)
  VALUES (p_iduser, p_idvendor, 'P', p_ppn_persen, p_catatan);
  SET p_idpengadaan = LAST_INSERT_ID();
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_tambah_detail_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_pengadaan (
  IN p_idpengadaan BIGINT,
  IN p_idbarang INT,
  IN p_jumlah INT,
  IN p_harga_satuan BIGINT
)
BEGIN
  DECLARE v_status CHAR(1);
  DECLARE v_count INT DEFAULT 0;

  IF p_jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah pengadaan harus lebih dari 0';
  END IF;
  IF p_harga_satuan < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga pengadaan tidak boleh negatif';
  END IF;

  SELECT COUNT(*) INTO v_count FROM pengadaan WHERE idpengadaan = p_idpengadaan;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan tidak ditemukan';
  END IF;
  SELECT status INTO v_status FROM pengadaan WHERE idpengadaan = p_idpengadaan FOR UPDATE;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan sudah selesai atau dibatalkan';
  END IF;
  IF EXISTS (SELECT 1 FROM penerimaan WHERE idpengadaan = p_idpengadaan AND status <> 'B') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan sudah memiliki penerimaan; detail tidak boleh diubah';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM barang WHERE idbarang = p_idbarang AND status = 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak ditemukan atau nonaktif';
  END IF;

  IF EXISTS (SELECT 1 FROM detail_pengadaan WHERE idpengadaan = p_idpengadaan AND idbarang = p_idbarang) THEN
    UPDATE detail_pengadaan
       SET jumlah = jumlah + p_jumlah,
           harga_satuan = p_harga_satuan
     WHERE idpengadaan = p_idpengadaan AND idbarang = p_idbarang;
  ELSE
    INSERT INTO detail_pengadaan (idpengadaan, idbarang, harga_satuan, jumlah)
    VALUES (p_idpengadaan, p_idbarang, p_harga_satuan, p_jumlah);
  END IF;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_buat_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_buat_penerimaan (
  IN p_idpengadaan BIGINT,
  IN p_iduser INT,
  IN p_catatan VARCHAR(255),
  OUT p_idpenerimaan BIGINT
)
BEGIN
  DECLARE v_status CHAR(1);
  DECLARE v_count INT DEFAULT 0;

  SELECT COUNT(*) INTO v_count FROM pengadaan WHERE idpengadaan = p_idpengadaan;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan tidak ditemukan';
  END IF;
  SELECT status INTO v_status FROM pengadaan WHERE idpengadaan = p_idpengadaan FOR UPDATE;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan sudah selesai atau dibatalkan';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM user WHERE iduser = p_iduser AND status = 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User tidak ditemukan atau nonaktif';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM detail_pengadaan WHERE idpengadaan = p_idpengadaan) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan belum memiliki detail barang';
  END IF;

  INSERT INTO penerimaan (idpengadaan, iduser, status, catatan)
  VALUES (p_idpengadaan, p_iduser, 'P', p_catatan);
  SET p_idpenerimaan = LAST_INSERT_ID();
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_tambah_detail_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_penerimaan (
  IN p_idpenerimaan BIGINT,
  IN p_idbarang INT,
  IN p_jumlah INT,
  IN p_harga_satuan BIGINT
)
BEGIN
  DECLARE v_idpengadaan BIGINT;
  DECLARE v_status_penerimaan CHAR(1);
  DECLARE v_status CHAR(1);
  DECLARE v_sisa BIGINT DEFAULT 0;
  DECLARE v_count INT DEFAULT 0;

  IF p_jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah terima harus lebih dari 0';
  END IF;
  IF p_harga_satuan < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga terima tidak boleh negatif';
  END IF;

  SELECT COUNT(*) INTO v_count FROM penerimaan WHERE idpenerimaan = p_idpenerimaan;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan tidak ditemukan';
  END IF;
  SELECT idpengadaan, status INTO v_idpengadaan, v_status_penerimaan
    FROM penerimaan WHERE idpenerimaan = p_idpenerimaan FOR UPDATE;
  IF v_status_penerimaan <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan tidak dalam status proses';
  END IF;
  SELECT status INTO v_status FROM pengadaan WHERE idpengadaan = v_idpengadaan FOR UPDATE;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan tidak dalam status pending';
  END IF;
  IF EXISTS (SELECT 1 FROM detail_penerimaan WHERE idpenerimaan = p_idpenerimaan AND idbarang = p_idbarang) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang sudah ada pada penerimaan ini';
  END IF;

  SET v_sisa = fn_sisa_pengadaan(v_idpengadaan, p_idbarang);
  IF v_sisa <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tidak ada sisa pengadaan untuk barang ini';
  END IF;
  IF p_jumlah > v_sisa THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah terima melebihi sisa pengadaan';
  END IF;

  INSERT INTO detail_penerimaan (idpenerimaan, idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima)
  VALUES (p_idpenerimaan, p_idbarang, p_jumlah, p_harga_satuan, 0);
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_finalisasi_penerimaan;
DELIMITER $$
CREATE PROCEDURE sp_finalisasi_penerimaan (IN p_idpenerimaan BIGINT)
BEGIN
  DECLARE v_idpengadaan BIGINT;
  DECLARE v_count INT DEFAULT 0;

  SELECT idpengadaan INTO v_idpengadaan FROM penerimaan WHERE idpenerimaan = p_idpenerimaan FOR UPDATE;
  IF v_idpengadaan IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan tidak ditemukan';
  END IF;
  SELECT COUNT(*) INTO v_count FROM detail_penerimaan WHERE idpenerimaan = p_idpenerimaan;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan belum memiliki detail barang';
  END IF;

  CALL sp_recalc_penerimaan(p_idpenerimaan);
  UPDATE penerimaan SET status = 'S', updated_at = NOW() WHERE idpenerimaan = p_idpenerimaan;

  UPDATE pengadaan p
     SET p.status = 'S', p.updated_at = NOW()
   WHERE p.idpengadaan = v_idpengadaan
     AND NOT EXISTS (
       SELECT 1
         FROM detail_pengadaan dp
        WHERE dp.idpengadaan = v_idpengadaan
          AND dp.jumlah > (
            SELECT COALESCE(SUM(dpr.jumlah_terima), 0)
              FROM detail_penerimaan dpr
              JOIN penerimaan pr ON pr.idpenerimaan = dpr.idpenerimaan
             WHERE pr.idpengadaan = v_idpengadaan
               AND pr.status <> 'B'
               AND dpr.idbarang = dp.idbarang
          )
     );
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_terima_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_terima_pengadaan (
  IN p_idpengadaan BIGINT,
  IN p_iduser INT,
  OUT p_idpenerimaan BIGINT
)
BEGIN
  DECLARE v_count INT DEFAULT 0;

  SELECT COUNT(*) INTO v_count
    FROM detail_pengadaan dp
   WHERE dp.idpengadaan = p_idpengadaan
     AND fn_sisa_pengadaan(p_idpengadaan, dp.idbarang) > 0;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tidak ada sisa pengadaan yang bisa diterima';
  END IF;

  CALL sp_buat_penerimaan(p_idpengadaan, p_iduser, 'Terima seluruh sisa pengadaan', p_idpenerimaan);

  INSERT INTO detail_penerimaan (idpenerimaan, idbarang, jumlah_terima, harga_satuan_terima)
  SELECT p_idpenerimaan, x.idbarang, x.sisa, x.harga_satuan
    FROM (
      SELECT dp.idbarang, dp.harga_satuan,
             fn_sisa_pengadaan(p_idpengadaan, dp.idbarang) AS sisa
        FROM detail_pengadaan dp
       WHERE dp.idpengadaan = p_idpengadaan
    ) x
   WHERE x.sisa > 0;

  CALL sp_finalisasi_penerimaan(p_idpenerimaan);
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_buat_retur;
DELIMITER $$
CREATE PROCEDURE sp_buat_retur (
  IN p_idpenerimaan BIGINT,
  IN p_iduser INT,
  IN p_catatan VARCHAR(255),
  OUT p_idretur BIGINT
)
BEGIN
  DECLARE v_count INT DEFAULT 0;

  SELECT COUNT(*) INTO v_count FROM penerimaan WHERE idpenerimaan = p_idpenerimaan AND status <> 'B';
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan tidak ditemukan atau dibatalkan';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM user WHERE iduser = p_iduser AND status = 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User tidak ditemukan atau nonaktif';
  END IF;

  INSERT INTO `retur` (idpenerimaan, iduser, status, catatan)
  VALUES (p_idpenerimaan, p_iduser, 'P', p_catatan);
  SET p_idretur = LAST_INSERT_ID();
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_tambah_detail_retur;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_retur (
  IN p_idretur BIGINT,
  IN p_iddetail_penerimaan BIGINT,
  IN p_jumlah INT,
  IN p_alasan VARCHAR(200)
)
BEGIN
  DECLARE v_idpenerimaan BIGINT;
  DECLARE v_status CHAR(1);
  DECLARE v_harga BIGINT;
  DECLARE v_sisa BIGINT DEFAULT 0;
  DECLARE v_count INT DEFAULT 0;

  IF p_jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah `retur` harus lebih dari 0';
  END IF;

  SELECT COUNT(*) INTO v_count FROM `retur` WHERE idretur = p_idretur;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retur tidak ditemukan';
  END IF;
  SELECT idpenerimaan, status INTO v_idpenerimaan, v_status FROM `retur` WHERE idretur = p_idretur FOR UPDATE;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retur tidak dalam status proses';
  END IF;
  IF EXISTS (SELECT 1 FROM detail_retur WHERE idretur = p_idretur AND iddetail_penerimaan = p_iddetail_penerimaan) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Baris penerimaan sudah ada pada `retur` ini';
  END IF;

  SELECT harga_satuan_terima INTO v_harga
    FROM detail_penerimaan
   WHERE iddetail_penerimaan = p_iddetail_penerimaan
     AND idpenerimaan = v_idpenerimaan;
  IF v_harga IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail penerimaan tidak cocok dengan penerimaan retur';
  END IF;

  SET v_sisa = fn_sisa_retur(p_iddetail_penerimaan);
  IF p_jumlah > v_sisa THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah `retur` melebihi sisa yang bisa diretur';
  END IF;

  INSERT INTO detail_retur (idretur, iddetail_penerimaan, jumlah, harga_satuan, sub_total, alasan)
  VALUES (p_idretur, p_iddetail_penerimaan, p_jumlah, v_harga, v_harga * p_jumlah, p_alasan);
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_finalisasi_retur;
DELIMITER $$
CREATE PROCEDURE sp_finalisasi_retur (IN p_idretur BIGINT)
BEGIN
  DECLARE v_count INT DEFAULT 0;
  SELECT COUNT(*) INTO v_count FROM detail_retur WHERE idretur = p_idretur;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retur belum memiliki detail barang';
  END IF;
  CALL sp_recalc_retur(p_idretur);
  UPDATE `retur` SET status = 'S', updated_at = NOW() WHERE idretur = p_idretur;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_buat_penjualan;
DELIMITER $$
CREATE PROCEDURE sp_buat_penjualan (
  IN p_iduser INT,
  IN p_idmargin INT,
  IN p_ppn_persen DECIMAL(5,2),
  IN p_diskon_persen DECIMAL(5,2),
  IN p_metode_bayar VARCHAR(20),
  IN p_catatan VARCHAR(255),
  OUT p_idpenjualan BIGINT
)
BEGIN
  DECLARE v_persen DECIMAL(5,2);

  IF p_ppn_persen < 0 OR p_ppn_persen > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'PPN harus antara 0 sampai 100';
  END IF;
  IF p_diskon_persen < 0 OR p_diskon_persen > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Diskon harus antara 0 sampai 100';
  END IF;
  IF p_metode_bayar NOT IN ('Tunai', 'Transfer', 'Kartu') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Metode bayar tidak dikenal';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM user WHERE iduser = p_iduser AND status = 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User tidak ditemukan atau nonaktif';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM margin_penjualan WHERE idmargin_penjualan = p_idmargin AND status = 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Margin tidak ditemukan atau nonaktif';
  END IF;

  SELECT persen INTO v_persen FROM margin_penjualan WHERE idmargin_penjualan = p_idmargin;

  INSERT INTO penjualan
    (iduser, idmargin_penjualan, margin_persen, status, ppn_persen, diskon_persen, metode_bayar, catatan)
  VALUES
    (p_iduser, p_idmargin, v_persen, 'P', p_ppn_persen, p_diskon_persen, p_metode_bayar, p_catatan);
  SET p_idpenjualan = LAST_INSERT_ID();
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_tambah_detail_penjualan;
DELIMITER $$
CREATE PROCEDURE sp_tambah_detail_penjualan (
  IN p_idpenjualan BIGINT,
  IN p_idbarang INT,
  IN p_jumlah INT
)
BEGIN
  DECLARE v_status CHAR(1);
  DECLARE v_margin DECIMAL(5,2);
  DECLARE v_harga_pokok BIGINT;
  DECLARE v_harga_jual BIGINT;
  DECLARE v_stok BIGINT DEFAULT 0;
  DECLARE v_count INT DEFAULT 0;

  IF p_jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah jual harus lebih dari 0';
  END IF;

  SELECT COUNT(*) INTO v_count FROM penjualan WHERE idpenjualan = p_idpenjualan;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penjualan tidak ditemukan';
  END IF;
  SELECT status, margin_persen INTO v_status, v_margin
    FROM penjualan WHERE idpenjualan = p_idpenjualan FOR UPDATE;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penjualan tidak dalam status proses';
  END IF;
  IF EXISTS (SELECT 1 FROM detail_penjualan WHERE penjualan_idpenjualan = p_idpenjualan AND idbarang = p_idbarang) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang sudah ada pada penjualan ini';
  END IF;

  SELECT COUNT(*) INTO v_count FROM barang WHERE idbarang = p_idbarang AND status = 1;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak ditemukan atau nonaktif';
  END IF;

  SELECT harga INTO v_harga_pokok FROM barang WHERE idbarang = p_idbarang FOR UPDATE;
  IF v_harga_pokok IS NULL OR v_harga_pokok <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga pokok barang belum diisi';
  END IF;

  SELECT fn_stok_barang(p_idbarang) INTO v_stok;
  IF v_stok < p_jumlah THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok barang tidak mencukupi';
  END IF;

  SET v_harga_jual = fn_harga_jual(v_harga_pokok, v_margin);

  INSERT INTO detail_penjualan
    (penjualan_idpenjualan, idbarang, jumlah, harga_pokok, harga_satuan, subtotal)
  VALUES
    (p_idpenjualan, p_idbarang, p_jumlah, v_harga_pokok, v_harga_jual, 0);
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_finalisasi_penjualan;
DELIMITER $$
CREATE PROCEDURE sp_finalisasi_penjualan (
  IN p_idpenjualan BIGINT,
  IN p_metode_bayar VARCHAR(20),
  IN p_jumlah_bayar BIGINT
)
BEGIN
  DECLARE v_total BIGINT DEFAULT 0;
  DECLARE v_count INT DEFAULT 0;

  IF p_metode_bayar NOT IN ('Tunai', 'Transfer', 'Kartu') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Metode bayar tidak dikenal';
  END IF;
  IF p_jumlah_bayar < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah bayar tidak boleh negatif';
  END IF;
  SELECT COUNT(*) INTO v_count FROM detail_penjualan WHERE penjualan_idpenjualan = p_idpenjualan;
  IF v_count = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penjualan belum memiliki detail barang';
  END IF;

  CALL sp_recalc_penjualan(p_idpenjualan);
  SELECT total_nilai INTO v_total FROM penjualan WHERE idpenjualan = p_idpenjualan FOR UPDATE;
  IF p_jumlah_bayar < v_total THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah bayar kurang dari total penjualan';
  END IF;

  UPDATE penjualan
     SET metode_bayar = p_metode_bayar,
         jumlah_bayar = p_jumlah_bayar,
         kembalian = p_jumlah_bayar - v_total,
         status = 'S',
         updated_at = NOW()
   WHERE idpenjualan = p_idpenjualan;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_batalkan_pengadaan;
DELIMITER $$
CREATE PROCEDURE sp_batalkan_pengadaan (IN p_idpengadaan BIGINT)
BEGIN
  DECLARE v_status CHAR(1);
  SELECT status INTO v_status FROM pengadaan WHERE idpengadaan = p_idpengadaan FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan tidak ditemukan';
  END IF;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya pengadaan pending yang bisa dibatalkan';
  END IF;
  IF EXISTS (SELECT 1 FROM penerimaan WHERE idpengadaan = p_idpengadaan AND status <> 'B') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan sudah diterima; gunakan `retur` untuk koreksi';
  END IF;
  UPDATE pengadaan SET status = 'B', updated_at = NOW() WHERE idpengadaan = p_idpengadaan;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_batalkan_penjualan;
DELIMITER $$
CREATE PROCEDURE sp_batalkan_penjualan (IN p_idpenjualan BIGINT)
BEGIN
  DECLARE v_status CHAR(1);
  SELECT status INTO v_status FROM penjualan WHERE idpenjualan = p_idpenjualan FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penjualan tidak ditemukan';
  END IF;
  IF v_status <> 'S' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya penjualan selesai yang bisa dibatalkan';
  END IF;

  INSERT INTO kartu_stok (idbarang, jenis_transaksi, masuk, keluar, idtransaksi, keterangan)
  SELECT dp.idbarang, 'K', dp.jumlah, 0, p_idpenjualan, CONCAT('Batal penjualan #', p_idpenjualan)
    FROM detail_penjualan dp
   WHERE dp.penjualan_idpenjualan = p_idpenjualan;

  UPDATE penjualan SET status = 'B', updated_at = NOW() WHERE idpenjualan = p_idpenjualan;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_batalkan_retur;
DELIMITER $$
CREATE PROCEDURE sp_batalkan_retur (IN p_idretur BIGINT)
BEGIN
  DECLARE v_status CHAR(1);
  SELECT status INTO v_status FROM `retur` WHERE idretur = p_idretur FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retur tidak ditemukan';
  END IF;
  IF v_status <> 'S' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya `retur` selesai yang bisa dibatalkan';
  END IF;

  INSERT INTO kartu_stok (idbarang, jenis_transaksi, masuk, keluar, idtransaksi, keterangan)
  SELECT dp.idbarang, 'K', dr.jumlah, 0, p_idretur, CONCAT('Batal `retur` #', p_idretur)
    FROM detail_retur dr
    JOIN detail_penerimaan dp ON dp.iddetail_penerimaan = dr.iddetail_penerimaan
   WHERE dr.idretur = p_idretur;

  UPDATE `retur` SET status = 'B', updated_at = NOW() WHERE idretur = p_idretur;
END$$
DELIMITER ;

-- =====================================================================
-- 5. TRIGGER
-- =====================================================================

DROP TRIGGER IF EXISTS trg_margin_bi_validasi;
DELIMITER $$
CREATE TRIGGER trg_margin_bi_validasi BEFORE INSERT ON margin_penjualan
FOR EACH ROW
BEGIN
  IF NEW.persen <= 0 OR NEW.persen > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Persen margin harus antara 0 sampai 100';
  END IF;
  IF NEW.status NOT IN (0, 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status margin harus 0 atau 1';
  END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_margin_bu_validasi;
DELIMITER $$
CREATE TRIGGER trg_margin_bu_validasi BEFORE UPDATE ON margin_penjualan
FOR EACH ROW
BEGIN
  IF NEW.persen <= 0 OR NEW.persen > 100 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Persen margin harus antara 0 sampai 100';
  END IF;
  IF NEW.status NOT IN (0, 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status margin harus 0 atau 1';
  END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_barang_bi_validasi;
DELIMITER $$
CREATE TRIGGER trg_barang_bi_validasi BEFORE INSERT ON barang
FOR EACH ROW
BEGIN
  IF NEW.harga <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga barang tidak boleh negatif atau sama dengan 0';
  END IF;
  IF NEW.status NOT IN (0, 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status barang harus 0 atau 1';
  END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_barang_bu_validasi;
DELIMITER $$
CREATE TRIGGER trg_barang_bu_validasi BEFORE UPDATE ON barang
FOR EACH ROW
BEGIN
  IF NEW.harga <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga barang tidak boleh negatif atau sama dengan 0';
  END IF;
  IF NEW.status NOT IN (0, 1) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status barang harus 0 atau 1';
  END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_barang_au_log_harga;
DELIMITER $$
CREATE TRIGGER trg_barang_au_log_harga AFTER UPDATE ON barang
FOR EACH ROW
BEGIN
  IF OLD.harga <> NEW.harga THEN
    INSERT INTO log_harga_barang (idbarang, harga_lama, harga_baru, waktu, oleh, sumber)
    VALUES (OLD.idbarang, OLD.harga, NEW.harga, NOW(),
            COALESCE(@app_user, USER()), COALESCE(@sumber_harga, 'manual'));
  END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_pengadaan_bi;
DELIMITER $$
CREATE TRIGGER trg_detail_pengadaan_bi BEFORE INSERT ON detail_pengadaan
FOR EACH ROW
BEGIN
  DECLARE v_status CHAR(1);
  IF NEW.jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah pengadaan harus lebih dari 0';
  END IF;
  IF NEW.harga_satuan < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga pengadaan tidak boleh negatif';
  END IF;
  SELECT status INTO v_status FROM pengadaan WHERE idpengadaan = NEW.idpengadaan;
  IF v_status IS NULL OR v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan tidak dalam status pending';
  END IF;
  IF EXISTS (SELECT 1 FROM penerimaan WHERE idpengadaan = NEW.idpengadaan AND status <> 'B') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan sudah memiliki penerimaan; detail tidak boleh diubah';
  END IF;
  SET NEW.sub_total = NEW.harga_satuan * NEW.jumlah;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_pengadaan_bu;
DELIMITER $$
CREATE TRIGGER trg_detail_pengadaan_bu BEFORE UPDATE ON detail_pengadaan
FOR EACH ROW
BEGIN
  DECLARE v_status CHAR(1);
  IF NEW.jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah pengadaan harus lebih dari 0';
  END IF;
  IF NEW.harga_satuan < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga pengadaan tidak boleh negatif';
  END IF;
  IF OLD.idpengadaan <> NEW.idpengadaan OR OLD.idbarang <> NEW.idbarang THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan dan barang pada detail tidak boleh dipindah';
  END IF;
  SELECT status INTO v_status FROM pengadaan WHERE idpengadaan = NEW.idpengadaan;
  IF v_status IS NULL OR v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan tidak dalam status pending';
  END IF;
  IF EXISTS (SELECT 1 FROM penerimaan WHERE idpengadaan = NEW.idpengadaan AND status <> 'B') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan sudah memiliki penerimaan; detail tidak boleh diubah';
  END IF;
  SET NEW.sub_total = NEW.harga_satuan * NEW.jumlah;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_pengadaan_bd;
DELIMITER $$
CREATE TRIGGER trg_detail_pengadaan_bd BEFORE DELETE ON detail_pengadaan
FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM penerimaan WHERE idpengadaan = OLD.idpengadaan AND status <> 'B') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan sudah memiliki penerimaan; detail tidak boleh dihapus';
  END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_pengadaan_ai;
DELIMITER $$
CREATE TRIGGER trg_detail_pengadaan_ai AFTER INSERT ON detail_pengadaan
FOR EACH ROW
BEGIN
  CALL sp_recalc_pengadaan(NEW.idpengadaan);
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_pengadaan_au;
DELIMITER $$
CREATE TRIGGER trg_detail_pengadaan_au AFTER UPDATE ON detail_pengadaan
FOR EACH ROW
BEGIN
  CALL sp_recalc_pengadaan(NEW.idpengadaan);
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_pengadaan_ad;
DELIMITER $$
CREATE TRIGGER trg_detail_pengadaan_ad AFTER DELETE ON detail_pengadaan
FOR EACH ROW
BEGIN
  CALL sp_recalc_pengadaan(OLD.idpengadaan);
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_penerimaan_bi;
DELIMITER $$
CREATE TRIGGER trg_detail_penerimaan_bi BEFORE INSERT ON detail_penerimaan
FOR EACH ROW
BEGIN
  DECLARE v_idpengadaan BIGINT;
  DECLARE v_status CHAR(1);
  DECLARE v_ordered BIGINT DEFAULT 0;
  DECLARE v_received BIGINT DEFAULT 0;

  IF NEW.jumlah_terima <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah terima harus lebih dari 0';
  END IF;
  IF NEW.harga_satuan_terima < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga terima tidak boleh negatif';
  END IF;

  SELECT idpengadaan, status INTO v_idpengadaan, v_status
    FROM penerimaan WHERE idpenerimaan = NEW.idpenerimaan;
  IF v_idpengadaan IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan tidak ditemukan';
  END IF;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan tidak dalam status proses';
  END IF;

  SELECT COALESCE(SUM(jumlah), 0) INTO v_ordered
    FROM detail_pengadaan
   WHERE idpengadaan = v_idpengadaan AND idbarang = NEW.idbarang;
  IF v_ordered = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak ada pada pengadaan';
  END IF;

  SELECT COALESCE(SUM(dpr.jumlah_terima), 0) INTO v_received
    FROM detail_penerimaan dpr
    JOIN penerimaan pr ON pr.idpenerimaan = dpr.idpenerimaan
   WHERE pr.idpengadaan = v_idpengadaan
     AND pr.status <> 'B'
     AND dpr.idbarang = NEW.idbarang;
  IF v_received + NEW.jumlah_terima > v_ordered THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah terima melebihi jumlah pengadaan';
  END IF;

  SET NEW.sub_total_terima = NEW.harga_satuan_terima * NEW.jumlah_terima;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_penerimaan_bu;
DELIMITER $$
CREATE TRIGGER trg_detail_penerimaan_bu BEFORE UPDATE ON detail_penerimaan
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail penerimaan tidak boleh diubah; gunakan `retur` untuk koreksi';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_penerimaan_bd;
DELIMITER $$
CREATE TRIGGER trg_detail_penerimaan_bd BEFORE DELETE ON detail_penerimaan
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail penerimaan tidak boleh dihapus; gunakan `retur` untuk koreksi';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_penerimaan_ai;
DELIMITER $$
CREATE TRIGGER trg_detail_penerimaan_ai AFTER INSERT ON detail_penerimaan
FOR EACH ROW
BEGIN
  DECLARE v_harga_lama BIGINT;

  INSERT INTO kartu_stok (idbarang, jenis_transaksi, masuk, keluar, idtransaksi, keterangan)
  VALUES (NEW.idbarang, 'M', NEW.jumlah_terima, 0, NEW.idpenerimaan, CONCAT('Penerimaan #', NEW.idpenerimaan));

  SELECT harga INTO v_harga_lama FROM barang WHERE idbarang = NEW.idbarang;
  IF v_harga_lama <> NEW.harga_satuan_terima THEN
    SET @sumber_harga = 'penerimaan';
    UPDATE barang SET harga = NEW.harga_satuan_terima WHERE idbarang = NEW.idbarang;
    SET @sumber_harga = NULL;
  END IF;

  CALL sp_recalc_penerimaan(NEW.idpenerimaan);
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_penjualan_bi;
DELIMITER $$
CREATE TRIGGER trg_detail_penjualan_bi BEFORE INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
  DECLARE v_status CHAR(1);
  DECLARE v_stok BIGINT DEFAULT 0;

  IF NEW.jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah jual harus lebih dari 0';
  END IF;
  IF NEW.harga_pokok < 0 OR NEW.harga_satuan < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga tidak boleh negatif';
  END IF;
  IF NEW.harga_satuan < NEW.harga_pokok THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Harga jual tidak boleh di bawah harga pokok';
  END IF;

  SELECT status INTO v_status FROM penjualan WHERE idpenjualan = NEW.penjualan_idpenjualan;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penjualan tidak ditemukan';
  END IF;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penjualan tidak dalam status proses';
  END IF;

  SELECT fn_stok_barang(NEW.idbarang) INTO v_stok;
  IF v_stok < NEW.jumlah THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok barang tidak mencukupi';
  END IF;

  SET NEW.subtotal = NEW.harga_satuan * NEW.jumlah;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_penjualan_bu;
DELIMITER $$
CREATE TRIGGER trg_detail_penjualan_bu BEFORE UPDATE ON detail_penjualan
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail penjualan tidak boleh diubah; batalkan penjualan bila perlu';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_penjualan_bd;
DELIMITER $$
CREATE TRIGGER trg_detail_penjualan_bd BEFORE DELETE ON detail_penjualan
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail penjualan tidak boleh dihapus; batalkan penjualan bila perlu';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_penjualan_ai;
DELIMITER $$
CREATE TRIGGER trg_detail_penjualan_ai AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
  INSERT INTO kartu_stok (idbarang, jenis_transaksi, masuk, keluar, idtransaksi, keterangan)
  VALUES (NEW.idbarang, 'J', 0, NEW.jumlah, NEW.penjualan_idpenjualan, CONCAT('Penjualan #', NEW.penjualan_idpenjualan));
  CALL sp_recalc_penjualan(NEW.penjualan_idpenjualan);
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_retur_bi;
DELIMITER $$
CREATE TRIGGER trg_detail_retur_bi BEFORE INSERT ON detail_retur
FOR EACH ROW
BEGIN
  DECLARE v_status CHAR(1);
  DECLARE v_harga BIGINT;
  DECLARE v_sisa BIGINT DEFAULT 0;

  IF NEW.jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah `retur` harus lebih dari 0';
  END IF;

  SELECT status INTO v_status FROM `retur` WHERE idretur = NEW.idretur;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retur tidak ditemukan';
  END IF;
  IF v_status <> 'P' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retur tidak dalam status proses';
  END IF;

  SELECT harga_satuan_terima INTO v_harga
    FROM detail_penerimaan
   WHERE iddetail_penerimaan = NEW.iddetail_penerimaan;
  IF v_harga IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail penerimaan tidak ditemukan';
  END IF;

  SET v_sisa = fn_sisa_retur(NEW.iddetail_penerimaan);
  IF NEW.jumlah > v_sisa THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah `retur` melebihi sisa yang bisa diretur';
  END IF;

  SET NEW.harga_satuan = v_harga;
  SET NEW.sub_total = v_harga * NEW.jumlah;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_retur_bu;
DELIMITER $$
CREATE TRIGGER trg_detail_retur_bu BEFORE UPDATE ON detail_retur
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail `retur` tidak boleh diubah; batalkan `retur` bila perlu';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_retur_bd;
DELIMITER $$
CREATE TRIGGER trg_detail_retur_bd BEFORE DELETE ON detail_retur
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail `retur` tidak boleh dihapus; batalkan `retur` bila perlu';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_detail_retur_ai;
DELIMITER $$
CREATE TRIGGER trg_detail_retur_ai AFTER INSERT ON detail_retur
FOR EACH ROW
BEGIN
  DECLARE v_idbarang INT;

  SELECT idbarang INTO v_idbarang
    FROM detail_penerimaan
   WHERE iddetail_penerimaan = NEW.iddetail_penerimaan;

  INSERT INTO kartu_stok (idbarang, jenis_transaksi, masuk, keluar, idtransaksi, keterangan)
  VALUES (v_idbarang, 'R', 0, NEW.jumlah, NEW.idretur, CONCAT('Retur vendor #', NEW.idretur));

  CALL sp_recalc_retur(NEW.idretur);
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_kartu_stok_bi_validasi;
DELIMITER $$
CREATE TRIGGER trg_kartu_stok_bi_validasi BEFORE INSERT ON kartu_stok
FOR EACH ROW
BEGIN
  DECLARE v_stok BIGINT DEFAULT 0;
  DECLARE v_lock INT;

  IF NEW.jenis_transaksi NOT IN ('M', 'J', 'R', 'K') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jenis transaksi kartu stok tidak dikenal';
  END IF;
  IF NEW.masuk < 0 OR NEW.keluar < 0 OR (NEW.masuk = 0 AND NEW.keluar = 0) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mutasi stok harus memiliki jumlah masuk atau keluar';
  END IF;

  SELECT idbarang INTO v_lock FROM barang WHERE idbarang = NEW.idbarang FOR UPDATE;
  IF v_lock IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang untuk kartu stok tidak ditemukan';
  END IF;

  SELECT COALESCE(SUM(masuk) - SUM(keluar), 0) INTO v_stok
    FROM kartu_stok WHERE idbarang = NEW.idbarang;
  SET NEW.stock = v_stok + NEW.masuk - NEW.keluar;
  IF NEW.stock < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok tidak boleh negatif';
  END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_kartu_stok_bu;
DELIMITER $$
CREATE TRIGGER trg_kartu_stok_bu BEFORE UPDATE ON kartu_stok
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kartu stok tidak boleh diubah';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_kartu_stok_bd;
DELIMITER $$
CREATE TRIGGER trg_kartu_stok_bd BEFORE DELETE ON kartu_stok
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kartu stok tidak boleh dihapus';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_pengadaan_bd;
DELIMITER $$
CREATE TRIGGER trg_pengadaan_bd BEFORE DELETE ON pengadaan
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pengadaan tidak boleh dihapus; gunakan pembatalan';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_penerimaan_bd;
DELIMITER $$
CREATE TRIGGER trg_penerimaan_bd BEFORE DELETE ON penerimaan
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan tidak boleh dihapus; gunakan `retur` untuk koreksi';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_retur_bd;
DELIMITER $$
CREATE TRIGGER trg_retur_bd BEFORE DELETE ON `retur`
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retur tidak boleh dihapus; gunakan pembatalan';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_penjualan_bd;
DELIMITER $$
CREATE TRIGGER trg_penjualan_bd BEFORE DELETE ON penjualan
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penjualan tidak boleh dihapus; gunakan pembatalan';
END$$
DELIMITER ;

-- contoh
SET @app_user = 'Kanaka';

INSERT INTO role (idrole, nama_role, status) VALUES
  (1, 'Super Admin', 1),
  (2, 'Kasir', 1),
  (3, 'Admin Gudang', 1),
  (4, 'Manager', 1),
  (5, 'OB', 0);

INSERT INTO user (iduser, username, password, idrole, status) VALUES
  (1, 'Kanaka', '$2y$10$7VfwEQrAmznBD9cegN70ieETHVHTuzfiJh3lMGd8KahD5ntRcgc7i', 1, 1),
  (2, 'K', '$2y$10$94eBqMguWnkZFGEwcJswjulFP1/Dk7iQcU/WcIw6UquUwZgbWRBVa', 2, 1),
  (3, 'A', '$2y$10$bfOSTxMaVrS5WOogVxuDc.CtB6KnoIuPbg4.OGwpmhiHXvViCSmXO', 5, 1),
  (4, 'N', '$2y$10$rIuN.vek0c3pg0glwYA9Oe/Tna8.qdd5eopu6Cz1dcZ54wzmbyG5e', 4, 1),
  (5, 'NAKA', '$2y$10$VraeJiTrxMpCXJ/rg7ykquGR.eE9HC5jlQI.XC6sMJiDxMHyXGsBK', 3, 1),
  -- akun default untuk login
  (6, 'admin', '$2y$10$ccQPYpuoc9s.gh6yI//nWeWwnj3bCZiuZoyrC.3Da3iNfFmNGpsDG', 1, 1),
  (7, 'kasir', '$2y$10$DIveHsVX0LfCixawNp4SAeZvyNFAK/99a6uxFDwkHHC42LJtDJFeS', 2, 1),
  (8, 'gudang', '$2y$10$p5qgKmM45vzgBMtZc7a5l.koTjlha12H8Hopxwm.EhH3RRCBjx492', 3, 1),
  (9, 'manager', '$2y$10$YYfKuypzUT5lXLn5ytaBxueJPlQ/HPepB1nlX4pXoKyXsOU3GOpCK', 4, 1);

INSERT INTO satuan (idsatuan, nama_satuan, status) VALUES
  (1, 'Item', 1),
  (2, 'Kg', 1),
  (3, 'm', 1),
  (4, 'L', 1),
  (5, 'Lebar', 1);

INSERT INTO vendor (idvendor, nama_vendor, badan_hukum, status) VALUES
  (1, 'PT. Makan Sehat', 'Y', 'A'),
  (2, 'PT Menunggumu', 'N', 'A'),
  (3, 'PT Semangat Pagi', NULL, 'A'),
  (4, 'PT BESOK SENIN', 'N', 'A'),
  (5, 'PTPT', 'Y', 'A');

INSERT INTO barang (idbarang, jenis, nama, idsatuan, status, harga) VALUES
  (1, 'M', 'OREO', 1, 1, 5000),
  (2, 'A', 'Aqua', 4, 1, 3000),
  (3, 'P', 'Penggaris', 3, 1, 7000),
  (4, 'B', 'Beras', 2, 1, 50000),
  (5, 'K', 'Kabel', 3, 1, 5000),
  (6, 'N', 'Pepsodent', 1, 1, 11000),
  (7, 'N', 'Ciptaden', 1, 1, 9000),
  (8, 'J', 'Jaket', 1, 1, 11000),
  (9, 'S', 'Sepatu', 1, 1, 250000),
  (10, 'S', 'Kicau', 1, 1, 100000000);

INSERT INTO margin_penjualan (idmargin_penjualan, persen, status, iduser) VALUES
  (1, 10.00, 1, 1),
  (2, 15.00, 1, 1),
  (3, 20.00, 1, 1),
  (4, 25.00, 1, 1),
  (5, 30.00, 1, 1);

-- PO 1: OREO 100 @ 10.000 dan Aqua 100 @ 2.500
CALL sp_buat_pengadaan(1, 1, 11.00, 'PO contoh 1 - diterima penuh', @po1);
CALL sp_tambah_detail_pengadaan(@po1, 1, 100, 10000);
CALL sp_tambah_detail_pengadaan(@po1, 2, 100, 2500);
CALL sp_terima_pengadaan(@po1, 1, @r1);

-- `retur` vendor dari penerimaan 1: OREO 5 rusak, Aqua 2 rusak
CALL sp_buat_retur(@r1, 1, 'Retur contoh dari penerimaan 1', @ret1);
SET @dp_oreo = (SELECT iddetail_penerimaan FROM detail_penerimaan WHERE idpenerimaan = @r1 AND idbarang = 1);
SET @dp_aqua = (SELECT iddetail_penerimaan FROM detail_penerimaan WHERE idpenerimaan = @r1 AND idbarang = 2);
CALL sp_tambah_detail_retur(@ret1, @dp_oreo, 5, 'Barang rusak');
CALL sp_tambah_detail_retur(@ret1, @dp_aqua, 2, 'Kemasan rusak');
CALL sp_finalisasi_retur(@ret1);

-- PO 2: Beras 50 @ 45.000, Penggaris 50 @ 5.000, Pepsodent 50 @ 9.000, Ciptaden 50 @ 7.500
CALL sp_buat_pengadaan(1, 2, 11.00, 'PO contoh 2 - diterima sebagian', @po2);
CALL sp_tambah_detail_pengadaan(@po2, 4, 50, 45000);
CALL sp_tambah_detail_pengadaan(@po2, 3, 50, 5000);
CALL sp_tambah_detail_pengadaan(@po2, 6, 50, 9000);
CALL sp_tambah_detail_pengadaan(@po2, 7, 50, 7500);

-- Penerimaan sebagian PO 2: Beras 30 (sisa 20), barang lain diterima penuh
CALL sp_buat_penerimaan(@po2, 1, 'Penerimaan sebagian PO 2', @r2);
CALL sp_tambah_detail_penerimaan(@r2, 4, 30, 45000);
CALL sp_tambah_detail_penerimaan(@r2, 3, 50, 5000);
CALL sp_tambah_detail_penerimaan(@r2, 6, 50, 9000);
CALL sp_tambah_detail_penerimaan(@r2, 7, 50, 7500);
CALL sp_finalisasi_penerimaan(@r2);

-- PO 3: masih pending, belum diterima
CALL sp_buat_pengadaan(1, 3, 11.00, 'PO contoh 3 - masih pending', @po3);
CALL sp_tambah_detail_pengadaan(@po3, 5, 100, 3500);
CALL sp_tambah_detail_pengadaan(@po3, 8, 20, 89000);
CALL sp_tambah_detail_pengadaan(@po3, 9, 10, 200000);

-- Penjualan 1: OREO 10 @ margin 20%, Aqua 5 @ margin 20%
CALL sp_buat_penjualan(2, 3, 11.00, 0.00, 'Tunai', 'Penjualan contoh 1', @s1);
CALL sp_tambah_detail_penjualan(@s1, 1, 10);
CALL sp_tambah_detail_penjualan(@s1, 2, 5);
CALL sp_finalisasi_penjualan(@s1, 'Tunai', 150000);

-- Penjualan 2: Beras 5 @ margin 10%, Pepsodent 3 @ margin 10%, diskon 5%
CALL sp_buat_penjualan(2, 1, 11.00, 5.00, 'Transfer', 'Penjualan contoh 2', @s2);
CALL sp_tambah_detail_penjualan(@s2, 4, 5);
CALL sp_tambah_detail_penjualan(@s2, 6, 3);
CALL sp_finalisasi_penjualan(@s2, 'Transfer', 300000);

-- Penjualan 3: Aqua 10 @ margin 15%
CALL sp_buat_penjualan(2, 2, 11.00, 0.00, 'Tunai', 'Penjualan contoh 3', @s3);
CALL sp_tambah_detail_penjualan(@s3, 2, 10);
CALL sp_finalisasi_penjualan(@s3, 'Tunai', 32000);

SET @app_user = NULL;

select idrole, nama_role, status from role;

select * from barang;

show triggers;
