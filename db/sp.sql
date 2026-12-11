DELIMITER $$

DROP PROCEDURE IF EXISTS sp_tambah_pengadaan$$
DROP PROCEDURE IF EXISTS sp_tambah_detail_pengadaan$$
DROP PROCEDURE IF EXISTS sp_tambah_penerimaan$$
DROP PROCEDURE IF EXISTS sp_tambah_detail_penerimaan$$
DROP PROCEDURE IF EXISTS sp_tambah_penjualan$$
DROP PROCEDURE IF EXISTS sp_tambah_detail_penjualan$$
DROP PROCEDURE IF EXISTS sp_tambah_retur$$
DROP PROCEDURE IF EXISTS sp_tambah_detail_retur$$

-- =============================================
-- 1. SP TAMBAH HEADER PENGADAAN
-- =============================================
CREATE PROCEDURE sp_tambah_pengadaan(
    IN p_user_iduser INT,
    IN p_vendor_idvendor INT,
    IN p_status CHAR(1),
    OUT p_idpengadaan BIGINT
)
BEGIN
    INSERT INTO pengadaan (
        timestamp,
        user_iduser,
        status,
        vendor_idvendor,
        subtotal_nilai,
        ppn,
        total_nilai
    ) VALUES (
        CURRENT_TIMESTAMP,
        p_user_iduser,
        p_status,
        p_vendor_idvendor,
        0,
        0,
        0
    );

    SET p_idpengadaan = LAST_INSERT_ID();
END$$

-- =============================================
-- 2. SP TAMBAH DETAIL PENGADAAN & REHITUNG HEADER
-- =============================================
CREATE PROCEDURE sp_tambah_detail_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT,
    IN p_harga_satuan INT
)
BEGIN
    DECLARE v_sub_total INT DEFAULT 0;
    DECLARE v_subtotal_nilai INT DEFAULT 0;
    DECLARE v_ppn INT DEFAULT 0;
    DECLARE v_total_nilai INT DEFAULT 0;

    SET v_sub_total = p_harga_satuan * p_jumlah;

    INSERT INTO detail_pengadaan (
        harga_satuan,
        jumlah,
        sub_total,
        idbarang,
        idpengadaan
    ) VALUES (
        p_harga_satuan,
        p_jumlah,
        v_sub_total,
        p_idbarang,
        p_idpengadaan
    );

    SELECT COALESCE(SUM(sub_total), 0)
    INTO v_subtotal_nilai
    FROM detail_pengadaan
    WHERE idpengadaan = p_idpengadaan;

    SET v_ppn = fn_hitung_ppn(v_subtotal_nilai);
    SET v_total_nilai = v_subtotal_nilai + v_ppn;

    UPDATE pengadaan
    SET
        subtotal_nilai = v_subtotal_nilai,
        ppn = v_ppn,
        total_nilai = v_total_nilai
    WHERE idpengadaan = p_idpengadaan;
END$$

-- =============================================
-- 3. SP TAMBAH HEADER PENERIMAAN
-- =============================================
CREATE PROCEDURE sp_tambah_penerimaan(
    IN p_idpengadaan BIGINT,
    IN p_iduser INT,
    IN p_status CHAR(1),
    OUT p_idpenerimaan BIGINT
)
BEGIN
    INSERT INTO penerimaan (
        created_at,
        status,
        idpengadaan,
        iduser
    ) VALUES (
        CURRENT_TIMESTAMP,
        p_status,
        p_idpengadaan,
        p_iduser
    );

    SET p_idpenerimaan = LAST_INSERT_ID();
END$$

-- =============================================
-- 4. SP TAMBAH DETAIL PENERIMAAN
-- (Otomatis memicu trg_stok_penerimaan -> kartu_stok)
-- =============================================
CREATE PROCEDURE sp_tambah_detail_penerimaan(
    IN p_idpenerimaan BIGINT,
    IN p_barang_idbarang INT,
    IN p_jumlah_terima INT,
    IN p_harga_satuan_terima INT
)
BEGIN
    DECLARE v_sub_total_terima INT DEFAULT 0;

    SET v_sub_total_terima = p_harga_satuan_terima * p_jumlah_terima;

    INSERT INTO detail_penerimaan (
        idpenerimaan,
        barang_idbarang,
        jumlah_terima,
        harga_satuan_terima,
        sub_total_terima
    ) VALUES (
        p_idpenerimaan,
        p_barang_idbarang,
        p_jumlah_terima,
        p_harga_satuan_terima,
        v_sub_total_terima
    );
END$$

-- =============================================
-- 5. SP TAMBAH HEADER PENJUALAN
-- =============================================
CREATE PROCEDURE sp_tambah_penjualan(
    IN p_iduser INT,
    IN p_idmargin_penjualan INT,
    OUT p_idpenjualan INT
)
BEGIN
    INSERT INTO penjualan (
        created_at,
        subtotal_nilai,
        ppn,
        total_nilai,
        iduser,
        idmargin_penjualan
    ) VALUES (
        CURRENT_TIMESTAMP,
        0,
        0,
        0,
        p_iduser,
        p_idmargin_penjualan
    );

    SET p_idpenjualan = LAST_INSERT_ID();
END$$

-- =============================================
-- 6. SP TAMBAH DETAIL PENJUALAN & REHITUNG HEADER
-- (Memakai fn_hitung_harga_jual & fn_hitung_ppn; otomatis memicu trg_stok_penjualan)
-- =============================================
CREATE PROCEDURE sp_tambah_detail_penjualan(
    IN p_idpenjualan INT,
    IN p_idbarang INT,
    IN p_jumlah INT
)
BEGIN
    DECLARE v_harga_dasar INT DEFAULT 0;
    DECLARE v_persen_margin DOUBLE DEFAULT 0;
    DECLARE v_harga_jual INT DEFAULT 0;
    DECLARE v_subtotal_item INT DEFAULT 0;
    DECLARE v_subtotal_nilai INT DEFAULT 0;
    DECLARE v_ppn INT DEFAULT 0;
    DECLARE v_total_nilai INT DEFAULT 0;

    SELECT b.harga
    INTO v_harga_dasar
    FROM barang b
    WHERE b.idbarang = p_idbarang;

    SELECT mp.persen
    INTO v_persen_margin
    FROM penjualan pj
    JOIN margin_penjualan mp ON pj.idmargin_penjualan = mp.idmargin_penjualan
    WHERE pj.idpenjualan = p_idpenjualan;

    SET v_harga_jual = fn_hitung_harga_jual(v_harga_dasar, v_persen_margin);
    SET v_subtotal_item = v_harga_jual * p_jumlah;

    INSERT INTO detail_penjualan (
        harga_satuan,
        jumlah,
        subtotal,
        penjualan_idpenjualan,
        idbarang
    ) VALUES (
        v_harga_jual,
        p_jumlah,
        v_subtotal_item,
        p_idpenjualan,
        p_idbarang
    );

    SELECT COALESCE(SUM(subtotal), 0)
    INTO v_subtotal_nilai
    FROM detail_penjualan
    WHERE penjualan_idpenjualan = p_idpenjualan;

    SET v_ppn = fn_hitung_ppn(v_subtotal_nilai);
    SET v_total_nilai = v_subtotal_nilai + v_ppn;

    UPDATE penjualan
    SET
        subtotal_nilai = v_subtotal_nilai,
        ppn = v_ppn,
        total_nilai = v_total_nilai
    WHERE idpenjualan = p_idpenjualan;
END$$

-- =============================================
-- 7. SP TAMBAH HEADER RETUR
-- =============================================
CREATE PROCEDURE sp_tambah_retur(
    IN p_idpenerimaan BIGINT,
    IN p_iduser INT,
    OUT p_idretur BIGINT
)
BEGIN
    INSERT INTO retur (
        created_at,
        idpenerimaan,
        iduser
    ) VALUES (
        CURRENT_TIMESTAMP,
        p_idpenerimaan,
        p_iduser
    );

    SET p_idretur = LAST_INSERT_ID();
END$$

-- =============================================
-- 8. SP TAMBAH DETAIL RETUR
-- (Otomatis memicu trg_stok_retur -> kartu_stok)
-- =============================================
CREATE PROCEDURE sp_tambah_detail_retur(
    IN p_idretur BIGINT,
    IN p_iddetail_penerimaan BIGINT,
    IN p_jumlah INT,
    IN p_alasan VARCHAR(200)
)
BEGIN
    INSERT INTO detail_retur (
        jumlah,
        alasan,
        idretur,
        iddetail_penerimaan
    ) VALUES (
        p_jumlah,
        p_alasan,
        p_idretur,
        p_iddetail_penerimaan
    );
END$$

DELIMITER ;
