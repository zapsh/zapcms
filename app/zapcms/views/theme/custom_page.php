<?php
/*
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS
 */

register_scripts(base_url('/assets/plugins/zapuploader.js'));
!IS_AJAX && $this->layout('layouts/common');
$this->view->page_title = $page;
?>

<div class="row g-3">
    <div class="col-12">
        <div class="card card-outline card-success">
            <div class="card-body">
                <?php
                // 当前主题的文件不存在时，自动回退到 basic 主题
                $safePage = preg_match('/^[a-zA-Z0-9_-]{1,64}$/', (string) $page) ? $page : '';
                $themePage = $safePage !== '' ? theme_path("admin/{$safePage}.php") : '';
                
                if (is_file($themePage)) {
                    include $themePage;
                }else{
                    echo "<div class='alert alert-danger'>当前主题的自定义页面不存在，请检查主题目录下的 admin/" . e($safePage) . ".php 文件是否存在</div>";
                }
                ?>
            </div>
        </div>
    </div>
</div>
