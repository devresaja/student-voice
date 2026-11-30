-- Kunci akun sementara setelah salah password berulang.

ALTER TABLE users
    ADD COLUMN failed_attempts INT UNSIGNED NOT NULL DEFAULT 0 AFTER aktif,
    ADD COLUMN locked_until DATETIME NULL AFTER failed_attempts;
