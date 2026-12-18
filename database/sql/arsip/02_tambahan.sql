-- =====================================================================
-- TAMBAHAN untuk db_penjualan  (aman dijalankan berulang kali)
-- Berisi: view baru untuk dashboard, view stok, trigger validasi UPDATE margin
-- =====================================================================
USE db_penjualan;

-- ---------- VIEW (tabel master) ----------
CREATE OR REPLACE VIEW v_satuan (id_satuan, nama_satuan, status) AS
SELECT idsatuan, nama_satuan, status FROM satuan;

-- ---------- VIEW (stok & penjualan barang; memakai fn_total_terjual) ----------
CREATE OR REPLACE VIEW v_stok_barang (id_barang, nama_barang, satuan, harga, stok, total_terjual) AS
SELECT b.idbarang, b.nama, s.nama_satuan, b.harga,
       IFNULL((SELECT k.stock FROM kartu_stok k
               WHERE k.idbarang = b.idbarang
               ORDER BY k.idkartu_stok DESC LIMIT 1), 0),
       fn_total_terjual(b.idbarang)
FROM   barang b
JOIN   satuan s ON s.idsatuan = b.idsatuan;

-- ---------- VIEW (transaksi pengadaan) ----------
CREATE OR REPLACE VIEW v_pengadaan (id_pengadaan, waktu, dibuat_oleh, vendor, status, subtotal, ppn, total) AS
SELECT p.idpengadaan, p.timestamp, u.username, v.nama_vendor, p.status,
       p.subtotal_nilai, p.ppn, p.total_nilai
FROM   pengadaan p
JOIN   user   u ON u.iduser   = p.user_iduser
JOIN   vendor v ON v.idvendor = p.vendor_idvendor;

CREATE OR REPLACE VIEW v_detail_pengadaan (id_detail, id_pengadaan, barang, harga_satuan, jumlah, sub_total) AS
SELECT d.iddetail_pengadaan, d.idpengadaan, b.nama, d.harga_satuan, d.jumlah, d.sub_total
FROM   detail_pengadaan d
JOIN   barang b ON b.idbarang = d.idbarang;

-- ---------- VIEW (penerimaan & retur) ----------
CREATE OR REPLACE VIEW v_penerimaan (id_penerimaan, waktu, id_pengadaan, vendor, diterima_oleh, status) AS
SELECT r.idpenerimaan, r.created_at, r.idpengadaan, v.nama_vendor, u.username, r.status
FROM   penerimaan r
JOIN   pengadaan p ON p.idpengadaan = r.idpengadaan
JOIN   vendor    v ON v.idvendor    = p.vendor_idvendor
JOIN   user      u ON u.iduser      = r.iduser;

CREATE OR REPLACE VIEW v_detail_penerimaan (id_detail, id_penerimaan, barang, jumlah_terima, harga_satuan, sub_total) AS
SELECT d.iddetail_penerimaan, d.idpenerimaan, b.nama, d.jumlah_terima,
       d.harga_satuan_terima, d.sub_total_terima
FROM   detail_penerimaan d
JOIN   barang b ON b.idbarang = d.barang_idbarang;

CREATE OR REPLACE VIEW v_retur (id_retur, waktu, id_penerimaan, dibuat_oleh) AS
SELECT r.idretur, r.created_at, r.idpenerimaan, u.username
FROM   retur r
JOIN   user  u ON u.iduser = r.iduser;

CREATE OR REPLACE VIEW v_detail_retur (id_detail, id_retur, barang, jumlah, alasan) AS
SELECT dr.iddetail_retur, dr.idretur, b.nama, dr.jumlah, dr.alasan
FROM   detail_retur dr
JOIN   detail_penerimaan dp ON dp.iddetail_penerimaan = dr.iddetail_penerimaan
JOIN   barang b             ON b.idbarang             = dp.barang_idbarang;

-- ---------- VIEW (penjualan) ----------
CREATE OR REPLACE VIEW v_penjualan (id_penjualan, waktu, kasir, margin_persen, subtotal, ppn, total) AS
SELECT j.idpenjualan, j.created_at, u.username, m.persen,
       j.subtotal_nilai, j.ppn, j.total_nilai
FROM   penjualan j
JOIN   user u             ON u.iduser = j.iduser
JOIN   margin_penjualan m ON m.idmargin_penjualan = j.idmargin_penjualan;

CREATE OR REPLACE VIEW v_detail_penjualan (id_detail, id_penjualan, barang, harga_satuan, jumlah, subtotal) AS
SELECT d.iddetail_penjualan, d.penjualan_idpenjualan, b.nama, d.harga_satuan, d.jumlah, d.subtotal
FROM   detail_penjualan d
JOIN   barang b ON b.idbarang = d.idbarang;

-- ---------- VIEW (kartu stok & riwayat harga) ----------
CREATE OR REPLACE VIEW v_kartu_stok (id_kartu, waktu, barang, jenis_transaksi, masuk, keluar, stok, id_transaksi) AS
SELECT k.idkartu_stok, k.created_at, b.nama, k.jenis_transaksi, k.masuk, k.keluar, k.stock, k.idtransaksi
FROM   kartu_stok k
JOIN   barang b ON b.idbarang = k.idbarang;

CREATE OR REPLACE VIEW v_log_harga_barang (id_log, waktu, barang, harga_lama, harga_baru, oleh) AS
SELECT l.idlog, l.waktu, IFNULL(b.nama, CONCAT('#', l.idbarang)), l.harga_lama, l.harga_baru, l.oleh
FROM   log_harga_barang l
LEFT JOIN barang b ON b.idbarang = l.idbarang;

-- ---------- VIEW (ringkasan kartu dashboard, satu baris) ----------
CREATE OR REPLACE VIEW v_dashboard_ringkasan
 (total_barang, barang_aktif, total_vendor, total_user, jumlah_pengadaan, nilai_pengadaan,
  jumlah_penjualan, omzet_penjualan, barang_stok_habis) AS
SELECT (SELECT COUNT(*) FROM barang),
       (SELECT COUNT(*) FROM barang WHERE status = 1),
       (SELECT COUNT(*) FROM vendor),
       (SELECT COUNT(*) FROM user),
       (SELECT COUNT(*) FROM pengadaan),
       (SELECT IFNULL(SUM(total_nilai), 0) FROM pengadaan),
       (SELECT COUNT(*) FROM penjualan),
       (SELECT IFNULL(SUM(total_nilai), 0) FROM penjualan),
       (SELECT COUNT(*) FROM v_stok_barang WHERE stok <= 0);

-- ---------- TRIGGER tambahan: margin juga divalidasi saat UPDATE ----------
-- (trigger BEFORE INSERT milik Anda hanya melindungi INSERT; UPDATE masih bisa lolos)
DROP TRIGGER IF EXISTS trg_margin_bu_validasi;
DELIMITER $$
CREATE TRIGGER trg_margin_bu_validasi
BEFORE UPDATE ON margin_penjualan
FOR EACH ROW
BEGIN
    IF NEW.persen < 0 OR NEW.persen > 100 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Persen margin harus antara 0 sampai 100';
    END IF;
END $$
DELIMITER ;

-- ---------- (OPSIONAL) akun khusus dashboard: hanya boleh SELECT pada view ----------
-- Jalankan sebagai root, lalu isi DBV_USER / DBV_PASS di php/db.php
-- CREATE USER IF NOT EXISTS 'dashboard'@'localhost' IDENTIFIED BY 'ganti_password_ini';
-- GRANT SELECT ON db_penjualan.v_role               TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_user               TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_satuan             TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_vendor             TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_barang             TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_margin_penjualan   TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_stok_barang        TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_pengadaan          TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_detail_pengadaan   TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_penerimaan         TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_detail_penerimaan  TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_retur              TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_detail_retur       TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_penjualan          TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_detail_penjualan   TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_kartu_stok         TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_log_harga_barang   TO 'dashboard'@'localhost';
-- GRANT SELECT ON db_penjualan.v_dashboard_ringkasan TO 'dashboard'@'localhost';
-- FLUSH PRIVILEGES;
