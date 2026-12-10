SET SESSION sql_mode='';
SET NAMES 'utf8mb4';

-- https://github.com/PrestaShop/PrestaShop/pull/42407
CREATE TABLE IF NOT EXISTS `PREFIX_b2b_role_lang` (
    `id_role`   INT UNSIGNED NOT NULL,
    `id_lang`   INT NOT NULL,
    `name`      VARCHAR(128) NOT NULL,
    PRIMARY KEY (`id_role`, `id_lang`),
    KEY `IDX_EAC6E018DC499668` (`id_role`),
    KEY `IDX_EAC6E018BA299860` (`id_lang`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/* PHP:ps_930_add_b2b_roles_and_permissions(); */;
