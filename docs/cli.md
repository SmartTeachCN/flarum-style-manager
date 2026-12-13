# CLI reference

[Style Manager](../README.md) · **English** · [简体中文](zh-Hans/cli.md)

Run commands from the Flarum root while the extension is enabled. They run with
the permissions of the local Flarum process and use the forum's default language.

```sh
php flarum style-manager:list
php flarum help style-manager:import
```

Use the first command to find a style's `ID`. Substitute that value for `ID` in
the examples. Renaming or moving a style preserves its ID. Importing assigns new IDs.

## Commands

Prefix each command with `php flarum`. Square brackets mark optional arguments.

| Command | Action | Options |
| --- | --- | --- |
| `style-manager:list` | List IDs, names, targets, positions and enabled states in load order. | `--json` |
| `style-manager:show ID` | Show one style, including its note and full source. | `--json` |
| `style-manager:validate [ID]` | Compile one style or, by default, all styles including disabled ones. Saves nothing. | `--all`, `--json` |
| `style-manager:enable ID` | Enable one style. Use `--all` in place of `ID` to enable all. | `--all`, `--dry-run`, `--json` |
| `style-manager:disable [ID]` | Disable one style. Omitting `ID` disables all styles and skips compilation. | `--all`, `--dry-run`, `--json` |
| `style-manager:move ID POSITION` | Move a style to a position from `1` through the current list size. | `--dry-run`, `--json` |
| `style-manager:delete ID` | Delete a style and its source after confirmation. | `--dry-run`, `--force`, `--json` |
| `style-manager:export [FILE]` | Export the whole list or select one style with `--id=ID`. | `--id=ID`, `--force`, `--json` |
| `style-manager:import [FILE]` | Append styles in file order, disabled by default. | `--replace`, `--preserve-enabled`, `--dry-run`, `--force`, `--json` |

Use either an ID or `--all` when selecting styles. For `disable` and `validate`,
`--all` has the same effect as omitting the ID. See [emergency recovery](maintenance.md#recover-admin-access)
if you need to disable every style without compiling its source.

## Inspect and change a style

Check the source, preview moving the style to the top, then apply the move.
`--dry-run` shows the resulting list without saving or asking for confirmation.

```sh
php flarum style-manager:show ID
php flarum style-manager:validate ID
php flarum style-manager:move ID 1 --dry-run
php flarum style-manager:move ID 1
```

To turn a style off temporarily, run `php flarum style-manager:disable ID`.
Bring it back with `php flarum style-manager:enable ID`.
To preview a deletion, run `php flarum style-manager:delete ID --dry-run`.
Remove `--dry-run` to proceed. Use `--force` to skip the deletion prompt.

## Export to a file or stdout

Choose a local directory outside the web root for backups. These examples use your home directory.

```sh
php flarum style-manager:export "$HOME/styles.json"
php flarum style-manager:export "$HOME/one-style.json" --id=ID
```

The destination must be a regular file. Use `--force` to overwrite an existing one.
Directories and symbolic links are rejected. Omit `FILE` or use `-` to write the
[importable JSON document](format.md) to stdout, with or without `--json`.

## Import from a file or stdin

Pass a readable local file. To read stdin, omit `FILE` or use `-`. The last
example pipes an export straight into a preview without changing your styles.

```sh
php flarum style-manager:import "$HOME/one-style.json" --dry-run
php flarum style-manager:import "$HOME/one-style.json"
php flarum style-manager:export - | php flarum style-manager:import - --dry-run
```

To restore a backup with its original order and enabled states, preview the
replacement first. **`--replace` deletes all current styles**, including disabled ones.
`--preserve-enabled` activates styles marked as enabled in the file.

```sh
php flarum style-manager:import "$HOME/styles.json" --replace --preserve-enabled --dry-run
php flarum style-manager:import "$HOME/styles.json" --replace --preserve-enabled
```

Replacement prompts for confirmation. When replacing from stdin, pass `--force`.
With `--no-interaction`, both replacement and deletion require `--force`.
Dry runs need no confirmation. `--force` skips the prompt and keeps format and compilation checks in place.

## Scripting

All nine commands accept `--json` for machine-readable success output. Check the
exit status before parsing the result. Success returns `0` and errors return a nonzero status.

- `list --json` returns summaries. `show ID --json` includes the source, note and position.
- `validate --json` returns `valid` and the checked `styles`.
- Commands that change styles return `revision` and `styles` with `--json`, including in previews.
- `export FILE --json` reports the destination in `file` when writing to disk. Use the file itself for imports.
