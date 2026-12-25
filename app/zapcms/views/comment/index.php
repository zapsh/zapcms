<?php
use zap\facades\Url;
use zapcms\models\Comment;

IS_AJAX !== true && $this->layout('layouts/common');

$totalAll    = $totalAll ?? 0;
$pendingCnt  = $pendingCnt ?? 0;
$approvedCnt = $approvedCnt ?? 0;
$spamCnt     = $spamCnt ?? 0;
$page        = $page ?? 1;
$pages       = $pages ?? 1;
$perPage     = $perPage ?? 20;
$canEdit     = $can_edit ?? false;
$canDelete   = $can_delete ?? false;
$hasFilter   = $keyword !== '' || $status !== '' || $objectType !== '';
$showCheck   = $canEdit || $canDelete;

$baseParams = [];
if ($keyword !== '') { $baseParams['keyword'] = $keyword; }
if ($status !== '') { $baseParams['status'] = $status; }
if ($objectType !== '') { $baseParams['object_type'] = $objectType; }
if ($perPage !== 20) { $baseParams['per_page'] = $perPage; }

$cmUrl = function (array $overrides = []) use ($baseParams): string {
    $q = array_merge($baseParams, $overrides);
    foreach ($q as $k => $v) {
        if ($v === '' || $v === null || ($k === 'page' && (int)$v === 1) || ($k === 'per_page' && (int)$v === 20)) {
            unset($q[$k]);
        }
    }
    return Url::action('Comment@index') . ($q ? '?' . http_build_query($q) : '');
};

$fromNum = $total > 0 ? ($page - 1) * $perPage + 1 : 0;
$toNum   = min($page * $perPage, $total);

$pageItems = [];
if ($pages <= 7) {
    $pageItems = range(1, $pages);
} else {
    $pageItems = [1];
    $start = max(2, $page - 2);
    $end = min($pages - 1, $page + 2);
    if ($start > 2) { $pageItems[] = '…'; }
    for ($i = $start; $i <= $end; $i++) { $pageItems[] = $i; }
    if ($end < $pages - 1) { $pageItems[] = '…'; }
    $pageItems[] = $pages;
}
$colspan = $showCheck ? 7 : 6;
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

.cm-stat.card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    background: var(--bs-body-bg);
    box-shadow: 0 2px 8px rgba(15, 23, 42, .03);
    transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
}
.cm-stat.card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(15, 23, 42, .06); }
.cm-stat.card.is-active { border-color: rgba(13, 110, 253, .45) !important; box-shadow: 0 4px 14px rgba(13, 110, 253, .1); }
.cm-stat-ico { width: 40px; height: 40px; border-radius: .7rem; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
.cm-stat-num { font-size: 1.3rem; font-weight: 700; color: var(--bs-emphasis-color); line-height: 1.2; }
.cm-stat-label { font-size: .77rem; color: var(--bs-secondary-color); }

.cm-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .035); background: var(--bs-body-bg); overflow: hidden; }
#commentEditModal .modal-content { border: 0; border-radius: 1rem; }
#commentEditModal .modal-footer .btn { border-radius: 999px !important; padding-left: .95rem !important; padding-right: .95rem !important; }
.cm-head { padding: 1rem 1.15rem .85rem; }
.cm-head-main { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem 1rem; }
.cm-view-title { display: inline-flex; align-items: center; gap: .55rem; font-size: 1rem; font-weight: 600; color: var(--bs-emphasis-color); }
.cm-view-icon { width: 32px; height: 32px; border-radius: .55rem; display: inline-flex; align-items: center; justify-content: center; font-size: .86rem; color: #0d6efd; background: rgba(13, 110, 253, .1); }
.cm-count-pill { padding: .15rem .55rem; border-radius: 999px; font-size: .74rem; font-weight: 600; background: rgba(13, 110, 253, .09); color: #0d6efd; }
.cm-tools { display: flex; align-items: center; flex-wrap: nowrap; gap: .5rem; }
.cm-search-box { width: 252px; flex-shrink: 0; }
.cm-search-box .input-group-text { background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color); border-top-left-radius: 999px !important; border-bottom-left-radius: 999px !important; border-right: 0; padding-left: .8rem; font-size: .78rem; }
.cm-search-box .form-control { background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-body-color); border-left: 0; border-right: 0; font-size: .81rem; padding-left: .25rem; border-radius: 0 !important; }
.cm-search-box .form-control:focus { box-shadow: none; }
.cm-search-submit { display: inline-flex; align-items: center; height: 31px; line-height: 1; background: var(--bs-body-bg); color: #0d6efd; border: 1px solid var(--bs-border-color); border-left: 0; border-top-right-radius: 999px !important; border-bottom-right-radius: 999px !important; padding: 0 .85rem; font-size: .78rem; }
.cm-search-submit:hover { background: rgba(13, 110, 253, .07); }
.cm-search-box:focus-within .input-group-text, .cm-search-box:focus-within .form-control, .cm-search-box:focus-within .cm-search-submit { border-color: #86b7fe; }
.cm-type-select {
    width: auto; min-width: 124px; flex-shrink: 0;
    border-radius: 999px !important; font-size: .8rem; padding-top: .3rem; padding-bottom: .3rem;
    background-color: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color);
}
@media (max-width: 575.98px) { .cm-tools { flex-wrap: wrap; } .cm-search-box { width: 100%; } }

.cm-pills { display: flex; align-items: center; flex-wrap: wrap; gap: .35rem; margin-top: .85rem; padding-top: .75rem; border-top: 1px dashed var(--bs-border-color); }
.cm-pill { display: inline-flex; align-items: center; padding: .28rem .78rem; border: 1px solid transparent; border-radius: 999px; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .81rem; text-decoration: none; transition: all .15s ease; }
.cm-pill:hover { color: #0d6efd; background: rgba(13, 110, 253, .06); }
.cm-pill.active { background: rgba(13, 110, 253, .1); border-color: rgba(13, 110, 253, .2); color: #0d6efd; font-weight: 600; }
.cm-pill-cnt { margin-left: .4rem; padding: .05rem .38rem; border-radius: 999px; font-size: .69rem; background: rgba(108, 117, 125, .1); color: var(--bs-secondary-color); }
.cm-pill.active .cm-pill-cnt { background: #0d6efd; color: #fff; }

.cm-table { --bs-table-bg: transparent; }
.cm-table > :not(caption) > * > * { padding: .85rem .8rem; border-color: var(--bs-border-color); vertical-align: middle; }
.cm-table > tbody > tr:first-child > * { border-top: 0; }
.cm-table thead th { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .75rem; font-weight: 600; border-bottom: 1px solid var(--bs-border-color); }
.cm-table.table-hover > tbody > tr:hover > * { background-color: rgba(13, 110, 253, .024); }
.cm-avatar { width: 34px; height: 34px; border-radius: 50%; background: rgba(13, 110, 253, .1); color: #0d6efd; font-weight: 600; font-size: .85rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.cm-author { font-weight: 600; font-size: .86rem; color: var(--bs-emphasis-color); }
.cm-meta { font-size: .72rem; color: var(--bs-secondary-color); }
.cm-content { font-size: .83rem; line-height: 1.6; color: var(--bs-body-color); word-break: break-word; margin-top: .3rem; }
.cm-reply-badge { background: rgba(13, 110, 253, .08); color: #0d6efd; font-size: .68rem; padding: .1rem .4rem; border-radius: .3rem; font-weight: 500; }
.cm-obj-pill { display: inline-block; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .69rem; padding: .12rem .45rem; border-radius: .35rem; margin-bottom: .3rem; }
.cm-obj-title { font-size: .8rem; color: var(--bs-body-color); line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; max-width: 200px; }

.cm-status-pill { display: inline-flex; align-items: center; gap: .35rem; padding: .22rem .62rem; border-radius: 999px; font-size: .74rem; font-weight: 500; white-space: nowrap; }
.cm-status-pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; }
.cm-status-pill.is-0 { background: rgba(255, 193, 7, .14); color: #b7791f; }
.cm-status-pill.is-0::before { background: #e0a800; }
.cm-status-pill.is-1 { background: rgba(25, 135, 84, .11); color: #198754; }
.cm-status-pill.is-1::before { background: #198754; }
.cm-status-pill.is-2 { background: rgba(220, 53, 69, .1); color: #dc3545; }
.cm-status-pill.is-2::before { background: #dc3545; }

.cm-act {
    width: 29px; height: 29px; padding: 0; border-radius: .48rem;
    border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-secondary-color);
    display: inline-flex; align-items: center; justify-content: center; font-size: .76rem; transition: all .15s ease;
}
.cm-act:hover { color: #0d6efd; border-color: rgba(13, 110, 253, .35); background: rgba(13, 110, 253, .06); }
.cm-act.ok:hover { color: #198754; border-color: rgba(25, 135, 84, .35); background: rgba(25, 135, 84, .07); }
.cm-act.warn:hover { color: #d68910; border-color: rgba(230, 167, 20, .4); background: rgba(255, 193, 7, .08); }
.cm-act.del:hover { color: #dc3545; border-color: rgba(220, 53, 69, .35); background: rgba(220, 53, 69, .06); }

.cm-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; padding: .8rem 1.15rem; border-top: 1px solid var(--bs-border-color); }
.cm-batch-btn { font-size: .78rem; }
.cm-batch-btn:disabled { opacity: .5; }
.cm-sel-cnt { font-size: .78rem; color: #0d6efd; font-weight: 500; }
.cm-range { font-size: .77rem; color: var(--bs-secondary-color); white-space: nowrap; }
.cm-per-page { border-radius: 999px !important; font-size: .77rem; padding: .22rem 1.8rem .22rem .65rem; background-color: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); width: auto; }
.cm-pagination .page-link { border: 0; border-radius: 50rem !important; margin: 0 2px; font-size: .78rem; min-width: 30px; text-align: center; color: var(--bs-body-color); background: transparent; padding: .28rem .5rem; }
.cm-pagination .page-item.active .page-link { background: #0d6efd; color: #fff; }
.cm-pagination .page-item.disabled .page-link { color: var(--bs-secondary-color); opacity: .5; background: transparent; }

.cm-empty { text-align: center; padding: 3.2rem 1rem; color: var(--bs-secondary-color); }
.cm-empty-icon { width: 58px; height: 58px; margin: 0 auto .85rem; border-radius: 50%; background: rgba(13, 110, 253, .08); color: #0d6efd; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }

#commentEditModal .modal-content { border: 0; border-radius: 1rem; }
</style>

<!-- 统计卡片 -->
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <a class="text-decoration-none" href="<?php echo e($cmUrl(['status' => '', 'page' => 1])); ?>">
            <div class="cm-stat card h-100 <?php echo $status === '' ? 'is-active' : ''; ?>">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="cm-stat-ico" style="background:rgba(13,110,253,.1);color:#0d6efd;"><i class="fa fa-comments"></i></span>
                    <div>
                        <div class="cm-stat-num"><?php echo e($totalAll); ?></div>
                        <div class="cm-stat-label">评论总数</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a class="text-decoration-none" href="<?php echo e($cmUrl(['status' => '0', 'page' => 1])); ?>">
            <div class="cm-stat card h-100 <?php echo $status === '0' ? 'is-active' : ''; ?>">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="cm-stat-ico" style="background:rgba(255,193,7,.14);color:#d68910;"><i class="fa fa-hourglass-half"></i></span>
                    <div>
                        <div class="cm-stat-num"><?php echo e($pendingCnt); ?></div>
                        <div class="cm-stat-label">待审核</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a class="text-decoration-none" href="<?php echo e($cmUrl(['status' => '1', 'page' => 1])); ?>">
            <div class="cm-stat card h-100 <?php echo $status === '1' ? 'is-active' : ''; ?>">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="cm-stat-ico" style="background:rgba(25,135,84,.1);color:#198754;"><i class="fa fa-circle-check"></i></span>
                    <div>
                        <div class="cm-stat-num"><?php echo e($approvedCnt); ?></div>
                        <div class="cm-stat-label">已通过</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a class="text-decoration-none" href="<?php echo e($cmUrl(['status' => '2', 'page' => 1])); ?>">
            <div class="cm-stat card h-100 <?php echo $status === '2' ? 'is-active' : ''; ?>">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="cm-stat-ico" style="background:rgba(220,53,69,.1);color:#dc3545;"><i class="fa fa-ban"></i></span>
                    <div>
                        <div class="cm-stat-num"><?php echo e($spamCnt); ?></div>
                        <div class="cm-stat-label">垃圾评论</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="cm-card card">
    <div class="cm-head">
        <div class="cm-head-main">
            <div class="cm-view-title">
                <span class="cm-view-icon"><i class="fa fa-comments"></i></span>评论列表
                <span class="cm-count-pill"><?php echo (int) $total; ?></span>
            </div>
            <form class="cm-tools" method="get" action="<?php echo Url::action('Comment@index'); ?>">
                <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?php echo e($status); ?>"><?php endif; ?>
                <?php if ($perPage !== 20): ?><input type="hidden" name="per_page" value="<?php echo (int) $perPage; ?>"><?php endif; ?>
                <div class="input-group input-group-sm cm-search-box">
                    <span class="input-group-text"><i class="fa fa-magnifying-glass"></i></span>
                    <input type="text" name="keyword" value="<?php echo e($keyword); ?>" class="form-control" placeholder="搜索内容、作者或标题…" autocomplete="off">
                    <button type="submit" class="cm-search-submit">搜索</button>
                </div>
                <select name="object_type" class="form-select form-select-sm cm-type-select" onchange="this.form.submit()" aria-label="关联模块">
                    <option value="">全部模块</option>
                    <?php foreach ($objectTypes as $val => $label): ?>
                    <option value="<?php echo e($val); ?>" <?php echo $objectType === (string)$val ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($hasFilter): ?>
                <a href="<?php echo Url::action('Comment@index'); ?>" class="btn btn-sm btn-link text-muted text-decoration-none px-2">重置</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="cm-pills">
            <a class="cm-pill <?php echo $status === '' ? 'active' : ''; ?>" href="<?php echo e($cmUrl(['status' => '', 'page' => 1])); ?>">全部<span class="cm-pill-cnt"><?php echo $totalAll; ?></span></a>
            <?php foreach ($statusOptions as $val => $label): ?>
            <a class="cm-pill <?php echo (string)$val === $status ? 'active' : ''; ?>" href="<?php echo e($cmUrl(['status' => (string)$val, 'page' => 1])); ?>">
                <?php echo e($label); ?>
                <span class="cm-pill-cnt"><?php echo $val == Comment::APPROVED_PENDING ? $pendingCnt : ($val == Comment::APPROVED_YES ? $approvedCnt : $spamCnt); ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <form id="reqForm" method="post" onsubmit="return false;">
        <div class="table-responsive">
            <table class="table table-hover cm-table mb-0">
                <thead>
                    <tr>
                        <?php if ($showCheck): ?>
                        <th class="text-center" style="width:42px;">
                            <input class="form-check-input m-0" type="checkbox" id="cmCheckAll" aria-label="全选">
                        </th>
                        <?php endif; ?>
                        <th style="width:62px;">ID</th>
                        <th>评论内容</th>
                        <th style="width:200px;" class="d-none d-md-table-cell">关联内容</th>
                        <th style="width:105px;">状态</th>
                        <th style="width:105px;" class="d-none d-sm-table-cell">时间</th>
                        <th class="text-end" style="width:150px;">操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($comments)): ?>
                    <tr>
                        <td colspan="<?php echo $colspan; ?>">
                            <div class="cm-empty">
                                <div class="cm-empty-icon"><i class="fa <?php echo $hasFilter ? 'fa-filter' : 'fa-comment-dots'; ?>"></i></div>
                                <div class="fw-semibold text-body mb-1"><?php echo $hasFilter ? '没有符合条件的评论' : '暂无评论数据'; ?></div>
                                <div class="small mb-3"><?php echo $hasFilter ? '试试调整关键词或筛选状态，或者重置筛选条件。' : '访客发表评论后会显示在这里，方便统一审核管理。'; ?></div>
                                <?php if ($hasFilter): ?>
                                <a href="<?php echo Url::action('Comment@index'); ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">重置筛选</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($comments as $comment):
                        $objKey = $comment['object_type'] . ':' . $comment['object_id'];
                        $obj    = $objectInfos[$objKey] ?? null;
                        $isReply = (int)$comment['parent'] > 0;
                        $cid = (int) $comment['comment_id'];
                        $author = (string) ($comment['author'] ?: '游客');
                    ?>
                    <tr>
                        <?php if ($showCheck): ?>
                        <td class="text-center">
                            <input name="ids[]" value="<?php echo $cid; ?>" class="form-check-input m-0 cm-check" type="checkbox" aria-label="选择评论">
                        </td>
                        <?php endif; ?>
                        <td><span class="cm-meta font-monospace">#<?php echo $cid; ?></span></td>
                        <td>
                            <div class="d-flex align-items-start gap-2">
                                <span class="cm-avatar mt-1"><?php echo e(mb_substr($author, 0, 1, 'UTF-8')); ?></span>
                                <div style="min-width:0;flex:1;">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <?php if ($isReply): ?><span class="cm-reply-badge">回复</span><?php endif; ?>
                                        <span class="cm-author"><?php echo e($author); ?></span>
                                        <?php if (!empty($comment['author_email'])): ?>
                                        <span class="cm-meta"><i class="fa fa-envelope me-1"></i><?php echo e($comment['author_email']); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($comment['author_ip'])): ?>
                                        <span class="cm-meta"><i class="fa fa-location-dot me-1"></i><?php echo e($comment['author_ip']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cm-content"><?php echo nl2br(e((string)$comment['content'])); ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell">
                            <span class="cm-obj-pill"><?php echo e($obj['type_title'] ?? $comment['object_type']); ?></span>
                            <div class="cm-obj-title">
                                <?php if (($obj['exists'] ?? true)): ?>
                                <?php echo e($obj['title'] ?? "#{$comment['object_id']}"); ?>
                                <?php else: ?>
                                <span class="text-danger"><?php echo e($obj['title'] ?? '已删除'); ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="cm-meta">#<?php echo e($comment['object_id']); ?></span>
                        </td>
                        <td>
                            <span class="cm-status-pill is-<?php echo (int)$comment['approved']; ?>"><?php echo Comment::getStatusTitle($comment['approved']); ?></span>
                        </td>
                        <td class="d-none d-sm-table-cell">
                            <div class="small" style="font-size:.78rem;"><?php echo date('Y-m-d', (int)$comment['created_at']); ?></div>
                            <div class="cm-meta"><?php echo date('H:i', (int)$comment['created_at']); ?></div>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex align-items-center gap-1">
                                <?php if ($canEdit && (int)$comment['approved'] !== Comment::APPROVED_YES): ?>
                                <button type="button" class="cm-act ok cm-status-btn" data-id="<?php echo $cid; ?>" data-status="<?php echo Comment::APPROVED_YES; ?>" title="通过审核"><i class="fa fa-check"></i></button>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                <button type="button" class="cm-act cm-edit-btn" data-id="<?php echo $cid; ?>" title="编辑评论"><i class="fa fa-pen"></i></button>
                                <?php endif; ?>
                                <?php if ($canEdit && (int)$comment['approved'] !== Comment::APPROVED_SPAM): ?>
                                <button type="button" class="cm-act warn cm-status-btn" data-id="<?php echo $cid; ?>" data-status="<?php echo Comment::APPROVED_SPAM; ?>" title="标记为垃圾评论"><i class="fa fa-ban"></i></button>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                <button type="button" class="cm-act del cm-remove-btn" data-id="<?php echo $cid; ?>" title="删除"><i class="fa fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="cm-foot">
            <div class="d-flex align-items-center flex-wrap gap-2">
                <?php if ($showCheck && !empty($comments)): ?>
                    <span class="cm-sel-cnt d-none" id="cmSelectedText">已选 <span id="cmSelectedCount">0</span> 项</span>
                    <?php if ($canEdit): ?>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 cm-batch-btn cm-batch-status" data-status="<?php echo Comment::APPROVED_YES; ?>" disabled>
                        <i class="fa fa-check me-1"></i>通过选中
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 cm-batch-btn cm-batch-status" data-status="<?php echo Comment::APPROVED_SPAM; ?>" disabled>
                        <i class="fa fa-ban me-1"></i>标记垃圾
                    </button>
                    <?php endif; ?>
                    <?php if ($canDelete): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 cm-batch-btn cm-batch-remove" disabled>
                        <i class="fa fa-trash me-1"></i>删除
                    </button>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="cm-range"><?php echo $total > 0 ? '显示 ' . $fromNum . '–' . $toNum . ' 条，共 ' . $total . ' 条' : '共 0 条记录'; ?></span>
                <?php endif; ?>
            </div>

            <div class="d-flex align-items-center justify-content-end flex-wrap gap-3 ms-auto">
                <?php if ($showCheck && !empty($comments)): ?>
                <span class="cm-range d-none d-xl-inline">显示 <?php echo $fromNum; ?>–<?php echo $toNum; ?> / 共 <?php echo (int)$total; ?></span>
                <?php endif; ?>
                <select class="form-select form-select-sm cm-per-page" id="cmPerPage" aria-label="每页条数">
                    <?php foreach ([20, 50, 100] as $opt): ?>
                    <option value="<?php echo $opt; ?>" <?php echo $perPage === $opt ? 'selected' : ''; ?>><?php echo $opt; ?> 条/页</option>
                    <?php endforeach; ?>
                </select>
                <?php if ($pages > 1): ?>
                <ul class="pagination pagination-sm mb-0 cm-pagination">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo e($cmUrl(['page' => max(1, $page - 1)])); ?>"><i class="fa fa-chevron-left"></i></a>
                    </li>
                    <?php foreach ($pageItems as $item): ?>
                        <?php if ($item === '…'): ?>
                        <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php else: ?>
                        <li class="page-item <?php echo $item === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo e($cmUrl(['page' => (int)$item])); ?>"><?php echo $item; ?></a>
                        </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <li class="page-item <?php echo $page >= $pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo e($cmUrl(['page' => min($pages, $page + 1)])); ?>"><i class="fa fa-chevron-right"></i></a>
                    </li>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var cmModalInstance = null;
    var saving = false;
    var statusUrl = <?php echo json_encode(Url::action('Comment@setStatus')); ?>;
    var removeUrl = <?php echo json_encode(Url::action('Comment@remove')); ?>;
    var formUrl = <?php echo json_encode(Url::action('Comment@form')); ?>;
    var saveUrl = <?php echo json_encode(Url::action('Comment@save')); ?>;

    function getCheckedIds() {
        return $('.cm-check:checked').map(function () { return $(this).val(); }).get();
    }

    function refreshSelectionUI() {
        var $checks = $('.cm-check');
        var $checked = $checks.filter(':checked');
        var n = $checked.length;
        var $all = $('#cmCheckAll');
        if ($all.length) {
            $all.prop('checked', $checks.length > 0 && n === $checks.length);
            $all.prop('indeterminate', n > 0 && n < $checks.length);
        }
        $('.cm-batch-btn').prop('disabled', n === 0);
        $('#cmSelectedText').toggleClass('d-none', n === 0);
        $('#cmSelectedCount').text(n);
    }

    function setStatus(ids, status) {
        if (!ids.length) { return; }
        $.ajax({
            url: statusUrl,
            method: 'POST',
            dataType: 'json',
            data: { ids: ids, status: status }
        }).done(function (data) {
            ZapToast.alert(data.msg || '操作完成', { bgColor: data.code === 0 ? bgSuccess : bgDanger });
            if (data.code === 0) { Zap.reload(); }
        }).fail(function () {
            ZapToast.alert('请求失败，请稍后重试', { bgColor: bgDanger });
        });
    }

    function confirmRemove(ids) {
        if (!ids.length) { return; }
        Swal.fire({
            title: ids.length > 1 ? '删除选中的 ' + ids.length + ' 条评论？' : '确定删除这条评论？',
            text: '删除后不可恢复，关联内容的评论数将同步更新。',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function (r) {
            if (!r.isConfirmed) { return; }
            $.ajax({
                url: removeUrl,
                method: 'POST',
                dataType: 'json',
                data: { ids: ids }
            }).done(function (data) {
                ZapToast.alert(data.msg || '已删除', { bgColor: data.code === 0 ? bgSuccess : bgDanger });
                if (data.code === 0) { Zap.reload(); }
            }).fail(function () {
                ZapToast.alert('删除请求失败，请稍后重试', { bgColor: bgDanger });
            });
        });
    }

    function submitForm(m) {
        if (saving) { return; }
        var $form = $('#commentEditForm');
        if (!$form.length) { return; }
        if (!$.trim($form.find('[name="content"]').val() || '')) {
            ZapToast.alert('评论内容不能为空', { bgColor: bgWarning });
            $form.find('[name="content"]').trigger('focus');
            return;
        }
        saving = true;
        var $btn = $('#commentEditModal .modal-footer [data-index="2"]');
        $btn.prop('disabled', true).text('保存中...');
        $.ajax({
            url: saveUrl,
            method: 'POST',
            dataType: 'json',
            data: $form.serialize()
        }).done(function (data) {
            if (data.code === 0) {
                m.hide();
                ZapToast.alert(data.msg || '保存成功', { bgColor: bgSuccess });
                setTimeout(function () { Zap.reload(); }, 350);
            } else {
                ZapToast.alert(data.msg || '保存失败', { bgColor: bgDanger });
            }
        }).fail(function () {
            ZapToast.alert('保存请求失败，请稍后重试', { bgColor: bgDanger });
        }).always(function () {
            saving = false;
            $btn.prop('disabled', false).text('保存');
        });
    }

    window.addOrEdit = function (id) {
        var m = ZapModal.create({
            id: 'commentEditModal',
            title: '编辑评论',
            content: '<div class="py-5 text-center"><div class="spinner-border text-primary" role="status"></div></div>',
            backdrop: false,
            url: formUrl + '?id=' + encodeURIComponent(id),
            callback: function (resp, status) {
                if (status !== 'success') {
                    $('#commentEditModal .modal-body').html('<div class="p-4 text-center text-muted"><i class="fa fa-circle-exclamation me-1"></i>加载失败，请稍后重试</div>');
                }
            },
            dialog_class: 'modal-dialog-centered modal-lg modal-dialog-scrollable',
            header_class: 'border-bottom-0 pt-4 pb-0 px-4',
            body_class: 'px-4 pt-3 pb-3',
            buttons: [
                { close: true, title: '取消', class: 'btn-outline-secondary' },
                { title: '保存', class: 'btn-primary' }
            ],
            btn2: function () { submitForm(m); }
        }, true);
        cmModalInstance = m;
        m.show();
    };

    $(document).off('change.cmCheckAll').on('change.cmCheckAll', '#cmCheckAll', function () {
        $('.cm-check').prop('checked', $(this).prop('checked'));
        refreshSelectionUI();
    });
    $(document).off('change.cmCheck').on('change.cmCheck', '.cm-check', refreshSelectionUI);

    $(document).off('click.cmStatus').on('click.cmStatus', '.cm-status-btn', function () {
        setStatus([Number($(this).data('id'))], Number($(this).data('status')));
    });
    $(document).off('click.cmBatchStatus').on('click.cmBatchStatus', '.cm-batch-status', function () {
        setStatus(getCheckedIds(), Number($(this).data('status')));
    });
    $(document).off('click.cmBatchRemove').on('click.cmBatchRemove', '.cm-batch-remove', function () {
        confirmRemove(getCheckedIds());
    });
    $(document).off('click.cmRemove').on('click.cmRemove', '.cm-remove-btn', function () {
        confirmRemove([Number($(this).data('id'))]);
    });
    $(document).off('click.cmEdit').on('click.cmEdit', '.cm-edit-btn', function () {
        window.addOrEdit(Number($(this).data('id')));
    });
    $(document).off('change.cmPerPage').on('change.cmPerPage', '#cmPerPage', function () {
        var url = new URL(window.location.href);
        url.searchParams.set('per_page', $(this).val());
        url.searchParams.delete('page');
        window.location.href = url.toString();
    });
    $(document).off('submit.cmModal').on('submit.cmModal', '#commentEditForm', function (e) {
        e.preventDefault();
        if (cmModalInstance) { submitForm(cmModalInstance); }
    });
})();
</script>
