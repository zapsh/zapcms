<?php

use zapcms\support\Asset;
use zap\facades\Url;

Asset::library('jqueryvalidation');
IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = !empty($can_edit);
$keyConfigured = !empty($slug_baidu_key_configured);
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

.slug-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); overflow: hidden; }
.slug-card-header { background: var(--bs-body-bg); border-bottom: 0 !important; padding: .9rem 1rem .4rem; }
.slug-card-header::before, .slug-card-header::after { content: none !important; display: none !important; }
.slug-tabs { gap: .35rem; }
.slug-tabs .nav-link { border-radius: 999px; font-size: .85rem; font-weight: 500; color: var(--bs-body-color); padding: .45rem 1rem; }
.slug-tabs .nav-link:hover { background: rgba(13,110,253,.06); color: #0d6efd; }
.slug-tabs .nav-link.active { background: rgba(13,110,253,.1) !important; color: #0d6efd !important; }
.slug-card .tab-content, .slug-card .card-footer { background: var(--bs-body-bg); }
.slug-card .tab-content { padding: 1.2rem !important; }
#zapForm .form-label { font-size: .85rem; font-weight: 500; color: var(--bs-body-color); }
#zapForm .form-control, #zapForm .form-select { border-radius: .5rem; border-color: var(--bs-border-color); background-color: var(--bs-body-bg); color: var(--bs-body-color); padding-top: .4rem; padding-bottom: .4rem; font-size: .86rem; }
#zapForm .slug-example-list { margin-top: .35rem; font-size: .78rem; line-height: 1.7; color: var(--bs-secondary-color); }
#zapForm .slug-example-list code { font-size: .74rem; padding: .08rem .4rem; border-radius: .35rem; background: rgba(13,110,253,.08); color: #0d6efd; margin: 0 .1rem; }
#zapForm .form-control-sm, #zapForm .form-select-sm { font-size: .86rem; }
#zapForm .soft-note { background: rgba(13,110,253,.06); border: 1px solid rgba(13,110,253,.16); border-radius: .75rem; color: var(--bs-body-color); font-size: .83rem; }
#zapForm .soft-warning { background: rgba(255,193,7,.1); border: 1px solid rgba(255,193,7,.25); border-radius: .75rem; color: var(--bs-body-color); font-size: .83rem; }
.preview-table-wrap { border: 1px solid var(--bs-border-color); border-radius: .75rem; overflow: hidden; }
.slug-preview-table { margin: 0; }
.slug-preview-table thead th { background: var(--bs-tertiary-bg) !important; color: var(--bs-secondary-color); font-size: .8rem; font-weight: 600; border-bottom: 1px solid var(--bs-border-color) !important; padding: .65rem .9rem; }
.slug-preview-table tbody td { padding: .7rem .9rem; border-bottom: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); font-size: .84rem; vertical-align: middle; }
.slug-preview-table tbody tr:last-child td { border-bottom: 0; }
.slug-preview-table tbody tr.is-current > td { background: rgba(13,110,253,.07) !important; color: var(--bs-body-color); font-weight: 600; }
.slug-code { display: inline-block; font-family: var(--bs-font-monospace); font-size: .82rem; padding: .22rem .6rem; border-radius: 999px; background: rgba(13,110,253,.08); color: #0d6efd; word-break: break-all; }
.slug-preview-table tr.is-current .slug-code { background: #0d6efd; color: #fff; }
</style>

<form id="zapForm" onsubmit="return false;">
    <div class="row g-3">
        <div class="col-12">
            <div class="card slug-card">
                <div class="card-header slug-card-header">
                    <ul class="nav nav-pills slug-tabs flex-wrap" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="basic-tab" data-bs-toggle="tab"
                                    data-bs-target="#basic-tab-pane" type="button" role="tab"
                                    aria-controls="basic-tab-pane" aria-selected="true">
                                <i class="fa-solid fa-link me-1"></i>基本设置
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="api-tab" data-bs-toggle="tab"
                                    data-bs-target="#api-tab-pane" type="button" role="tab"
                                    aria-controls="api-tab-pane" aria-selected="false">
                                <i class="fa-solid fa-language me-1"></i>翻译 API
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="preview-tab" data-bs-toggle="tab"
                                    data-bs-target="#preview-tab-pane" type="button" role="tab"
                                    aria-controls="preview-tab-pane" aria-selected="false">
                                <i class="fa-solid fa-eye me-1"></i>效果预览
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content card-body p-3">
                    <div class="tab-pane fade show active" id="basic-tab-pane" role="tabpanel"
                         aria-labelledby="basic-tab" tabindex="0">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="slug.separator" class="form-label">分隔符</label>
                                <select class="form-select" id="slug.separator" name="options[slug.separator]">
                                    <option value="-" <?php if (($slug_separator ?? '-') === '-') echo 'selected'; ?>>中划线 ( - )</option>
                                    <option value="_" <?php if (($slug_separator ?? '-') === '_') echo 'selected'; ?>>下划线 ( _ )</option>
                                </select>
                                <div class="form-text">URL 中单词之间的分隔符，推荐使用中划线，更利于 SEO。</div>
                            </div>

                            <div class="col-md-6">
                                <label for="slug.style" class="form-label">生成方式</label>
                                <select class="form-select" id="slug.style" name="options[slug.style]">
                                    <option value="default" <?php if (($slug_style ?? 'default') === 'default') echo 'selected'; ?>>保留中文（默认）</option>
                                    <option value="pinyin" <?php if (($slug_style ?? 'default') === 'pinyin') echo 'selected'; ?>>中文转拼音</option>
                                    <option value="translate" <?php if (($slug_style ?? 'default') === 'translate') echo 'selected'; ?>>中文翻译成英文</option>
                                </select>
                                <div class="slug-example-list">
                                    <div><strong class="text-body">保留中文</strong>：保持中文字符不变，清理特殊符号</div>
                                    <div><strong class="text-body">中文转拼音</strong>：「你好世界」→ <code>ni-hao-shi-jie</code></div>
                                    <div><strong class="text-body">翻译成英文</strong>：「你好世界」→ <code>hello-world</code>（需配置翻译 API）</div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="slug.max_length" class="form-label">最大长度限制</label>
                                <input type="number" class="form-control" id="slug.max_length"
                                       name="options[slug.max_length]"
                                       placeholder="0 表示不限制"
                                       min="0" max="200"
                                       value="<?php echo e($slug_max_length ?? '0'); ?>" />
                                <div class="form-text">超过限制的 Slug 将被截断。设置为 0 表示不限制长度。</div>
                            </div>

                            <div class="col-12">
                                <div class="soft-note py-2 px-3">
                                    <i class="fa-solid fa-circle-info me-1" style="color:#0d6efd;"></i>
                                    <strong>提示：</strong>修改 Slug 生成方式后，仅对新创建/编辑的内容生效。已有内容的 Slug 不会自动更新。
                                    如使用「中文翻译成英文」模式，请先在 <strong>翻译 API</strong> 标签中配置百度翻译接口参数。
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="api-tab-pane" role="tabpanel"
                         aria-labelledby="api-tab" tabindex="0">
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="soft-warning py-2 px-3">
                                    <i class="fa-solid fa-triangle-exclamation me-1" style="color:#d39e00;"></i>
                                    使用「中文翻译成英文」功能需要
                                    <a href="https://fanyi-api.baidu.com/product/113" target="_blank" rel="noopener" style="color:#0d6efd;">百度翻译 API</a>
                                    的 APP ID 和密钥。百度翻译每月提供免费额度，申请即可使用。
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="slug.baidu_appid" class="form-label">百度翻译 APP ID</label>
                                <input type="text" class="form-control font-monospace" id="slug.baidu_appid"
                                       name="options[slug.baidu_appid]"
                                       placeholder="请输入百度翻译平台的 APP ID"
                                       value="<?php echo htmlspecialchars($slug_baidu_appid ?? '', ENT_QUOTES); ?>" />
                            </div>
                            <div class="col-md-6">
                                <label for="slug.baidu_key" class="form-label">百度翻译密钥（Key）</label>
                                <input type="password" autocomplete="new-password" class="form-control font-monospace" id="slug.baidu_key"
                                       name="secrets[slug.baidu_key]"
                                       placeholder="<?php echo $keyConfigured ? '已配置，留空保持不变' : '请输入百度翻译平台的密钥'; ?>" />
                                <?php if (!empty($crypto_available) && $keyConfigured): ?>
                                <label class="form-check form-check-inline small mb-0 mt-1">
                                    <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="slug">
                                    <span class="form-check-label text-danger">清除已保存的密钥</span>
                                </label>
                                <?php endif; ?>
                                <div class="form-text">
                                    <a href="https://api.fanyi.baidu.com/api/trans/product/desktop" target="_blank" rel="noopener" style="color:#0d6efd;">如何获取 APP ID 和密钥？</a>
                                    <?php if (empty($crypto_available)): ?><br>提示：未配置 <code>app_key</code>，密钥将以留空处理，请先设置再保存。<?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <button type="button" class="btn btn-outline-primary rounded-pill px-3" style="font-size:.84rem;" id="btn-test-translate">
                                        <i class="fa-solid fa-circle-check me-1"></i>测试翻译接口
                                    </button>
                                    <span id="test-translate-result" class="small"></span>
                                </div>
                                <div class="form-text mt-1">测试请求由后端调用已保存的翻译配置生成示例 Slug；如刚修改了密钥，请先点击底部「保存设置」再测试。</div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="preview-tab-pane" role="tabpanel"
                         aria-labelledby="preview-tab" tabindex="0">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="test_title" class="form-label">输入测试文本</label>
                                <input type="text" class="form-control" id="test_title"
                                       placeholder="例如：你好世界Hello World" />
                            </div>
                            <div class="col-12">
                                <div class="preview-table-wrap">
                                    <table class="table slug-preview-table">
                                        <thead>
                                            <tr>
                                                <th style="width:170px;">生成方式</th>
                                                <th>Slug 预览结果</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td style="color:var(--bs-secondary-color);">保留中文</td>
                                                <td><code id="preview_default" class="slug-code">--</code></td>
                                            </tr>
                                            <tr>
                                                <td style="color:var(--bs-secondary-color);">中文转拼音</td>
                                                <td><code id="preview_pinyin" class="slug-code">--</code></td>
                                            </tr>
                                            <tr>
                                                <td style="color:var(--bs-secondary-color);">翻译成英文</td>
                                                <td><code id="preview_translate" class="slug-code">--</code></td>
                                            </tr>
                                            <tr class="is-current">
                                                <td>当前设置</td>
                                                <td><code id="preview_current" class="slug-code">--</code></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-end align-items-center p-3">
                    <?php if ($canEdit): ?>
                        <button type="button" id="btnSaveSlug" class="btn btn-primary rounded-pill px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i>保存设置
                        </button>
                    <?php else: ?>
                        <span class="small" style="color:var(--bs-secondary-color);"><i class="fa-solid fa-lock me-1"></i>当前账号为只读权限，无法保存修改</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
(function ($) {
    'use strict';

    var saveUrl = <?php echo json_encode(Url::action('System@slugSettings')); ?>;
    var slugAjaxUrl = <?php echo json_encode(Url::action('System@ajaxSlug')); ?>;
    var keyConfigured = <?php echo $keyConfigured ? 'true' : 'false'; ?>;
    var $form = $('#zapForm');
    if (!$form.length) {
        return;
    }

    $form.validate({ignore: ''});

    function byId(id) {
        return document.getElementById(id);
    }

    function notify(msg, bgColor) {
        ZapToast.alert(msg || '操作失败', {bgColor: bgColor, position: Toast_Pos_Center});
    }

    function setText(id, value) {
        $(byId(id)).text(value);
    }

    function updatePreview() {
        var titleEl = byId('test_title');
        var text = titleEl ? String(titleEl.value || '').trim() : '';
        if (!text) {
            setText('preview_default', '--');
            setText('preview_pinyin', '--');
            setText('preview_translate', '--');
            setText('preview_current', '--');
            return;
        }

        var separator = String((byId('slug.separator') && byId('slug.separator').value) || '-');
        var style = String((byId('slug.style') && byId('slug.style').value) || 'default');

        getServerSlug(text, 'default', separator, 'default', function (slug) {
            setText('preview_default', slug || '(空)');
        });
        getServerSlug(text, 'pinyin', separator, 'pinyin', function (slug) {
            setText('preview_pinyin', slug || '(空)');
        });
        getServerSlug(text, 'translate', separator, 'translate', function (slug) {
            setText('preview_translate', slug || '(空)');
        });
        getServerSlug(text, style, separator, 'current', function (slug) {
            setText('preview_current', slug || '(空)');
        });
    }

    var slugTimers = {};
    var slugSeq = {};
    function getServerSlug(title, style, separator, label, callback) {
        slugSeq[label] = (slugSeq[label] || 0) + 1;
        var currentSeq = slugSeq[label];

        if (slugTimers[label]) {
            clearTimeout(slugTimers[label]);
        }
        slugTimers[label] = setTimeout(function () {
            delete slugTimers[label];
            $.ajax({
                url: slugAjaxUrl,
                method: 'GET',
                dataType: 'json',
                data: {title: title, style: style, separator: separator}
            }).done(function (res) {
                if (slugSeq[label] !== currentSeq) {
                    return;
                }
                if (res && res.code === 0) {
                    callback(res.slug);
                } else {
                    callback('--');
                }
            }).fail(function () {
                if (slugSeq[label] === currentSeq) {
                    callback('--');
                }
            });
        }, 250);
    }

    $('#test_title').off('input.slugSettings').on('input.slugSettings', updatePreview);
    if (byId('slug.separator')) {
        $(byId('slug.separator')).off('change.slugSettings').on('change.slugSettings', updatePreview);
    }
    if (byId('slug.style')) {
        $(byId('slug.style')).off('change.slugSettings').on('change.slugSettings', updatePreview);
    }
    updatePreview();

    var saving = false;
    function doSave() {
        if (saving) {
            return false;
        }
        if (!$form.valid()) {
            notify('请检查表单输入', bgWarning);
            return false;
        }
        saving = true;
        var $btn = $('#btnSaveSlug');
        var btnHtml = $btn.html();
        var load = Zap.loading('正在保存，请稍后');
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>保存中...');
        $.ajax({
            url: saveUrl,
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (data) {
            if (data && data.code === 0) {
                notify(data.msg || '保存成功', bgSuccess);
                updatePreview();
            } else {
                notify((data && data.msg) || '保存失败', bgDanger);
            }
        }).fail(function (xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : '保存请求失败，请检查网络连接';
            notify(msg, bgDanger);
        }).always(function () {
            saving = false;
            load.dispose();
            $btn.prop('disabled', false).html(btnHtml);
        });
        return false;
    }

    $('#btnSaveSlug').off('click.slugSettings').on('click.slugSettings', doSave);

    $('#btn-test-translate').off('click.slugSettings').on('click.slugSettings', function () {
        var appid = String((byId('slug.baidu_appid') && byId('slug.baidu_appid').value) || '').trim();
        var key = String((byId('slug.baidu_key') && byId('slug.baidu_key').value) || '').trim();
        var $btn = $(this);
        var $res = $('#test-translate-result');

        if (!appid || (!key && !keyConfigured)) {
            $res.text('请先填写 APP ID 和密钥（或先保存已配置密钥）').css('color', '#dc3545');
            return;
        }

        // 后端 ajaxSlug 仅按已保存的密钥与配置生成 slug，测试前请确保配置已保存
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>测试中...');
        $res.empty();

        $.ajax({
            url: slugAjaxUrl,
            method: 'GET',
            dataType: 'json',
            data: {title: '你好世界', style: 'translate'}
        }).done(function (data) {
            var slug = data && typeof data.slug === 'string' ? data.slug : '';
            if (data && data.code === 0 && slug && slug !== '你好世界' && slug !== 'post') {
                $res.css('color', '#0d6efd')
                    .append($('<i class="fa-solid fa-circle-check me-1"></i>'))
                    .append(document.createTextNode('翻译成功！示例：「你好世界」 → '))
                    .append($('<strong></strong>').text(slug));
            } else if (slug === '你好世界') {
                $res.css('color', '#dc3545').text('翻译失败，返回了原文。请检查 APP ID 和密钥是否正确（并确认已保存）。');
            } else {
                $res.css('color', '#b07d00').text('返回了意外结果：「' + (slug || (data && data.msg) || '') + '」，请检查 API 配置。');
            }
        }).fail(function (xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : '请求失败，请检查网络、权限和 API 地址';
            $res.css('color', '#dc3545').text(msg);
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fa-solid fa-circle-check me-1"></i>测试翻译接口');
        });
    });
})(jQuery);
</script>
