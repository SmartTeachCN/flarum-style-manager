# CLI 参考

[样式管理器](../../README.zh-Hans.md) · [English](../cli.md) · **简体中文**

启用扩展后，在 Flarum 根目录执行命令。CLI 使用本机 Flarum 进程的权限，提示信息跟随论坛默认语言。

```sh
php flarum style-manager:list
php flarum help style-manager:import
```

第一条命令列出所有样式，第二条查看导入命令的帮助。请把示例中的 `ID` 换成列表里的样式 ID。
改名和调整顺序不会改变 ID，导入的样式会分配新 ID。

## 命令一览

执行时在命令前加上 `php flarum`。方括号表示可选参数。

| 命令 | 用途 | 选项 |
| --- | --- | --- |
| `style-manager:list` | 按加载顺序列出样式 ID、名称、生效范围、位置和启用状态。 | `--json` |
| `style-manager:show ID` | 查看指定样式的详细信息，包括备注和完整源码。 | `--json` |
| `style-manager:validate [ID]` | 编译校验指定样式，默认检查全部样式，包括已停用的样式。不会保存改动。 | `--all`、`--json` |
| `style-manager:enable ID` | 启用指定样式。将 `ID` 换成 `--all` 可启用全部样式。 | `--all`、`--dry-run`、`--json` |
| `style-manager:disable [ID]` | 停用指定样式。省略 `ID` 时跳过编译，停用全部样式。 | `--all`、`--dry-run`、`--json` |
| `style-manager:move ID POSITION` | 将样式移到指定位置，取值从 `1` 到当前样式总数。 | `--dry-run`、`--json` |
| `style-manager:delete ID` | 确认后删除指定样式及其源码。 | `--dry-run`、`--force`、`--json` |
| `style-manager:export [FILE]` | 默认导出全部样式，也可用 `--id=ID` 只导出一份。 | `--id=ID`、`--force`、`--json` |
| `style-manager:import [FILE]` | 按文件顺序导入，默认追加到列表末尾并停用新样式。 | `--replace`、`--preserve-enabled`、`--dry-run`、`--force`、`--json` |

样式 ID 和 `--all` 不能同时指定。对 `disable` 和 `validate` 而言，省略 ID 与指定 `--all` 效果相同。
如果需要跳过编译停用全部样式，请参阅[紧急恢复](maintenance.md#恢复后台访问)。

## 查看和调整样式

以下示例先查看并校验源码，再预览将样式移到首位的效果，最后执行移动。
`--dry-run` 只显示操作后的列表，不会保存改动，也不会要求确认。

```sh
php flarum style-manager:show ID
php flarum style-manager:validate ID
php flarum style-manager:move ID 1 --dry-run
php flarum style-manager:move ID 1
```

想暂时停用一份样式，可执行 `php flarum style-manager:disable ID`，之后用 `php flarum style-manager:enable ID` 恢复。
如需删除，先用 `php flarum style-manager:delete ID --dry-run` 预览，去掉 `--dry-run` 后执行并确认。
加上 `--force` 可跳过删除确认。

## 导出到文件或标准输出

备份应放在网站无法公开访问的目录。以下示例将文件保存在服务器当前用户的主目录中。

```sh
php flarum style-manager:export "$HOME/styles.json"
php flarum style-manager:export "$HOME/one-style.json" --id=ID
```

导出目标必须是普通文件，不能是目录或符号链接。覆盖已有文件时加上 `--force`。
省略 `FILE` 或使用 `-` 时，命令会将[可直接导入的 JSON](format.md) 写入标准输出，无需额外指定 `--json`。

## 从文件或标准输入导入

指定服务器上可读的普通文件即可导入。省略 `FILE` 或使用 `-` 时，命令从标准输入读取 JSON。
下面的最后一条命令把导出结果直接传给导入命令做预览，不会改动现有样式。

```sh
php flarum style-manager:import "$HOME/one-style.json" --dry-run
php flarum style-manager:import "$HOME/one-style.json"
php flarum style-manager:export - | php flarum style-manager:import - --dry-run
```

要按备份还原加载顺序和启用状态，建议先预览再执行。**`--replace` 会删除全部现有样式**，包括已停用的样式。
`--preserve-enabled` 会立即启用文件中标为已启用的样式。

```sh
php flarum style-manager:import "$HOME/styles.json" --replace --preserve-enabled --dry-run
php flarum style-manager:import "$HOME/styles.json" --replace --preserve-enabled
```

执行替换时需要确认。从标准输入读取 JSON 并执行替换时，必须加上 `--force`。
在非交互模式（`--no-interaction`）下，替换和删除都需要 `--force`。仅预览时无需确认。
`--force` 只跳过确认，导入时仍会校验文件格式并编译样式。

## 在脚本中使用

全部 9 条命令都支持 `--json`，成功时以 JSON 格式输出结果。脚本应先检查退出码，成功为 `0`，失败为非零。

- `list --json` 返回样式摘要，`show ID --json` 返回指定样式的详细信息，包括源码、备注和加载位置。
- `validate --json` 返回 `valid` 和本次校验的 `styles`。
- 修改样式的命令加上 `--json` 后返回 `revision` 和 `styles`，预览时也一样。
- `export FILE --json` 将文件路径写入输出结果的 `file` 字段。导入时请使用导出的文件本身。
