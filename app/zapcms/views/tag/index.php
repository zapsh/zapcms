<?php

IS_AJAX !== true && $this->layout('layouts/common');

$tagBaseUrl = url_action('Tag');
$contentListUrl = url_action('Node');
$canAdd = !empty($can_add);
$canEdit = !empty($can_edit);
$canDelete = !empty($can_delete);
$filter = $filter ?? 'all';
$stats = $stats ?? ['all' => $total ?? 0, 'used' => 0, 'unused' => 0];
$limit = (int)($limit ?? 20);
$page = (int)($page ?? 1);
$pages = (int)($pages ?? 1);

$buildUrl = static function (array $override = []) use ($tagBaseUrl, $search, $filter, $limit, $page): string {
    $params = array_merge([
        'search'   => $search,
        'filter'   => $filter,
        'per_page' => $limit,
        'page'     => $page,
    ], $override);
    $clean = [];
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        if ($k === 'filter' && $v === 'all') {
            continue;
        }
        if ($k === 'per_page' && (int)$v === 20) {
            continue;
        }
        if ($k === 'page' && (int)$v === 1) {
            continue;
        }
        $clean[$k] = $v;
    }
    $qs = http_build_query($clean, '', '&', PHP_QUERY_RFC3986);
    return $tagBaseUrl . ($qs !== '' ? '?' . $qs : '');
};

$pageItems = [];
if ($pages <= 7) {
    for ($i = 1; $i <= $pages; $i++) {
        $pageItems[] = $i;
    }
} else {
    $pageItems[] = 1;
    if ($page > 4) {
        $pageItems[] = '…';
    }
    for ($i = max(2, $page - 1); $i <= min($pages - 1, $page + 1); $i++) {
        $pageItems[] = $i;
    }
    if ($page < $pages - 3) {
        $pageItems[] = '…';
    }
    $pageItems[] = $pages;
}
?>

<div class="card tag-card">
    <div class="tag-card-head">
        <div class="tag-head-main">
            <div class="tag-view-title">
                <span class="tag-view-icon"><i class="fa fa-tags"></i></span>
                <span>标签列表</span>
                <span class="tag-total-badge"><?php echo e($stats['all']); ?></span>
            </div>
            <div class="tag-head-tools">
                <form class="tag-search-form" onsubmit="event.preventDefault();loadTags();">
                    <div class="input-group tag-search-box">
                        <span class="input-group-text"><i class="fa fa-search"></i></span>
                        <input type="text" class="form-control" id="tagSearch"
                               placeholder="搜索名称或别名 (Slug)" value="<?php echo e($search); ?>">
                        <button type="submit" class="tag-search-submit">搜索</button>
                    </div>
                </form>
                <?php if ($search !== '' || $filter !== 'all'): ?>
                    <a href="<?php echo e($tagBaseUrl); ?>" class="btn btn-sm tag-reset-btn rounded-pill px-3">重置</a>
                <?php endif; ?>
                <?php if ($canAdd): ?>
                    <button type="button" class="btn btn-primary btn-sm tag-add-btn rounded-pill px-3" onclick="addOrEdit(0)">
                        <i class="fa fa-plus me-1"></i>添加标签
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <div class="tag-filter-bar">
            <div class="tag-filter-pills">
                <?php
                $pillItems = [
                    'all'    => ['全部', $stats['all']],
                    'used'   => ['使用中', $stats['used']],
                    'unused' => ['未使用', $stats['unused']],
                ];
                ?>
                <?php foreach ($pillItems as $key => $item): ?>
                    <a href="<?php echo e($buildUrl(['filter' => $key, 'page' => 1])); ?>"
                       class="tag-filter-pill<?php echo $filter === $key ? ' active' : ''; ?>">
                        <?php echo $item[0]; ?><span class="tag-pill-count"><?php echo e($item[1]); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($search !== ''): ?>
                <span class="tag-filter-hint">关键词「<?php echo e($search); ?>」共匹配 <?php echo e($total); ?> 个标签</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="tag-card-body">
        <div class="table-responsive">
            <table class="table tag-table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:86px">ID</th>
                        <th>标签名称</th>
                        <th>别名 (Slug)</th>
                        <th style="width:130px" class="text-center">使用次数</th>
                        <th style="width:130px" class="text-end">操作</th>
                    </tr>
                </thead>
                <tbody id="tagBody">
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="tag-empty-state">
                                    <div class="tag-empty-icon">
                                        <i class="fa <?php echo ($search !== '' || $filter !== 'all') ? 'fa-search' : 'fa-tags'; ?>"></i>
                                    </div>
                                    <div class="tag-empty-title">
                                        <?php echo ($search !== '' || $filter !== 'all') ? '未找到符合条件的标签' : '还没有任何标签'; ?>
                                    </div>
                                    <div class="tag-empty-desc">
                                        <?php if ($search !== '' || $filter !== 'all'): ?>
                                            试试调整关键词或切换上方筛选条件。
                                        <?php else: ?>
                                            为文章、产品添加标签，方便读者按主题浏览内容。
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($search !== '' || $filter !== 'all'): ?>
                                        <a href="<?php echo e($tagBaseUrl); ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">清除筛选条件</a>
                                    <?php elseif ($canAdd): ?>
                                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="addOrEdit(0)">
                                            <i class="fa fa-plus me-1"></i>添加第一个标签
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $tagId = (int)$row['id'];
                            $title = (string)$row['title'];
                            $usage = (int)$row['usage_count'];
                            $tagContentUrl = $contentListUrl . '?tag=' . rawurlencode($title);
                            ?>
                            <tr data-id="<?php echo $tagId; ?>">
                                <td><span class="tag-id">#<?php echo $tagId; ?></span></td>
                                <td>
                                    <?php if ($canEdit): ?>
                                        <button type="button" class="tag-chip tag-chip-btn" onclick="addOrEdit(<?php echo $tagId; ?>)" title="点击编辑标签">
                                            <i class="fa fa-tag"></i><span><?php echo e($title); ?></span>
                                        </button>
                                    <?php else: ?>
                                        <span class="tag-chip"><i class="fa fa-tag"></i><span><?php echo e($title); ?></span></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($row['slug'])): ?>
                                        <code class="tag-slug-code"><?php echo e($row['slug']); ?></code>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($usage > 0): ?>
                                        <a href="<?php echo e($tagContentUrl); ?>" class="tag-usage-badge has-usage" title="查看使用该标签的内容">
                                            <?php echo $usage; ?><i class="fa fa-arrow-right ms-1"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="tag-usage-badge is-zero" title="暂无内容使用该标签">0</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($canEdit || $canDelete): ?>
                                        <div class="tag-row-actions">
                                            <?php if ($canEdit): ?>
                                                <button type="button" class="btn tag-action-btn" title="编辑" onclick="addOrEdit(<?php echo $tagId; ?>)">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <button type="button" class="btn tag-action-btn tag-action-delete" title="删除" onclick="removeOne(<?php echo $tagId; ?>)">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="tag-footer">
        <div class="tag-footer-left">
            <span class="tag-summary">
                <?php if ($total > 0): ?>
                    显示第 <?php echo ($page - 1) * $limit + 1; ?>–<?php echo min($page * $limit, $total); ?> 个，共 <strong><?php echo e($total); ?></strong> 个标签
                <?php else: ?>
                    共 <strong>0</strong> 个标签
                <?php endif; ?>
            </span>
            <label class="tag-per-page-label">
                每页
                <select class="form-select form-select-sm tag-per-page" onchange="changePerPage(this.value)">
                    <?php foreach (($per_page_opts ?? [20, 50, 100]) as $opt): ?>
                        <option value="<?php echo (int)$opt; ?>"<?php echo (int)$opt === $limit ? ' selected' : ''; ?>><?php echo (int)$opt; ?></option>
                    <?php endforeach; ?>
                </select>
                条
            </label>
        </div>
        <?php if ($pages > 1): ?>
            <nav aria-label="标签分页" class="tag-pager">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item<?php echo $page <= 1 ? ' disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $page <= 1 ? '#' : e($buildUrl(['page' => $page - 1])); ?>" aria-label="上一页"><i class="fa fa-angle-left"></i></a>
                    </li>
                    <?php foreach ($pageItems as $item): ?>
                        <?php if ($item === '…'): ?>
                            <li class="page-item disabled"><span class="page-link tag-page-dots">…</span></li>
                        <?php else: ?>
                            <li class="page-item<?php echo $item === $page ? ' active' : ''; ?>">
                                <a class="page-link" href="<?php echo e($buildUrl(['page' => $item])); ?>"><?php echo $item; ?></a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <li class="page-item<?php echo $page >= $pages ? ' disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $page >= $pages ? '#' : e($buildUrl(['page' => $page + 1])); ?>" aria-label="下一页"><i class="fa fa-angle-right"></i></a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<script>
    var tagBaseUrl = <?php echo json_encode($tagBaseUrl); ?>;
    var tagState = {filter: <?php echo json_encode($filter); ?>, perPage: <?php echo $limit; ?>};
    var tagSaving = false;

    function tagPageUrl(extra) {
        var params = Object.assign({filter: tagState.filter, per_page: tagState.perPage, page: 1}, extra || {});
        var parts = [];
        Object.keys(params).forEach(function (k) {
            var v = params[k];
            if (v === '' || v === null || v === undefined) { return; }
            if (k === 'filter' && v === 'all') { return; }
            if (k === 'per_page' && Number(v) === 20) { return; }
            if (k === 'page' && Number(v) === 1) { return; }
            parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
        });
        return tagBaseUrl + (parts.length ? '?' + parts.join('&') : '');
    }

    function loadTags() {
        var kw = $('#tagSearch').val().trim();
        window.location.href = tagPageUrl({search: kw, page: 1});
    }

    function changePerPage(val) {
        window.location.href = tagPageUrl({per_page: parseInt(val, 10) || 20, page: 1});
    }

    function submitTagForm(m) {
        if (tagSaving) { return; }
        var form = $('#tagModal form')[0];
        if (!form) { return; }
        if (typeof form.reportValidity === 'function' && !form.reportValidity()) { return; }

        var $saveBtn = $('#tagModal .modal-footer button[data-index="2"]');
        tagSaving = true;
        $saveBtn.prop('disabled', true);
        $.ajax({
            url: <?php echo json_encode(url_action('Tag@save')); ?>,
            method: 'post',
            data: $('#tagModal form').serialize()
        }).done(function (res) {
            if (res && res.code === 0) {
                m.hide();
                ZapToast.alert(res.msg, {bgColor: bgSuccess});
                Zap.reload();
            } else {
                ZapToast.alert((res && res.msg) ? res.msg : '保存失败', {bgColor: bgDanger});
            }
        }).fail(function () {
            ZapToast.alert('网络异常，保存失败，请稍后重试', {bgColor: bgDanger});
        }).always(function () {
            tagSaving = false;
            $saveBtn.prop('disabled', false);
        });
    }

    function addOrEdit(id) {
        id = id || 0;
        var m = ZapModal.create({
            id: 'tagModal',
            title: id ? '编辑标签' : '添加标签',
            content: '<div class="text-center py-4 text-primary"><div class="spinner-border spinner-border-sm" role="status"></div></div>',
            backdrop: false,
            url: <?php echo json_encode(url_action('Tag@form')); ?> + '?id=' + id,
            dialog_class: 'modal-dialog-centered tag-modal-dialog',
            header_class: 'border-bottom-0 pt-4 pb-0 px-4 tag-modal-header',
            body_class: 'px-4 pt-3 pb-2',
            callback: function () {
                $('#tag_title').trigger('focus');
            },
            buttons: [
                {close: true, title: '取消', class: 'btn-outline-secondary rounded-pill px-3 me-2'},
                {title: '保存', class: 'btn-primary rounded-pill px-4'}
            ],
            btn2: function () {
                submitTagForm(m);
            }
        }, true);
        $(document).off('submit.tagModal').on('submit.tagModal', '#tagModal form', function (e) {
            e.preventDefault();
            submitTagForm(m);
        });
        m.show();
    }

    function removeOne(id) {
        var doRemove = function () {
            $.ajax({
                url: <?php echo json_encode(url_action('Tag@remove')); ?>,
                method: 'post',
                data: {tag_id: id}
            }).done(function (res) {
                ZapToast.alert(res.msg, {bgColor: res.code === 0 ? bgSuccess : bgDanger});
                if (res.code === 0) { Zap.reload(); }
            }).fail(function () {
                ZapToast.alert('网络异常，删除失败', {bgColor: bgDanger});
            });
        };
        if (typeof Swal === 'undefined') {
            if (window.confirm('确定删除该标签吗？关联内容将不再带有此标签，且不可恢复。')) { doRemove(); }
            return;
        }
        Swal.fire({
            title: '确认删除标签',
            text: '删除后关联内容将不再带有此标签，且不可恢复。',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d'
        }).then(function (result) {
            if (result.isConfirmed) { doRemove(); }
        });
    }
</script>

<style>
.app-main > .app-content-header { padding: 1rem 1rem .75rem !important; border-bottom: 0 !important; margin-bottom: 0 !important; background: transparent !important; }
.app-main > .app-content-header h1 { font-weight: 600; font-size: 1.12rem !important; color: var(--bs-emphasis-color); }
.app-main > .app-content-header .page-subtitle { font-size: .8rem; color: var(--bs-secondary-color); }
.app-main > .app-content-header .breadcrumb { font-size: .78rem; margin-bottom: 0; }
.app-main > .app-content-header .breadcrumb a { color: var(--bs-secondary-color); text-decoration: none; }
.app-main > .app-content-header .breadcrumb a:hover { color: #0d6efd; }
.app-main > .app-content-header .breadcrumb-item.active { color: var(--bs-secondary-color); }
#zContent { padding-top: 0 !important; padding-left: 1rem !important; padding-right: 1rem !important; }

.tag-card.card {
    border: 1px solid var(--bs-border-color) !important;
    border-top: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    overflow: hidden;
    background: var(--bs-body-bg);
}
.tag-card-head { padding: 1rem 1.15rem .8rem; }
.tag-head-main { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem 1rem; }
.tag-view-title { display: inline-flex; align-items: center; gap: .55rem; font-size: 1rem; font-weight: 600; color: var(--bs-emphasis-color); }
.tag-view-icon {
    width: 32px; height: 32px; border-radius: .55rem;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .88rem; color: #0d6efd; background: rgba(13, 110, 253, .1);
}
.tag-total-badge {
    padding: .15rem .55rem; border-radius: 999px; font-size: .75rem; font-weight: 600;
    background: rgba(13, 110, 253, .09); color: #0d6efd; line-height: 1.4;
}
.tag-head-tools { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; }
.tag-search-box { width: 268px; }
.tag-search-box .input-group-text {
    background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color);
    border-top-left-radius: 999px; border-bottom-left-radius: 999px; padding-left: .85rem; padding-right: .35rem;
    font-size: .8rem; border-right: 0;
}
.tag-search-box .form-control {
    background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-body-color);
    border-left: 0; border-right: 0; font-size: .8125rem; padding-left: .25rem; padding-right: .35rem;
}
.tag-search-box .form-control:focus { box-shadow: none; }
.tag-search-box:focus-within .input-group-text,
.tag-search-box:focus-within .form-control,
.tag-search-box:focus-within .tag-search-submit { border-color: #86b7fe; }
.tag-search-submit {
    background: var(--bs-body-bg); color: #0d6efd; border: 1px solid var(--bs-border-color);
    border-left: 0; border-top-right-radius: 999px; border-bottom-right-radius: 999px;
    padding: 0 .85rem; font-size: .78rem; font-weight: 500; white-space: nowrap; transition: background-color .15s ease;
}
.tag-search-submit:hover { background: rgba(13, 110, 253, .07); }
.tag-reset-btn {
    color: var(--bs-secondary-color); border: 1px solid var(--bs-border-color); background: var(--bs-body-bg);
}
.tag-reset-btn:hover { color: #0d6efd; border-color: rgba(13, 110, 253, .35); background: rgba(13, 110, 253, .04); }
.tag-add-btn { box-shadow: 0 2px 8px rgba(13, 110, 253, .2); font-weight: 500; }

.tag-filter-bar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem;
    margin-top: .9rem; padding-top: .75rem; border-top: 1px dashed var(--bs-border-color);
}
.tag-filter-pills { display: flex; align-items: center; gap: .3rem; flex-wrap: wrap; }
.tag-filter-pill {
    display: inline-flex; align-items: center; padding: .28rem .75rem;
    border: 1px solid transparent; border-radius: 999px;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    font-size: .8125rem; text-decoration: none; transition: background-color .15s ease, color .15s ease, border-color .15s ease;
}
.tag-filter-pill:hover { color: #0d6efd; background: rgba(13, 110, 253, .06); }
.tag-filter-pill.active { background: rgba(13, 110, 253, .1); border-color: rgba(13, 110, 253, .2); color: #0d6efd; font-weight: 600; }
.tag-pill-count {
    margin-left: .4rem; padding: .05rem .38rem; border-radius: 999px;
    font-size: .7rem; line-height: 1.3; background: rgba(108, 117, 125, .1); color: var(--bs-secondary-color);
}
.tag-filter-pill.active .tag-pill-count { background: #0d6efd; color: #fff; }
.tag-filter-hint { font-size: .78rem; color: var(--bs-secondary-color); }

.tag-table { --bs-table-bg: transparent; }
.tag-table > :not(caption) > * > * { padding: .78rem .9rem; border-color: var(--bs-border-color); }
.tag-table > tbody > tr:first-child > * { border-top: 0; }
.tag-table thead th {
    background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    font-size: .75rem; font-weight: 600; letter-spacing: .01em; border-bottom: 1px solid var(--bs-border-color);
}
.tag-table thead th:first-child, .tag-table tbody td:first-child { padding-left: 1.15rem; }
.tag-table thead th:last-child, .tag-table tbody td:last-child { padding-right: 1.15rem; }
.tag-table.table-hover > tbody > tr:hover > * { background-color: rgba(13, 110, 253, .028); }
.tag-id { font-family: var(--bs-font-monospace); font-size: .78rem; color: var(--bs-secondary-color); }

.tag-chip {
    display: inline-flex; align-items: center; gap: .4rem; max-width: 100%;
    padding: .28rem .75rem; border-radius: 999px; border: 1px solid rgba(13, 110, 253, .16);
    background: rgba(13, 110, 253, .07); color: #1d4ed8; font-size: .82rem; font-weight: 500; line-height: 1.35;
    transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
}
.tag-chip i { font-size: .72rem; opacity: .75; flex-shrink: 0; }
.tag-chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tag-chip-btn { cursor: pointer; font-family: inherit; }
.tag-chip-btn:hover { background: rgba(13, 110, 253, .14); border-color: rgba(13, 110, 253, .32); color: #1e40af; box-shadow: 0 2px 6px rgba(13, 110, 253, .1); }
.tag-chip:not(.tag-chip-btn) { color: var(--bs-emphasis-color); background: var(--bs-tertiary-bg); border-color: var(--bs-border-color); }

.tag-slug-code {
    display: inline-block; padding: .22rem .55rem; border-radius: .4rem;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color);
    font-family: var(--bs-font-monospace); font-size: .78rem; border: 1px solid var(--bs-border-color);
}

.tag-usage-badge {
    display: inline-flex; align-items: center; padding: .2rem .6rem; border-radius: 999px;
    font-size: .76rem; font-weight: 600; line-height: 1.35; text-decoration: none; font-variant-numeric: tabular-nums;
}
.tag-usage-badge .fa { font-size: .65rem; opacity: .7; transition: transform .15s ease; }
.tag-usage-badge.has-usage { background: rgba(25, 135, 84, .09); color: #198754; border: 1px solid rgba(25, 135, 84, .18); }
.tag-usage-badge.has-usage:hover { background: rgba(25, 135, 84, .16); color: #146c43; }
.tag-usage-badge.has-usage:hover .fa { transform: translateX(2px); opacity: 1; }
.tag-usage-badge.is-zero { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); border: 1px solid var(--bs-border-color); font-weight: 500; }

.tag-row-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: .2rem; }
.tag-row-actions .tag-action-btn {
    width: 30px; height: 30px; padding: 0; border-color: transparent; background: transparent;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: .45rem; color: var(--bs-secondary-color);
}
.tag-row-actions .tag-action-btn:hover { background: rgba(13, 110, 253, .09); color: #0d6efd; }
.tag-row-actions .tag-action-btn.tag-action-delete:hover { background: rgba(198, 69, 69, .1); color: #c64545; }
.tag-row-actions .fa { font-size: .85rem; }

.tag-empty-state { padding: 3.25rem 1rem; text-align: center; }
.tag-empty-icon {
    width: 60px; height: 60px; margin: 0 auto 1rem; border-radius: 50%;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
}
.tag-empty-title { font-size: .95rem; font-weight: 600; color: var(--bs-emphasis-color); margin-bottom: .35rem; }
.tag-empty-desc { color: var(--bs-secondary-color); font-size: .82rem; margin-bottom: 1rem; }

.tag-footer {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem 1rem;
    padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color); background: var(--bs-body-bg);
}
.tag-footer-left { display: flex; align-items: center; flex-wrap: wrap; gap: 1rem; }
.tag-summary { font-size: .8rem; color: var(--bs-secondary-color); }
.tag-summary strong { color: var(--bs-emphasis-color); font-weight: 600; }
.tag-per-page-label { display: inline-flex; align-items: center; gap: .35rem; margin: 0; font-size: .78rem; color: var(--bs-secondary-color); }
.tag-per-page { width: 68px; font-size: .78rem; }
.tag-pager .pagination { gap: 3px; }
.tag-pager .page-link {
    border-radius: .4rem !important; border-color: var(--bs-border-color);
    background: var(--bs-body-bg); color: var(--bs-body-color);
    min-width: 30px; text-align: center; padding: .28rem .55rem;
}
.tag-pager .page-item.active .page-link { background: #0d6efd; border-color: #0d6efd; color: #fff; }
.tag-pager .page-item.disabled .page-link { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); opacity: .65; }
.tag-pager .tag-page-dots { background: transparent !important; border-color: transparent !important; }

.tag-modal-dialog { max-width: 460px; }
.tag-modal-header .modal-title { font-size: 1rem; font-weight: 600; color: var(--bs-emphasis-color); }
.tag-modal-dialog .modal-content { border-radius: .85rem; border-color: var(--bs-border-color); overflow: hidden; }
.tag-modal-dialog .modal-footer { border-top: 1px solid var(--bs-border-color); padding-top: .85rem; padding-bottom: .85rem; }

#tagForm .tag-form-label { font-size: .84rem; font-weight: 500; color: var(--bs-emphasis-color); }
#tagForm .tag-form-label .tag-label-hint { font-weight: 400; font-size: .75rem; color: var(--bs-secondary-color); }
#tagForm .input-group-text {
    background: var(--bs-tertiary-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color); font-size: .8rem;
}
#tagForm .form-control {
    border-color: var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); font-size: .875rem;
}
#tagForm .form-control:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .12); }
#tagForm .form-text { font-size: .76rem; color: var(--bs-secondary-color); }

[data-bs-theme="dark"] .tag-chip { color: #8ab4f8; background: rgba(59, 130, 246, .16); border-color: rgba(59, 130, 246, .3); }
[data-bs-theme="dark"] .tag-chip-btn:hover { color: #bfdbfe; background: rgba(59, 130, 246, .24); }
[data-bs-theme="dark"] .tag-chip:not(.tag-chip-btn) { color: var(--bs-body-color); background: var(--bs-tertiary-bg); }
[data-bs-theme="dark"] .tag-filter-pill.active,
[data-bs-theme="dark"] .tag-search-submit { color: #6ea8fe; }
[data-bs-theme="dark"] .tag-usage-badge.has-usage { color: #6ee7a0; background: rgba(25, 135, 84, .2); border-color: rgba(25, 135, 84, .35); }

@media (max-width: 767.98px) {
    .tag-card-head { padding: .85rem .85rem .7rem; }
    .tag-head-tools, .tag-search-form, .tag-search-box { width: 100%; }
    .tag-head-tools { gap: .45rem; }
    .tag-search-box { flex: 1 1 100%; width: 100%; }
    .tag-head-tools .tag-reset-btn, .tag-head-tools .tag-add-btn { flex: 0 0 auto; }
    .tag-table > :not(caption) > * > * { padding: .6rem .55rem; }
    .tag-table thead th:first-child, .tag-table tbody td:first-child { padding-left: .85rem; }
    .tag-table thead th:last-child, .tag-table tbody td:last-child { padding-right: .85rem; }
    .tag-footer { justify-content: center; text-align: center; }
}
</style>
