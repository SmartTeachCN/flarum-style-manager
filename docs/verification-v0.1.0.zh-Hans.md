# Style Manager v0.1.0 验证报告

本地功能验证和 GitHub Actions 均已通过。扩展支持 Flarum 1.8，最低支持 PHP 8.2。真实站点的 Less 迁移尚未验证。

## 环境和数据范围

- 使用 `flarum-workspace/forum` 的 Flarum 1.8.22、PHP 8.5.12、MySQL 8.4.11 和 Node.js 22。PHP 验证环境关闭了旧依赖的弃用提示。
- 原论坛的本地扩展元数据、图标和缓存已刷新，其他包的锁定记录未变。原有 3 条样式通过 CLI 校验。将其导出并通过管道试导入，预览保留原有启用状态，新增 3 条均为停用。没有写回样式。
- 原论坛浏览器会话没有管理员权限。浏览器写入和生命周期测试使用从该实例复制的运行环境、独立本地数据库和测试管理员。副本安装了简体中文语言包 1.6.4。截图中的样式是本地演示数据。未连接生产服务器，未改写原始备份。

## 结果

| 项目 | 结果 |
| --- | --- |
| 本地化 | 英文和简体中文各 169 个键，键名与参数一致。检查了管理页、编辑器、导入导出、CLI 帮助与错误信息。 |
| 管理流程 | 新建和编辑后刷新仍保留。菜单和拖动均能排序。验证了启停、删除、编译说明、全屏与退出、撤销、重做、查找替换。 |
| 编译失败 | 未定义变量能定位到第 2 行并保留草稿。缺少结束符时显示中文行列信息与源码片段。独立条目引用另一条目的变量或混入时被拒绝，已发布集合保持不变。 |
| 导入导出 | 浏览器单条和全部导出内容与 CLI 一致。无效 JSON 和过期修订均被拒绝。默认追加停用，替换要求确认。保留启用状态并替换后，导出内容与备份一致。 |
| 样式范围及恢复 | 检查了前台与后台实际加载的 CSS 规则。后台示例使表单间距从 24px 变为 12px。执行 `php flarum style-manager:disable` 后恢复 24px，两端的 CSS 均被撤下，4 份源码、备注与顺序保留。 |
| 安装及升级 | 通过 Composer 从临时分发归档的解压目录全新安装，启用后列表为空，随后成功导入并刷新。用本次改动前的开发版本升级，迁移后源码、顺序、启用状态和本地 ID 一致。没有更早的公开版本可供升级测试。 |
| 禁用及卸载 | 禁用扩展后不再加载样式，命令注销。重新启用后样式和 ID 保持不变。停用、回滚迁移并移除包后，表及迁移记录均已清除，论坛返回 HTTP 200。 |
| 自动化 | `composer test:setup` 使用单独测试数据库。`composer test` 通过 17 个单元测试和 24 个集成测试，共 551 个断言。 |
| 前端 | `npm ci --engine-strict`、`npm run format-check`、`npm run check-typings`、`npm run build` 通过。两个目录独立构建的 JS、源码映射和许可证逐字节一致。Webpack 报告 3 条体积相关警告，管理端 JS 约 529 KiB。 |
| 依赖 | `composer validate --strict`、锁文件安装预检及 `actionlint` 通过。保留 npm 锁文件，扩展自身的 Composer 锁文件按库项目约定不入库。最低支持版本与 CI 中的最低 PHP 版本一致。 |
| GitHub Actions | 提交 `d18e906` 的 [PHP 工作流](https://github.com/SmartTeachCN/flarum-style-manager/actions/runs/49243368533) 和 [JS 工作流](https://github.com/SmartTeachCN/flarum-style-manager/actions/runs/49243368636) 全部通过。PHP 8.2 覆盖 MySQL 8.0（空前缀和 `flarum_`）和 MariaDB 10.11，PHP 8.5 覆盖 MySQL 8.4。 |
| 归档 | JS 工作流核对了生产构建产物和 `git archive` 内容。归档包含已构建的 JS、许可证、文档与截图，排除开发依赖、测试和前端工具链。 |

最终发布提交的 CI 记录和干净实例的分发包安装结果见 [v0.1.0 发布说明](https://github.com/SmartTeachCN/flarum-style-manager/releases/tag/v0.1.0)。

## 真实样式迁移待办

原论坛的 `custom_less` 为空。本地工作区及找到的智教论坛迁移资料中，没有可确认来源的自定义 Less 源码。因此没有生成智教联盟导入 JSON，也没有验证真实页面的视觉等价性。

另用本地示例验证了拆分方法。将使用的变量和混入定义放回各自条目后，按原顺序编译的 CSS 与合并源码的输出仅相差条目间换行。反转条目会改变同优先级规则的覆盖顺序。取得真实快照后，需保留原件，按用途与依赖拆分，在本地核对编译结果、加载顺序、移动端和桌面端表现，再交付可导入的 JSON。

## 截图和人工验收

- [英文样式列表](images/styles.png) · [中文编辑器](images/editor.png) · [中文导入预览](images/import.png)
- [英文安装说明](../README.md#installation) · [中文安装说明](../README.zh-Hans.md#安装) · [首版变更记录](../CHANGELOG.md)。Composer 的支持邮箱为 `dev@smart-teach.cn`。
- 扩展禁用时，Flarum 会显示 Composer 中的英文标题和描述。少数 Less.php 底层诊断及 Symfony 通用命令参数使用上游原文。未验证 Flarum 2。
- 原本地论坛的 Flarum 核心 `xslt-polyfill` 资源返回 404。隔离副本运行 `php flarum assets:publish` 后返回 200。原论坛未重新发布核心资源。
