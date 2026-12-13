# Style Manager 样式管理器

[English](README.md) · **简体中文**

Flarum 的自定义 CSS 集中在一个编辑框里。讨论列表的间距、节日横幅和主题配色写在一起，
活动结束后想撤下横幅，就得翻出对应的代码，手动注释或删除。

用样式管理器可以按用途拆分 CSS 和 Less。每份样式都能单独命名、编辑和启停，
也可以只导出其中一份，分享给其他站长或迁移到另一个论坛。

## 核心功能

- 为每份样式添加管理员备注，记录用途和修改原因。
- 使用 CodeMirror 6 编辑代码，支持自动补全、代码折叠、查找和替换、全屏编辑。
- 指定样式在论坛前台、管理后台或两端生效，通过拖动或键盘调整加载顺序。
- 用 JSON 备份全部样式，导入前可预览加载顺序和启用状态。
- 通过 CLI 查看、校验、排序、启停、删除或批量导入导出样式。后台无法操作时，也能用一条命令停用全部样式。

## 安装

目前支持 **Flarum 1.8**（`flarum/core ^1.8.0`），暂未适配 Flarum 2.x。PHP 和数据库要求与 Flarum 1.8 相同。
首个公开测试版 `v0.1.0` 正在筹备中，现阶段可通过本地源码安装。

试用前请先备份论坛。以下命令在 **Flarum 根目录**（包含 `flarum` 和 `composer.json` 的目录）执行，
扩展源码会下载到与论坛目录同级的 `flarum-style-manager` 目录。

```sh
git clone https://github.com/SmartTeachCN/flarum-style-manager.git ../flarum-style-manager
composer config repositories.style-manager path ../flarum-style-manager
composer require smartteachcn/flarum-style-manager:@dev
php flarum extension:enable smartteachcn-style-manager
php flarum cache:clear
```

Composer 会自动安装 Less.php，也可能在 `vendor` 下创建指向源码目录的符号链接，请保留本地源码目录。
如果已有源码，可跳过 `git clone`，将 `composer config` 中的路径改为扩展的 `composer.json` 所在目录。

## 快速入门

以增大讨论标题下方的间距为例。进入管理后台的「样式管理器」，点击「添加样式」。

1. 在「名称」中填入「讨论列表间距」，「生效范围」保留默认的「论坛前台」。
2. 将以下代码粘贴到「CSS / Less 源码」中。

   ```css
   .DiscussionListItem-title {
     margin-bottom: 8px;
   }
   ```

3. 保持「启用这份样式」开启，点击「保存」，刷新论坛前台的讨论列表查看效果。
4. 在样式列表中关闭这份样式，再刷新前台即可对比间距变化。停用后仍可编辑源码。

「外观」中的自定义 CSS 会继续生效。如需把已有代码拆成多份样式，请参阅[使用指南](docs/zh-Hans/usage.md)。

## 界面截图

![英文样式列表，显示加载顺序、生效范围、管理员备注和启用开关](docs/images/styles.png)

[代码编辑器](docs/images/editor.png) · [导入预览](docs/images/import.png)（简体中文界面）

## 紧急恢复

如果样式遮挡了后台控件，导致无法操作，请在 Flarum 根目录执行以下命令，然后刷新页面。

```sh
php flarum style-manager:disable
```

这会停用样式管理器中的全部样式，并保留源码。
排查问题和逐一恢复样式的步骤见[恢复后台访问](docs/zh-Hans/maintenance.md#恢复后台访问)。

## 详细文档

- [使用指南](docs/zh-Hans/usage.md)介绍样式编辑、加载顺序、Less 写法和常见问题。
- [CLI 参考](docs/zh-Hans/cli.md)列出全部 9 条命令、参数和示例。
- [导入导出与 JSON 格式](docs/zh-Hans/format.md)介绍如何分享样式、还原备份和编写 JSON 文件。
- [维护指南](docs/zh-Hans/maintenance.md)介绍紧急恢复、升级、停用和卸载。

## 许可证

[MIT](LICENSE.md)
