<?php
/*
 * 主题市场
 *
 * @var array|null $result    市场返回结构 plugins/total/total_pages/current_page
 * @var int        $page
 * @var string     $search
 * @var array      $installed 已安装主题目录名
 * @var bool       $can_edit
 */
IS_AJAX !== true && $this->layout('layouts/common');

use zap\facades\Url;

$list       = is_array($result) ? ($result['plugins'] ?? []) : [];
$total      = (int) ($result['total'] ?? 0);
$totalPages = (int) ($result['total_pages'] ?? 1);
$apiMissing = $result === null;
$canEdit    = $can_edit ?? false;

$pageItems = [];
if ($totalPages <= 7) {
    $pageItems = range(1, $totalPages);
} else {
    $pageItems = [1];
    $start = max(2, $page - 2);
    $end = min($totalPages - 1, $page + 2);
    if ($start > 2) { $pageItems[] = '…'; }
    for ($i = $start; $i <= $end; $i++) { $pageItems[] = $i; }
    if ($end < $totalPages - 1) { $pageItems[] = '…'; }
    $pageItems[] = $totalPages;
}
$marketUrl = Url::action('Theme@market');
$buildUrl = function (int $p) use ($marketUrl, $search): string {
    $q = ['page' => $p];
    if ($search !== '') { $q['search'] = $search; }
    return $marketUrl . '?' . http_build_query($q);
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

.tmarket-card.card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .03);
    background: var(--bs-body-bg);
}
.tmarket-head { padding: 1rem 1.15rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; }
.tmarket-icon {
    width: 32px; height: 32px; border-radius: .55rem;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .88rem; color: #0d6efd; background: rgba(13, 110, 253, .1);
}
.tmarket-search .input-group-text {
    background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color);
    border-top-left-radius: 999px; border-bottom-left-radius: 999px; border-right: 0; padding-left: .85rem;
}
.tmarket-search .form-control {
    background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-body-color);
    border-left: 0; border-right: 0; font-size: .8125rem; border-radius: 0 !important;
}
.tmarket-search .btn {
    border-top-right-radius: 999px !important; border-bottom-right-radius: 999px !important;
    border-left: 0; margin-right: -1px;
}
.tmarket-search .form-control:focus { box-shadow: none; border-color: var(--bs-border-color); }
.tmarket-search:focus-within .input-group-text,
.tmarket-search:focus-within .form-control,
.tmarket-search:focus-within .btn { border-color: #86b7fe; }

.tpkg-card.card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: 1rem;
    background: var(--bs-body-bg);
    box-shadow: 0 2px 10px rgba(15, 23, 42, .03);
    transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
}
.tpkg-card.card:hover { transform: translateY(-2px); border-color: rgba(13, 110, 253, .35) !important; box-shadow: 0 8px 24px rgba(15, 23, 42, .07); }
.tpkg-cover { aspect-ratio: 16/10; overflow: hidden; background: var(--bs-tertiary-bg); border-radius: 1rem 1rem 0 0; }
.tpkg-cover img { transition: transform .3s ease; }
.tpkg-card:hover .tpkg-cover img { transform: scale(1.03); }
.tpkg-ver { background: rgba(255,255,255,.94); color: #334155; font-family: var(--bs-font-monospace); font-size: .7rem; padding: .18rem .5rem; border-radius: 6px; font-weight: 600; }
.tpkg-desc { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.4em; font-size: .8rem; line-height: 1.5; }
.tmarket-page { min-width: 32px; text-align: center; border-radius: 50rem !important; border: 0; font-size: .8rem; margin: 0 2px; }
</style>

<div class="tmarket-card card mb-3">
    <div class="tmarket-head">
        <div class="d-flex align-items-center gap-2 fw-semibold" style="font-size:.95rem;">
            <span class="tmarket-icon"><i class="fa fa-store"></i></span>主题市场
            <?php if (!$apiMissing): ?>
            <span class="badge rounded-pill fw-semibold" style="background:rgba(13,110,253,.09);color:#0d6efd;font-size:.72rem;"><?php echo $total; ?> 款</span>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form class="tmarket-search input-group input-group-sm" method="get" action="<?php echo e($marketUrl); ?>" style="width:280px;">
                <span class="input-group-text"><i class="fa fa-magnifying-glass"></i></span>
                <input class="form-control" type="search" name="search" placeholder="搜索主题名称或描述…"
                       value="<?php echo e($search); ?>">
                <button class="btn btn-outline-primary" type="submit">搜索</button>
            </form>
            <?php if ($search !== ''): ?>
            <a href="<?php echo e($marketUrl); ?>" class="btn btn-sm btn-link text-muted text-decoration-none">重置</a>
            <?php endif; ?>
            <a href="<?php echo Url::action('Theme'); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa fa-arrow-left me-1"></i>返回主题管理
            </a>
        </div>
    </div>
</div>

    <?php if ($apiMissing): ?>
        <div class="tmarket-card card">
            <div class="card-body text-center py-5">
                <i class="fa fa-plug-circle-xmark fa-3x text-danger opacity-50 mb-3 d-block"></i>
                <h6 class="fw-semibold">暂时无法连接到主题市场</h6>
                <p class="text-muted small mb-3 mx-auto" style="max-width:520px;line-height:1.7;">
                    请确认已配置市场接口地址（<code>website.market_api</code>），且该市场提供 <code>type=theme</code> 的主题包。
                </p>
                <a href="<?php echo Url::action('Theme'); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">返回主题管理</a>
            </div>
        </div>
    <?php elseif (empty($list)): ?>
        <div class="tmarket-card card">
            <div class="card-body text-center py-5">
                <i class="fa fa-box-open fa-3x text-muted opacity-25 mb-3 d-block"></i>
                <h6 class="fw-semibold text-muted">
                    <?php echo $search !== '' ? '没有找到匹配「' . e($search) . '」的主题' : '暂无可用的主题'; ?>
                </h6>
                <?php if ($search !== ''): ?>
                <a href="<?php echo e($marketUrl); ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 mt-2">清除搜索条件</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($list as $pkg): ?>
                <?php
                $name      = (string) ($pkg['name'] ?? '');
                $title     = (string) ($pkg['title'] ?? $name);
                $installedFlag = $name !== '' && in_array($name, $installed, true);

                $cover   = (string) ($pkg['cover'] ?? '');
                $preview = (string) ($pkg['preview_url'] ?? '');
                $summary = trim((string) ($pkg['content'] ?? ''));
                if ($summary === '') {
                    $summary = (string) ($pkg['description'] ?? '');
                }
                ?>
                <div class="col-md-6 col-xl-4">
                    <div class="tmarket-card tpkg-card card h-100">
                        <div class="position-relative tpkg-cover">
                            <?php if ($cover !== ''): ?>
                                <img src="<?php echo e($cover); ?>" alt="<?php echo e($title); ?>"
                                     class="w-100 h-100" loading="lazy" style="object-fit:cover;">
                            <?php else: ?>
                                <div class="d-flex align-items-center justify-content-center h-100 text-primary opacity-25">
                                    <i class="fa fa-palette fa-2x"></i>
                                </div>
                            <?php endif; ?>
                            <span class="tpkg-ver position-absolute top-0 end-0 m-2">v<?php echo e((string) ($pkg['version'] ?? '')); ?></span>
                        </div>

                        <div class="card-body d-flex flex-column p-3">
                            <div class="mb-2">
                                <div class="fw-semibold text-truncate" title="<?php echo e($title); ?>"><?php echo e($title); ?></div>
                                <small class="text-muted font-monospace" style="font-size:.75rem;"><?php echo e($name); ?></small>
                            </div>

                            <p class="text-muted tpkg-desc mb-3" title="<?php echo e($summary); ?>">
                                <?php echo e($summary !== '' ? $summary : '暂无主题介绍'); ?>
                            </p>

                            <div class="d-flex align-items-center justify-content-between small text-muted mb-3 mt-auto" style="font-size:.76rem;">
                                <span class="text-truncate me-2"><i class="fa fa-user me-1"></i><?php echo e((string) ($pkg['author'] ?? '未知')); ?></span>
                                <?php if (($pkg['min_zapcms'] ?? '') !== ''): ?>
                                    <span class="text-nowrap">需 CMS ≥ <?php echo e((string) $pkg['min_zapcms']); ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-2">
                                <?php if ($preview !== ''): ?>
                                    <a class="btn btn-outline-secondary btn-sm rounded-pill flex-fill" target="_blank" rel="noopener"
                                       href="<?php echo e($preview); ?>">
                                        <i class="fa fa-eye me-1"></i>预览
                                    </a>
                                <?php endif; ?>

                                <?php if ($installedFlag): ?>
                                    <button type="button" class="btn btn-outline-success btn-sm rounded-pill flex-fill" disabled style="opacity:.8;">
                                        <i class="fa fa-check me-1"></i>已安装
                                    </button>
                                <?php elseif ($canEdit): ?>
                                    <button type="button" class="btn btn-primary btn-sm rounded-pill flex-fill btn-install"
                                            data-package="<?php echo e((string) ($pkg['package_name'] ?? '')); ?>"
                                            data-title="<?php echo e($title); ?>">
                                        <i class="fa fa-cloud-arrow-down me-1"></i>安装
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 px-1">
            <small class="text-muted">共 <?php echo $total; ?> 个主题，第 <?php echo $page; ?> / <?php echo max(1, $totalPages); ?> 页</small>
            <?php if ($totalPages > 1): ?>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link tmarket-page" href="<?php echo e($buildUrl(max(1, $page - 1))); ?>"><i class="fa fa-chevron-left"></i></a>
                    </li>
                    <?php foreach ($pageItems as $item): ?>
                        <?php if ($item === '…'): ?>
                        <li class="page-item disabled"><span class="page-link tmarket-page">…</span></li>
                        <?php else: ?>
                        <li class="page-item <?php echo $item === $page ? 'active' : ''; ?>">
                            <a class="page-link tmarket-page" href="<?php echo e($buildUrl((int) $item)); ?>"><?php echo $item; ?></a>
                        </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link tmarket-page" href="<?php echo e($buildUrl(min($totalPages, $page + 1))); ?>"><i class="fa fa-chevron-right"></i></a>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

<script>
$(function () {
    var api = <?php echo json_encode(Url::action('Theme@installMarket')); ?>;

    $(document).off('click.tmarketInstall').on('click.tmarketInstall', '.btn-install', function () {
        var $btn = $(this);
        var pkg = String($btn.data('package') || '');
        var title = String($btn.data('title') || pkg);
        if (!pkg || $btn.prop('disabled')) { return; }

        Swal.fire({
            title: '安装主题「' + title + '」？',
            text: '安装完成后可前往主题管理启用。',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '立即安装',
            cancelButtonText: '取消',
            cancelButtonColor: '#6c757d',
            confirmButtonColor: '#0d6efd'
        }).then(function (r) {
            if (!r.isConfirmed) { return; }
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>安装中…');
            $.ajax({
                url: api,
                method: 'POST',
                dataType: 'json',
                data: { package: pkg }
            }).done(function (d) {
                if (Number(d.code) === 0) {
                    $btn.html('<i class="fa fa-check me-1"></i>已安装')
                        .removeClass('btn-primary btn-install').addClass('btn-outline-success');
                    ZapToast.alert(d.msg || '安装成功', { bgColor: bgSuccess });
                    setTimeout(function () { window.location.reload(); }, 700);
                } else {
                    $btn.prop('disabled', false).html('<i class="fa fa-cloud-arrow-down me-1"></i>安装');
                    ZapToast.alert(d.msg || '安装失败', { bgColor: bgDanger });
                }
            }).fail(function (xhr) {
                $btn.prop('disabled', false).html('<i class="fa fa-cloud-arrow-down me-1"></i>安装');
                ZapToast.alert('安装请求失败：HTTP ' + xhr.status, { bgColor: bgDanger });
            });
        });
    });
});
</script>
