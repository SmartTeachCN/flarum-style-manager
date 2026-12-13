# Import, export and JSON format

[Style Manager](../README.md) · **English** · [简体中文](zh-Hans/format.md)

The admin panel and the [CLI](cli.md) use the same UTF-8 JSON format. You can
export a style from one forum and import it into another without editing the file.

## Export styles

- To share one style, open its **More actions** menu and choose **Export style**.
- To back up the list in load order, choose **Export all styles**. The browser downloads `style-manager.json`.

Exports include full source code and admin notes. Check the notes before sharing a file.

## Import styles

1. Choose **Import styles**, then **Choose file** and select a JSON file.
2. Choose an import mode. The preview updates as you change the options.
3. Check the incoming styles' positions, targets and enabled states under **Validated preview**.
4. For a replacement, tick the confirmation box after the preview is ready. Choose **Import styles** to apply the changes.

![Simplified Chinese preview showing four disabled styles in positions 5 through 8](images/import.png)

| Import mode | Result |
| --- | --- |
| **Append to current styles** (default) | Adds the incoming styles at the end. Existing styles keep their order and enabled states. |
| **Replace all current styles** | **Deletes all current styles and their source**, including disabled styles. Export a backup first. |

Both modes disable incoming styles by default. **Preserve original enabled states**
publishes any styles marked as enabled, including admin styles. Review the source
in the file before turning this on. To restore the order and enabled states from
a backup, select **Replace all current styles** and **Preserve original enabled states** together.

Each imported style gets a new ID. Names can repeat, so appending the same file
twice creates two copies. An empty `styles` array leaves the list unchanged when
appended and clears it on confirmed replacement.

## If an import fails

Both preview and import check the file structure and compile every style that
would remain, including disabled styles. An append can therefore fail because of
an existing style. Check the style named in the error against the [Less rules](usage.md#split-up-existing-custom-css).

If someone edits the list after your preview, reload the page and select the file
again to preview it against the latest list. A validation error, conflicting edit
or failed database write leaves the previous list and published CSS intact.

## JSON format v1

`schemaVersion` identifies the JSON format independently of the extension release.
The example below is a complete single-style export.

```json
{
  "format": "smartteachcn-style-manager",
  "schemaVersion": 1,
  "styles": [
    {
      "name": "Discussion spacing",
      "note": "Leave room below the title",
      "target": "forum",
      "enabled": true,
      "source": "@gap: 8px;\n.DiscussionListItem-title { margin-bottom: @gap; }\n"
    }
  ]
}
```

The top-level object and each style object require exactly the fields listed below.
Leave out site details, IDs, revision tokens and compiled CSS.

| Top-level field | Value |
| --- | --- |
| `format` | The string `"smartteachcn-style-manager"`. |
| `schemaVersion` | The integer `1`. |
| `styles` | An array of style objects in load order, even for a single style. |

| Style field | Value |
| --- | --- |
| `name` | A nonblank string. |
| `note` | A string. Use `""` for no note. |
| `target` | `"forum"`, `"admin"` or `"both"`. |
| `enabled` | A JSON boolean (`true` or `false`). |
| `source` | A nonblank string containing CSS or Less. |
