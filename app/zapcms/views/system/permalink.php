<?php
use zap\facades\Url;

$normalizeStructure = static function (string $s): string {
    if (strpos($s, '?') !== false) {
        return '/' . ltrim(rtrim(trim($s), '/'), '/');
    }
    return '/' . trim(trim($s), '/') . '/';
};
$currentStructure = $normalizeStructure((string)($current_structure ?? '/%node_slug%/'));
$currentCatalogPrefix = (string) ($current_catalog_prefix ?? '');
$canEdit = !empty($can_edit);
$siteHome = rtrim(home_url(), '/');

$presets = [
    'plain' => [
        'label'     => '基础型',
        'structure' => '/?n=%node_id%',
        'example'   => $siteHome . '/?n=123',
    ],
    'day_name' => [
        'label'     => '日期和名称型',
        'structure' => '/%year%/%monthnum%/%day%/%node_slug%/',
        'example'   => $siteHome . '/2024/01/15/sample-post/',
    ],
    'month_name' => [
        'label'     => '月份和名称型',
        'structure' => '/%year%/%monthnum%/%node_slug%/',
        'example'   => $siteHome . '/2024/01/sample-post/',
    ],
    'numeric' => [
        'label'     => '数字型',
        'structure' => '/archives/%node_id%',
        'example'   => $siteHome . '/archives/123',
    ],
    'post_name' => [
        'label'     => '文章名称型',
        'structure' => '/%node_slug%/',
        'example'   => $siteHome . '/sample-post/',
    ],
];

$presetMap = [];
$currentPreset = 'custom';
foreach ($presets as $key => &$preset) {
    $preset['structure'] = $normalizeStructure($preset['structure']);
    $presetMap[$key] = $preset['structure'];
    if ($preset['structure'] === $currentStructure) {
        $currentPreset = $key;
    }
}
unset($preset);

$structureTags = [
    '%year%'      => '发布年份（如 2024）',
    '%monthnum%'  => '发布月份（如 01）',
    '%day%'       => '发布日期（如 31）',
    '%node_slug%' => '文章别名（slug）',
    '%node_id%'   => '节点 ID',
    '%node_type%' => '内容类型（article, product 等）',
];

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

.permalink-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); overflow: hidden; }
.permalink-card .card-header { background: var(--bs-body-bg); border-bottom: 1px solid var(--bs-border-color); padding: .9rem 1.15rem; }
.permalink-card .card-header::before, .permalink-card .card-header::after { content: none !important; display: none !important; }
.permalink-card .card-title { font-size: .95rem; font-weight: 600; color: var(--bs-emphasis-color); }
.permalink-card .form-label { font-size: .85rem; font-weight: 500; color: var(--bs-body-color); }
.permalink-card .form-control { border-radius: .5rem; border-color: var(--bs-border-color); background-color: var(--bs-body-bg); color: var(--bs-body-color); }
.permalink-card .input-group-text { border-radius: .5rem; border-color: var(--bs-border-color); background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .8rem; }

.permalink-option { padding: .8rem 1rem; border: 1px solid var(--bs-border-color); border-radius: .75rem; transition: border-color .18s ease, background-color .18s ease; background: var(--bs-body-bg); cursor: pointer; }
.permalink-option:hover { border-color: rgba(13,110,253,.45); }
.permalink-option.is-selected, .permalink-option:has(input:checked) { border-color: #0d6efd; background-color: rgba(13,110,253,.05); }
.permalink-option .form-check { padding-left: 1.85rem; }
.permalink-option .form-check-input { margin-top: .22rem; cursor: pointer; }
.permalink-option .form-check-label { cursor: pointer; font-size: .88rem; line-height: 1.45; }
.permalink-option.is-disabled, .permalink-option.is-disabled .form-check-label { cursor: default; }
.form-check-input:checked { background-color: #0d6efd; border-color: #0d6efd; }
.permalink-example { font-family: var(--bs-font-monospace); font-size: .76rem; color: #0d6efd; word-break: break-all; }
.tag-btn { cursor: pointer; border-radius: 999px !important; background: rgba(13,110,253,.08); border: 1px solid rgba(13,110,253,.16); color: #0d6efd; padding: .35rem .75rem; transition: background-color .18s ease, border-color .18s ease; }
.tag-btn:hover { background: rgba(13,110,253,.14); border-color: rgba(13,110,253,.35); color: #0d6efd; }
.tag-btn code { color: #0d6efd; font-size: .78rem; }
.tag-btn .tag-desc { color: var(--bs-secondary-color); font-size: .73rem; }
.permalink-preview-box { background: rgba(13,110,253,.06); border: 1px solid rgba(13,110,253,.16); border-radius: .75rem; padding: .7rem .9rem; color: var(--bs-body-color); font-size: .84rem; }
.permalink-info-list li { display: flex; gap: .55rem; align-items: flex-start; margin-bottom: .75rem; font-size: .83rem; color: var(--bs-body-color); line-height: 1.55; }
.permalink-info-list li:last-child { margin-bottom: 0; }
.permalink-info-list li > i { margin-top: .2rem; flex-shrink: 0; }
</style>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card permalink-card mb-3">
                <div class="card-header d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:30px;height:30px;background:rgba(13,110,253,.1);color:#0d6efd;"><i class="fa-solid fa-link"></i></span>
                    <h3 class="card-title mb-0">内容固定链接</h3>
                </div>
                <div class="card-body">
                    <p class="mb-3 small" style="color:var(--bs-secondary-color);">
                        选择或自定义内容（文章、页面、产品等）的 URL 结构。不同的结构会影响链接的美观性和 SEO 效果。
                    </p>

                    <div class="permalink-options">
                        <?php foreach ($presets as $key => $preset): ?>
                        <div class="permalink-option mb-2 <?php echo $currentPreset === $key ? 'is-selected' : ''; ?> <?php echo $canEdit ? '' : 'is-disabled'; ?>">
                            <div class="form-check mb-0">
                                <input class="form-check-input permalink-radio" type="radio"
                                       name="permalink_preset" id="preset_<?php echo e($key); ?>"
                                       value="<?php echo e($key); ?>"
                                       <?php echo $currentPreset === $key ? 'checked' : ''; ?>
                                       <?php echo $canEdit ? '' : 'disabled'; ?>>
                                <label class="form-check-label w-100" for="preset_<?php echo e($key); ?>">
                                    <strong><?php echo htmlspecialchars($preset['label']); ?></strong>
                                    <code class="ms-2" style="color:var(--bs-secondary-color); font-size:.78rem;"><?php echo htmlspecialchars($preset['structure']); ?></code>
                                    <span class="d-block mt-1 permalink-example">示例：<?php echo htmlspecialchars($preset['example']); ?></span>
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <div class="permalink-option mb-3 <?php echo $currentPreset === 'custom' ? 'is-selected' : ''; ?> <?php echo $canEdit ? '' : 'is-disabled'; ?>">
                            <div class="form-check mb-0">
                                <input class="form-check-input permalink-radio" type="radio"
                                       name="permalink_preset" id="preset_custom"
                                       value="custom"
                                       <?php echo $currentPreset === 'custom' ? 'checked' : ''; ?>
                                       <?php echo $canEdit ? '' : 'disabled'; ?>>
                                <label class="form-check-label w-100" for="preset_custom">
                                    <strong>自定义结构</strong>
                                </label>
                            </div>
                        </div>

                        <div class="mb-3" id="custom_structure_box" style="<?php echo $currentPreset === 'custom' ? '' : 'display:none;'; ?>">
                            <div class="input-group">
                                <span class="input-group-text"><?php echo htmlspecialchars($siteHome); ?></span>
                                <input type="text" class="form-control font-monospace"
                                       id="custom_structure" name="custom_structure"
                                       value="<?php echo htmlspecialchars($currentPreset === 'custom' ? $currentStructure : '/%node_slug%/'); ?>"
                                       placeholder="/%node_slug%/"
                                       <?php echo $canEdit ? '' : 'readonly'; ?>>
                            </div>
                            <div class="form-text">请以 <code>/</code> 开头，并使用下方支持的标签</div>
                        </div>

                        <div class="mt-3">
                            <p class="form-label mb-2">可用标签：</p>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($structureTags as $tag => $desc): ?>
                                <button type="button" class="btn btn-sm rounded-pill tag-btn"
                                        data-tag="<?php echo e($tag); ?>" title="<?php echo e($desc); ?>"
                                        <?php echo $canEdit ? '' : 'disabled'; ?>>
                                    <code class="me-1"><?php echo e($tag); ?></code><span class="tag-desc"><?php echo e($desc); ?></span>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card permalink-card">
                <div class="card-header d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:30px;height:30px;background:rgba(13,110,253,.1);color:#0d6efd;"><i class="fa-solid fa-folder-tree"></i></span>
                    <h3 class="card-title mb-0">栏目前缀</h3>
                </div>
                <div class="card-body">
                    <p class="mb-3 small" style="color:var(--bs-secondary-color);">
                        设置栏目（Catalog）URL 的前缀，留空则栏目直接以 <code>/slug</code> 形式访问。
                        例如，栏目 "产品中心" 的 slug 为 <code>products</code> 时，完整链接如下预览所示。
                    </p>

                    <div class="mb-3">
                        <label for="catalog_prefix" class="form-label">栏目前缀</label>
                        <div class="input-group">
                            <span class="input-group-text"><?php echo htmlspecialchars($siteHome); ?>/</span>
                            <input type="text" class="form-control" id="catalog_prefix"
                                   name="catalog_prefix" value="<?php echo htmlspecialchars($currentCatalogPrefix); ?>"
                                   placeholder="留空则直接以 /slug 访问"
                                   <?php echo $canEdit ? '' : 'readonly'; ?>>
                        </div>
                        <div class="form-text">只能使用字母、数字、下划线和连字符；留空则栏目直接以 <code>/slug</code> 访问</div>
                    </div>

                    <div class="permalink-preview-box">
                        <i class="fa-solid fa-eye me-1" style="color:#0d6efd;"></i>
                        预览：<code id="catalog_preview_url" style="color:#0d6efd;"><?php echo htmlspecialchars($siteHome . ($currentCatalogPrefix !== '' ? '/' . $currentCatalogPrefix . '/products' : '/products')); ?></code>
                    </div>

                    <div class="mt-3 pt-3 border-top d-flex justify-content-end align-items-center" style="border-color:var(--bs-border-color) !important;">
                        <?php if ($canEdit): ?>
                            <button type="button" id="save-permalink" class="btn btn-primary btn-sm rounded-pill px-4">
                                <i class="fa-solid fa-floppy-disk me-1"></i>保存设置
                            </button>
                        <?php else: ?>
                            <span class="small" style="color:var(--bs-secondary-color);"><i class="fa-solid fa-lock me-1"></i>当前账号为只读权限，无法保存修改</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card permalink-card">
                <div class="card-header d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:30px;height:30px;background:rgba(13,110,253,.1);color:#0d6efd;"><i class="fa-solid fa-circle-info"></i></span>
                    <h3 class="card-title mb-0">关于固定链接</h3>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0 permalink-info-list">
                        <li>
                            <i class="fa-solid fa-star" style="color:#e0a800;"></i>
                            <span><strong>推荐使用"文章名称型"</strong>，简洁明了，对 SEO 最友好。</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-triangle-exclamation" style="color:#d9534f;"></i>
                            <span><strong>修改链接结构后</strong>，已有的链接将发生变化，请谨慎操作。</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-circle-check" style="color:#0d6efd;"></i>
                            <span>如果内容已有 <code>slug</code>（别名），系统会优先使用 slug 生成链接。</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-circle-check" style="color:#0d6efd;"></i>
                            <span>栏目前缀可以改为 <code>shop</code>、<code>category</code> 等任意名称，留空则栏目直接以 <code>/slug</code> 访问。</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-circle-check" style="color:#0d6efd;"></i>
                            <span>支持 <code>%node_type%</code> 标签，可以在 URL 中包含内容类型（如 <code>/article/my-post/</code>）。</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

<script>
(function ($) {
    'use strict';

    var canEdit = <?php echo $canEdit ? 'true' : 'false'; ?>;
    var presetMap = <?php echo json_encode($presetMap); ?>;
    var siteHome = <?php echo json_encode($siteHome); ?>;
    var $radios = $('.permalink-radio');
    var customInput = document.getElementById('custom_structure');
    var $customBox = $('#custom_structure_box');
    var catalogInput = document.getElementById('catalog_prefix');
    var $catalogPreview = $('#catalog_preview_url');

    function syncOptionState() {
        $('.permalink-option').each(function () {
            var checked = $(this).find('.permalink-radio').prop('checked');
            $(this).toggleClass('is-selected', checked);
        });
    }

    function updateCatalogPreview() {
        if (!catalogInput) {
            return;
        }
        var prefix = String(catalogInput.value || '').replace(/[^a-zA-Z0-9_-]/g, '');
        $catalogPreview.text(siteHome + (prefix ? '/' + prefix + '/products' : '/products'));
    }

    $radios.off('.permalink').on('change.permalink', function () {
        var val = this.value;
        syncOptionState();
        if (val === 'custom') {
            $customBox.show();
            if (canEdit && customInput) {
                customInput.focus();
            }
        } else {
            $customBox.hide();
            if (customInput) {
                customInput.value = presetMap[val] || '/%node_slug%/';
            }
        }
    });

    $('.permalink-option').off('click.permalinkCard').on('click.permalinkCard', function (e) {
        if (!canEdit || $(e.target).closest('input, label, a, button').length) {
            return;
        }
        var $radio = $(this).find('.permalink-radio');
        if (!$radio.prop('disabled')) {
            $radio.trigger('click');
        }
    });

    if (customInput) {
        $(customInput).off('.permalink').on('input.permalink', function (e) {
            if (canEdit && (e.originalEvent || e.type === 'input.permalinkManual')) {
                $('#preset_custom').prop('checked', true);
                $customBox.show();
                syncOptionState();
            }
        });
    }

    $('.tag-btn').off('.permalink').on('click.permalink', function () {
        if (!canEdit || !customInput) {
            return;
        }
        var tag = $(this).data('tag');
        tag = String(tag || '');
        if (!tag) {
            return;
        }
        $('#preset_custom').prop('checked', true);
        $customBox.show();
        syncOptionState();

        var pos = typeof customInput.selectionStart === 'number' ? customInput.selectionStart : customInput.value.length;
        var before = customInput.value.substring(0, pos);
        var after = customInput.value.substring(pos);
        customInput.value = before + tag + after;
        customInput.focus();
        customInput.setSelectionRange(pos + tag.length, pos + tag.length);
    });

    if (catalogInput) {
        $(catalogInput).off('.permalink').on('input.permalink', function () {
            var clean = String(this.value || '').replace(/[^a-zA-Z0-9_-]/g, '');
            if (this.value !== clean) {
                this.value = clean;
            }
            updateCatalogPreview();
        });
    }

    var saving = false;
    $('#save-permalink').off('.permalink').on('click.permalink', function () {
        if (saving || !canEdit) {
            return;
        }
        var $btn = $(this);
        var btnHtml = $btn.html();
        var checked = $radios.filter(':checked');
        var selectedPreset = checked.length ? checked.val() : 'custom';
        var structure = selectedPreset === 'custom'
            ? (customInput ? customInput.value : '/%node_slug%/')
            : (presetMap[selectedPreset] || '/%node_slug%/');

        structure = structure.replace(/^\/+|\/+$/g, '');
        structure = structure.indexOf('?') !== -1 ? '/' + structure : '/' + structure + '/';
        var catalogPrefix = catalogInput ? String(catalogInput.value || '').replace(/[^a-zA-Z0-9_-]/g, '') : '';

        saving = true;
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>保存中...');

        $.ajax({
            url: <?php echo json_encode(Url::action('System@permalink')); ?>,
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            contentType: 'application/x-www-form-urlencoded; charset=UTF-8',
            data: {
                permalink_structure: structure,
                catalog_prefix: catalogPrefix
            },
            dataType: 'json'
        }).done(function (data) {
            if (data && data.code === 0) {
                ZapToast.alert(data.msg || '设置已保存', {bgColor: bgSuccess, position: Toast_Pos_Center});
                updateCatalogPreview();
            } else {
                ZapToast.alert((data && data.msg) || '保存失败', {bgColor: bgDanger, position: Toast_Pos_Center});
            }
        }).fail(function (xhr) {
            var msg = (xhr && xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : '保存请求失败，请检查网络连接';
            ZapToast.alert(msg, {bgColor: bgDanger, position: Toast_Pos_Center});
        }).always(function () {
            saving = false;
            $btn.prop('disabled', false).html(btnHtml);
        });
    });

    syncOptionState();
    updateCatalogPreview();
})(jQuery);
</script>
