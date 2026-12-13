# Style Manager

Manage named CSS and Less styles in the Flarum administration panel, without putting every customization into one stylesheet.

**English** · [简体中文](README.zh-Hans.md)

> Preparing the first public test, **v0.1.0**, for **Flarum 1.8**. The published-package instructions below apply only after that version is published; they are not an announcement of availability. Back up your forum and try changes on a test installation first.

## Features

- Separate styles with names, private admin notes, and individual enable/disable controls.
- Apply each style to the forum, the admin panel, or both.
- Set stylesheet load order by dragging or using keyboard-accessible move actions.
- Edit CSS/Less with syntax highlighting, line numbers, undo/redo, find and replace, and full-screen mode.
- Validate with Less.php before publishing; failed saves leave the previous styles in place.
- Export one style or the whole collection to portable JSON; preview imports before applying them.
- List, inspect, validate, export, import, reorder, enable, disable, and delete styles from the CLI, including emergency recovery without the admin UI.

### Screenshots

Style list (English interface):

![English Style Manager list showing load order and style controls](docs/images/styles.png)

Style editor (Simplified Chinese interface):

![Simplified Chinese style editor with CSS and Less source](docs/images/editor.png)

## Installation

Requires **Flarum 1.8** (`flarum/core ^1.8.0`) and its supported PHP/database environment. Composer installs the Less.php dependency. Run the commands below from your **Flarum root**, not from this extension's directory, using an account with the appropriate application and file permissions.

### Before publication: local path repository

Obtain a checkout of [smartteachcn/flarum-style-manager](https://github.com/SmartTeachCN/flarum-style-manager). Replace the absolute path below with the directory containing this extension's `composer.json`:

```sh
composer config repositories.style-manager path /absolute/path/to/flarum-style-manager
composer require smartteachcn/flarum-style-manager:@dev
php flarum extension:enable smartteachcn-style-manager
php flarum cache:clear
```

The path repository is a local Composer configuration, not a package publication. Keep the checkout available while it is used by your installation; Composer may symlink it into `vendor`.

### After v0.1.0 is published

For an installation without the development path repository:

```sh
composer require smartteachcn/flarum-style-manager:"^0.1.0"
php flarum extension:enable smartteachcn-style-manager
php flarum cache:clear
```

If switching from the local checkout to the published package, first remove the repository entry you added:

```sh
composer config --unset repositories.style-manager
```

Then run the published-package installation commands. Composer package name: `smartteachcn/flarum-style-manager`; Flarum extension ID: `smartteachcn-style-manager`.

## Usage

The admin interface follows your Flarum language preference. Enable the Simplified Chinese language pack to select `zh-Hans`. CLI messages use the forum default language.

1. Open **Style Manager** in the administration panel and choose **Add style**.
2. Enter a name, an optional admin note, and CSS or Less code.
3. Choose **Forum**, **Admin panel**, or **Forum and admin panel**. New styles default to the forum and are enabled unless you turn off the editor's enable switch.
4. Save to compile and publish. If compilation fails, the previous saved version remains active and your draft stays in the editor.

Styles load **from top to bottom**. CSS specificity and the usual cascade still apply; moving a rule later does not override a more specific selector automatically. Drag the left handle to reorder. For keyboard operation, Tab to a style's **More actions** button, press Enter, then Tab to **Move up** or **Move down** and press Enter. Reordering and list enable switches save automatically.

Successful changes use a new CSS URL on the next page load. You do not need to clear Flarum's cache after each edit, but already-open forum and admin pages must be reloaded. If another administrator changes the collection while you are editing, copy any unsaved code, reload, and try again rather than overwriting their changes.

### Writing CSS and Less

Each style is compiled **independently**, including disabled styles. Less variables and mixins do not carry over between styles, and Flarum's Less variables are not injected into them. Use CSS custom properties such as `var(--primary-color)` for theme colors:

```less
@spacing: 12px;
.DiscussionListItem {
  padding-block: @spacing;
  .DiscussionListItem-title { color: var(--primary-color); }
}
```

File imports and `data-uri()` are not supported. Normal saves and import previews compile the entire resulting collection, so an invalid disabled style can also block an update. The emergency **disable all** command is the exception: it does not need to compile stored source.

### Access and safety

Only forum administrators can use the web management and import/export endpoints. Admin notes are not added to generated CSS. However, **published CSS files are publicly accessible**: do not put secrets in source or assume disabling a style makes previously served CSS private. Exports include full source and admin notes; protect backup files accordingly. CLI commands run with the local Flarum process's permissions, so restrict server-account access as well.

Admin-targeted CSS can hide controls or make the admin panel unusable. Keep shell access available and review imported code before enabling it.

## Export and import

Use **Export all styles** on the list, or **Export style** in an individual style's menu. To import, select a UTF-8 JSON file and review the validated preview.

![Import preview showing the load order and disabled state of incoming styles](docs/images/import.png)

- **Append** is the default. Incoming styles go at the end and are **disabled**; existing styles keep their states.
- Names are not unique identifiers. Matching names do not overwrite existing styles, and importing the same file twice creates new entries.
- **Preserve original enabled states** can immediately publish imported styles, including admin styles. Enable it only after reviewing the source.
- **Replace removes every current style**, including disabled ones. Export a backup first and explicitly confirm replacement.
- To restore the exported order and enabled states, choose **Replace** and **Preserve original enabled states** together. Imported styles receive new local IDs.
- A document with an empty `styles` array is valid: appending changes nothing; confirmed replacement clears the collection.

Both preview and submission check the structure and compile every style in the resulting collection, including disabled styles. Invalid data, compilation failures, revision conflicts, or database write failures do not partially publish styles or invalidate the previous managed CSS. If the collection changes after preview, reload and generate a fresh preview.

### JSON format v1

```json
{
  "format": "smartteachcn-style-manager",
  "schemaVersion": 1,
  "styles": [
    {
      "name": "Discussion spacing",
      "note": "Forum only",
      "target": "forum",
      "enabled": true,
      "source": "@gap: 12px;\n.DiscussionListItem { padding-block: @gap; }\n"
    }
  ]
}
```

The document must be UTF-8 JSON with exactly the three top-level fields shown above. `format` must be `smartteachcn-style-manager` and `schemaVersion` must be the integer `1`. The `styles` array defines load order, first to last; single-style exports also use an array.

Each entry must contain exactly these five fields:

| Field | Value |
| --- | --- |
| `name` | Non-blank string. |
| `note` | String; may be empty. |
| `target` | `forum`, `admin`, or `both`. |
| `enabled` | JSON boolean, not a string or number. |
| `source` | Non-blank CSS/Less string. |

Do not add local IDs, site information, revision tokens, or compiled output. The JSON format version is separate from the extension's release version.

## CLI reference

Run these commands in the Flarum root. Use `php flarum style-manager:list` to find a style's persistent local ID; replace `ID` in examples with that value. Renaming and reordering do not change IDs. Positions start at **1** and must be within the current list.

| Command | Purpose and options |
| --- | --- |
| `style-manager:list` | List styles in load order. |
| `style-manager:show ID` | Show one style, including its note and full source. |
| `style-manager:enable ID` | Enable one style; use `--all` instead of an ID to enable all. Supports `--dry-run`. |
| `style-manager:disable [ID]` | Disable one style, or all styles if ID is omitted. `--all` explicitly selects all. Supports `--dry-run`. |
| `style-manager:validate [ID]` | Compile one style, or all if ID is omitted; `--all` explicitly selects all. Never writes changes. |
| `style-manager:move ID POSITION` | Move a style to a 1-based position. Supports `--dry-run`. |
| `style-manager:delete ID` | Delete a style and its source after confirmation. `--force` skips confirmation; `--dry-run` previews without prompting or saving. |
| `style-manager:export [FILE]` | Export all styles, or only `--id=ID`. Omit FILE or use `-` for stdout. `--force` allows overwriting an existing regular file. |
| `style-manager:import [FILE]` | Import a file, or stdin when FILE is omitted or `-`. Supports `--replace`, `--preserve-enabled`, `--dry-run`, and `--force`. |

All nine commands accept `--json` for machine-readable success output; export to stdout always emits the portable JSON document. Errors return a non-zero exit code; success returns 0. Do not combine an ID argument with `--all`. Use `php flarum help style-manager:import` (or another command name) for its full help.

```sh
php flarum style-manager:list --json
php flarum style-manager:show ID
php flarum style-manager:enable ID --dry-run
php flarum style-manager:enable ID
php flarum style-manager:enable --all --dry-run
php flarum style-manager:disable ID
php flarum style-manager:disable --all
php flarum style-manager:validate ID
php flarum style-manager:validate --all
php flarum style-manager:move ID 1 --dry-run
php flarum style-manager:move ID 1
php flarum style-manager:delete ID --dry-run
php flarum style-manager:delete ID
```

### Files and pipes

```sh
php flarum style-manager:export backup.json
php flarum style-manager:export --id=ID > single.json
php flarum style-manager:import single.json --dry-run
php flarum style-manager:import single.json
php flarum style-manager:import backup.json --replace --preserve-enabled --dry-run
php flarum style-manager:import backup.json --replace --preserve-enabled
php flarum style-manager:export - | php flarum style-manager:import - --dry-run
```

Import defaults to appending disabled styles, just like the web UI. A real `--replace` import prompts for confirmation. When reading JSON from stdin, or when using `--no-interaction`, replacement requires explicit `--force`; this never skips structure or compilation checks. File paths are local to the server; export destinations must be regular files, not directories or symlinks. Keep backups outside publicly served directories.

## Emergency recovery

If a style hides admin controls, run this in the Flarum root and then reload the affected pages:

```sh
php flarum style-manager:disable
```

With no ID, `disable` is equivalent to `disable --all`. It removes all managed styles from newly loaded forum and admin pages while preserving IDs, source, notes, and order. It requires neither an admin login nor successful compilation of stored source. It does not change custom CSS in Flarum's Appearance settings or styles supplied by other extensions.

After recovering access:

```sh
php flarum style-manager:validate
php flarum style-manager:show ID
```

Inspect and fix the source in the admin editor, then re-enable styles individually from the list or with `php flarum style-manager:enable ID`.

## Upgrade

Export a JSON backup and back up the forum database before updating. For an installed published version:

```sh
composer update smartteachcn/flarum-style-manager --with-dependencies
php flarum migrate
php flarum cache:clear
```

Composer respects the version constraint in your forum's `composer.json`; change that constraint intentionally when upgrading beyond it. For a local path installation, update the checkout, then run the same commands in the Flarum root.

An already-enabled extension still needs `php flarum migrate` after code updates. Until the required table and columns exist, forum/admin pages remain accessible and the management page asks you to migrate. After migration, reload; disabling and re-enabling the extension is not necessary.

## Disable or remove

Export a backup **before** disabling the extension, while its commands remain available. Temporary deactivation preserves the source, order and enabled states.

```sh
php flarum extension:disable smartteachcn-style-manager
php flarum cache:clear
```

To keep all styles off when you re-enable the extension, run `php flarum style-manager:disable` before disabling the extension.

For permanent removal, after disabling it:

```sh
composer remove smartteachcn/flarum-style-manager
php flarum cache:clear
```

Composer removal alone does not delete the stored database collection. If you also want to erase its data, **before removing the Composer package**, use Flarum's uninstall/purge action for this extension, or run the following after disabling it:

```sh
php flarum migrate:reset --extension=smartteachcn-style-manager
```

**This migration reset drops the extension's table and permanently deletes all stored styles, source, and notes.** It is not needed for ordinary upgrades or temporary disabling. Keep an export if you may want to restore the styles later.

## Scope and limitations

- Intended for Flarum 1.8; this is not a compatibility claim for Flarum 2 or every third-party theme/extension.
- Manages CSS/Less, not JavaScript, HTML templates, or Flarum's existing Appearance custom CSS. Existing customizations are not automatically imported.
- No shared Less scope, file imports, or `data-uri()`. CSS rules are not isolated from the rest of the page.
- Web management is administrator-only; there is no separate delegated editor permission.
- JSON exports are portable style backups, not full forum backups or ID-preserving restores.

## License

[MIT](LICENSE.md)
