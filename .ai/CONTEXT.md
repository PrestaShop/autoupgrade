# autoupgrade (Update assistant): AI context

## Purpose

What the module does and for whom: [`PRODUCT.md`](../PRODUCT.md).

It also carries the **database upgrade scripts of the core**: since PrestaShop 9, `upgrade/sql/{version}.sql` lives here, not in the core repository. The default data of a fresh install stays in the core `install-dev/` (core context `.ai/Component/Install/CONTEXT.md`).

## Layers

| Layer | Path |
|-------|------|
| Core database upgrade, one file per core version | `upgrade/sql/{version}.sql` |
| PHP helpers the SQL files call | `upgrade/php/{function}.php` |
| Upgrade scripts of the module itself (PrestaShop module mechanism) | `upgrade/upgrade-{module version}.php` |
| Update, backup and restore steps | `classes/Task/Update/`, `classes/Task/Backup/`, `classes/Task/Restore/` |
| Runs the SQL files (selection, placeholders, `/* PHP: */` lines) | `classes/UpgradeTools/CoreUpgrader/CoreUpgrader.php` |
| CLI commands | `bin/console`, `classes/Commands/` |
| Back office pages | `controllers/admin/`, `views/templates/`, front-end sources in `_dev/` |
| Tests | `tests/unit/` (PHPUnit), `tests/phpstan/`, `tests/UI/` |

## Upgrade scripts of the core

A row the core adds, changes or removes in its default data (`install-dev/data/xml/`) or its schema (`db_structure.sql`) reaches a new shop through the installer and an existing shop only through these scripts. Both must end up with the same data.

- **Which file runs.** `CoreUpgrader::getUpgradeSqlFilesListToApply()` runs every `{version}.sql` above the shop's current version, up to the target version, in version order. A change shipped in core `9.3.0` goes to `9.3.0.sql`.
- **Which branch.**
  - Bug fix: the minor branch of the last released version.
  - Improvement: the next minor branch, or `dev`.
  - New feature: `dev`.
- **One block per core PR**, with the PR URL in a comment above it (`-- https://github.com/PrestaShop/PrestaShop/pull/{N}`), so each statement can be traced to the change it ports. The core PR links the module PR, and the other way round.
- **Same wording as the core XML.** Labels and descriptions are copied word for word from the XML (or its `install-dev/langs/{iso}/data/` translation), otherwise an upgraded shop shows other texts than a new one.
- **Statements that can run twice, no hard-coded id.** Database ids are auto-increments and differ from shop to shop: insert with `NULL` ids and key the statement on the natural unique key (`name`), with `INSERT ... ON DUPLICATE KEY UPDATE` or `INSERT IGNORE`; update and delete by that key too.
- **Placeholders.** Write `PREFIX_` for the table prefix and `ENGINE_TYPE` for the engine; `CoreUpgrader::applySqlParams()` replaces them (and `DB_NAME`). Statements are split on `;` followed by a line break: end each one so.
- **PHP helpers.** What SQL cannot do safely (add a column or an index only when missing, add a tab or a hook, install a module) is a line `/* PHP:{function}({arguments}); */;` calling `upgrade/php/{function}.php`, which defines a function of the same name. Reuse the generic helpers (`add_column`, `add_index_if_not_exists`, `add_hook`, `add_configuration_if_not_exists`, `add_new_tab`...) before writing one.
- **Translated rows.** A `_lang` row gets a dedicated PHP helper, prefixed with the PrestaShop version like the other version-specific helpers (e.g. `ps_910_init_cart_rule_type_lang_translations`), that writes it for every installed language with the core translator, so each language gets its own text, not the English one.
- **A statement forgotten in an already released script**: read commit `6b3f3718`, which added the `{version}-catchup.sql` files for missing 9.0.0 and 9.0.1 changes, before touching a released file.

## Non-obvious patterns

- `upgrade/upgrade-{version}.php` files are the module's own upgrade scripts (run when the module itself is updated), unrelated to `upgrade/sql/`.
- The module runs on every PrestaShop version it can update from (1.7 and later): code in `classes/` and the `upgrade/php/` helpers cannot use APIs newer than the oldest supported core. PHPStan runs against several core versions (`tests/phpstan/phpstan.sh {version}`).
- `translations/ModulesAutoupgradeAdmin.en.xlf` is generated from the code on each push to `dev` (`extract-translations.yml`), and Crowdin exports the other languages from it. **Never merge it line by line**: the same wording sits at different places in two branches, so Git keeps both copies without a conflict, and Symfony rejects a file with a duplicate id. When a version branch is merged into `dev`, restore the file of `dev` before committing the merge (`git merge --no-commit {branch}`, then `git checkout HEAD -- translations/ModulesAutoupgradeAdmin.en.xlf`): the extraction adds the new wordings afterwards. `tests/unit/TranslationFilesTest.php` fails on a duplicate id.

## Canonical examples

- `upgrade/sql/9.1.0.sql`: feature flags, a new table, `/* PHP:add_column(...) */` lines and a translated row helper
- `upgrade/php/add_hook.php`: a generic helper keyed on the natural key (`ON DUPLICATE KEY UPDATE`)
- `upgrade/php/ps_910_init_cart_rule_type_lang_translations.php`: a translated row, one text per installed language

## Related

- Core: `.ai/Component/Install/CONTEXT.md` (the rule on the core side), `.ai/Component/Migration/skills/write-upgrade-sql-script/SKILL.md`
- `PRODUCT.md`: product role, users and key flows
- `README.md`: branches, CLI usage, linting and tests
