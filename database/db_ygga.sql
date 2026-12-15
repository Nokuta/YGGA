-- database/db_ygga.sql
-- Table structure and sample data for the YGGA information system (MySQL / MariaDB, InnoDB).
--
-- Notes:
-- - Import with: mysql -u root < db_ygga.sql   (or use phpMyAdmin > Import). The script creates the database itself.
-- - Six tables: users, games, game_accounts, orders, payments, complaints.
-- - Every foreign key uses ON DELETE RESTRICT, so data used by a transaction cannot be deleted by accident.
-- - Sample login accounts (all passwords are stored as password_hash):
--     owner@ygga.test     / Owner123!
--     staff@ygga.test     / Staff123!
--     customer@ygga.test  / Customer123!   (also dewi@ygga.test; rizky@ygga.test is a deactivated account)
-- - The sample game credentials in game_accounts.kredensial_enc were encrypted with the APP_SECRET value
--   found in config/database.php. If you change APP_SECRET, add the accounts again from owner/kelola_akun.php.
-- - Sample order codes use the form ORD-SEED-000N so they never collide with real codes (ORD-YYYYMMDD-NNNN).

CREATE DATABASE IF NOT EXISTS db_ygga CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_ygga;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS complaints;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS game_accounts;
DROP TABLE IF EXISTS games;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_lengkap  VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL,
    no_hp         VARCHAR(20)  NOT NULL,
    password      VARCHAR(255) NOT NULL,
    role          ENUM('owner','staff','customer') NOT NULL DEFAULT 'customer',
    status_akun   ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE games (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_game   VARCHAR(100) NOT NULL,
    genre       VARCHAR(50) NULL,
    platform    VARCHAR(50) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_games_nama (nama_game)
) ENGINE=InnoDB;

CREATE TABLE game_accounts (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_akun       VARCHAR(20)  NOT NULL,
    game_id         INT UNSIGNED NOT NULL,
    judul_listing   VARCHAR(150) NOT NULL,
    level_rank      VARCHAR(60)  NULL,
    deskripsi       TEXT NULL,
    harga           DECIMAL(12,2) NOT NULL,
    foto            VARCHAR(255) NULL,
    kredensial_enc  TEXT NOT NULL,
    status          ENUM('tersedia','dipesan','terjual','ditangguhkan') NOT NULL DEFAULT 'tersedia',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_accounts_kode (kode_akun),
    KEY idx_accounts_status (status),
    CONSTRAINT fk_accounts_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_order       VARCHAR(20) NOT NULL,
    user_id          INT UNSIGNED NOT NULL,
    account_id       INT UNSIGNED NOT NULL,
    harga_saat_beli  DECIMAL(12,2) NOT NULL,
    tanggal_order    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    batas_bayar      DATETIME NOT NULL,
    status_order     ENUM('pending','lunas','selesai','batal') NOT NULL DEFAULT 'pending',
    PRIMARY KEY (id),
    UNIQUE KEY uk_orders_kode (kode_order),
    KEY idx_orders_status (status_order),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_orders_account FOREIGN KEY (account_id) REFERENCES game_accounts (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id            INT UNSIGNED NOT NULL,
    tanggal_bayar       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    metode              ENUM('transfer_bank','qris','ewallet') NOT NULL,
    nominal             DECIMAL(12,2) NOT NULL,
    bukti_transfer      VARCHAR(255) NULL,
    status_bayar        ENUM('menunggu_verifikasi','lunas','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
    catatan_verifikasi  TEXT NULL,
    verified_by         INT UNSIGNED NULL,
    verified_at         DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_payments_status (status_bayar),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_payments_verifier FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE complaints (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    order_id        INT UNSIGNED NOT NULL,
    judul_keluhan   VARCHAR(150) NOT NULL,
    deskripsi       TEXT NOT NULL,
    status_keluhan  ENUM('menunggu','diproses','selesai') NOT NULL DEFAULT 'menunggu',
    tanggapan       TEXT NULL,
    handled_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_complaints_status (status_keluhan),
    CONSTRAINT fk_complaints_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_complaints_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_complaints_handler FOREIGN KEY (handled_by) REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (id, nama_lengkap, email, no_hp, password, role, status_akun, created_at) VALUES
(1,'Yang Pemilik','owner@ygga.test','081200000001','$2y$10$Dl71SZu/88hOAantjG/63eLDxWl4sJZMF1Oy4fgbeI9xLbzRvanZe','owner','aktif',NOW() - INTERVAL 60 DAY),
(2,'Sari Kasir','staff@ygga.test','081200000002','$2y$10$g9MW8Mz2zFeTzIdOPEiWY.MKtJre4TvOe2y5ieaFvudV9MNvy5JKO','staff','aktif',NOW() - INTERVAL 55 DAY),
(3,'Budi Pembeli','customer@ygga.test','081200000003','$2y$10$eziCJVaudlkf9LL3PY8W5uFMenls9AlcOR/N88yirDLff3lt5b1oa','customer','aktif',NOW() - INTERVAL 30 DAY),
(4,'Dewi Gamer','dewi@ygga.test','081200000004','$2y$10$eziCJVaudlkf9LL3PY8W5uFMenls9AlcOR/N88yirDLff3lt5b1oa','customer','aktif',NOW() - INTERVAL 20 DAY),
(5,'Rizky Nonaktif','rizky@ygga.test','081200000005','$2y$10$eziCJVaudlkf9LL3PY8W5uFMenls9AlcOR/N88yirDLff3lt5b1oa','customer','nonaktif',NOW() - INTERVAL 15 DAY);

INSERT INTO games (id, nama_game, genre, platform) VALUES
(1,'Mobile Legends','MOBA','Mobile'),
(2,'Genshin Impact','Action RPG','Mobile / PC'),
(3,'Valorant','FPS','PC'),
(4,'PUBG Mobile','Battle Royale','Mobile'),
(5,'Free Fire','Battle Royale','Mobile');

INSERT INTO game_accounts (id, kode_akun, game_id, judul_listing, level_rank, deskripsi, harga, foto, kredensial_enc, status) VALUES
(1,'YGGA-0001',1,'Mobile Legends Mythical Glory 120 Skin','Mythical Glory','Mythical Glory, 120 skin termasuk 8 skin Epic dan 3 skin Legend. 85 hero. Emblem Tier 3 lengkap. Akun bersih, belum pernah di-banned.',1850000.00,NULL,'XifmTyMN1hjj+WmkrREBjlFxxKBx92+PzFWdQKYGpOnIT6KAAzYXQyMJLg4sqKdPqoNRvWV1r9WbMFUJaKy0Ik9wdBoewaUpYDFo7FW/','tersedia'),
(2,'YGGA-0002',1,'Mobile Legends Epic Starter 40 Skin','Epic II','Epic II, 40 skin, 60 hero. Cocok untuk pemain baru yang ingin langsung rank tinggi.',450000.00,NULL,'h69Js4ZyWDGkefLvILyukB8ddTC/4DF/tmDOQOWEx4ZNEtUEcMsv7Z2pajT3bcxoiDsAykkhqARnJfqOge5T1XuPnaiqHD9YtVJ58dY=','tersedia'),
(3,'YGGA-0003',2,'Genshin Impact AR 58 Karakter 5 Bintang','AR 58','AR 58, 9 karakter bintang 5 (Raiden, Zhongli, Nahida), 4 senjata signature. Primogem 12.000.',3200000.00,NULL,'oYCc+cJmlh3qkK12dswnaWyRs9T4TQgv678KlvV+c93gNz8gzQ/rP1TOwgi5EGoeSaj2W4BbQY/xaNV4zae9qCcaWNmrbY545HCE','tersedia'),
(4,'YGGA-0004',2,'Genshin Impact AR 45 Starter','AR 45','AR 45, 4 karakter bintang 5, region Mondstadt hingga Sumeru terbuka.',950000.00,NULL,'Raopivz6lRs6U3cmBeUR97FTTyaE0Is6RzqX/XdSZsK0WT35BBMcshEUC9wSHPewKFdEJ/z5KGiLK9Y8/E4iq03G+09701YHh7zI','dipesan'),
(5,'YGGA-0005',3,'Valorant Immortal Full Skin Vandal','Immortal 2','Immortal 2, 25 skin termasuk Reaver Vandal dan Prime Phantom. Region Asia Tenggara.',2750000.00,NULL,'4fkZ6P0tTaoEdhBIp0D1Gt5N77NmgiDOOwejlreCD/tqwjl/fw3PG017sMn5JQgVDcAdTMhkrogpCYxw179/pTJL4jCKT5PySO8ACg8=','tersedia'),
(6,'YGGA-0006',3,'Valorant Gold Akun Starter','Gold 3','Gold 3, 12 skin, 14 agent terbuka. Akun siap rank.',600000.00,NULL,'qcXxVPdm0FFiKE2qRyJrNnf2C1DlW5g7rD6j+2qFJq0DvML3UUjoyBcDo3uDHkR0fXyXib7K44d1GkNRn8qQWAqJHf0ZT+AUzzOE0hmB','terjual'),
(7,'YGGA-0007',4,'PUBG Mobile Conqueror Season Lalu','Conqueror','Conqueror season lalu, 60 outfit, skin senjata Glacier M416 lengkap.',2100000.00,NULL,'V1M+h6HlazBzdvTGs1uXMSKVDdTwuy6zDrZk14OQgHTLRXeyD0ko7bgqn9ULZ8SXSlVhuW5SWMfjEvmGquvJBy9mpJfPfc6yFu/Vyxkrkg==','tersedia'),
(8,'YGGA-0008',4,'PUBG Mobile Ace Master 30 Outfit','Ace Master','Ace Master, 30 outfit, 5 skin senjata upgrade level 7.',780000.00,NULL,'7V+hX8AkXbyHYdE0ZL9kxOnmDsV4QQO4wtduoKlEx1Y5OXMgEWFRpuXD1hX+qE5J2BOJwlRpJw9QWR4r4hVwG+dCE1XNhY/l7YM0Xlzw','ditangguhkan'),
(9,'YGGA-0009',5,'Free Fire Grandmaster 80 Bundle','Grandmaster','Grandmaster, 80 bundle, evo gun lengkap, 12 karakter maksimal.',1300000.00,NULL,'9A69vX4kNWOBN/eoVe4SMZ0AVJ69+oISFlIuLl8gZ2PhQPCzE5ojp08qMdlWeBmOg4ZXAwYN3uZ93LVp4ii+ntpHHTijZKxsKd23','terjual'),
(10,'YGGA-0010',5,'Free Fire Heroic Starter','Heroic','Heroic, 35 bundle, diamond 2.000, pet Falco level 5.',520000.00,NULL,'8kJZdj0LpnebjAoiCzDI1Y9qXFO48WZ1ZmkFmy81FHMj5IHMCabr2CNtFZBUVuyAyVr3FDoAny11+DfA/YtqQz+KfV7iHfmkes5uX+HFpA==','tersedia');

INSERT INTO orders (id, kode_order, user_id, account_id, harga_saat_beli, tanggal_order, batas_bayar, status_order) VALUES
(1,'ORD-SEED-0001',3,6,600000.00,NOW() - INTERVAL 10 DAY,NOW() - INTERVAL 9 DAY,'selesai'),
(2,'ORD-SEED-0002',4,9,1300000.00,NOW() - INTERVAL 2 DAY,NOW() - INTERVAL 1 DAY,'lunas'),
(3,'ORD-SEED-0003',3,4,950000.00,NOW() - INTERVAL 1 HOUR,NOW() + INTERVAL 23 HOUR,'pending');

INSERT INTO payments (id, order_id, tanggal_bayar, metode, nominal, bukti_transfer, status_bayar, catatan_verifikasi, verified_by, verified_at) VALUES
(1,1,NOW() - INTERVAL 10 DAY,'transfer_bank',600000.00,NULL,'lunas','Bukti sesuai',2,NOW() - INTERVAL 10 DAY),
(2,2,NOW() - INTERVAL 2 DAY,'qris',1300000.00,NULL,'lunas','Bukti sesuai',2,NOW() - INTERVAL 2 DAY),
(3,3,NOW() - INTERVAL 30 MINUTE,'ewallet',950000.00,NULL,'menunggu_verifikasi',NULL,NULL,NULL);

INSERT INTO complaints (id, user_id, order_id, judul_keluhan, deskripsi, status_keluhan, tanggapan, handled_by, created_at) VALUES
(1,4,2,'Skin tidak lengkap','Jumlah bundle yang tampil di akun kurang dari deskripsi listing.','menunggu',NULL,NULL,NOW() - INTERVAL 1 DAY);
