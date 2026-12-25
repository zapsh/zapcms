<?php
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = !empty($can_edit);

$totalSize = 0;
$totalRows = 0;
foreach ($files as $f) {
    $totalSize += $f['size'];
    $totalRows += ($f['total_rows'] ?? 0);
}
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

.bl-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    background: var(--bs-body-bg);
}
.bl-card-head {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
    padding: .9rem 1.15rem; background: transparent !important; border-bottom: 1px solid var(--bs-border-color);
}
.bl-head-left { display: flex; align-items: center; gap: .65rem; font-weight: 600; font-size: .95rem; color: var(--bs-emphasis-color); flex-wrap: wrap; }
.bl-icon-box {
    width: 32px; height: 32px; border-radius: .55rem; flex-shrink: 0;
    background: rgba(13, 110, 253, .1); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .9rem;
}
.bl-count-pill {
    display: inline-block; padding: .2rem .65rem; border-radius: 999px;
    font-size: .75rem; font-weight: 500; line-height: 1.4;
    background: rgba(13, 110, 253, .09); color: #0d6efd;
}
.bl-pill {
    display: inline-block; padding: .2rem .6rem; border-radius: 999px;
    font-size: .75rem; line-height: 1.4; white-space: nowrap;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); font-variant-numeric: tabular-nums;
}
.bl-pill-gzip { background: rgba(217, 119, 6, .12); color: #d97706; font-weight: 500; }
.bl-file-code {
    display: inline-block; font-family: var(--bs-font-monospace); font-size: .82rem;
    color: var(--bs-body-color); word-break: break-all;
}
.bl-table { --bs-table-bg: transparent; }
.bl-table thead th {
    background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    font-weight: 500; font-size: .8rem; white-space: nowrap;
    border-bottom: 1px solid var(--bs-border-color);
}
.bl-table > :not(caption) > * > * { padding: .7rem 1rem; border-color: var(--bs-border-color); }
.bl-footer {
    background: transparent !important; border-top: 1px solid var(--bs-border-color);
    padding: .75rem 1.15rem; font-size: .8rem; color: var(--bs-secondary-color); word-break: break-all;
}
.bl-footer code { background: var(--bs-tertiary-bg); color: var(--bs-body-color); padding: .15rem .4rem; border-radius: .35rem; }
.bl-icon-btn {
    width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center;
    border-radius: 999px;
}
</style>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="<?php echo Url::action('System@database'); ?>" class="btn btn-outline-secondary rounded-pill px-3">
        <i class="fa fa-arrow-left me-1"></i>返回数据库管理
    </a>
    <a href="<?php echo Url::action('System@database'); ?>" class="btn btn-outline-primary rounded-pill px-3">
        <i class="fa fa-cloud-arrow-up me-1"></i>立即备份
    </a>
</div>

<div class="row">
    <div class="col-12">
        <div class="card bl-card mb-3" id="backupListCard">
            <div class="card-header bl-card-head">
                <div class="bl-head-left">
                    <span class="bl-icon-box"><i class="fa fa-clock-rotate-left"></i></span>
                    <span>备份文件列表</span>
                    <span class="bl-count-pill">共 <?php echo count($files); ?> 个备份</span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="bl-pill">总占用 <?php echo \zap\util\Fmt::ByteToHuman($totalSize); ?></span>
                    <?php if ($totalRows > 0): ?>
                    <span class="bl-pill">共 <?php echo number_format($totalRows); ?> 行</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($files)): ?>
                <div class="text-center py-5">
                    <i class="fa fa-inbox text-secondary mb-2" style="font-size: 2.4rem; display: block;"></i>
                    <p class="text-secondary mt-2 mb-3">暂无备份文件</p>
                    <a href="<?php echo Url::action('System@database'); ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class="fa fa-cloud-arrow-up me-1"></i>前往数据库页备份
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 bl-table">
                        <thead>
                            <tr>
                                <th style="width: 56px;">#</th>
                                <th>文件名</th>
                                <th class="text-end">大小</th>
                                <th class="text-center">表数</th>
                                <th class="text-end">总行数</th>
                                <th>备份时间</th>
                                <th class="text-center" style="width: 200px;">操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($files as $idx => $file): ?>
                            <?php $downloadUrl = Url::action('System@backupDownload', ['filename' => $file['name']]); ?>
                            <tr>
                                <td class="text-secondary"><?php echo $idx + 1; ?></td>
                                <td>
                                    <i class="fa <?php echo !empty($file['compressed']) ? 'fa-file-zipper' : 'fa-file-code'; ?> me-2" style="color:<?php echo !empty($file['compressed']) ? '#d97706' : '#0d6efd'; ?>;"></i>
                                    <span class="bl-file-code"><?php echo e($file['name']); ?></span>
                                    <?php if (!empty($file['compressed'])): ?>
                                    <span class="bl-pill bl-pill-gzip ms-1">GZIP</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <span class="fw-semibold" style="font-variant-numeric:tabular-nums;"><?php echo e($file['size_human'] ?? \zap\util\Fmt::ByteToHuman($file['size'])); ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($file['tables'])): ?>
                                    <span class="bl-pill"><?php echo count($file['tables']); ?></span>
                                    <?php else: ?>
                                    <span class="text-secondary">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <span class="text-secondary" style="font-variant-numeric:tabular-nums;">
                                        <?php echo !empty($file['total_rows']) ? number_format($file['total_rows']) : '—'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-secondary small text-nowrap">
                                        <?php echo e(!empty($file['time']) ? $file['time'] : date('Y-m-d H:i:s', $file['mtime'])); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ($canEdit): ?>
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-2 bl-action-btn"
                                                data-act="restore" data-filename="<?php echo e($file['name']); ?>" title="还原数据库">
                                            <i class="fa fa-rotate-left me-1"></i>还原
                                        </button>
                                        <a href="<?php echo e($downloadUrl); ?>" download
                                           class="btn btn-outline-primary btn-sm bl-icon-btn bl-action-btn"
                                           data-act="download" data-filename="<?php echo e($file['name']); ?>" title="下载">
                                            <i class="fa fa-download"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger btn-sm bl-icon-btn bl-action-btn"
                                                data-act="delete" data-filename="<?php echo e($file['name']); ?>" title="删除">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </div>
                                    <?php else: ?>
                                    <span class="bl-pill">只读</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer bl-footer">
                <i class="fa fa-folder-open me-1"></i>备份目录：<code><?php echo e(var_path('backups/sql')); ?></code>
                <span class="mx-2">|</span>
                <i class="fa fa-circle-info me-1"></i>自动保留最近 <?php echo e(\zapcms\helpers\Database::MAX_BACKUPS); ?> 个备份
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    var busy = false;
    var urls = {
        del: '<?php echo Url::action('System@backupDelete'); ?>',
        restore: '<?php echo Url::action('System@backupRestore'); ?>'
    };

    function toast(msg, ok) {
        ZapToast.alert(msg, {bgColor: ok ? bgSuccess : bgDanger, position: Toast_Pos_Center});
    }

    $(document).off('click.blPage').on('click.blPage', '#backupListCard .bl-action-btn', function (e) {
        var $btn = $(this);
        var act = $btn.attr('data-act');
        var filename = String($btn.attr('data-filename') || '');

        if (act === 'download') {
            return;
        }
        e.preventDefault();

        if (!filename || busy) {
            return;
        }

        if (act === 'delete') {
            Swal.fire({
                icon: 'warning',
                title: '确认删除备份？',
                text: '备份文件「' + filename + '」删除后不可恢复。',
                showCancelButton: true,
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then(function (result) {
                if (!result.isConfirmed || busy) {
                    return;
                }
                busy = true;
                $btn.prop('disabled', true);
                var load = Zap.loading('正在删除...');
                $.ajax({
                    url: urls.del,
                    method: 'post',
                    dataType: 'json',
                    data: {filename: filename}
                }).done(function (data) {
                    if (data && data.code === 0) {
                        toast(data.msg || '删除成功', true);
                        setTimeout(function () { Zap.reload(); }, 600);
                    } else {
                        toast((data && data.msg) ? data.msg : '删除失败', false);
                    }
                }).fail(function () {
                    toast('删除请求失败，请稍后重试', false);
                }).always(function () {
                    load.dispose();
                    $btn.prop('disabled', false);
                    busy = false;
                });
            });
            return;
        }

        if (act === 'restore') {
            Swal.fire({
                icon: 'warning',
                title: '确认还原数据库？',
                text: '将使用备份「' + filename + '」覆盖当前数据库内容，操作耗时较长，请勿中途关闭页面。',
                showCancelButton: true,
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then(function (result) {
                if (!result.isConfirmed || busy) {
                    return;
                }
                busy = true;
                $btn.prop('disabled', true);
                var load = Zap.loading('正在还原数据库，请勿关闭页面...');
                $.ajax({
                    url: urls.restore,
                    method: 'post',
                    dataType: 'json',
                    data: {filename: filename}
                }).done(function (data) {
                    if (data && data.code === 0) {
                        toast(data.msg || '还原成功', true);
                        setTimeout(function () { Zap.reload(); }, 800);
                    } else {
                        Swal.fire({icon: 'error', title: '还原失败', text: (data && data.msg) ? data.msg : '还原失败', confirmButtonColor: '#0d6efd'});
                    }
                }).fail(function () {
                    Swal.fire({icon: 'error', title: '还原失败', text: '网络异常或服务器错误，请检查数据库状态', confirmButtonColor: '#0d6efd'});
                }).always(function () {
                    load.dispose();
                    $btn.prop('disabled', false);
                    busy = false;
                });
            });
        }
    });
})(jQuery);
</script>
