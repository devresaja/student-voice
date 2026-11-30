-- Student Voice — MySQL schema
-- MySQL 8 / MariaDB 10.6+

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama          VARCHAR(100) NOT NULL,
    username      VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    label_role    VARCHAR(30)  NOT NULL DEFAULT 'Admin',
    aktif         TINYINT(1)   NOT NULL DEFAULT 1,
    failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until  DATETIME     NULL,
    last_login_at DATETIME     NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE user_permissions (
    user_id    INT UNSIGNED NOT NULL,
    permission VARCHAR(40)  NOT NULL,
    PRIMARY KEY (user_id, permission),
    CONSTRAINT fk_perm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE status_master (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama            VARCHAR(50) NOT NULL,
    warna           CHAR(7)     NOT NULL DEFAULT '#1B4D8F',
    kategori_sistem ENUM('berjalan','selesai','ditunda','dihentikan') NOT NULL,
    urutan          INT         NOT NULL DEFAULT 0,
    aktif           TINYINT(1)  NOT NULL DEFAULT 1,
    created_at      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_status_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE aspirations (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode             VARCHAR(20) NOT NULL,
    kategori         ENUM('kritik','saran','harapan') NOT NULL,
    judul            VARCHAR(150) NOT NULL,
    isi              TEXT NOT NULL,
    nama             VARCHAR(100) NULL,
    kelas            VARCHAR(50)  NULL,
    tampil_nama      TINYINT(1)   NOT NULL DEFAULT 0,
    tahap            ENUM('masuk','draft','rilis') NOT NULL DEFAULT 'masuk',
    tampil_publik    TINYINT(1)   NOT NULL DEFAULT 0,
    status_id        INT UNSIGNED NULL,
    catatan_publik   TEXT NULL,
    catatan_internal TEXT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    drafted_at       DATETIME NULL,
    released_at      DATETIME NULL,
    deleted_at       DATETIME NULL,
    deleted_by       INT UNSIGNED NULL,
    UNIQUE KEY uq_asp_kode (kode),
    KEY idx_asp_tahap (tahap, created_at),
    KEY idx_asp_publik (tahap, tampil_publik, released_at),
    KEY idx_asp_kategori (kategori),
    CONSTRAINT fk_asp_status FOREIGN KEY (status_id) REFERENCES status_master(id),
    CONSTRAINT fk_asp_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE aspiration_logs (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aspiration_id BIGINT UNSIGNED NOT NULL,
    aksi          VARCHAR(40)  NOT NULL,
    nilai_lama    VARCHAR(100) NULL,
    nilai_baru    VARCHAR(100) NULL,
    user_id       INT UNSIGNED NULL,
    user_nama     VARCHAR(100) NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_log_asp (aspiration_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rate_limits (
    bucket       VARCHAR(120) NOT NULL PRIMARY KEY,
    hits         INT UNSIGNED NOT NULL DEFAULT 0,
    window_start DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
