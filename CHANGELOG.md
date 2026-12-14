# Changelog

## v0.1.0 · First public test

Style Manager lets Flarum 1.8 administrators split a stylesheet into named CSS or Less entries, reorder them and control where they load. This is the first public test version. Start on a test forum and keep a backup of your original styles.

### Included

- Apply a style to the forum, the admin panel or both. Drag entries or use the keyboard-accessible menu to change their load order.
- Edit code with highlighting, folding, completion, find and replace, undo, redo and full-screen mode. Add private notes for other administrators.
- Check every source before saving. A compilation error or a conflicting edit leaves the published collection intact.
- Export one entry or the full collection as UTF-8 JSON v1. Preview an import, append disabled entries by default or explicitly confirm replacement.
- Manage styles from nine CLI commands. Run `php flarum style-manager:disable` to recover access if a style hides the admin controls. This retains the source and skips compilation.
- Use the admin UI and CLI in English or Simplified Chinese.

### Installation and testing

Requires Flarum 1.8 and PHP 8.2 or later. Follow the [English guide](README.md) or [简体中文指南](README.zh-Hans.md). For an existing development installation, export a backup before updating, then run `php flarum migrate` and `php flarum cache:clear` in the forum root.

Please test editing, reordering, scope changes and a JSON round trip. When reporting an issue, include the Flarum and PHP versions, the selected language, and a minimal example with private information removed.

### Known limitations

- Each entry compiles independently. Keep Less variables and mixins with the rules that use them. Moving entries changes CSS order only. File imports and `data-uri()` are unavailable.
- The extension does not migrate Appearance custom CSS automatically. Refresh existing tabs to load newly published styles.
- Generated CSS is public. Exports include source and private notes. Review imported code before preserving its enabled states.
- Some detailed diagnostics come directly from Less.php in English. Flarum 2 compatibility has not been tested.
