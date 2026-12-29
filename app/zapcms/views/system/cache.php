<?php
/**
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS
 * @var string $cache_driver 当前缓存驱动
 * @var bool $cache_enabled 缓存是否开启
 * @var array $cache_targets 清理项目列表
 * @var array $cache_stats 清理项目统计信息
 */
use zap\facades\Url;
use zapcms\services\CacheManager;

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = !empty($can_edit);

$relativePath = static function (string $path): string {
    $base = rtrim(str_replace('\\', '/', base_path()), '/') . '/';
    $path = str_replace('\\', '/', $path);

    return strpos($path, $base) === 0 ? substr($path, strlen($base)) : $path;
};

$typeIcons = [
    'cache'    => 'fa-bolt',
    'data'     => 'fa-database',
    'template' => 'fa-file-code',
    'thumbs'   => 'fa-image',
    'logs'     => 'fa-file-lines',
    'tmp'      => 'fa-broom',
    'sitemap'  => 'fa-sitemap',
];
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

.cc-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    background: var(--bs-body-bg);
}
.cc-card-head {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
    padding: .9rem 1.15rem; background: transparent !important; border-bottom: 1px solid var(--bs-border-color);
}
.cc-card-head::before, .cc-card-head::after { content: none !important; display: none !important; }
.cc-head-left { display: flex; align-items: center; gap: .65rem; font-weight: 600; font-size: .95rem; color: var(--bs-emphasis-color); flex-wrap: wrap; }
.cc-icon-box {
    width: 32px; height: 32px; border-radius: .55rem; flex-shrink: 0;
    background: rgba(13, 110, 253, .1); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .9rem;
}
.cc-item-icon {
    width: 36px; height: 36px; border-radius: .6rem; flex-shrink: 0;
    background: rgba(13, 110, 253, .09); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .95rem;
}
.cc-count-pill {
    display: inline-block; padding: .2rem .65rem; border-radius: 999px;
    font-size: .75rem; font-weight: 500; line-height: 1.4;
    background: rgba(13, 110, 253, .09); color: #0d6efd;
}
.cc-pill {
    display: inline-block; padding: .2rem .65rem; border-radius: 999px;
    font-size: .76rem; line-height: 1.4; white-space: nowrap; font-variant-numeric: tabular-nums;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color);
}
.cc-pill-blue { background: rgba(13, 110, 253, .09); color: #0d6efd; font-weight: 500; text-transform: uppercase; }
.cc-status-pill {
    display: inline-flex; align-items: center; gap: .38rem; padding: .2rem .65rem; border-radius: 999px;
    font-size: .76rem; line-height: 1.4;
}
.cc-status-pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.cc-status-on { background: rgba(25, 135, 84, .1); color: #198754; }
.cc-status-off { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.cc-path-box {
    background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color);
    border-radius: .6rem; padding: .45rem .75rem; font-family: var(--bs-font-monospace);
    font-size: .8rem; color: var(--bs-body-color); word-break: break-all; overflow-wrap: anywhere;
}
.cc-soft-note {
    background: rgba(13, 110, 253, .06); color: var(--bs-body-color);
    border: 1px solid rgba(13, 110, 253, .14); border-radius: .65rem; font-size: .8rem;
}
.cc-table { --bs-table-bg: transparent; }
.cc-table thead th {
    background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    font-weight: 500; font-size: .8rem; white-space: nowrap;
    border-bottom: 1px solid var(--bs-border-color);
}
.cc-table > :not(caption) > * > * { padding: .75rem 1rem; border-color: var(--bs-border-color); }
.cc-footer {
    background: transparent !important; border-top: 1px solid var(--bs-border-color);
    padding: 1rem 1.15rem;
}
</style>

<div class="row">
    <div class="col-12">
        <div class="card cc-card mb-3">
            <div class="card-header cc-card-head">
                <div class="cc-head-left">
                    <span class="cc-icon-box"><i class="fa fa-bolt"></i></span>
                    <span>当前状态</span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="cc-pill cc-pill-blue"><?php echo e($cache_driver); ?></span>
                    <?php if ($cache_enabled): ?>
                    <span class="cc-status-pill cc-status-on">已启用</span>
                    <?php else: ?>
                    <span class="cc-status-pill cc-status-off">未启用</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="text-secondary small mb-1">缓存驱动</div>
                        <div class="fw-semibold"><?php echo $cache_driver === 'redis' ? 'Redis' : 'File（文件缓存）'; ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-secondary small mb-2">缓存目录</div>
                        <div class="cc-path-box"><?php echo e($relativePath(var_path('cache'))); ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-secondary small mb-2">模板缓存目录</div>
                        <div class="cc-path-box"><?php echo e($relativePath(var_path('cache/twig'))); ?></div>
                    </div>
                </div>
                <?php if ($cache_driver === 'redis'): ?>
                <div class="cc-soft-note mt-3 p-2 px-3">
                    <i class="fa fa-circle-info me-1" style="color:#0d6efd;"></i>
                    Redis 驱动下只会删除带 <code><?php echo e((string) config('cache.redis_prefix', 'zapcms:')); ?></code>
                    前缀的键，不会影响同一数据库中其它应用的数据。
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card cc-card mb-3" id="cacheClearCard">
            <div class="card-header cc-card-head">
                <div class="cc-head-left">
                    <span class="cc-icon-box"><i class="fa fa-broom"></i></span>
                    <span>清理项目</span>
                    <span class="cc-count-pill"><?php echo count($cache_targets); ?> 项</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 cc-table">
                    <thead>
                    <tr>
                        <th>项目</th>
                        <th class="text-end" style="width:120px;">文件数</th>
                        <th class="text-end" style="width:130px;">占用空间</th>
                        <th class="text-end" style="width:110px;">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($cache_targets as $key => $target): ?>
                        <?php
                        $stat = $cache_stats[$key] ?? ['files' => 0, 'bytes' => 0];
                        $icon = $typeIcons[$key] ?? ($target['icon'] ?? 'fa-database');
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-start gap-3">
                                    <span class="cc-item-icon mt-1"><i class="fa <?php echo e($icon); ?>"></i></span>
                                    <div>
                                        <div class="fw-semibold"><?php echo e($target['label']); ?></div>
                                        <div class="text-secondary small"><?php echo e($target['desc']); ?></div>
                                        <?php if ($target['path'] !== ''): ?>
                                        <div class="text-secondary small mt-1" style="font-family:var(--bs-font-monospace);font-size:.75rem;word-break:break-all;">
                                            <?php echo e($relativePath($target['path'])); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end">
                                <span class="cc-pill"><?php echo $stat['files'] === null ? '—' : number_format($stat['files']); ?></span>
                            </td>
                            <td class="text-end">
                                <span class="cc-pill"><?php echo CacheManager::formatBytes($stat['bytes']); ?></span>
                            </td>
                            <td class="text-end">
                                <?php if ($canEdit): ?>
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 cc-clear-btn"
                                        data-type="<?php echo e($key); ?>" data-label="<?php echo e($target['label']); ?>">
                                    清理
                                </button>
                                <?php else: ?>
                                <span class="text-secondary small">只读</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer cc-footer">
                <?php if ($canEdit): ?>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary rounded-pill px-3 cc-clear-btn" data-type="cache" data-label="全部缓存">
                            <i class="fa fa-eraser me-1"></i>清空全部缓存
                        </button>
                        <button type="button" class="btn btn-outline-danger rounded-pill px-3 cc-clear-btn" data-type="all" data-label="全部（含日志与临时文件）">
                            <i class="fa fa-trash-can me-1"></i>清理全部（含日志与临时文件）
                        </button>
                    </div>
                    <span class="text-secondary small">
                        <i class="fa fa-circle-info me-1" style="color:#d97706;"></i>日志与临时文件删除后不可恢复，请谨慎操作。
                    </span>
                </div>
                <?php else: ?>
                <div class="text-secondary small mb-0">
                    <i class="fa fa-lock me-1"></i>当前为只读模式，清理操作需要缓存管理或基础设置编辑权限。
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    var clearUrl = '<?php echo Url::action('System@cacheClear'); ?>';
    var clearing = false;

    function toast(msg, ok) {
        ZapToast.alert(msg, {bgColor: ok ? bgSuccess : bgDanger, position: Toast_Pos_Center});
    }

    $(document).off('click.ccPage').on('click.ccPage', '#cacheClearCard .cc-clear-btn', function () {
        if (clearing) {
            return;
        }

        var $btn = $(this);
        var type = String($btn.attr('data-type') || 'cache');
        var label = String($btn.attr('data-label') || '缓存');
        var isDanger = (type === 'all');

        Swal.fire({
            icon: 'warning',
            title: '确认清理' + label + '？',
            text: isDanger ? '日志与临时文件删除后不可恢复，确定继续清理吗？' : '文件删除后不可恢复，缓存类数据会在下次访问时自动重建。',
            showCancelButton: true,
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            confirmButtonColor: isDanger ? '#dc3545' : '#0d6efd',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function (result) {
            if (!result.isConfirmed || clearing) {
                return;
            }
            clearing = true;
            $btn.prop('disabled', true);
            var load = Zap.loading('正在清理，请稍后');

            $.ajax({
                url: clearUrl,
                method: 'post',
                dataType: 'json',
                data: {type: type}
            }).done(function (data) {
                if (data && data.code === 0) {
                    toast(data.msg || '清理完成', true);
                    setTimeout(function () { Zap.reload(); }, 800);
                } else {
                    toast((data && data.msg) ? data.msg : '清理失败', false);
                }
            }).fail(function (xhr) {
                toast('清理请求失败：' + (xhr.status || '网络错误'), false);
            }).always(function () {
                load.dispose();
                clearing = false;
                $btn.prop('disabled', false);
            });
        });
    });
})(jQuery);
</script>
