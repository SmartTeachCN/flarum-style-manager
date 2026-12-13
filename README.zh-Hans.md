# Style Manager

在 Flarum 后台按条目管理 CSS / Less：为不同用途分别命名、记录管理员备注、调整加载顺序，而不必把所有定制代码放在同一个样式表中。

[English](README.md) · **简体中文**

> 本项目正在准备面向 **Flarum 1.8** 的首次公开测试版本 **v0.1.0**。下文的正式包安装方式仅在该版本发布后适用，不代表目前已经发布。建议先备份论坛，再在测试环境中试用。

## 功能

- 每份样式独立命名，可填写管理员备注，单独启用、停用或删除。
- 支持论坛前台、管理后台、前后台同时生效三种作用范围。
- 通过拖动手柄或键盘操作菜单调整加载顺序。
- CSS / Less 编辑器提供语法高亮、行号、撤销与重做、查找替换和全屏模式。
- 发布前使用 Less.php 编译校验；保存失败时保留原有样式。
- 导出单条或全部样式，导入前先查看经过校验的预览。
- 提供查询、校验、导入导出、排序、启停、删除等命令行操作，后台不可用时也能紧急停用全部样式。

### 界面截图

样式列表（英文界面）：

![英文样式列表，展示加载顺序与各项操作](docs/images/styles.png)

代码编辑器（简体中文界面）：

![简体中文样式编辑器，展示 CSS 与 Less 源码编辑区域](docs/images/editor.png)

## 安装

需要 **Flarum 1.8**（`flarum/core ^1.8.0`）及其支持的 PHP、数据库运行环境。Less.php 依赖由 Composer 安装。以下命令均在 **Flarum 根目录**执行，而不是本扩展目录；请使用具备相应应用和文件操作权限的服务器账号。

### 发布前：通过本地 path 仓库安装

先取得 [smartteachcn/flarum-style-manager](https://github.com/SmartTeachCN/flarum-style-manager) 的源码检出目录。将下面的绝对路径替换为本扩展 `composer.json` 所在目录：

```sh
composer config repositories.style-manager path /absolute/path/to/flarum-style-manager
composer require smartteachcn/flarum-style-manager:@dev
php flarum extension:enable smartteachcn-style-manager
php flarum cache:clear
```

这只是在当前论坛的 Composer 配置中添加本地仓库，并不发布软件包。Composer 可能将该目录以符号链接的方式接入 `vendor`，因此安装期间不要移走或删除源码目录。

### v0.1.0 发布后：安装已发布的软件包

未配置上述开发用 path 仓库时，可在版本发布后执行：

```sh
composer require smartteachcn/flarum-style-manager:"^0.1.0"
php flarum extension:enable smartteachcn-style-manager
php flarum cache:clear
```

从本地源码切换到已发布的软件包时，先移除之前添加的仓库配置，再执行上面的安装命令：

```sh
composer config --unset repositories.style-manager
```

Composer 包名是 `smartteachcn/flarum-style-manager`，Flarum 扩展 ID 是 `smartteachcn-style-manager`，两者不要混用。

## 日常使用

1. 进入管理后台的 **样式管理器** 页面，点击“添加样式”。简体中文界面需要启用 Flarum 简体中文语言包，并选择简体中文。CLI 使用论坛默认语言。
2. 填写名称、可选的管理员备注，以及 CSS 或 Less 源码。
3. 选择作用范围：论坛前台、管理后台或两端。新建样式默认作用于论坛前台，启用开关默认打开；不希望立即生效时，请先关闭开关。
4. 保存后才会编译并发布。如果编译失败，原先保存的版本仍然有效，编辑框中的草稿也会保留。

样式按列表**从上到下**加载，仍遵循 CSS 的优先级和层叠规则；后加载并不意味着一定覆盖更高优先级的选择器。拖动左侧手柄即可排序。使用键盘时，按 Tab 移到某条样式的“更多操作”按钮，按 Enter 打开菜单，再用 Tab 选择“上移”或“下移”并按 Enter。排序和列表中的启停操作会自动保存。

保存成功后，新加载的页面会引用新的 CSS 地址，日常编辑不需要手动清理 Flarum 缓存。已经打开的前台、后台页面需要刷新。如果其他管理员在此期间修改了列表，请先复制未保存的代码，再刷新页面重新操作，避免覆盖他人的改动。

### 编写样式

每份源码由 Less.php **独立编译**，停用的样式也会校验。条目之间不共享 Less 变量和混入，也不会注入 Flarum 自身的 Less 变量。需要跟随主题颜色时，可以使用 `var(--primary-color)` 等 CSS 自定义属性：

```less
@spacing: 12px;
.DiscussionListItem {
  padding-block: @spacing;
  .DiscussionListItem-title { color: var(--primary-color); }
}
```

不支持文件导入和 `data-uri()`。正常保存及导入预览会编译操作结果中的全部样式，因此停用条目的语法错误也可能阻止保存。紧急“停用全部”命令是例外，不需要编译旧源码。

### 权限与安全

只有论坛管理员可以通过 Web 接口管理、导入或导出样式。管理员备注不会写入生成的 CSS，但**已发布的 CSS 文件可以公开访问**。请勿在源码中放入密钥或其他敏感信息，也不要把停用当作撤回已公开内容的保密措施。导出文件包含完整源码和管理员备注，应妥善保管。CLI 使用本机 Flarum 进程的权限，请同时限制服务器账号的访问范围。

作用于后台的 CSS 可能隐藏按钮，甚至使整个管理界面无法操作。启用前检查代码，并保留可用的服务器命令行入口。

## 导出与导入

在列表页面点击“导出全部样式”，或在某条样式的更多菜单中导出该条。导入时选择 UTF-8 JSON 文件，先检查经过校验的预览，再提交。

![导入预览显示新样式的加载顺序和默认停用状态](docs/images/import.png)

- 默认**追加**到列表末尾，并**停用所有新导入的样式**。已有条目的启停状态不变。
- 名称不作为唯一标识。重名不会覆盖，重复导入同一个文件会生成新条目。
- 勾选“保留原始启用状态”后，文件中已启用的样式会立即发布，包括作用于后台的样式。请先检查来源和源码。
- **替换会删除当前全部样式及其源码**，包括已停用的条目。请先导出备份，再明确确认替换。
- 想还原导出时的顺序和启停状态，请同时选择“替换全部现有样式”和“保留原始启用状态”。导入后会分配新的本地 ID。
- `styles` 为空数组也是有效文件：追加时不改变列表，确认替换后则清空列表。

预览和正式提交都会校验文件结构，并编译最终列表中的每份源码，包括停用条目。结构错误、编译错误、版本冲突或数据库写入失败，不会发布一半的结果，也不会清除原有的托管 CSS 缓存。预览后若列表有变化，请刷新页面并重新预览。

### JSON 格式 v1

```json
{
  "format": "smartteachcn-style-manager",
  "schemaVersion": 1,
  "styles": [
    {
      "name": "讨论列表间距",
      "note": "仅在论坛前台生效",
      "target": "forum",
      "enabled": true,
      "source": "@gap: 12px;\n.DiscussionListItem { padding-block: @gap; }\n"
    }
  ]
}
```

文件必须是 UTF-8 JSON，顶层恰好包含示例中的三个字段。`format` 必须为 `smartteachcn-style-manager`，`schemaVersion` 必须为整数 `1`。`styles` 数组从首项到末项对应加载顺序，单条导出也使用数组。

每条样式必须恰好包含以下五个字段：

| 字段 | 要求 |
| --- | --- |
| `name` | 非空白字符串。 |
| `note` | 字符串，可以为空。 |
| `target` | `forum`、`admin` 或 `both`。 |
| `enabled` | JSON 布尔值，不能使用字符串或数字代替。 |
| `source` | 非空白的 CSS / Less 源码字符串。 |

不要附加本地 ID、站点信息、修订标识或编译产物。交换格式版本与扩展发布版本是两回事。

## 命令行管理

以下命令均在 Flarum 根目录执行。先用 `php flarum style-manager:list` 查看本地持久 ID，再将示例中的 `ID` 替换为实际值。改名、移动不会改变 ID；导入会生成新 ID。加载位置从 **1** 开始，不能超出当前列表范围。

| 命令 | 用途与选项 |
| --- | --- |
| `style-manager:list` | 按加载顺序列出样式。 |
| `style-manager:show ID` | 查看单条样式，包含管理员备注和完整源码。 |
| `style-manager:enable ID` | 启用单条；用 `--all` 代替 ID 可启用全部。支持 `--dry-run`。 |
| `style-manager:disable [ID]` | 停用单条；省略 ID 或使用 `--all` 时停用全部。支持 `--dry-run`。 |
| `style-manager:validate [ID]` | 编译检查单条；省略 ID 或使用 `--all` 时检查全部，不写入数据库。 |
| `style-manager:move ID POSITION` | 移到指定的加载位置，位置从 1 开始。支持 `--dry-run`。 |
| `style-manager:delete ID` | 确认后删除条目及源码。`--force` 跳过确认；`--dry-run` 仅预览，不提示确认也不保存。 |
| `style-manager:export [FILE]` | 导出全部，或用 `--id=ID` 仅导出单条。省略文件名或使用 `-` 时输出到标准输出；`--force` 允许覆盖已有普通文件。 |
| `style-manager:import [FILE]` | 从文件导入；省略文件名或使用 `-` 时读取标准输入。支持 `--replace`、`--preserve-enabled`、`--dry-run`、`--force`。 |

全部九条命令都支持 `--json`，用于输出机器可读的成功结果；导出到标准输出时始终输出可交换的 JSON 文档。成功退出码为 0，失败为非零。不要同时指定 ID 参数和 `--all`。可用 `php flarum help style-manager:import` 查看对应命令的完整帮助，其他命令同理。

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

### 文件与管道

```sh
php flarum style-manager:export backup.json
php flarum style-manager:export --id=ID > single.json
php flarum style-manager:import single.json --dry-run
php flarum style-manager:import single.json
php flarum style-manager:import backup.json --replace --preserve-enabled --dry-run
php flarum style-manager:import backup.json --replace --preserve-enabled
php flarum style-manager:export - | php flarum style-manager:import - --dry-run
```

CLI 与网页一样，默认追加并停用导入条目。真正执行 `--replace` 时需要确认；如果从标准输入读取 JSON，或使用 `--no-interaction`，则必须显式传入 `--force` 才能替换。`--force` 不会跳过格式和编译校验。文件路径指向服务器本地文件；导出目标必须是普通文件，不能是目录或符号链接。备份请放在不能通过网站公开访问的位置。

## 紧急恢复

如果样式隐藏了后台控件，在 Flarum 根目录执行以下命令，再刷新受影响的前台、后台页面：

```sh
php flarum style-manager:disable
```

无参数的 `disable` 与 `disable --all` 等效。它会从新加载的页面撤下本扩展管理的全部前后台样式，同时保留 ID、源码、备注和顺序。不需要登录后台，也不需要旧源码能够成功编译。Flarum“外观”设置中的自定义 CSS 和其他扩展的样式不受影响。

恢复访问后先检查源码：

```sh
php flarum style-manager:validate
php flarum style-manager:show ID
```

在后台编辑器中修复问题，再逐条启用，或执行 `php flarum style-manager:enable ID`。不要未经检查就重新启用全部样式。

## 升级

先导出 JSON 备份，并备份论坛数据库。使用已发布软件包的安装可执行：

```sh
composer update smartteachcn/flarum-style-manager --with-dependencies
php flarum migrate
php flarum cache:clear
```

Composer 仍受论坛 `composer.json` 中版本约束的限制；跨出当前约束范围升级时，需要有意识地修改约束。本地 path 安装应先更新源码检出目录，再回到 Flarum 根目录执行同样的命令。

已启用的扩展在更新代码后也需要执行 `php flarum migrate`。所需表和字段尚未创建时，前台、后台仍可打开，样式管理页面会提示执行迁移。迁移完成后刷新页面即可，无需重新启用扩展。

## 停用与卸载

请在扩展仍启用时先导出备份。临时停用扩展会保留源码、顺序和各项启用状态。

```sh
php flarum extension:disable smartteachcn-style-manager
php flarum cache:clear
```

如需让所有样式在重新启用扩展后仍保持停用，请在停用扩展之前运行 `php flarum style-manager:disable`。

停用后如需移除软件包：

```sh
composer remove smartteachcn/flarum-style-manager
php flarum cache:clear
```

单纯执行 Composer 移除不会删除数据库中保存的列表。如果还要清除扩展数据，应在**移除 Composer 包之前**使用 Flarum 提供的卸载／清除数据操作，或在停用扩展后执行：

```sh
php flarum migrate:reset --extension=smartteachcn-style-manager
```

**该迁移回滚会删除扩展的数据表，永久清除所有样式、源码和备注。** 普通升级或临时停用不需要执行。以后可能恢复样式时，请保留导出文件。

## 适用范围与限制

- 面向 Flarum 1.8，不代表兼容 Flarum 2，也不保证兼容所有第三方主题或扩展。
- 仅管理 CSS / Less，不执行 JavaScript，不编辑 HTML 模板，也不接管 Flarum“外观”中的自定义 CSS；已有定制不会自动迁入。
- 不共享 Less 作用域，不支持文件导入及 `data-uri()`；CSS 规则本身也不会与页面其他样式隔离。
- Web 管理仅限管理员，没有单独授权给其他用户组的编辑权限。
- JSON 是可迁移的样式备份，不是完整论坛备份，也不会保留原站点的本地 ID。

## 许可证

[MIT](LICENSE.md)
