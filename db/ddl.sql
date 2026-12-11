-- =============================================
-- 1. TABEL MASTER
-- =============================================

CREATE TABLE role (
    idrole INT NOT NULL AUTO_INCREMENT,
    nama_role VARCHAR(100) NOT NULL,
    PRIMARY KEY (idrole)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user (
    iduser INT NOT NULL AUTO_INCREMENT,
    username VARCHAR(45) NOT NULL,
    password VARCHAR(100) NOT NULL,
    idrole INT NOT NULL,
    PRIMARY KEY (iduser),
    UNIQUE KEY uq_user_username (username),
    KEY idx_user_idrole (idrole),
    CONSTRAINT fk_user_role
        FOREIGN KEY (idrole) REFERENCES role (idrole)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE satuan (
    idsatuan INT NOT NULL AUTO_INCREMENT,
    nama_satuan VARCHAR(45) NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (idsatuan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vendor (
    idvendor INT NOT NULL AUTO_INCREMENT,
    nama_vendor VARCHAR(100) NOT NULL,
    badan_hukum CHAR(1) NOT NULL,
    status CHAR(1) NOT NULL,
    PRIMARY KEY (idvendor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE barang (
    idbarang INT NOT NULL AUTO_INCREMENT,
    jenis CHAR(1) NOT NULL,
    nama VARCHAR(45) NOT NULL,
    idsatuan INT NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    harga INT NOT NULL DEFAULT 0,
    PRIMARY KEY (idbarang),
    KEY idx_barang_idsatuan (idsatuan),
    KEY idx_barang_nama (nama),
    CONSTRAINT fk_barang_satuan
        FOREIGN KEY (idsatuan) REFERENCES satuan (idsatuan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE margin_penjualan (
    idmargin_penjualan INT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    persen DOUBLE NOT NULL,
    status TINYINT NOT NULL DEFAULT 1,
    iduser INT NOT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (idmargin_penjualan),
    KEY idx_margin_penjualan_iduser (iduser),
    CONSTRAINT fk_margin_penjualan_user
        FOREIGN KEY (iduser) REFERENCES user (iduser)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 2. TABEL TRANSAKSI & DETAIL
-- =============================================

CREATE TABLE pengadaan (
    idpengadaan BIGINT NOT NULL AUTO_INCREMENT,
    timestamp TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_iduser INT NOT NULL,
    status CHAR(1) NOT NULL,
    vendor_idvendor INT NOT NULL,
    subtotal_nilai INT NOT NULL DEFAULT 0,
    ppn INT NOT NULL DEFAULT 0,
    total_nilai INT NOT NULL DEFAULT 0,
    PRIMARY KEY (idpengadaan),
    KEY idx_pengadaan_user_iduser (user_iduser),
    KEY idx_pengadaan_vendor_idvendor (vendor_idvendor),
    CONSTRAINT fk_pengadaan_user
        FOREIGN KEY (user_iduser) REFERENCES user (iduser)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_pengadaan_vendor
        FOREIGN KEY (vendor_idvendor) REFERENCES vendor (idvendor)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detail_pengadaan (
    iddetail_pengadaan BIGINT NOT NULL AUTO_INCREMENT,
    harga_satuan INT NOT NULL,
    jumlah INT NOT NULL,
    sub_total INT NOT NULL,
    idbarang INT NOT NULL,
    idpengadaan BIGINT NOT NULL,
    PRIMARY KEY (iddetail_pengadaan),
    KEY idx_detail_pengadaan_idbarang (idbarang),
    KEY idx_detail_pengadaan_idpengadaan (idpengadaan),
    CONSTRAINT fk_detail_pengadaan_barang
        FOREIGN KEY (idbarang) REFERENCES barang (idbarang)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_detail_pengadaan_pengadaan
        FOREIGN KEY (idpengadaan) REFERENCES pengadaan (idpengadaan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penerimaan (
    idpenerimaan BIGINT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status CHAR(1) NOT NULL,
    idpengadaan BIGINT NOT NULL,
    iduser INT NOT NULL,
    PRIMARY KEY (idpenerimaan),
    KEY idx_penerimaan_idpengadaan (idpengadaan),
    KEY idx_penerimaan_iduser (iduser),
    CONSTRAINT fk_penerimaan_pengadaan
        FOREIGN KEY (idpengadaan) REFERENCES pengadaan (idpengadaan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_penerimaan_user
        FOREIGN KEY (iduser) REFERENCES user (iduser)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detail_penerimaan (
    iddetail_penerimaan BIGINT NOT NULL AUTO_INCREMENT,
    idpenerimaan BIGINT NOT NULL,
    barang_idbarang INT NOT NULL,
    jumlah_terima INT NOT NULL,
    harga_satuan_terima INT NOT NULL,
    sub_total_terima INT NOT NULL,
    PRIMARY KEY (iddetail_penerimaan),
    KEY idx_detail_penerimaan_idpenerimaan (idpenerimaan),
    KEY idx_detail_penerimaan_barang_idbarang (barang_idbarang),
    CONSTRAINT fk_detail_penerimaan_penerimaan
        FOREIGN KEY (idpenerimaan) REFERENCES penerimaan (idpenerimaan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_detail_penerimaan_barang
        FOREIGN KEY (barang_idbarang) REFERENCES barang (idbarang)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penjualan (
    idpenjualan INT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal_nilai INT NOT NULL DEFAULT 0,
    ppn INT NOT NULL DEFAULT 0,
    total_nilai INT NOT NULL DEFAULT 0,
    iduser INT NOT NULL,
    idmargin_penjualan INT NOT NULL,
    PRIMARY KEY (idpenjualan),
    KEY idx_penjualan_iduser (iduser),
    KEY idx_penjualan_idmargin_penjualan (idmargin_penjualan),
    CONSTRAINT fk_penjualan_user
        FOREIGN KEY (iduser) REFERENCES user (iduser)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_penjualan_margin
        FOREIGN KEY (idmargin_penjualan) REFERENCES margin_penjualan (idmargin_penjualan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detail_penjualan (
    iddetail_penjualan BIGINT NOT NULL AUTO_INCREMENT,
    harga_satuan INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal INT NOT NULL,
    penjualan_idpenjualan INT NOT NULL,
    idbarang INT NOT NULL,
    PRIMARY KEY (iddetail_penjualan),
    KEY idx_detail_penjualan_penjualan (penjualan_idpenjualan),
    KEY idx_detail_penjualan_idbarang (idbarang),
    CONSTRAINT fk_detail_penjualan_penjualan
        FOREIGN KEY (penjualan_idpenjualan) REFERENCES penjualan (idpenjualan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_detail_penjualan_barang
        FOREIGN KEY (idbarang) REFERENCES barang (idbarang)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE retur (
    idretur BIGINT NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idpenerimaan BIGINT NOT NULL,
    iduser INT NOT NULL,
    PRIMARY KEY (idretur),
    KEY idx_retur_idpenerimaan (idpenerimaan),
    KEY idx_retur_iduser (iduser),
    CONSTRAINT fk_retur_penerimaan
        FOREIGN KEY (idpenerimaan) REFERENCES penerimaan (idpenerimaan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_retur_user
        FOREIGN KEY (iduser) REFERENCES user (iduser)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detail_retur (
    iddetail_retur INT NOT NULL AUTO_INCREMENT,
    jumlah INT NOT NULL,
    alasan VARCHAR(200) NOT NULL,
    idretur BIGINT NOT NULL,
    iddetail_penerimaan BIGINT NOT NULL,
    PRIMARY KEY (iddetail_retur),
    KEY idx_detail_retur_idretur (idretur),
    KEY idx_detail_retur_iddetail_penerimaan (iddetail_penerimaan),
    CONSTRAINT fk_detail_retur_retur
        FOREIGN KEY (idretur) REFERENCES retur (idretur)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_detail_retur_detail_penerimaan
        FOREIGN KEY (iddetail_penerimaan) REFERENCES detail_penerimaan (iddetail_penerimaan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 3. KARTU STOK
-- =============================================

CREATE TABLE kartu_stok (
    idkartu_stok BIGINT NOT NULL AUTO_INCREMENT,
    jenis_transaksi CHAR(1) NOT NULL,
    masuk INT NOT NULL DEFAULT 0,
    keluar INT NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idtransaksi INT NOT NULL,
    idbarang INT NOT NULL,
    PRIMARY KEY (idkartu_stok),
    KEY idx_kartu_stok_idbarang (idbarang),
    KEY idx_kartu_stok_idtransaksi (idtransaksi),
    CONSTRAINT fk_kartu_stok_barang
        FOREIGN KEY (idbarang) REFERENCES barang (idbarang)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;