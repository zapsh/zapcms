<?php
/*
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS
 */

register_scripts(base_url('/assets/plugins/zapuploader.js'));
IS_AJAX !== true && $this->layout('layouts/common');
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

.theme-setting-wrap .card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem !important;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .03) !important;
    background: var(--bs-body-bg);
    overflow: hidden;
}
.theme-setting-wrap .card-outline,
.theme-setting-wrap .card-success,
.theme-setting-wrap .card-primary { border-top-width: 1px !important; border-top-color: var(--bs-border-color) !important; }
.theme-setting-wrap .card-header {
    background: var(--bs-body-bg) !important;
    border-bottom: 1px solid var(--bs-border-color) !important;
    padding: .8rem 1.15rem !important;
}
.theme-setting-wrap .card-header::before,
.theme-setting-wrap .card-header::after { display: none !important; }
.theme-setting-wrap .card-header .card-title { font-size: .9rem; font-weight: 600; color: var(--bs-emphasis-color); float: none; }
.theme-setting-wrap .card-header .card-tools { float: right; }
.theme-setting-wrap .card-header .btn-success { background: #0d6efd !important; border-color: #0d6efd !important; border-radius: 999px; }
.theme-setting-wrap .tab-content.bg-white,
.theme-setting-wrap .tab-content { background: var(--bs-body-bg) !important; }
.theme-setting-wrap .list-group-item.active {
    background: rgba(13, 110, 253, .08) !important;
    border-color: transparent !important;
    color: #0d6efd !important;
    font-weight: 600;
}
.theme-setting-wrap .list-group-item.active i { color: #0d6efd !important; }
.theme-setting-wrap .nav-tabs { border-bottom-color: var(--bs-border-color); }
.theme-setting-wrap .nav-tabs .nav-link { color: var(--bs-secondary-color); border-radius: .5rem .5rem 0 0; font-size: .86rem; }
.theme-setting-wrap .nav-tabs .nav-link.active { color: #0d6efd; background: transparent; border-bottom-color: #0d6efd; font-weight: 600; }
.theme-setting-wrap .service-row { border-radius: .65rem !important; border-color: var(--bs-border-color) !important; background: var(--bs-tertiary-bg) !important; }
.theme-setting-wrap .callout-info,
.theme-setting-wrap .callout.callout-info { background: rgba(13, 110, 253, .06) !important; border-color: rgba(13, 110, 253, .18) !important; color: var(--bs-body-color) !important; border-radius: .65rem; }
.theme-setting-wrap .callout-info h5 { color: #0d6efd !important; font-size: .92rem; }
.theme-setting-wrap .callout-info code { color: var(--bs-secondary-color); }
.theme-setting-wrap .input-group-text { background: var(--bs-tertiary-bg) !important; border-color: var(--bs-border-color) !important; color: var(--bs-secondary-color); border-radius: .45rem 0 0 .45rem !important; }
</style>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div class="d-flex align-items-center gap-2 small text-muted">
        <span class="badge text-bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1" style="background:rgba(13,110,253,.1);color:#0d6efd;">
            <i class="fa fa-check-circle me-1"></i>当前主题：<?php echo e($theme_name ?? option('website.theme', 'basic')); ?>
        </span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?php echo base_url('/'); ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa fa-eye me-1"></i>查看网站
        </a>
        <a href="<?php echo url_action('Theme'); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="fa fa-arrow-left me-1"></i>返回主题列表
        </a>
    </div>
</div>

<div class="theme-setting-wrap">
<?php
$view = theme_path('admin/settings.php');

if (is_file($view)) {
    include $view;
} else {
    echo "<div class='alert alert-warning mb-0'>当前主题的设置页面不存在，请检查主题目录下的 admin/settings.php 文件。</div>";
}
?>
</div>
