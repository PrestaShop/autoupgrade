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

-- https://github.com/PrestaShop/PrestaShop/pull/43799
-- Seed the business identifier types and make their zone mandatory, 0 standing for international
INSERT INTO `PREFIX_business_identifier` (`label`, `unremovable`, `id_zone`, `deleted`, `created_at`, `updated_at`)
SELECT seed.`label`, 1, IFNULL((SELECT MIN(z.`id_zone`) FROM `PREFIX_zone` z WHERE z.`name` = seed.`zone_name`), 0), 0, NOW(), NOW()
FROM (
  SELECT 1 AS `position`, 'VAT number' AS `label`, NULL AS `zone_name`
  UNION ALL SELECT 2, 'DUNS', NULL
  UNION ALL SELECT 3, 'LEI', NULL
  UNION ALL SELECT 4, 'SIRET', 'Europe'
  UNION ALL SELECT 5, 'SIREN', 'Europe'
  UNION ALL SELECT 6, 'Company Registration Number (UK)', 'Europe (non-EU)'
  UNION ALL SELECT 7, 'Handelsregisternummer', 'Europe'
  UNION ALL SELECT 8, 'KVK Number', 'Europe'
  UNION ALL SELECT 9, 'NIF/CIF', 'Europe'
  UNION ALL SELECT 10, 'EIN', 'North America'
  UNION ALL SELECT 11, 'Business Number (BN)', 'North America'
  UNION ALL SELECT 12, 'CNPJ', 'South America'
  UNION ALL SELECT 13, 'RUT', 'South America'
  UNION ALL SELECT 14, 'CUIT', 'South America'
  UNION ALL SELECT 15, 'ABN', 'Oceania'
  UNION ALL SELECT 16, 'GSTIN', 'Asia'
) seed
WHERE NOT EXISTS (SELECT 1 FROM `PREFIX_business_identifier` bi WHERE bi.`label` = seed.`label`)
ORDER BY seed.`position`;

UPDATE `PREFIX_business_identifier` SET `id_zone` = 0 WHERE `id_zone` IS NULL;
ALTER TABLE `PREFIX_business_identifier` MODIFY `id_zone` INT UNSIGNED NOT NULL;
