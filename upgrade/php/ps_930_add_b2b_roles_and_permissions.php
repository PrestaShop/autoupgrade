<?php
/**
 * For the full copyright and license information, please view the
 * LICENSE.md file that was distributed with this source code.
 */

use PrestaShop\Module\AutoUpgrade\Database\DbWrapper;
use PrestaShop\Module\AutoUpgrade\Exceptions\UpdateDatabaseException;
use PrestaShop\PrestaShop\Core\Domain\B2bRole\DefaultPermission;
use PrestaShop\PrestaShop\Core\Domain\B2bRole\DefaultRole;

/**
 * @throws UpdateDatabaseException
 */
function ps_930_add_b2b_roles_and_permissions(): void
{
    add_default_b2b_roles_and_permissions();
}

/**
 * @throws UpdateDatabaseException
 */
function add_default_b2b_roles_and_permissions(): void
{
    $permissionIdsByName = add_default_b2b_permissions();

    foreach (DefaultRole::cases() as $role) {
        $permissionIds = get_b2b_role_default_permission_ids($role, $permissionIdsByName);
        add_b2b_role($role, ...$permissionIds);
    }
}

/**
 * @return array<string, int> permission IDs by permission name
 *
 * @throws UpdateDatabaseException
 */
function add_default_b2b_permissions(): array
{
    $permissionIds = [];
    foreach (DefaultPermission::cases() as $permission) {
        $permissionIds[$permission->name] = add_b2b_permission($permission);
    }

    return $permissionIds;
}

/**
 * @throws UpdateDatabaseException
 */
function add_b2b_permission(DefaultPermission $permission): int
{
    $slug = pSQL($permission->value);

    DbWrapper::insert('authorization_role', [
        'slug' => $slug,
    ], false, true, Db::INSERT_IGNORE);

    if (0 !== $id = (int) DbWrapper::Insert_ID()) {
        return $id;
    }

    $qb = (new DbQuery())
        ->select('id_authorization_role')
        ->from('authorization_role')
        ->where(sprintf('slug = \'%s\'', $slug));

    return (int) DbWrapper::getValue((string) $qb);
}

/**
 * @param array<string, int> $permissionIdsByName
 *
 * @return int[]
 */
function get_b2b_role_default_permission_ids(DefaultRole $role, array $permissionIdsByName): array
{
    $permissionIds = [];
    foreach ($role->getDefaultPermissions() as $permission) {
        $permissionIds[] = $permissionIdsByName[$permission->name];
    }

    return $permissionIds;
}

/**
 * @throws UpdateDatabaseException
 */
function add_b2b_role(DefaultRole $role, int ...$permissionIds): void
{
    DbWrapper::insert('b2b_role', [
        'role' => pSQL($role->value),
    ], false, true, Db::INSERT_IGNORE);

    if (0 === $id = (int) DbWrapper::Insert_ID()) {
        $qb = (new DbQuery())
            ->select('id_role')
            ->from('b2b_role')
            ->where(sprintf('role = \'%s\'', pSQL($role->value)));

        $id = (int) DbWrapper::getValue((string) $qb);
    } else {
        add_b2b_role_translations($role, $id);
    }

    add_b2b_role_permissions($id, ...$permissionIds);
}

/**
 * @throws UpdateDatabaseException
 */
function add_b2b_role_permissions(int $roleId, int ...$permissionIds): void
{
    if ([] === $permissionIds) {
        return;
    }

    $data = array_map(static function (int $permissionId) use ($roleId): array {
        return [
            'id_role' => $roleId,
            'id_authorization_role' => $permissionId,
        ];
    }, $permissionIds);

    DbWrapper::insert('b2b_role_authorization_role', $data, false, true, Db::INSERT_IGNORE);
}

/**
 * @throws UpdateDatabaseException
 */
function add_b2b_role_translations(DefaultRole $role, int $roleId): void
{
    $translator = Context::getContext()->getTranslator();
    $name = ucwords(strtolower(str_replace('_', ' ', $role->name)));

    $data = [];
    foreach (Language::getLanguages() as $language) {
        $data[] = [
            'id_role' => $roleId,
            'id_lang' => (int) $language['id_lang'],
            'name' => pSQL($translator->trans($name, [], 'Shop.Theme.Customeraccount', $language['locale'])),
        ];
    }

    DbWrapper::insert('b2b_role_lang', $data);
}
