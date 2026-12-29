<?php
use zap\facades\Url;
use zapcms\services\AdminMenu;

IS_AJAX !== true && $this->layout('layouts/common');

$isSuperAdmin = (bool)($is_super_admin ?? false);
$menuRows = [];
$menu->forEachAll(function ($row) use (&$menuRows) {
    $menuRows[] = $row;
});
$childCounts = [];
$topCount = 0;
foreach ($menuRows as $r) {
    $p = (int) ($r['pid'] ?? 0);
    $childCounts[$p] = ($childCounts[$p] ?? 0) + 1;
    if ($p === 0) {
        $topCount++;
    }
}
$visibleCols = $isSuperAdmin ? 5 : 3;
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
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

.am-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15,23,42,.035);
    background: var(--bs-body-bg);
    overflow: hidden;
}
.am-card-head {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: .6rem;
    padding: .85rem 1.15rem;
    border-bottom: 1px solid var(--bs-border-color);
}
.am-card-title { font-size: .95rem; font-weight: 600; margin: 0; color: var(--bs-emphasis-color); }
.am-icon-box {
    width: 32px; height: 32px; flex: 0 0 32px;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(13,110,253,.1); color: #0d6efd; border-radius: .55rem;
}
.am-count-pill {
    padding: .15rem .58rem; border-radius: 999px;
    background: rgba(13,110,253,.1); color: #0d6efd; font-size: .75rem; font-weight: 600;
}
.am-soft-pill {
    padding: .15rem .58rem; border-radius: 999px;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .74rem;
}
#menuRemoveBtn:disabled { opacity: .55; border-color: var(--bs-border-color); color: var(--bs-secondary-color); background: transparent; }
#menuSaveBtn { position: relative; transition: background-color .18s ease, color .18s ease, border-color .18s ease; }
#menuSaveBtn.has-dirty { background: #0d6efd; border-color: #0d6efd; color: #fff; box-shadow: 0 2px 8px rgba(13,110,253,.22); }
.am-dirty-badge {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 18px; height: 18px; padding: 0 5px; margin-left: .35rem;
    border-radius: 999px; font-size: .7rem; font-weight: 600; line-height: 1;
    background: #fff; color: #0d6efd;
}
#menuSaveBtn.has-dirty .am-dirty-badge { display: inline-flex !important; }

.am-subbar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem;
    padding: .6rem 1.15rem;
    background: var(--bs-tertiary-bg);
    border-bottom: 1px solid var(--bs-border-color);
}
.am-search-wrap {
    position: relative; display: inline-flex; align-items: center;
    width: 290px; max-width: 100%;
}
.am-search-wrap > i { position: absolute; left: 11px; font-size: .8rem; color: var(--bs-secondary-color); pointer-events: none; }
.am-search-input {
    width: 100%; height: 32px; padding: 0 30px 0 31px;
    border: 1px solid var(--bs-border-color); border-radius: 999px;
    background: var(--bs-body-bg); color: var(--bs-body-color); font-size: .8rem;
}
.am-search-input:focus { outline: 0; border-color: rgba(13,110,253,.6); box-shadow: 0 0 0 .15rem rgba(13,110,253,.12); }
.am-search-clear {
    position: absolute; right: 6px; width: 22px; height: 22px; border: 0; background: transparent;
    color: var(--bs-secondary-color); border-radius: 50%; line-height: 1; display: none;
}
.am-search-clear:hover { color: #0d6efd; }
.am-filter-pill { font-size: .76rem; color: #0d6efd; white-space: nowrap; }
.am-subbar-hint { font-size: .76rem; color: var(--bs-secondary-color); }
.am-ghost-btn {
    border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color);
    font-size: .78rem; border-radius: 999px; padding: .2rem .68rem;
}
.am-ghost-btn:hover { border-color: rgba(13,110,253,.4); color: #0d6efd; background: rgba(13,110,253,.05); }

.am-soft-notice {
    margin: .85rem 1.15rem 0; padding: .6rem .85rem; border-radius: .65rem;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .8rem;
    border: 1px solid var(--bs-border-color);
}

.am-table { --bs-table-bg: var(--bs-body-bg); }
.am-table thead th {
    background: var(--bs-body-bg); color: var(--bs-secondary-color);
    font-size: .78rem; font-weight: 600;
    border-bottom: 1px solid var(--bs-border-color);
    padding-top: .58rem; padding-bottom: .58rem; white-space: nowrap;
}
.am-table tbody td { border-color: var(--bs-border-color); vertical-align: middle; padding-top: .48rem; padding-bottom: .48rem; }
.am-table tbody tr:last-child td { border-bottom: 0; }
.am-table tbody tr.is-checked td { background: rgba(13,110,253,.06); }
.am-table tbody tr.is-modified-row > td:first-child { box-shadow: inset 3px 0 0 #f59e0b; }

.menu-inline-input {
    background: transparent; border: 1px solid transparent; border-radius: .45rem;
    color: var(--bs-body-color); font-size: .83rem; padding: .25rem .48rem;
    transition: border-color .15s, background .15s, box-shadow .15s;
}
.menu-inline-input:hover:not(:read-only) { border-color: var(--bs-border-color); background: var(--bs-body-bg); }
.menu-inline-input:focus {
    background: var(--bs-body-bg); border-color: #0d6efd;
    box-shadow: 0 0 0 .16rem rgba(13,110,253,.12); outline: 0;
}
.menu-inline-input:read-only { color: var(--bs-body-color); cursor: default; }
.menu-inline-input.is-modified { border-color: rgba(245,158,11,.65); background: rgba(245,158,11,.08); }
.menu-inline-input.is-invalid { border-color: #dc3545; background: rgba(220,53,69,.06); }
.menu-sort-input { width: 52px; text-align: center; }

.sort-cell { display: inline-flex; align-items: center; gap: .25rem; }
.sort-move-btns { display: inline-flex; flex-direction: column; gap: 1px; }
.sort-move-btn {
    width: 18px; height: 14px; padding: 0; border: 0; border-radius: 3px;
    display: inline-flex; align-items: center; justify-content: center;
    background: transparent; color: var(--bs-secondary-color); font-size: 8px; line-height: 1;
}
.sort-move-btn:hover:not(:disabled) { background: rgba(13,110,253,.12); color: #0d6efd; }
.sort-move-btn:disabled { opacity: .25; cursor: default; }
.am-card.is-searching .sort-move-btn { opacity: .3; pointer-events: none; }

.menu-title-wrap { display: flex; align-items: center; flex-wrap: nowrap; gap: .42rem; min-width: 0; }
.menu-toggle-btn {
    width: 24px; height: 24px; flex: 0 0 24px; padding: 0; border: 0; border-radius: .35rem;
    background: transparent; color: var(--bs-secondary-color);
    display: inline-flex; align-items: center; justify-content: center; font-size: .72rem;
}
.menu-toggle-btn:hover { background: rgba(13,110,253,.1); color: #0d6efd; }
.menu-toggle-btn i { transition: transform .18s ease; }
.menu-toggle-btn.is-collapsed i { transform: rotate(-90deg); }
.menu-toggle-spacer {
    width: 24px; flex: 0 0 24px; display: inline-flex; align-items: center; justify-content: center;
}
.menu-branch-line {
    flex: 0 0 12px; width: 12px; height: 18px; margin-left: -10px; margin-right: 2px; margin-top: -12px;
    border-left: 1.5px solid rgba(100,116,139,.28); border-bottom: 1.5px solid rgba(100,116,139,.28);
    border-bottom-left-radius: 6px; pointer-events: none;
}
.menu-icon-btn {
    width: 32px; height: 32px; flex: 0 0 32px; padding: 0;
    border-radius: .5rem !important; border: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .92rem;
    transition: border-color .15s, background .15s, transform .15s;
}
.menu-icon-btn:hover:not(:disabled) { border-color: rgba(13,110,253,.4); background: rgba(13,110,253,.08); transform: translateY(-1px); }
.menu-icon-btn:disabled { opacity: .85; cursor: default; }
.menu-title-input { flex: 0 0 auto; min-width: 84px; width: 150px; max-width: 340px; font-weight: 600; }
.menu-title-wrap.is-child .menu-title-input { font-weight: 500; }
.menu-id-pill {
    font-size: .68rem; padding: .1rem .42rem; border-radius: .35rem;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); white-space: nowrap; font-weight: 500;
}
.menu-ext-icon { font-size: .72rem; color: var(--bs-secondary-color); }

.menu-link-code {
    display: inline-block; padding: .16rem .48rem; border-radius: .4rem;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); font-size: .76rem;
    max-width: 290px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;
}
.menu-dir-pill { font-size: .8rem; color: var(--bs-secondary-color); }
.menu-rule-line {
    display: flex; align-items: center; margin-top: .2rem; max-width: 290px;
    font-size: .71rem; color: var(--bs-secondary-color);
}
.menu-rule-line i { font-size: .66rem; opacity: .75; }
.menu-rule-line span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }

.row-actions { display: inline-flex; align-items: center; gap: .18rem; }
.row-action-btn {
    width: 30px; height: 30px; padding: 0; border: 0; border-radius: .42rem;
    display: inline-flex; align-items: center; justify-content: center;
    background: transparent; color: var(--bs-secondary-color); font-size: .85rem;
    transition: background-color .15s, color .15s;
}
.row-action-btn:hover { background: rgba(13,110,253,.1); color: #0d6efd; }
.row-action-btn.js-menu-remove:hover { background: rgba(220,53,69,.1); color: #dc3545; }

.am-empty-row td { text-align: center; padding: 2.8rem 1rem !important; color: var(--bs-secondary-color); font-size: .85rem; }

#adminMenu .modal-content { border: 0; border-radius: .95rem; background: var(--bs-body-bg); box-shadow: 0 12px 40px rgba(15,23,42,.16); }
#adminMenu .modal-header { padding: 1rem 1.25rem .85rem !important; }
#adminMenu .modal-title { font-size: .98rem; font-weight: 600; min-width: 0; flex: 1 1 auto; }
#adminMenu .modal-header { align-items: center; gap: .6rem; }
#adminMenu .modal-header .btn-close { flex: 0 0 auto; }
#adminMenu .modal-footer { border-top: 1px solid var(--bs-border-color) !important; padding: .8rem 1.25rem !important; background: var(--bs-tertiary-bg); border-radius: 0 0 .95rem .95rem; display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; }
#adminMenu .modal-footer .btn { border-radius: 999px !important; padding-left: 1.15rem !important; padding-right: 1.15rem !important; font-size: .85rem; margin: 0 !important; }
#adminMenu .btn-close:focus { box-shadow: none; }
#adminMenu .am-modal-hwrap { display: flex; align-items: center; gap: .7rem; min-width: 0; }
#adminMenu .am-modal-ico { width: 38px; height: 38px; flex: 0 0 38px; display: inline-flex; align-items: center; justify-content: center; border-radius: .65rem; background: rgba(13,110,253,.1); color: #0d6efd; font-size: 1.05rem; }
#adminMenu .am-modal-hcol { min-width: 0; flex: 1 1 auto; }
#adminMenu .am-modal-title-line { display: flex; align-items: center; flex-wrap: wrap; gap: .45rem; font-size: .98rem; font-weight: 600; line-height: 1.3; color: var(--bs-emphasis-color); }
#adminMenu .am-modal-id { font-size: .7rem; font-weight: 500; padding: .12rem .46rem; border-radius: .38rem; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
#adminMenu .am-modal-dirty { font-size: .68rem; font-weight: 500; padding: .12rem .46rem; border-radius: 999px; background: rgba(245,158,11,.14); color: #d97706; }
#adminMenu .am-modal-sub { margin-top: .18rem; font-size: .75rem; font-weight: 400; color: var(--bs-secondary-color); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
#adminMenu .am-kbd-tip { margin-right: auto; font-size: .72rem; color: var(--bs-secondary-color); display: inline-flex; align-items: center; gap: .22rem; }
#adminMenu .am-kbd-tip kbd { font-size: .68rem; padding: .12rem .35rem; border-radius: .3rem; background: var(--bs-body-bg); color: var(--bs-body-color); border: 1px solid var(--bs-border-color); font-family: inherit; font-weight: 500; }
@media (max-width: 575.98px) {
    #adminMenu .am-kbd-tip { display: none; }
}

@media (max-width: 767.98px) {
    .am-search-wrap { width: 100%; }
    .am-subbar-hint { display: none; }
    .menu-title-input { max-width: 52vw; }
    .menu-id-pill { display: none; }
}
</style>

<div class="card am-card" id="amCard">
    <div class="am-card-head">
        <span class="am-icon-box"><i class="fa-solid fa-bars"></i></span>
        <h3 class="am-card-title">菜单列表</h3>
        <span class="am-count-pill"><?php echo count($menuRows); ?> 项</span>
        <span class="am-soft-pill d-none d-sm-inline-block">顶级 <?php echo (int) $topCount; ?> 个</span>
        <?php if ($isSuperAdmin): ?>
            <div class="ms-auto d-flex align-items-center flex-wrap gap-2">
                <button type="button" id="menuRemoveBtn" class="btn btn-outline-danger btn-sm rounded-pill" disabled>
                    <i class="fa-regular fa-trash-can me-1"></i><span id="menuRemoveLabel">批量删除</span>
                </button>
                <button type="button" id="menuSaveBtn" class="btn btn-outline-primary btn-sm rounded-pill" title="保存行内修改（Ctrl+S）">
                    <i class="fa-solid fa-floppy-disk me-1"></i><span>保存修改</span><span class="am-dirty-badge" id="menuDirtyBadge" style="display:none;">0</span>
                </button>
                <button type="button" id="menuAddRootBtn" class="btn btn-primary btn-sm rounded-pill">
                    <i class="fa-solid fa-plus me-1"></i>添加顶级菜单
                </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="am-subbar">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <div class="am-search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="menuSearchInput" class="am-search-input" placeholder="搜索菜单名称、链接或 ID…" autocomplete="off"/>
                <button type="button" class="am-search-clear" id="menuSearchClear" title="清空搜索" style="<?php echo 'position:absolute;display:none;align-items:center;justify-content:center;'; ?>"><i class="fa-solid fa-circle-xmark" style="font-size:.85rem;"></i></button>
            </div>
            <span class="am-filter-pill" id="menuFilterPill" style="display:none;"></span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($isSuperAdmin): ?>
                <span class="am-subbar-hint me-1">行内可直接改名称、图标与排序</span>
            <?php endif; ?>
            <button type="button" class="am-ghost-btn" id="menuExpandAllBtn"><i class="fa-solid fa-angles-down me-1" style="font-size:.68rem;"></i>全部展开</button>
            <button type="button" class="am-ghost-btn" id="menuCollapseAllBtn"><i class="fa-solid fa-angles-right me-1" style="font-size:.68rem;"></i>全部收起</button>
        </div>
    </div>

    <?php if (!$isSuperAdmin): ?>
        <div class="am-soft-notice"><i class="fa-solid fa-lock me-1"></i>菜单结构修改仅限超级管理员，当前为只读模式。</div>
    <?php endif; ?>

    <form id="reqForm" class="<?php echo $isSuperAdmin ? '' : 'mt-3'; ?>" onsubmit="return false;">
        <div class="table-responsive">
            <table class="table align-middle mb-0 am-table">
                <thead>
                <tr>
                    <?php if ($isSuperAdmin): ?>
                        <th style="width:42px;" class="ps-3">
                            <input class="form-check-input" id="amiCheckAll" type="checkbox" title="全选当前可见菜单"/>
                        </th>
                    <?php endif; ?>
                    <th style="width:92px;">排序</th>
                    <th>菜单名称</th>
                    <th>链接与匹配规则</th>
                    <?php if ($isSuperAdmin): ?>
                        <th style="width:118px;" class="text-end pe-3">操作</th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody id="amMenuBody">
                <?php if (empty($menuRows)): ?>
                    <tr>
                        <td colspan="<?php echo $visibleCols; ?>" class="text-center py-5" style="color:var(--bs-secondary-color);">暂无菜单数据</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($menuRows as $admin_menu):
                        $id = (int) $admin_menu['id'];
                        $pid = (int) ($admin_menu['pid'] ?? 0);
                        $level = max(1, (int) ($admin_menu['level'] ?? 1));
                        $hasChildren = ($childCounts[$id] ?? 0) > 0;
                        $linkTo = (string) ($admin_menu['link_to'] ?? '');
                        $activeRule = (string) ($admin_menu['active_rule'] ?? '');
                        $linkTarget = (string) ($admin_menu['link_target'] ?? '_self');
                    ?>
                        <tr class="am-row" data-id="<?php echo e($id); ?>" data-pid="<?php echo e($pid); ?>" data-level="<?php echo e($level); ?>"
                            data-link="<?php echo e($linkTo); ?>">
                            <?php if ($isSuperAdmin): ?>
                                <td class="ps-3">
                                    <input name="admin_menu[<?php echo e($id); ?>][id]" value="<?php echo e($id); ?>"
                                           class="form-check-input zap_catalog" type="checkbox"/>
                                </td>
                            <?php endif; ?>
                            <td>
                                <div class="sort-cell">
                                    <input name="admin_menu[<?php echo e($id); ?>][sort_order]" type="text" inputmode="numeric"
                                           value="<?php echo e($admin_menu['sort_order']); ?>"
                                           class="form-control form-control-sm menu-inline-input menu-sort-input"
                                           data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="数值越小越靠前"
                                           <?php echo $isSuperAdmin ? 'maxlength="8"' : 'readonly'; ?>/>
                                    <?php if ($isSuperAdmin): ?>
                                    <span class="sort-move-btns">
                                        <button type="button" class="sort-move-btn js-move-up" title="同级上移" aria-label="同级上移"><i class="fa-solid fa-chevron-up"></i></button>
                                        <button type="button" class="sort-move-btn js-move-down" title="同级下移" aria-label="同级下移"><i class="fa-solid fa-chevron-down"></i></button>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="menu-title-wrap <?php echo $level > 1 ? 'is-child' : ''; ?>" style="padding-left:<?php echo (int) (($level - 1) * 24); ?>px;">
                                    <?php if ($hasChildren): ?>
                                    <button type="button" class="menu-toggle-btn js-toggle-sub" title="展开 / 收起子菜单" aria-label="展开或收起子菜单">
                                        <i class="fa-solid fa-chevron-down"></i>
                                    </button>
                                    <?php else: ?>
                                    <span class="menu-toggle-spacer" aria-hidden="true"></span>
                                    <?php endif; ?>
                                    <?php if ($level > 1): ?><span class="menu-branch-line" aria-hidden="true"></span><?php endif; ?>
                                    <button type="button" class="menu-icon-btn js-pick-icon"
                                            data-preview-selector="#ami-<?php echo e($id); ?>"
                                            data-input-selector="#amii-<?php echo e($id); ?>"
                                            data-bs-toggle="tooltip" data-bs-title="<?php echo $isSuperAdmin ? '点击更换图标' : '菜单图标'; ?>"
                                            <?php echo $isSuperAdmin ? '' : 'disabled'; ?>>
                                        <i class="<?php echo e($admin_menu['icon']); ?>" id="ami-<?php echo e($id); ?>"></i>
                                    </button>
                                    <input name="admin_menu[<?php echo e($id); ?>][icon]" type="hidden"
                                           value="<?php echo e($admin_menu['icon']); ?>" id="amii-<?php echo e($id); ?>" class="js-icon-input"/>
                                    <input name="admin_menu[<?php echo e($id); ?>][title]" type="text"
                                           value="<?php echo e($admin_menu['title']); ?>" maxlength="60"
                                           class="form-control form-control-sm menu-inline-input menu-title-input"
                                           <?php echo $isSuperAdmin ? '' : 'readonly'; ?>/>
                                    <span class="menu-id-pill" title="菜单 ID #<?php echo e($id); ?>">#<?php echo e($id); ?></span>
                                    <?php if ($linkTarget === '_blank'): ?>
                                        <i class="fa-solid fa-arrow-up-right-from-square menu-ext-icon" title="在新标签页打开" aria-label="新标签页打开"></i>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <?php if ($linkTo !== ''): ?>
                                        <code class="menu-link-code" title="<?php echo e($linkTo); ?>"><?php echo e($linkTo); ?></code>
                                    <?php else: ?>
                                        <span class="menu-dir-pill"><i class="fa-regular fa-folder me-1"></i>分组目录</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($activeRule !== ''): ?>
                                <div class="menu-rule-line" title="选中/匹配规则：<?php echo e($activeRule); ?>">
                                    <i class="fa-solid fa-crosshairs me-1"></i><span><?php echo e($activeRule); ?></span>
                                </div>
                                <?php endif; ?>
                            </td>
                            <?php if ($isSuperAdmin): ?>
                                <td class="text-end text-nowrap pe-3">
                                    <div class="row-actions">
                                        <button type="button" class="row-action-btn js-menu-add"
                                                data-pid="<?php echo e($id); ?>" data-bs-toggle="tooltip" data-bs-title="添加子菜单" aria-label="添加子菜单">
                                            <i class="fa-solid fa-plus"></i>
                                        </button>
                                        <button type="button" class="row-action-btn js-menu-edit"
                                                data-pid="<?php echo e($pid); ?>" data-menu-id="<?php echo e($id); ?>"
                                                data-bs-toggle="tooltip" data-bs-title="编辑" aria-label="编辑菜单">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <button type="button" class="row-action-btn js-menu-remove"
                                                data-id="<?php echo e($id); ?>" data-bs-toggle="tooltip" data-bs-title="删除" aria-label="删除菜单">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr class="am-empty-row" id="amSearchEmptyRow" style="display:none;">
                    <td colspan="<?php echo $visibleCols; ?>">
                        <i class="fa-regular fa-folder-open me-2"></i>没有找到匹配的菜单，换个关键词试试
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </form>
</div>

<script>
(function ($) {
    'use strict';

    var isSuperAdmin = <?php echo json_encode($isSuperAdmin, $jsonFlags); ?>;
    var urls = <?php echo json_encode([
        'save' => Url::action('AdminMenu@save'),
        'remove' => Url::action('AdminMenu@remove'),
        'saveForm' => Url::action('AdminMenu@form'),
        'saveFormAction' => Url::action('AdminMenu@saveAdminMenu'),
    ], $jsonFlags); ?>;

    function toast(msg, color) {
        ZapToast.alert(msg, {bgColor: color || bgInfo, position: Toast_Pos_Center});
    }

    function rememberScroll() {
        try { sessionStorage.setItem('ami_scroll_y', String(window.scrollY || 0)); } catch (e) {}
    }

    function reloadFull() {
        rememberScroll();
        window.location.reload();
    }

    // 恢复上次保存/操作前滚动位置
    $(function () {
        try {
            var y = sessionStorage.getItem('ami_scroll_y');
            if (y !== null) {
                sessionStorage.removeItem('ami_scroll_y');
                setTimeout(function () { window.scrollTo(0, parseInt(y, 10) || 0); }, 60);
            }
        } catch (e) {}
    });

    function getRows() {
        return $('#amMenuBody tr.am-row').get();
    }

    function getBlock(tr) {
        var lv = parseInt(tr.getAttribute('data-level'), 10) || 1;
        var block = [tr];
        var nxt = tr.nextElementSibling;
        while (nxt && nxt.classList.contains('am-row') && (parseInt(nxt.getAttribute('data-level'), 10) || 1) > lv) {
            block.push(nxt);
            nxt = nxt.nextElementSibling;
        }
        return block;
    }

    var measureCtx = null;
    function fitTitleInput(inp) {
        if (!inp) { return; }
        if (!measureCtx) {
            measureCtx = document.createElement('canvas').getContext('2d');
        }
        var cs = window.getComputedStyle(inp);
        measureCtx.font = cs.fontWeight + ' ' + cs.fontSize + ' ' + cs.fontFamily;
        var text = String(inp.value || '').trim() || '菜单';
        var w = Math.ceil(measureCtx.measureText(text).width + 26);
        inp.style.width = Math.max(84, Math.min(340, w)) + 'px';
    }

    function getSiblings(pid) {
        return getRows().filter(function (tr) {
            return String(tr.getAttribute('data-pid')) === String(pid);
        });
    }

    // ── 脏标记跟踪（行内名称/图标/排序） ──
    var initialValues = {};
    getRows().forEach(function (tr) {
        var id = tr.getAttribute('data-id');
        initialValues[id] = {
            title: $.trim($(tr).find('.menu-title-input').val() || ''),
            sort_order: $.trim($(tr).find('.menu-sort-input').val() || ''),
            icon: String($(tr).find('.js-icon-input').val() || '')
        };
    });

    function collectDirty() {
        var dirty = [];
        getRows().forEach(function (tr) {
            var id = tr.getAttribute('data-id');
            var $tr = $(tr);
            var tEl = tr.querySelector('.menu-title-input');
            var sEl = tr.querySelector('.menu-sort-input');
            var cur = {
                title: $.trim($tr.find('.menu-title-input').val() || ''),
                sort_order: $.trim($tr.find('.menu-sort-input').val() || ''),
                icon: String($tr.find('.js-icon-input').val() || '')
            };
            var init = initialValues[id];
            if (!init) { return; }
            tEl.classList.toggle('is-modified', cur.title !== init.title);
            sEl.classList.toggle('is-modified', cur.sort_order !== init.sort_order);
            tr.classList.toggle('is-modified-row', cur.title !== init.title || cur.sort_order !== init.sort_order || cur.icon !== init.icon);
            if (cur.title !== init.title || cur.sort_order !== init.sort_order || cur.icon !== init.icon) {
                dirty.push({ id: id, title: cur.title, sort_order: cur.sort_order, icon: cur.icon });
            }
        });
        return dirty;
    }

    function refreshDirtyUI() {
        if (!isSuperAdmin) { return []; }
        var dirty = collectDirty();
        var $badge = $('#menuDirtyBadge');
        var $save = $('#menuSaveBtn');
        $badge.text(String(dirty.length)).css('display', dirty.length > 0 ? 'inline-flex' : 'none');
        $save.toggleClass('has-dirty', dirty.length > 0);
        return dirty;
    }

    // ── 勾选与批量删除状态 ──
    function syncCheckboxes() {
        var $visItems = $('#reqForm .zap_catalog:visible');
        var $checkedVis = $visItems.filter(':checked');
        var $all = $('#amiCheckAll');
        $all.prop('checked', $visItems.length > 0 && $visItems.length === $checkedVis.length);
        $all.prop('indeterminate', $checkedVis.length > 0 && $checkedVis.length < $visItems.length);
        var $allChecked = $('#reqForm .zap_catalog:checked');
        var n = $allChecked.length;
        $('#menuRemoveBtn').prop('disabled', n === 0);
        $('#menuRemoveLabel').text(n > 0 ? '删除所选 (' + n + ')' : '批量删除');
    }

    // ── 折叠 / 搜索可见性 ──
    var collapsed = {};
    var searchActive = false;

    function applyVisibility() {
        var rows = getRows();
        var matchedDirect = 0;
        var visibleIds = null;

        if (searchActive) {
            var kw = $.trim($('#menuSearchInput').val() || '').toLowerCase();
            var byId = {};
            rows.forEach(function (tr) { byId[tr.getAttribute('data-id')] = tr; });
            visibleIds = {};
            rows.forEach(function (tr) {
                var id = tr.getAttribute('data-id');
                var hay = (
                    ($(tr).find('.menu-title-input').val() || '') + ' ' +
                    (tr.getAttribute('data-link') || '') + ' ' + id
                ).toLowerCase();
                if (kw !== '' && hay.indexOf(kw) !== -1) {
                    matchedDirect++;
                    var cur = tr;
                    while (cur) {
                        visibleIds[cur.getAttribute('data-id')] = true;
                        var p = cur.getAttribute('data-pid');
                        cur = (p && p !== '0') ? byId[p] : null;
                    }
                }
            });
        }

        var hiddenUntilLevel = 0;
        var shownCount = 0;
        rows.forEach(function (tr) {
            var lv = parseInt(tr.getAttribute('data-level'), 10) || 1;
            var id = tr.getAttribute('data-id');
            var show = true;
            if (searchActive) {
                show = !!visibleIds[id];
            } else {
                if (hiddenUntilLevel !== 0 && lv <= hiddenUntilLevel) { hiddenUntilLevel = 0; }
                show = hiddenUntilLevel === 0;
                if (show && collapsed[id]) { hiddenUntilLevel = lv; }
            }
            tr.style.display = show ? '' : 'none';
            if (!show) {
                var cb = tr.querySelector('.zap_catalog');
                if (cb && cb.checked) { cb.checked = false; }
                tr.classList.remove('is-checked');
            } else {
                shownCount++;
            }
        });

        rows.forEach(function (tr) {
            var $btn = $(tr).find('.js-toggle-sub');
            if ($btn.length) {
                $btn.toggleClass('is-collapsed', !searchActive && !!collapsed[tr.getAttribute('data-id')]);
            }
        });

        $('#amSearchEmptyRow').toggle(shownCount === 0);
        var $pill = $('#menuFilterPill');
        if (searchActive) {
            $pill.css('display', 'inline-block').text('匹配 ' + matchedDirect + ' 项（含所属分组共 ' + shownCount + ' 项）');
        } else {
            $pill.css('display', 'none');
        }
        $('#menuSearchClear').css('display', $('#menuSearchInput').val() !== '' ? 'inline-flex' : 'none');
        $('#amCard').toggleClass('is-searching', searchActive);
        syncCheckboxes();
        updateMoveButtons();
    }

    function updateMoveButtons() {
        if (!isSuperAdmin) { return; }
        getRows().forEach(function (tr) {
            var pid = tr.getAttribute('data-pid');
            var sibs = getSiblings(pid);
            var idx = -1;
            for (var i = 0; i < sibs.length; i++) { if (sibs[i] === tr) { idx = i; break; } }
            $(tr).find('.js-move-up').prop('disabled', searchActive || idx <= 0);
            $(tr).find('.js-move-down').prop('disabled', searchActive || idx < 0 || idx >= sibs.length - 1);
        });
    }

    // ── 行内保存 ──
    var savingInline = false;
    function saveMenu() {
        if (!isSuperAdmin || savingInline) { return false; }
        var dirty = refreshDirtyUI();
        if (!dirty.length) {
            toast('当前没有未保存的修改', bgInfo);
            return false;
        }
        var payload = [];
        var badMsg = '';
        dirty.forEach(function (item) {
            if (item.title === '' || item.title.length > 60) {
                badMsg = '菜单 #' + item.id + ' 的名称不能为空且不能超过 60 字';
            } else if (!/^-?\d{1,7}$/.test(item.sort_order)) {
                badMsg = '菜单「' + item.title + '」的排序值须为整数';
            }
            if (badMsg) { return; }
            var prefix = 'admin_menu[' + item.id + ']';
            payload.push({name: prefix + '[title]', value: item.title});
            payload.push({name: prefix + '[icon]', value: item.icon});
            payload.push({name: prefix + '[sort_order]', value: item.sort_order});
        });
        if (badMsg) {
            toast(badMsg, bgWarning);
            return false;
        }

        savingInline = true;
        var $btn = $('#menuSaveBtn');
        $btn.prop('disabled', true).find('span').first().text('保存中…');
        $.ajax({
            url: urls.save,
            method: 'POST',
            dataType: 'json',
            data: payload
        }).done(function (res) {
            if (res && res.code === 0) {
                toast(res.msg || '保存成功', bgSuccess);
                reloadFull();
            } else {
                toast((res && res.msg) || '保存失败', bgDanger);
            }
        }).fail(function () {
            toast('保存请求网络异常，请稍后重试', bgDanger);
        }).always(function () {
            savingInline = false;
            $btn.prop('disabled', false).find('span').first().text('保存修改');
        });
        return false;
    }

    // ── 删除 ──
    function confirmDelete(data, title, text, $btn) {
        Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '确定删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function (result) {
            if (!result.isConfirmed) { return; }
            $btn.prop('disabled', true);
            $.ajax({
                url: urls.remove,
                method: 'POST',
                dataType: 'json',
                data: data
            }).done(function (res) {
                if (res && res.code === 0) {
                    toast(res.msg || '删除成功', bgSuccess);
                    reloadFull();
                } else {
                    toast((res && res.msg) || '删除失败', bgDanger);
                    $btn.prop('disabled', false);
                }
            }).fail(function () {
                toast('删除请求网络异常，请稍后重试', bgDanger);
                $btn.prop('disabled', false);
            });
        });
    }

    // ── 新增 / 编辑弹窗 ──
    var modalHooksCleanup = null;

    function findRowById(id) {
        return document.querySelector('#amMenuBody tr.am-row[data-id="' + (parseInt(id, 10) || 0) + '"]');
    }

    function rowTitleText(tr) {
        if (!tr) { return ''; }
        var inp = tr.querySelector('.menu-title-input');
        return inp ? $.trim(String(inp.value || '')) : '';
    }

    function parentChainTitles(startPid) {
        var chain = [];
        var curPid = parseInt(startPid, 10) || 0;
        var guard = 0;
        while (curPid > 0 && guard++ < 20) {
            var ptr = findRowById(curPid);
            if (!ptr) { break; }
            var t = rowTitleText(ptr);
            if (t) { chain.unshift(t); }
            curPid = parseInt(ptr.getAttribute('data-pid'), 10) || 0;
        }
        return chain;
    }

    function addOrEdit(pid, menuId) {
        if (!isSuperAdmin) {
            toast('菜单结构修改仅限超级管理员', bgWarning);
            return;
        }
        if (modalHooksCleanup) { modalHooksCleanup(); }
        pid = parseInt(pid, 10) || 0;
        var hasMenuId = menuId !== undefined && menuId !== null && parseInt(menuId, 10) > 0;
        var params = {modalId: 'adminMenu', pid: pid};
        if (hasMenuId) { params.id = parseInt(menuId, 10); }
        var formUrl = urls.saveForm + (urls.saveForm.indexOf('?') === -1 ? '?' : '&') + $.param(params);
        var headerTitle = hasMenuId ? '编辑菜单' : (pid > 0 ? '新增子菜单' : '新增顶级菜单');
        var subtitleText = '';
        var initialIcon = 'fa-solid fa-bars';
        if (hasMenuId) {
            var editRow = findRowById(menuId);
            var editTitle = rowTitleText(editRow);
            var chain = parentChainTitles(editRow ? editRow.getAttribute('data-pid') : 0);
            subtitleText = '位置：' + (chain.length ? chain.join(' / ') + ' / ' : '顶级导航 / ') + (editTitle || '');
            var icEl = editRow ? editRow.querySelector('.menu-icon-btn i') : null;
            if (icEl && icEl.className) { initialIcon = icEl.className; }
        } else if (pid > 0) {
            subtitleText = '上级分组：' + (parentChainTitles(pid).join(' / ') || '顶级分组');
        } else {
            subtitleText = '所在位置：左侧导航顶级菜单';
        }
        var saving = false;
        var allowClose = false;

        var m = ZapModal.create({
            id: 'adminMenu',
            title: headerTitle,
            content: ZapModal.loadding('text-primary'),
            header_class: 'border-bottom',
            body_class: 'px-4 pt-3 pb-3',
            dialog_class: 'modal-dialog-centered modal-dialog-scrollable modal-lg',
            backdrop: false,
            url: formUrl,
            buttons: [
                {title: '取消', class: 'btn-outline-secondary', close: true},
                {title: '保存', class: 'btn-primary'}
            ],
            btn2: function () {
                var $modal = $('#adminMenu');
                var $btn = $modal.find('.modal-footer button[data-index="2"]');
                var $titleInput = $modal.find('#data_title');
                var titleVal = $.trim(String($titleInput.val() || ''));
                if (!titleVal || titleVal.length > 60) {
                    $titleInput.addClass('is-invalid').trigger('focus');
                    toast('菜单名称不能为空且不能超过 60 字', bgWarning);
                    return;
                }
                var sortVal = $.trim(String($modal.find('#data_sort_order').val() || ''));
                if (!/^-?\d{1,7}$/.test(sortVal)) {
                    $modal.find('#data_sort_order').trigger('focus');
                    toast('排序值须为整数', bgWarning);
                    return;
                }
                var ruleVal = $.trim(String($modal.find('#data_active_rule').val() || ''));
                if (ruleVal !== '') {
                    try {
                        new RegExp('^' + ruleVal + '$', 'i');
                    } catch (reErr) {
                        $modal.find('#data_active_rule').addClass('is-invalid').trigger('focus');
                        toast('选中规则正则语法错误，请检查括号与符号是否闭合', bgWarning);
                        return;
                    }
                }
                var keyVal = $.trim(String($modal.find('#data_i18n_key').val() || ''));
                if (!/^[A-Za-z0-9_]{0,64}$/.test(keyVal)) {
                    $modal.find('#data_i18n_key').addClass('is-invalid').trigger('focus');
                    toast('翻译 Key 仅支持字母、数字与下划线，且不超过 64 位', bgWarning);
                    return;
                }
                if (saving) { return; }
                saving = true;
                $btn.prop('disabled', true).text('保存中…');

                $.ajax({
                    url: urls.saveFormAction,
                    method: 'POST',
                    dataType: 'json',
                    data: $modal.find('form.am-menu-form').serialize()
                }).done(function (res) {
                    if (res && res.code === 0) {
                        allowClose = true;
                        $modal.data('amIsDirty', false);
                        m.hide();
                        reloadFull();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '保存失败',
                            text: (res && res.msg) || '保存失败',
                            confirmButtonText: '确定',
                            confirmButtonColor: '#0d6efd'
                        });
                    }
                }).fail(function () {
                    toast('保存请求网络异常，请稍后重试', bgDanger);
                }).always(function () {
                    saving = false;
                    $btn.prop('disabled', false).text('保存');
                });
            }
        }, true);

        // 富标题头（DOM .text() 构建，避免标题含 HTML 时被注入）
        var $label = $('#adminMenuLabel');
        $label.empty();
        var $icoBox = $('<span class="am-modal-ico"></span>').append($('<i></i>').attr('class', initialIcon));
        var $col = $('<div class="am-modal-hcol"></div>');
        var $tLine = $('<div class="am-modal-title-line"></div>').append($('<span></span>').text(headerTitle));
        if (hasMenuId) {
            $tLine.append($('<span class="am-modal-id"></span>').text('ID #' + parseInt(menuId, 10)));
        }
        $tLine.append($('<span class="am-modal-dirty" id="adminMenuDirtyTag" style="display:none;">未保存</span>'));
        var $sub = $('<div class="am-modal-sub"></div>').text(subtitleText).attr('title', subtitleText);
        $col.append($tLine, $sub);
        $label.append($('<div class="am-modal-hwrap"></div>').append($icoBox, $col));
        $('#adminMenu .modal-footer').prepend(
            $('<span class="am-kbd-tip"></span>').append(
                $('<kbd>').text('Ctrl'), $('<span>').text('+'), $('<kbd>').text('S'), $('<span class="ms-1">').text('快捷保存')
            )
        );

        // 未保存关闭确认（官方 hide.bs.modal 钩子拦截取消/关闭/ESC/程序化 hide 所有路径）与 Ctrl+S 快捷保存
        var $modalEl = $('#adminMenu');
        $modalEl.on('hide.bs.modal.amDirtyGuard', function (e) {
            if (allowClose || !$modalEl.data('amIsDirty')) { return; }
            e.preventDefault();
            if (Swal.isVisible()) { return; }
            Swal.fire({
                icon: 'warning',
                title: '放弃未保存的修改？',
                text: '当前菜单表单有尚未保存的改动，直接关闭后将丢失这些修改。',
                showCancelButton: true,
                confirmButtonText: '放弃修改',
                cancelButtonText: '继续编辑',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then(function (result) {
                if (result && result.isConfirmed) {
                    allowClose = true;
                    $modalEl.data('amIsDirty', false);
                    m.hide();
                }
            });
        });
        $(document).off('keydown.amModalKeys').on('keydown.amModalKeys', function (e) {
            if (!((e.ctrlKey || e.metaKey) && (e.keyCode === 83 || e.key === 's'))) { return; }
            if (!$('#adminMenu:visible').length || $('#faIcons:visible').length || Swal.isVisible()) { return; }
            e.preventDefault();
            var btnEl = document.querySelector('#adminMenu .modal-footer button[data-index="2"]:not(:disabled)');
            if (btnEl) { btnEl.click(); }
        });

        var cleaned = false;
        var cleanup = function () {
            if (cleaned) { return; }
            cleaned = true;
            $modalEl.off('hide.bs.modal.amDirtyGuard');
            $(document).off('keydown.amModalKeys');
            if (modalHooksCleanup === cleanup) { modalHooksCleanup = null; }
        };
        modalHooksCleanup = cleanup;
        $modalEl.one('hidden.bs.modal', cleanup);

        m.show();
    }

    // ── 同级排序调整（整棵子树移动） ──
    function moveRow(tr, dir) {
        if (!isSuperAdmin) { return; }
        if (searchActive) {
            toast('搜索筛选时不可调整顺序，请先清空搜索', bgWarning);
            return;
        }
        var pid = tr.getAttribute('data-pid');
        var sibs = getSiblings(pid);
        var idx = -1;
        sibs.forEach(function (s, i) { if (s === tr) { idx = i; } });
        if (dir < 0 && idx <= 0) { return; }
        if (dir > 0 && (idx < 0 || idx >= sibs.length - 1)) { return; }

        var movingBlock = getBlock(tr);
        var parentEl = tr.parentNode;
        if (dir < 0) {
            var prevFirst = getBlock(sibs[idx - 1])[0];
            movingBlock.forEach(function (node) { parentEl.insertBefore(node, prevFirst); });
        } else {
            var nextBlock = getBlock(sibs[idx + 1]);
            var afterNode = nextBlock[nextBlock.length - 1].nextSibling;
            movingBlock.forEach(function (node) { parentEl.insertBefore(node, afterNode); });
        }

        var newSibs = getSiblings(pid);
        newSibs.forEach(function (s, i) {
            s.querySelector('.menu-sort-input').value = String(i);
        });
        applyVisibility();
        refreshDirtyUI();
    }

    $(document).off('.amiMenu')
        .on('change.amiMenu', '#amiCheckAll', function () {
            var checked = this.checked;
            $('#reqForm .zap_catalog:visible').each(function () {
                this.checked = checked;
                $(this).closest('tr').toggleClass('is-checked', checked);
            });
            syncCheckboxes();
        })
        .on('change.amiMenu', '#reqForm .zap_catalog', function () {
            $(this).closest('tr').toggleClass('is-checked', this.checked);
            syncCheckboxes();
        })
        .on('input.amiMenu change.amiMenu', '.menu-title-input, .menu-sort-input', function () {
            $(this).removeClass('is-invalid');
            if ($(this).hasClass('menu-title-input')) { fitTitleInput(this); }
            refreshDirtyUI();
        })
        .on('click.amiMenu', '.js-toggle-sub', function (e) {
            e.preventDefault();
            if (searchActive) { return; }
            var id = String($(this).closest('tr').attr('data-id'));
            if (collapsed[id]) { delete collapsed[id]; } else { collapsed[id] = true; }
            applyVisibility();
        })
        .on('input.amiMenu', '#menuSearchInput', function () {
            searchActive = $.trim($(this).val() || '') !== '';
            applyVisibility();
        })
        .on('click.amiMenu', '#menuSearchClear', function (e) {
            e.preventDefault();
            $('#menuSearchInput').val('');
            searchActive = false;
            applyVisibility();
        })
        .on('click.amiMenu', '#menuExpandAllBtn', function (e) {
            e.preventDefault();
            collapsed = {};
            applyVisibility();
        })
        .on('click.amiMenu', '#menuCollapseAllBtn', function (e) {
            e.preventDefault();
            collapsed = {};
            getRows().forEach(function (tr) {
                if ($(tr).find('.js-toggle-sub').length) {
                    collapsed[tr.getAttribute('data-id')] = true;
                }
            });
            applyVisibility();
        })
        .on('click.amiMenu', '.js-move-up', function (e) {
            e.preventDefault();
            moveRow(this.closest('tr'), -1);
        })
        .on('click.amiMenu', '.js-move-down', function (e) {
            e.preventDefault();
            moveRow(this.closest('tr'), 1);
        })
        .on('click.amiMenu', '.js-pick-icon', function (e) {
            e.preventDefault();
            if (!isSuperAdmin || this.disabled) { return; }
            var $btn = $(this);
            if (typeof window.ZapFaIcons === 'function') {
                window.ZapFaIcons(
                    [$btn.attr('data-preview-selector'), $btn.attr('data-input-selector')],
                    function () { refreshDirtyUI(); }
                );
            } else {
                toast('图标选择组件未加载', bgWarning);
            }
        })
        .on('click.amiMenu', '#menuAddRootBtn', function (e) {
            e.preventDefault();
            addOrEdit(0);
        })
        .on('click.amiMenu', '.js-menu-add', function (e) {
            e.preventDefault();
            addOrEdit($(this).attr('data-pid'));
        })
        .on('click.amiMenu', '.js-menu-edit', function (e) {
            e.preventDefault();
            addOrEdit($(this).attr('data-pid'), $(this).attr('data-menu-id'));
        })
        .on('click.amiMenu', '#menuRemoveBtn', function (e) {
            e.preventDefault();
            if (!isSuperAdmin) { return; }
            var $checked = $('#reqForm .zap_catalog:checked');
            if (!$checked.length) {
                toast('请先勾选需要删除的菜单', bgWarning);
                return;
            }
            var data = $checked.serialize();
            confirmDelete(
                data,
                '确定删除选中的 ' + $checked.length + ' 个菜单项？',
                '勾选菜单下的所有子菜单及对应权限项都会一并删除，删除后不可恢复。建议确认已清理左侧不必要的子项。',
                $(this)
            );
        })
        .on('click.amiMenu', '.js-menu-remove', function (e) {
            e.preventDefault();
            if (!isSuperAdmin) { return; }
            var id = parseInt($(this).attr('data-id'), 10);
            if (!id) { return; }
            var tr = document.querySelector('#amMenuBody tr.am-row[data-id="' + id + '"]');
            var childCount = tr ? (getBlock(tr).length - 1) : 0;
            var data = {};
            data['admin_menu[' + id + '][id]'] = id;
            var text = childCount > 0
                ? '该菜单下还有 ' + childCount + ' 个子菜单节点，将连同对应权限项一并删除，且不可恢复。'
                : '删除后对应的后台权限项会同步清理，且不可恢复。';
            confirmDelete(data, '确定删除该菜单？', text, $(this));
        })
        .on('click.amiMenu', '#menuSaveBtn', function (e) {
            e.preventDefault();
            saveMenu();
        });

    $(document).off('keydown.amiMenu').on('keydown.amiMenu', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 83) {
            if ($('#adminMenu:visible').length || $('#faIcons:visible').length || Swal.isVisible()) { return; }
            if (isSuperAdmin) {
                e.preventDefault();
                saveMenu();
            }
        }
    });

    getRows().forEach(function (tr) {
        fitTitleInput(tr.querySelector('.menu-title-input'));
    });
    refreshDirtyUI();
    $(function () {
        syncCheckboxes();
        updateMoveButtons();
        if (typeof Zap !== 'undefined' && typeof Zap.EnableToolTip === 'function') {
            Zap.EnableToolTip();
        }
    });
})(jQuery);
</script>
