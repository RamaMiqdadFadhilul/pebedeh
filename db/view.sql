-- =============================================
-- 1. VIEW TABEL MASTER (6 VIEW)
-- =============================================

CREATE OR REPLACE VIEW v_role AS
SELECT
    r.nama_role
FROM role r;

CREATE OR REPLACE VIEW v_user AS
SELECT
    u.username,
    r.nama_role
FROM user u
JOIN role r ON u.idrole = r.idrole;

CREATE OR REPLACE VIEW v_satuan AS
SELECT
    s.nama_satuan,
    s.status
FROM satuan s;

CREATE OR REPLACE VIEW v_vendor AS
SELECT
    v.idvendor,
    v.nama_vendor,
    v.badan_hukum,
    v.status
FROM vendor v;

CREATE OR REPLACE VIEW v_barang AS
SELECT
    b.idbarang,
    b.jenis,
    b.nama,
    b.idsatuan,
    s.nama_satuan,
    b.status,
    b.harga
FROM barang b
JOIN satuan s ON b.idsatuan = s.idsatuan;

CREATE OR REPLACE VIEW v_margin_penjualan AS
SELECT
    mp.idmargin_penjualan,
    mp.created_at,
    mp.persen,
    mp.status,
    mp.iduser,
    u.username
FROM margin_penjualan mp
JOIN user u ON mp.iduser = u.iduser;

-- =============================================
-- 2. VIEW TABEL TRANSAKSI & DETAIL (8 VIEW)
-- =============================================

CREATE OR REPLACE VIEW v_pengadaan AS
SELECT
    p.idpengadaan,
    p.timestamp,
    p.user_iduser,
    u.username,
    p.status,
    p.vendor_idvendor,
    v.nama_vendor,
    v.badan_hukum,
    p.subtotal_nilai,
    p.ppn,
    p.total_nilai,
    COALESCE(dp_total.qty_dipesan, 0) AS qty_dipesan,
    COALESCE(dp_received.qty_diterima, 0) AS qty_diterima,
    CASE
        WHEN COALESCE(dp_received.qty_diterima, 0) = 0 THEN 'Menunggu Penerimaan'
        WHEN COALESCE(dp_received.qty_diterima, 0) < COALESCE(dp_total.qty_dipesan, 0) THEN 'Diterima Sebagian'
        ELSE 'Selesai Diterima'
    END AS status_penerimaan
FROM pengadaan p
JOIN user u ON p.user_iduser = u.iduser
JOIN vendor v ON p.vendor_idvendor = v.idvendor
LEFT JOIN (
    SELECT idpengadaan, SUM(jumlah) AS qty_dipesan
    FROM detail_pengadaan
    GROUP BY idpengadaan
) dp_total ON dp_total.idpengadaan = p.idpengadaan
LEFT JOIN (
    SELECT pr.idpengadaan, SUM(dpr.jumlah_terima) AS qty_diterima
    FROM penerimaan pr
    JOIN detail_penerimaan dpr ON dpr.idpenerimaan = pr.idpenerimaan
    GROUP BY pr.idpengadaan
) dp_received ON dp_received.idpengadaan = p.idpengadaan;

CREATE OR REPLACE VIEW v_detail_pengadaan AS
SELECT
    dp.iddetail_pengadaan,
    dp.harga_satuan,
    dp.jumlah,
    dp.sub_total,
    dp.idbarang,
    b.nama AS nama_barang,
    b.idsatuan,
    s.nama_satuan,
    dp.idpengadaan,
    p.timestamp AS tanggal_pengadaan,
    p.status AS status_pengadaan,
    p.vendor_idvendor,
    v.nama_vendor,
    COALESCE(dp_received.qty_diterima, 0) AS qty_diterima
FROM detail_pengadaan dp
JOIN barang b ON dp.idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan
JOIN pengadaan p ON dp.idpengadaan = p.idpengadaan
JOIN vendor v ON p.vendor_idvendor = v.idvendor
LEFT JOIN (
    SELECT
        pr.idpengadaan,
        dpr.barang_idbarang,
        SUM(dpr.jumlah_terima) AS qty_diterima
    FROM penerimaan pr
    JOIN detail_penerimaan dpr ON dpr.idpenerimaan = pr.idpenerimaan
    GROUP BY pr.idpengadaan, dpr.barang_idbarang
) dp_received
    ON dp_received.idpengadaan = dp.idpengadaan
    AND dp_received.barang_idbarang = dp.idbarang;

CREATE OR REPLACE VIEW v_penerimaan AS
SELECT
    pr.idpenerimaan,
    pr.created_at,
    pr.status,
    pr.idpengadaan,
    p.vendor_idvendor,
    v.nama_vendor,
    pr.iduser,
    u.username
FROM penerimaan pr
JOIN pengadaan p ON pr.idpengadaan = p.idpengadaan
JOIN vendor v ON p.vendor_idvendor = v.idvendor
JOIN user u ON pr.iduser = u.iduser;

CREATE OR REPLACE VIEW v_detail_penerimaan AS
SELECT
    dpr.iddetail_penerimaan,
    dpr.idpenerimaan,
    pr.created_at AS tanggal_penerimaan,
    pr.status AS status_penerimaan,
    dpr.barang_idbarang,
    b.nama AS nama_barang,
    b.idsatuan,
    s.nama_satuan,
    dpr.jumlah_terima,
    dpr.harga_satuan_terima,
    dpr.sub_total_terima
FROM detail_penerimaan dpr
JOIN penerimaan pr ON dpr.idpenerimaan = pr.idpenerimaan
JOIN barang b ON dpr.barang_idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;

CREATE OR REPLACE VIEW v_penjualan AS
SELECT
    pj.idpenjualan,
    pj.created_at,
    pj.subtotal_nilai,
    pj.ppn,
    pj.total_nilai,
    pj.iduser,
    u.username,
    pj.idmargin_penjualan,
    mp.persen AS persen_margin
FROM penjualan pj
JOIN user u ON pj.iduser = u.iduser
JOIN margin_penjualan mp ON pj.idmargin_penjualan = mp.idmargin_penjualan;

CREATE OR REPLACE VIEW v_detail_penjualan AS
SELECT
    dpj.iddetail_penjualan,
    dpj.harga_satuan,
    dpj.jumlah,
    dpj.subtotal,
    dpj.penjualan_idpenjualan,
    pj.created_at AS tanggal_penjualan,
    dpj.idbarang,
    b.nama AS nama_barang,
    b.idsatuan,
    s.nama_satuan
FROM detail_penjualan dpj
JOIN penjualan pj ON dpj.penjualan_idpenjualan = pj.idpenjualan
JOIN barang b ON dpj.idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;

CREATE OR REPLACE VIEW v_retur AS
SELECT
    r.idretur,
    r.created_at,
    r.idpenerimaan,
    pr.idpengadaan,
    p.vendor_idvendor,
    v.nama_vendor,
    r.iduser,
    u.username
FROM retur r
JOIN penerimaan pr ON r.idpenerimaan = pr.idpenerimaan
JOIN pengadaan p ON pr.idpengadaan = p.idpengadaan
JOIN vendor v ON p.vendor_idvendor = v.idvendor
JOIN user u ON r.iduser = u.iduser;

CREATE OR REPLACE VIEW v_detail_retur AS
SELECT
    dr.iddetail_retur,
    dr.jumlah,
    dr.alasan,
    dr.idretur,
    r.created_at AS tanggal_retur,
    dr.iddetail_penerimaan,
    dpr.idpenerimaan,
    dpr.barang_idbarang,
    b.nama AS nama_barang,
    b.idsatuan,
    s.nama_satuan,
    dpr.harga_satuan_terima
FROM detail_retur dr
JOIN retur r ON dr.idretur = r.idretur
JOIN detail_penerimaan dpr ON dr.iddetail_penerimaan = dpr.iddetail_penerimaan
JOIN barang b ON dpr.barang_idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;

-- =============================================
-- 3. VIEW KARTU STOK (1 VIEW)
-- =============================================

CREATE OR REPLACE VIEW v_kartu_stok AS
SELECT
    ks.idkartu_stok,
    ks.jenis_transaksi,
    ks.masuk,
    ks.keluar,
    ks.stock,
    ks.created_at,
    ks.idtransaksi,
    ks.idbarang,
    b.nama AS nama_barang,
    b.idsatuan,
    s.nama_satuan
FROM kartu_stok ks
JOIN barang b ON ks.idbarang = b.idbarang
JOIN satuan s ON b.idsatuan = s.idsatuan;
