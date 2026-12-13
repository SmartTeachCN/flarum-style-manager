# Managing styles

[Style Manager](../README.md) · **English** · [简体中文](zh-Hans/usage.md)

Open **Style Manager** in the Flarum admin panel. Only administrators can manage,
import and export styles through the web interface. The page follows your Flarum
language preference. To select Simplified Chinese (`zh-Hans`), enable the Simplified Chinese language pack.

## Add or edit a style

Choose **Add style** or click the pencil beside an existing style. Give it a name
and enter CSS or Less. Use **Admin note (optional)** to explain why a rule exists
or when to remove it.

Under **Apply to**, choose **Forum** (the default), **Admin panel** or **Forum and admin panel**.
The setting controls which pages load the CSS. On those pages, selectors can match
any element, including controls added by other extensions.

New styles are enabled by default. To save one for later, turn off **Enable this style**
before saving. If you target the admin panel, check that you can run the
[recovery command](maintenance.md#recover-admin-access) in case a rule hides the controls.

![Simplified Chinese editor with a Less mixin and a mobile layout rule](images/editor.png)

CodeMirror 6 highlights syntax, numbers lines, suggests completions and folds code.
The toolbar includes **Undo**, **Redo**, **Find and replace** and **Enter full screen**.
Open **Compilation help** for a reminder of the Less rules.

Published CSS files are public, including those for the admin panel. Keep secrets
out of the source. Admin notes stay out of the CSS but appear in [JSON exports](format.md).

## Order and enable styles

Styles load from top to bottom and follow the CSS cascade. For example, if two
styles set the same property on the same selector with equal priority, the later one wins.

- Drag the handle on the left to change the order.
- With a keyboard, press `Tab` to reach **More actions** for the style, then `Enter`.
  Tab to **Move up** or **Move down** and press `Enter` again.
- Use the switch to turn a style on or off. Both toggles and order changes save automatically.
- To remove a style and its source, choose **Delete style** from the menu and confirm.

A successful change gives the generated CSS a new URL. Reload open tabs to pick it up.
The current admin page reloads automatically when its active styles change.
Routine edits need no cache clear.

## Split up existing custom CSS

Style Manager leaves the custom CSS in **Appearance** alone. Back it up first,
then move one group of related rules at a time. Keep the original order and remove
each group from **Appearance** as you enable its replacement to avoid loading it twice.

Less.php compiles each style separately. Keep Less variables and mixins in the
same style as the rules that use them. Flarum's Less variables are unavailable here.
For theme colors, use CSS custom properties such as `var(--primary-color)`.

```less
@gap: 12px;

.DiscussionListItem {
  padding-block: @gap;

  .DiscussionListItem-title:hover {
    color: var(--primary-color);
  }
}
```

File imports and `data-uri()` are unsupported. When moving code that imports a
file, copy the required rules and definitions into the style.

## If a change fails

### Compilation errors

Saving compiles the entire resulting list, including disabled
styles. Check the name and line number in the error and correct that style. The editor
keeps your draft and the previous CSS stays live. To locate a problem from the shell,
run `php flarum style-manager:validate` in the Flarum root.

### Conflicting edits

If someone else saved changes while you were editing, copy your unsaved code,
reload the page and merge your changes into the latest version.

---

For backups and transfers, see [Import and export](format.md). For scripts and bulk
changes, see the [CLI reference](cli.md).
