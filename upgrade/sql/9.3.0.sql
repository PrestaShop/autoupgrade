SET SESSION sql_mode='';
SET NAMES 'utf8mb4';

-- https://github.com/PrestaShop/PrestaShop/pull/43229
INSERT INTO `PREFIX_hook` (`id_hook`, `name`, `title`, `description`, `position`) VALUES
  (NULL, 'actionObjectUpdateChanges', 'Object fields changed by an update', 'Called after a successful ObjectModel update, with the changed fields and their old and new values. They are only computed when a module listens to this hook or to actionObject[ClassName]UpdateChanges.', '1')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `description` = VALUES(`description`);
