-- 004_evaluation_inputs.sql
-- Run once in phpMyAdmin (kirbypar_gerdts > SQL) when the create_evaluation
-- branch goes live. Each evaluation keeps every CCIM DCF input as one JSON
-- document (shape: docs/model/inputs.md); results are calculated from it.

ALTER TABLE GD_Evaluations
    ADD COLUMN GD_Inputs        LONGTEXT    DEFAULT NULL AFTER GD_Status,   -- JSON
    ADD COLUMN GD_Model_Version VARCHAR(32) DEFAULT NULL AFTER GD_Inputs;   -- e.g. ccim-dcf-12.2-rjg
