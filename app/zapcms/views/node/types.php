<?php

use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$typesBaseUrl = Url::action('Node@types');
$canAdd = !empty($can_add);
$canEdit = !empty($can_edit);
$canDelete = !empty($can_delete);
$status = (string)($status ?? '');
$search = (string)($search ?? '');
$statusCounts = $statusCounts ?? ['all' => count($data ?? []), '1' => 0, '0' => 0];
$nodeCounts = $nodeCounts ?? [];

$buildUrl = static function (array $override = []) use ($typesBaseUrl, $search, $status): string {
    $params = array_merge(['search' => $search, 'status' => $status], $override);
    $clean = [];
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        $clean[$k] = $v;
    }
    $qs = http_build_query($clean, '', '&', PHP_QUERY_RFC3986);
    return $typesBaseUrl . ($qs !== '' ? '?' . $qs : '');
};

$typeIconMap = [
    'article'  => ['icon' => 'fa-newspaper',       'color' => '#0d6efd', 'bg' => 'rgba(13,110,253,.1)'],
    'product'  => ['icon' => 'fa-bag-shopping',    'color' => '#6f42c1', 'bg' => 'rgba(111,66,193,.1)'],
    'page'     => ['icon' => 'fa-file-lines',      'color' => '#0d9488', 'bg' => 'rgba(13,148,136,.1)'],
    'faq'      => ['icon' => 'fa-circle-question', 'color' => '#d97706', 'bg' => 'rgba(217,119,6,.11)'],
    'image'    => ['icon' => 'fa-images',          'color' => '#db2777', 'bg' => 'rgba(219,39,119,.1)'],
    'video'    => ['icon' => 'fa-video',           'color' => '#e11d48', 'bg' => 'rgba(225,29,72,.1)'],
    'download' => ['icon' => 'fa-cloud-arrow-down','color' => '#198754', 'bg' => 'rgba(25,135,84,.1)'],
];
?>

<div class="card types-card">
    <div class="types-card-head">
        <div class="types-head-main">
            <div class="types-view-title">
                <span class="types-view-icon"><i class="fa fa-cubes"></i></span>
                <span>模型列表</span>
                <span class="types-count-pill" data-status-count="all"><?php echo e($statusCounts['all']); ?></span>
            </div>
            <div class="types-head-tools">
                <form class="types-search-form" method="get" action="<?= e($typesBaseUrl) ?>">
                    <?php if ($status !== ''): ?>
                        <input type="hidden" name="status" value="<?= e($status) ?>">
                    <?php endif; ?>
                    <div class="input-group types-search-box">
                        <span class="input-group-text"><i class="fa fa-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="搜索标识或名称"
                               value="<?= e($search) ?>">
                        <button type="submit" class="types-search-submit">搜索</button>
                    </div>
                </form>
                <?php if ($search !== '' || $status !== ''): ?>
                    <a href="<?= e($typesBaseUrl) ?>" class="btn btn-outline-secondary btn-sm types-ghost-btn rounded-pill px-3">重置</a>
                <?php endif; ?>
                <a href="<?= Url::action('Node/typesConfig') ?>" class="btn btn-outline-primary btn-sm types-outline-btn rounded-pill px-3">
                    <i class="fa fa-sliders-h me-1"></i>显示设置
                </a>
                <?php if ($canAdd): ?>
                    <a href="<?= Url::action('Node/typesForm') ?>" class="btn btn-primary btn-sm types-add-btn rounded-pill px-3">
                        <i class="fa fa-plus me-1"></i>添加模型
                    </a>
                <?php endif; ?>
                <a href="<?= Url::action('Node') ?>" class="btn btn-outline-secondary btn-sm types-ghost-btn rounded-pill px-3" title="返回内容管理列表">
                    <i class="fa fa-arrow-left me-1"></i>内容管理
                </a>
            </div>
        </div>
        <div class="types-filter-bar">
            <div class="types-filter-pills">
                <?php
                $pillItems = [
                    ''  => ['全部', $statusCounts['all'], 'all'],
                    '1' => ['启用', $statusCounts['1'], '1'],
                    '0' => ['禁用', $statusCounts['0'], '0'],
                ];
                ?>
                <?php foreach ($pillItems as $key => $item): ?>
                    <a href="<?= e($buildUrl(['status' => $key])) ?>"
                       class="types-filter-pill<?= $status === $key ? ' active' : '' ?>">
                        <?= $item[0] ?><span class="types-pill-count" data-status-count="<?= $item[2] ?>"><?= e($item[1]) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <span class="types-filter-hint"><i class="fa fa-info-circle me-1"></i>点击状态胶囊可快速启用或禁用模型</span>
        </div>
    </div>

    <?php if (empty($data)): ?>
        <div class="types-empty-state">
            <div class="types-empty-icon"><i class="fa <?= ($search !== '' || $status !== '') ? 'fa-search' : 'fa-cubes' ?>"></i></div>
            <div class="types-empty-title"><?= ($search !== '' || $status !== '') ? '未找到匹配的内容模型' : '暂无内容模型数据' ?></div>
            <div class="types-empty-desc">
                <?= ($search !== '' || $status !== '') ? '试试更换关键词或切换上方状态筛选。' : '创建自定义内容模型，并为其配置专属字段。' ?>
            </div>
            <?php if ($search !== '' || $status !== ''): ?>
                <a href="<?= e($typesBaseUrl) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">清除筛选条件</a>
            <?php elseif ($canAdd): ?>
                <a href="<?= Url::action('Node/typesForm') ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                    <i class="fa fa-plus me-1"></i>添加模型
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table types-table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:72px">ID</th>
                        <th>模型名称</th>
                        <th>类型标识</th>
                        <th class="text-center" style="width:120px">自定义字段</th>
                        <th class="text-center" style="width:80px">排序</th>
                        <th class="text-center" style="width:112px">状态</th>
                        <th class="text-end" style="width:116px">操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($data as $row): ?>
                    <?php
                    $typeId = (int)$row['type_id'];
                    $typeName = (string)$row['type_name'];
                    $iconMeta = $typeIconMap[$typeName] ?? ['icon' => 'fa-cube', 'color' => '#5b6b7f', 'bg' => 'rgba(91,107,127,.1)'];
                    $isOn = (int)$row['status'] === 1;
                    $handler = trim((string)($row['node_type'] ?? ''));
                    $fieldsNum = (int)($fieldCount[$typeId] ?? 0);
                    $contentNum = (int)($nodeCounts[$typeId] ?? 0);
                    ?>
                    <tr data-type-id="<?= $typeId ?>">
                        <td><span class="types-id">#<?= $typeId ?></span></td>
                        <td>
                            <div class="types-model-cell">
                                <span class="types-model-icon" style="color:<?= $iconMeta['color'] ?>;background:<?= $iconMeta['bg'] ?>">
                                    <i class="fa <?= $iconMeta['icon'] ?>"></i>
                                </span>
                                <div class="types-model-info">
                                    <div class="types-model-title"><?= e($row['title']) ?></div>
                                    <div class="types-model-desc">
                                        <?php if (!empty($row['description'])): ?>
                                            <span class="types-desc-text"><?= e(mb_strlen($row['description']) > 34 ? mb_substr($row['description'], 0, 34) . '…' : $row['description']) ?></span>
                                        <?php else: ?>
                                            <span class="types-desc-text">暂无描述</span>
                                        <?php endif; ?>
                                        <span class="types-desc-dot">·</span>
                                        <span class="types-desc-count"><?= $contentNum ?> 条内容</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <code class="types-code"><?= e($typeName) ?></code>
                            <?php if ($handler !== ''): ?>
                                <div class="types-handler text-truncate" title="<?= e($handler) ?>"><?= e($handler) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?= Url::action('Node/typesForm', ['id' => $typeId]) ?>#fields"
                               class="types-field-pill<?= $fieldsNum > 0 ? ' has-fields' : '' ?>" title="配置该模型的自定义字段">
                                <?= $fieldsNum > 0 ? $fieldsNum . ' 项字段' : '未配置' ?>
                            </a>
                        </td>
                        <td class="text-center"><span class="types-sort"><?= (int)$row['sort_order'] ?></span></td>
                        <td class="text-center">
                            <?php if ($canEdit): ?>
                                <button type="button"
                                        class="types-status-btn <?= $isOn ? 'is-on' : 'is-off' ?>"
                                        data-id="<?= $typeId ?>" data-status="<?= $isOn ? 0 : 1 ?>"
                                        title="点击<?= $isOn ? '禁用' : '启用' ?>该模型">
                                    <span class="types-status-dot"></span>
                                    <span class="types-status-text"><?= $isOn ? '已启用' : '已禁用' ?></span>
                                </button>
                            <?php else: ?>
                                <span class="types-status-static <?= $isOn ? 'text-success' : 'text-muted' ?>"><?= $isOn ? '已启用' : '已禁用' ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($canEdit || $canDelete): ?>
                                <div class="types-row-actions">
                                    <?php if ($canEdit): ?>
                                        <a href="<?= Url::action('Node/typesForm', ['id' => $typeId]) ?>"
                                           class="btn types-action-btn" title="编辑模型与字段">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <button type="button" class="btn types-action-btn types-delete-btn"
                                                data-id="<?= $typeId ?>" data-title="<?= e($row['title']) ?>" title="删除模型">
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
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="types-card-footer">
        <span class="types-summary">共 <strong><?= e($statusCounts['all']) ?></strong> 个模型</span>
        <span class="types-footer-hint">已被内容或栏目使用的模型不可删除，需先迁移关联数据</span>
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

.types-card.card {
    border: 1px solid var(--bs-border-color) !important;
    border-top: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    overflow: hidden;
    background: var(--bs-body-bg);
}
.types-card-head { padding: 1rem 1.15rem .8rem; }
.types-head-main { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem 1rem; }
.types-view-title { display: inline-flex; align-items: center; gap: .55rem; font-size: 1rem; font-weight: 600; color: var(--bs-emphasis-color); }
.types-view-icon {
    width: 32px; height: 32px; border-radius: .55rem;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .88rem; color: #0d6efd; background: rgba(13, 110, 253, .1);
}
.types-count-pill {
    padding: .15rem .55rem; border-radius: 999px; font-size: .75rem; font-weight: 600;
    background: rgba(13, 110, 253, .09); color: #0d6efd; line-height: 1.4;
}
.types-head-tools { display: flex; align-items: center; flex-wrap: wrap; gap: .45rem; }
.types-search-box { width: 236px; }
.types-search-box .input-group-text {
    background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color);
    border-top-left-radius: 999px; border-bottom-left-radius: 999px; padding-left: .85rem; padding-right: .35rem;
    font-size: .8rem; border-right: 0;
}
.types-search-box .form-control {
    background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-body-color);
    border-left: 0; border-right: 0; font-size: .8125rem; padding-left: .25rem; padding-right: .35rem;
}
.types-search-box .form-control:focus { box-shadow: none; }
.types-search-box:focus-within .input-group-text,
.types-search-box:focus-within .form-control,
.types-search-box:focus-within .types-search-submit { border-color: #86b7fe; }
.types-search-submit {
    background: var(--bs-body-bg); color: #0d6efd; border: 1px solid var(--bs-border-color);
    border-left: 0; border-top-right-radius: 999px; border-bottom-right-radius: 999px;
    padding: 0 .8rem; font-size: .78rem; font-weight: 500; white-space: nowrap; transition: background-color .15s ease;
}
.types-search-submit:hover { background: rgba(13, 110, 253, .07); }
.types-ghost-btn { border-color: var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-secondary-color); }
.types-ghost-btn:hover { color: #0d6efd; border-color: rgba(13, 110, 253, .35); background: rgba(13, 110, 253, .04); }
.types-outline-btn { border-color: rgba(13, 110, 253, .32); color: #0d6efd; background: var(--bs-body-bg); font-weight: 500; }
.types-outline-btn:hover { background: rgba(13, 110, 253, .06); color: #0b5ed7; }
.types-add-btn { box-shadow: 0 2px 8px rgba(13, 110, 253, .2); font-weight: 500; }

.types-filter-bar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem;
    margin-top: .9rem; padding-top: .75rem; border-top: 1px dashed var(--bs-border-color);
}
.types-filter-pills { display: flex; align-items: center; gap: .3rem; flex-wrap: wrap; }
.types-filter-pill {
    display: inline-flex; align-items: center; padding: .28rem .75rem;
    border: 1px solid transparent; border-radius: 999px;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    font-size: .8125rem; text-decoration: none; transition: background-color .15s ease, color .15s ease, border-color .15s ease;
}
.types-filter-pill:hover { color: #0d6efd; background: rgba(13, 110, 253, .06); }
.types-filter-pill.active { background: rgba(13, 110, 253, .1); border-color: rgba(13, 110, 253, .2); color: #0d6efd; font-weight: 600; }
.types-pill-count {
    margin-left: .4rem; padding: .05rem .38rem; border-radius: 999px;
    font-size: .7rem; line-height: 1.3; background: rgba(108, 117, 125, .1); color: var(--bs-secondary-color);
}
.types-filter-pill.active .types-pill-count { background: #0d6efd; color: #fff; }
.types-filter-hint { font-size: .76rem; color: var(--bs-secondary-color); }

.types-table { --bs-table-bg: transparent; }
.types-table > :not(caption) > * > * { padding: .78rem .85rem; border-color: var(--bs-border-color); }
.types-table > tbody > tr:first-child > * { border-top: 0; }
.types-table thead th {
    background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    font-size: .75rem; font-weight: 600; letter-spacing: .01em; border-bottom: 1px solid var(--bs-border-color);
}
.types-table thead th:first-child, .types-table tbody td:first-child { padding-left: 1.15rem; }
.types-table thead th:last-child, .types-table tbody td:last-child { padding-right: 1.15rem; }
.types-table.table-hover > tbody > tr:hover > * { background-color: rgba(13, 110, 253, .028); }
.types-id { font-family: var(--bs-font-monospace); font-size: .78rem; color: var(--bs-secondary-color); }

.types-model-cell { display: flex; align-items: center; gap: .75rem; min-width: 210px; }
.types-model-icon {
    width: 38px; height: 38px; border-radius: .65rem; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;
}
.types-model-title { font-size: .9rem; font-weight: 600; color: var(--bs-emphasis-color); line-height: 1.35; }
.types-model-desc { font-size: .76rem; color: var(--bs-secondary-color); margin-top: .15rem; display: flex; align-items: center; gap: .35rem; flex-wrap: wrap; }
.types-desc-dot { color: var(--bs-border-color); }
.types-desc-count { font-variant-numeric: tabular-nums; }

.types-code {
    display: inline-block; padding: .22rem .55rem; border-radius: .4rem;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color);
    font-family: var(--bs-font-monospace); font-size: .78rem; border: 1px solid var(--bs-border-color);
}
.types-handler { max-width: 210px; font-size: .7rem; color: var(--bs-secondary-color); margin-top: .25rem; font-family: var(--bs-font-monospace); }

.types-field-pill {
    display: inline-block; padding: .24rem .65rem; border-radius: 999px; font-size: .76rem;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); text-decoration: none;
    border: 1px solid var(--bs-border-color); transition: background-color .15s ease, color .15s ease, border-color .15s ease;
}
.types-field-pill.has-fields { background: rgba(13, 110, 253, .08); color: #0d6efd; border-color: rgba(13, 110, 253, .16); font-weight: 500; }
.types-field-pill:hover { background: rgba(13, 110, 253, .15); color: #0d6efd; border-color: rgba(13, 110, 253, .35); }

.types-sort { font-size: .82rem; color: var(--bs-secondary-color); font-variant-numeric: tabular-nums; }

.types-status-btn {
    display: inline-flex; align-items: center; gap: .4rem; padding: .25rem .68rem; border-radius: 999px;
    font-size: .76rem; font-weight: 500; line-height: 1.35; cursor: pointer;
    border: 1px solid transparent; transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
}
.types-status-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.types-status-btn.is-on { background: rgba(25, 135, 84, .1); color: #198754; border-color: rgba(25, 135, 84, .18); }
.types-status-btn.is-on .types-status-dot { background: #198754; }
.types-status-btn.is-on:hover { background: rgba(25, 135, 84, .17); }
.types-status-btn.is-off { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); border-color: var(--bs-border-color); }
.types-status-btn.is-off .types-status-dot { background: var(--bs-secondary-color); opacity: .6; }
.types-status-btn.is-off:hover { background: rgba(25, 135, 84, .08); color: #198754; border-color: rgba(25, 135, 84, .25); }
.types-status-btn:disabled { opacity: .65; cursor: wait; }
.types-status-static { font-size: .78rem; font-weight: 500; }

.types-row-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: .2rem; }
.types-row-actions .types-action-btn {
    width: 30px; height: 30px; padding: 0; border-color: transparent; background: transparent;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: .45rem; color: var(--bs-secondary-color);
}
.types-row-actions .types-action-btn:hover { background: rgba(13, 110, 253, .09); color: #0d6efd; }
.types-row-actions .types-action-btn.types-delete-btn:hover { background: rgba(198, 69, 69, .1); color: #c64545; }
.types-row-actions .fa { font-size: .85rem; }

.types-empty-state { padding: 3.25rem 1rem; text-align: center; }
.types-empty-icon {
    width: 60px; height: 60px; margin: 0 auto 1rem; border-radius: 50%;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
}
.types-empty-title { font-size: .95rem; font-weight: 600; color: var(--bs-emphasis-color); margin-bottom: .35rem; }
.types-empty-desc { color: var(--bs-secondary-color); font-size: .82rem; margin-bottom: 1rem; }

.types-card-footer {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem 1rem;
    padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color); background: var(--bs-body-bg);
}
.types-summary { font-size: .8rem; color: var(--bs-secondary-color); }
.types-summary strong { color: var(--bs-emphasis-color); font-weight: 600; }
.types-footer-hint { font-size: .76rem; color: var(--bs-secondary-color); }

[data-bs-theme="dark"] .types-filter-pill.active,
[data-bs-theme="dark"] .types-field-pill.has-fields,
[data-bs-theme="dark"] .types-outline-btn { color: #6ea8fe; }
[data-bs-theme="dark"] .types-search-submit { color: #6ea8fe; }
[data-bs-theme="dark"] .types-status-btn.is-on { color: #6ee7a0; }

@media (max-width: 767.98px) {
    .types-card-head { padding: .85rem .85rem .7rem; }
    .types-head-tools, .types-search-form, .types-search-box { width: 100%; }
    .types-head-tools { gap: .4rem; }
    .types-search-box { flex: 1 1 100%; }
    .types-table > :not(caption) > * > * { padding: .6rem .5rem; }
    .types-table thead th:first-child, .types-table tbody td:first-child { padding-left: .85rem; }
    .types-table thead th:last-child, .types-table tbody td:last-child { padding-right: .85rem; }
    .types-model-desc .types-desc-text { max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .types-footer-hint { display: none; }
}
</style>

<script>
(function () {
    var typesStatusUrl = <?= json_encode(Url::action('Node/typesStatus')) ?>;
    var typesDeleteUrl = <?= json_encode(Url::action('Node/typesDelete')) ?>;
    var typeStatusSaving = false;

    function refreshStatusCounts(enabledDelta, disabledDelta, allDelta) {
        var map = {'1': enabledDelta, '0': disabledDelta, 'all': allDelta};
        Object.keys(map).forEach(function (key) {
            if (!map[key]) { return; }
            $('[data-status-count="' + key + '"]').each(function () {
                var cur = parseInt($(this).text(), 10) || 0;
                $(this).text(Math.max(0, cur + map[key]));
            });
        });
    }

    $(document).off('click.typesStatusBtn', '.types-status-btn')
        .on('click.typesStatusBtn', '.types-status-btn', function () {
            var $btn = $(this);
            if (typeStatusSaving || $btn.prop('disabled')) { return; }
            typeStatusSaving = true;
            $btn.prop('disabled', true);

            var targetStatus = parseInt($btn.data('status'), 10) ? 1 : 0;
            $.ajax({
                url: typesStatusUrl,
                method: 'post',
                data: {id: $btn.data('id'), status: targetStatus}
            }).done(function (res) {
                if (res && res.code === 0) {
                    var nowOn = targetStatus === 1;
                    $btn.toggleClass('is-on', nowOn).toggleClass('is-off', !nowOn)
                        .data('status', nowOn ? 0 : 1)
                        .attr('title', nowOn ? '点击禁用该模型' : '点击启用该模型')
                        .find('.types-status-text').text(nowOn ? '已启用' : '已禁用');
                    refreshStatusCounts(nowOn ? 1 : -1, nowOn ? -1 : 1, 0);
                    ZapToast.alert(res.msg || (nowOn ? '已启用' : '已禁用'), {bgColor: bgSuccess});
                } else {
                    ZapToast.alert((res && res.msg) ? res.msg : '操作失败', {bgColor: bgDanger});
                }
            }).fail(function () {
                ZapToast.alert('网络异常，操作失败', {bgColor: bgDanger});
            }).always(function () {
                typeStatusSaving = false;
                $btn.prop('disabled', false);
            });
        });

    $(document).off('click.typesDeleteBtn', '.types-delete-btn')
        .on('click.typesDeleteBtn', '.types-delete-btn', function () {
            var $btn = $(this);
            var id = parseInt($btn.data('id'), 10);
            var title = String($btn.data('title') || '');
            if (!id) { return; }

            var doDelete = function () {
                $.ajax({
                    url: typesDeleteUrl,
                    method: 'post',
                    data: {id: id},
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                }).done(function (res) {
                    if (res && res.code === 0) {
                        ZapToast.alert(res.msg || '删除成功', {bgColor: bgSuccess});
                        Zap.reload();
                    } else {
                        var msg = (res && res.msg) ? res.msg : '删除失败';
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({icon: 'error', title: '删除失败', text: msg});
                        } else {
                            ZapToast.alert(msg, {bgColor: bgDanger});
                        }
                    }
                }).fail(function () {
                    ZapToast.alert('网络异常，删除失败', {bgColor: bgDanger});
                });
            };

            if (typeof Swal === 'undefined') {
                if (window.confirm('确定删除模型「' + title + '」吗？此操作不可恢复。')) { doDelete(); }
                return;
            }
            Swal.fire({
                title: '确认删除模型？',
                text: '「' + title + '」及其字段配置将被删除，此操作不可恢复。',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '确认删除',
                cancelButtonText: '取消'
            }).then(function (result) {
                if (result.isConfirmed) { doDelete(); }
            });
        });
})();
</script>
