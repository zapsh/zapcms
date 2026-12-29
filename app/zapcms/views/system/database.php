<?php
/*
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS - All Rights Reserved
 * @author Allen
 * @email zapcms@zap.cn
 * @date 2023/12/27 下午3:27
 * @lastModified 2023/12/27 下午3:27
 *
 */

use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit  = !empty($can_edit);
$connName = config('database.default');
$driver   = \zap\DB::connection()->driver;

$dbInfoItems = [];
$formatRelPath = static function (string $absPath): string {
    $normPath = str_replace('\\', '/', $absPath);
    $normBase = rtrim(str_replace('\\', '/', base_path()), '/');
    if ($normBase !== '' && stripos($normPath, $normBase . '/') === 0) {
        return substr($normPath, strlen($normBase) + 1);
    }
    return $absPath;
};

if ($driver === 'sqlite') {
    $dsn    = config("database.connections.{$connName}.dsn");
    $dbPath = str_replace('sqlite:', '', $dsn);
    $dbInfoItems[] = ['label' => '数据库路径', 'value' => $formatRelPath($dbPath), 'full_value' => $dbPath, 'icon' => 'fa-folder-open'];
    $dbInfoItems[] = ['label' => '数据库大小', 'value' => \zap\util\FileUtils::sizeOf($dbPath, true), 'full_value' => '', 'icon' => 'fa-hard-drive'];
} elseif ($driver === 'mysql' || $driver === 'mariadb') {
    $host   = config("database.connections.{$connName}.host");
    $dbname = config("database.connections.{$connName}.dbname");
    $dbInfoItems[] = ['label' => '数据库主机', 'value' => $host, 'icon' => 'fa-server'];
    $dbInfoItems[] = ['label' => '数据库名称', 'value' => $dbname, 'icon' => 'fa-database'];
    try {
        $sizeRows = \zap\DB::select(
            "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = :dbname GROUP BY table_schema",
            ['dbname' => $dbname]
        );
        if (!empty($sizeRows)) {
            $dbInfoItems[] = ['label' => '数据库大小', 'value' => $sizeRows[0]['size_mb'] . ' MB', 'icon' => 'fa-hard-drive'];
        }
    } catch (\Throwable $e) {}
}

$tableData = [];
$tablesRaw = \zapcms\support\SysInfo::getDatabaseTableNames();
$sqliteSizes = [];
if ($driver === 'sqlite') {
    try {
        $sizeRows = \zap\DB::select('SELECT name, SUM(pgsize) AS bytes FROM dbstat GROUP BY name');
        foreach ($sizeRows as $sr) {
            $sqliteSizes[(string) ($sr['name'] ?? '')] = (int) ($sr['bytes'] ?? 0);
        }
    } catch (\Throwable $e) {
        $sqliteSizes = [];
    }
}
foreach ($tablesRaw as $name) {
    $name  = (string) $name;
    $entry = ['name' => $name, 'rows' => '', 'size' => ''];

    try {
        if ($driver === 'sqlite') {
            $safeName = str_replace('"', '', $name);
            $cntRows = \zap\DB::select('SELECT COUNT(*) AS c FROM "' . $safeName . '"');
            if (!empty($cntRows)) {
                $entry['rows'] = (int) ($cntRows[0]['c'] ?? 0);
            }
        } else {
            $info = \zap\DB::select("SHOW TABLE STATUS LIKE :tname", ['tname' => $name]);
            if (!empty($info)) {
                $entry['rows'] = (int) ($info[0]['Rows'] ?? 0);
                $size = (int) ($info[0]['Data_length'] ?? 0) + (int) ($info[0]['Index_length'] ?? 0);
                if ($size > 0) {
                    $entry['size'] = \zap\util\Fmt::ByteToHuman($size);
                }
            }
        }
    } catch (\Throwable $e) {}

    if ($driver === 'sqlite' && !empty($sqliteSizes[$name])) {
        $entry['size'] = \zap\util\Fmt::ByteToHuman($sqliteSizes[$name]);
    }

    $tableData[] = $entry;
}

$totalTables = count($tableData);
$hasTableSizes = !empty(array_filter(array_column($tableData, 'size'), static fn($v) => $v !== ''));
$tableColspan = $hasTableSizes ? 4 : 3;
$dbSizeText  = '';
foreach ($dbInfoItems as $infoItem) {
    if ($infoItem['label'] === '数据库大小') {
        $dbSizeText = (string) $infoItem['value'];
        break;
    }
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

.db-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    background: var(--bs-body-bg);
}
.db-card-head {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
    padding: .9rem 1.15rem; background: transparent !important; border-bottom: 1px solid var(--bs-border-color);
}
.db-card-head::before, .db-card-head::after { content: none !important; display: none !important; }
.db-head-left { display: flex; align-items: center; gap: .65rem; font-weight: 600; font-size: .95rem; color: var(--bs-emphasis-color); }
.db-icon-box {
    width: 32px; height: 32px; border-radius: .55rem; flex-shrink: 0;
    background: rgba(13, 110, 253, .1); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .9rem;
}
.db-count-pill {
    display: inline-block; padding: .2rem .65rem; border-radius: 999px;
    font-size: .75rem; font-weight: 500; line-height: 1.4;
    background: rgba(13, 110, 253, .09); color: #0d6efd;
}
.db-pill {
    display: inline-block; padding: .2rem .65rem; border-radius: 999px;
    font-size: .76rem; line-height: 1.4; font-variant-numeric: tabular-nums;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color);
}
.db-kv-row {
    display: flex; align-items: center; justify-content: space-between; gap: 1rem;
    padding: .7rem 1.15rem; border-bottom: 1px solid var(--bs-border-color-translucent);
}
.db-kv-row:last-child { border-bottom: 0; }
.db-kv-label { color: var(--bs-secondary-color); font-size: .84rem; flex-shrink: 0; }
.db-kv-value { font-weight: 500; font-size: .85rem; color: var(--bs-body-color); text-align: right; min-width: 0; overflow-wrap: anywhere; }
.db-kv-value code { font-size: .82rem; background: var(--bs-tertiary-bg); color: var(--bs-body-color); padding: .2rem .5rem; border-radius: .4rem; white-space: nowrap; }
.db-note-box {
    background: var(--bs-tertiary-bg); border-radius: .65rem; padding: .65rem .85rem;
    font-size: .78rem; color: var(--bs-secondary-color); line-height: 1.65; overflow-wrap: anywhere;
}
.db-note-box code { color: var(--bs-body-color); white-space: nowrap; font-size: .76rem; }
.db-filter-group { width: 205px; max-width: 100%; }
#dbTableFilter { font-size: .8rem; border-radius: 999px !important; border-color: var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); padding-left: 2rem; }
#dbTableFilter:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13,110,253,.1); }
.db-filter-group .db-filter-icon { position: absolute; left: .75rem; top: 50%; transform: translateY(-50%); font-size: .74rem; color: var(--bs-secondary-color); pointer-events: none; z-index: 3; }
.db-filter-wrap { position: relative; }
.db-table { --bs-table-bg: transparent; }
.db-table thead th {
    background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    font-weight: 500; font-size: .8rem; white-space: nowrap;
    border-bottom: 1px solid var(--bs-border-color);
}
.db-table > :not(caption) > * > * { padding: .68rem 1rem; border-color: var(--bs-border-color); }
.db-table code {
    background: var(--bs-tertiary-bg); color: var(--bs-body-color);
    padding: .2rem .5rem; border-radius: .4rem; font-size: .8rem;
}
</style>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card db-card h-100">
            <div class="card-header db-card-head">
                <div class="db-head-left">
                    <span class="db-icon-box"><i class="fa fa-database"></i></span>
                    <span>数据库连接信息</span>
                </div>
                <span class="db-count-pill text-uppercase"><?php echo e($driver); ?></span>
            </div>
            <div class="card-body p-0">
                <div class="db-kv-row">
                    <span class="db-kv-label"><i class="fa fa-plug me-2"></i>数据库驱动</span>
                    <span class="db-pill text-uppercase"><?php echo e($driver); ?></span>
                </div>
                <?php foreach ($dbInfoItems as $item): ?>
                <div class="db-kv-row">
                    <span class="db-kv-label"><i class="fa <?php echo e($item['icon']); ?> me-2"></i><?php echo e($item['label']); ?></span>
                    <?php if (!empty($item['full_value'])): ?>
                    <span class="db-kv-value" title="<?php echo e($item['full_value']); ?>"><code><?php echo e($item['value']); ?></code></span>
                    <?php else: ?>
                    <span class="db-kv-value"><?php echo e($item['value']); ?></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card db-card h-100">
            <div class="card-header db-card-head">
                <div class="db-head-left">
                    <span class="db-icon-box"><i class="fa fa-cloud-arrow-up"></i></span>
                    <span>备份与还原</span>
                </div>
                <a href="<?php echo Url::action('System@backupList'); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="fa fa-clock-rotate-left me-1"></i>备份历史
                </a>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <p class="mb-2 fw-semibold" style="font-size:.92rem;">数据库备份与还原</p>
                    <p class="text-secondary small mb-3">将数据库结构和数据导出为 SQL 备份文件，历史备份可在备份历史中下载或还原。</p>
                    <?php if ($canEdit): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary rounded-pill px-3" id="btnBackup">
                            <i class="fa fa-cloud-arrow-up me-1"></i><span>立即备份</span>
                        </button>
                        <button type="button" class="btn btn-outline-primary rounded-pill px-3" id="btnBackupData">
                            <i class="fa fa-table me-1"></i><span>仅备份数据</span>
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="db-note-box mb-0">
                        <i class="fa fa-circle-info me-1" style="color:#0d6efd;"></i>
                        当前账号仅有查看权限，备份操作需要数据库管理编辑权限；您仍可查看备份历史。
                    </div>
                    <?php endif; ?>
                </div>
                <div class="db-note-box mt-3">
                    <i class="fa fa-folder-open me-1"></i>备份路径：<code title="<?php echo e(var_path('backups/sql')); ?>"><?php echo e($formatRelPath(var_path('backups/sql'))); ?></code>
                    <span class="mx-1">·</span>自动保留最近 <?php echo e(\zapcms\helpers\Database::MAX_BACKUPS); ?> 个备份
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card db-card mb-3">
            <div class="card-header db-card-head">
                <div class="db-head-left">
                    <span class="db-icon-box"><i class="fa fa-table-list"></i></span>
                    <span>数据库表</span>
                    <span class="db-count-pill">共 <?php echo e($totalTables); ?> 张表</span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <?php if ($totalTables > 0): ?>
                    <div class="db-filter-wrap db-filter-group">
                        <i class="fa fa-magnifying-glass db-filter-icon"></i>
                        <input type="search" id="dbTableFilter" class="form-control form-control-sm" placeholder="筛选表名…" aria-label="筛选表名">
                    </div>
                    <?php endif; ?>
                    <?php if ($dbSizeText !== ''): ?>
                    <span class="db-pill">总占用 <?php echo e($dbSizeText); ?></span>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" id="btnRefreshTables">
                        <i class="fa fa-rotate me-1"></i>刷新
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 db-table">
                        <thead>
                            <tr>
                                <th style="width: 64px;">#</th>
                                <th>表名</th>
                                <th class="text-end" <?php echo $hasTableSizes ? '' : 'style="width: 140px;"'; ?>>行数</th>
                                <?php if ($hasTableSizes): ?>
                                <th class="text-end">数据大小</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody id="dbTableBody">
                            <?php if (empty($tableData)): ?>
                            <tr>
                                <td colspan="<?php echo (int) $tableColspan; ?>" class="text-center text-secondary py-5">
                                    <i class="fa fa-inbox mb-2" style="font-size: 1.8rem; display: block;"></i>
                                    暂无数据表
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($tableData as $idx => $table): ?>
                            <tr data-table-name="<?php echo e(strtolower($table['name'])); ?>">
                                <td class="text-secondary"><?php echo $idx + 1; ?></td>
                                <td><code><?php echo e($table['name']); ?></code></td>
                                <td class="text-end">
                                    <?php if ($table['rows'] !== ''): ?>
                                    <span class="db-pill"><?php echo number_format($table['rows']); ?> 行</span>
                                    <?php else: ?>
                                    <span class="text-secondary">—</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($hasTableSizes): ?>
                                <td class="text-end">
                                    <?php if ($table['size'] !== ''): ?>
                                    <span class="fw-semibold" style="font-variant-numeric:tabular-nums;"><?php echo e($table['size']); ?></span>
                                    <?php else: ?>
                                    <span class="text-secondary">—</span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                            <tr id="dbTableFilterEmpty" class="d-none">
                                <td colspan="<?php echo (int) $tableColspan; ?>" class="text-center text-secondary py-4">
                                    <i class="fa fa-magnifying-glass-minus mb-2" style="font-size: 1.4rem; display: block;"></i>
                                    没有匹配的表名
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    var busy = false;
    var urls = {
        backup: '<?php echo Url::action('System@backup'); ?>',
        backupData: '<?php echo Url::action('System@backupData'); ?>'
    };
    var maxBackups = <?php echo (int) \zapcms\helpers\Database::MAX_BACKUPS; ?>;

    function toast(msg, ok) {
        ZapToast.alert(msg, {bgColor: ok ? bgSuccess : bgDanger, position: Toast_Pos_Center});
    }

    function runBackup($btn, url, loadingText) {
        if (busy) {
            return;
        }
        busy = true;
        var original = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i><span>处理中...</span>');
        var load = Zap.loading(loadingText);

        $.ajax({
            url: url,
            method: 'post',
            dataType: 'json'
        }).done(function (data) {
            if (data && data.code === 0) {
                var msg = data.msg || '备份成功';
                if (url === urls.backup) {
                    msg += '（仅保留最近 ' + maxBackups + ' 个）';
                }
                toast(msg, true);
            } else {
                toast((data && data.msg) ? data.msg : '备份失败', false);
            }
        }).fail(function () {
            toast('备份请求失败，请稍后重试', false);
        }).always(function () {
            load.dispose();
            $btn.prop('disabled', false).html(original);
            busy = false;
        });
    }

    $(document)
        .off('click.dbPage')
        .on('click.dbPage', '#btnBackup', function () {
            runBackup($(this), urls.backup, '正在备份数据库，请稍后...');
        })
        .on('click.dbPage', '#btnBackupData', function () {
            runBackup($(this), urls.backupData, '正在备份数据，请稍后...');
        })
        .on('input.dbPage', '#dbTableFilter', function () {
            var kw = String($(this).val() || '').trim().toLowerCase();
            var $rows = $('#dbTableBody tr[data-table-name]');
            var visible = 0;
            $rows.each(function () {
                var match = kw === '' || String($(this).attr('data-table-name')).indexOf(kw) !== -1;
                $(this).toggle(match);
                if (match) { visible++; }
            });
            $('#dbTableFilterEmpty').toggleClass('d-none', visible > 0);
            var $pill = $('#dbTableBody').closest('.db-card').find('.db-head-left .db-count-pill');
            $pill.text(kw === '' ? '共 ' + $rows.length + ' 张表' : '匹配 ' + visible + ' / 共 ' + $rows.length + ' 张表');
        })
        .on('click.dbPage', '#btnRefreshTables', function () {
            if (!busy) {
                Zap.reload();
            }
        });
})(jQuery);
</script>
