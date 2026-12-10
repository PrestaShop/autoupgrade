SET SESSION sql_mode='';
SET NAMES 'utf8mb4';

-- https://github.com/PrestaShop/PrestaShop/pull/43433
UPDATE `PREFIX_feature_flag` SET `stability` = 'stable' WHERE `name` = 'store';

-- https://github.com/PrestaShop/PrestaShop/pull/42077
INSERT INTO `PREFIX_feature_flag` (`name`, `type`, `label_wording`, `label_domain`, `description_wording`, `description_domain`, `state`, `stability`) VALUES
  ('dashboard', 'env,dotenv,db', 'Dashboard', 'Admin.Advparameters.Feature', 'Enable / Disable the migrated Symfony dashboard page. Native dashboard modules are not yet compatible with the new page and will not display until they are migrated.', 'Admin.Advparameters.Help', 0, 'beta');

INSERT INTO `PREFIX_hook` (`id_hook`, `name`, `title`, `description`, `position`) VALUES
  (NULL, 'displayAdminDashboardZoneOne', 'Symfony Dashboard - Zone one', 'Displays module content in the first column of the migrated (Symfony) dashboard page. Modern counterpart of the legacy dashboardZoneOne hook.', '1'),
  (NULL, 'displayAdminDashboardZoneTwo', 'Symfony Dashboard - Zone two', 'Displays module content in the second column of the migrated (Symfony) dashboard page. Modern counterpart of the legacy dashboardZoneTwo hook.', '1'),
  (NULL, 'displayAdminDashboardZoneThree', 'Symfony Dashboard - Zone three', 'Displays module content in the third column of the migrated (Symfony) dashboard page. Modern counterpart of the legacy dashboardZoneThree hook.', '1'),
  (NULL, 'displayAdminDashboardTop', 'Symfony Dashboard - Top', 'Displays module content in the top area of the migrated (Symfony) dashboard page. Modern counterpart of the legacy displayDashboardTop hook.', '1'),
  (NULL, 'displayAdminDashboardBottom', 'Symfony Dashboard - Bottom', 'Displays module content in a full-width area at the bottom of the migrated (Symfony) dashboard page.', '1'),
  (NULL, 'displayAdminDashboardToolbar', 'Symfony Dashboard - Toolbar', 'Displays module content in the toolbar area of the migrated (Symfony) dashboard page. Modern counterpart of the legacy displayDashboardToolbarTopMenu hook.', '1')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `description` = VALUES(`description`);

-- Register back office search under Advanced Parameters for permission management.
INSERT INTO `PREFIX_tab` (`id_parent`, `position`, `class_name`, `active`, `enabled`, `wording`, `wording_domain`)
SELECT parent.`id_tab`, COALESCE(MAX(child.`position`), -1) + 1, 'AdminSearch', 0, 1, 'Back office search', 'Admin.Navigation.Menu'
FROM `PREFIX_tab` parent
LEFT JOIN `PREFIX_tab` child ON child.`id_parent` = parent.`id_tab`
WHERE parent.`class_name` = 'AdminAdvancedParameters'
  AND NOT EXISTS (SELECT 1 FROM `PREFIX_tab` WHERE `class_name` = 'AdminSearch')
GROUP BY parent.`id_tab`;

-- Provide the tab label in every installed language.
INSERT IGNORE INTO `PREFIX_tab_lang` (`id_tab`, `id_lang`, `name`)
SELECT tab.`id_tab`, lang.`id_lang`, tab.`wording`
FROM `PREFIX_tab` tab
CROSS JOIN `PREFIX_lang` lang
WHERE tab.`class_name` = 'AdminSearch';

/* PHP:ps_update_tab_lang('Admin.Navigation.Menu', 'AdminSearch'); */;

-- Register the four standard page permissions.
INSERT IGNORE INTO `PREFIX_authorization_role` (`slug`) VALUES
  ('ROLE_MOD_TAB_ADMINSEARCH_CREATE'),
  ('ROLE_MOD_TAB_ADMINSEARCH_READ'),
  ('ROLE_MOD_TAB_ADMINSEARCH_UPDATE'),
  ('ROLE_MOD_TAB_ADMINSEARCH_DELETE');

-- Employees with access to search settings can use the header search.
INSERT IGNORE INTO `PREFIX_access` (`id_profile`, `id_authorization_role`)
SELECT access.`id_profile`, search_role.`id_authorization_role`
FROM `PREFIX_access` access
INNER JOIN `PREFIX_authorization_role` settings_role ON settings_role.`id_authorization_role` = access.`id_authorization_role`
INNER JOIN `PREFIX_authorization_role` search_role ON search_role.`slug` = 'ROLE_MOD_TAB_ADMINSEARCH_READ'
WHERE settings_role.`slug` = 'ROLE_MOD_TAB_ADMINSEARCHCONF_READ';

-- The super administrator has all page permissions.
INSERT IGNORE INTO `PREFIX_access` (`id_profile`, `id_authorization_role`)
SELECT 1, `id_authorization_role` FROM `PREFIX_authorization_role`
WHERE `slug` IN ('ROLE_MOD_TAB_ADMINSEARCH_CREATE', 'ROLE_MOD_TAB_ADMINSEARCH_READ', 'ROLE_MOD_TAB_ADMINSEARCH_UPDATE', 'ROLE_MOD_TAB_ADMINSEARCH_DELETE');
