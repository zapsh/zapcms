<?php
use zapcms\services\AdminMenu;

$iconValue = $menu['icon'] ?? 'fa fa-circle-notch';
?>
<style>
#adminMenu .am-label { font-weight: 500; font-size: .8rem; color: var(--bs-body-color); }
#adminMenu .am-label::before {
    content: '';
    display: inline-block;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #0d6efd;
    vertical-align: middle;
    margin-right: .4rem;
    margin-top: -.1rem;
}
#adminMenu .form-control, #adminMenu .form-select {
    border-color: var(--bs-border-color);
    background-color: var(--bs-body-bg);
    color: var(--bs-body-color);
}
#adminMenu .form-control:focus, #adminMenu .form-select:focus {
    border-color: rgba(13,110,253,.6);
    box-shadow: 0 0 0 .18rem rgba(13,110,253,.1);
}
#adminMenu .am-icon-group .form-control { border-radius: .5rem !important; }
#adminMenu .icon-preview-btn {
    border-radius: .5rem !important;
    margin-left: .4rem;
    border-left: 1px solid var(--bs-border-color) !important;
    min-width: 42px;
    background: var(--bs-tertiary-bg);
    border-color: var(--bs-border-color);
    color: #0d6efd;
}
#adminMenu .form-text { color: var(--bs-secondary-color); font-size: .75rem; line-height: 1.5; }
</style>
<form class="row g-3 am-menu-form" autocomplete="off">
    <input name="menu_id" value="<?php echo e($menu['id'] ?? ''); ?>" type="hidden"/>
    <div class="col-md-6">
        <label for="data_title" class="form-label am-label">菜单名称 <span class="text-danger">*</span></label>
        <input type="text" class="form-control rounded-3" name="zap_data[title]" id="data_title"
               value="<?php echo e($menu['title'] ?? ''); ?>" placeholder="菜单名称" autofocus/>
    </div>
    <div class="col-md-6">
        <label for="data_icon" class="form-label am-label">图标</label>
        <div class="input-group am-icon-group">
            <input type="text" class="form-control" placeholder="点击选择或输入图标类名"
                   name="zap_data[icon]" id="data_icon"
                   value="<?php echo e($iconValue); ?>"/>
            <button type="button" class="btn btn-outline-secondary input-group-text icon-preview-btn" id="preview-icon-btn" title="选择图标">
                <i class="<?php echo e($iconValue); ?>" id="preview-icon-i"></i>
            </button>
        </div>
    </div>
    <div class="col-md-6">
        <label for="data_pid" class="form-label am-label">上级菜单</label>
        <select name="zap_data[pid]" id="data_pid" class="form-select rounded-3">
            <option value="0">- 顶级菜单 -</option>
            <?php
            $selectedPid = isset($parent['id']) ? intval($parent['id']) : intval($menu['pid'] ?? 0);
            AdminMenu::instance()->forEachAll(function ($row) use ($menu, $selectedPid) {
                ?>
                <option value="<?php echo e($row['id']); ?>"
                    <?php echo $selectedPid === intval($row['id']) ? 'selected' : ''; ?>
                    <?php echo !empty($menu['path']) && \zap\util\Str::startsWith($row['path'], $menu['path']) ? 'disabled' : ''; ?>>
                    <?php echo str_repeat('&nbsp;&nbsp;', max(0, intval($row['level']) - 1)) . e($row['title']); ?>
                </option>
                <?php
            });
            ?>
        </select>
    </div>
    <div class="col-md-6">
        <label for="data_link_type" class="form-label am-label">链接类型</label>
        <select name="zap_data[link_type]" class="form-select rounded-pill" id="data_link_type">
            <option value="action" <?php echo ($menu['link_type'] ?? '') === 'action' ? 'selected' : ''; ?>>Action</option>
            <option value="route" <?php echo ($menu['link_type'] ?? '') === 'route' ? 'selected' : ''; ?>>Route</option>
            <option value="link" <?php echo ($menu['link_type'] ?? '') === 'link' ? 'selected' : ''; ?>>自定义链接</option>
        </select>
    </div>
    <div class="col-12">
        <label for="data_link_to" class="form-label am-label">链接地址</label>
        <input type="text" class="form-control rounded-3" name="zap_data[link_to]" id="data_link_to"
               value="<?php echo e($menu['link_to'] ?? ''); ?>" placeholder="例: System@settings"/>
        <div class="form-text" id="link_to_help"></div>
    </div>
    <div class="col-md-6">
        <label for="data_link_target" class="form-label am-label">链接目标</label>
        <select name="zap_data[link_target]" class="form-select rounded-pill" id="data_link_target">
            <option value="_self" <?php echo ($menu['link_target'] ?? '') === '_self' ? 'selected' : ''; ?>>当前页面</option>
            <option value="_blank" <?php echo ($menu['link_target'] ?? '') === '_blank' ? 'selected' : ''; ?>>新页面</option>
            <option value="_top" <?php echo ($menu['link_target'] ?? '') === '_top' ? 'selected' : ''; ?>>Top</option>
        </select>
    </div>
    <div class="col-md-6">
        <label for="data_sort_order" class="form-label am-label">排序</label>
        <input type="text" class="form-control rounded-3" name="zap_data[sort_order]" id="data_sort_order"
               value="<?php echo e($menu['sort_order'] ?? 0); ?>"/>
    </div>
    <div class="col-12">
        <label for="data_active_rule" class="form-label am-label">选中规则</label>
        <input type="text" class="form-control rounded-3" name="zap_data[active_rule]" id="data_active_rule"
               value="<?php echo e($menu['active_rule'] ?? ''); ?>" placeholder="匹配的路由规则"/>
        <div class="form-text">访问该规则对应的页面时，此菜单高亮。可填控制器名（如 System）或路由。</div>
    </div>
    <div class="col-12">
        <label for="data_i18n_key" class="form-label am-label">翻译 Key（可选）</label>
        <input type="text" class="form-control rounded-3" name="zap_data[i18n_key]" id="data_i18n_key"
               value="<?php echo e($menu['i18n_key'] ?? ''); ?>" placeholder="如 media"/>
        <div class="form-text">
            填写后菜单标题会按语言文件 <code>languages/{语言}/menu.php</code> 中的同名 key 翻译；留空则始终显示「菜单名称」原文。仅字母、数字与下划线。
        </div>
    </div>
</form>
<script>
(function ($) {
    'use strict';

    var helps = {
        action: '控制器动作，例：System@settings 或 System@index',
        route: '路由别名，例：admin/dashboard',
        link: '完整 URL 或站点相对路径，例：https://example.com 或 /about'
    };

    function syncLinkHelp() {
        var type = $('#adminMenu #data_link_type').val();
        $('#adminMenu #data_link_to').attr('placeholder', helps[type] || '');
        $('#adminMenu #link_to_help').text(helps[type] || '');
    }

    function openIconPicker() {
        if (typeof window.ZapFaIcons === 'function') {
            window.ZapFaIcons(['#preview-icon-i', '#data_icon']);
        } else {
            ZapToast.alert('图标选择组件未加载', {bgColor: bgWarning, position: Toast_Pos_Center});
        }
    }

    $(document).off('.amForm')
        .on('change.amForm', '#adminMenu [name="zap_data[link_type]"]', syncLinkHelp)
        .on('input.amForm', '#adminMenu [name="zap_data[title]"]', function () {
            $(this).removeClass('is-invalid');
        })
        .on('input.amForm', '#adminMenu #data_icon', function () {
            $('#adminMenu #preview-icon-i').attr('class', String($(this).val() || '').trim());
        })
        .on('click.amForm', '#adminMenu #data_icon, #adminMenu #preview-icon-btn', function (e) {
            e.preventDefault();
            openIconPicker();
        })
        .on('submit.amForm', '#adminMenu form.am-menu-form', function (e) {
            e.preventDefault();
        });

    syncLinkHelp();
})(jQuery);
</script>
