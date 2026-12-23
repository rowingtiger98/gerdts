-- 001_users.sql
-- User accounts. ALREADY CREATED on the server (Dec 2026) - kept here as the record.

CREATE TABLE IF NOT EXISTS GD_User_Accounts (
    GD_User_ID              INT NOT NULL AUTO_INCREMENT,
    GD_Username             VARCHAR(128) NOT NULL,       -- email address
    GD_Password             VARCHAR(255) DEFAULT NULL,   -- password_hash(); NULL until they set it
    GD_User_Name            VARCHAR(64)  DEFAULT NULL,
    GD_User_Role            VARCHAR(16)  NOT NULL DEFAULT 'user',  -- 'user', 'admin' or 'overlord'
    GD_Password_Reset_ID    VARCHAR(128) DEFAULT NULL,   -- SHA-256 of emailed token
    GD_Password_Reset_Timer DATETIME     DEFAULT NULL,   -- link expiry
    GD_Created_At           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    GD_Last_Login           DATETIME     DEFAULT NULL,
    PRIMARY KEY (GD_User_ID),
    UNIQUE KEY uq_gd_username (GD_Username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
