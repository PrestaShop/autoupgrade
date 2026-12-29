SET SESSION sql_mode='';
SET NAMES 'utf8mb4';

-- https://github.com/PrestaShop/PrestaShop/pull/43433
UPDATE `PREFIX_feature_flag` SET `stability` = 'stable' WHERE `name` = 'store';

-- https://github.com/PrestaShop/PrestaShop/pull/44155
/* PHP:add_column('carrier', 'delivery_type', 'ENUM(\'unspecified\', \'address_delivery\', \'store_pickup\', \'pickup_point\') NOT NULL DEFAULT \'unspecified\' AFTER `shipping_method`'); */;
