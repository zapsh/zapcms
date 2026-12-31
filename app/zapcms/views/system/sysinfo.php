<?php
/*
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS - All Rights Reserved
 * @author Allen
 * @email zapcms@zap.cn
 * @date 2023/12/27 下午3:27
 * @lastModified 2023/12/27 下午3:27
 *
 */

use zapcms\support\SysInfo;
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$sysinfo    = (isset($sysinfo) && is_array($sysinfo)) ? $sysinfo : SysInfo::collect();
$cms        = $sysinfo['cms'];
$overview   = $sysinfo['overview'];
$serverItems = $sysinfo['server'];
$disk       = $sysinfo['disk'];
$phpItems   = $sysinfo['php'];
$phpExt     = $sysinfo['php_ext'];
$database   = $sysinfo['database'];
$cache      = $sysinfo['cache'];
$extensions = $sysinfo['extensions'];

$cacheOkCount = 0;
foreach ($cache['modules'] as $mod) {
    if (($mod['state'] ?? '') === 'ok') {
        $cacheOkCount++;
    }
}

$dbRows = [
    ['label' => '数据库驱动', 'icon' => 'fa-database', 'kind' => 'pill', 'value' => strtoupper((string) $database['driver'])],
];
if (!empty($database['version'])) {
    $dbRows[] = ['label' => '数据库版本', 'icon' => 'fa-database', 'kind' => 'text', 'value' => 'v' . $database['version']];
}
if (!empty($database['name'])) {
    $dbRows[] = [
        'label' => '数据库位置',
        'icon'  => 'fa-folder-open',
        'kind'  => 'code',
        'value' => (string) $database['name'],
        'title' => (string) ($database['name_title'] ?: $database['name']),
    ];
}
if (!empty($database['size'])) {
    $dbRows[] = ['label' => '数据库大小', 'icon' => 'fa-hard-drive', 'kind' => 'text', 'value' => (string) $database['size']];
}
$dbRows[] = ['label' => '数据表数量', 'icon' => 'fa-table-list', 'kind' => 'pill', 'value' => (string) (int) $database['table_count'] . ' 张'];
$dbRows[] = ['label' => 'PDO 驱动', 'icon' => 'fa-plug', 'kind' => 'text', 'value' => (string) $database['pdo_drivers']];

// 复制报告纯文本
$reportLines = [];
$reportLines[] = 'ZAP CMS v' . $cms['version'] . ' (' . $cms['release_date'] . ')';
$reportLines[] = '';
$reportLines[] = '[服务器信息]';
foreach ($serverItems as $item) {
    $reportLines[] = $item['label'] . ': ' . $item['value'];
}
if (!empty($disk['available'])) {
    $reportLines[] = '磁盘空间: ' . $disk['used_human'] . ' / ' . $disk['total_human'] . '（' . $disk['percent'] . '%，剩余 ' . $disk['free_human'] . '）';
}
$reportLines[] = '';
$reportLines[] = '[PHP 环境]';
foreach ($phpItems as $item) {
    $reportLines[] = $item['label'] . ': ' . $item['value'];
}
foreach ($phpExt as $ext) {
    $reportLines[] = $ext['name'] . ': ' . $ext['value'];
}
$reportLines[] = '';
$reportLines[] = '[数据库]';
foreach ($dbRows as $item) {
    $reportLines[] = $item['label'] . ': ' . $item['value'];
}
$reportLines[] = '';
$reportLines[] = '[缓存模块]';
$reportLines[] = '当前缓存驱动: ' . $cache['driver'] . '（' . ($overview['cache_ok'] ? '已启用' : '已禁用') . '）';
foreach ($cache['modules'] as $mod) {
    $reportLines[] = $mod['name'] . ': ' . $mod['label'] . (!empty($mod['detail']) ? ' ' . $mod['detail'] : '');
}
$reportLines[] = '';
$reportLines[] = '[已加载 PHP 模块 (' . count($extensions) . ')]';
$reportLines[] = implode(', ', $extensions);
$reportText = implode("\n", $reportLines);

$stateClass = static function (string $state): string {
    if ($state === 'ok') {
        return 'si-status-ok';
    }
    if ($state === 'warn') {
        return 'si-status-warn';
    }
    if ($state === 'danger') {
        return 'si-status-danger';
    }
    return 'si-status-no';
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

.si-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    background: var(--bs-body-bg);
}
.si-card-head {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
    padding: .9rem 1.15rem; background: transparent !important; border-bottom: 1px solid var(--bs-border-color);
}
.si-card-head::before, .si-card-head::after { content: none !important; display: none !important; }
.si-head-left { display: flex; align-items: center; gap: .65rem; font-weight: 600; font-size: .95rem; color: var(--bs-emphasis-color); flex-wrap: wrap; min-width: 0; }
.si-head-right { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
.si-icon-box {
    width: 32px; height: 32px; border-radius: .55rem; flex-shrink: 0;
    background: rgba(13, 110, 253, .1); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .9rem;
}
.si-count-pill {
    display: inline-block; padding: .2rem .65rem; border-radius: 999px;
    font-size: .75rem; font-weight: 500; line-height: 1.4;
    background: rgba(13, 110, 253, .09); color: #0d6efd;
}
.si-collapse-btn {
    width: 28px; height: 28px; padding: 0; border: 0; border-radius: .45rem;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
    display: inline-flex; align-items: center; justify-content: center; font-size: .8rem;
}
.si-collapse-btn:hover { background: rgba(13, 110, 253, .08); color: #0d6efd; }

/* 环境概览 */
.si-overview { background-image: linear-gradient(135deg, rgba(13, 110, 253, .06), rgba(13, 110, 253, 0) 55%); }
.si-overview .card-body { padding: 1rem 1.15rem; }
.si-ov-row { display: flex; align-items: center; gap: 1rem 1.25rem; flex-wrap: wrap; }
.si-ov-brand { display: flex; align-items: center; gap: .75rem; min-width: 0; flex-shrink: 0; }
.si-ov-logo {
    width: 44px; height: 44px; border-radius: .75rem; flex-shrink: 0;
    background: linear-gradient(135deg, #0d6efd, #4d9fff); color: #fff;
    display: inline-flex; align-items: center; justify-content: center; font-size: 1.1rem;
    box-shadow: 0 4px 12px rgba(13, 110, 253, .28);
}
.si-ov-title { display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; font-size: 1.02rem; font-weight: 600; color: var(--bs-emphasis-color); line-height: 1.3; }
.si-ov-ver { padding: .12rem .55rem; border-radius: 999px; font-size: .72rem; font-weight: 500; background: rgba(13, 110, 253, .1); color: #0d6efd; }
.si-ov-sub { font-size: .78rem; color: var(--bs-secondary-color); margin-top: .15rem; }
.si-ov-chips { display: flex; align-items: center; flex-wrap: wrap; gap: .4rem; flex: 1 1 320px; min-width: 0; }
.si-ov-chip {
    display: inline-flex; align-items: center; gap: .38rem; padding: .28rem .7rem;
    border-radius: 999px; font-size: .77rem; line-height: 1.4; font-weight: 500;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); border: 1px solid var(--bs-border-color);
    white-space: nowrap;
}
.si-ov-chip i { color: #0d6efd; font-size: .72rem; }
.si-ov-chip-muted { color: var(--bs-secondary-color); }
.si-ov-chip-muted i { color: var(--bs-secondary-color); }
.si-ov-actions { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; margin-left: auto; }

/* 键值行 */
.si-kv {
    display: flex; align-items: center; justify-content: space-between; gap: .5rem 1rem; flex-wrap: wrap;
    padding: .72rem 1.15rem; border-bottom: 1px solid var(--bs-border-color-translucent);
}
.si-kv:last-child { border-bottom: 0; }
.si-kv-block { display: block; }
.si-kv-label { font-size: .84rem; color: var(--bs-secondary-color); flex-shrink: 0; }
.si-kv-label i { color: #0d6efd; width: 16px; text-align: center; opacity: .85; }
.si-kv-value { font-size: .85rem; font-weight: 500; color: var(--bs-body-color); text-align: right; min-width: 0; overflow-wrap: anywhere; }
.si-code {
    display: inline-block; max-width: 100%; padding: .18rem .5rem; border-radius: .4rem;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color);
    font-size: .8rem; overflow-wrap: anywhere;
}

.si-pill {
    display: inline-block; padding: .18rem .65rem; border-radius: 999px;
    font-size: .76rem; font-weight: 500; line-height: 1.4;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color);
}
.si-status {
    display: inline-flex; align-items: center; gap: .36rem; padding: .18rem .65rem; border-radius: 999px;
    font-size: .75rem; font-weight: 500; line-height: 1.4; white-space: nowrap;
}
.si-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.si-status-ok { background: rgba(25, 135, 84, .1); color: #198754; }
.si-status-no { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.si-status-warn { background: rgba(253, 126, 20, .12); color: #e8590c; }
.si-status-danger { background: rgba(220, 53, 69, .1); color: #dc3545; }

/* 进度条 */
.si-progress-head { display: flex; align-items: center; justify-content: space-between; gap: .35rem .75rem; flex-wrap: wrap; margin-bottom: .45rem; }
.si-progress-text { font-size: .8rem; font-weight: 500; color: var(--bs-body-color); font-variant-numeric: tabular-nums; }
.si-progress-text small { font-weight: 400; color: var(--bs-secondary-color); }
.si-progress { height: 6px; border-radius: 999px; background: var(--bs-tertiary-bg); overflow: hidden; }
.si-progress-bar { height: 100%; border-radius: inherit; background: #0d6efd; transition: width .3s ease; }
.si-progress-bar.si-progress-warn { background: #fd7e14; }
.si-progress-bar.si-progress-danger { background: #dc3545; }

/* PHP 扩展支持条 */
.si-ext-strip {
    display: flex; align-items: center; flex-wrap: wrap; gap: .45rem;
    padding: .75rem 1.15rem; border-top: 1px solid var(--bs-border-color); background: var(--bs-tertiary-bg);
    border-radius: 0 0 .85rem .85rem;
}
.si-ext-strip-title { font-size: .78rem; color: var(--bs-secondary-color); margin-right: .15rem; }
.si-ext-chip {
    display: inline-flex; align-items: center; gap: .35rem; padding: .22rem .65rem;
    border-radius: 999px; font-size: .76rem; line-height: 1.4;
    background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); color: var(--bs-body-color);
    max-width: 100%;
}
.si-ext-chip i { font-size: .72rem; color: var(--bs-secondary-color); }
.si-ext-chip-ok i { color: #198754; }
.si-ext-chip-no i { color: #dc3545; }
.si-ext-chip-meta { color: var(--bs-secondary-color); font-size: .72rem; overflow-wrap: anywhere; }

/* 缓存模块 */
.si-mod-ver { font-size: .76rem; color: var(--bs-secondary-color); margin-right: .5rem; font-variant-numeric: tabular-nums; }
.si-card-foot {
    padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color);
    font-size: .78rem; color: var(--bs-secondary-color); line-height: 1.7;
    background: var(--bs-tertiary-bg); border-radius: 0 0 .85rem .85rem;
}
.si-card-foot code { color: var(--bs-body-color); font-size: .76rem; }
.si-card-foot a { color: #0d6efd; text-decoration: none; }
.si-card-foot a:hover { text-decoration: underline; }

/* 已加载模块筛选 */
.si-filter-wrap { position: relative; }
.si-filter-group { width: 205px; max-width: 100%; }
#siExtFilter { font-size: .8rem; border-radius: 999px !important; border-color: var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); padding-left: 2rem; height: 32px; }
#siExtFilter:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .1); }
.si-filter-icon { position: absolute; left: .75rem; top: 50%; transform: translateY(-50%); font-size: .74rem; color: var(--bs-secondary-color); pointer-events: none; z-index: 3; }
.si-ext-grid { display: flex; flex-wrap: wrap; gap: .5rem; }
.si-ext-pill {
    display: inline-flex; align-items: center; padding: .28rem .75rem; border-radius: 999px;
    font-size: .78rem; line-height: 1.4;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); border: 1px solid var(--bs-border-color);
}
.si-ext-pill i { color: #0d6efd; font-size: .7rem; }
.si-empty { text-align: center; color: var(--bs-secondary-color); padding: 2rem 0; font-size: .84rem; }
.si-empty i { display: block; font-size: 1.4rem; margin-bottom: .5rem; }
</style>

<div class="card si-card si-overview mb-3">
    <div class="card-body">
        <div class="si-ov-row">
            <div class="si-ov-brand">
                <span class="si-ov-logo"><i class="fa fa-server"></i></span>
                <div>
                    <div class="si-ov-title">
                        ZAP CMS
                        <span class="si-ov-ver">v<?php echo e($cms['version']); ?></span>
                    </div>
                    <div class="si-ov-sub">运行环境与配置概览 · 发布 <?php echo e($cms['release_date']); ?></div>
                </div>
            </div>
            <div class="si-ov-chips">
                <span class="si-ov-chip" title="PHP <?php echo e($overview['php_sapi']); ?>"><i class="fa fa-code"></i>PHP <?php echo e($overview['php_version']); ?></span>
                <span class="si-ov-chip" title="数据库版本与表数量"><i class="fa fa-database"></i><?php echo e($overview['db_label']); ?></span>
                <span class="si-ov-chip"><i class="fa fa-table"></i><?php echo e((string) $overview['db_tables']); ?> 张表</span>
                <span class="si-ov-chip<?php echo $overview['cache_ok'] ? '' : ' si-ov-chip-muted'; ?>" title="站点缓存驱动与状态"><i class="fa fa-bolt"></i>缓存 <?php echo e($overview['cache_driver']); ?> · <?php echo $overview['cache_ok'] ? '已启用' : '已禁用'; ?></span>
                <?php if (!empty($overview['disk_ok'])): ?>
                <span class="si-ov-chip" title="磁盘已用空间"><i class="fa fa-hard-drive"></i>磁盘 <?php echo e((string) $overview['disk_percent']); ?>%</span>
                <?php endif; ?>
            </div>
            <div class="si-ov-actions">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="btnSiCopy">
                    <i class="fa fa-copy me-1"></i>复制报告
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" id="btnSiRefresh">
                    <i class="fa fa-rotate me-1"></i>刷新
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card si-card h-100 mb-0">
            <div class="card-header si-card-head">
                <div class="si-head-left">
                    <span class="si-icon-box"><i class="fa fa-server"></i></span>
                    <span>服务器基本信息</span>
                </div>
                <button type="button" class="si-collapse-btn" data-zui-toggle="card-collapse" aria-label="折叠" title="折叠 / 展开">
                    <i data-zui-icon="expand" class="fa fa-plus"></i>
                    <i data-zui-icon="collapse" class="fa fa-minus"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <?php foreach ($serverItems as $item): ?>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa <?php echo e($item['icon']); ?> me-2"></i><?php echo e($item['label']); ?></span>
                    <?php if (($item['kind'] ?? 'text') === 'pill'): ?>
                    <span class="si-pill"<?php echo !empty($item['title']) ? ' title="' . e($item['title']) . '"' : ''; ?>><?php echo e($item['value']); ?></span>
                    <?php else: ?>
                    <span class="si-kv-value"<?php echo !empty($item['title']) ? ' title="' . e($item['title']) . '"' : ''; ?>><?php echo e($item['value']); ?></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php if (!empty($disk['available'])): ?>
                <div class="si-kv si-kv-block">
                    <div class="si-progress-head">
                        <span class="si-kv-label"><i class="fa fa-hard-drive me-2"></i>磁盘空间</span>
                        <span class="si-progress-text">
                            <?php echo e($disk['used_human']); ?> / <?php echo e($disk['total_human']); ?>
                            <small>(<?php echo e((string) $disk['percent']); ?>% · 剩余 <?php echo e($disk['free_human']); ?>)</small>
                        </span>
                    </div>
                    <div class="si-progress" role="progressbar" aria-label="磁盘使用率" aria-valuenow="<?php echo e((string) $disk['percent']); ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="si-progress-bar<?php echo $disk['state'] === 'ok' ? '' : ' si-progress-' . e($disk['state']); ?>" style="width: <?php echo e((string) $disk['percent']); ?>%"></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card si-card h-100 mb-0">
            <div class="card-header si-card-head">
                <div class="si-head-left">
                    <span class="si-icon-box"><i class="fa fa-code"></i></span>
                    <span>PHP 环境信息</span>
                </div>
                <button type="button" class="si-collapse-btn" data-zui-toggle="card-collapse" aria-label="折叠" title="折叠 / 展开">
                    <i data-zui-icon="expand" class="fa fa-plus"></i>
                    <i data-zui-icon="collapse" class="fa fa-minus"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <?php foreach ($phpItems as $item): ?>
                    <?php if (($item['kind'] ?? 'text') === 'progress'): ?>
                    <div class="si-kv si-kv-block">
                        <div class="si-progress-head">
                            <span class="si-kv-label"><i class="fa <?php echo e($item['icon']); ?> me-2"></i><?php echo e($item['label']); ?></span>
                            <span class="si-progress-text">
                                <?php echo e($item['value']); ?>
                                <small>(<?php echo $item['percent'] === null ? '不限制' : e((string) $item['percent']) . '%'; ?> · <?php echo e($item['sub']); ?>)</small>
                            </span>
                        </div>
                        <div class="si-progress" role="progressbar" aria-label="当前内存占用" aria-valuenow="<?php echo e((string) ($item['percent'] ?? 0)); ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="si-progress-bar" style="width: <?php echo e((string) min(100, (float) ($item['percent'] ?? 0))); ?>%"></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="si-kv">
                        <span class="si-kv-label"><i class="fa <?php echo e($item['icon']); ?> me-2"></i><?php echo e($item['label']); ?></span>
                        <?php if (($item['kind'] ?? 'text') === 'pill'): ?>
                        <span class="si-pill"><?php echo e($item['value']); ?></span>
                        <?php elseif (($item['kind'] ?? 'text') === 'status'): ?>
                        <span class="si-status <?php echo $stateClass((string) ($item['state'] ?? 'no')); ?>"><?php echo e($item['value']); ?></span>
                        <?php else: ?>
                        <span class="si-kv-value"><?php echo e($item['value']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="si-ext-strip">
                <span class="si-ext-strip-title">环境支持</span>
                <?php foreach ($phpExt as $ext): ?>
                <span class="si-ext-chip si-ext-chip-<?php echo e($ext['state']); ?>"<?php echo !empty($ext['title']) ? ' title="' . e($ext['title']) . '"' : ''; ?>>
                    <i class="fa <?php echo e($ext['icon']); ?>"></i>
                    <span><?php echo e($ext['name']); ?></span>
                    <span class="si-ext-chip-meta"><?php echo e($ext['value']); ?></span>
                </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card si-card h-100 mb-0">
            <div class="card-header si-card-head">
                <div class="si-head-left">
                    <span class="si-icon-box"><i class="fa fa-database"></i></span>
                    <span>数据库信息</span>
                </div>
                <button type="button" class="si-collapse-btn" data-zui-toggle="card-collapse" aria-label="折叠" title="折叠 / 展开">
                    <i data-zui-icon="expand" class="fa fa-plus"></i>
                    <i data-zui-icon="collapse" class="fa fa-minus"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <?php foreach ($dbRows as $item): ?>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa <?php echo e($item['icon']); ?> me-2"></i><?php echo e($item['label']); ?></span>
                    <?php if (($item['kind'] ?? 'text') === 'pill'): ?>
                    <span class="si-pill text-uppercase"><?php echo e($item['value']); ?></span>
                    <?php elseif (($item['kind'] ?? 'text') === 'code'): ?>
                    <span class="si-kv-value"<?php echo !empty($item['title']) ? ' title="' . e($item['title']) . '"' : ''; ?>><code class="si-code"><?php echo e($item['value']); ?></code></span>
                    <?php else: ?>
                    <span class="si-kv-value"><?php echo e($item['value']); ?></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card si-card h-100 mb-0">
            <div class="card-header si-card-head">
                <div class="si-head-left">
                    <span class="si-icon-box"><i class="fa fa-bolt"></i></span>
                    <span>缓存模块支持</span>
                    <span class="si-count-pill">可用 <?php echo (int) $cacheOkCount; ?> / <?php echo count($cache['modules']); ?></span>
                </div>
                <button type="button" class="si-collapse-btn" data-zui-toggle="card-collapse" aria-label="折叠" title="折叠 / 展开">
                    <i data-zui-icon="expand" class="fa fa-plus"></i>
                    <i data-zui-icon="collapse" class="fa fa-minus"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <?php foreach ($cache['modules'] as $mod): ?>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-puzzle-piece me-2"></i><?php echo e($mod['name']); ?></span>
                    <span class="si-kv-value">
                        <?php if (!empty($mod['detail'])): ?>
                        <span class="si-mod-ver"><?php echo e($mod['detail']); ?></span>
                        <?php endif; ?>
                        <span class="si-status <?php echo $stateClass((string) $mod['state']); ?>"><?php echo e($mod['label']); ?></span>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="si-card-foot">
                <i class="fa fa-circle-info me-1" style="color:#0d6efd;"></i>
                当前站点缓存驱动 <code><?php echo e($cache['driver']); ?></code>（<?php echo $overview['cache_ok'] ? '已启用' : '已禁用'; ?>），可在
                <a href="<?php echo Url::action('System@cache'); ?>">缓存管理</a> 中调整。
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card si-card mb-3">
            <div class="card-header si-card-head">
                <div class="si-head-left">
                    <span class="si-icon-box"><i class="fa fa-puzzle-piece"></i></span>
                    <span>已加载 PHP 模块</span>
                    <span class="si-count-pill" id="siExtCount">共 <?php echo count($extensions); ?> 个</span>
                </div>
                <div class="si-head-right">
                    <div class="si-filter-wrap si-filter-group">
                        <i class="fa fa-magnifying-glass si-filter-icon"></i>
                        <input type="search" id="siExtFilter" class="form-control form-control-sm" placeholder="筛选模块名…" aria-label="筛选 PHP 模块">
                    </div>
                    <button type="button" class="si-collapse-btn" data-zui-toggle="card-collapse" aria-label="折叠" title="折叠 / 展开">
                        <i data-zui-icon="expand" class="fa fa-plus"></i>
                        <i data-zui-icon="collapse" class="fa fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($extensions)): ?>
                <div class="si-empty">
                    <i class="fa fa-inbox"></i>
                    <p class="mb-0">未读取到已加载的 PHP 模块</p>
                </div>
                <?php else: ?>
                <div class="si-ext-grid" id="siExtList">
                    <?php foreach ($extensions as $ext): ?>
                    <span class="si-ext-pill" data-ext="<?php echo e(strtolower($ext)); ?>">
                        <i class="fa fa-puzzle-piece me-1"></i><?php echo e($ext); ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <div class="si-empty d-none" id="siExtEmpty">
                    <i class="fa fa-magnifying-glass-minus"></i>
                    <p class="mb-0">没有匹配的 PHP 模块，请尝试其它关键词</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<textarea id="siReportText" class="d-none" readonly aria-hidden="true"><?php echo e($reportText); ?></textarea>

<script>
(function ($) {
    'use strict';

    function legacyCopyText(text) {
        return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (e) {
                ok = false;
            }
            document.body.removeChild(ta);
            if (ok) {
                resolve();
            } else {
                reject(new Error('copy failed'));
            }
        });
    }

    function copyText(text) {
        if (!text) {
            return Promise.reject(new Error('empty'));
        }
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).catch(function () {
                return legacyCopyText(text);
            });
        }
        return legacyCopyText(text);
    }

    function toast(msg, ok) {
        if (typeof ZapToast !== 'undefined' && typeof ZapToast.alert === 'function') {
            var okColor = (typeof bgSuccess !== 'undefined') ? bgSuccess : '#198754';
            var errColor = (typeof bgDanger !== 'undefined') ? bgDanger : '#dc3545';
            var pos = (typeof Toast_Pos_Center !== 'undefined') ? Toast_Pos_Center : 'center';
            ZapToast.alert(msg, { bgColor: ok ? okColor : errColor, position: pos });
        }
    }

    $(document)
        .off('.siPage')
        .on('click.siPage', '#btnSiCopy', function () {
            var $btn = $(this);
            if ($btn.data('busy')) {
                return;
            }
            $btn.data('busy', true);
            copyText(String($('#siReportText').val() || '')).then(function () {
                $btn.data('busy', false);
                toast('已复制服务器环境信息', true);
            }, function () {
                $btn.data('busy', false);
                toast('复制失败，请手动重试', false);
            });
        })
        .on('click.siPage', '#btnSiRefresh', function () {
            if (typeof Zap !== 'undefined' && typeof Zap.reload === 'function') {
                Zap.reload();
            } else {
                window.location.reload();
            }
        })
        .on('input.siPage', '#siExtFilter', function () {
            var kw = String($(this).val() || '').trim().toLowerCase();
            var $pills = $('#siExtList .si-ext-pill');
            var visible = 0;
            $pills.each(function () {
                var match = kw === '' || String($(this).attr('data-ext') || '').indexOf(kw) !== -1;
                $(this).toggleClass('d-none', !match);
                if (match) {
                    visible++;
                }
            });
            $('#siExtEmpty').toggleClass('d-none', visible > 0);
            $('#siExtCount').text(kw === '' ? '共 ' + $pills.length + ' 个' : '匹配 ' + visible + ' / 共 ' + $pills.length + ' 个');
        });
})(jQuery);
</script>
