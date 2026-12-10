SET SESSION sql_mode='';
SET NAMES 'utf8mb4';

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
