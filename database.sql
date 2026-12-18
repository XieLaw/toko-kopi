CREATE DATABASE IF NOT EXISTS db_toko_kopi
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE db_toko_kopi;

CREATE TABLE IF NOT EXISTS users (
    id INT NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pesanan (
    id_pesanan INT NOT NULL AUTO_INCREMENT,
    nama_penerima VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    no_whatsapp VARCHAR(20) NOT NULL,
    metode_pembayaran VARCHAR(50) DEFAULT 'Transfer Bank / COD',
    total_harga INT NOT NULL,
    status_pesanan VARCHAR(30) DEFAULT 'Menunggu Konfirmasi',
    tanggal_pesan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pesanan)
) ENGINE=InnoDB;

SET @kolom_id_user_ada = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pesanan'
      AND COLUMN_NAME = 'id_user'
);
SET @sql_migrasi_id_user = IF(
    @kolom_id_user_ada = 0,
    'ALTER TABLE pesanan ADD COLUMN id_user INT NULL AFTER id_pesanan',
    'SELECT 1'
);
PREPARE migrasi_id_user FROM @sql_migrasi_id_user;
EXECUTE migrasi_id_user;
DEALLOCATE PREPARE migrasi_id_user;

CREATE TABLE IF NOT EXISTS detail_pesanan (
    id_detail INT NOT NULL AUTO_INCREMENT,
    id_pesanan INT NOT NULL,
    id_produk INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal INT NOT NULL,
    PRIMARY KEY (id_detail),
    KEY idx_detail_pesanan (id_pesanan)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pesan_kontak (
    id_pesan INT NOT NULL AUTO_INCREMENT,
    nama_pengirim VARCHAR(100) NOT NULL,
    isi_pesan TEXT NOT NULL,
    tanggal_kirim TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pesan)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS produk (
    id_produk INT NOT NULL AUTO_INCREMENT,
    nama_produk VARCHAR(100) NOT NULL,
    jenis ENUM('Arabika', 'Robusta') NOT NULL,
    roasting ENUM('Light', 'Medium', 'Dark') NOT NULL,
    asal_daerah VARCHAR(100) NOT NULL,
    berat_gram INT DEFAULT 500,
    harga INT NOT NULL,
    deskripsi TEXT,
    catatan_rasa VARCHAR(180) NOT NULL DEFAULT '',
    gambar VARCHAR(255) NOT NULL DEFAULT '',
    stok INT NOT NULL DEFAULT 0,
    is_unggulan TINYINT(1) DEFAULT 0,
    PRIMARY KEY (id_produk)
) ENGINE=InnoDB;

SET @kolom_produk_ada = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'produk'
      AND COLUMN_NAME = 'stok'
);
SET @sql_migrasi_stok = IF(
    @kolom_produk_ada = 0,
    'ALTER TABLE produk ADD COLUMN stok INT NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE migrasi_stok FROM @sql_migrasi_stok;
EXECUTE migrasi_stok;
DEALLOCATE PREPARE migrasi_stok;

SET @kolom_rasa_ada = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'produk'
      AND COLUMN_NAME = 'catatan_rasa'
);
SET @sql_migrasi_rasa = IF(
    @kolom_rasa_ada = 0,
    CONCAT('ALTER TABLE produk ADD COLUMN catatan_rasa VARCHAR(180) NOT NULL DEFAULT ', QUOTE('')),
    'SELECT 1'
);
PREPARE migrasi_rasa FROM @sql_migrasi_rasa;
EXECUTE migrasi_rasa;
DEALLOCATE PREPARE migrasi_rasa;

SET @kolom_gambar_ada = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'produk'
      AND COLUMN_NAME = 'gambar'
);
SET @sql_migrasi_gambar = IF(
    @kolom_gambar_ada = 0,
    CONCAT('ALTER TABLE produk ADD COLUMN gambar VARCHAR(255) NOT NULL DEFAULT ', QUOTE('')),
    'SELECT 1'
);
PREPARE migrasi_gambar FROM @sql_migrasi_gambar;
EXECUTE migrasi_gambar;
DEALLOCATE PREPARE migrasi_gambar;

ALTER TABLE produk ALTER berat_gram SET DEFAULT 500;

INSERT INTO produk
    (id_produk, nama_produk, jenis, roasting, asal_daerah, berat_gram, harga, deskripsi, catatan_rasa, gambar, stok, is_unggulan)
VALUES
    (1, 'Arabika Gayo', 'Arabika', 'Medium', 'Dataran Tinggi Gayo, Aceh', 500, 75000,
     'Kopi arabika dari Dataran Tinggi Gayo, Aceh, yang dikenal punya body (kekentalan rasa) tebal, keasaman lembut, dan aroma rempah serta cokelat yang hangat.',
     'Asam lembut, Body tebal, Rempah & cokelat', 'images/arabika-gayo.svg', 0, 1),
    (2, 'Robusta Lampung', 'Robusta', 'Dark', 'Lampung Barat', 500, 55000,
     'Robusta dari Lampung dengan rasa kopi yang kuat, pahit yang mantap, dan sentuhan kacang sangrai untuk seduhan yang berkarakter.',
     'Asam rendah, Body tebal, Kacang sangrai', 'images/robusta-lampung.svg', 0, 1),
    (3, 'Arabika Toraja', 'Arabika', 'Medium', 'Tana Toraja', 500, 85000,
     'Arabika Toraja dengan karakter rempah yang lembut, rasa karamel, dan keasaman rendah yang nyaman dinikmati.',
     'Asam rendah, Body medium, Rempah & karamel', 'images/arabika-toraja.svg', 0, 1),
    (4, 'Arabika Flores', 'Arabika', 'Light', 'Bajawa, Flores', 500, 80000,
     'Arabika Flores dari Bajawa yang menghadirkan sensasi buah segar dan aroma manis vanila dalam seduhan yang ringan.',
     'Asam segar, Body ringan, Buah & vanila', 'images/arabika-flores.svg', 0, 0),
    (5, 'Arabika Kintamani', 'Arabika', 'Light', 'Kintamani, Bali', 500, 82000,
     'Arabika Kintamani dengan cita rasa citrus yang segar, bersih, dan ringan untuk dinikmati kapan saja.',
     'Asam citrus, Body ringan, Segar & bersih', 'images/arabika-kintamani.svg', 0, 0),
    (6, 'Robusta Temanggung', 'Robusta', 'Dark', 'Temanggung, Jawa Tengah', 500, 58000,
     'Robusta Temanggung dengan aroma tembakau khas, rasa pahit yang kuat, dan crema tebal.',
     'Asam rendah, Body tebal, Tembakau', 'images/robusta-temanggung.svg', 0, 0)
ON DUPLICATE KEY UPDATE id_produk = VALUES(id_produk);

UPDATE produk SET berat_gram = 500 WHERE id_produk BETWEEN 1 AND 6;
UPDATE produk SET asal_daerah = 'Dataran Tinggi Gayo, Aceh',
    deskripsi = 'Kopi arabika dari Dataran Tinggi Gayo, Aceh, yang dikenal punya body (kekentalan rasa) tebal, keasaman lembut, dan aroma rempah serta cokelat yang hangat.',
    catatan_rasa = 'Asam lembut, Body tebal, Rempah & cokelat',
    gambar = 'images/arabika-gayo.svg' WHERE id_produk = 1;
UPDATE produk SET deskripsi = 'Robusta dari Lampung dengan rasa kopi yang kuat, pahit yang mantap, dan sentuhan kacang sangrai untuk seduhan yang berkarakter.',
    catatan_rasa = 'Asam rendah, Body tebal, Kacang sangrai',
    gambar = 'images/robusta-lampung.svg' WHERE id_produk = 2;
UPDATE produk SET deskripsi = 'Arabika Toraja dengan karakter rempah yang lembut, rasa karamel, dan keasaman rendah yang nyaman dinikmati.',
    catatan_rasa = 'Asam rendah, Body medium, Rempah & karamel',
    gambar = 'images/arabika-toraja.svg' WHERE id_produk = 3;
UPDATE produk SET deskripsi = 'Arabika Flores dari Bajawa yang menghadirkan sensasi buah segar dan aroma manis vanila dalam seduhan yang ringan.',
    catatan_rasa = 'Asam segar, Body ringan, Buah & vanila',
    gambar = 'images/arabika-flores.svg' WHERE id_produk = 4;
UPDATE produk SET deskripsi = 'Arabika Kintamani dengan cita rasa citrus yang segar, bersih, dan ringan untuk dinikmati kapan saja.',
    catatan_rasa = 'Asam citrus, Body ringan, Segar & bersih',
    gambar = 'images/arabika-kintamani.svg' WHERE id_produk = 5;
UPDATE produk SET deskripsi = 'Robusta Temanggung dengan aroma tembakau khas, rasa pahit yang kuat, dan crema tebal.',
    catatan_rasa = 'Asam rendah, Body tebal, Tembakau',
    gambar = 'images/robusta-temanggung.svg' WHERE id_produk = 6;
