<?php
/*
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS
 */

register_scripts(base_url('/assets/plugins/zapuploader.js'));
IS_AJAX !== true && $this->layout('layouts/common');
?>

<div class="mb-3">
    <a href="<?php echo url_action('Theme'); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="fa fa-arrow-left me-1"></i>返回主题列表
    </a>
</div>

<div class="card border rounded-4 shadow-sm">
    <div class="card-body">
        <?php
        $safePage = preg_match('/^[a-zA-Z0-9_-]{1,64}$/', (string) $page) ? $page : '';
        $themePage = $safePage !== '' ? theme_path("admin/{$safePage}.php") : '';

        if (is_file($themePage)) {
            include $themePage;
        } else {
            echo "<div class='alert alert-danger mb-0'>当前主题的自定义页面不存在：" . e($safePage) . ".php</div>";
        }
        ?>
    </div>
</div>
