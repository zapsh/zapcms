<?php

use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

/**
 * @var array       $menus
 * @var array       $locations
 * @var array|null  $current_menu
 * @var array       $items
 * @var array       $resolved
 * @var array       $menu_item_counts
 * @var array       $menu_locations
 * @var string      $active_tab
 * @var bool        $can_edit
 * @var bool        $can_delete
 */
$menusCount = count($menus);
$locationsCount = count($locations);
$currentMenuId = (int) ($current_menu['id'] ?? 0);
$canEdit   = $can_edit ?? false;
$canDelete = $can_delete ?? false;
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

.mi-bar { cursor: grab; }
.mi-bar:active { cursor: grabbing; }
.mi-handle { cursor: grab; }
.mi-handle:active { cursor: grabbing; }
.mi-dragging-src { display: none !important; }
.mi-ghost { background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .5rem; }
.mi-item .mi-title { min-width: 0; }
.mi-item.mi-drop-before { box-shadow: inset 0 3px 0 #0d6efd; }
.mi-item.mi-drop-after  { box-shadow: inset 0 -3px 0 #0d6efd; }
.mi-item.mi-drop-child  { box-shadow: inset 0 0 0 2px #198754; }

.mlm-panel { border: 1px solid var(--bs-border-color); border-radius: .75rem; overflow: hidden; background: var(--bs-body-bg); }
.mlm-panel .accordion-item { border-color: var(--bs-border-color); background: var(--bs-body-bg); }
.mlm-panel .accordion-button { font-weight: 600; font-size: .86rem; padding: .6rem .85rem; color: var(--bs-body-color); }
.mlm-panel .accordion-button:not(.collapsed) { background: var(--bs-body-bg); box-shadow: inset 0 -1px 0 var(--bs-border-color); }
.mlm-list { border: 1px solid var(--bs-border-color); border-radius: .55rem; background: var(--bs-body-bg); }
.mlm-list .list-group-item { padding: .45rem .65rem; border-color: var(--bs-border-color); font-size: .83rem; background: var(--bs-body-bg); color: var(--bs-body-color); }
.mlm-list .list-group-item:hover { background: rgba(13, 110, 253, .04); }
.mlm-list .list-group-item:last-child { border-bottom: 0; }
.mlm-list .form-check-input { width: 1em; height: 1em; flex-shrink: 0; }
.mi-item { background: var(--bs-body-bg); color: var(--bs-body-color); margin-bottom: .4rem; transition: background .15s, border-color .15s, box-shadow .15s; }
.mi-type { font-weight: 500; border-radius: 999px; font-size: .7rem; padding: .2rem .55rem; line-height: 1.2; white-space: nowrap; }
.mi-type-catalog { background: rgba(13,110,253,.11); color: #0d6efd; }
.mi-type-node    { background: rgba(25,135,84,.12); color: #198754; }
.mi-type-custom  { background: rgba(217,119,6,.15); color: #b45309; }
[data-bs-theme="dark"] .mi-type-custom { color: #fbbf24; }

.ml-tabs-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem; margin-bottom: .9rem; }
.ml-tabs-pills { display: inline-flex; align-items: center; flex-wrap: wrap; gap: .25rem; padding: .25rem; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: 999px; }
.ml-tab-pill {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .38rem .9rem; border: 0; border-radius: 999px;
    background: transparent; color: var(--bs-secondary-color);
    font-size: .82rem; font-weight: 500; transition: all .15s ease; white-space: nowrap;
}
.ml-tab-pill:hover { color: #0d6efd; }
.ml-tab-pill.active { background: rgba(13, 110, 253, .11); color: #0d6efd; font-weight: 600; }
.ml-tab-cnt { font-size: .7rem; padding: .05rem .42rem; border-radius: 999px; background: rgba(108,117,125,.12); color: inherit; line-height: 1.35; }
.ml-tab-pill.active .ml-tab-cnt { background: rgba(13,110,253,.15); }
.ml-code-tip {
    display: inline-flex; align-items: center; gap: .4rem; font-size: .76rem; color: var(--bs-secondary-color);
    padding: .28rem .65rem; border-radius: 999px; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg);
}

/* 编辑菜单：切换栏与构建器合为同一张外壳卡片，消除双层悬浮白条与重叠细线 */
.ml-editor-shell {
    border: 1px solid var(--bs-border-color); border-radius: .85rem;
    background: var(--bs-body-bg); box-shadow: 0 2px 10px rgba(15, 23, 42, .03); overflow: hidden;
}
.ml-switch-row, .ml-select-bar {
    display: flex; align-items: center; flex-wrap: wrap; gap: .55rem;
    padding: .75rem 1rem; margin-bottom: 0;
    border: 0; border-bottom: 1px solid var(--bs-border-color); border-radius: 0; background: transparent;
}
.ml-switch-row .form-select { border-radius: .55rem; background-color: var(--bs-body-bg); color: var(--bs-body-color); height: 32px; font-size: .84rem; }
.ml-switch-row .form-select:focus { border-color: rgba(13,110,253,.5); box-shadow: 0 0 0 .2rem rgba(13,110,253,.12); }

.ml-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .03); background: var(--bs-body-bg); overflow: hidden; }
.ml-card-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem; padding: .85rem 1.15rem .8rem; border-bottom: 1px solid var(--bs-border-color); }
.ml-icon-box {
    width: 32px; height: 32px; border-radius: .55rem;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .86rem; color: #0d6efd; background: rgba(13, 110, 253, .1);
}

.ml-table { --bs-table-bg: transparent; }
.ml-table > :not(caption) > * > * { padding: .72rem 1rem; border-color: var(--bs-border-color); }
.ml-table > tbody > tr:last-child > * { border-bottom: 0; }
.ml-table thead th { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .76rem; font-weight: 600; border-bottom: 1px solid var(--bs-border-color); white-space: nowrap; }
.ml-table.table-hover > tbody > tr:hover > * { background-color: rgba(13, 110, 253, .028); }
.ml-table tr.is-current > * { background-color: rgba(13, 110, 253, .045); }
.ml-code { font-family: var(--bs-font-monospace); font-size: .76rem; background: rgba(13,110,253,.07); color: #0d6efd; padding: .12rem .45rem; border-radius: .35rem; }
.ml-count-pill { background: rgba(108,117,125,.1); color: var(--bs-secondary-color); font-weight: 600; font-size: .74rem; padding: .15rem .5rem; border-radius: 999px; }
.ml-current-pill { background: rgba(13,110,253,.11); color: #0d6efd; font-size: .7rem; font-weight: 600; padding: .15rem .5rem; border-radius: 999px; }
.ml-tag-sys { background: rgba(108,117,125,.12); color: var(--bs-secondary-color); font-size: .68rem; font-weight: 500; padding: .12rem .45rem; border-radius: 999px; }
.ml-tag-custom { background: rgba(25,135,84,.1); color: #198754; font-size: .68rem; font-weight: 500; padding: .12rem .45rem; border-radius: 999px; }
.ml-loc-pill { background: rgba(25,135,84,.1); color: #198754; font-size: .73rem; font-weight: 500; padding: .2rem .55rem; border-radius: 999px; display: inline-block; margin: 1px 4px 1px 0; }
[data-bs-theme="dark"] .ml-loc-pill { background: rgba(25,135,84,.22); color: #4ade80; }
[data-bs-theme="dark"] .mi-type-node { background: rgba(25,135,84,.22); color: #4ade80; }
[data-bs-theme="dark"] .mi-type-catalog { background: rgba(13,110,253,.22); color: #60a5fa; }
.ml-act-btn {
    width: 30px; height: 30px; border-radius: .5rem; border: 0;
    background: transparent; color: var(--bs-secondary-color);
    display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; transition: all .15s ease;
}
.ml-act-btn:hover { color: #0d6efd; background: rgba(13,110,253,.08); }
.ml-act-btn.danger:hover { color: #dc3545; background: rgba(220,53,69,.08); }
.ml-act-btn:disabled { opacity: .35; cursor: not-allowed; background: transparent !important; color: var(--bs-secondary-color) !important; }
.ml-loc-select { border-radius: .5rem !important; background-color: var(--bs-body-bg) !important; color: var(--bs-body-color) !important; border-color: var(--bs-border-color) !important; font-size: .8rem !important; height: 32px; }
.ml-loc-select:focus { border-color: rgba(13,110,253,.5) !important; box-shadow: 0 0 0 .2rem rgba(13,110,253,.12); }
.ml-footer-note { padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color); font-size: .78rem; color: var(--bs-secondary-color); }
.ml-title-link { color: inherit; text-decoration: none; font-weight: 600; font-size: .88rem; cursor: pointer; }
.ml-title-link:hover { color: #0d6efd; }

@media (max-width: 575.98px) {
    .ml-tabs-pills { border-radius: .8rem; width: 100%; justify-content: space-between; }
    .ml-tab-pill { padding: .35rem .6rem; font-size: .78rem; }
    .ml-code-tip { display: none !important; }
    .ml-switch-row { padding: .65rem .75rem; }
    .ml-switch-row #mlMenuSelect { flex: 1 1 150px; min-width: 0 !important; }
}
</style>

<div class="ml-tabs-bar">
    <div class="ml-tabs-pills" role="tablist">
        <button id="mlTabEdit" class="ml-tab-pill <?php echo $active_tab === 'edit' ? 'active' : ''; ?>" type="button" onclick="mlSwitchTab('edit')">
            <i class="fa fa-pen-nib"></i>编辑菜单
        </button>
        <button id="mlTabList" class="ml-tab-pill <?php echo $active_tab === 'list' ? 'active' : ''; ?>" type="button" onclick="mlSwitchTab('list')">
            <i class="fa fa-list-ul"></i>菜单列表
            <span class="ml-tab-cnt"><?php echo $menusCount; ?></span>
        </button>
        <button id="mlTabLoc" class="ml-tab-pill <?php echo $active_tab === 'locations' ? 'active' : ''; ?>" type="button" onclick="mlSwitchTab('locations')">
            <i class="fa fa-location-dot"></i>管理位置
            <span class="ml-tab-cnt"><?php echo $locationsCount; ?></span>
        </button>
    </div>
    <div class="ml-code-tip" title="在主题模板中调用该函数输出对应位置的导航菜单">
        <i class="fa fa-code"></i>前台输出 <code class="ml-code mb-0">catalog_menu('位置key')</code>
    </div>
</div>

<!-- 编辑菜单 -->
<div id="tabEditMenu" class="<?php echo $active_tab === 'edit' ? '' : 'd-none'; ?>">
    <div class="ml-editor-shell">
        <div class="ml-switch-row ml-select-bar">
            <span class="small text-muted mb-0 text-nowrap"><i class="fa fa-sliders me-1"></i>当前编辑</span>
            <select id="mlMenuSelect" class="form-select form-select-sm" style="width:auto;min-width:200px" onchange="mlEditMenu(this.value)" aria-label="切换编辑的菜单">
                <?php if ($menusCount === 0): ?>
                    <option value="0">暂无菜单</option>
                <?php endif; ?>
                <?php foreach ($menus as $m): ?>
                    <option value="<?php echo (int) $m['id']; ?>" <?php echo $currentMenuId === (int) $m['id'] ? 'selected' : ''; ?>>
                        <?php echo e($m['title']); ?>（#<?php echo (int) $m['id']; ?>）
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($canEdit): ?>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" style="height:32px;" onclick="mlCreateMenu()">
                <i class="fa fa-plus me-1"></i>创建新菜单
            </button>
            <?php endif; ?>
            <span class="ms-auto d-inline-flex align-items-center gap-2">
                <button type="button" class="btn btn-link btn-sm text-decoration-none text-muted px-1" onclick="mlSwitchTab('locations')">
                    <i class="fa fa-location-dot me-1"></i>管理位置
                </button>
            </span>
        </div>
        <div id="menuEditor">
            <?php if (!empty($current_menu)): ?>
                <?php echo $this->partial('menu_location._builder', [
                    'menu'       => $current_menu,
                    'items'      => $items,
                    'resolved'   => $resolved,
                    'locations'  => $locations,
                    'can_edit'   => $canEdit,
                    'can_delete' => $canDelete,
                ]); ?>
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="fa fa-bars fa-2x d-block mb-3 opacity-25"></i>
                    <div class="fw-semibold mb-1 text-body">还没有可用的菜单</div>
                    <div class="small mb-3">创建第一个菜单后即可添加栏目、内容、单页或自定义链接。</div>
                    <?php if ($canEdit): ?>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" onclick="mlCreateMenu()">
                        <i class="fa fa-plus me-1"></i>创建第一个菜单
                    </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="mlCardWrap" class="<?php echo $active_tab === 'edit' ? 'd-none' : ''; ?>">
    <!-- 菜单列表 -->
    <div id="tabMenuList" class="<?php echo $active_tab === 'list' ? '' : 'd-none'; ?>">
        <div class="ml-card card">
            <div class="ml-card-head">
                <div class="d-flex align-items-center gap-2 fw-semibold" style="font-size:.93rem;">
                    <span class="ml-icon-box"><i class="fa fa-list-ul"></i></span>菜单列表
                    <span class="ml-count-pill"><?php echo $menusCount; ?></span>
                </div>
                <?php if ($canEdit): ?>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" onclick="mlCreateMenu()">
                    <i class="fa fa-plus me-1"></i>创建新菜单
                </button>
                <?php endif; ?>
            </div>
            <?php if ($menusCount === 0): ?>
                <div class="text-center text-muted py-5">
                    <i class="fa fa-list-ul fa-2x d-block mb-2 opacity-25"></i>
                    <div class="small">还没有菜单，点击右上角「创建新菜单」开始。</div>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle ml-table mb-0">
                        <thead>
                            <tr>
                                <th>菜单名称</th>
                                <th class="text-center" style="width:100px">项目数</th>
                                <th class="d-none d-md-table-cell">已分配位置</th>
                                <th class="text-end" style="width:110px">操作</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($menus as $m): $mid = (int) $m['id']; ?>
                            <tr class="<?php echo $currentMenuId === $mid ? 'is-current' : ''; ?>">
                                <td>
                                    <a href="javascript:;" class="ml-title-link" onclick="mlEditMenu(<?php echo $mid; ?>)" title="编辑该菜单"><?php echo e($m['title']); ?></a>
                                    <span class="ml-code ms-2">#<?php echo $mid; ?></span>
                                    <?php if ($currentMenuId === $mid): ?>
                                        <span class="ml-current-pill ms-1">当前编辑</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><span class="ml-count-pill"><?php echo (int) ($menu_item_counts[$mid] ?? 0); ?></span></td>
                                <td class="d-none d-md-table-cell">
                                    <?php if (!empty($menu_locations[$mid])): ?>
                                        <?php foreach ($menu_locations[$mid] as $locTitle): ?>
                                            <span class="ml-loc-pill"><?php echo e($locTitle); ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">未分配</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="ml-act-btn" onclick="mlEditMenu(<?php echo $mid; ?>)" title="编辑菜单项" aria-label="编辑菜单 <?php echo e($m['title']); ?>">
                                        <i class="fa fa-pen"></i>
                                    </button>
                                    <?php if ($canDelete): ?>
                                    <button type="button" class="ml-act-btn danger" onclick="mlDeleteMenu(<?php echo $mid; ?>)" title="删除菜单" aria-label="删除菜单 <?php echo e($m['title']); ?>">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <div class="ml-footer-note">菜单与位置相互独立：一个菜单可分配到某个位置展示；未分配的菜单可以继续编辑备用。</div>
        </div>
    </div>

    <!-- 管理位置 -->
    <div id="tabLocations" class="<?php echo $active_tab === 'locations' ? '' : 'd-none'; ?>">
        <div class="ml-card card">
            <div class="ml-card-head">
                <div class="d-flex align-items-center gap-2 fw-semibold" style="font-size:.93rem;">
                    <span class="ml-icon-box"><i class="fa fa-location-dot"></i></span>显示位置
                    <span class="ml-count-pill"><?php echo $locationsCount; ?></span>
                </div>
                <?php if ($canEdit): ?>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" onclick="mlAddOrEdit(0)">
                    <i class="fa fa-plus me-1"></i>添加位置
                </button>
                <?php endif; ?>
            </div>
            <div class="table-responsive" id="mlLocationsTable">
                <table class="table table-hover align-middle ml-table mb-0">
                    <thead>
                        <tr>
                            <th>名称</th>
                            <th>标识 (key)</th>
                            <th class="d-none d-md-table-cell">描述</th>
                            <th style="min-width:200px">分配的菜单</th>
                            <th class="text-end" style="width:105px">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($locations)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4 small">暂无菜单位置</td></tr>
                    <?php endif; ?>
                    <?php foreach ($locations as $loc): ?>
                        <tr>
                            <td class="small text-nowrap">
                                <span class="fw-semibold me-1"><?php echo e($loc['title']); ?></span>
                                <?php if (!empty($loc['is_system'])): ?>
                                    <span class="ml-tag-sys">内置</span>
                                <?php else: ?>
                                    <span class="ml-tag-custom">自定义</span>
                                <?php endif; ?>
                            </td>
                            <td><code class="ml-code"><?php echo e($loc['key']); ?></code></td>
                            <td class="text-muted small d-none d-md-table-cell"><?php echo e($loc['description'] !== '' && $loc['description'] !== null ? $loc['description'] : '—'); ?></td>
                            <td>
                                <select class="form-select form-select-sm ml-loc-select" style="max-width:240px"
                                        data-prev="<?php echo (int) ($loc['menu_id'] ?? 0); ?>"
                                        onfocus="this.setAttribute('data-prev', this.value)"
                                        onchange="mlAssign(<?php echo (int) $loc['id']; ?>, this)" <?php echo $canEdit ? '' : 'disabled'; ?>>
                                    <option value="0">— 未分配 —</option>
                                    <?php foreach ($menus as $m): ?>
                                        <option value="<?php echo (int) $m['id']; ?>" <?php echo (int) ($loc['menu_id'] ?? 0) === (int) $m['id'] ? 'selected' : ''; ?>>
                                            <?php echo e($m['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($canEdit): ?>
                                <button type="button" class="ml-act-btn" onclick="mlAddOrEdit(<?php echo (int) $loc['id']; ?>)" title="编辑位置" aria-label="编辑位置 <?php echo e($loc['title']); ?>">
                                    <i class="fa fa-pen"></i>
                                </button>
                                <?php endif; ?>
                                <?php if (empty($loc['is_system'])): ?>
                                    <?php if ($canDelete): ?>
                                    <button type="button" class="ml-act-btn danger" onclick="mlRemove(<?php echo (int) $loc['id']; ?>)" title="删除位置" aria-label="删除位置 <?php echo e($loc['title']); ?>">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button type="button" class="ml-act-btn" disabled title="系统内置位置不可删除" aria-label="系统内置位置不可删除">
                                        <i class="fa fa-lock"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="ml-footer-note">位置由主题声明；系统内置位置不可删除，但可随时改配其他菜单。切换分配后会自动刷新列表徽标。</div>
        </div>
    </div>
</div>

<?php echo $this->partial('menu_location._scripts'); ?>
