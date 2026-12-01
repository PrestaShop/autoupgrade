SET SESSION sql_mode='';
SET NAMES 'utf8mb4';

-- https://github.com/PrestaShop/PrestaShop/pull/42837
/* Front office admin bar: feature flag (beta, disabled) and the hook modules use to add their actions */
INSERT IGNORE INTO `PREFIX_feature_flag` (`name`, `type`, `label_wording`, `label_domain`, `description_wording`, `description_domain`, `state`, `stability`) VALUES
  ('front_office_admin_bar', 'env,dotenv,db', 'Front office admin bar', 'Admin.Advparameters.Feature', 'Enable / Disable the experimental admin bar in the front office.', 'Admin.Advparameters.Help', 0, 'beta');

INSERT INTO `PREFIX_hook` (`id_hook`, `name`, `title`, `description`, `position`) VALUES
  (NULL, 'actionAdminBarGetActions', 'Get Front Office Admin Bar actions', 'Allows modules to provide contextual Admin Bar actions for the current Front Office page', '1')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `description` = VALUES(`description`);
