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
- 媒体库与设置页面权限/安全加固：媒体删除补齐 `admin_menu_18` `delete` 校验；数据库备份/备份下载/删除/还原接口补齐 `admin_menu_14` `edit` 与 POST 限制（修复 `System@backup` 绕过菜单 `active_rule` 守卫问题），下载文件名支持查询参数；基础设置 `options` 键名白名单与标量过滤，邮件/短信测试限制 `edit` 权限；日志清空、缓存清理、Slug/固定链接/多语言保存对齐对应菜单 `edit` 子权限；系统菜单页修复非超管访问列表必 403（误校验未定义的 `view` 子权限），表单下拉标题补齐转义 XSS 修复；代码编辑器删除对齐已定义的 `edit` 权限；用户/角色/权限/个人资料写操作与子页补齐 `admin_menu_8` 对应子权限（不引入未定义的 `add`），账户设置三个原生 POST 表单补齐 `csrf_field()`

### 修复

- `CreateTables.php` 与迁移结构对齐：`jobs.payload` 改为 `text`、`jobs.status` 改为 `varchar(20)`、`files` 字段长度与 `idx_uid` 索引、`migrations.migration` 长度统一为 191
- `Migrator` 单条迁移包裹事务并新增 `rollback()`，`Migrate -r` 支持回滚最后一批（`--batch=N` 指定批次）
- `QueueWorker --tries` 生效；`RedisQueue` 任务携带唯一 ID 与队列名，避免重复载荷去重与失败重投错队列
- `LoginThrottle` 在限流表缺失时降级而不导致登录页 500
- `RecentPostsWidget` 修正发布状态与发布时间排序；`UploadController` 图片/文件上传权限冲突修复
- 后台控制台视觉美化：新增渐变欢迎横幅、软色统计卡片（单行 5 列自适应）、统一圆角卡片与柔和表格/徽标样式；修正单页列表草稿状态判断（原 `!empty(status)` 会把非 publish 字符串判为已发布）
- 内容列表与左侧菜单视觉优化：顶部栏目导航通栏紧贴顶部导航栏并保留底部分隔线；列表标题默认深色悬停转蓝、状态胶囊与搜索框分组美化、操作图标右对齐与分页圆角化；侧栏改为深石板底色、圆角菜单胶囊、细引导线缩进与品牌蓝激活态
- 标签管理页（`/z-admin/tag`）优化与修复：统一圆角卡片、标签胶囊、搜索胶囊框、状态筛选（全部/使用中/未使用）、优雅空状态与右侧操作按钮；支持按名称或别名（Slug）搜索、按权限显隐操作按钮；修复列表仅截取前 20 条却无分页链接的问题（补齐分页器与每页 20/50/100 条选择）；弹窗改为窄版白色头部与品牌蓝按钮，修复表单校验失败仍关闭弹窗及弹窗与表单 ID 重复的问题；`Tag@form` 权限收紧为 `add`/`edit`
- 栏目管理页（`/z-admin/catalog`）优化与修复：统一品牌蓝主题卡片、层级引导线、文件夹图标与模型彩色胶囊；行内名称/排序改为无边框输入框（悬停/聚焦显形，改动后高亮「保存」按钮）；新增「全部展开 / 全部收起」（按层级惰性加载队列展开）与「查看栏目内容」入口；按 `add/edit/delete` 子权限显隐控件；编辑弹窗改为白色窄头与五列自适应样式卡片，保存失败保留弹窗。**修复批量「保存」按钮原写入不存在 `catalog` 表导致 SQL 报错的问题**（改为事务更新 `node` 表白名单字段并清理菜单缓存）；修复 `saveCatalog` 前置强制 `edit` 权限导致仅有 `add` 权限用户无法新增栏目的问题，并增加字段白名单、标题非空与自引用上级校验；`Catalog@form` 权限收紧为 `add`/`edit`，`quickCreate` 对齐为 `add`；栏目树子节点请求增加 15s 超时与失败兜底界面（移除常驻「正在加载栏目…」并提供「重新加载」按钮）
- 内容模型页（`/z-admin/node/types`）优化与修复：统一圆角卡片、按模型类型着色的图标方块、内容数与字段数胶囊、`全部/启用/禁用` 状态筛选胶囊与计数、胶囊搜索框与单主按钮层级；状态切换改为原地胶囊切换并实时更新计数（Toast 提示替代阻塞弹窗与整页刷新）；修复删除按钮内联 `onclick` 拼接标题存在引号转义 XSS 隐患（改为 `data-*` 属性 + 事件委托），补齐 `IS_AJAX` 布局判断与 `admin_menu_27` 子权限校验（`view/add/edit/delete`）；同步整理模型编辑页与显示配置页（卡片圆角、修复不存在的 `fa-plus-lg`/`fa-cancel` 图标、去除暗色模式硬编码白底与卡片头 clearfix 挤压、修复分组名拼接 `<option>` 的 XSS 隐患、新加字段行默认展开）
- 外观、插件与评论后台页面整体视觉统一为品牌蓝圆角卡片风格（去除重复内层标题与旧绿/条纹 `.small-box` 样式，统一胶囊筛选/搜索框、软色状态胶囊与白色头部弹窗，适配暗色模式）：
  - 主题管理：卡片网格重排（封面延迟加载、当前启用标识、悬停显示删除按钮、预览/设置/启用分组操作），列表内前端即时搜索；启用/删除改用 AJAX 局部刷新与 Swal 确认；主题市场卡片、离线错误态与分页窗口优化；主题设置与自定义页统一蓝色主题覆盖层，返回/预览入口胶囊化
  - 菜单管理：补齐「菜单列表」导航胶囊并打通编辑/列表/位置三标签切换与 URL 参数同步；构建器面板样式与栏目/页面资源首次加载去重；位置表单弹窗改为窄版白头与胶囊按钮，保存失败保留弹窗，保存后通过 `Zap.reload()` 刷新而非整页白屏；`MenuLocationController` 补齐 `$permKey = 'admin_menu_24'` 及各方法 `view/edit/delete` 权限校验
  - 小工具：左右分区卡片与区域数量角标，修复原使用不存在的 jQuery `.modal()` 导致新增/编辑弹窗无法打开的问题（改用 `bootstrap.Modal.getOrCreateInstance`），类型参数支持开关样式与描述提示，保存防重复提交与失败提示，列表行内排序边界禁用与权限显隐
  - 链接管理：左侧分组与右侧条目双卡片布局、条目数量胶囊、启用开关与图片媒体库选择器，修复暗色模式行背景硬编码白色及错误提示框 `d-block` 覆盖 `display:none` 的问题；原生 `alert/confirm` 替换为 Swal/Toast，保存改为无刷新局部重载
  - 插件与插件市场：列表/网格视图切换（记忆偏好）、状态与类型双维胶囊筛选、内联事件改为 `data-*` 事件委托消除 XSS 隐患、脚本 IIFE 隔离避免局部刷新重复声明；上传安装/注销确认/启停弹窗统一白色头部与圆角胶囊按钮；市场页补齐接口异常独立错误态与重试按钮（原接口失败误显示为空列表），搜索/分页/详情/安装交互防引号注入；扩展设置宿主页 `plugin/admin` 去除重复标题
  - 评论管理：新增可点击的 4 张统计概览卡、状态筛选胶囊、关键词搜索 + 关联模块筛选单行排列、批量审核/垃圾/删除与勾选联动、每页 20/50/100 条与窗口式分页、评论者头像/状态点胶囊/空状态；`CommentController::index` 对筛选参数、页码与每页条数做白名单/边界收敛；编辑弹窗保存仅在 `code===0` 时关闭并增加加载失败兜底，评论不存在提示改为直接 `echo` 输出，表单补齐 `edit` 权限校验；状态修改与删除增加请求失败提示
- 媒体库与设置下全部子菜单页面（含子页与弹窗）统一为品牌蓝圆角卡片设计语言（去重复标题与旧绿/硬编码浅色卡片，胶囊 Tab/筛选/状态软胶囊、32px 蓝图标方块、白色圆角弹窗且仅保存成功关闭，适配暗色模式，脚本 IIFE 与 `data-*` 事件委托）：
  - 媒体库：左目录卡 + 右文件卡重排，存储切换、面包屑、搜索、网格/列表切换与上传/新建文件夹/重命名/移动/预览弹窗统一，按 `upload_file`/`delete` 权限显隐；`finder` 选择器修复游离闭合标签并统一胶囊工具栏；修复左侧上传区 `.card-body` 弹性伸展把目录树向下挤压出大片空白的问题，并调整激活态与层级连接线样式
  - 基础配置：基础设置 7 个胶囊 Tab 与服务商折叠卡、底部唯一主保存按钮（修复邮件/短信默认与故障转移服务商 ID 含点号未转义导致选不中元素的 JS Bug）；Slug 设置、固定链接设置（修复选择预设单选时程序化 `input` 事件立即改回「自定义结构」无法选中其他类型的 Bug，统一预设结构尾斜杠规范化使保存后仍能匹配预设，支持点击整张卡片选中）、Sitemap 页面卡片化与复制链接兜底
  - 系统菜单：只读表格（非超管）与超管批量编辑/图标选择/添加子菜单弹窗统一，`EnableToolTip` 移至 DOM Ready 修复 `bootstrap is not defined`
  - 用户与权限：用户列表（补紧凑关键词/状态筛选与角色标签、用户角色映射查询）、角色权限矩阵（跨表 `perms[]` 去重、extras 勾选联动与提示文案修正）、权限管理（子项 extras 格式兼容、修复全选函数未定义）、角色/权限表单片段；修复弹窗控制器 `return` 字符串导致空响应及误调 `.always(m.hide)` 问题；账户设置页（`User@profile`）四栏圆角导航与资料/密码/Token/日志面板
  - 维护与工具：数据库管理与备份列表（修复备份下载链接参数丢失）、缓存管理（清理由 Swal 确认 + `Zap.reload()`）、日志查看（防 XSS、自动刷新定时器去重）、系统更新（去高饱和大色块、更新失败恢复按钮）、代码编辑器（保留 CodeMirror 6 尺寸契约、去内联事件与原生 confirm）、服务器信息圆角分组卡
- `ApiController::input()` 参数显式可空；`AdminMenuController::save()` 移除冗余 `unset`
- 修正 `config/database.sample.php` 键名、`config/security.sample.php` 新增项、`config/storage.php` 注释与 README 描述

## 说明

历史版本变更未逐条记录，详见各版本提交记录。
