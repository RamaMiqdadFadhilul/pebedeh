DELIMITER $$

DROP FUNCTION IF EXISTS fn_hitung_ppn$$
DROP FUNCTION IF EXISTS fn_hitung_harga_jual$$

-- =============================================
-- 1. FUNCTION HITUNG PPN (TARIF TETAP 0.11)
-- =============================================
CREATE FUNCTION fn_hitung_ppn(
    p_nilai INT
) RETURNS INT
DETERMINISTIC
BEGIN
    RETURN ROUND(p_nilai * 0.11);
END$$

-- =============================================
-- 2. FUNCTION HITUNG HARGA JUAL
-- =============================================
-- Menghitung harga jual dari harga dasar barang + persentase margin penjualan
CREATE FUNCTION fn_hitung_harga_jual(
    p_harga_dasar INT,
    p_persen_margin DOUBLE
) RETURNS INT
DETERMINISTIC
BEGIN
    RETURN ROUND(p_harga_dasar + (p_harga_dasar * (p_persen_margin / 100)));
END$$

DELIMITER ;