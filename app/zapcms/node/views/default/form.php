<?php
/**
 * 通用内容发布 / 编辑表单（node/default 控制器）
 * 新建支持切换内容模型与搜索多选分类联动；编辑固定当前模型。
 */

use zapcms\support\Asset;
use zapcms\services\NodeType;
use zap\DB;

Asset::library('summernote');
Asset::library('datetimepicker');
Asset::library('jqueryvalidation');
register_scripts(base_url('/assets/plugins/zapuploader.js'));

!IS_AJAX && $this->extend('layouts/common');

$this->view->page_title = !empty($sub_title) ? $sub_title : ($title ?? '发布内容');
$this->view->page_subtitle = $title ?? '';

$node = $node ?? new \zapcms\models\Node();
$nodeId = (int) ($node->id ?? 0);
$isEdit = $nodeId > 0;
$node_relations = is_array($node_relations ?? null) ? $node_relations : [];

// 内容模型选项（排除虚拟类型）
$types = [];
foreach ((array) DB::table('node_types')
    ->whereNotIn('type_name', NodeType::VIRTUAL_TYPES)
    ->orderBy('sort_order', 'ASC')->orderBy('type_id', 'DESC')
    ->fetchAll() as $t) {
    $types[] = ['name' => (string) $t['type_name'], 'title' => (string) $t['title']];
}
$typeTitleMap = [];
foreach ($types as $t) {
    $typeTitleMap[$t['name']] = $t['title'];
}

// 全量分类（DFS 树序扁平输出）
$allCatalogs = [];
$catalogRows = (array) DB::table('node')
    ->where('node_type', 'category')
    ->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')
    ->fetchAll();
$catalogChildren = [];
foreach ($catalogRows as $c) {
    $catalogChildren[(int) ($c['parent_id'] ?? 0)][] = $c;
}
$walkCatalogTree = static function (int $pid) use (&$walkCatalogTree, $catalogChildren, &$allCatalogs): void {
    foreach ($catalogChildren[$pid] ?? [] as $c) {
        $allCatalogs[] = [
            'id'    => (int) $c['id'],
            'title' => (string) $c['title'],
            'type'  => (string) ($c['mime_type'] ?? ''),
            'level' => (int) ($c['level'] ?? 1),
        ];
        $walkCatalogTree((int) $c['id']);
    }
};
$walkCatalogTree(0);
if (count($allCatalogs) < count($catalogRows)) {
    $seen = [];
    foreach ($allCatalogs as $c) { $seen[$c['id']] = true; }
    $orphans = array_values(array_filter($catalogRows, static fn ($c) => !isset($seen[(int) $c['id']])));
    usort($orphans, static fn ($a, $b) => strcmp((string) $a['path'], (string) $b['path']));
    foreach ($orphans as $c) {
        $allCatalogs[] = [
            'id'    => (int) $c['id'],
            'title' => (string) $c['title'],
            'type'  => (string) ($c['mime_type'] ?? ''),
            'level' => (int) ($c['level'] ?? 1),
        ];
    }
}
$catalogTypeMap = [];
foreach ($allCatalogs as $c) {
    $catalogTypeMap[$c['id']] = $c['type'];
}

$currentType = strtolower((string) ($node_type ?? ''));
$lockType = ($currentType !== '' && $currentType !== 'default') || $isEdit;
$formType = '';
$cid = (int) ($_GET['cid'] ?? 0);
if ($lockType && $currentType !== '' && $currentType !== 'default') {
    $formType = $currentType;
} elseif ($isEdit) {
    $formType = (string) ($node->node_type ?? '');
} elseif ($cid > 0 && isset($catalogTypeMap[$cid])) {
    $formType = $catalogTypeMap[$cid];
}
if ($formType === '' && $node_relations !== []) {
    $formType = (string) ($catalogTypeMap[(int) array_key_first($node_relations)] ?? '');
}
if ($formType === '' && $types !== []) {
    $formType = $types[0]['name'];
}

$metaGroups = NodeType::getFieldsGrouped((string) $formType);
ob_start();
foreach ($metaGroups as $gname => $gfields) {
    if ($gname !== '') {
        echo '<div class="mb-1 mt-2 text-muted small fw-semibold"><i class="fa fa-tags me-1"></i>' . e($gname) . '</div>';
    }
    $node_fields = $gfields;
    $meta_section_title = '自定义字段';
    $meta_show_header = false;
    include __DIR__ . '/../_meta_fields.php';
    unset($node_fields, $meta_section_title, $meta_show_header);
}
$metaFieldsHtml = trim(ob_get_clean());

$defaultNewTitle = '新建内容';
include __DIR__ . '/../_form_bootstrap.php';

// 初始预选分类 ID：仅保留有效分类项（排除标签关联 ID）
$validCatIds = array_column($allCatalogs, 'id');
$initialCpIds = [];
foreach ($node_relations as $relCid => $relVal) {
    $relCid = (int) $relCid;
    if (in_array($relCid, $validCatIds, true)) {
        $initialCpIds[] = $relCid;
    }
}
$previewActionLabel = '预览内容';
?>
<form id="zapForm" method="post">
    <input type="hidden" value="<?= e($node->id) ?>" name="node_id" id="node_id">
    <input type="hidden" id="node_author_id" name="node[author_id]" value="<?= (int)($node->author_id ?: \zapcms\services\Auth::user('id')) ?>">

    <div class="card zap-editor-card">
        <div class="card-header">
            <?php include __DIR__ . '/../_form_topbar.php'; ?>
        </div>
        <div class="card-body">
            <div class="zap-editor-layout">
                <div class="zap-editor-main">
                    <div id="tab1">
                        <?= $this->partial('_translations', ['translations' => $translations ?? [], 'node' => $node ?? null, 'mode' => 'main_tabs']) ?>
                        <div class="tab-content" id="zapMainLangContent">
                            <div class="tab-pane fade show active" id="zap-lang-default" role="tabpanel">
                                <div class="border rounded p-3 mb-4 bg-body-tertiary">
                                    <div class="row g-3 align-items-start">
                                        <div class="col-md-4">
                                            <label for="node_type_select" class="form-label fw-semibold">内容模型 <span class="text-danger">*</span></label>
                                            <?php if ($lockType): ?>
                                                <input type="hidden" id="node_type_select" name="node_type" value="<?= e($formType) ?>">
                                                <input type="text" class="form-control form-control-sm"
                                                       value="<?= e($typeTitleMap[$formType] ?? $formType) ?>" disabled>
                                                <div class="form-text small mt-1">当前模型已固定</div>
                                            <?php else: ?>
                                                <select class="form-select form-select-sm" id="node_type_select" name="node_type">
                                                    <?php foreach ($types as $t): ?>
                                                        <option value="<?= e($t['name']) ?>" <?= $t['name'] === $formType ? 'selected' : '' ?>><?= e($t['title']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="form-text small mt-1">选择分类也可自动匹配模型</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label class="form-label fw-semibold mb-0">所属分类 <span class="text-muted fw-normal small">（可多选，限同一模型）</span></label>
                                                <button type="button" class="btn btn-sm btn-outline-primary py-0" onclick="openQuickCreateCatalog()">
                                                    <i class="fa fa-plus me-1"></i>新建分类
                                                </button>
                                            </div>
                                            <div id="catalogPicker" class="position-relative">
                                                <div id="cpBox" class="form-control form-control-sm d-flex flex-wrap align-items-center gap-1 bg-body"
                                                     style="min-height:36px;cursor:text;">
                                                    <span id="cpChips" class="d-flex flex-wrap gap-1"></span>
                                                    <input type="text" id="cpSearch" autocomplete="off"
                                                           class="border-0 bg-transparent text-body flex-grow-1" style="outline:none;min-width:110px;"
                                                           placeholder="搜索并选择分类…" aria-label="搜索并选择分类">
                                                </div>
                                                <div id="cpDropdown" class="position-absolute border rounded shadow bg-body p-1"
                                                     style="top:calc(100% + 4px);left:0;right:0;z-index:1085;display:none;max-height:280px;overflow-y:auto;">
                                                    <div id="cpList"></div>
                                                    <div id="cpEmpty" class="text-muted small p-2 text-center" style="display:none;">无匹配的分类</div>
                                                </div>
                                                <div id="cpHidden"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="node_title" class="form-label fw-semibold">标题 <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control zap-title-input" name="node[title]" id="node_title"
                                           placeholder="请输入标题" required value="<?= e($node->title) ?>" autocomplete="off">
                                </div>
                                <div class="mb-3">
                                    <label for="node_slug" class="form-label fw-semibold">URL 别名 <span class="text-muted fw-normal small">(slug)</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text zap-slug-host" title="<?= e($siteRoot) ?>"><?= e($hostLabel) ?></span>
                                        <input type="text" class="form-control form-control-sm font-monospace" name="node[slug]"
                                               id="node_slug" placeholder="留空将根据标题自动生成" value="<?= e($node->slug) ?>" autocomplete="off">
                                        <button class="btn btn-outline-secondary btn-sm text-nowrap" type="button" onclick="generateSlug()"
                                                title="根据标题自动生成 URL 别名"><i class="fa fa-magic me-1"></i>生成</button>
                                    </div>
                                    <div id="slug_preview" class="zap-slug-preview">
                                        <i class="fa fa-link"></i>
                                        <a id="slugPreviewLink" href="<?= e($previewAbsUrl) ?>" target="_blank" rel="noopener"></a>
                                        <button type="button" class="zap-copy-slug" id="slugCopyBtn" title="复制链接" aria-label="复制链接">
                                            <i class="fa fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="node_excerpt" class="form-label fw-semibold">简介 / 摘要</label>
                                    <textarea class="form-control form-control-sm" name="node[excerpt]" id="node_excerpt" rows="2"
                                              placeholder="摘要 / 卖点，列表页展示"><?= e($node->excerpt) ?></textarea>
                                </div>
                                <div class="mb-1">
                                    <label for="node_content" class="form-label fw-semibold">正文内容</label>
                                    <textarea name="node[content]" id="node_content" class="form-control summernote"><?= e($node->content) ?></textarea>
                                </div>
                                <div id="zapEditorMeta" class="d-none">
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none"
                                                id="zapOutlineBtn" data-bs-toggle="dropdown" aria-expanded="false"
                                                title="正文大纲"><i class="fa fa-list me-1"></i>大纲</button>
                                        <ul class="dropdown-menu dropdown-menu-end zap-outline-menu" id="zapOutlineMenu">
                                            <li><span class="dropdown-item-text text-muted small">暂无标题（用 H2/H3 生成）</span></li>
                                        </ul>
                                    </div>
                                    <span class="text-muted small text-nowrap" id="zapContentCount">0 字</span>
                                </div>
                            </div>
                            <?= $this->partial('_translations', ['translations' => $translations ?? [], 'node' => $node ?? null, 'mode' => 'main_panes']) ?>
                        </div>
                    </div>
                </div>

                <aside class="zap-editor-side">
                    <?php
                    $openSideCard('zapSidePublish', 'fa-sliders', '发布设置', true);
                    $showIsTop = true;
                    include __DIR__ . '/../_form_field_attr.php';
                    echo '<hr class="my-3">';
                    include __DIR__ . '/../_form_field_tags.php';
                    $closeSideCard();

                    $openSideCard('zapSideDefaultMeta', 'fa-list-alt', '自定义字段', true);
                    ?>
                    <div id="metaFieldsPane"><?= $metaFieldsHtml !== '' ? $metaFieldsHtml : '<div class="text-muted small text-center py-2">当前模型暂无自定义字段</div>' ?></div>
                    <?php
                    $closeSideCard();

                    $openSideCard('zapSideImage', 'fa-image', '封面图片', true);
                    $mainImageLabel = '内容主图';
                    $galleryEnabled = false;
                    $mainImageHint = '主图将显示在列表封面与详情页';
                    include __DIR__ . '/../_form_field_images.php';
                    $closeSideCard();

                    $openSideCard('zapSideSeo', 'fa-search', 'SEO 设置', false);
                    include __DIR__ . '/../_form_field_seo.php';
                    $closeSideCard();
                    ?>
                </aside>
            </div>
        </div>
        <?php include __DIR__ . '/../_form_footer.php'; ?>
    </div>
</form>

<style>
#catalogPicker .cp-item { border: 0; background: transparent; width: 100%; text-align: left; padding: .3rem .5rem; font-size: .82rem; border-radius: .3rem; color: var(--bs-body-color); display: flex; align-items: center; gap: .3rem; }
#catalogPicker .cp-item:hover { background: rgba(13, 110, 253, .07); }
#catalogPicker .cp-item.cp-active { background: rgba(13, 110, 253, .12); color: var(--bs-primary); }
#catalogPicker .cp-item.cp-disabled { opacity: .5; }
#cpChips .cp-chip { display: inline-flex; align-items: center; gap: .3rem; padding: .14rem .5rem; font-size: .74rem; border-radius: .3rem; background: rgba(13, 110, 253, .1); color: var(--bs-primary); }
#cpChips .cp-chip button { border: 0; background: transparent; color: inherit; padding: 0; line-height: 1; }
.zap-editor-side #metaFieldsPane .form-label { font-size: .77rem; }
.zap-editor-side #metaFieldsPane .form-control-sm, .zap-editor-side #metaFieldsPane .form-select-sm { font-size: .8rem; }
</style>

<?php include __DIR__ . '/../_form_styles.php'; ?>
<?php $formJsConfig = ['hasMetaPicker' => false, 'titleMsg' => '请填写标题']; include __DIR__ . '/../_form_scripts.php'; ?>

<script>
// ============ 内容模型 + 分类联动 ============
var cpMetaUrl = <?= json_encode(url_action('Node@metaFields')) ?>;
var cpData = <?= json_encode($allCatalogs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
var cpTypeTitles = <?= json_encode($typeTitleMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
var cpSelectedIds = <?= json_encode($initialCpIds, JSON_HEX_TAG) ?>;
var cpType = <?= json_encode($formType) ?>;
var quickCatalogNodeType = <?= json_encode($formType) ?>;
var cpSelected = {};

function cpEsc(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
function cpById(id) {
    for (var i = 0; i < cpData.length; i++) { if (cpData[i].id === id) return cpData[i]; }
    return null;
}
function cpLockedType() {
    for (var k in cpSelected) { if (Object.prototype.hasOwnProperty.call(cpSelected, k)) return cpSelected[k].type; }
    return '';
}
function cpToggle(id) {
    id = parseInt(id, 10);
    var c = cpById(id);
    if (!c) return;
    if (!cpSelected[id]) {
        var locked = cpLockedType();
        if (locked !== '' && c.type !== locked) {
            ZapToast.error('只能选择「' + (cpTypeTitles[locked] || locked) + '」模型的分类，请先移除其它模型的分类');
            return;
        }
        cpSelected[id] = c;
        if (cpType !== c.type) {
            cpType = c.type;
            $('#node_type_select').val(c.type);
            quickCatalogNodeType = c.type;
            reloadMetaFields(c.type);
        }
    } else {
        delete cpSelected[id];
    }
    cpRenderChips(); cpRenderList(); cpSyncHidden();
    if (typeof markDirty === 'function') markDirty();
}
function cpRenderChips() {
    var html = '';
    Object.keys(cpSelected).forEach(function (id) {
        html += '<span class="cp-chip">' + cpEsc(cpSelected[id].title)
             + '<button type="button" onclick="cpToggle(' + id + ')" aria-label="移除分类">×</button></span>';
    });
    $('#cpChips').html(html);
}
function cpRenderList() {
    var q = String($('#cpSearch').val() || '').trim().toLowerCase();
    var locked = cpLockedType();
    var hasAny = false, html = '';
    cpData.forEach(function (c) {
        if (q && c.title.toLowerCase().indexOf(q) === -1) return;
        hasAny = true;
        var active = !!cpSelected[c.id];
        var disabled = locked !== '' && c.type !== locked;
        var pad = (Math.max(1, c.level) - 1) * 1.15 + 0.5;
        html += '<button type="button" class="cp-item' + (active ? ' cp-active' : '') + (disabled ? ' cp-disabled' : '') + '"'
             + ' style="padding-left:' + pad + 'em;" onclick="cpToggle(' + c.id + ')"'
             + (disabled ? ' title="属于「' + cpEsc(cpTypeTitles[c.type] || c.type) + '」模型，不可混选"' : '') + '>'
             + '<i class="fa ' + (active ? 'fa-check-square' : 'fa-square-o') + '" style="width:14px;"></i>'
             + '<span class="flex-grow-1 text-truncate">' + cpEsc(c.title) + '</span>'
             + (locked === '' ? '<span class="badge text-bg-light border fw-normal ms-1" style="font-size:.65rem;">' + cpEsc(cpTypeTitles[c.type] || c.type) + '</span>' : '')
             + '</button>';
    });
    $('#cpList').html(html);
    $('#cpEmpty').toggle(!hasAny);
}
function cpSyncHidden() {
    var html = '';
    Object.keys(cpSelected).forEach(function (id) {
        html += '<input type="hidden" name="catalog[' + id + ']" value="' + parseInt(cpSelected[id].level, 10) + '">';
    });
    $('#cpHidden').html(html);
}
function cpOpen() { $('#cpDropdown').show(); cpRenderList(); }
function cpClose() { $('#cpDropdown').hide(); }

function reloadMetaFields(type) {
    $.getJSON(cpMetaUrl, { type: type }, function (res) {
        if (!res || res.code !== 0 || !res.html || $.trim(res.html) === '') {
            $('#metaFieldsPane').html('<div class="text-muted small text-center py-2">当前模型暂无自定义字段</div>');
            return;
        }
        $('#metaFieldsPane').html(res.html);
        $('#metaFieldsPane .datetimepicker').each(function () {
            $(this).datetimepicker({ format: $(this).data('format') || 'Y-m-d H:i:s' });
            $(this).data('zapDtInit', 1);
        });
    }).fail(function () {
        ZapToast.error('自定义字段加载失败，请稍后重试');
    });
}

function openQuickCreateCatalog() {
    var opts = '<option value="0">- 无（顶级分类） -</option>';
    cpData.forEach(function (c) {
        if (c.type !== quickCatalogNodeType) return;
        var prefix = new Array(Math.max(0, c.level - 1) + 1).join('— ');
        opts += '<option value="' + c.id + '">' + prefix + cpEsc(c.title) + '</option>';
    });
    var modal = ZapModal.create({
        id: 'quickCatalogModal',
        title: '快速新建分类',
        dialog_class: 'modal-dialog-centered modal-sm',
        body_class: 'p-3',
        content:
            '<div class="mb-2"><label class="form-label small mb-1">名称 <span class="text-danger">*</span></label>' +
            '<input type="text" id="quickCatalogTitle" class="form-control form-control-sm" placeholder="输入分类名称"></div>' +
            '<div class="mb-0"><label class="form-label small mb-1">上级分类</label>' +
            '<select id="quickCatalogPid" class="form-select form-select-sm">' + opts + '</select></div>',
        buttons: [
            { title: '取消', close: true, class: 'btn-outline-secondary' },
            { title: '创建', class: 'btn-primary', close: false }
        ],
        btn2: function () { submitQuickCreateCatalog(modal); }
    }, true);
    modal.show();
    setTimeout(function () { $('#quickCatalogTitle').trigger('focus'); }, 300);
}

function submitQuickCreateCatalog(modal) {
    var title = String($('#quickCatalogTitle').val() || '').trim();
    if (!title) { ZapToast.error('请填写分类名称'); return; }
    var pid = parseInt($('#quickCatalogPid').val(), 10) || 0;
    var l = Zap.loading('正在创建...');
    $.ajax({
        url: <?= json_encode(url_action('Catalog@quickCreate')) ?>,
        method: 'post',
        data: { title: title, pid: pid, node_type: quickCatalogNodeType },
        dataType: 'json'
    }).done(function (res) {
        if (res && res.code === 0) {
            ZapToast.success(res.msg || '分类创建成功');
            modal.hide();
            var nc = res.catalog || {};
            if (nc.id) {
                var item = { id: parseInt(nc.id, 10), title: nc.title || title, type: quickCatalogNodeType, level: parseInt(nc.level, 10) || 1 };
                cpData.push(item);
                if (!cpLockedType() || cpLockedType() === item.type) { cpSelected[item.id] = item; }
                cpRenderChips(); cpRenderList(); cpSyncHidden();
                if (typeof markDirty === 'function') markDirty();
            }
        } else {
            ZapToast.error((res && res.msg) || '创建失败');
        }
    }).fail(function (xhr) {
        ZapToast.error('创建失败：' + xhr.status);
    }).always(function () { l.dispose(); });
}

$(function () {
    cpSelectedIds.forEach(function (id) { var c = cpById(id); if (c) cpSelected[id] = c; });
    cpRenderChips(); cpRenderList(); cpSyncHidden();

    $('#cpBox').off('click.zapCp').on('click.zapCp', function () { $('#cpSearch').trigger('focus'); });
    $('#cpSearch').off('focus.zapCp input.zapCp keydown.zapCp')
        .on('focus.zapCp', cpOpen)
        .on('input.zapCp', cpRenderList)
        .on('keydown.zapCp', function (e) { if (e.key === 'Escape') cpClose(); });
    $(document).off('click.zapCp').on('click.zapCp', function (e) {
        if (!$(e.target).closest('#catalogPicker').length) cpClose();
    });
    $('#node_type_select').off('change.zapCp').on('change.zapCp', function () {
        var t = this.value;
        if (t === cpType) return;
        cpType = t;
        quickCatalogNodeType = t;
        Object.keys(cpSelected).forEach(function (id) { if (cpSelected[id].type !== t) delete cpSelected[id]; });
        cpRenderChips(); cpRenderList(); cpSyncHidden();
        reloadMetaFields(t);
        if (typeof markDirty === 'function') markDirty();
    });
});
</script>

<?php
\zapcms\services\Editor::instance()->create('.summernote', [
    'image_upload' => 'zapSendFile',
    'upload_url' => url_action('Upload@image'),
    'on_change' => 'function(){ if(typeof updateContentCount === "function"){ updateContentCount(); } if(typeof zapMarkContentDirty === "function"){ zapMarkContentDirty(); } }'
]);
