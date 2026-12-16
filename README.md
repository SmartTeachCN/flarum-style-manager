# Style Manager

Edit, order, import and export CSS and Less for the forum and admin panel. This branch targets Flarum 2 and Less 5. Use [main](https://github.com/SmartTeachCN/flarum-style-manager/tree/main) for Flarum 1.8 and the original v0.1.0 documentation. Verify both surfaces and confirm a failed compilation preserves the previous revision. Use `php flarum style-manager:disable` for emergency shutdown.

`smartteachcn/flarum-style-manager` · `2.x-dev` · extension ID `smartteachcn-style-manager`

Requires Flarum `^2.0.2` and PHP `^8.3` through Core. Development baseline is Core 2.0.2 and PHP 8.5. Additional Composer requirements include `wikimedia/less.php ^5.5`.

## Install from source

Use a disposable Flarum installation first. Back up the database and assets before enabling. From the forum root, place the checkout in a sibling directory and select a reviewed commit. Keep the checkout available to Composer.

```sh
git clone --branch 2.x https://github.com/SmartTeachCN/flarum-style-manager.git ../flarum-style-manager
read -r -p "Reviewed commit SHA " revision
git -C ../flarum-style-manager checkout --detach "${revision:?}"
(cd ../flarum-style-manager/js && npm ci --ignore-scripts --no-audit && npm run build)
composer config repositories.flarum-style-manager path ../flarum-style-manager
composer require "smartteachcn/flarum-style-manager:2.x-dev"
php flarum extension:enable smartteachcn-style-manager
php flarum migrate -n
php flarum cache:clear
```

## Development and checks

Run `composer validate --no-check-publish` and `git ls-files -z '*.php' | xargs -0 -n 1 php -l` in the checkout. Use Node 22 and the committed npm lock. Build before installing or packaging and run `npm run dev` in `js/` while editing. The source branch excludes generated bundles. Run `composer install` then `composer test:unit`. For integration tests configure `DB_DRIVER=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` and `FLARUM_TEST_TMP_DIR_LOCAL` with a disposable test database and a writable temporary directory. Run `composer test:setup` and `composer test`. These commands rebuild the test schema. The documents under `docs/` and the changelog cover the 1.x release.

Before publishing, repeat the functional checks above in a fresh forum and record the exact commit and dependency lock. This development checkout carries no stable release designation.

## License

[MIT](LICENSE.md). Retain all applicable third-party notices.
