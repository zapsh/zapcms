<?php
/*
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS - All Rights Reserved
 * @author Allen
 * @email zapcms@zap.cn
 * @date 2023/12/27 下午3:27
 * @lastModified 2023/12/27 下午3:27
 *
 */

use zapcms\support\Asset;
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$success_status = '<span class="si-status si-status-ok">Yes</span>';
$error_status   = '<span class="si-status si-status-no">No</span>';

// 数据库驱动
try {
    $dbDriver = \zap\DB::connection()->getAttribute(PDO::ATTR_DRIVER_NAME);
} catch (\Throwable $e) {
    $dbDriver = '未知';
}

// 数据库版本
$dbVersion = '';
try {
    if ($dbDriver === 'mysql') {
        $rows = \zap\DB::select("SELECT VERSION()");
        $dbVersion = $rows[0]['VERSION()'] ?? '';
    } elseif ($dbDriver === 'sqlite') {
        $dbh = new \PDO('sqlite::memory:');
        if ($dbh) {
            $dbVersion = $dbh->query('select sqlite_version()')->fetchColumn(0);
            $dbh = null;
        }
    } elseif ($dbDriver === 'pgsql') {
        $rows = \zap\DB::select("SELECT VERSION()");
        $dbVersion = $rows[0]['version'] ?? '';
    }
} catch (\Throwable $e) {
    $dbVersion = '';
}

// 缓存模块状态
$cacheModules = [
    ['name' => 'APC',     'check' => function_exists('apc_add')],
    ['name' => 'APCu',    'check' => function_exists('apcu_add')],
    ['name' => 'OPcache', 'check' => function_exists('opcache_get_configuration')],
    ['name' => 'Memcache','check' => class_exists('Memcache')],
    ['name' => 'Memcached','check' => class_exists('Memcached')],
    ['name' => 'Redis',   'check' => class_exists('Redis')],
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

.si-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    background: var(--bs-body-bg);
}
.si-card-head {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem;
    padding: .9rem 1.15rem; background: transparent !important; border-bottom: 1px solid var(--bs-border-color);
}
.si-head-left { display: flex; align-items: center; gap: .65rem; font-weight: 600; font-size: .95rem; color: var(--bs-emphasis-color); flex-wrap: wrap; }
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

.si-kv {
    display: flex; align-items: center; justify-content: space-between; gap: 1rem;
    padding: .72rem 1.15rem; border-bottom: 1px solid var(--bs-border-color-translucent);
}
.si-kv:last-child { border-bottom: 0; }
.si-kv-label { font-size: .84rem; color: var(--bs-secondary-color); flex-shrink: 0; }
.si-kv-label i { color: #0d6efd; width: 16px; text-align: center; opacity: .85; }
.si-kv-value { font-size: .85rem; font-weight: 500; color: var(--bs-body-color); text-align: right; word-break: break-all; }

.si-pill {
    display: inline-block; padding: .18rem .65rem; border-radius: 999px;
    font-size: .76rem; font-weight: 500; line-height: 1.4;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color);
}
.si-ext-pill {
    display: inline-flex; align-items: center; padding: .28rem .75rem; border-radius: 999px;
    font-size: .78rem; line-height: 1.4;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); border: 1px solid var(--bs-border-color);
}
.si-ext-pill i { color: #0d6efd; font-size: .7rem; }
.si-status {
    display: inline-flex; align-items: center; gap: .36rem; padding: .18rem .65rem; border-radius: 999px;
    font-size: .75rem; font-weight: 500; line-height: 1.4;
}
.si-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.si-status-ok { background: rgba(25, 135, 84, .1); color: #198754; }
.si-status-no { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.si-status-no-err { background: rgba(220, 53, 69, .1); color: #dc3545; }
</style>

<div class="row g-3 mb-1">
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
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-cube me-2"></i>ZapCMS</span>
                    <span class="si-pill">v<?php echo e(ZAP_CMS_VERSION . '-' . ZAP_CMS_RELEASE_DATE); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-desktop me-2"></i>主机系统</span>
                    <span class="si-kv-value"><?php echo e(php_uname()); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-globe me-2"></i>访问地址</span>
                    <span class="si-kv-value"><?php echo e($_SERVER['HTTP_HOST'] ?? ''); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-server me-2"></i>主机名称</span>
                    <span class="si-kv-value"><?php echo e($_SERVER['SERVER_NAME'] ?? ''); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-network-wired me-2"></i>主机地址</span>
                    <span class="si-kv-value"><?php echo e($_SERVER['SERVER_ADDR'] ?? ''); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-plug me-2"></i>主机端口</span>
                    <span class="si-kv-value"><?php echo e($_SERVER['SERVER_PORT'] ?? ''); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-window-restore me-2"></i>WEB 软件</span>
                    <span class="si-kv-value"><?php echo e($_SERVER['SERVER_SOFTWARE'] ?? ''); ?></span>
                </div>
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
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-code me-2"></i>PHP 版本</span>
                    <span class="si-pill"><?php echo e(PHP_VERSION . ' (' . php_sapi_name() . ')'); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-upload me-2"></i>允许上传文件</span>
                    <span><?php if_else_echo(ini_get('file_uploads'), '<span class="si-status si-status-ok">Yes</span>', '<span class="si-status si-status-no">No</span>'); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-upload me-2"></i>文件上传限制</span>
                    <span class="si-kv-value"><?php echo e(ini_get('upload_max_filesize')); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-paper-plane me-2"></i>表单提交限制</span>
                    <span class="si-kv-value"><?php echo e(ini_get('post_max_size')); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-copy me-2"></i>最大提交数量</span>
                    <span class="si-kv-value"><?php echo e(ini_get('max_file_uploads')); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-microchip me-2"></i>分配内存限制</span>
                    <span class="si-kv-value"><?php echo e(ini_get('memory_limit')); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-image me-2"></i>GD 库支持</span>
                    <?php if (function_exists('gd_info')): ?>
                    <?php $gdInfo = gd_info(); ?>
                    <span class="si-kv-value"><?php echo e(current($gdInfo)); ?></span>
                    <?php else: ?>
                    <span class="si-status si-status-no-err">不支持</span>
                    <?php endif; ?>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-rotate me-2"></i>Curl 支持</span>
                    <span><?php if_else_echo(function_exists('curl_init'), $success_status, $error_status); ?></span>
                </div>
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
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-database me-2"></i>数据库驱动</span>
                    <span class="si-pill text-uppercase"><?php echo e($dbDriver); ?></span>
                </div>
                <?php if (!empty($dbVersion)): ?>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-database me-2"></i>数据库版本</span>
                    <span class="si-kv-value">v<?php echo e($dbVersion); ?></span>
                </div>
                <?php endif; ?>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-shield-halved me-2"></i>OpenSSL</span>
                    <span class="si-kv-value"><?php echo e(defined("OPENSSL_VERSION_TEXT") ? OPENSSL_VERSION_TEXT : '不支持'); ?></span>
                </div>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-plug me-2"></i>PDO 驱动</span>
                    <span class="si-kv-value"><?php echo e(implode(' / ', PDO::getAvailableDrivers())); ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card si-card h-100 mb-0">
            <div class="card-header si-card-head">
                <div class="si-head-left">
                    <span class="si-icon-box"><i class="fa fa-bolt"></i></span>
                    <span>缓存模块支持</span>
                </div>
                <button type="button" class="si-collapse-btn" data-zui-toggle="card-collapse" aria-label="折叠" title="折叠 / 展开">
                    <i data-zui-icon="expand" class="fa fa-plus"></i>
                    <i data-zui-icon="collapse" class="fa fa-minus"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <?php foreach ($cacheModules as $mod): ?>
                <div class="si-kv">
                    <span class="si-kv-label"><i class="fa fa-puzzle-piece me-2"></i><?php echo e($mod['name']); ?></span>
                    <?php if ($mod['check']): ?>
                    <span class="si-status si-status-ok">已安装</span>
                    <?php else: ?>
                    <span class="si-status si-status-no">未安装</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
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
                    <?php $extensions = get_loaded_extensions(); ?>
                    <span class="si-count-pill">共 <?php echo count($extensions); ?> 个</span>
                </div>
                <button type="button" class="si-collapse-btn" data-zui-toggle="card-collapse" aria-label="折叠" title="折叠 / 展开">
                    <i data-zui-icon="expand" class="fa fa-plus"></i>
                    <i data-zui-icon="collapse" class="fa fa-minus"></i>
                </button>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($extensions as $ext): ?>
                    <span class="si-ext-pill"><i class="fa fa-puzzle-piece me-1"></i><?php echo e($ext); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
