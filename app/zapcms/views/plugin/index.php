<?php
/*
 * 扩展管理 - 已安装列表
 * 模块(mod)与插件(plugin)使用相同的分发方式，统一在此以「扩展」展示。
 */
IS_AJAX !== true && $this->layout('layouts/common');

use zap\facades\Url;

$extensions = $extensions ?? [];
$canEdit    = $can_edit ?? false;
$canDelete  = $can_delete ?? false;
$total      = count($extensions);
$activeCount = count(array_filter($extensions, fn($e) => ($e['status'] ?? 0) == 1 && !empty($e['registered'])));
$disabledCnt = count(array_filter($extensions, fn($e) => ($e['status'] ?? 0) != 1 && !empty($e['registered'])));
$unregistered = count(array_filter($extensions, fn($e) => empty($e['registered']) || !empty($e['missing'])));
$moduleCount = count(array_filter($extensions, fn($e) => ($e['type'] ?? 'module') !== 'plugin'));
$pluginCount = $total - $moduleCount;

$typeLabelFn = function (array $ext): array {
    $type = $ext['type'] ?? 'module';
    if ($type === 'plugin') {
        return ['plugin', '<span class="ext-type-pill is-plugin"><i class="fa fa-plug me-1"></i>插件</span>'];
    }
    return ['module', '<span class="ext-type-pill"><i class="fa fa-cube me-1"></i>模块</span>'];
};

$statusMetaFn = function (array $ext) {
    $status = ($ext['status'] ?? 0) == 1;
    $registered = !empty($ext['registered']);
    $missing = !empty($ext['missing']);
    if ($missing) {
        return ['unreg', 'danger', '文件缺失', '<i class="fa fa-exclamation-circle me-1"></i>'];
    }
    if (!$registered) {
        return ['unreg', 'warning', '未注册', '<i class="fa fa-circle-question me-1"></i>'];
    }
    if ($status) {
        return ['active', 'success', '已启用', ''];
    }
    return ['inactive', 'secondary', '已禁用', ''];
};

$actionsFn = function (array $ext) use ($canEdit, $canDelete): string {
    $name = htmlspecialchars((string) $ext['name'], ENT_QUOTES);
    $status = ($ext['status'] ?? 0) == 1;
    $registered = !empty($ext['registered']);
    $missing = !empty($ext['missing']);
    $html = '';

    if ($missing) {
        if ($canDelete) {
            $html .= '<button type="button" class="btn btn-outline-danger btn-sm rounded-pill ext-uninstall-btn" data-name="' . $name . '" title="卸载"><i class="fa fa-trash"></i></button>';
        }
        return $html ?: '<span class="text-muted small">—</span>';
    }

    if (!$registered) {
        if ($canEdit) {
            $html .= '<button type="button" class="btn btn-primary btn-sm rounded-pill px-3 ext-register-btn" data-name="' . $name . '"><i class="fa fa-plus me-1"></i>注册</button>';
        }
        return $html ?: '<span class="text-muted small">未登记</span>';
    }

    if (!empty($ext['has_settings'])) {
        $url = url_action('Plugin@settings', ['plugin' => $ext['name']]);
        $html .= '<a class="btn btn-outline-secondary btn-sm ext-icon-btn" href="' . htmlspecialchars($url) . '" title="设置"><i class="fa fa-sliders-h"></i></a>';
    }

    if ($canEdit) {
        if ($status) {
            $html .= '<button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-2-5 ext-toggle-btn" data-name="' . $name . '" data-status="1" title="禁用扩展"><i class="fa fa-pause me-1"></i>禁用</button>';
        } else {
            $html .= '<button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-2-5 ext-toggle-btn" data-name="' . $name . '" data-status="0" title="启用扩展"><i class="fa fa-play me-1"></i>启用</button>';
        }
    }

    if ($canDelete) {
        $html .= '<button type="button" class="btn btn-outline-danger btn-sm ext-icon-btn ext-uninstall-btn" data-name="' . $name . '" title="卸载"><i class="fa fa-trash"></i></button>';
    }

    return $html ?: '<span class="text-muted small">—</span>';
};

$renderRow = function (array $ext) use ($typeLabelFn, $statusMetaFn, $actionsFn): string {
    $name    = htmlspecialchars((string) $ext['name']);
    $title   = htmlspecialchars((string) ($ext['title'] ?? $ext['name']));
    $version = htmlspecialchars((string) ($ext['version'] ?? '—'));
    $author  = htmlspecialchars((string) ($ext['author'] ?? ''));
    $desc    = htmlspecialchars((string) ($ext['description'] ?? ''));
    [$typeKey, $typeBadge] = $typeLabelFn($ext);
    [$stateKey, $color, $stateText, $prefix] = $statusMetaFn($ext);
    $actions = $actionsFn($ext);
    $initial = htmlspecialchars(mb_strtoupper(mb_substr(strip_tags($title), 0, 1), 'UTF-8'));
    $authorHtml = $author !== '' ? '<div class="ext-author"><i class="fa fa-user me-1"></i>' . $author . '</div>' : '';
    $descHtml = $desc !== '' ? '<div class="ext-desc text-truncate" title="' . $desc . '">' . $desc . '</div>' : '<div class="ext-desc text-muted opacity-50">暂无描述</div>';
    $iconCls = $stateKey === 'unreg' ? 'is-warn' : ($stateKey === 'active' ? 'is-active' : '');

    return '<tr data-type="' . $typeKey . '" data-state="' . $stateKey . '" data-search="' . htmlspecialchars(mb_strtolower(strip_tags($title) . ' ' . strip_tags($name) . ' ' . $author . ' ' . $desc, 'UTF-8'), ENT_QUOTES) . '">'
        . '<td><div class="d-flex align-items-center gap-2"><span class="ext-avatar ' . $iconCls . '">' . $initial . '</span>'
        . '<div class="min-width-0"><div class="ext-title text-truncate" title="' . $title . '">' . $title . '</div><div class="ext-name">' . $name . '</div></div></div></td>'
        . '<td class="d-none d-xl-table-cell">' . $descHtml . '</td>'
        . '<td class="d-none d-md-table-cell"><span class="ext-ver">v' . $version . '</span><div class="mt-1">' . $typeBadge . '</div></td>'
        . '<td class="d-none d-lg-table-cell">' . ($authorHtml ?: '<span class="text-muted small">—</span>') . '</td>'
        . '<td><span class="ext-status-pill is-' . $color . '">' . $prefix . $stateText . '</span></td>'
        . '<td class="text-end"><div class="ext-actions">' . $actions . '</div></td>'
        . '</tr>';
};

$renderCard = function (array $ext) use ($typeLabelFn, $statusMetaFn, $actionsFn): string {
    $name    = htmlspecialchars((string) $ext['name']);
    $title   = htmlspecialchars((string) ($ext['title'] ?? $ext['name']));
    $version = htmlspecialchars((string) ($ext['version'] ?? '—'));
    $desc    = htmlspecialchars((string) ($ext['description'] ?? '暂无描述'));
    [$typeKey, $typeBadge] = $typeLabelFn($ext);
    [$stateKey, $color, $stateText, $prefix] = $statusMetaFn($ext);
    $actions = $actionsFn($ext);
    $initial = htmlspecialchars(mb_strtoupper(mb_substr(strip_tags($title), 0, 1), 'UTF-8'));

    return '<div class="col-12 col-md-6 col-xl-4 ext-col" data-type="' . $typeKey . '" data-state="' . $stateKey . '" data-search="' . htmlspecialchars(mb_strtolower(strip_tags($title) . ' ' . strip_tags($name) . ' ' . $desc, 'UTF-8'), ENT_QUOTES) . '">'
        . '<div class="ext-card card h-100"><div class="card-body d-flex flex-column p-3">'
        . '<div class="d-flex align-items-center gap-2 mb-2"><span class="ext-avatar ' . ($stateKey === 'active' ? 'is-active' : ($stateKey === 'unreg' ? 'is-warn' : '')) . '">' . $initial . '</span>'
        . '<div class="flex-grow-1 min-width-0"><div class="ext-title text-truncate">' . $title . '</div><div class="ext-name">' . $name . '</div></div></div>'
        . '<p class="ext-card-desc">' . $desc . '</p>'
        . '<div class="d-flex align-items-center gap-2 flex-wrap mt-auto pt-2"><span class="ext-ver">v' . $version . '</span>' . $typeBadge
        . '<span class="ext-status-pill is-' . $color . ' ms-auto">' . $prefix . $stateText . '</span></div>'
        . '<div class="d-flex justify-content-end pt-3 mt-2 border-top ext-actions">' . $actions . '</div>'
        . '</div></div></div>';
};
?>

<style>
.app-main > .app-content-header { padding: 1rem 1rem .75rem !important; border-bottom: 0 !important; margin-bottom: 0 !important; background: transparent !important; }
.app-main > .app-content-header h1 { font-weight: 600; font-size: 1.12rem !important; color: var(--bs-emphasis-color); }
.app-main > .app-content-header .page-subtitle { font-size: .8rem; color: var(--bs-secondary-color); }
.app-main > .app-content-header .breadcrumb { font-size: .78rem; margin-bottom: 0; }
.app-main > .app-content-header .breadcrumb a { color: var(--bs-secondary-color); text-decoration: none; }
.app-main > .app-content-header .breadcrumb a:hover { color: #0d6efd; }
.app-main > .app-content-header .breadcrumb-item.active { color: var(--bs-secondary-color); }
#zContent { padding-top: 0 !important; padding-left: 1rem !important; padding-right: 1rem !important; }

.ext-card-wrap.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .035); background: var(--bs-body-bg); overflow: hidden; }
.ext-head { padding: 1rem 1.15rem .85rem; }
.ext-head-main { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem 1rem; }
.ext-view-title { display: inline-flex; align-items: center; gap: .55rem; font-size: 1rem; font-weight: 600; color: var(--bs-emphasis-color); }
.ext-view-icon { width: 32px; height: 32px; border-radius: .55rem; display: inline-flex; align-items: center; justify-content: center; font-size: .88rem; color: #0d6efd; background: rgba(13, 110, 253, .1); }
.ext-count-pill { padding: .15rem .55rem; border-radius: 999px; font-size: .74rem; font-weight: 600; background: rgba(13, 110, 253, .09); color: #0d6efd; }
.ext-head-tools { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; }
.ext-search-box { width: 240px; }
.ext-search-box .input-group-text { background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color); border-top-left-radius: 999px; border-bottom-left-radius: 999px; border-right: 0; padding-left: .8rem; font-size: .78rem; }
.ext-search-box .form-control { background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-body-color); border-left: 0; font-size: .81rem; border-top-right-radius: 999px !important; border-bottom-right-radius: 999px !important; }
.ext-search-box .form-control:focus { box-shadow: none; }
.ext-search-box:focus-within .input-group-text, .ext-search-box:focus-within .form-control { border-color: #86b7fe; }

.ext-filter-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem; margin-top: .85rem; padding-top: .75rem; border-top: 1px dashed var(--bs-border-color); }
.ext-filter-left { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem 1rem; }
.ext-pills { display: flex; align-items: center; gap: .3rem; flex-wrap: wrap; }
.ext-pill { display: inline-flex; align-items: center; padding: .28rem .72rem; border: 1px solid transparent; border-radius: 999px; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .8rem; transition: all .15s ease; }
.ext-pill:hover { color: #0d6efd; background: rgba(13, 110, 253, .06); }
.ext-pill.active { background: rgba(13, 110, 253, .1); border-color: rgba(13, 110, 253, .2); color: #0d6efd; font-weight: 600; }
.ext-pill-cnt { margin-left: .38rem; padding: .04rem .36rem; border-radius: 999px; font-size: .69rem; background: rgba(108, 117, 125, .1); color: var(--bs-secondary-color); }
.ext-pill.active .ext-pill-cnt { background: #0d6efd; color: #fff; }
.ext-view-toggle { display: inline-flex; border: 1px solid var(--bs-border-color); border-radius: 999px; overflow: hidden; background: var(--bs-body-bg); }
.ext-view-btn { border: 0; background: transparent; color: var(--bs-secondary-color); padding: .28rem .65rem; font-size: .8rem; }
.ext-view-btn.active { background: rgba(13, 110, 253, .1); color: #0d6efd; }

.ext-table { --bs-table-bg: transparent; }
.ext-table > :not(caption) > * > * { padding: .8rem .9rem; border-color: var(--bs-border-color); vertical-align: middle; }
.ext-table > tbody > tr:first-child > * { border-top: 0; }
.ext-table thead th { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .75rem; font-weight: 600; }
.ext-table.table-hover > tbody > tr:hover > * { background-color: rgba(13, 110, 253, .028); }
.ext-avatar { width: 38px; height: 38px; border-radius: .65rem; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: rgba(108, 117, 125, .1); color: var(--bs-secondary-color); font-weight: 700; font-size: .92rem; }
.ext-avatar.is-active { background: rgba(13, 110, 253, .11); color: #0d6efd; }
.ext-avatar.is-warn { background: rgba(220, 53, 69, .1); color: #dc3545; }
.ext-title { font-weight: 600; font-size: .88rem; color: var(--bs-emphasis-color); max-width: 240px; }
.ext-name { font-family: var(--bs-font-monospace); font-size: .73rem; color: var(--bs-secondary-color); }
.ext-desc { font-size: .79rem; color: var(--bs-secondary-color); max-width: 320px; }
.ext-author { font-size: .78rem; color: var(--bs-secondary-color); white-space: nowrap; }
.ext-ver { font-family: var(--bs-font-monospace); font-size: .72rem; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); padding: .12rem .42rem; border-radius: .35rem; display: inline-block; white-space: nowrap; }
.ext-type-pill { font-size: .7rem; color: var(--bs-secondary-color); white-space: nowrap; }
.ext-type-pill.is-plugin { color: #0d6efd; }
.ext-status-pill { display: inline-flex; align-items: center; padding: .22rem .62rem; border-radius: 999px; font-size: .74rem; font-weight: 500; white-space: nowrap; }
.ext-status-pill.is-success { background: rgba(25, 135, 84, .11); color: #198754; }
.ext-status-pill.is-secondary { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.ext-status-pill.is-warning { background: rgba(255, 193, 7, .15); color: #b7791f; }
.ext-status-pill.is-danger { background: rgba(220, 53, 69, .11); color: #dc3545; }
.ext-actions { display: inline-flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: .4rem; }
.ext-icon-btn { width: 31px; height: 31px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: .5rem !important; }
.ext-actions .btn { font-size: .76rem; }
.px-2-5 { padding-left: .7rem !important; padding-right: .7rem !important; }
.min-width-0 { min-width: 0; }

.ext-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; background: var(--bs-body-bg); box-shadow: 0 2px 8px rgba(15,23,42,.03); }
.ext-card-desc { font-size: .79rem; color: var(--bs-secondary-color); line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.4em; }

.ext-empty-state { padding: 3.5rem 1rem; text-align: center; color: var(--bs-secondary-color); }
.ext-empty-icon { width: 60px; height: 60px; margin: 0 auto .9rem; border-radius: 50%; background: rgba(13,110,253,.08); color: #0d6efd; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }

#uninstallModal .modal-content, #uploadModal .modal-content, #toggleStatusModal .modal-content { border: 0; border-radius: 1rem; }
#uninstallModal .modal-footer .btn, #uploadModal .modal-footer .btn, #toggleStatusModal .modal-footer .btn { border-radius: 999px !important; padding-left: .95rem !important; padding-right: .95rem !important; }
#uploadModal .form-control { border-radius: .55rem; }
.upload-drop-icon { width: 54px; height: 54px; margin: 0 auto .75rem; border-radius: .9rem; background: rgba(13,110,253,.08); color: #0d6efd; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; }
</style>

<div class="ext-card-wrap card">
    <div class="ext-head">
        <div class="ext-head-main">
            <div class="ext-view-title">
                <span class="ext-view-icon"><i class="fa fa-puzzle-piece"></i></span>
                扩展列表
                <span class="ext-count-pill" id="extCountBadge"><?php echo $total; ?></span>
            </div>
            <div class="ext-head-tools">
                <?php if ($total > 0): ?>
                <div class="input-group input-group-sm ext-search-box">
                    <span class="input-group-text"><i class="fa fa-magnifying-glass"></i></span>
                    <input type="text" class="form-control" id="extSearchInput" placeholder="搜索名称、作者或描述…" autocomplete="off">
                </div>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="uploadPlugin()" title="上传 ZIP 扩展包安装">
                    <i class="fa fa-upload me-1"></i>上传安装
                </button>
                <?php endif; ?>
                <a href="<?php echo Url::action('Plugin@market'); ?>" class="btn btn-primary btn-sm rounded-pill px-3" title="前往插件市场">
                    <i class="fa fa-store me-1"></i>插件市场
                </a>
            </div>
        </div>

        <?php if ($total > 0): ?>
        <div class="ext-filter-bar">
            <div class="ext-filter-left">
                <div class="ext-pills" id="statusFilter">
                    <button type="button" class="ext-pill active" data-status="all">全部<span class="ext-pill-cnt"><?php echo $total; ?></span></button>
                    <button type="button" class="ext-pill" data-status="active">已启用<span class="ext-pill-cnt"><?php echo $activeCount; ?></span></button>
                    <button type="button" class="ext-pill" data-status="inactive">已禁用<span class="ext-pill-cnt"><?php echo $disabledCnt; ?></span></button>
                    <button type="button" class="ext-pill" data-status="unreg">未注册/异常<span class="ext-pill-cnt"><?php echo $unregistered; ?></span></button>
                </div>
                <div class="ext-pills" id="typeFilter">
                    <button type="button" class="ext-pill active" data-type="all">全部类型</button>
                    <button type="button" class="ext-pill" data-type="module">模块<span class="ext-pill-cnt"><?php echo $moduleCount; ?></span></button>
                    <button type="button" class="ext-pill" data-type="plugin">插件<span class="ext-pill-cnt"><?php echo $pluginCount; ?></span></button>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted" id="extVisibleHint" style="font-size:.76rem;">共 <?php echo $total; ?> 项</span>
                <div class="ext-view-toggle" title="切换展示方式">
                    <button type="button" class="ext-view-btn active" id="viewListBtn" data-view="list" title="列表视图"><i class="fa fa-list-ul"></i></button>
                    <button type="button" class="ext-view-btn" id="viewGridBtn" data-view="grid" title="卡片视图"><i class="fa fa-table-cells-large"></i></button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if (empty($extensions)): ?>
        <div class="ext-empty-state">
            <div class="ext-empty-icon"><i class="fa fa-puzzle-piece"></i></div>
            <h6 class="fw-semibold text-body mb-2">还没有安装任何扩展</h6>
            <p class="small text-muted mb-3">前往插件市场发现和安装，或上传本地扩展 ZIP 包。</p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="<?php echo Url::action('Plugin@market'); ?>" class="btn btn-primary btn-sm rounded-pill px-3">
                    <i class="fa fa-store me-1"></i>浏览插件市场
                </a>
                <?php if ($canEdit): ?>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="uploadPlugin()">
                    <i class="fa fa-upload me-1"></i>上传安装
                </button>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="table-responsive" id="extTable">
            <table class="table table-hover ext-table mb-0">
                <thead>
                    <tr>
                        <th>扩展名称</th>
                        <th class="d-none d-xl-table-cell">描述</th>
                        <th class="d-none d-md-table-cell" style="width:115px">版本 / 类型</th>
                        <th class="d-none d-lg-table-cell" style="width:120px">作者</th>
                        <th style="width:115px">状态</th>
                        <th class="text-end" style="width:210px">操作</th>
                    </tr>
                </thead>
                <tbody id="extTableBody">
                    <?php foreach ($extensions as $ext): ?>
                        <?php echo $renderRow($ext); ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="row g-3 p-3 d-none" id="extGrid">
            <?php foreach ($extensions as $ext): ?>
                <?php echo $renderCard($ext); ?>
            <?php endforeach; ?>
        </div>
        <div class="ext-empty-state d-none" id="extFilterEmpty" style="padding:2.8rem 1rem;">
            <div class="ext-empty-icon" style="width:48px;height:48px;font-size:1.1rem;"><i class="fa fa-filter"></i></div>
            <div class="small text-muted mb-2">没有符合当前筛选条件的扩展</div>
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="extResetFilterBtn">重置筛选</button>
        </div>
    <?php endif; ?>
</div>

<!-- 确认卸载 Modal -->
<div class="modal fade" id="uninstallModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fs-6 fw-semibold"><i class="fa fa-triangle-exclamation me-2 text-danger"></i>卸载 / 注销扩展</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3">
                <p class="small mb-3">确定要卸载扩展 <strong id="uninstallPluginName" class="text-body">—</strong> 吗？</p>
                <div class="p-3 rounded-3 border mb-3 bg-body-tertiary">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="keepUninstallData" checked>
                        <label class="form-check-label small" for="keepUninstallData">保留数据（不删除扩展创建的数据表）</label>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="keepUninstallFiles" checked>
                        <label class="form-check-label small" for="keepUninstallFiles">保留扩展文件（不删除 mods 目录，之后可直接注册）</label>
                    </div>
                </div>
                <div class="alert alert-warning small py-2 mb-0" id="uninstallTip" style="font-size:.78rem;line-height:1.55;"></div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-3">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" id="confirmUninstall">确认卸载</button>
            </div>
        </div>
    </div>
</div>

<!-- 上传插件 Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fs-6 fw-semibold"><i class="fa fa-cloud-arrow-down me-2 text-primary"></i>上传安装扩展</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <form id="uploadForm" enctype="multipart/form-data">
                <div class="modal-body px-4 pt-3">
                    <div class="text-center mb-3">
                        <div class="upload-drop-icon"><i class="fa fa-box-open"></i></div>
                        <label class="form-label fw-medium mb-1" style="font-size:.86rem;">选择扩展 ZIP 包</label>
                        <div class="form-text small" style="font-size:.75rem;">支持 ZIP 格式，包内需包含 <code>mod.json</code> 或 <code>plugin.json</code></div>
                    </div>
                    <input type="file" class="form-control form-control-sm" name="plugin_zip" accept=".zip" required>
                    <div class="progress d-none mt-3" style="height:5px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width:100%"></div>
                    </div>
                    <div id="uploadMsg" class="mt-2"></div>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4 pt-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3" id="uploadBtn">
                        <i class="fa fa-upload me-1"></i>上传并安装
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 确认启用/禁用 Modal -->
<div class="modal fade" id="toggleStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4" id="toggleStatusHeader">
                <h5 class="modal-title fs-6 fw-semibold" id="toggleStatusTitle"><i class="fa fa-power-off me-2 text-primary"></i>确认操作</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3">
                <p class="small mb-3">确定要 <strong id="toggleStatusAction">—</strong> 扩展 <strong id="toggleStatusName" class="text-body">—</strong> 吗？</p>
                <div class="alert alert-info small py-2 mb-0" id="toggleStatusTip" style="font-size:.78rem;">
                    <i class="fa fa-circle-info me-1"></i><span></span>
                </div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-3">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" id="confirmToggleStatus">确认</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function modalEl(id) {
        return bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    }

    var currentUninstallName = '';
    var pendingToggle = null;
    var filterState = { status: 'all', type: 'all', kw: '' };

    // —— 筛选与视图切换（同时作用于列表与卡片） ——
    function applyFilter() {
        var kw = filterState.kw;
        var visible = 0;
        var totalRows = 0;
        $('#extTableBody tr[data-state]').each(function () {
            totalRows++;
            var $tr = $(this);
            var okStatus = filterState.status === 'all' || String($tr.data('state')) === filterState.status;
            var okType = filterState.type === 'all' || String($tr.data('type')) === filterState.type;
            var okKw = kw === '' || String($tr.data('search') || '').indexOf(kw) !== -1;
            var show = okStatus && okType && okKw;
            $tr.toggleClass('d-none', !show);
            if (show) { visible++; }
        });

        $('.ext-col[data-state]').each(function () {
            var $c = $(this);
            var okStatus = filterState.status === 'all' || String($c.data('state')) === filterState.status;
            var okType = filterState.type === 'all' || String($c.data('type')) === filterState.type;
            var okKw = kw === '' || String($c.data('search') || '').indexOf(kw) !== -1;
            $c.toggleClass('d-none', !(okStatus && okType && okKw));
        });

        $('#extCountBadge').text(totalRows > 0 ? (visible === totalRows ? totalRows : visible + '/' + totalRows) : 0);
        $('#extVisibleHint').text('显示 ' + visible + ' / ' + totalRows + ' 项');
        $('#extFilterEmpty').toggleClass('d-none', visible > 0 || totalRows === 0);
    }

    function switchView(mode) {
        $('#viewListBtn').toggleClass('active', mode === 'list');
        $('#viewGridBtn').toggleClass('active', mode === 'grid');
        $('#extTable').toggleClass('d-none', mode !== 'list');
        $('#extGrid').toggleClass('d-none', mode !== 'grid');
        applyFilter();
    }

    var savedView = 'list';
    try { savedView = localStorage.getItem('zap-plugin-view') || 'list'; } catch (e) {}
    if ($('#viewGridBtn').length) { switchView(savedView === 'grid' ? 'grid' : 'list'); }

    $(document).off('click.extViewBtn').on('click.extViewBtn', '.ext-view-btn', function () {
        var mode = String($(this).data('view'));
        try { localStorage.setItem('zap-plugin-view', mode); } catch (e) {}
        switchView(mode);
    });
    $(document).off('click.extStatusPill').on('click.extStatusPill', '#statusFilter .ext-pill', function () {
        $('#statusFilter .ext-pill').removeClass('active');
        $(this).addClass('active');
        filterState.status = String($(this).data('status'));
        applyFilter();
    });
    $(document).off('click.extTypePill').on('click.extTypePill', '#typeFilter .ext-pill', function () {
        $('#typeFilter .ext-pill').removeClass('active');
        $(this).addClass('active');
        filterState.type = String($(this).data('type'));
        applyFilter();
    });
    $(document).off('input.extSearch').on('input.extSearch', '#extSearchInput', function () {
        filterState.kw = ($(this).val() || '').toLowerCase().trim();
        applyFilter();
    });
    $(document).off('click.extReset').on('click.extReset', '#extResetFilterBtn', function () {
        filterState = { status: 'all', type: 'all', kw: '' };
        $('#extSearchInput').val('');
        $('#statusFilter .ext-pill, #typeFilter .ext-pill').removeClass('active').first().addClass('active');
        $('#statusFilter .ext-pill[data-status="all"], #typeFilter .ext-pill[data-type="all"]').addClass('active');
        applyFilter();
    });

    // —— 卸载 ——
    function updateUninstallTip() {
        var keepData  = document.getElementById('keepUninstallData').checked;
        var keepFiles = document.getElementById('keepUninstallFiles').checked;
        var tip = document.getElementById('uninstallTip');
        var btn = document.getElementById('confirmUninstall');

        if (keepData && keepFiles) {
            tip.className = 'alert alert-warning small py-2 mb-0';
            tip.innerHTML = '<i class="fa fa-circle-info me-1"></i>相当于“注销”：清理后台菜单与安装登记，数据表和文件均保留，之后点「注册」可重新激活。';
            btn.className = 'btn btn-warning btn-sm rounded-pill px-3';
            btn.innerHTML = '注销（保留数据与文件）';
        } else if (keepData) {
            tip.className = 'alert alert-warning small py-2 mb-0';
            tip.innerHTML = '<i class="fa fa-circle-info me-1"></i>扩展文件会被删除，数据表保留；重新使用需再次上传扩展包。';
            btn.className = 'btn btn-warning btn-sm rounded-pill px-3';
            btn.innerHTML = '卸载（保留数据）';
        } else if (keepFiles) {
            tip.className = 'alert alert-danger small py-2 mb-0';
            tip.innerHTML = '<i class="fa fa-triangle-exclamation me-1"></i><strong>注意：</strong>扩展创建的数据表会被删除且无法恢复，文件保留可直接注册。';
            btn.className = 'btn btn-danger btn-sm rounded-pill px-3';
            btn.innerHTML = '注销（删除数据）';
        } else {
            tip.className = 'alert alert-danger small py-2 mb-0';
            tip.innerHTML = '<i class="fa fa-triangle-exclamation me-1"></i><strong>危险：</strong>扩展文件、后台菜单以及数据表都会被彻底删除，无法恢复。';
            btn.className = 'btn btn-danger btn-sm rounded-pill px-3';
            btn.innerHTML = '彻底卸载';
        }
    }

    $(document).off('change.extUninstOpt').on('change.extUninstOpt', '#keepUninstallData, #keepUninstallFiles', updateUninstallTip);

    window.confirmUninstall = function (name) {
        currentUninstallName = name;
        document.getElementById('uninstallPluginName').textContent = name;
        document.getElementById('keepUninstallData').checked = true;
        document.getElementById('keepUninstallFiles').checked = true;
        updateUninstallTip();
        modalEl('uninstallModal').show();
    };

    $(document).off('click.extUninstall').on('click.extUninstall', '.ext-uninstall-btn', function () {
        window.confirmUninstall(String($(this).data('name')));
    });

    $(document).off('click.extConfirmUninst').on('click.extConfirmUninst', '#confirmUninstall', function () {
        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>处理中…';
        Zap.AjaxPost({
            url: <?php echo json_encode(Url::action('Plugin@uninstall')); ?>,
            data: {
                name: currentUninstallName,
                keep_data: document.getElementById('keepUninstallData').checked ? 1 : 0,
                keep_files: document.getElementById('keepUninstallFiles').checked ? 1 : 0
            },
            dataType: 'json',
            success: function(res) {
                modalEl('uninstallModal').hide();
                if (res.code === 0) {
                    ZapToast.alert(res.msg || '操作成功', { bgColor: bgSuccess });
                    setTimeout(function() { Zap.reload(); }, 500);
                } else {
                    ZapToast.alert(res.msg || '操作失败', { bgColor: bgDanger });
                }
            },
            error: function() {
                modalEl('uninstallModal').hide();
                ZapToast.alert('网络请求失败', { bgColor: bgDanger });
            },
            complete: function() {
                btn.disabled = false;
                updateUninstallTip();
            }
        });
    });

    // —— 启用/禁用 ——
    window.toggleStatus = function (name, currentStatus) {
        var newStatus = currentStatus ? 0 : 1;
        pendingToggle = { name: name, status: newStatus };
        var title = document.getElementById('toggleStatusTitle');
        var btn = document.getElementById('confirmToggleStatus');
        var tip = document.getElementById('toggleStatusTip');
        document.getElementById('toggleStatusName').textContent = name;

        if (newStatus) {
            document.getElementById('toggleStatusAction').textContent = '启用';
            title.innerHTML = '<i class="fa fa-play me-2 text-primary"></i>确认启用扩展';
            btn.className = 'btn btn-primary btn-sm rounded-pill px-3';
            btn.innerHTML = '<i class="fa fa-play me-1"></i>启用';
            tip.className = 'alert alert-info small py-2 mb-0';
            tip.querySelector('span').textContent = '启用后该扩展功能将开始运行。';
        } else {
            document.getElementById('toggleStatusAction').textContent = '禁用（暂停）';
            title.innerHTML = '<i class="fa fa-pause me-2 text-warning"></i>确认禁用扩展';
            btn.className = 'btn btn-warning btn-sm rounded-pill px-3';
            btn.innerHTML = '<i class="fa fa-pause me-1"></i>禁用';
            tip.className = 'alert alert-warning small py-2 mb-0';
            tip.querySelector('span').textContent = '禁用后该扩展功能将停止运行，可能影响依赖它的页面。';
        }
        modalEl('toggleStatusModal').show();
    };

    $(document).off('click.extToggle').on('click.extToggle', '.ext-toggle-btn', function () {
        window.toggleStatus(String($(this).data('name')), Number($(this).data('status')));
    });

    $(document).off('click.extConfirmToggle').on('click.extConfirmToggle', '#confirmToggleStatus', function () {
        if (!pendingToggle) return;
        var btn = this;
        var data = pendingToggle;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>处理中…';
        Zap.AjaxPost({
            url: <?php echo json_encode(Url::action('Plugin@toggleStatus')); ?>,
            data: { name: data.name, status: data.status },
            dataType: 'json',
            success: function(res) {
                modalEl('toggleStatusModal').hide();
                if (res.code === 0) {
                    ZapToast.alert((data.status ? '已启用：' : '已禁用：') + data.name, { bgColor: bgSuccess });
                    setTimeout(function() { Zap.reload(); }, 500);
                } else {
                    ZapToast.alert(res.msg || '操作失败', { bgColor: bgDanger });
                }
            },
            error: function() {
                modalEl('toggleStatusModal').hide();
                ZapToast.alert('网络请求失败', { bgColor: bgDanger });
            },
            complete: function() {
                btn.disabled = false;
                btn.innerHTML = data.status ? '<i class="fa fa-play me-1"></i>启用' : '<i class="fa fa-pause me-1"></i>禁用';
            }
        });
    });

    // —— 注册未注册扩展 ——
    window.registerPlugin = function (name) {
        const load = Zap.loading('正在注册扩展…');
        Zap.AjaxPost({
            url: <?php echo json_encode(Url::action('Plugin@uploadInstall')); ?>,
            data: { name: name },
            dataType: 'json',
            success: function(res) {
                if (res.code === 0) {
                    ZapToast.alert('注册成功：' + name, { bgColor: bgSuccess });
                    setTimeout(function() { Zap.reload(); }, 500);
                } else {
                    ZapToast.alert(res.msg || '注册失败', { bgColor: bgDanger });
                }
            },
            error: function() {
                ZapToast.alert('网络请求失败', { bgColor: bgDanger });
            },
            complete: function() { load.dispose(); }
        });
    };

    $(document).off('click.extRegister').on('click.extRegister', '.ext-register-btn', function () {
        window.registerPlugin(String($(this).data('name')));
    });

    // —— 上传安装 ——
    window.uploadPlugin = function () {
        $('#uploadMsg').html('');
        $('#uploadModal .progress').addClass('d-none');
        modalEl('uploadModal').show();
    };

    $(document).off('submit.extUpload').on('submit.extUpload', '#uploadForm', function (e) {
        e.preventDefault();
        var btn = document.getElementById('uploadBtn');
        if (btn.disabled) { return; }
        var formData = new FormData(this);
        var msgEl = document.getElementById('uploadMsg');
        var progress = this.querySelector('.progress');

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>安装中…';
        progress.classList.remove('d-none');
        msgEl.innerHTML = '';

        Zap.AjaxPost({
            url: <?php echo json_encode(Url::action('Plugin@uploadInstall')); ?>,
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res.code === 0) {
                    msgEl.innerHTML = '<div class="alert alert-success py-2 mb-0 small">' + $('<div>').text(res.msg || '安装成功').html() + '</div>';
                    ZapToast.alert('安装成功', { bgColor: bgSuccess });
                    setTimeout(function() {
                        modalEl('uploadModal').hide();
                        Zap.reload();
                    }, 800);
                } else {
                    msgEl.innerHTML = '<div class="alert alert-danger py-2 mb-0 small">' + $('<div>').text(res.msg || '安装失败').html() + '</div>';
                }
            },
            error: function() {
                msgEl.innerHTML = '<div class="alert alert-danger py-2 mb-0 small">网络请求失败，请稍后重试。</div>';
            },
            complete: function() {
                progress.classList.add('d-none');
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-upload me-1"></i>上传并安装';
            }
        });
    });
})();
</script>
