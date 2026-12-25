<?php

use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$canAdd = !empty($can_add);
$canEdit = !empty($can_edit);
$canDelete = !empty($can_delete);
?>

<div class="card catalog-card">
    <div class="catalog-card-head">
        <div class="catalog-head-main">
            <div class="catalog-view-title">
                <span class="catalog-view-icon"><i class="fa fa-sitemap"></i></span>
                <span>栏目结构</span>
                <span class="catalog-count-pill"><?php echo e($catalog_count ?? 0); ?></span>
            </div>
            <div class="catalog-head-tools">
                <?php if ($canEdit): ?>
                    <button type="button" id="catSaveBtn" class="btn btn-outline-primary btn-sm cat-save-btn rounded-pill px-3" onclick="save()">
                        <i class="fa fa-save me-1"></i><span>保存</span><i class="cat-save-dot"></i>
                    </button>
                <?php endif; ?>
                <?php if ($canAdd): ?>
                    <button type="button" class="btn btn-primary btn-sm cat-add-btn rounded-pill px-3" onclick="addOrEdit(0,0)">
                        <i class="fa fa-plus me-1"></i>添加栏目
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="catalog-sub-bar">
            <span class="catalog-tree-tip">
                <i class="fa fa-info-circle me-1"></i>
                <?php echo $canEdit ? '点击箭头展开子栏目；名称与排序可直接修改后点「保存」，编辑图标可修改展示样式等详细设置' : '点击箭头展开子栏目，查看层级结构与模型'; ?>
            </span>
            <div class="catalog-tree-actions">
                <button type="button" class="cat-text-btn" id="expandAllBtn" onclick="expandAllCatalogs()">
                    <i class="fa fa-chevron-down me-1"></i>全部展开
                </button>
                <span class="cat-action-sep">|</span>
                <button type="button" class="cat-text-btn" id="collapseAllBtn" onclick="collapseAllCatalogs()">
                    <i class="fa fa-chevron-up me-1"></i>全部收起
                </button>
            </div>
        </div>
    </div>

    <div class="catalog-card-body">
        <form id="reqForm" method="post" onsubmit="return false;">
            <div class="table-responsive">
                <table class="table catalog-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" style="width:46px" class="text-center">
                                <input class="form-check-input cat-checkbox" type="checkbox" id="catCheckAll" onchange="checkAll(this)" title="全选当前已加载栏目" aria-label="全选">
                            </th>
                            <th scope="col" style="width:76px">排序</th>
                            <th scope="col" class="w-100">栏目名称</th>
                            <th scope="col" class="d-none d-md-table-cell" style="width:170px">别名 (Slug)</th>
                            <th scope="col" class="d-none d-lg-table-cell" style="width:100px">内容模型</th>
                            <th scope="col" style="width:156px" class="text-end">操作</th>
                        </tr>
                    </thead>
                    <tbody id="treeBody">
                        <tr id="treeLoading">
                            <td colspan="6" class="text-center py-5">
                                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                <div class="small text-muted">正在加载栏目…</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="catalog-card-footer">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if ($canDelete): ?>
                        <button type="button" id="batchDeleteBtn" class="btn btn-sm cat-batch-del-btn rounded-pill px-3" onclick="remove()" disabled>
                            <i class="fa fa-trash me-1"></i>删除所选
                        </button>
                    <?php endif; ?>
                    <span id="selectedCount" class="cat-selected-pill">已选 0 项</span>
                </div>
                <span class="catalog-footer-hint">删除父级栏目会同时删除其全部子栏目</span>
            </div>
        </form>
    </div>
</div>

<style>
.app-main > .app-content-header { padding: 1rem 1rem .75rem !important; border-bottom: 0 !important; margin-bottom: 0 !important; background: transparent !important; }
.app-main > .app-content-header h1 { font-weight: 600; font-size: 1.12rem !important; color: var(--bs-emphasis-color); }
.app-main > .app-content-header .page-subtitle { font-size: .8rem; color: var(--bs-secondary-color); }
.app-main > .app-content-header .breadcrumb { font-size: .78rem; margin-bottom: 0; }
.app-main > .app-content-header .breadcrumb a { color: var(--bs-secondary-color); text-decoration: none; }
.app-main > .app-content-header .breadcrumb a:hover { color: #0d6efd; }
.app-main > .app-content-header .breadcrumb-item.active { color: var(--bs-secondary-color); }
#zContent { padding-top: 0 !important; padding-left: 1rem !important; padding-right: 1rem !important; }

.catalog-card.card {
    border: 1px solid var(--bs-border-color) !important;
    border-top: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    overflow: hidden;
    background: var(--bs-body-bg);
}
.catalog-card-head { padding: 1rem 1.15rem .8rem; }
.catalog-head-main { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem 1rem; }
.catalog-view-title { display: inline-flex; align-items: center; gap: .55rem; font-size: 1rem; font-weight: 600; color: var(--bs-emphasis-color); }
.catalog-view-icon {
    width: 32px; height: 32px; border-radius: .55rem;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .88rem; color: #0d6efd; background: rgba(13, 110, 253, .1);
}
.catalog-count-pill {
    padding: .15rem .55rem; border-radius: 999px; font-size: .75rem; font-weight: 600;
    background: rgba(13, 110, 253, .09); color: #0d6efd; line-height: 1.4;
}
.catalog-head-tools { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; }
.cat-add-btn { box-shadow: 0 2px 8px rgba(13, 110, 253, .2); font-weight: 500; }
.cat-save-btn { position: relative; font-weight: 500; }
.cat-save-dot { display: none; width: 6px; height: 6px; border-radius: 50%; background: #fff; margin-left: .4rem; vertical-align: middle; }
.cat-save-btn.has-dirty { background: #0d6efd; border-color: #0d6efd; color: #fff; box-shadow: 0 2px 8px rgba(13, 110, 253, .2); }
.cat-save-btn.has-dirty .cat-save-dot { display: inline-block; }

.catalog-sub-bar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem 1rem;
    margin-top: .9rem; padding-top: .75rem; border-top: 1px dashed var(--bs-border-color);
}
.catalog-tree-tip { font-size: .78rem; color: var(--bs-secondary-color); }
.catalog-tree-tip .fa { color: #0d6efd; }
.catalog-tree-actions { display: inline-flex; align-items: center; gap: .35rem; }
.cat-text-btn {
    border: 0; background: transparent; padding: .15rem .45rem; border-radius: .35rem;
    color: var(--bs-secondary-color); font-size: .78rem; cursor: pointer; transition: color .15s ease, background-color .15s ease;
}
.cat-text-btn:hover:not(:disabled) { color: #0d6efd; background: rgba(13, 110, 253, .07); }
.cat-text-btn:disabled { opacity: .55; cursor: wait; }
.cat-action-sep { color: var(--bs-border-color); font-size: .75rem; }

.catalog-table { --bs-table-bg: transparent; }
.catalog-table > :not(caption) > * > * { padding: .65rem .6rem; border-color: var(--bs-border-color); }
.catalog-table > tbody > tr:first-child > * { border-top: 0; }
.catalog-table thead th {
    background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    font-size: .75rem; font-weight: 600; white-space: nowrap;
    border-bottom: 1px solid var(--bs-border-color);
}
.catalog-table thead th:first-child, .catalog-table tbody td:first-child { padding-left: 1rem; }
.catalog-table thead th:last-child, .catalog-table tbody td:last-child { padding-right: 1rem; }
.catalog-table.table-hover > tbody > tr:hover > * { background-color: rgba(13, 110, 253, .028); }
.cat-checkbox { margin: 0; cursor: pointer; }

.catalog-title { display: flex; align-items: center; flex-wrap: nowrap; min-width: 260px; }
.cat-guide { width: 22px; align-self: stretch; position: relative; flex-shrink: 0; }
.cat-guide::before {
    content: ''; position: absolute; left: 10px; top: -.65rem; bottom: -.65rem;
    width: 1px; background: var(--bs-border-color);
}
.cat-toggle {
    width: 24px; height: 24px; padding: 0; border: 0; border-radius: .4rem; background: transparent;
    color: var(--bs-secondary-color); display: inline-flex; align-items: center; justify-content: center;
    flex-shrink: 0; cursor: pointer; transition: background-color .15s ease, color .15s ease;
}
.cat-toggle:hover { background: rgba(13, 110, 253, .09); color: #0d6efd; }
.cat-chevron { font-size: .7rem; transition: transform .18s ease; }
.cat-toggle.is-open .cat-chevron { transform: rotate(90deg); }
.cat-toggle-spacer { width: 24px; flex-shrink: 0; }

.cat-folder { color: #f59e0b; font-size: .95rem; width: 22px; text-align: center; flex-shrink: 0; margin-right: .25rem; }
.cat-custom-icon { color: #0d6efd; width: 22px; text-align: center; flex-shrink: 0; margin-right: .25rem; font-size: .9rem; }

.catalog-table .cat-title-input {
    width: 236px; max-width: 100%; min-width: 90px; font-weight: 600; font-size: .875rem;
    color: var(--bs-emphasis-color); background: transparent;
    border: 1px solid transparent; border-radius: .4rem; padding: .28rem .5rem; box-shadow: none;
    transition: border-color .15s ease, background-color .15s ease;
}
.catalog-table .cat-title-input:hover { background: var(--bs-body-bg); border-color: var(--bs-border-color); }
.catalog-table .cat-title-input:focus {
    background: var(--bs-body-bg); border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .12);
}
.catalog-table .cat-title-input.is-dirty { background: rgba(13, 110, 253, .05); border-color: rgba(13, 110, 253, .45); }
.cat-title-text { font-weight: 600; font-size: .875rem; color: var(--bs-emphasis-color); }

.cat-sort-input {
    width: 56px; text-align: center; font-size: .8rem; font-variant-numeric: tabular-nums;
    background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color);
    padding: .25rem .3rem; border-radius: .4rem;
}
.cat-sort-input:focus { border-color: #86b7fe; box-shadow: none; }
.cat-sort-input.is-dirty { border-color: rgba(13, 110, 253, .45); background: rgba(13, 110, 253, .05); }
.cat-sort-text { font-size: .82rem; color: var(--bs-secondary-color); font-variant-numeric: tabular-nums; }

.cat-id-tag { font-family: var(--bs-font-monospace); font-size: .72rem; color: var(--bs-secondary-color); margin-left: .5rem; flex-shrink: 0; opacity: .8; }
.cat-slug-code {
    display: inline-block; max-width: 158px; overflow: hidden; text-overflow: ellipsis; vertical-align: middle; white-space: nowrap;
    padding: .2rem .5rem; border-radius: .4rem; font-size: .76rem;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); border: 1px solid var(--bs-border-color);
}
.cat-type-pill {
    display: inline-block; padding: .22rem .6rem; border-radius: 999px;
    font-size: .73rem; font-weight: 500; line-height: 1.3; white-space: nowrap;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
}
.cat-type-article { background: rgba(13, 110, 253, .09); color: #0d6efd; }
.cat-type-product { background: rgba(111, 66, 193, .1); color: #6f42c1; }
.cat-type-page { background: rgba(13, 148, 136, .1); color: #0d9488; }
.cat-type-faq { background: rgba(217, 119, 6, .11); color: #b45309; }
.cat-type-image { background: rgba(219, 39, 119, .1); color: #db2777; }
.cat-type-video { background: rgba(225, 29, 72, .1); color: #e11d48; }
.cat-type-download { background: rgba(25, 135, 84, .1); color: #198754; }

.catalog-row .cat-row-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: .15rem; }
.catalog-row .cat-action-btn {
    width: 28px; height: 28px; padding: 0; border-color: transparent; background: transparent;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: .45rem; color: var(--bs-secondary-color); text-decoration: none;
}
.catalog-row .cat-action-btn:hover { background: rgba(13, 110, 253, .09); color: #0d6efd; }
.catalog-row .cat-action-btn.cat-action-add:hover { background: rgba(25, 135, 84, .1); color: #198754; }
.catalog-row .cat-action-btn.cat-action-delete:hover { background: rgba(198, 69, 69, .1); color: #c64545; }
.catalog-row .cat-action-btn .fa { font-size: .82rem; }

.catalog-card-footer {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem 1rem;
    padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color); background: var(--bs-body-bg);
}
.cat-batch-del-btn {
    color: #c64545; border: 1px solid rgba(198, 69, 69, .3); background: var(--bs-body-bg); font-weight: 500;
}
.cat-batch-del-btn:hover:not(:disabled) { background: #c64545; border-color: #c64545; color: #fff; }
.cat-batch-del-btn:disabled { color: var(--bs-secondary-color); border-color: var(--bs-border-color); background: var(--bs-body-bg); opacity: .55; }
.cat-selected-pill {
    font-size: .78rem; color: var(--bs-secondary-color); padding: .15rem .6rem; border-radius: 999px;
}
.cat-selected-pill.has-selected { background: rgba(13, 110, 253, .09); color: #0d6efd; font-weight: 500; }
.catalog-footer-hint { font-size: .76rem; color: var(--bs-secondary-color); }

.cat-empty-state { padding: 3rem 1rem; text-align: center; }
.cat-empty-icon {
    width: 60px; height: 60px; margin: 0 auto 1rem; border-radius: 50%;
    background: var(--bs-tertiary-bg); color: #f59e0b;
    display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
}
.cat-empty-title { font-size: .95rem; font-weight: 600; color: var(--bs-emphasis-color); margin-bottom: .35rem; }
.cat-empty-desc { color: var(--bs-secondary-color); font-size: .82rem; margin-bottom: 1rem; }

.catalog-modal-dialog .modal-content { border-radius: .85rem; border-color: var(--bs-border-color); overflow: hidden; }
.catalog-modal-dialog .modal-header .modal-title { font-size: 1rem; font-weight: 600; color: var(--bs-emphasis-color); }
.catalog-modal-dialog .modal-footer { border-top: 1px solid var(--bs-border-color); padding-top: .85rem; padding-bottom: .85rem; }
#catalogForm .cat-form-label { font-size: .84rem; font-weight: 500; color: var(--bs-emphasis-color); }
#catalogForm .form-control, #catalogForm .form-select { border-color: var(--bs-border-color); font-size: .875rem; }
#catalogForm .form-control:focus, #catalogForm .form-select:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .12); }

@media (max-width: 767.98px) {
    .catalog-card-head { padding: .85rem .85rem .7rem; }
    .catalog-head-tools { width: 100%; }
    .catalog-table > :not(caption) > * > * { padding: .5rem .35rem; }
    .catalog-table .cat-title-input { width: 145px; font-size: .82rem; }
    .cat-guide { width: 12px; }
    .cat-guide::before { left: 5px; }
    .cat-sort-input { width: 44px; font-size: .75rem; }
    .catalog-footer-hint { display: none; }
}
</style>

<script>
    if (typeof escapeHtml !== 'function') {
        window.escapeHtml = function (str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };
    }

    var childrenUrl = <?php echo json_encode(Url::action('Catalog@children')); ?>;
    var nodeListUrl = <?php echo json_encode(Url::action('Node')); ?>;
    var catPerms = {canEdit: <?php echo $canEdit ? 'true' : 'false'; ?>, canAdd: <?php echo $canAdd ? 'true' : 'false'; ?>, canDelete: <?php echo $canDelete ? 'true' : 'false'; ?>};
    var catFormSaving = false;

    function checkAll(el) {
        $('.zap_catalog').prop('checked', $(el).prop('checked'));
        updateSelectedCount();
    }

    $(document).off('click.zapCatalogTree', '.tree-toggle')
        .on('click.zapCatalogTree', '.tree-toggle', function () {
            toggleBranch(parseInt($(this).data('id'), 10));
        });

    $(document).off('input.zapCatalogDirty', '#treeBody .cat-title-input, #treeBody .cat-sort-input')
        .on('input.zapCatalogDirty', '#treeBody .cat-title-input, #treeBody .cat-sort-input', function () {
            $(this).addClass('is-dirty');
            refreshDirtyState();
        });

    function refreshDirtyState() {
        var dirty = $('.cat-title-input.is-dirty, .cat-sort-input.is-dirty').length > 0;
        $('#catSaveBtn').toggleClass('has-dirty', dirty);
    }

    function setRowExpandedUI($row, expanded) {
        var $btn = $row.find('.tree-toggle').first();
        if ($btn.length) {
            $btn.toggleClass('is-open', expanded);
        }
        var $folder = $row.find('.cat-folder').first();
        if ($folder.length) {
            $folder.toggleClass('fa-folder', !expanded).toggleClass('fa-folder-open', expanded);
        }
    }

    function toggleBranch(id) {
        var $row = $('#treeBody .catalog-row[data-id="' + id + '"]').first();
        if (!$row.length || $row.data('loading')) return;
        var depth = parseInt($row.data('depth'), 10) || 0;
        var isOpen = $row.find('.tree-toggle.is-open').length > 0;
        if (isOpen) {
            setDescendantsVisible($row, depth, false);
            setRowExpandedUI($row, false);
        } else if ($row.data('loaded')) {
            setDescendantsVisible($row, depth, true);
            setRowExpandedUI($row, true);
        } else {
            loadChildren(id, $row);
        }
    }

    function setDescendantsVisible($row, depth, visible) {
        var $sib = $row.next();
        while ($sib.length && parseInt($sib.data('depth') || 0, 10) > depth) {
            $sib.toggle(visible);
            $sib = $sib.next();
        }
    }

    function removeDescendantRows($row) {
        var depth = parseInt($row.data('depth'), 10) || 0;
        var $next = $row.next();
        while ($next.length && parseInt($next.data('depth') || 0, 10) > depth) {
            var $rm = $next;
            $next = $next.next();
            $rm.remove();
        }
    }

    function loadChildren(pid, $afterRow) {
        var hasParent = !!($afterRow && $afterRow.length);
        if (hasParent) { $afterRow.data('loading', true); }

        return $.ajax({ url: childrenUrl, dataType: 'json', timeout: 15000, data: { parent_id: pid } }).done(function (res) {
            if (hasParent) { $afterRow.data('loading', false); }
            if (pid === 0) { $('#treeLoading').remove(); }
            if (res.code !== 0 || !res.nodes || !res.nodes.length) {
                if (pid === 0) {
                    $('#treeBody').html(
                        '<tr class="cat-empty-row"><td colspan="6">' +
                        '<div class="cat-empty-state">' +
                        '<div class="cat-empty-icon"><i class="fa fa-folder-open"></i></div>' +
                        '<div class="cat-empty-title">还没有任何栏目</div>' +
                        '<div class="cat-empty-desc">创建栏目对内容进行归类，方便前台导航与列表展示。</div>' +
                        (catPerms.canAdd ? '<button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="addOrEdit(0,0)"><i class="fa fa-plus me-1"></i>添加第一个栏目</button>' : '') +
                        '</div></td></tr>'
                    );
                }
                if (hasParent) {
                    $afterRow.data('loaded', true);
                }
                updateSelectedCount();
                return;
            }
            var baseDepth = hasParent ? (parseInt($afterRow.data('depth'), 10) || 0) + 1 : 0;

            if (hasParent) { removeDescendantRows($afterRow); }

            var existing = {};
            $('#treeBody .catalog-row').each(function () { existing[parseInt($(this).data('id'), 10)] = true; });

            var html = '';
            res.nodes.forEach(function (n) {
                if (existing[parseInt(n.id, 10)]) { return; }
                html += renderRow(n, baseDepth);
            });

            if (hasParent) {
                $afterRow.after(html);
                $afterRow.data('loaded', true);
                setRowExpandedUI($afterRow, true);
            } else if (html !== '') {
                $('#treeBody').append(html);
            }
            updateSelectedCount();
        }).fail(function () {
            if (hasParent) { $afterRow.data('loading', false); }
            if (pid === 0) {
                $('#treeLoading').remove();
                if (!$('#treeBody .catalog-row').length) {
                    $('#treeBody').html(
                        '<tr class="cat-error-row"><td colspan="6">' +
                        '<div class="cat-empty-state">' +
                        '<div class="cat-empty-icon"><i class="fa fa-exclamation-circle"></i></div>' +
                        '<div class="cat-empty-title">栏目加载失败</div>' +
                        '<div class="cat-empty-desc">请求超时或返回异常，请点击下方按钮重新加载。</div>' +
                        '<button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="retryCatalogLoad()"><i class="fa fa-refresh me-1"></i>重新加载</button>' +
                        '</div></td></tr>'
                    );
                }
            }
        });
    }

    function retryCatalogLoad() {
        $('#treeBody').html(
            '<tr id="treeLoading"><td colspan="6" class="text-center py-5">' +
            '<div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>' +
            '<div class="small text-muted">正在加载栏目…</div></td></tr>'
        );
        loadChildren(0, null);
    }

    function renderRow(node, depth) {
        var id = parseInt(node.id, 10);
        var toggle = node.has_children
            ? '<button type="button" class="cat-toggle tree-toggle" data-id="' + id + '" title="展开/收起子栏目" aria-label="展开或收起子栏目"><i class="fa fa-chevron-right cat-chevron"></i></button>'
            : '<span class="cat-toggle-spacer"></span>';
        var folder = node.icon
            ? '<i class="' + escapeHtml(node.icon) + ' cat-custom-icon"></i>'
            : '<i class="fa fa-folder cat-folder"></i>';

        var guides = '';
        for (var i = 0; i < depth; i++) { guides += '<span class="cat-guide"></span>'; }

        var titleField = catPerms.canEdit
            ? '<input type="text" name="catalog[' + id + '][title]" value="' + escapeHtml(node.title) + '" class="form-control form-control-sm cat-title-input" title="可直接修改栏目名称" aria-label="栏目名称">'
            : '<span class="cat-title-text">' + escapeHtml(node.title) + '</span>';
        var sortField = catPerms.canEdit
            ? '<input type="number" name="catalog[' + id + '][sort_order]" value="' + escapeHtml(node.sort_order) + '" class="form-control form-control-sm cat-sort-input" title="数值越小越靠前" aria-label="排序">'
            : '<span class="cat-sort-text">' + escapeHtml(node.sort_order) + '</span>';

        var slugHtml = node.slug
            ? '<code class="cat-slug-code" title="' + escapeHtml(node.slug) + '">' + escapeHtml(node.slug) + '</code>'
            : '<span class="text-muted small">—</span>';
        var safeType = String(node.node_type || '').replace(/[^a-z0-9_-]/gi, '').toLowerCase();

        var actions = '';
        if (catPerms.canEdit || catPerms.canAdd || catPerms.canDelete) {
            actions += '<div class="cat-row-actions">';
            actions += '<a href="' + nodeListUrl + '?cid=' + id + '" class="btn cat-action-btn" title="查看该栏目下的内容"><i class="fa fa-eye"></i></a>';
            if (catPerms.canAdd) {
                actions += '<button type="button" class="btn cat-action-btn cat-action-add" title="添加子栏目" onclick="addOrEdit(0,' + id + ')"><i class="fa fa-plus"></i></button>';
            }
            if (catPerms.canEdit) {
                actions += '<button type="button" class="btn cat-action-btn" title="编辑栏目设置" onclick="addOrEdit(' + id + ',0)"><i class="fa fa-edit"></i></button>';
            }
            if (catPerms.canDelete) {
                actions += '<button type="button" class="btn cat-action-btn cat-action-delete" title="删除栏目" onclick="removeOne(' + id + ')"><i class="fa fa-trash"></i></button>';
            }
            actions += '</div>';
        } else {
            actions = '<span class="text-muted small">—</span>';
        }

        return '<tr class="catalog-row" data-id="' + id + '" data-pid="' + (parseInt(node.pid, 10) || 0) + '" data-depth="' + depth + '">' +
            '<td class="text-center"><input name="catalog[' + id + '][id]" value="' + id + '" class="form-check-input zap_catalog cat-checkbox" type="checkbox" onchange="updateSelectedCount()" aria-label="选择栏目"></td>' +
            '<td>' + sortField + '</td>' +
            '<td class="title-cell"><div class="catalog-title">' + guides + toggle + folder + titleField + '<span class="cat-id-tag">#' + id + '</span></div></td>' +
            '<td class="d-none d-md-table-cell">' + slugHtml + '</td>' +
            '<td class="d-none d-lg-table-cell"><span class="cat-type-pill cat-type-' + safeType + '">' + escapeHtml(node.node_type_title || node.node_type || '通用') + '</span></td>' +
            '<td class="text-end">' + actions + '</td>' +
        '</tr>';
    }

    function expandAllCatalogs() {
        if (window.catExpandingAll) { return; }
        window.catExpandingAll = true;
        $('#expandAllBtn').prop('disabled', true);

        var queue = [];
        $('#treeBody .catalog-row[data-depth="0"]').each(function () { queue.push($(this)); });
        var visited = {};

        function enqueueDirectChildren($parentRow) {
            var depth = parseInt($parentRow.data('depth'), 10) || 0;
            var $sib = $parentRow.next();
            while ($sib.length && parseInt($sib.data('depth') || 0, 10) > depth) {
                if (parseInt($sib.data('depth'), 10) === depth + 1) {
                    queue.push($sib);
                }
                $sib = $sib.next();
            }
        }

        function next() {
            if (!window.catExpandingAll || queue.length === 0) {
                window.catExpandingAll = false;
                $('#expandAllBtn').prop('disabled', false);
                return;
            }
            var $row = queue.shift();
            var id = parseInt($row.data('id'), 10);
            if (visited[id] || !$row.find('.tree-toggle').length) { next(); return; }
            visited[id] = true;

            if ($row.data('loaded')) {
                setDescendantsVisible($row, parseInt($row.data('depth'), 10) || 0, true);
                setRowExpandedUI($row, true);
                enqueueDirectChildren($row);
                next();
            } else {
                loadChildren(id, $row).always(function () {
                    enqueueDirectChildren($row);
                    next();
                });
            }
        }
        next();
    }

    function collapseAllCatalogs() {
        window.catExpandingAll = false;
        $('#expandAllBtn').prop('disabled', false);
        $('#treeBody .catalog-row').each(function () {
            var $row = $(this);
            var depth = parseInt($row.data('depth'), 10) || 0;
            if (depth === 0) {
                setDescendantsVisible($row, 0, false);
                setRowExpandedUI($row, false);
            }
        });
        window.catExpandingAll = false;
    }

    $(function () {
        Zap.EnableToolTip();
        updateSelectedCount();
        loadChildren(0, null);
    });

    function save() {
        var $btn = $('#catSaveBtn');
        $btn.prop('disabled', true);
        $.ajax({
            url: <?php echo json_encode(Url::action('Catalog@save')); ?>,
            method: 'post',
            data: $('#reqForm').serialize()
        }).done(function (data) {
            ZapToast.alert(data.msg, {bgColor: data.code === 0 ? bgSuccess : bgDanger, position: Toast_Pos_Center});
            if (data.code === 0) {
                $('.cat-title-input.is-dirty, .cat-sort-input.is-dirty').removeClass('is-dirty');
                refreshDirtyState();
            }
        }).fail(function () {
            ZapToast.alert('网络异常，保存失败', {bgColor: bgDanger, position: Toast_Pos_Center});
        }).always(function () {
            $btn.prop('disabled', false);
        });
    }

    function confirmDelete(msg, callback) {
        if (typeof Swal === 'undefined') {
            if (window.confirm(msg)) { callback(); }
            return;
        }
        Swal.fire({
            title: '确认删除',
            text: msg,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d'
        }).then(function (result) {
            if (result.isConfirmed) { callback(); }
        });
    }

    function remove() {
        var checked = $('.zap_catalog:checked');
        if (checked.length === 0) {
            ZapToast.alert('请选择需要删除的栏目', {bgColor: bgWarning, position: Toast_Pos_Center});
            return;
        }
        confirmDelete('确定要删除选中的 ' + checked.length + ' 个栏目吗？其子栏目将一并删除，且不可恢复。', function () {
            $.ajax({
                url: <?php echo json_encode(Url::action('Catalog@remove')); ?>,
                method: 'post',
                data: checked.serialize()
            }).done(function (data) {
                ZapToast.alert(data.msg, {bgColor: data.code === 0 ? bgSuccess : bgDanger, position: Toast_Pos_Center});
                if (data.code === 0) { Zap.reload(); }
            });
        });
    }

    function removeOne(id) {
        confirmDelete('确定删除该栏目吗？其子栏目将一并删除，且不可恢复。', function () {
            var payload = {};
            payload['catalog[' + id + '][id]'] = id;
            $.ajax({
                url: <?php echo json_encode(Url::action('Catalog@remove')); ?>,
                method: 'post',
                data: payload
            }).done(function (data) {
                ZapToast.alert(data.msg, {bgColor: data.code === 0 ? bgSuccess : bgDanger, position: Toast_Pos_Center});
                if (data.code === 0) { Zap.reload(); }
            });
        });
    }

    function updateSelectedCount() {
        var n = $('.zap_catalog:checked').length;
        $('#selectedCount').text('已选 ' + n + ' 项').toggleClass('has-selected', n > 0);
        $('#batchDeleteBtn').prop('disabled', n === 0);
        $('#catCheckAll').prop('checked', $('.zap_catalog').length > 0 && $('.zap_catalog:not(:checked)').length === 0);
    }

    function submitCatalogForm(m) {
        if (catFormSaving) { return; }
        var formEl = $('#catalogModal form')[0] || $('#catalogForm')[0];
        if (formEl && typeof formEl.reportValidity === 'function' && !formEl.reportValidity()) { return; }

        catFormSaving = true;
        var $saveBtn = $('#catalogModal .modal-footer button[data-index="2"]');
        $saveBtn.prop('disabled', true);
        $.ajax({
            url: <?php echo json_encode(Url::action('Catalog@saveCatalog')); ?>,
            method: 'post',
            data: $('#catalogModal form').serialize()
        }).done(function (data) {
            ZapToast.alert(data.msg, {bgColor: data.code === 0 ? bgSuccess : bgDanger});
            if (data.code === 0) {
                m.hide();
                Zap.reload();
            }
        }).fail(function () {
            ZapToast.alert('网络异常，保存失败', {bgColor: bgDanger});
        }).always(function () {
            catFormSaving = false;
            $saveBtn.prop('disabled', false);
        });
    }

    function addOrEdit(cid, pid) {
        cid = cid || 0;
        pid = pid || 0;
        var m = ZapModal.create({
            id: 'catalogModal',
            title: cid ? '编辑栏目' : (pid ? '添加子栏目' : '添加栏目'),
            content: '<div class="text-center py-4 text-primary"><div class="spinner-border spinner-border-sm" role="status"></div></div>',
            backdrop: false,
            url: <?php echo json_encode(Url::action('Catalog@form')); ?> + '?modalId=catalogModal&pid=' + pid + '&cid=' + cid,
            dialog_class: 'modal-dialog-centered modal-lg modal-dialog-scrollable catalog-modal-dialog',
            header_class: 'border-bottom-0 pt-4 pb-0 px-4 tag-modal-header',
            body_class: 'px-4 pt-3 pb-2',
            buttons: [
                {close: true, title: '取消', class: 'btn-outline-secondary rounded-pill px-3 me-2'},
                {title: '保存', class: 'btn-primary rounded-pill px-4'}
            ],
            btn2: function () {
                submitCatalogForm(m);
            }
        }, true);
        $(document).off('submit.catModal').on('submit.catModal', '#catalogModal form', function (e) {
            e.preventDefault();
            submitCatalogForm(m);
        });
        m.show();
    }
</script>
