DELIMITER $$

DROP TRIGGER IF EXISTS trg_stok_penerimaan$$
DROP TRIGGER IF EXISTS trg_stok_penjualan$$
DROP TRIGGER IF EXISTS trg_stok_retur$$

-- =============================================
-- 1. TRIGGER AFTER INSERT DETAIL PENERIMAAN
-- =============================================
-- Mencatat barang masuk ke kartu_stok dan menghitung saldo stock terbaru
CREATE TRIGGER trg_stok_penerimaan
AFTER INSERT ON detail_penerimaan
FOR EACH ROW
BEGIN
    DECLARE v_stok_sebelumnya INT DEFAULT 0;
    DECLARE v_stok_terbaru INT DEFAULT 0;

    SELECT COALESCE(SUM(masuk) - SUM(keluar), 0)
    INTO v_stok_sebelumnya
    FROM kartu_stok
    WHERE idbarang = NEW.barang_idbarang;

    SET v_stok_terbaru = v_stok_sebelumnya + NEW.jumlah_terima;

    INSERT INTO kartu_stok (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        created_at,
        idtransaksi,
        idbarang
    ) VALUES (
        'M',
        NEW.jumlah_terima,
        0,
        v_stok_terbaru,
        CURRENT_TIMESTAMP,
        NEW.idpenerimaan,
        NEW.barang_idbarang
    );
END$$

-- =============================================
-- 2. TRIGGER AFTER INSERT DETAIL PENJUALAN
-- =============================================
-- Mencatat barang keluar ke kartu_stok dan mengurangi saldo stock.
-- Jika stok tidak cukup, transaksi ditolak (SIGNAL) sehingga stok tidak bisa negatif
CREATE TRIGGER trg_stok_penjualan
AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
    DECLARE v_stok_sebelumnya INT DEFAULT 0;
    DECLARE v_stok_terbaru INT DEFAULT 0;

    SELECT COALESCE(SUM(masuk) - SUM(keluar), 0)
    INTO v_stok_sebelumnya
    FROM kartu_stok
    WHERE idbarang = NEW.idbarang;

    SET v_stok_terbaru = v_stok_sebelumnya - NEW.jumlah;

    IF v_stok_terbaru < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stok tidak cukup untuk transaksi ini';
    END IF;

    INSERT INTO kartu_stok (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        created_at,
        idtransaksi,
        idbarang
    ) VALUES (
        'K',
        0,
        NEW.jumlah,
        v_stok_terbaru,
        CURRENT_TIMESTAMP,
        NEW.penjualan_idpenjualan,
        NEW.idbarang
    );
END$$

-- =============================================
-- 3. TRIGGER AFTER INSERT DETAIL RETUR
-- =============================================
-- Mengambil idbarang dari detail_penerimaan lalu mencatat barang keluar retur ke kartu_stok
CREATE TRIGGER trg_stok_retur
AFTER INSERT ON detail_retur
FOR EACH ROW
BEGIN
    DECLARE v_idbarang INT;
    DECLARE v_stok_sebelumnya INT DEFAULT 0;
    DECLARE v_stok_terbaru INT DEFAULT 0;

    SELECT barang_idbarang
    INTO v_idbarang
    FROM detail_penerimaan
    WHERE iddetail_penerimaan = NEW.iddetail_penerimaan;

    SELECT COALESCE(SUM(masuk) - SUM(keluar), 0)
    INTO v_stok_sebelumnya
    FROM kartu_stok
    WHERE idbarang = v_idbarang;

    SET v_stok_terbaru = v_stok_sebelumnya - NEW.jumlah;

    IF v_stok_terbaru < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stok tidak cukup untuk transaksi ini';
    END IF;

    INSERT INTO kartu_stok (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        created_at,
        idtransaksi,
        idbarang
    ) VALUES (
        'R',
        0,
        NEW.jumlah,
        v_stok_terbaru,
        CURRENT_TIMESTAMP,
        NEW.idretur,
        v_idbarang
    );
END$$

DELIMITER ;
