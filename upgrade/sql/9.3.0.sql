SET SESSION sql_mode='';
SET NAMES 'utf8mb4';

-- https://github.com/PrestaShop/PrestaShop/pull/43745
-- The password reset token is stored as a SHA-256 hash, which needs 64 characters
ALTER TABLE `PREFIX_customer` CHANGE `reset_password_token` `reset_password_token` varchar(64) DEFAULT NULL;
ALTER TABLE `PREFIX_employee` CHANGE `reset_password_token` `reset_password_token` varchar(64) DEFAULT NULL;

-- Tokens stored before the upgrade are in plain text (40 characters) and can no longer be used
UPDATE `PREFIX_customer` SET `reset_password_token` = NULL, `reset_password_validity` = NULL WHERE CHAR_LENGTH(`reset_password_token`) = 40;
UPDATE `PREFIX_employee` SET `reset_password_token` = NULL, `reset_password_validity` = NULL WHERE CHAR_LENGTH(`reset_password_token`) = 40;
