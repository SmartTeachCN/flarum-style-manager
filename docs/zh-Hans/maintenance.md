# 维护指南

[样式管理器](../../README.zh-Hans.md) · [English](../maintenance.md) · **简体中文**

以下命令均在 Flarum 根目录执行。Composer 包名为 `smartteachcn/flarum-style-manager`，
Flarum 扩展 ID 为 `smartteachcn-style-manager`。

## 恢复后台访问

如果样式遮挡了后台控件，请在服务器上执行以下命令，然后刷新受影响的页面。

```sh
php flarum style-manager:disable
```

省略样式 ID 时，效果与 `php flarum style-manager:disable --all` 相同。
命令会跳过编译，停用样式管理器中的全部前后台样式。即使已有源码无法编译，也可以在不登录后台的情况下恢复访问。

扩展本身仍处于启用状态，样式 ID、源码、备注和加载顺序都会保留。
「外观」中的自定义 CSS 和其他扩展的样式仍然生效。

1. 执行 `php flarum style-manager:validate`，检查是否有编译错误。
2. 用 `php flarum style-manager:list` 找到可疑样式的 ID，代入 `php flarum style-manager:show ID` 查看源码。即使编译通过，CSS 规则也可能遮挡按钮。
3. 回到后台[编辑样式](usage.md#添加和编辑)，修正代码后保存。
4. 通过列表开关或 `php flarum style-manager:enable ID` 逐一启用样式，每次刷新页面检查效果。

## 升级

升级前先[导出样式](format.md#导出样式)，并备份论坛数据库。
如果使用本地开发版，请先[切换到发布版](#切换到发布版)。已安装发布版的论坛可直接更新软件包，执行数据库迁移并清理缓存。

```sh
composer update smartteachcn/flarum-style-manager --with-dependencies
php flarum migrate
php flarum cache:clear
```

Composer 会按论坛 `composer.json` 中的版本约束更新。如果目标版本超出当前范围，请先修改版本约束。

如果样式管理器提示数据库尚未初始化，请执行 `php flarum migrate`，然后刷新页面。
所需的数据表或字段尚未创建时，论坛前台和管理后台仍可打开。升级过程中无需停用再启用扩展。

## 切换到发布版

先备份样式和数据库。如果之前配置了本地 `path` 仓库，请将它改为 GitHub 仓库，让 Composer 读取发布标签。
如果 Packagist 已收录此包，可将第一条命令改为 `composer config --unset repositories.style-manager`。

```sh
composer config repositories.style-manager vcs https://github.com/SmartTeachCN/flarum-style-manager
composer require smartteachcn/flarum-style-manager:"^0.1.0"
php flarum migrate
php flarum cache:clear
```

## 临时停用扩展

如需备份，请在扩展仍启用时导出样式。停用扩展后，`style-manager:*` 命令也会随之停用。

临时停用扩展会保留样式、加载顺序和启用状态。
如果希望重新启用扩展后所有样式都保持停用，请先执行 `php flarum style-manager:disable`，再停用扩展。

```sh
php flarum extension:disable smartteachcn-style-manager
php flarum cache:clear
```

恢复使用时，依次执行 `php flarum extension:enable smartteachcn-style-manager` 和 `php flarum cache:clear`。

## 卸载

先按上节步骤停用扩展。如果要保留数据库中的样式，直接[移除软件包](#移除软件包)即可。

### 清除数据（可选）

**回滚迁移会删除扩展的数据表，永久清除全部样式、源码和备注。**
如需清除数据，请在移除 Composer 包之前，使用 Flarum 后台的扩展卸载功能，或执行以下命令。

```sh
php flarum migrate:reset --extension=smartteachcn-style-manager
```

### 移除软件包

```sh
composer remove smartteachcn/flarum-style-manager
php flarum cache:clear
```

如果曾为样式管理器单独配置仓库，还可以移除该配置。

```sh
composer config --unset repositories.style-manager
```
