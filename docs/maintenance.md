# Maintenance

[Style Manager](../README.md) · **English** · [简体中文](zh-Hans/maintenance.md)

Run these commands in the Flarum root. Composer uses the package name
`smartteachcn/flarum-style-manager`. Flarum uses the extension ID `smartteachcn-style-manager`.

## Recover admin access

If a rule hides the admin controls, run this on the server and reload the affected pages.

```sh
php flarum style-manager:disable
```

With no ID, this is equivalent to `php flarum style-manager:disable --all`.
It skips compilation and disables every Style Manager style on the forum and in
the admin panel. You can run it without signing in to the admin panel, even if a
saved style no longer compiles.

The extension stays enabled and keeps all IDs, source code, notes and load order.
Custom CSS in **Appearance** and styles from other extensions stay active.

1. Run `php flarum style-manager:validate` to check for compilation errors.
2. Find the suspect style with `php flarum style-manager:list`. Use its ID in `php flarum style-manager:show ID` to inspect the source. Valid CSS can still hide a button.
3. [Edit the style](usage.md#add-or-edit-a-style) in the admin panel and save the fix.
4. Enable styles one at a time with the list switches or `php flarum style-manager:enable ID`. Reload after each change to check the result.

## Upgrade

Export a [JSON backup](format.md#export-styles) and back up the forum database
before updating. If you use a local development copy, [switch to a release](#switch-to-a-release).
For a released version, update the package, run migrations and clear the cache.

```sh
composer update smartteachcn/flarum-style-manager --with-dependencies
php flarum migrate
php flarum cache:clear
```

Composer follows the version constraint in your forum's `composer.json`. Change
the constraint if the release you want falls outside that range.

If Style Manager reports that storage is not initialized, run `php flarum migrate`
and reload. Forum and admin pages can still load while the required table or
columns are missing. The extension can stay enabled throughout the upgrade.

## Switch to a release

Back up your styles and database. If you used the original local `path` repository,
replace it with the GitHub repository so Composer can resolve the release tag.
If the package is on Packagist, you can run `composer config --unset repositories.style-manager`
in place of the first command.

```sh
composer config repositories.style-manager vcs https://github.com/SmartTeachCN/flarum-style-manager
composer require smartteachcn/flarum-style-manager:"^0.1.0"
php flarum migrate
php flarum cache:clear
```

## Disable the extension temporarily

Export any backup you need while the extension is still enabled. Its `style-manager:*`
commands become unavailable once you disable it.

Disabling the extension preserves your styles, order and enabled states. If you
want every style to stay off when the extension returns, run `php flarum style-manager:disable`
first. Then disable the extension itself.

```sh
php flarum extension:disable smartteachcn-style-manager
php flarum cache:clear
```

To resume, run `php flarum extension:enable smartteachcn-style-manager` followed by `php flarum cache:clear`.

## Uninstall

Disable the extension first. To keep the stored styles, skip directly to [Remove the package](#remove-the-package).

### Optional data removal

**Rolling back the migration drops the extension's table and permanently deletes all styles, source code and notes.**
If you want to erase the data, use Flarum's extension uninstall action or run the
following command while the Composer package is still installed.

```sh
php flarum migrate:reset --extension=smartteachcn-style-manager
```

### Remove the package

```sh
composer remove smartteachcn/flarum-style-manager
php flarum cache:clear
```

If you added a repository for Style Manager, remove that entry as well.

```sh
composer config --unset repositories.style-manager
```
