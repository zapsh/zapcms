<?php
/**
 * WordPress 式菜单管理器（构建器片段）
 * 左栏：添加项（栏目目录树 / 内容 / 单页 / 自定义链接）；右栏：菜单结构（拖拽排序 / 拖成子菜单 / 改文案 / 删除）。
 * 可在「外观 > 菜单」整页内嵌，也可在抽屉中打开。
 *
 * @var array  $menu       菜单实体 ['id','title',...]
 * @var array  $items
 * @var array  $resolved   [menu_item_id => ['title','url','item_type',...]]
 * @var array  $locations  全部菜单位置（可选）
 * @var bool   $can_edit
 * @var bool   $can_delete
 */
use zap\facades\Url;

$canEdit   = $can_edit ?? true;
$canDelete = $can_delete ?? true;
$roAttr    = $canEdit ? '' : ' disabled';

$parentMap = [];
foreach ($items as $it) {
    $parentMap[(int) $it['id']] = (int) $it['parent_id'];
}

$menuId = (int) ($menu['id'] ?? 0);
$assignedLocs = [];
foreach (($locations ?? []) as $loc) {
    if ((int) ($loc['menu_id'] ?? 0) === $menuId) {
        $assignedLocs[] = $loc['title'];
    }
}

// 同域链接展示相对路径，减少长 URL 噪音；完整地址保留在 title 与 href
$httpHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
$fmtUrl = static function (string $url) use ($httpHost): string {
    if ($httpHost !== '') {
        foreach (['http://' . $httpHost, 'https://' . $httpHost] as $origin) {
            if (stripos($url, $origin) === 0) {
                $rel = substr($url, strlen($origin));
                return $rel === '' ? '/' : $rel;
            }
        }
    }
    return $url;
};
?>
<style>
.ml-builder-head {
    display: flex; align-items: center; flex-wrap: wrap; gap: .5rem;
    padding: .8rem 1rem; margin-bottom: 0;
    background: transparent; border: 0; border-bottom: 1px solid var(--bs-border-color); border-radius: 0;
}
.ml-builder-back {
    width: 30px; height: 30px; border-radius: 50% !important; padding: 0; border: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg); color: var(--bs-secondary-color);
    display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.ml-builder-back:hover { color: #0d6efd; border-color: rgba(13,110,253,.4); background: rgba(13,110,253,.05); }
.ml-builder-title-input { border-radius: .5rem !important; background: var(--bs-body-bg) !important; color: var(--bs-body-color) !important; height: 32px; }
.ml-builder-title-input:focus { border-color: rgba(13,110,253,.5) !important; box-shadow: 0 0 0 .2rem rgba(13,110,253,.12); }
.ml-builder-btn { height: 32px; display: inline-flex; align-items: center; }

.ml-auto-status { display: inline-flex; align-items: center; gap: .35rem; font-size: .75rem; color: var(--bs-secondary-color); white-space: nowrap; }
.ml-auto-status.is-saving { color: #0d6efd; }
.ml-auto-status.is-saved  { color: #198754; }
.ml-auto-status.is-error  { color: #dc3545; }

.ml-builder-panels .mlm-panel { border-radius: .8rem; border-color: var(--bs-border-color); background: var(--bs-body-bg); box-shadow: none; }
.ml-builder-panels .mlm-panel .accordion { --bs-accordion-bg: var(--bs-body-bg); --bs-accordion-color: var(--bs-body-color); --bs-accordion-border-color: var(--bs-border-color); --bs-accordion-active-bg: var(--bs-body-bg); --bs-accordion-active-color: var(--bs-body-color); --bs-accordion-btn-focus-box-shadow: none; }
.ml-builder-panels .mlm-panel .accordion-button { padding: .72rem .95rem !important; font-size: .85rem !important; font-weight: 600 !important; box-shadow: none !important; }
.ml-builder-panels .mlm-panel .accordion-button:not(.collapsed) { border-bottom: 1px solid var(--bs-border-color); color: var(--bs-body-color) !important; background: var(--bs-body-bg) !important; }
[data-bs-theme="dark"] .ml-builder-panels .mlm-panel .accordion-button::after { filter: invert(1) grayscale(1); }
.ml-builder-panels .mlm-panel .accordion-body { padding: .85rem .95rem 1rem !important; }
.mlm-head-ic {
    width: 26px; height: 26px; border-radius: .45rem; display: inline-flex; align-items: center; justify-content: center;
    font-size: .78rem; margin-right: .6rem; flex-shrink: 0;
}
.mlm-head-ic.c-blue   { background: rgba(13,110,253,.1); color: #0d6efd; }
.mlm-head-ic.c-green  { background: rgba(25,135,84,.11); color: #198754; }
.mlm-head-ic.c-amber  { background: rgba(217,119,6,.12); color: #b45309; }
.mlm-head-ic.c-slate  { background: rgba(108,117,125,.12); color: var(--bs-secondary-color); }

.mlm-search-group .form-control { height: 32px; border-radius: .5rem 0 0 .5rem !important; background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); font-size: .82rem; }
.mlm-search-group .form-control:focus { border-color: rgba(13,110,253,.45); box-shadow: none; z-index: 2; }
.mlm-search-btn {
    height: 32px; border: 1px solid rgba(13,110,253,.28) !important; border-left: 0 !important;
    border-radius: 0 .5rem .5rem 0 !important; background: rgba(13,110,253,.08) !important; color: #0d6efd !important;
    padding: 0 .8rem !important; font-size: .8rem;
}
.mlm-search-btn:hover { background: rgba(13,110,253,.16) !important; }
#mlmTreeBack { font-size: .78rem; }
#mlmTreeBack:not(.d-none) { display: inline-flex !important; align-items: center; }
.mlm-list { background: var(--bs-body-bg); border-radius: .55rem !important; }
.mlm-list .list-group { background: transparent; }
.mlm-list .list-group-item { background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); }
.mlm-list .list-group-item:hover { background: rgba(13,110,253,.045); }
.mlm-list .form-check-input:checked { background-color: #0d6efd; border-color: #0d6efd; }
.mlm-panel .form-control, .mlm-panel .form-select { border-radius: .5rem; background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); }
.mlm-panel .form-control { height: 32px; font-size: .82rem; }
.mlm-panel .form-select { height: 32px; font-size: .82rem; }
.mlm-add-btn { height: 32px; border-radius: .5rem; font-size: .8rem; }
.mlm-add-btn:disabled { opacity: .45; cursor: not-allowed; }
.mlm-empty-tip { font-size: .8rem; line-height: 1.5; }

.ml-structure-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .8rem; box-shadow: none; background: var(--bs-body-bg); overflow: hidden; }
.ml-structure-card .card-header { background: var(--bs-body-bg) !important; border-bottom: 1px solid var(--bs-border-color) !important; padding: .7rem 1rem !important; }
.ml-structure-card .card-header::before, .ml-structure-card .card-header::after { display: none !important; }
.ml-structure-card .card-body { padding: .8rem !important; }
.ml-expand-all {
    border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-secondary-color);
    font-size: .74rem; padding: .2rem .6rem; border-radius: 999px; transition: all .15s;
}
.ml-expand-all:hover { color: #0d6efd; border-color: rgba(13,110,253,.35); background: rgba(13,110,253,.05); }

.ml-structure-card .mi-item { border: 1px solid var(--bs-border-color) !important; border-radius: .6rem; padding: .3rem .65rem !important; background: var(--bs-body-bg); }
.ml-structure-card .mi-item:hover { border-color: rgba(13,110,253,.3) !important; }
.ml-structure-card .mi-item.is-open { border-color: rgba(13,110,253,.42) !important; background: rgba(13,110,253,.018); }
.mi-handle { color: var(--bs-secondary-color); opacity: .6; padding: .2rem .25rem; font-size: .8rem; flex-shrink: 0; }
.mi-handle:hover { opacity: 1; color: #0d6efd; }
.mi-bar-title { font-size: .86rem; font-weight: 600; color: var(--bs-body-color); }
.mi-depth-tag { display: inline-block; font-size: .68rem; font-style: normal; color: var(--bs-secondary-color); background: rgba(108,117,125,.1); padding: .08rem .42rem; border-radius: 999px; margin-left: .35rem; vertical-align: middle; }
.mi-badge-preview { display: inline-block; font-size: .65rem; font-weight: 600; color: #dc3545; background: rgba(220,53,69,.1); padding: .05rem .38rem; border-radius: 999px; margin-left: .35rem; vertical-align: middle; }
.mi-url { color: var(--bs-secondary-color); text-decoration: none; font-size: .75rem; opacity: .88; }
.mi-url:hover { color: #0d6efd; text-decoration: underline; opacity: 1; }
.mi-toggle {
    width: 28px; height: 28px; border: 0 !important; border-radius: .45rem; background: transparent !important;
    color: var(--bs-secondary-color) !important; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem;
}
.mi-toggle:hover { color: #0d6efd !important; background: rgba(13,110,253,.08) !important; }
.mi-meta-panel { border-top-color: var(--bs-border-color) !important; padding-bottom: .25rem; }
.mi-meta-panel .form-label { font-size: .76rem; color: var(--bs-secondary-color); font-weight: 500; margin-bottom: .25rem; }
.mi-meta-panel .form-control, .mi-meta-panel .form-select { border-radius: .5rem; background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); font-size: .8rem; height: 31px; }
.mi-meta-panel .form-control:focus, .mi-meta-panel .form-select:focus { border-color: rgba(13,110,253,.45); box-shadow: 0 0 0 .2rem rgba(13,110,253,.1); }
.mi-adv-box { border: 1px dashed var(--bs-border-color); border-radius: .55rem; padding: .5rem .65rem; background: rgba(108,117,125,.025); }
.mi-adv-box summary { cursor: pointer; font-size: .77rem; font-weight: 500; color: var(--bs-secondary-color); list-style: none; display: flex; align-items: center; gap: .4rem; user-select: none; }
.mi-adv-box summary::-webkit-details-marker { display: none; }
.mi-adv-box summary::before { content: '\f054'; font-family: 'Font Awesome 6 Free'; font-weight: 900; font-size: .6rem; transition: transform .15s; }
.mi-adv-box[open] summary::before { transform: rotate(90deg); }
.mi-adv-box[open] summary { color: var(--bs-body-color); margin-bottom: .6rem; }
.mi-rm-btn {
    border: 0; background: rgba(220,53,69,.08); color: #dc3545; font-size: .76rem; font-weight: 500;
    padding: .3rem .7rem; border-radius: .45rem;
}
.mi-rm-btn:hover { background: rgba(220,53,69,.16); color: #dc3545; }
.ml-empty-box { border: 1px dashed var(--bs-border-color) !important; border-radius: .65rem; background: transparent; }
.ml-empty-box i { color: #0d6efd; opacity: .45 !important; }

@media (max-width: 575.98px) {
    .ml-builder-head { padding: .7rem .75rem; }
    .ml-builder-title-input { width: 150px !important; flex: 1 1 120px; }
    .ml-structure-card .card-body { padding: .55rem !important; }
    .mi-type { display: none; }
}
</style>

<div class="ml-builder-head">
    <button type="button" class="btn ml-builder-back" onclick="mlBackToList()" title="返回菜单列表" aria-label="返回菜单列表">
        <i class="fa fa-arrow-left"></i>
    </button>
    <div class="d-flex align-items-center gap-2 flex-wrap flex-sm-nowrap" style="min-width:0;">
        <label for="mlMenuTitle" class="small text-muted mb-0 text-nowrap">菜单名称</label>
        <input id="mlMenuTitle" class="form-control form-control-sm ml-builder-title-input" style="width:200px;max-width:100%;"
               value="<?php echo e($menu['title'] ?? ''); ?>" <?php echo $roAttr; ?>>
        <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 ml-builder-btn text-nowrap" onclick="mlSaveMenuTitle(<?php echo $menuId; ?>)" title="保存菜单名称（菜单项修改会自动保存）">
            <i class="fa fa-check me-1"></i>保存名称
        </button>
        <?php endif; ?>
    </div>

    <div class="ms-auto d-flex align-items-center flex-wrap gap-2">
        <span class="small me-1" style="font-size:.78rem;">
            <?php if (!empty($assignedLocs)): ?>
                <?php foreach ($assignedLocs as $lt): ?>
                    <span class="ml-loc-pill mb-0"><?php echo e($lt); ?></span>
                <?php endforeach; ?>
            <?php else: ?>
                <span class="text-muted me-1">未分配位置</span>
                <a href="javascript:;" class="text-primary text-decoration-none" onclick="mlSwitchTab('locations')">去分配</a>
            <?php endif; ?>
        </span>
        <span id="mlAutoSaveStatus" class="ml-auto-status" aria-live="polite"><i class="fa fa-circle-check"></i><span>修改项会自动保存</span></span>
        <span class="ml-code">ID #<?php echo $menuId; ?></span>
        <?php if ($canDelete): ?>
        <button type="button" class="btn btn-sm ml-rm-btn" onclick="mlDeleteMenu(window.__mlMenuId)" title="删除该菜单及其全部菜单项">
            <i class="fa fa-trash me-1"></i>删除菜单
        </button>
        <?php endif; ?>
    </div>
    <script>window.__mlMenuId = <?php echo $menuId; ?>;</script>
</div>

<div class="ml-builder-panels p-3" style="padding-top:1rem !important;">
    <div class="row g-3">
        <!-- 左栏：添加菜单项 -->
        <div class="col-12 col-lg-4">
            <div class="accordion accordion-flush mlm-panel" id="mlmAccordion">
                <!-- 栏目（树形勾选 / 搜索 / ID） -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#mlmBoxCatalog">
                            <span class="mlm-head-ic c-blue"><i class="fa fa-folder-tree"></i></span>栏目
                        </button>
                    </h2>
                    <div id="mlmBoxCatalog" class="accordion-collapse collapse show" data-bs-parent="#mlmAccordion">
                        <div class="accordion-body">
                            <a href="javascript:;" class="small text-decoration-none mb-2 ml-tree-back text-primary d-none" id="mlmTreeBack" onclick="document.getElementById('mlmKw_catalog').value=''; mlmLoadCatalogTree();">
                                <i class="fa fa-angle-left me-1"></i>返回栏目树
                            </a>
                            <div class="input-group input-group-sm mlm-search-group mb-2">
                                <input type="text" id="mlmKw_catalog" class="form-control" placeholder="搜索栏目名称 / ID…"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault();mlmSearch('catalog');}">
                                <button class="btn mlm-search-btn" type="button" onclick="mlmSearch('catalog')" title="搜索栏目"><i class="fa fa-magnifying-glass"></i></button>
                            </div>
                            <div id="mlmRes_catalog" class="mlm-list mb-2" style="max-height:300px;overflow:auto;">
                                <div class="text-muted p-2 mlm-empty-tip">正在加载栏目…</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="form-check mb-0 text-nowrap">
                                    <input class="form-check-input" type="checkbox" id="mlmTreeAll" onchange="mlmToggleAll(this)">
                                    <label class="form-check-label small text-muted" for="mlmTreeAll">全选</label>
                                </div>
                                <button class="btn btn-primary ms-auto mlm-add-btn" type="button" data-mlm-default="添加至菜单" data-mlm-add-btn data-mlm-locked="<?php echo $canEdit ? '0' : '1'; ?>" onclick="mlmAddSelected(this)" disabled>
                                    <i class="fa fa-plus me-1"></i><span class="mlm-add-label">添加至菜单</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- 内容(node) -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mlmBoxNode">
                            <span class="mlm-head-ic c-green"><i class="fa fa-cube"></i></span>内容
                        </button>
                    </h2>
                    <div id="mlmBoxNode" class="accordion-collapse collapse" data-bs-parent="#mlmAccordion">
                        <div class="accordion-body">
                            <div class="input-group input-group-sm mlm-search-group mb-2">
                                <input type="text" id="mlmKw_node" class="form-control" placeholder="搜索内容标题 / ID…"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault();mlmSearch('node');}">
                                <button class="btn mlm-search-btn" type="button" onclick="mlmSearch('node')" title="搜索内容"><i class="fa fa-magnifying-glass"></i></button>
                            </div>
                            <div id="mlmRes_node" class="mlm-list mb-2" style="max-height:280px;overflow:auto;">
                                <div class="text-muted p-2 mlm-empty-tip">输入关键字或 ID 搜索，勾选后添加到菜单。</div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span class="small text-muted mlm-sel-cnt-text">已选 0 项</span>
                                <button class="btn btn-primary mlm-add-btn" type="button" data-mlm-default="添加选中" data-mlm-add-btn data-mlm-locked="<?php echo $canEdit ? '0' : '1'; ?>" onclick="mlmAddSelected(this)" disabled>
                                    <i class="fa fa-plus me-1"></i><span class="mlm-add-label">添加选中</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- 单页（node_type=page） -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mlmBoxPage">
                            <span class="mlm-head-ic c-amber"><i class="fa fa-file-lines"></i></span>单页
                        </button>
                    </h2>
                    <div id="mlmBoxPage" class="accordion-collapse collapse" data-bs-parent="#mlmAccordion">
                        <div class="accordion-body">
                            <div class="input-group input-group-sm mlm-search-group mb-2">
                                <input type="text" id="mlmKw_page" class="form-control" placeholder="搜索单页标题 / ID…"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault();mlmSearch('page');}">
                                <button class="btn mlm-search-btn" type="button" onclick="mlmSearch('page')" title="搜索单页"><i class="fa fa-magnifying-glass"></i></button>
                            </div>
                            <div id="mlmRes_page" class="mlm-list mb-2" style="max-height:280px;overflow:auto;">
                                <div class="text-muted p-2 mlm-empty-tip">正在加载单页…</div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span class="small text-muted mlm-sel-cnt-text">已选 0 项</span>
                                <button class="btn btn-primary mlm-add-btn" type="button" data-mlm-default="添加选中" data-mlm-add-btn data-mlm-locked="<?php echo $canEdit ? '0' : '1'; ?>" onclick="mlmAddSelected(this)" disabled>
                                    <i class="fa fa-plus me-1"></i><span class="mlm-add-label">添加选中</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- 自定义链接 -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mlmBoxLink">
                            <span class="mlm-head-ic c-slate"><i class="fa fa-link"></i></span>自定义链接
                        </button>
                    </h2>
                    <div id="mlmBoxLink" class="accordion-collapse collapse" data-bs-parent="#mlmAccordion">
                        <div class="accordion-body">
                            <label class="form-label small text-muted mb-1" for="mlmCustomUrl">链接地址</label>
                            <input type="text" id="mlmCustomUrl" class="form-control form-control-sm mb-2" placeholder="https://example.com 或 /path" <?php echo $roAttr; ?>>
                            <label class="form-label small text-muted mb-1" for="mlmCustomLabel">显示文案（可选）</label>
                            <input type="text" id="mlmCustomLabel" class="form-control form-control-sm mb-2" placeholder="留空则使用链接地址" <?php echo $roAttr; ?>>
                            <label class="form-label small text-muted mb-1" for="mlmLinkTarget">打开方式</label>
                            <select id="mlmLinkTarget" class="form-select form-select-sm mb-3" <?php echo $roAttr; ?>>
                                <option value="_self">当前窗口打开</option>
                                <option value="_blank">新标签页打开</option>
                            </select>
                            <button class="btn btn-primary w-100 mlm-add-btn" type="button" onclick="mlmAddCustom()" <?php echo $canEdit ? '' : 'disabled'; ?>>
                                <i class="fa fa-plus me-1"></i>添加链接
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 右栏：菜单结构 -->
        <div class="col-12 col-lg-8">
            <div class="card ml-structure-card">
                <div class="card-header d-flex align-items-center flex-wrap gap-2">
                    <h6 class="mb-0 fw-semibold" style="font-size:.9rem;"><i class="fa fa-bars me-2 text-primary"></i>菜单结构</h6>
                    <?php if (!empty($items)): ?>
                        <span class="ml-count-pill"><?php echo count($items); ?> 项</span>
                    <?php endif; ?>
                    <span class="ms-auto d-flex align-items-center gap-2">
                        <span class="small text-muted d-none d-xl-inline" style="font-size:.75rem;">拖动排序 / 向右缩进设为子菜单</span>
                        <?php if (!empty($items)): ?>
                            <button type="button" class="ml-expand-all" onclick="mlToggleAllItems(this)"><i class="fa fa-angles-down me-1"></i>全部展开</button>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="card-body">
            <?php if (empty($items)): ?>
                <div class="text-center text-muted py-5 ml-empty-box">
                    <i class="fa fa-diagram-project fa-2x d-block mb-2"></i>
                    <div class="fw-semibold text-body mb-1">该菜单还没有项目</div>
                    <div class="small">从左侧勾选栏目、内容或单页，或添加自定义链接开始搭建导航。</div>
                </div>
            <?php else: ?>
                <?php
                $typeLabels = ['catalog' => '栏目', 'node' => '内容', 'custom_link' => '自定义'];
                $typeClass  = ['catalog' => 'mi-type-catalog', 'node' => 'mi-type-node', 'custom_link' => 'mi-type-custom'];
                ?>
                <ul class="list-group mi-list list-unstyled" id="miList">
                    <?php foreach ($items as $it):
                        $res    = $resolved[(int) $it['id']] ?? [];
                        $dTitle = (string) ($res['title'] ?? '');
                        $dUrl   = (string) ($res['url'] ?? '');
                        $depth  = 0;
                        $pid    = (int) $it['parent_id'];
                        while ($pid > 0 && isset($parentMap[$pid]) && $depth < 20) {
                            $depth++;
                            $pid = $parentMap[$pid];
                        }
                        $indent     = $depth * 18;
                        $typeLabel  = $typeLabels[$it['item_type']] ?? ($it['item_type'] ?: '—');
                        $barTitle   = ($it['title'] ?? '') !== '' ? $it['title'] : ($dTitle !== '' ? $dTitle : '(未命名)');
                        $itemId     = (int) $it['id'];
                        $linkTarget = ($it['link_target'] ?? '') === '_blank' ? '_blank' : '_self';
                        $badgeTxt   = trim((string) ($it['badge'] ?? ''));
                        $advCount   = 0;
                        foreach (['icon', 'badge', 'image', 'css_class'] as $advKey) {
                            if (trim((string) ($it[$advKey] ?? '')) !== '') { $advCount++; }
                        }
                        if (!empty($it['column_break'])) { $advCount++; }
                        $canOpen = $dUrl !== '' && $dUrl !== '#';
                        ?>
                        <li class="list-group-item mi-item"
                            data-id="<?php echo e($itemId); ?>"
                            data-parent="<?php echo e($it['parent_id']); ?>"
                            data-sort="<?php echo (int) ($it['sort_order'] ?? 0); ?>"
                            data-orig-title="<?php echo e($dTitle); ?>"
                            style="margin-left:<?php echo $indent; ?>px">
                            <div class="mi-bar d-flex align-items-center gap-2 py-1">
                                <span class="mi-handle" title="拖拽排序 / 向右拖动设为子菜单"><i class="fa fa-grip-vertical"></i></span>
                                <div class="flex-grow-1 text-truncate" style="min-width:0">
                                    <div class="text-truncate">
                                        <strong class="mi-bar-title"><?php echo e($barTitle); ?></strong>
                                        <?php if ($depth > 0): ?>
                                            <span class="mi-depth-tag"><?php echo $depth === 1 ? '子项目' : '第 ' . ($depth + 1) . ' 级'; ?></span>
                                        <?php endif; ?>
                                        <?php if ($badgeTxt !== ''): ?>
                                            <span class="mi-badge-preview"><?php echo e($badgeTxt); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-truncate mt-1 d-flex align-items-center gap-1">
                                        <?php if ($linkTarget === '_blank'): ?>
                                            <i class="fa fa-arrow-up-right-from-square mi-target-icon text-muted" style="font-size:.65rem;" title="在新标签页打开"></i>
                                        <?php else: ?>
                                            <i class="fa fa-arrow-up-right-from-square mi-target-icon text-muted d-none" style="font-size:.65rem;" title="在新标签页打开"></i>
                                        <?php endif; ?>
                                        <?php if ($canOpen): ?>
                                            <a class="mi-url text-truncate" href="<?php echo e($dUrl); ?>" target="_blank" rel="noopener" title="<?php echo e($dUrl); ?>" onclick="event.stopPropagation()"><?php echo e($fmtUrl($dUrl)); ?></a>
                                        <?php else: ?>
                                            <span class="mi-url text-truncate" style="opacity:.55;"><?php echo e($dUrl !== '' ? $fmtUrl($dUrl) : ($it['item_type'] === 'custom_link' ? '—' : '目标不可用')); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="badge mi-type flex-shrink-0 <?php echo e($typeClass[$it['item_type']] ?? ''); ?>"><?php echo e($typeLabel); ?></span>
                                <button type="button" class="mi-toggle flex-shrink-0" title="展开编辑" aria-label="展开或收起菜单项设置">
                                    <i class="fa fa-chevron-down"></i>
                                </button>
                            </div>
                            <!-- 展开后的编辑面板（默认折叠） -->
                            <div class="mi-meta-panel d-none border-top pt-2 mt-1">
                                <div class="row g-2 align-items-end mb-2">
                                    <div class="col-12 col-sm-7">
                                        <label class="form-label" for="mi_title_<?php echo $itemId; ?>">导航标签 <span class="fw-normal opacity-75">（留空用原标题）</span></label>
                                        <input type="text" id="mi_title_<?php echo $itemId; ?>" class="form-control form-control-sm mi-title"
                                               value="<?php echo e($it['title'] ?? ''); ?>"
                                               placeholder="<?php echo e($dTitle); ?>"
                                               onchange="mlSaveTitle(<?php echo $itemId; ?>, this.value)"<?php echo $roAttr; ?>>
                                    </div>
                                    <div class="col-12 col-sm-5">
                                        <label class="form-label" for="mi_lt_<?php echo $itemId; ?>">打开方式</label>
                                        <select id="mi_lt_<?php echo $itemId; ?>" class="form-select form-select-sm mi-link-target"
                                                onchange="mlSaveMeta(<?php echo $itemId; ?>,'link_target',this.value)"<?php echo $roAttr; ?>>
                                            <option value="_self" <?php echo $linkTarget === '_self' ? 'selected' : ''; ?>>当前窗口打开</option>
                                            <option value="_blank" <?php echo $linkTarget === '_blank' ? 'selected' : ''; ?>>新标签页打开</option>
                                        </select>
                                    </div>
                                </div>

                                <details class="mi-adv-box mb-2">
                                    <summary>
                                        <span>高级选项（图标 / 徽标 / 图片 / 分栏）</span>
                                        <?php if ($advCount > 0): ?>
                                            <span class="ml-tag-sys ms-auto">已设置 <?php echo $advCount; ?></span>
                                        <?php endif; ?>
                                    </summary>
                                    <div class="row g-2">
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label" for="mi_ic_<?php echo $itemId; ?>">图标 class</label>
                                            <input type="text" id="mi_ic_<?php echo $itemId; ?>" class="form-control form-control-sm" placeholder="如 fa-solid fa-star"
                                                   value="<?php echo e($it['icon'] ?? ''); ?>"
                                                   onchange="mlSaveMeta(<?php echo $itemId; ?>,'icon',this.value)"<?php echo $roAttr; ?>>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label" for="mi_bd_<?php echo $itemId; ?>">徽标文字</label>
                                            <input type="text" id="mi_bd_<?php echo $itemId; ?>" class="form-control form-control-sm" placeholder="如 Hot"
                                                   value="<?php echo e($it['badge'] ?? ''); ?>"
                                                   onchange="mlSaveMeta(<?php echo $itemId; ?>,'badge',this.value)"<?php echo $roAttr; ?>>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label" for="mi_img_<?php echo $itemId; ?>">图片 URL</label>
                                            <input type="text" id="mi_img_<?php echo $itemId; ?>" class="form-control form-control-sm" placeholder="/uploads/menu/pic.png"
                                                   value="<?php echo e($it['image'] ?? ''); ?>"
                                                   onchange="mlSaveMeta(<?php echo $itemId; ?>,'image',this.value)"<?php echo $roAttr; ?>>
                                        </div>
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label" for="mi_cls_<?php echo $itemId; ?>">自定义 class</label>
                                            <input type="text" id="mi_cls_<?php echo $itemId; ?>" class="form-control form-control-sm" placeholder="自定义 CSS 类名"
                                                   value="<?php echo e($it['css_class'] ?? ''); ?>"
                                                   onchange="mlSaveMeta(<?php echo $itemId; ?>,'css_class',this.value)"<?php echo $roAttr; ?>>
                                        </div>
                                        <div class="col-12 form-check mt-2 ms-1">
                                            <input class="form-check-input" type="checkbox"
                                                   id="mi_cb_<?php echo $itemId; ?>"
                                                   <?php echo !empty($it['column_break']) ? 'checked' : ''; ?>
                                                   onchange="mlSaveMeta(<?php echo $itemId; ?>,'column_break',this.checked?1:0)"<?php echo $roAttr; ?>>
                                            <label class="form-check-label small text-muted" for="mi_cb_<?php echo $itemId; ?>">
                                                在此项之前开始新的一列（mega-menu 分栏）
                                            </label>
                                        </div>
                                    </div>
                                    <div class="small text-muted mt-2 mb-0" style="font-size:.72rem;">高级字段仅在主题支持 mega-menu 时生效。</div>
                                </details>

                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <?php if ($canDelete): ?>
                                    <button type="button" class="mi-rm-btn" onclick="mlRemoveItem(<?php echo $itemId; ?>)">
                                        <i class="fa fa-trash me-1"></i>移除该项
                                    </button>
                                    <?php endif; ?>
                                    <span class="small text-muted ms-auto" style="font-size:.72rem;"><i class="fa fa-wand-magic-sparkles me-1"></i>修改字段后自动保存</span>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
