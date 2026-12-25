# Changelog

所有重要的变更都会记录在此文件中。

格式基于 [Keep a Changelog](https://keepachangelog.com/zh-CN/1.1.0/)，
版本号遵循 [语义化版本](https://semver.org/lang/zh-CN/)。

## [Unreleased]

### 安全修复

- 后台子权限改为 fail-closed：`AdminController::requirePerm()` 对未声明 `$permKey` 的非超管用户不再放行；为 `AdminMenuController`、`DevelopmentController`、`CommentController`、`UpdateController`、`PluginController` 补齐 `$permKey` 与子权限校验
- `AdminMenuController` 所有写操作限制为超管，并限制可更新字段，防止通过改写 `active_rule` 提升权限；基础数据菜单 5 补充 `active_rule`
- `DevelopmentController` 统一复用 `resolvePath()`：增加 `view` 子权限、严格目录边界、拒绝符号链接，并禁止访问 `config/`、`var/`、`vendor/`、`.git/` 及入口敏感文件
- `RBAC::guard()` 在权限数据查询异常时改为 fail-closed
- 公开 `/api/zquery` 强制 `status='publish'`，禁止读取草稿/私有节点
- `install/index.php` 对数据库驱动、库名、主机、端口与表前缀做严格白名单校验；`ZapConfig` 使用 `var_export()` 安全导出 SQLite 路径
- `ApiAuth` 校验管理员启用状态并落实 Bearer Token `scopes`；`/api/admin/*` 会话态写操作增加 CSRF 守卫
- 更新下载默认关闭 SSL 降级重试（可通过 `security.update_insecure_fallback` 开启），并逐跳校验重定向目标主机与 HTTPS
- 修复插件市场搜索词 XSS、主题自定义页路径与转义、`Startup` 生产环境异常信息泄露；`.htaccess` 增加 `storage/*.php` 禁执行
- 从版本库移除 `config/config.php`、`config/database.php`、`config/backup.database.php` 跟踪并补全 `.gitignore`（需轮换已泄露的 `app_key`）

### 修复

- `CreateTables.php` 与迁移结构对齐：`jobs.payload` 改为 `text`、`jobs.status` 改为 `varchar(20)`、`files` 字段长度与 `idx_uid` 索引、`migrations.migration` 长度统一为 191
- `Migrator` 单条迁移包裹事务并新增 `rollback()`，`Migrate -r` 支持回滚最后一批（`--batch=N` 指定批次）
- `QueueWorker --tries` 生效；`RedisQueue` 任务携带唯一 ID 与队列名，避免重复载荷去重与失败重投错队列
- `LoginThrottle` 在限流表缺失时降级而不导致登录页 500
- `RecentPostsWidget` 修正发布状态与发布时间排序；`UploadController` 图片/文件上传权限冲突修复
- 后台控制台视觉美化：新增渐变欢迎横幅、软色统计卡片（单行 5 列自适应）、统一圆角卡片与柔和表格/徽标样式；修正单页列表草稿状态判断（原 `!empty(status)` 会把非 publish 字符串判为已发布）
- `ApiController::input()` 参数显式可空；`AdminMenuController::save()` 移除冗余 `unset`
- 修正 `config/database.sample.php` 键名、`config/security.sample.php` 新增项、`config/storage.php` 注释与 README 描述

## 说明

历史版本变更未逐条记录，详见各版本提交记录。
