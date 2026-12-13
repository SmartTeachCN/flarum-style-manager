# Style Manager

**English** · [简体中文](README.zh-Hans.md)

Style Manager lets you manage CSS and Less by purpose in Flarum. When layout fixes,
seasonal banners and theme overrides share one custom CSS box, turning off a banner
means finding the right rules and editing the stylesheet. Give each change a name
and you can switch it off, share it or move it to another forum on its own.

## Features

- Give each style an admin note and its own enable switch.
- Edit CSS and Less in CodeMirror 6 with completion, folding, find and replace, and full-screen editing.
- Choose where styles load (forum, admin panel or both) and reorder them by mouse or keyboard.
- Export one style or back up the whole list as JSON. Preview changes before importing.
- Inspect, validate, reorder, enable, disable, delete and transfer styles from the CLI, even if a style hides the admin controls.

## Installation

Style Manager supports **Flarum 1.8** (`flarum/core ^1.8.0`) and uses the same PHP
and database requirements as Flarum. Flarum 2.x is not supported.
The first public test release, `v0.1.0`, is in preparation. Install from source for now.

Back up your forum before trying the extension. Start in the **Flarum root**, the
directory containing `flarum` and `composer.json`. This example puts the source
next to your forum directory.

```sh
git clone https://github.com/SmartTeachCN/flarum-style-manager.git ../flarum-style-manager
composer config repositories.style-manager path ../flarum-style-manager
composer require smartteachcn/flarum-style-manager:@dev
php flarum extension:enable smartteachcn-style-manager
php flarum cache:clear
```

Composer installs Less.php and may link the source directory into `vendor`.
Keep that directory in place. If you already have the source, skip `git clone`
and point `composer config` at the directory containing the extension's `composer.json`.

## Quick start

To add a little space below each discussion title, open **Style Manager** in the
admin panel and choose **Add style**.

1. Name the style *Discussion spacing* and leave **Apply to** set to **Forum**.
2. Paste the following rule into **CSS / Less**.

   ```css
   .DiscussionListItem-title {
     margin-bottom: 8px;
   }
   ```

3. Leave **Enable this style** on, save and reload the discussion list.
4. Switch the style off and reload to compare the spacing. You can still edit the disabled style.

Existing custom CSS in **Appearance** stays in place. The [usage guide](docs/usage.md)
explains how to split it into separate styles.

## Screenshots

![Styles in load order with individual targets, notes and switches](docs/images/styles.png)

[Code editor](docs/images/editor.png) · [Import preview](docs/images/import.png) (both in Simplified Chinese)

## Emergency recovery

If a style makes the admin panel unusable, run this from the Flarum root and reload the page.

```sh
php flarum style-manager:disable
```

This disables all styles in Style Manager and keeps their source.
See [Recover admin access](docs/maintenance.md#recover-admin-access) to find the problem and restore styles individually.

## Documentation

- [Usage guide](docs/usage.md) covers editing, load order, Less and troubleshooting.
- [CLI reference](docs/cli.md) lists all nine commands, options and examples.
- [Import, export and JSON format](docs/format.md) explains how to share styles and restore backups.
- [Maintenance](docs/maintenance.md) covers recovery, upgrades, deactivation and removal.

## License

[MIT](LICENSE.md)
