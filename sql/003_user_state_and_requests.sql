-- 003_user_state_and_requests.sql
-- Run once in phpMyAdmin (kirbypar_gerdts > SQL), right after uploading the new files.
-- Replaces the on/off GD_Is_Active flag with a three-way state, and adds the
-- fields the Request Access form fills in.

-- 1. New columns.
ALTER TABLE GD_User_Accounts
    ADD COLUMN GD_User_State      VARCHAR(16) NOT NULL DEFAULT 'active' AFTER GD_User_Role,  -- active, pending, inactive
    ADD COLUMN GD_Phone           VARCHAR(32) DEFAULT NULL AFTER GD_User_Name,
    ADD COLUMN GD_Request_Message TEXT        DEFAULT NULL,   -- what they wrote on Request Access
    ADD COLUMN GD_Requested_At    DATETIME    DEFAULT NULL,   -- when they asked (NULL = added by an admin)
    ADD KEY ix_gd_user_state (GD_User_State);

-- 2. Carry over existing accounts: enabled -> active, disabled -> inactive.
UPDATE GD_User_Accounts SET GD_User_State = IF(GD_Is_Active = 1, 'active', 'inactive');

-- 3. The old flag is no longer used.
ALTER TABLE GD_User_Accounts DROP COLUMN GD_Is_Active;
