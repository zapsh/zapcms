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
.mi-item .mi-title { min-width: 140px; }
.mi-item.mi-drop-before { box-shadow: inset 0 3px 0 #0d6efd; }
.mi-item.mi-drop-after  { box-shadow: inset 0 -3px 0 #0d6efd; }
.mi-item.mi-drop-child  { box-shadow: inset 0 0 0 2px #198754; }

.mlm-panel { border: 1px solid var(--bs-border-color); border-radius: .375rem; overflow: hidden; }
.mlm-panel .accordion-item { border-color: var(--bs-border-color); }
.mlm-panel .accordion-button { font-weight: 600; font-size: .875rem; padding: .55rem .75rem; color: var(--bs-body-color); }
.mlm-panel .accordion-button:not(.collapsed) { background: var(--bs-body-bg); box-shadow: inset 0 -1px 0 var(--bs-border-color); }
.mlm-list { border: 1px solid var(--bs-border-color); border-radius: .375rem; }
.mlm-list .list-group-item { padding: .5rem .65rem; border-color: var(--bs-border-color); font-size: .85rem; background: var(--bs-body-bg); color: var(--bs-body-color); }
.mlm-list .form-check-input { width: 1em; height: 1em; flex-shrink: 0; }
.mi-item { background: var(--bs-body-bg); color: var(--bs-body-color); margin-bottom: .4rem; transition: background .15s, border-color .15s; }
.mi-type { font-weight: 500; border-radius: 999px; font-size: .7rem; padding: .18rem .5rem; }
.mi-type-catalog { background: rgba(13,110,253,.11); color: #0d6efd; }
.mi-type-node    { background: rgba(25,135,84,.12); color: #198754; }
.mi-type-custom  { background: rgba(255,193,7,.16); color: #b7791f; }

.ml-tabs-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem; margin-bottom: .9rem; }
.ml-tabs-pills { display: inline-flex; align-items: center; gap: .3rem; padding: .25rem; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: 999px; }
.ml-tab-pill {
    display: inline-flex; align-items: center; gap: .35rem;
    padding: .35rem .95rem; border: 0; border-radius: 999px;
    background: transparent; color: var(--bs-secondary-color);
    font-size: .82rem; font-weight: 500; transition: all .15s ease;
}
.ml-tab-pill:hover { color: #0d6efd; }
.ml-tab-pill.active { background: rgba(13, 110, 253, .11); color: #0d6efd; font-weight: 600; }

.ml-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .03); background: var(--bs-body-bg); overflow: hidden; }
.ml-card-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem; padding: .9rem 1.15rem .8rem; }
.ml-icon-box {
    width: 32px; height: 32px; border-radius: .55rem;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .86rem; color: #0d6efd; background: rgba(13, 110, 253, .1);
}
.ml-select-bar {
    display: flex; align-items: center; flex-wrap: wrap; gap: .55rem;
    padding: .75rem 1rem; margin-bottom: .85rem;
    background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .85rem;
}
.ml-select-bar .form-select { border-radius: .5rem; background-color: var(--bs-body-bg); color: var(--bs-body-color); }

.ml-table { --bs-table-bg: transparent; }
.ml-table > :not(caption) > * > * { padding: .72rem 1rem; border-color: var(--bs-border-color); }
.ml-table > tbody > tr:last-child > * { border-bottom: 0; }
.ml-table thead th { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .76rem; font-weight: 600; border-bottom: 1px solid var(--bs-border-color); }
.ml-table.table-hover > tbody > tr:hover > * { background-color: rgba(13, 110, 253, .028); }
.ml-code { font-family: var(--bs-font-monospace); font-size: .76rem; background: rgba(13,110,253,.07); color: #0d6efd; padding: .12rem .45rem; border-radius: .35rem; }
.ml-count-pill { background: rgba(108,117,125,.1); color: var(--bs-secondary-color); font-weight: 600; font-size: .74rem; padding: .15rem .5rem; border-radius: 999px; }
.ml-loc-pill { background: rgba(25,135,84,.1); color: #198754; font-size: .73rem; font-weight: 500; padding: .2rem .55rem; border-radius: 999px; display: inline-block; margin: 1px 3px 1px 0; }
.ml-act-btn {
    width: 30px; height: 30px; border-radius: .5rem; border: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg); color: var(--bs-secondary-color);
    display: inline-flex; align-items: center; justify-content: center; font-size: .78rem; transition: all .15s ease;
}
.ml-act-btn:hover { color: #0d6efd; border-color: rgba(13,110,253,.35); background: rgba(13,110,253,.06); }
.ml-act-btn.danger:hover { color: #dc3545; border-color: rgba(220,53,69,.3); background: rgba(220,53,69,.06); }
.ml-act-btn:disabled { opacity: .4; cursor: not-allowed; }
.ml-loc-select { border-radius: .5rem !important; background-color: var(--bs-body-bg) !important; color: var(--bs-body-color) !important; border-color: var(--bs-border-color) !important; font-size: .8rem !important; }
.ml-footer-note { padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color); font-size: .78rem; color: var(--bs-secondary-color); }
</style>

<div class="ml-tabs-bar">
    <div class="ml-tabs-pills" role="tablist">
        <button id="mlTabEdit" class="ml-tab-pill <?php echo $active_tab === 'edit' ? 'active' : ''; ?>" type="button" onclick="mlSwitchTab('edit')">
            <i class="fa fa-pen-nib"></i>编辑菜单
        </button>
        <button id="mlTabList" class="ml-tab-pill <?php echo $active_tab === 'list' ? 'active' : ''; ?>" type="button" onclick="mlSwitchTab('list')">
            <i class="fa fa-list-ul"></i>菜单列表
        </button>
        <button id="mlTabLoc" class="ml-tab-pill <?php echo $active_tab === 'locations' ? 'active' : ''; ?>" type="button" onclick="mlSwitchTab('locations')">
            <i class="fa fa-map-marker-alt"></i>管理位置
        </button>
    </div>
    <div class="small text-muted" style="font-size:.78rem;">
        前台通过 <code>catalog_menu('位置key')</code> 输出对应位置的菜单
    </div>
</div>

<!-- 编辑菜单 -->
<div id="tabEditMenu" class="<?php echo $active_tab === 'edit' ? '' : 'd-none'; ?>">
    <div class="ml-select-bar">
        <span class="small text-muted mb-0">当前编辑</span>
        <select id="mlMenuSelect" class="form-select form-select-sm" style="width:auto;min-width:210px" onchange="mlEditMenu(this.value)">
            <?php foreach ($menus as $m): ?>
                <option value="<?php echo (int) $m['id']; ?>" <?php echo (int) ($current_menu['id'] ?? 0) === (int) $m['id'] ? 'selected' : ''; ?>>
                    <?php echo e($m['title']); ?>（#<?php echo (int) $m['id']; ?>）
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" onclick="mlCreateMenu()">
            <i class="fa fa-plus me-1"></i>创建新菜单
        </button>
        <?php endif; ?>
        <span class="small text-muted ms-auto d-none d-md-inline">提示：修改菜单项字段后会自动保存</span>
    </div>
    <div id="menuEditor">
        <?php if (!empty($current_menu)): ?>
            <?php echo $this->partial('menu_location._builder', [
                'menu'     => $current_menu,
                'items'    => $items,
                'resolved' => $resolved,
            ]); ?>
        <?php else: ?>
            <div class="text-center text-muted py-5 ml-card card">
                <i class="fa fa-bars fa-2x d-block mb-3 opacity-25"></i>
                <div class="fw-semibold mb-1">还没有可用的菜单</div>
                <div class="small mb-3">创建第一个菜单后即可添加栏目、单页或自定义链接。</div>
                <?php if ($canEdit): ?>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" onclick="mlCreateMenu()">
                    <i class="fa fa-plus me-1"></i>创建第一个菜单
                </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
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
                                <th class="text-end" style="width:120px">操作</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($menus as $m): $mid = (int) $m['id']; ?>
                            <tr>
                                <td>
                                    <strong style="font-weight:600;font-size:.88rem;"><?php echo e($m['title']); ?></strong>
                                    <span class="ml-code ms-2">#<?php echo $mid; ?></span>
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
                                    <button type="button" class="ml-act-btn me-1" onclick="mlEditMenu(<?php echo $mid; ?>)" title="编辑菜单项">
                                        <i class="fa fa-pen"></i>
                                    </button>
                                    <?php if ($canDelete): ?>
                                    <button type="button" class="ml-act-btn danger" onclick="mlDeleteMenu(<?php echo $mid; ?>)" title="删除菜单">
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
                    <span class="ml-icon-box"><i class="fa fa-map-marker-alt"></i></span>显示位置
                    <span class="ml-count-pill"><?php echo count($locations); ?></span>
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
                            <th class="text-end" style="width:110px">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($locations)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4 small">暂无菜单位置</td></tr>
                    <?php endif; ?>
                    <?php foreach ($locations as $loc): ?>
                        <tr>
                            <td class="small fw-semibold"><?php echo e($loc['title']); ?></td>
                            <td><code class="ml-code"><?php echo e($loc['key']); ?></code></td>
                            <td class="text-muted small d-none d-md-table-cell"><?php echo e($loc['description'] ?? ''); ?></td>
                            <td>
                                <select class="form-select form-select-sm ml-loc-select" style="max-width:240px"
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
                                <button type="button" class="ml-act-btn me-1" onclick="mlAddOrEdit(<?php echo (int) $loc['id']; ?>)" title="编辑位置">
                                    <i class="fa fa-pen"></i>
                                </button>
                                <?php endif; ?>
                                <?php if (empty($loc['is_system'])): ?>
                                    <?php if ($canDelete): ?>
                                    <button type="button" class="ml-act-btn danger" onclick="mlRemove(<?php echo (int) $loc['id']; ?>)" title="删除位置">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button type="button" class="ml-act-btn" disabled title="系统内置位置不可删除">
                                        <i class="fa fa-lock"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="ml-footer-note">位置由主题声明；系统内置位置不可删除，但可随时改配其他菜单。</div>
        </div>
    </div>
</div>

<?php echo $this->partial('menu_location._scripts'); ?>
