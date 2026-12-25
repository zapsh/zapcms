<?php
use zap\view\View;

IS_AJAX !== true && $this->layout('layouts/common');
/**
 * @var array $themes
 * @var array $website_options
 * @var bool  $can_edit
 * @var bool  $can_delete
 */
$themeCount = count($themes ?? []);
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

.theme-toolbar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem;
    padding: .7rem 1rem; margin-bottom: .9rem;
    background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .03);
}
.theme-toolbar-left { display: flex; align-items: center; gap: .55rem; color: var(--bs-secondary-color); font-size: .8125rem; }
.theme-count-pill {
    padding: .14rem .6rem; border-radius: 999px; font-size: .74rem; font-weight: 600;
    background: rgba(13, 110, 253, .09); color: #0d6efd;
}
.theme-tools { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; }
.theme-search-box { width: 250px; }
.theme-search-box .input-group-text {
    background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color);
    border-top-left-radius: 999px; border-bottom-left-radius: 999px; padding-left: .8rem; padding-right: .3rem;
    font-size: .78rem; border-right: 0;
}
.theme-search-box .form-control {
    background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-body-color);
    border-left: 0; font-size: .8125rem; padding-left: .25rem; border-top-right-radius: 999px !important; border-bottom-right-radius: 999px !important;
}
.theme-search-box .form-control:focus { box-shadow: none; }
.theme-search-box:focus-within .input-group-text,
.theme-search-box:focus-within .form-control { border-color: #86b7fe; }
#themeSearchEmpty {
    border: 1px dashed var(--bs-border-color); border-radius: .85rem; background: var(--bs-body-bg);
}
</style>

<div class="theme-toolbar">
    <div class="theme-toolbar-left">
        <span class="theme-count-pill">共 <?php echo $themeCount; ?> 套</span>
        <span>启用中的主题立即生效，预览可在新窗口查看效果</span>
    </div>
    <div class="theme-tools">
        <div class="input-group input-group-sm theme-search-box">
            <span class="input-group-text"><i class="fa fa-magnifying-glass"></i></span>
            <input type="text" class="form-control" id="themeSearchInput" placeholder="搜索主题名称、目录或描述…" autocomplete="off">
        </div>
        <a href="<?php echo url_action('Theme@market'); ?>" class="btn btn-primary btn-sm rounded-pill px-3">
            <i class="fa fa-store me-1"></i>主题市场
        </a>
    </div>
</div>

<div id="themeGrid">
    <?php echo View::make('theme._grid', [
        'themes'          => $themes,
        'website_options' => $website_options,
        'can_edit'        => $can_edit ?? false,
        'can_delete'      => $can_delete ?? false,
    ])->fetch(); ?>
</div>

<div id="themeSearchEmpty" class="d-none text-center text-muted py-5">
    <i class="fa fa-magnifying-glass fa-2x mb-2 opacity-25"></i>
    <div class="small">没有匹配的主题，换个关键词试试。</div>
</div>

<script>
(function () {
    function filterThemes() {
        const kw = ($('#themeSearchInput').val() || '').toLowerCase().trim();
        let visible = 0;
        $('#themeGrid .theme-col').each(function () {
            const text = String($(this).data('themeSearch') || '').toLowerCase();
            const show = kw === '' || text.indexOf(kw) !== -1;
            $(this).toggleClass('d-none', !show);
            if (show) { visible++; }
        });
        $('#themeSearchEmpty').toggleClass('d-none', visible > 0 || kw === '');
    }

    $(document).off('input.themeFilter').on('input.themeFilter', '#themeSearchInput', filterThemes);

    $(document).off('click.themeActivate').on('click.themeActivate', '.theme-activate-btn', function () {
        const $btn = $(this);
        activationTheme(String($btn.data('theme') || ''));
    });

    $(document).off('click.themeDelete').on('click.themeDelete', '.theme-delete-btn', function () {
        const $btn = $(this);
        deleteTheme(String($btn.data('theme') || ''), String($btn.data('title') || ''));
    });

    window.activationTheme = function (themeName) {
        if (!themeName) { return; }
        const load = Zap.loading('正在启用主题...');
        $.ajax({
            url: '<?php echo url_action('Theme@activationTheme'); ?>',
            method: 'POST',
            dataType: 'json',
            data: { theme: themeName }
        }).done(function (data) {
            if (data.code === 0) {
                ZapToast.alert('已启用主题', { bgColor: bgSuccess });
                if (data.html) {
                    document.getElementById('themeGrid').innerHTML = data.html;
                    filterThemes();
                } else {
                    Zap.reload();
                }
            } else {
                ZapToast.alert('启用失败：' + (data.msg || ''), { bgColor: bgDanger });
            }
        }).fail(function (xhr) {
            let msg = 'HTTP ' + xhr.status;
            try {
                const err = JSON.parse(xhr.responseText);
                msg = err.msg || err.message || msg;
            } catch (e) {}
            ZapToast.alert('启用失败：' + msg, { bgColor: bgDanger });
        }).always(function () { load.dispose(); });
    };

    window.deleteTheme = function (themeName, themeTitle) {
        if (!themeName) { return; }
        const label = themeTitle || themeName;
        const runDelete = function () {
            const load = Zap.loading('正在删除主题...');
            $.ajax({
                url: '<?php echo url_action('Theme@deleteTheme'); ?>',
                method: 'POST',
                dataType: 'json',
                data: { theme: themeName }
            }).done(function (data) {
                if (data.code === 0) {
                    ZapToast.alert('主题已删除', { bgColor: bgSuccess });
                    if (data.html) {
                        document.getElementById('themeGrid').innerHTML = data.html;
                        filterThemes();
                    } else {
                        Zap.reload();
                    }
                } else {
                    ZapToast.alert('删除失败：' + (data.msg || ''), { bgColor: bgDanger });
                }
            }).fail(function (xhr) {
                let msg = 'HTTP ' + xhr.status;
                try {
                    const err = JSON.parse(xhr.responseText);
                    msg = err.msg || err.message || msg;
                } catch (e) {}
                ZapToast.alert('删除失败：' + msg, { bgColor: bgDanger });
            }).always(function () { load.dispose(); });
        };

        if (window.Swal) {
            Swal.fire({
                title: '删除主题「' + label + '」？',
                text: '将同时删除该主题目录及其专属配置，此操作不可恢复。',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '确认删除',
                cancelButtonText: '取消',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then(function (r) { if (r.isConfirmed) { runDelete(); } });
        } else if (confirm('确定要删除主题「' + label + '」吗？')) {
            runDelete();
        }
    };
})();
</script>
