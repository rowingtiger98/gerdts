-- 002_base_site.sql
-- Run once in phpMyAdmin (kirbypar_gerdts > SQL).

-- 1. Lets admins disable an account without deleting it (and its evaluations).
ALTER TABLE GD_User_Accounts
    ADD COLUMN GD_Is_Active TINYINT(1) NOT NULL DEFAULT 1 AFTER GD_User_Role;

-- 2. One row per property a user researches. The spreadsheet's inputs and
--    results will be added to this (or a child table) when the model is converted.
CREATE TABLE IF NOT EXISTS GD_Evaluations (
    GD_Evaluation_ID  INT NOT NULL AUTO_INCREMENT,
    GD_User_ID        INT NOT NULL,                     -- owner (GD_User_Accounts)
    GD_Property_Name  VARCHAR(128) NOT NULL,            -- what the user calls it
    GD_Property_Type  VARCHAR(32)  NOT NULL,            -- key from PROPERTY_TYPES (includes/evaluations.php)
    GD_Street         VARCHAR(255) DEFAULT NULL,
    GD_City           VARCHAR(96)  DEFAULT NULL,
    GD_State          VARCHAR(32)  DEFAULT NULL,
    GD_Zip            VARCHAR(16)  DEFAULT NULL,
    GD_Status         VARCHAR(16)  NOT NULL DEFAULT 'draft',  -- draft, complete, archived
    GD_Notes          TEXT         DEFAULT NULL,
    GD_Created_At     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    GD_Updated_At     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (GD_Evaluation_ID),
    KEY ix_gd_eval_user (GD_User_ID, GD_Updated_At),
    CONSTRAINT fk_gd_eval_user FOREIGN KEY (GD_User_ID)
        REFERENCES GD_User_Accounts (GD_User_ID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Make yourself an overlord (put your own email in):
-- UPDATE GD_User_Accounts SET GD_User_Role = 'overlord' WHERE GD_Username = 'you@example.com';
