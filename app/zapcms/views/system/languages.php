<?php
/**
 * 多语言设置
 *
 * @var array  $locales        [{code,title,native,is_default}]
 * @var string $default_locale
 * @var array  $known_locales  可选语言代码
 * @var bool   $enabled
 */

$knownLocales  = $known_locales ?? [];
$selectedCodes = array_column($locales ?? [], 'code');

$restLocales = [];
foreach ($knownLocales as $code) {
    if (!in_array($code, $selectedCodes, true)) {
        $restLocales[] = $code;
    }
}

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = !empty($can_edit);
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

.la-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    background: var(--bs-body-bg);
}
.la-card-head {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
    padding: .9rem 1.15rem; background: transparent !important; border-bottom: 1px solid var(--bs-border-color);
}
.la-head-left { display: flex; align-items: center; gap: .65rem; font-weight: 600; font-size: .95rem; color: var(--bs-emphasis-color); }
.la-icon-box {
    width: 32px; height: 32px; border-radius: .55rem; flex-shrink: 0;
    background: rgba(13, 110, 253, .1); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .9rem;
}
.la-count-pill {
    display: inline-block; padding: .2rem .65rem; border-radius: 999px;
    font-size: .75rem; font-weight: 500; line-height: 1.4;
    background: rgba(13, 110, 253, .09); color: #0d6efd;
}
.la-section-title { font-size: .86rem; font-weight: 600; color: var(--bs-emphasis-color); margin-bottom: .65rem; display: flex; align-items: center; }
.la-pill {
    display: inline-block; padding: .12rem .5rem; border-radius: 999px; font-size: .72rem; line-height: 1.4;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); font-family: var(--bs-font-monospace);
}
.la-pill-blue { background: rgba(13, 110, 253, .09); color: #0d6efd; font-family: inherit; font-weight: 500; }

.la-enabled-box {
    border: 1px solid var(--bs-border-color); border-radius: .75rem; padding: .75rem .85rem;
    background: var(--bs-body-bg); height: 100%; transition: border-color .15s ease, background-color .15s ease;
}
.locale-card:has(input[name="default_locale"]:checked) .la-enabled-box {
    border-color: rgba(13, 110, 253, .45); background: rgba(13, 110, 253, .035);
}
.la-fieldset { border: 0; padding: 0; margin: 0; min-width: 0; }

.la-avail-card {
    display: flex; align-items: center; gap: .55rem; width: 100%;
    border: 1px solid var(--bs-border-color); border-radius: 999px; padding: .45rem .85rem;
    cursor: pointer; margin: 0; background: var(--bs-body-bg); transition: all .15s ease; user-select: none;
}
.la-card-head::before, .la-card-head::after { content: none !important; display: none !important; }
.la-avail-card:hover { border-color: rgba(13, 110, 253, .45); background: rgba(13, 110, 253, .03); }
.la-avail-card:has(input:checked), .la-avail-card.is-checked {
    border-color: rgba(13, 110, 253, .55); background: rgba(13, 110, 253, .08);
    box-shadow: 0 0 0 1px rgba(13, 110, 253, .08);
}
.la-avail-card.is-checked .la-avail-label { color: #0d6efd; }
.la-avail-card.is-checked .la-pill { background: #0d6efd; color: #fff; }
.la-avail-card input { margin: 0; flex-shrink: 0; }
.la-avail-card input:checked { background-color: #0d6efd; border-color: #0d6efd; }
.la-avail-label { font-size: .83rem; font-weight: 500; color: var(--bs-body-color); transition: color .15s ease; }
[data-bs-theme="dark"] .la-avail-card.is-checked .la-avail-label { color: #6ea8fe; }

.la-custom-group .form-control { border-radius: 0 999px 999px 0; border-color: var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); font-size: .86rem; height: 38px; }
.la-custom-group .input-group-text {
    border-radius: 999px 0 0 999px; border-color: var(--bs-border-color); width: 40px; justify-content: center;
    background: var(--bs-tertiary-bg); color: #0d6efd;
}
.la-custom-hint.is-ok { color: #198754; }
.la-custom-hint.is-warn { color: #d97706; }

.la-opt-card {
    display: flex; align-items: flex-start; gap: .6rem; height: 100%; margin: 0;
    border: 1px solid var(--bs-border-color); border-radius: .75rem; padding: .75rem .9rem;
    cursor: pointer; background: var(--bs-body-bg); transition: all .15s ease;
}
.la-opt-card:hover { border-color: rgba(13, 110, 253, .35); }
.la-opt-card:has(input:checked), .la-opt-card.is-checked {
    border-color: #0d6efd; background: rgba(13, 110, 253, .055);
}
.la-opt-card input { margin-top: .2rem; flex-shrink: 0; }
.la-opt-title { font-size: .85rem; font-weight: 600; color: var(--bs-body-color); }
.la-opt-desc { font-size: .76rem; color: var(--bs-secondary-color); margin-top: .2rem; line-height: 1.5; }

.la-soft-bar {
    background: rgba(13, 110, 253, .06); border: 1px solid rgba(13, 110, 253, .15);
    color: var(--bs-body-color); border-radius: .65rem; padding: .6rem .85rem; font-size: .82rem;
}
.la-help-item { display: flex; align-items: flex-start; gap: .7rem; font-size: .82rem; line-height: 1.6; color: var(--bs-body-color); }
.la-help-item + .la-help-item { margin-top: .95rem; }
.la-help-icon {
    width: 28px; height: 28px; border-radius: .5rem; flex-shrink: 0; margin-top: .05rem;
    background: rgba(13, 110, 253, .09); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .8rem;
}
</style>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card la-card mb-3">
            <div class="card-header la-card-head">
                <div class="la-head-left">
                    <span class="la-icon-box"><i class="fa fa-language"></i></span>
                    <span>启用语言</span>
                    <span class="la-count-pill" id="enabledLocaleCount"><?php echo count($locales); ?> 种语言</span>
                </div>
            </div>
            <div class="card-body">
                <p class="text-secondary small mb-3">
                    勾选站点支持的语言，并设置默认语言。默认语言的 URL 不带语言前缀（保持现有链接不变），
                    其它语言以前缀形式访问，如 <code>/en/about.html</code>。
                </p>

                <?php if (!$canEdit): ?>
                <div class="la-soft-bar mb-3">
                    <i class="fa fa-lock me-1" style="color:#0d6efd;"></i>当前为只读模式，保存多语言设置需要多语言管理编辑权限。
                </div>
                <?php endif; ?>

                <form id="languageForm">
                    <fieldset class="la-fieldset" <?php echo $canEdit ? '' : 'disabled'; ?>>
                        <div class="la-section-title">已启用语言</div>
                        <div class="row g-2" id="enabledLocalesWrap">
                            <?php foreach ($locales as $item): ?>
                            <div class="col-md-6 col-xl-4 locale-card">
                                <div class="la-enabled-box">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="radio" name="default_locale"
                                                   id="default_<?php echo e($item['code']); ?>"
                                                   value="<?php echo e($item['code']); ?>"
                                                   <?php echo $item['is_default'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="default_<?php echo e($item['code']); ?>">
                                                <small class="d-block text-secondary" style="font-size:.72rem;">设为默认</small>
                                                <strong class="d-block mt-1" style="font-size:.9rem;"><?php echo e($item['title']); ?></strong>
                                            </label>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger rounded-pill px-2 btn-remove-locale <?php echo !empty($item['is_default']) ? 'd-none' : ''; ?>"
                                                    title="移除该语言">
                                                <i class="fa fa-xmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between mt-2">
                                        <span class="la-pill"><?php echo e($item['code']); ?></span>
                                        <span class="la-pill la-pill-blue la-default-badge <?php echo empty($item['is_default']) ? 'd-none' : ''; ?>">默认</span>
                                    </div>
                                    <input type="hidden" name="locales[]" value="<?php echo e($item['code']); ?>">
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <p class="form-text small text-secondary mb-0 mt-2">
                            默认语言不可直接移除；如需删除默认语言，请先把其它语言设为默认并保存，再回来移除。
                        </p>

                        <?php if ($restLocales !== []): ?>
                        <hr class="my-4" style="border-color:var(--bs-border-color);">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <div class="la-section-title mb-0">可用语言</div>
                            <span class="small text-secondary" id="availLocaleHint" style="font-size:.78rem;">点击标签勾选语言，保存后添加到已启用列表</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($restLocales as $code): ?>
                            <label class="la-avail-card" style="width:auto;" for="locale_<?php echo e($code); ?>">
                                <input class="form-check-input la-avail-check" type="checkbox"
                                       name="locales[]" value="<?php echo e($code); ?>"
                                       id="locale_<?php echo e($code); ?>">
                                <span class="la-avail-label"><?php echo e(\zapcms\services\Locale::name($code)); ?></span>
                                <span class="la-pill"><?php echo e($code); ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <hr class="my-4" style="border-color:var(--bs-border-color);">
                        <div class="la-section-title">自定义语言代码</div>
                        <div class="input-group la-custom-group" style="max-width:420px;">
                            <span class="input-group-text"><i class="fa fa-plus"></i></span>
                            <input type="text" class="form-control" id="custom_locale" name="custom_locale"
                                   placeholder="如 zh_TW，留空则不添加">
                        </div>
                        <div class="form-text small text-secondary mt-1" id="customLocaleHint">支持 BCP-47 写法，如 <code>zh_TW</code>、<code>zh-TW</code>、<code>pt-BR</code></div>

                        <hr class="my-4" style="border-color:var(--bs-border-color);">
                        <?php
                        $nodeStrategy    = $node_strategy ?? 'fallback';
                        $catalogStrategy = $catalog_strategy ?? 'fallback';
                        $strategyGroups  = [
                            'node_strategy' => [
                                'title' => '内容无译文时的处理',
                                'value' => $nodeStrategy,
                                'options' => [
                                    'fallback' => ['回退默认语言', '访问无译文的内容时显示默认语言原文（标题/摘要/正文逐字段回退）'],
                                    'hide'     => ['不显示该内容', '尚未翻译的内容在前台列表不出现，详情页按 404 处理；后台管理列表不受影响'],
                                ],
                            ],
                            'catalog_strategy' => [
                                'title' => '栏目无译文时的处理',
                                'value' => $catalogStrategy,
                                'options' => [
                                    'fallback' => ['回退默认语言', '栏目未翻译时显示默认语言名称，导航结构保持完整'],
                                    'hide'     => ['不显示该栏目', '未翻译的栏目连同子栏目从导航菜单中隐藏，栏目页按 404 处理'],
                                ],
                            ],
                        ];
                        ?>
                        <div class="row g-3">
                            <?php foreach ($strategyGroups as $name => $group): ?>
                            <div class="col-md-6 la-strategy-group">
                                <div class="la-section-title"><?php echo e($group['title']); ?></div>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($group['options'] as $optVal => $optMeta): ?>
                                    <?php $optId = $name . '_' . $optVal; $checked = $optVal === $group['value']; ?>
                                    <label class="la-opt-card <?php echo $checked ? 'is-checked' : ''; ?>" for="<?php echo e($optId); ?>">
                                        <input class="form-check-input" type="radio" name="<?php echo e($name); ?>"
                                               id="<?php echo e($optId); ?>" value="<?php echo e($optVal); ?>"
                                               <?php echo $checked ? 'checked' : ''; ?>>
                                        <span>
                                            <span class="la-opt-title d-block"><?php echo e($optMeta[0]); ?></span>
                                            <span class="la-opt-desc d-block"><?php echo e($optMeta[1]); ?></span>
                                        </span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </form>

                <?php if ($canEdit): ?>
                <div class="mt-4 d-flex align-items-center gap-3 flex-wrap">
                    <button type="button" id="save-languages" class="btn btn-primary rounded-pill px-4">
                        <i class="fa fa-floppy-disk me-1"></i>保存设置
                    </button>
                    <span class="text-secondary small">保存后立即生效，已缓存的前台路由会自动刷新。</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card la-card mb-3">
            <div class="card-header la-card-head">
                <div class="la-head-left">
                    <span class="la-icon-box"><i class="fa fa-circle-info"></i></span>
                    <span>使用说明</span>
                </div>
            </div>
            <div class="card-body">
                <div class="la-help-item">
                    <span class="la-help-icon"><i class="fa fa-database"></i></span>
                    <div>主表 <code>node</code> / <code>catalog</code> 继续保存默认语言内容，其它语言写入翻译子表 <code>translations</code>。</div>
                </div>
                <div class="la-help-item">
                    <span class="la-help-icon"><i class="fa fa-language"></i></span>
                    <div>内容编辑页底部提供「多语言翻译」区块，栏目表单里也有多语言名称输入。</div>
                </div>
                <div class="la-help-item">
                    <span class="la-help-icon"><i class="fa fa-link"></i></span>
                    <div>留空的字段前台可按策略自动回退到默认语言内容，避免空白页面。</div>
                </div>
                <div class="la-help-item">
                    <span class="la-help-icon"><i class="fa fa-sitemap"></i></span>
                    <div>启用后前台自动输出 <code>hreflang</code> 备用链接，Sitemap 也会带上多语言条目。</div>
                </div>
                <div class="la-help-item">
                    <span class="la-help-icon"><i class="fa fa-circle-exclamation"></i></span>
                    <div>只启用一个语言时，多语言相关的前缀与重写逻辑关闭，行为与单语言站点一致。</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    var saving = false;

    function toast(msg, ok) {
        ZapToast.alert(msg, {bgColor: ok ? bgSuccess : bgDanger, position: Toast_Pos_Center});
    }

    function syncCheckedCards() {
        var picked = 0;
        $('.la-avail-card').each(function () {
            var isOn = $(this).find('input[type="checkbox"]').prop('checked');
            $(this).toggleClass('is-checked', isOn);
            if (isOn) { picked++; }
        });
        $('#availLocaleHint').text(picked > 0
            ? '已勾选 ' + picked + ' 种语言，点击「保存设置」后生效'
            : '点击标签勾选语言，保存后添加到已启用列表');
        $('.la-strategy-group').each(function () {
            var $group = $(this);
            $group.find('.la-opt-card').each(function () {
                var $card = $(this);
                $card.toggleClass('is-checked', $card.find('input[type="radio"]').prop('checked'));
            });
        });
    }

    syncCheckedCards();

    function submitLanguages() {
        if (saving) {
            return;
        }
        var $btn = $('#save-languages');
        if (!$btn.length) {
            return;
        }

        saving = true;
        var original = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i>保存中...');

        var form = document.getElementById('languageForm');
        var fd = new FormData(form);
        var payload = new URLSearchParams();

        fd.getAll('locales[]').forEach(function (value) {
            payload.append('locales[]', value);
        });

        var checked = form.querySelector('input[name="default_locale"]:checked');
        if (checked) {
            payload.append('default_locale', checked.value);
        }

        ['node_strategy', 'catalog_strategy'].forEach(function (name) {
            var item = form.querySelector('input[name="' + name + '"]:checked');
            payload.append(name, item ? item.value : 'fallback');
        });

        var customVal = String($('#custom_locale').val() || '').trim();
        if (customVal !== '') {
            payload.append('custom_locale', customVal);
        }

        $.ajax({
            url: window.location.href,
            method: 'POST',
            dataType: 'json',
            contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
            data: payload.toString()
        }).done(function (data) {
            if (data && data.code === 0) {
                toast(data.msg || '多语言设置已保存', true);
                setTimeout(function () { Zap.reload(); }, 500);
            } else {
                toast((data && data.msg) ? data.msg : '保存失败', false);
            }
        }).fail(function (xhr) {
            toast('保存请求失败（网络或服务器错误：' + (xhr.status || 'offline') + '）', false);
        }).always(function () {
            saving = false;
            $btn.prop('disabled', false).html(original);
        });
    }

    $(document)
        .off('.langPage')
        .on('click.langPage', '#languageForm .btn-remove-locale', function () {
            var $card = $(this).closest('.locale-card');
            if (!$card.length) {
                return;
            }
            if ($('#enabledLocalesWrap .locale-card').length <= 1) {
                Swal.fire({
                    icon: 'warning',
                    title: '至少保留一个语言',
                    text: '站点必须保留至少一种已启用语言。',
                    confirmButtonColor: '#0d6efd'
                });
                return;
            }
            $card.remove();
            $('#enabledLocaleCount').text($('#enabledLocalesWrap .locale-card').length + ' 种语言');
        })
        .on('change.langPage', '#languageForm input[name="default_locale"]', function () {
            $('#enabledLocalesWrap .locale-card').each(function () {
                var $item = $(this);
                var isDefault = $item.find('input[name="default_locale"]').prop('checked');
                $item.find('.la-default-badge').toggleClass('d-none', !isDefault);
                $item.find('.btn-remove-locale').toggleClass('d-none', isDefault);
            });
        })
        .on('change.langPage', '.la-avail-check, #languageForm input[name="node_strategy"], #languageForm input[name="catalog_strategy"]', syncCheckedCards)
        .on('input.langPage', '#custom_locale', function () {
            var val = String($(this).val() || '').trim();
            var $hint = $('#customLocaleHint');
            if (!$hint.length) { return; }
            if (!$hint.data('originalHtml')) {
                $hint.data('originalHtml', $hint.html());
            }
            if (val === '') {
                $hint.removeClass('is-ok is-warn').html($hint.data('originalHtml'));
                return;
            }
            var exists = false;
            $('input[name="locales[]"]').each(function () {
                if (String($(this).val()).toLowerCase() === val.toLowerCase()) { exists = true; }
            });
            $('.la-avail-check').each(function () {
                if (String($(this).val()).toLowerCase() === val.toLowerCase() && this.checked) { exists = true; }
            });
            if (exists) {
                $hint.removeClass('is-ok').addClass('is-warn').text('该语言已在已启用列表或上方勾选列表中，无需重复添加');
            } else if (/^[a-zA-Z]{2,3}([_-][a-zA-Z0-9]{2,8})*$/.test(val)) {
                $hint.removeClass('is-warn').addClass('is-ok').text('格式正确，保存后将作为新语言「' + val + '」添加');
            } else {
                $hint.removeClass('is-ok').addClass('is-warn').text('格式不符合 BCP-47 规范，建议使用如 zh_TW、pt-BR 的写法');
            }
        })
        .on('submit.langPage', '#languageForm', function (e) {
            e.preventDefault();
            submitLanguages();
        })
        .on('click.langPage', '#save-languages', submitLanguages);
})(jQuery);
</script>
