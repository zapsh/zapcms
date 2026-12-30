<?php

use zapcms\support\Asset;
use zap\facades\Url;

Asset::library('jqueryvalidation');
IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = !empty($can_edit);
/**
 * @var array $options
 * @var array $server
 * @var array $cache
 * @var bool $crypto_available
 * @var bool $can_edit
 * @var string $csrf_token
 * @var string $csrf_token_name
 * @var string $csrf_token_hash
 */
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

.settings-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); overflow: hidden; }
.settings-card-header { background: var(--bs-body-bg); border-bottom: 0 !important; padding: .9rem 1rem .4rem; }
.settings-card-header::before, .settings-card-header::after { content: none !important; display: none !important; }
.settings-tabs { gap: .35rem; }
.settings-tabs .nav-link { border-radius: 999px; font-size: .83rem; font-weight: 500; color: var(--bs-body-color); padding: .45rem .9rem; transition: background-color .18s ease, color .18s ease; }
.settings-tabs .nav-link:hover { background: rgba(13,110,253,.06); color: #0d6efd; }
.settings-tabs .nav-link.active { background: rgba(13,110,253,.1) !important; color: #0d6efd !important; }
.settings-card .tab-content { background: var(--bs-body-bg); }
#zapForm .form-label { font-size: .85rem; font-weight: 500; color: var(--bs-body-color); }
#zapForm .form-control, #zapForm .form-select { border-radius: .5rem; border-color: var(--bs-border-color); background-color: var(--bs-body-bg); color: var(--bs-body-color); }
#zapForm .input-group-text { border-radius: .5rem; border-color: var(--bs-border-color); background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
#zapForm .form-check-input:checked { background-color: #0d6efd; border-color: #0d6efd; }
#zapForm .form-check.form-switch .form-check-input:checked { background-color: #0d6efd; border-color: #0d6efd; }
.settings-footer { background: var(--bs-body-bg) !important; border-top: 1px solid var(--bs-border-color) !important; border-radius: 0 0 .85rem .85rem; padding: .85rem 1rem; }
.soft-note { background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color); border-radius: .75rem; color: var(--bs-body-color); }
#zapForm .alert-info { background: rgba(13,110,253,.06); border: 1px solid rgba(13,110,253,.16); color: var(--bs-body-color); border-radius: .75rem; }
.inner-panel { border: 1px solid var(--bs-border-color); border-radius: .75rem; background: var(--bs-tertiary-bg); padding: .85rem; }
.provider-block { border: 1px solid var(--bs-border-color) !important; border-radius: .75rem; background: var(--bs-body-bg); margin-bottom: .85rem; overflow: hidden; scroll-margin-top: 80px; transition: border-color .2s ease, box-shadow .2s ease; }
.provider-block.is-default { border-color: rgba(13,110,253,.45) !important; box-shadow: 0 0 0 3px rgba(13,110,253,.06); }
.provider-head { display: flex; align-items: center; flex-wrap: wrap; gap: .35rem; padding: .75rem 1rem; cursor: pointer; font-size: .88rem; font-weight: 600; color: var(--bs-body-color); user-select: none; background: var(--bs-tertiary-bg); }
.provider-block.is-open .provider-head { border-bottom: 1px solid var(--bs-border-color); }
.provider-head .chevron { transition: transform .2s ease; font-size: .78rem; color: var(--bs-secondary-color); }
.provider-block.is-open .provider-head .chevron { transform: rotate(180deg); color: #0d6efd; }
#zapForm .provider-body { display: none; padding: .85rem 1rem; margin-bottom: 0; }
#zapForm .provider-block.is-open .provider-body { display: flex; }
#zapForm .provider-block .badge { border-radius: 999px; font-weight: 500; }

#zapForm .row.g-2 { row-gap: .85rem; }
#zapForm .form-control, #zapForm .form-select { padding-top: .4rem; padding-bottom: .4rem; font-size: .85rem; }
#zapForm .form-control.is-invalid, #zapForm .form-select.is-invalid { border-color: #dc3545; }
#zapForm .field-error { color: #dc3545; font-size: .76rem; margin-top: .25rem; display: block; }

.form-section { border: 1px solid var(--bs-border-color); border-radius: .8rem; padding: 1.05rem 1.15rem; margin-bottom: 1rem; background: var(--bs-body-bg); box-shadow: 0 1px 3px rgba(15,23,42,.02); }
.form-section:last-child { margin-bottom: 0; }
.form-section-head { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; margin-bottom: .9rem; padding-bottom: .65rem; border-bottom: 1px dashed var(--bs-border-color); }
.form-section-head .sec-icon { width: 30px; height: 30px; border-radius: .55rem; background: rgba(13,110,253,.1); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .82rem; flex-shrink: 0; }
.form-section-head h6 { margin: 0; font-size: .92rem; font-weight: 600; color: var(--bs-emphasis-color); }
.form-section-head .sec-desc { font-size: .78rem; color: var(--bs-secondary-color); }

details.form-section { padding: 0; }
details.form-section > summary { list-style: none; cursor: pointer; padding: .95rem 1.15rem; display: flex; align-items: center; gap: .55rem; user-select: none; }
details.form-section > summary::-webkit-details-marker { display: none; }
details.form-section > summary .sec-icon { width: 30px; height: 30px; border-radius: .55rem; background: rgba(13,110,253,.1); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .82rem; flex-shrink: 0; }
details.form-section > summary .sec-body-wrap { flex: 1 1 auto; min-width: 0; }
details.form-section > summary .chevron { flex-shrink: 0; }
details.form-section > summary .chevron { color: var(--bs-secondary-color); font-size: .8rem; transition: transform .2s ease; }
details.form-section[open] > summary { border-bottom: 1px dashed var(--bs-border-color); margin-bottom: .9rem; }
details.form-section[open] > summary .chevron { transform: rotate(180deg); color: #0d6efd; }
details.form-section > .details-body { padding: 0 1.15rem 1.05rem; }

.settings-tabs .tab-dirty-dot { display: none; width: 6px; height: 6px; border-radius: 50%; background: #f59e0b; margin-left: .35rem; vertical-align: 2px; }
.settings-tabs .nav-link.is-dirty .tab-dirty-dot { display: inline-block; }

.failover-chips { display: flex; flex-wrap: wrap; gap: .45rem; padding: .1rem 0 .2rem; }
.failover-chip { display: inline-flex; align-items: center; gap: .35rem; padding: .34rem .75rem; border-radius: 999px; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); font-size: .8rem; cursor: pointer; transition: all .15s ease; user-select: none; }
.failover-chip:hover:not(:disabled) { border-color: rgba(13,110,253,.45); color: #0d6efd; }
.failover-chip.is-active { background: rgba(13,110,253,.1); border-color: rgba(13,110,253,.45); color: #0d6efd; font-weight: 500; }
.failover-chip .order-badge { min-width: 1.15rem; height: 1.15rem; padding: 0 .3rem; border-radius: 999px; background: #0d6efd; color: #fff; font-size: .68rem; display: inline-flex; align-items: center; justify-content: center; }
.failover-chip.is-default-provider { opacity: .55; cursor: not-allowed; }

.secret-input-group .btn-secret-eye { border-color: var(--bs-border-color); color: var(--bs-secondary-color); background: var(--bs-body-bg); border-top-left-radius: 0 !important; }
.secret-input-group .btn-secret-eye:hover { color: #0d6efd; }
.secret-input-group .form-control { border-top-right-radius: 0 !important; }

#website\.head_script, #website\.foot_script { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: .8rem; }

.brand-logo-preview { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-bottom: .6rem; }
.blp-stage { position: relative; height: 72px; border-radius: .6rem; border: 1px solid var(--bs-border-color); display: flex; align-items: center; justify-content: center; padding: 10px 12px; overflow: hidden; }
.blp-stage-dark { background: linear-gradient(135deg, #0f172a, #1e293b); color: rgba(255,255,255,.5); }
.blp-stage-light { background: #fff; color: #6c757d; }
.blp-stage img { max-height: 48px; max-width: 100%; width: auto; object-fit: contain; display: none; }
.blp-stage.has-img img { display: block; }
.blp-stage.has-img .blp-empty { display: none; }
.blp-empty { font-size: .74rem; }
.blp-tag { position: absolute; top: 4px; right: 7px; font-size: .64rem; opacity: .55; }
.blp-stage-dark .blp-tag { color: #cbd5e1; }
.brand-favicon-preview { height: 72px; box-sizing: border-box; margin-bottom: .6rem; border: 1px solid var(--bs-border-color); border-radius: .6rem; overflow: hidden; background: var(--bs-tertiary-bg); display: flex; flex-direction: column; justify-content: center; }
.bfp-browser-bar { padding: 8px 12px; width: 100%; box-sizing: border-box; }
.bfp-tab { display: inline-flex; align-items: center; gap: .45rem; max-width: 240px; padding: 5px 11px; border-radius: 8px 8px 0 0; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-bottom: 0; font-size: .76rem; color: var(--bs-body-color); box-shadow: 0 -1px 4px rgba(15,23,42,.04); }
.bfp-tab img { width: 16px; height: 16px; object-fit: contain; display: none; flex-shrink: 0; }
.bfp-tab.has-img img { display: block; }
.bfp-tab .bfp-default-icon { color: #64748b; font-size: 13px; }
.bfp-tab.has-img .bfp-default-icon { display: none; }
.bfp-tab-title { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
.bfp-tab-close { margin-left: 4px; color: var(--bs-secondary-color); font-size: .85rem; line-height: 1; }
.brand-logo-preview, .brand-favicon-preview { max-width: 100%; }
#zapForm .input-group > .form-control:not(:last-child), #zapForm .input-group > .form-select:not(:last-child) { border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important; }
#zapForm .input-group > .form-control:not(:first-child), #zapForm .input-group > .form-select:not(:first-child) { border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important; }
#zapForm .input-group > .input-group-text:not(:first-child) { border-top-left-radius: 0; border-bottom-left-radius: 0; }
#zapForm .input-group > .input-group-text:not(:last-child) { border-top-right-radius: 0; border-bottom-right-radius: 0; }
#zapForm .input-group > .btn:not(:last-child) { border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important; }
#zapForm .input-group > .btn:not(:first-child) { border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important; }
#zapForm .secret-input-group .btn-secret-eye:last-child { border-top-right-radius: .5rem !important; border-bottom-right-radius: .5rem !important; }

.brand-input-group .form-control { min-height: 36px; font-size: .83rem; border-color: var(--bs-border-color); }
.brand-input-group .input-group-text { min-height: 36px; padding: 0 .65rem; font-size: .82rem; background: var(--bs-tertiary-bg); }
#zapForm .brand-input-group > .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 36px; font-size: .8rem; white-space: nowrap; padding: .35rem .8rem; border-color: var(--bs-border-color); }
#zapForm .brand-input-group > .btn.btn-outline-primary { background: rgba(13,110,253,.06); color: #0d6efd; border-color: rgba(13,110,253,.32); border-left-width: 0; }
#zapForm .brand-input-group > .btn.btn-outline-primary:hover { background: #0d6efd; border-color: #0d6efd; color: #fff; }
#zapForm .brand-input-group > .btn:last-child { padding-left: .65rem; padding-right: .65rem; }
[data-bs-theme="dark"] .brand-input-group > .btn.btn-outline-primary { color: #6ea8fe; }

@media (max-width: 991.98px) {
    .settings-tabs { flex-wrap: nowrap !important; overflow-x: auto; padding-bottom: .2rem; scrollbar-width: none; }
    .settings-tabs::-webkit-scrollbar { display: none; }
    .settings-tabs .nav-link { white-space: nowrap; }
}
</style>

<form id="zapForm"<?php echo $canEdit ? '' : ' class="is-readonly"'; ?> novalidate>
    <div class="row g-3">
        <div class="col-12">
            <div class="card settings-card">
                <div class="card-header settings-card-header">
                    <ul class="nav nav-pills settings-tabs flex-wrap me-auto" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="general-tab" data-bs-toggle="tab"
                                    data-bs-target="#general-tab-pane" type="button" role="tab"
                                    aria-controls="general-tab-pane" aria-selected="true">
                                <i class="fa-solid fa-sliders me-1"></i>站点设置
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="third-party-tab" data-bs-toggle="tab"
                                    data-bs-target="#third-party-tab-pane" type="button" role="tab"
                                    aria-controls="third-party-tab-pane" aria-selected="false">
                                <i class="fa-solid fa-code me-1"></i>统计与嵌入代码
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="smtp-tab" data-bs-toggle="tab"
                                    data-bs-target="#smtp-tab-pane" type="button" role="tab"
                                    aria-controls="smtp-tab-pane" aria-selected="false">
                                <i class="fa-solid fa-envelope me-1"></i>邮件设置
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="sms-tab" data-bs-toggle="tab"
                                    data-bs-target="#sms-tab-pane" type="button" role="tab"
                                    aria-controls="sms-tab-pane" aria-selected="false">
                                <i class="fa-solid fa-comment-sms me-1"></i>短信设置
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="upload-tab" data-bs-toggle="tab"
                                    data-bs-target="#upload-tab-pane" type="button" role="tab"
                                    aria-controls="upload-tab-pane" aria-selected="false">
                                <i class="fa-solid fa-cloud-arrow-up me-1"></i>文件上传
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="server-tab" data-bs-toggle="tab"
                                    data-bs-target="#server-tab-pane" type="button" role="tab"
                                    aria-controls="server-tab-pane" aria-selected="false">
                                <i class="fa-solid fa-server me-1"></i>系统
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="cache-tab" data-bs-toggle="tab"
                                    data-bs-target="#cache-tab-pane" type="button" role="tab"
                                    aria-controls="cache-tab-pane" aria-selected="false">
                                <i class="fa-solid fa-database me-1"></i>缓存
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content card-body p-3">
                    <?php if (!$crypto_available): ?>
                    <div class="alert alert-warning d-flex align-items-center mb-3 py-2 px-3 small" role="alert">
                        <i class="fa-solid fa-key me-2"></i>
                        <div>当前未配置加密密钥 <code>app_key</code>，密码与 API 密钥输入框已禁用。请先在 <code>config/config.php</code> 配置 <code>app_key</code>（或环境变量 <code>ZAP_APP_KEY</code>）后再保存密钥。</div>
                    </div>
                    <?php endif; ?>
                    <div class="tab-pane fade show active" id="general-tab-pane" role="tabpanel"
                         aria-labelledby="general-tab" tabindex="0">
                        <!-- 基础信息 -->
                        <div class="form-section">
                            <div class="form-section-head">
                                <span class="sec-icon"><i class="fa-solid fa-circle-info"></i></span>
                                <h6>基础信息</h6>
                                <span class="sec-desc">站点名称、副标题与对外访问地址</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="website.title" class="form-label small">站点名称 <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="website.title" name="options[website.title]"
                                           placeholder="网站名称" maxlength="100" required value="<?php echo e($options['website.title'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="website.slogan" class="form-label small">网站副标题</label>
                                    <input type="text" class="form-control" id="website.slogan" name="options[website.slogan]"
                                           placeholder="网站副标题（一句话介绍站点定位）" maxlength="100" value="<?php echo e($options['website.slogan'] ?? ''); ?>" />
                                </div>
                                <div class="col-12">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                        <label for="website.url" class="form-label small mb-0">网站网址</label>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btnFillCurrentUrl">
                                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i>使用当前访问域名
                                        </button>
                                    </div>
                                    <input type="text" inputmode="url" class="form-control" id="website.url" name="options[website.url]"
                                           placeholder="https://example.com" value="<?php echo htmlspecialchars($options['website.url'] ?? '', ENT_QUOTES);?>" />
                                    <div class="form-text">需为完整的 <code>http://</code> 或 <code>https://</code> 地址（末尾 <code>/</code> 保存时自动去除），用于固定链接、附件绝对地址等；留空则自动使用当前访问地址。</div>
                                </div>
                            </div>
                        </div>

                        <!-- 品牌标识：网站 Logo 与浏览器图标（ICO） -->
                        <div class="form-section">
                            <div class="form-section-head">
                                <span class="sec-icon"><i class="fa-solid fa-image"></i></span>
                                <h6>品牌标识</h6>
                                <span class="sec-desc">网站 Logo 与浏览器标签页图标（Favicon / ICO），所有前台主题通用</span>
                            </div>
                            <div class="row g-3 align-items-start">
                                <div class="col-lg-7">
                                    <label for="website.logo" class="form-label small">网站 Logo</label>
                                    <div class="brand-logo-preview">
                                        <div class="blp-stage blp-stage-dark<?php echo trim((string)($options['website.logo'] ?? '')) !== '' ? ' has-img' : ''; ?>" id="logoStageDark">
                                            <span class="blp-tag">深色背景</span>
                                            <img id="logoPreviewDark" src="<?php echo htmlspecialchars(trim((string)($options['website.logo'] ?? '')), ENT_QUOTES); ?>" alt="Logo 深色底预览">
                                            <span class="blp-empty">当前使用主题默认 Logo</span>
                                        </div>
                                        <div class="blp-stage blp-stage-light<?php echo trim((string)($options['website.logo'] ?? '')) !== '' ? ' has-img' : ''; ?>" id="logoStageLight">
                                            <span class="blp-tag">浅色背景</span>
                                            <img id="logoPreviewLight" src="<?php echo htmlspecialchars(trim((string)($options['website.logo'] ?? '')), ENT_QUOTES); ?>" alt="Logo 浅色底预览">
                                            <span class="blp-empty">当前使用主题默认 Logo</span>
                                        </div>
                                    </div>
                                    <div class="input-group brand-input-group">
                                        <span class="input-group-text"><i class="fa-regular fa-image"></i></span>
                                        <input type="text" class="form-control" id="website.logo" name="options[website.logo]"
                                               maxlength="500" placeholder="留空使用默认 Logo，可输入路径或选择图片"
                                               value="<?php echo htmlspecialchars(trim((string)($options['website.logo'] ?? '')), ENT_QUOTES); ?>" />
                                        <button type="button" class="btn btn-outline-primary js-brand-btn" data-zap-toggle="image"
                                                data-zap-target="[id='website.logo']" data-zap-size="original"
                                                <?php echo $canEdit ? '' : 'style="display:none;"'; ?>>
                                            <i class="fa-solid fa-folder-open me-1"></i>选择图片
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary js-brand-clear" data-input="website.logo"
                                                title="清空并恢复主题默认 Logo" <?php echo $canEdit ? '' : 'style="display:none;"'; ?>>
                                            <i class="fa-solid fa-rotate-left"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">建议透明底 PNG 或 SVG，比例约 2:1～3:1、显示高度约 40px；左侧预览同时模拟深浅底色效果。保存后前台即时生效。</div>
                                </div>
                                <div class="col-lg-5">
                                    <label for="website.favicon" class="form-label small">浏览器图标（Favicon / ICO）</label>
                                    <div class="brand-favicon-preview">
                                        <div class="bfp-browser-bar">
                                            <div class="bfp-tab<?php echo trim((string)($options['website.favicon'] ?? '')) !== '' ? ' has-img' : ''; ?>" id="faviconTabPreview">
                                                <i class="fa-solid fa-globe bfp-default-icon"></i>
                                                <img id="faviconPreviewImg" src="<?php echo htmlspecialchars(trim((string)($options['website.favicon'] ?? '')), ENT_QUOTES); ?>" alt="">
                                                <span class="bfp-tab-title" id="faviconPreviewTitle"><?php echo e(trim((string)($options['website.title'] ?? '')) ?: 'ZAP CMS'); ?></span>
                                                <span class="bfp-tab-close">×</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="input-group brand-input-group">
                                        <span class="input-group-text"><i class="fa-solid fa-globe"></i></span>
                                        <input type="text" class="form-control" id="website.favicon" name="options[website.favicon]"
                                               maxlength="500" placeholder="留空使用默认图标，可填 .ico / .png"
                                               value="<?php echo htmlspecialchars(trim((string)($options['website.favicon'] ?? '')), ENT_QUOTES); ?>" />
                                        <button type="button" class="btn btn-outline-primary js-brand-btn" data-zap-toggle="image"
                                                data-zap-target="[id='website.favicon']" data-zap-size="original"
                                                <?php echo $canEdit ? '' : 'style="display:none;"'; ?>>
                                            <i class="fa-solid fa-folder-open me-1"></i>选择图标
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary js-brand-clear" data-input="website.favicon"
                                                title="清空图标" <?php echo $canEdit ? '' : 'style="display:none;"'; ?>>
                                            <i class="fa-solid fa-rotate-left"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">建议 <code>32×32</code> 或 <code>64×64</code> 的 <code>.ico</code> 或正方形透明 PNG；选择后上方模拟浏览器标签页会实时预览效果。</div>
                                </div>
                            </div>
                        </div>

                        <!-- SEO 信息 -->
                        <div class="form-section">
                            <div class="form-section-head">
                                <span class="sec-icon"><i class="fa-solid fa-magnifying-glass-chart"></i></span>
                                <h6>SEO 信息</h6>
                                <span class="sec-desc">搜索引擎收录展示的关键词与摘要</span>
                            </div>
                            <div class="row g-3 align-items-start">
                                <div class="col-md-5">
                                    <label for="website.keywords" class="form-label small">网站关键词</label>
                                    <input type="text" class="form-control" id="website.keywords"
                                           placeholder="如 ZapCMS,内容管理系统" maxlength="200" name="options[website.keywords]"
                                           value="<?php echo e($options['website.keywords'] ?? ''); ?>" />
                                    <div class="form-text">多个关键词用英文逗号分隔，保存时自动统一中文逗号并去重（最多 200 字）。</div>
                                </div>
                                <div class="col-md-7">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <label for="website.description" class="form-label small mb-0">网站简介</label>
                                        <span class="small text-muted desc-counter" data-target="website.description">0/200</span>
                                    </div>
                                    <textarea rows="3" class="form-control" id="website.description" maxlength="200"
                                              placeholder="用一两句话概括网站主要内容与特色，有利于搜索摘要展示（200 字以内）" name="options[website.description]"><?php echo e($options['website.description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- 页脚与联系信息 -->
                        <div class="form-section">
                            <div class="form-section-head">
                                <span class="sec-icon"><i class="fa-solid fa-address-card"></i></span>
                                <h6>页脚与联系信息</h6>
                                <span class="sec-desc">展示在主题页脚或联系我们位置的公开信息</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="website.icp" class="form-label small">ICP备案信息</label>
                                    <input type="text" class="form-control" id="website.icp"
                                           placeholder="如 浙ICP备00000000号" maxlength="100" name="options[website.icp]"
                                           value="<?php echo e($options['website.icp'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="website.copyright" class="form-label small">版权信息</label>
                                    <input type="text" class="form-control" id="website.copyright"
                                           placeholder="如 ZapCMS 版权所有" maxlength="200" name="options[website.copyright]"
                                           value="<?php echo e($options['website.copyright'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-4">
                                    <label for="website.address" class="form-label small">公司地址</label>
                                    <input type="text" class="form-control" id="website.address"
                                           placeholder="公司详细地址" maxlength="200" name="options[website.address]"
                                           value="<?php echo e($options['website.address'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-4">
                                    <label for="website.tel" class="form-label small">联系电话</label>
                                    <input type="text" class="form-control" id="website.tel"
                                           placeholder="座机或手机号码" maxlength="50" name="options[website.tel]"
                                           value="<?php echo e($options['website.tel'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-4">
                                    <label for="website.email" class="form-label small">联系邮箱</label>
                                    <input type="email" class="form-control" id="website.email"
                                           placeholder="contact@example.com" maxlength="120" name="options[website.email]"
                                           value="<?php echo e($options['website.email'] ?? ''); ?>" />
                                </div>
                            </div>
                        </div>

                        <!-- 高级设置 -->
                        <details class="form-section"<?php echo !empty($options['website.market_api']) ? ' open' : ''; ?>>
                            <summary>
                                <span class="sec-icon"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                                <span class="sec-body-wrap">
                                    <strong class="small d-block">高级设置</strong>
                                    <span class="text-muted small" style="font-size:.76rem;">插件市场数据源（默认无需修改，仅自建/私有化市场时调整）</span>
                                </span>
                                <i class="fa-solid fa-chevron-down chevron"></i>
                            </summary>
                            <div class="details-body">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="website.market_api" class="form-label small">插件市场数据源</label>
                                        <input type="text" inputmode="url" class="form-control" id="website.market_api"
                                               placeholder="https://api.zap.cn/zapcms/v1" maxlength="255" name="options[website.market_api]"
                                               value="<?php echo e($options['website.market_api'] ?? ''); ?>" />
                                        <div class="form-text">
                                            市场数据 API 基址，应指向 packagemgr 的 V1 接口；留空则回退默认镜像（<code>mirrors.zap.cn</code>）的旧接口。<br>
                                            插件压缩包下载走 COS（<code>mirrors.zap.cn</code>，默认已放行）；自托管市场无 COS 时，其下载域名需在配置的 <code>security.allowed_market_hosts</code> 中放行。
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </details>
                    </div>

                    <div class="tab-pane fade" id="third-party-tab-pane" role="tabpanel" aria-labelledby="third-party-tab"
                         tabindex="0">
                        <div class="row g-2">
                            <div class="col-12">
                                <label for="website.head_script" class="form-label small">顶部代码</label>
                                <textarea rows="4" class="form-control form-control-sm" id="website.head_script"
                                          name="options[website.head_script]"><?php echo e($options['website.head_script']); ?></textarea>
                                <div class="form-text">代码会放在 <?php echo _e('</head>'); ?> 标签之前</div>
                            </div>
                            <div class="col-12">
                                <label for="website.foot_script" class="form-label small">底部代码</label>
                                <textarea rows="4" class="form-control form-control-sm" id="website.foot_script"
                                          name="options[website.foot_script]"><?php echo e($options['website.foot_script']); ?></textarea>
                                <div class="form-text">代码会放在 <?php echo _e('</body>'); ?> 标签之前</div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="smtp-tab-pane" role="tabpanel" aria-labelledby="smtp-tab"
                         tabindex="0">
                        <div class="soft-note py-2 px-3 small mb-3">
                            邮件发送支持多服务商自动故障转移：选择「默认服务商」后，点击下方「备用服务商」标签即可按点击顺序排列优先级（主用失败自动依次切换）。各家 API 密钥加密存储，绝不回显明文。
                            <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                                <span class="badge text-bg-primary">默认</span><span class="text-muted">当前主用服务商</span>
                                <span class="badge text-bg-warning">备用</span><span class="text-muted">主用失败时的候选</span>
                                <span class="badge text-bg-success">已配置</span><span class="text-muted">已填写凭据（密钥已保存）</span>
                            </div>
                        </div>
                        <?php
                        $mailCfg = [
                            'smtp'     => !empty($options['website.smtp_host']) && !empty($options['website.smtp_user']),
                            'sendgrid' => !empty($options['mail.sendgrid_from']) && !empty($secrets_configured['mail.sendgrid_key']),
                            'mailgun'  => !empty($options['mail.mailgun_domain']) && !empty($options['mail.mailgun_from']) && !empty($secrets_configured['mail.mailgun_key']),
                            'resend'   => !empty($options['mail.resend_from']) && !empty($secrets_configured['mail.resend_key']),
                            'tencent'  => !empty($options['mail.tencent_from']) && !empty($secrets_configured['mail.tencent_secret_id']),
                            'aliyun'   => !empty($options['mail.aliyun_from']) && !empty($secrets_configured['mail.aliyun_access_key']),
                        ];
                        ?>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label for="mail.default" class="form-label small">默认服务商</label>
                                <select class="form-select form-select-sm" id="mail.default" name="options[mail.default]">
                                    <option value="smtp" <?php if(($options['mail.default'] ?? 'smtp') === 'smtp') echo 'selected';?>>SMTP（默认）</option>
                                    <option value="sendgrid" <?php if(($options['mail.default'] ?? '') === 'sendgrid') echo 'selected';?>>SendGrid</option>
                                    <option value="mailgun" <?php if(($options['mail.default'] ?? '') === 'mailgun') echo 'selected';?>>Mailgun</option>
                                    <option value="resend" <?php if(($options['mail.default'] ?? '') === 'resend') echo 'selected';?>>Resend</option>
                                    <option value="tencent" <?php if(($options['mail.default'] ?? '') === 'tencent') echo 'selected';?>>腾讯云邮件推送</option>
                                    <option value="aliyun" <?php if(($options['mail.default'] ?? '') === 'aliyun') echo 'selected';?>>阿里云邮件推送</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small d-block mb-1">备用服务商（按点击顺序排列优先级）</label>
                                <input type="hidden" id="mail.failover" name="options[mail.failover]" value="<?php echo e($options['mail.failover'] ?? ''); ?>" />
                                <div class="failover-chips" data-channel="mail"></div>
                                <div class="form-text mt-1">点击选择主用失败时依次尝试的服务商，再次点击取消；默认服务商自动排除。</div>
                            </div>
                        </div>
                        <div class="provider-block" data-provider="smtp">
                            <div class="provider-head" role="button" tabindex="0" aria-expanded="false"><i class="fa-solid fa-envelope me-1" style="color:#0d6efd;"></i>SMTP
                                <span class="badge text-bg-primary ms-1" data-badge="default" hidden>默认</span>
                                <span class="badge text-bg-warning ms-1" data-badge="failover" hidden>备用</span>
                                <span class="badge text-bg-success ms-1" data-badge="configured"<?php echo $mailCfg['smtp'] ? '' : ' hidden';?>>已配置</span><i class="fa-solid fa-chevron-down chevron ms-auto"></i></div>
                            <div class="row g-2 provider-body">
                            <div class="col-md-6">
                                <label for="website.smtp_host" class="form-label small">SMTP 服务器 <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="website.smtp_host"
                                       name="options[website.smtp_host]"
                                       placeholder="例如 smtp.qq.com"
                                       value="<?php echo e($options['website.smtp_host'] ?? ''); ?>" />
                            </div>
                            <div class="col-md-3">
                                <label for="website.smtp_port" class="form-label small">端口</label>
                                <input type="number" class="form-control form-control-sm" id="website.smtp_port"
                                       name="options[website.smtp_port]"
                                       placeholder="587"
                                       value="<?php echo e($options['website.smtp_port'] ?? '587'); ?>" />
                            </div>
                            <div class="col-md-3">
                                <label for="website.smtp_encryption" class="form-label small">加密方式</label>
                                <select class="form-select form-select-sm" id="website.smtp_encryption"
                                        name="options[website.smtp_encryption]">
                                    <option value="tls" <?php if(($options['website.smtp_encryption'] ?? 'tls') === 'tls') echo 'selected';?>>TLS</option>
                                    <option value="ssl" <?php if(($options['website.smtp_encryption'] ?? '') === 'ssl') echo 'selected';?>>SSL</option>
                                    <option value="none" <?php if(($options['website.smtp_encryption'] ?? '') === 'none') echo 'selected';?>>无加密</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="website.smtp_user" class="form-label small">邮箱账号 <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="website.smtp_user"
                                       name="options[website.smtp_user]"
                                       placeholder="yourname@example.com"
                                       value="<?php echo e($options['website.smtp_user'] ?? ''); ?>" />
                            </div>
                            <div class="col-md-6">
                                <label for="mail.smtp_pass" class="form-label small">邮箱密码 / 授权码</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="mail.smtp_pass"
                                       name="secrets[mail.smtp_pass]"
                                       placeholder="<?php echo !empty($secrets_configured['mail.smtp_pass']) ? '已配置，留空保持不变' : 'SMTP 授权码（非邮箱登录密码）'; ?>" />
                                <?php if ($crypto_available && !empty($secrets_configured['mail.smtp_pass'])): ?>
                                <label class="form-check form-check-inline small mb-0 mt-1">
                                    <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="mail_smtp">
                                    <span class="form-check-label text-danger">清除已保存的密码</span>
                                </label>
                                <?php elseif (!$crypto_available): ?>
                                <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密码无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="website.smtp_from" class="form-label small">发件人地址</label>
                                <input type="email" class="form-control form-control-sm" id="website.smtp_from"
                                       name="options[website.smtp_from]"
                                       placeholder="noreply@example.com"
                                       value="<?php echo e($options['website.smtp_from'] ?? ''); ?>" />
                                <div class="form-text">留空则使用邮箱账号作为发件人</div>
                            </div>
                            <div class="col-md-6">
                                <label for="website.smtp_from_name" class="form-label small">发件人名称</label>
                                <input type="text" class="form-control form-control-sm" id="website.smtp_from_name"
                                       name="options[website.smtp_from_name]"
                                       placeholder="例如：网站名称"
                                       value="<?php echo e($options['website.smtp_from_name'] ?? ''); ?>" />
                            </div>
                            <div class="col-12">
                                <hr class="my-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="flex-grow-1">
                                        <label for="test_email" class="form-label small mb-0">发送测试邮件到：</label>
                                    </div>
                                    <div>
                                        <div class="input-group input-group-sm">
                                            <input type="email" class="form-control form-control-sm" id="test_email"
                                                   placeholder="输入邮箱地址" style="max-width:260px;" />
                                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" id="btnTestEmail">
                                                <i class="fa fa-paper-plane me-1"></i>发送测试邮件
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-text">请先保存 SMTP 配置，再发送测试邮件验证配置是否正确。</div>
                            </div>
                        </div>
                        </div>
                        <div class="provider-block" data-provider="sendgrid">
                            <div class="provider-head" role="button" tabindex="0" aria-expanded="false">SendGrid
                                <span class="badge text-bg-primary ms-1" data-badge="default" hidden>默认</span>
                                <span class="badge text-bg-warning ms-1" data-badge="failover" hidden>备用</span>
                                <span class="badge text-bg-success ms-1" data-badge="configured"<?php echo $mailCfg['sendgrid'] ? '' : ' hidden';?>>已配置</span><i class="fa-solid fa-chevron-down chevron ms-auto"></i></div>
                            <div class="row g-2 provider-body">
                                <div class="col-md-6">
                                    <label for="mail.sendgrid_from" class="form-label small">发件人地址</label>
                                    <input type="email" class="form-control form-control-sm" id="mail.sendgrid_from" name="options[mail.sendgrid_from]" placeholder="noreply@example.com" value="<?php echo e($options['mail.sendgrid_from'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.mail.sendgrid_key" class="form-label small">API Key</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.mail.sendgrid_key" name="secrets[mail.sendgrid_key]" placeholder="<?php echo !empty($secrets_configured['mail.sendgrid_key']) ? '已配置，留空保持不变' : 'SendGrid API Key'; ?>" />
                                    <?php if ($crypto_available && !empty($secrets_configured['mail.sendgrid_key'])): ?>
                                    <label class="form-check form-check-inline small mb-0 mt-1">
                                        <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="mail_sendgrid">
                                        <span class="form-check-label text-danger">清除已保存的密钥</span>
                                    </label>
                                    <?php elseif (!$crypto_available): ?>
                                    <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密钥无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="provider-block" data-provider="mailgun">
                            <div class="provider-head" role="button" tabindex="0" aria-expanded="false">Mailgun
                                <span class="badge text-bg-primary ms-1" data-badge="default" hidden>默认</span>
                                <span class="badge text-bg-warning ms-1" data-badge="failover" hidden>备用</span>
                                <span class="badge text-bg-success ms-1" data-badge="configured"<?php echo $mailCfg['mailgun'] ? '' : ' hidden';?>>已配置</span><i class="fa-solid fa-chevron-down chevron ms-auto"></i></div>
                            <div class="row g-2 provider-body">
                                <div class="col-md-6">
                                    <label for="mail.mailgun_domain" class="form-label small">Domain</label>
                                    <input type="text" class="form-control form-control-sm" id="mail.mailgun_domain" name="options[mail.mailgun_domain]" placeholder="mg.example.com" value="<?php echo e($options['mail.mailgun_domain'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-3">
                                    <label for="mail.mailgun_region" class="form-label small">区域</label>
                                    <select class="form-select form-select-sm" id="mail.mailgun_region" name="options[mail.mailgun_region]">
                                        <option value="us" <?php if(($options['mail.mailgun_region'] ?? 'us') === 'us') echo 'selected';?>>US</option>
                                        <option value="eu" <?php if(($options['mail.mailgun_region'] ?? '') === 'eu') echo 'selected';?>>EU</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="mail.mailgun_from" class="form-label small">发件人地址</label>
                                    <input type="email" class="form-control form-control-sm" id="mail.mailgun_from" name="options[mail.mailgun_from]" placeholder="noreply@example.com" value="<?php echo e($options['mail.mailgun_from'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.mail.mailgun_key" class="form-label small">API Key</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.mail.mailgun_key" name="secrets[mail.mailgun_key]" placeholder="<?php echo !empty($secrets_configured['mail.mailgun_key']) ? '已配置，留空保持不变' : 'Mailgun API Key'; ?>" />
                                    <?php if ($crypto_available && !empty($secrets_configured['mail.mailgun_key'])): ?>
                                    <label class="form-check form-check-inline small mb-0 mt-1">
                                        <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="mail_mailgun">
                                        <span class="form-check-label text-danger">清除已保存的密钥</span>
                                    </label>
                                    <?php elseif (!$crypto_available): ?>
                                    <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密钥无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="provider-block" data-provider="resend">
                            <div class="provider-head" role="button" tabindex="0" aria-expanded="false">Resend
                                <span class="badge text-bg-primary ms-1" data-badge="default" hidden>默认</span>
                                <span class="badge text-bg-warning ms-1" data-badge="failover" hidden>备用</span>
                                <span class="badge text-bg-success ms-1" data-badge="configured"<?php echo $mailCfg['resend'] ? '' : ' hidden';?>>已配置</span><i class="fa-solid fa-chevron-down chevron ms-auto"></i></div>
                            <div class="row g-2 provider-body">
                                <div class="col-md-6">
                                    <label for="mail.resend_from" class="form-label small">发件人地址</label>
                                    <input type="email" class="form-control form-control-sm" id="mail.resend_from" name="options[mail.resend_from]" placeholder="noreply@example.com" value="<?php echo e($options['mail.resend_from'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.mail.resend_key" class="form-label small">API Key</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.mail.resend_key" name="secrets[mail.resend_key]" placeholder="<?php echo !empty($secrets_configured['mail.resend_key']) ? '已配置，留空保持不变' : 'Resend API Key'; ?>" />
                                    <?php if ($crypto_available && !empty($secrets_configured['mail.resend_key'])): ?>
                                    <label class="form-check form-check-inline small mb-0 mt-1">
                                        <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="mail_resend">
                                        <span class="form-check-label text-danger">清除已保存的密钥</span>
                                    </label>
                                    <?php elseif (!$crypto_available): ?>
                                    <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密钥无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="provider-block" data-provider="tencent">
                            <div class="provider-head" role="button" tabindex="0" aria-expanded="false">腾讯云邮件推送（SES）
                                <span class="badge text-bg-primary ms-1" data-badge="default" hidden>默认</span>
                                <span class="badge text-bg-warning ms-1" data-badge="failover" hidden>备用</span>
                                <span class="badge text-bg-success ms-1" data-badge="configured"<?php echo $mailCfg['tencent'] ? '' : ' hidden';?>>已配置</span><i class="fa-solid fa-chevron-down chevron ms-auto"></i></div>
                            <div class="row g-2 provider-body">
                                <div class="col-md-6">
                                    <label for="mail.tencent_from" class="form-label small">发件人地址</label>
                                    <input type="email" class="form-control form-control-sm" id="mail.tencent_from" name="options[mail.tencent_from]" placeholder="noreply@your-verified-domain.com" value="<?php echo e($options['mail.tencent_from'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-3">
                                    <label for="mail.tencent_region" class="form-label small">地域</label>
                                    <input type="text" class="form-control form-control-sm" id="mail.tencent_region" name="options[mail.tencent_region]" placeholder="ap-hongkong" value="<?php echo e($options['mail.tencent_region'] ?? 'ap-hongkong'); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.mail.tencent_secret_id" class="form-label small">SecretId</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.mail.tencent_secret_id" name="secrets[mail.tencent_secret_id]" placeholder="<?php echo !empty($secrets_configured['mail.tencent_secret_id']) ? '已配置，留空保持不变' : 'SecretId'; ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.mail.tencent_secret_key" class="form-label small">SecretKey</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.mail.tencent_secret_key" name="secrets[mail.tencent_secret_key]" placeholder="<?php echo !empty($secrets_configured['mail.tencent_secret_key']) ? '已配置，留空保持不变' : 'SecretKey'; ?>" />
                                    <?php if ($crypto_available && !empty($secrets_configured['mail.tencent_secret_id'])): ?>
                                    <label class="form-check form-check-inline small mb-0 mt-1">
                                        <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="mail_tencent">
                                        <span class="form-check-label text-danger">清除已保存的密钥</span>
                                    </label>
                                    <?php elseif (!$crypto_available): ?>
                                    <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密钥无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="provider-block" data-provider="aliyun">
                            <div class="provider-head" role="button" tabindex="0" aria-expanded="false">阿里云邮件推送（DirectMail）
                                <span class="badge text-bg-primary ms-1" data-badge="default" hidden>默认</span>
                                <span class="badge text-bg-warning ms-1" data-badge="failover" hidden>备用</span>
                                <span class="badge text-bg-success ms-1" data-badge="configured"<?php echo $mailCfg['aliyun'] ? '' : ' hidden';?>>已配置</span><i class="fa-solid fa-chevron-down chevron ms-auto"></i></div>
                            <div class="row g-2 provider-body">
                                <div class="col-md-6">
                                    <label for="mail.aliyun_from" class="form-label small">发信地址（AccountName）</label>
                                    <input type="email" class="form-control form-control-sm" id="mail.aliyun_from" name="options[mail.aliyun_from]" placeholder="noreply@your-verified-domain.com" value="<?php echo e($options['mail.aliyun_from'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="mail.aliyun_tag" class="form-label small">标签（可选）</label>
                                    <input type="text" class="form-control form-control-sm" id="mail.aliyun_tag" name="options[mail.aliyun_tag]" placeholder="如 register" value="<?php echo e($options['mail.aliyun_tag'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.mail.aliyun_access_key" class="form-label small">AccessKey ID</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.mail.aliyun_access_key" name="secrets[mail.aliyun_access_key]" placeholder="<?php echo !empty($secrets_configured['mail.aliyun_access_key']) ? '已配置，留空保持不变' : 'AccessKey ID'; ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.mail.aliyun_access_secret" class="form-label small">AccessKey Secret</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.mail.aliyun_access_secret" name="secrets[mail.aliyun_access_secret]" placeholder="<?php echo !empty($secrets_configured['mail.aliyun_access_secret']) ? '已配置，留空保持不变' : 'AccessKey Secret'; ?>" />
                                    <?php if ($crypto_available && !empty($secrets_configured['mail.aliyun_access_key'])): ?>
                                    <label class="form-check form-check-inline small mb-0 mt-1">
                                        <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="mail_aliyun">
                                        <span class="form-check-label text-danger">清除已保存的密钥</span>
                                    </label>
                                    <?php elseif (!$crypto_available): ?>
                                    <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密钥无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="upload-tab-pane" role="tabpanel" aria-labelledby="upload-tab"
                         tabindex="0">
                        <div class="row g-2">
                            <div class="col-12"><h6 class="small fw-semibold mb-0">基础设置</h6></div>
                            <div class="col-12">
                                <label for="upload.extensions" class="form-label small">允许上传的文件扩展名</label>
                                <textarea rows="4" class="form-control form-control-sm" id="upload.extensions"
                                          name="options[upload.extensions]"
                                          placeholder="jpg,jpeg,png,zip,pdf..."><?php echo e($options['upload.extensions'] ?? 'jpg,jpeg,png,gif,webp,svg,bmp,ico,zip,rar,7z,tar,gz,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,md,csv,mp3,mp4,avi,mov,wmv,flv,webm,json,xml'); ?></textarea>
                                <div class="form-text">多个扩展名用英文逗号分隔，不需要带点；留空则使用系统默认白名单。</div>
                            </div>
                            <div class="col-md-6">
                                <label for="upload.max_size" class="form-label small">单个文件大小上限（MB）</label>
                                <input type="number" min="1" class="form-control form-control-sm" id="upload.max_size"
                                       name="options[upload.max_size]"
                                       placeholder="20" value="<?php echo e($options['upload.max_size'] ?? '20'); ?>" />
                                <div class="form-text">仅限制单个文件大小，实际受服务器 PHP upload_max_filesize 限制。</div>
                            </div>
                            <div class="col-md-6">
                                <label for="upload.name_rule" class="form-label small">文件名生成规则</label>
                                <select class="form-select form-select-sm" id="upload.name_rule"
                                        name="options[upload.name_rule]">
                                    <option value="random" <?php if(($options['upload.name_rule'] ?? 'random') === 'random') echo 'selected';?>>随机字符串（默认）</option>
                                    <option value="original" <?php if(($options['upload.name_rule'] ?? '') === 'original') echo 'selected';?>>保留原文件名</option>
                                    <option value="date" <?php if(($options['upload.name_rule'] ?? '') === 'date') echo 'selected';?>>日期 + 随机后缀</option>
                                </select>
                                <div class="form-text">「保留原文件名」模式下，同名文件会自动追加数字后缀，不会覆盖已有文件。</div>
                            </div>
                            <div class="col-md-6">
                                <label for="upload.url_mode" class="form-label small">附件 URL 模式</label>
                                <select class="form-select form-select-sm" id="upload.url_mode"
                                        name="options[upload.url_mode]">
                                    <option value="relative" <?php if(($options['upload.url_mode'] ?? 'relative') === 'relative') echo 'selected';?>>相对路径（默认）</option>
                                    <option value="absolute" <?php if(($options['upload.url_mode'] ?? '') === 'absolute') echo 'selected';?>>网站网址 + 路径</option>
                                </select>
                                <div class="form-text">「相对路径」返回 <code>/storage/xxx</code> 形式；「网站网址 + 路径」返回 <code>https://example.com/storage/xxx</code>，「网站网址」留空时自动使用当前访问域名。</div>
                            </div>

                            <div class="col-12"><hr class="my-2"><h6 class="small fw-semibold mb-2">存储方式</h6></div>
                            <div class="col-md-6">
                                <label for="upload.storage_mode" class="form-label small">存储模式</label>
                                <select class="form-select form-select-sm" id="upload.storage_mode"
                                        name="options[upload.storage_mode]">
                                    <option value="local" <?php if(($options['upload.storage_mode'] ?? 'local') === 'local') echo 'selected';?>>仅服务器（默认）</option>
                                    <option value="both" <?php if(($options['upload.storage_mode'] ?? '') === 'both') echo 'selected';?>>服务器 + 云存储</option>
                                    <option value="oss" <?php if(($options['upload.storage_mode'] ?? '') === 'oss') echo 'selected';?>>仅 OSS（阿里云）</option>
                                    <option value="cos" <?php if(($options['upload.storage_mode'] ?? '') === 'cos') echo 'selected';?>>仅 COS（腾讯云）</option>
                                    <option value="r2" <?php if(($options['upload.storage_mode'] ?? '') === 'r2') echo 'selected';?>>仅 R2（Cloudflare）</option>
                                </select>
                                <div class="form-text">「服务器 + 云存储」本地写成功即返回，云同步失败只记日志不影响上传；「仅云」本地不保留原图。</div>
                            </div>
                            <div class="col-md-6 js-both-only">
                                <label for="upload.cloud_driver" class="form-label small">「服务器 + 云存储」使用的云厂商</label>
                                <select class="form-select form-select-sm" id="upload.cloud_driver"
                                        name="options[upload.cloud_driver]">
                                    <option value="oss" <?php if(($options['upload.cloud_driver'] ?? 'oss') === 'oss') echo 'selected';?>>阿里云 OSS（默认）</option>
                                    <option value="cos" <?php if(($options['upload.cloud_driver'] ?? '') === 'cos') echo 'selected';?>>腾讯云 COS</option>
                                    <option value="r2" <?php if(($options['upload.cloud_driver'] ?? '') === 'r2') echo 'selected';?>>Cloudflare R2</option>
                                </select>
                            </div>
                            <div class="col-md-6 js-both-only">
                                <label for="upload.public_base" class="form-label small">双写模式前台使用的地址</label>
                                <select class="form-select form-select-sm" id="upload.public_base"
                                        name="options[upload.public_base]">
                                    <option value="cloud" <?php if(in_array(($options['upload.public_base'] ?? 'cloud'), ['cloud','oss'], true)) echo 'selected';?>>云 / CDN 地址（默认）</option>
                                    <option value="local" <?php if(($options['upload.public_base'] ?? '') === 'local') echo 'selected';?>>服务器本地地址</option>
                                </select>
                            </div>

                            <div class="col-12 js-provider-block" data-provider="oss" style="display:none;">
                                <div class="inner-panel">
                                <h6 class="small fw-semibold mb-2">阿里云 OSS</h6>
                                <div class="row g-2">
                            <div class="col-md-6">
                                <label for="upload.oss_bucket" class="form-label small">Bucket 名称</label>
                                <input type="text" class="form-control form-control-sm" id="upload.oss_bucket"
                                       name="options[upload.oss_bucket]" value="<?php echo e($options['upload.oss_bucket'] ?? ''); ?>" placeholder="my-bucket" />
                            </div>
                            <div class="col-md-6">
                                <label for="upload.oss_endpoint" class="form-label small">Endpoint</label>
                                <input type="text" class="form-control form-control-sm" id="upload.oss_endpoint"
                                       name="options[upload.oss_endpoint]" value="<?php echo e($options['upload.oss_endpoint'] ?? ''); ?>" placeholder="oss-cn-hangzhou.aliyuncs.com" />
                                <div class="form-text">填 <code>http://</code> 开头时按 HTTP 访问（内网/MinIO）。</div>
                            </div>
                            <div class="col-md-6">
                                <label for="upload.oss_base_url" class="form-label small">CDN / 自定义域名（可选）</label>
                                <input type="text" class="form-control form-control-sm" id="upload.oss_base_url"
                                       name="options[upload.oss_base_url]" value="<?php echo e($options['upload.oss_base_url'] ?? ''); ?>" placeholder="https://cdn.example.com" />
                            </div>
                            <div class="col-md-6">
                                <label for="upload.oss_prefix" class="form-label small">对象 Key 前缀（可选）</label>
                                <input type="text" class="form-control form-control-sm" id="upload.oss_prefix"
                                       name="options[upload.oss_prefix]" value="<?php echo e($options['upload.oss_prefix'] ?? ''); ?>" placeholder="cms" />
                            </div>
                            <?php if ($crypto_available): ?>
                            <div class="col-md-6">
                                <label for="secret.oss.access_key_id" class="form-label small">AccessKey ID</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.oss.access_key_id"
                                       name="secrets[storage.oss.access_key_id]"
                                       placeholder="<?php echo !empty($secrets_configured['storage.oss.access_key_id']) ? '已配置，留空保持不变' : 'AccessKey ID'; ?>" />
                            </div>
                            <div class="col-md-6">
                                <label for="secret.oss.access_key_secret" class="form-label small">AccessKey Secret</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.oss.access_key_secret"
                                       name="secrets[storage.oss.access_key_secret]"
                                       placeholder="<?php echo !empty($secrets_configured['storage.oss.access_key_secret']) ? '已配置，留空保持不变' : 'AccessKey Secret'; ?>" />
                            </div>
                            <div class="col-md-6">
                                <label for="secret.oss.security_token" class="form-label small">Security Token（STS 可选）</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.oss.security_token"
                                       name="secrets[storage.oss.security_token]"
                                       placeholder="<?php echo !empty($secrets_configured['storage.oss.security_token']) ? '已配置，留空保持不变' : 'Security Token'; ?>" />
                            </div>
                            <div class="col-12">
                                <label class="form-check form-check-inline small mb-0">
                                    <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="oss">
                                    <span class="form-check-label text-danger">清除已保存的 OSS 密钥</span>
                                </label>
                            </div>
                            <?php endif; ?>
                                </div></div>
                            </div>

                            <div class="col-12 js-provider-block" data-provider="cos" style="display:none;">
                                <div class="inner-panel">
                                <h6 class="small fw-semibold mb-2">腾讯云 COS</h6>
                                <div class="row g-2">
                            <div class="col-md-6">
                                <label for="upload.cos_bucket" class="form-label small">Bucket 名称</label>
                                <input type="text" class="form-control form-control-sm" id="upload.cos_bucket"
                                       name="options[upload.cos_bucket]" value="<?php echo e($options['upload.cos_bucket'] ?? ''); ?>" placeholder="example-1250000000" />
                                <div class="form-text">含 APPID 的完整桶名，如 <code>example-1250000000</code>。</div>
                            </div>
                            <div class="col-md-6">
                                <label for="upload.cos_region" class="form-label small">地域（Region）</label>
                                <input type="text" class="form-control form-control-sm" id="upload.cos_region"
                                       name="options[upload.cos_region]" value="<?php echo e($options['upload.cos_region'] ?? ''); ?>" placeholder="ap-guangzhou" />
                            </div>
                            <div class="col-md-6">
                                <label for="upload.cos_base_url" class="form-label small">CDN / 自定义域名（可选）</label>
                                <input type="text" class="form-control form-control-sm" id="upload.cos_base_url"
                                       name="options[upload.cos_base_url]" value="<?php echo e($options['upload.cos_base_url'] ?? ''); ?>" placeholder="https://cdn.example.com" />
                            </div>
                            <div class="col-md-6">
                                <label for="upload.cos_prefix" class="form-label small">对象 Key 前缀（可选）</label>
                                <input type="text" class="form-control form-control-sm" id="upload.cos_prefix"
                                       name="options[upload.cos_prefix]" value="<?php echo e($options['upload.cos_prefix'] ?? ''); ?>" placeholder="cms" />
                            </div>
                            <div class="col-md-6">
                                <label for="upload.cos_thumb" class="form-label small">缩略图处理</label>
                                <select class="form-select form-select-sm" id="upload.cos_thumb"
                                        name="options[upload.cos_thumb]">
                                    <option value="none" <?php if(($options['upload.cos_thumb'] ?? 'none') === 'none') echo 'selected';?>>原图（默认）</option>
                                    <option value="ci" <?php if(($options['upload.cos_thumb'] ?? '') === 'ci') echo 'selected';?>>数据万象（CI）</option>
                                </select>
                                <div class="form-text">选「数据万象」需在 COS 控制台开启图片处理，缩略图由云端生成。</div>
                            </div>
                            <?php if ($crypto_available): ?>
                            <div class="col-md-6">
                                <label for="secret.cos.secret_id" class="form-label small">SecretId</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.cos.secret_id"
                                       name="secrets[storage.cos.secret_id]"
                                       placeholder="<?php echo !empty($secrets_configured['storage.cos.secret_id']) ? '已配置，留空保持不变' : 'SecretId'; ?>" />
                            </div>
                            <div class="col-md-6">
                                <label for="secret.cos.secret_key" class="form-label small">SecretKey</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.cos.secret_key"
                                       name="secrets[storage.cos.secret_key]"
                                       placeholder="<?php echo !empty($secrets_configured['storage.cos.secret_key']) ? '已配置，留空保持不变' : 'SecretKey'; ?>" />
                            </div>
                            <div class="col-12">
                                <label class="form-check form-check-inline small mb-0">
                                    <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="cos">
                                    <span class="form-check-label text-danger">清除已保存的 COS 密钥</span>
                                </label>
                            </div>
                            <?php endif; ?>
                                </div></div>
                            </div>

                            <div class="col-12 js-provider-block" data-provider="r2" style="display:none;">
                                <div class="inner-panel">
                                <h6 class="small fw-semibold mb-2">Cloudflare R2</h6>
                                <div class="row g-2">
                            <div class="col-md-6">
                                <label for="upload.r2_account_id" class="form-label small">Account ID</label>
                                <input type="text" class="form-control form-control-sm" id="upload.r2_account_id"
                                       name="options[upload.r2_account_id]" value="<?php echo e($options['upload.r2_account_id'] ?? ''); ?>" placeholder="your-cloudflare-account-id" />
                            </div>
                            <div class="col-md-6">
                                <label for="upload.r2_bucket" class="form-label small">Bucket 名称</label>
                                <input type="text" class="form-control form-control-sm" id="upload.r2_bucket"
                                       name="options[upload.r2_bucket]" value="<?php echo e($options['upload.r2_bucket'] ?? ''); ?>" placeholder="my-bucket" />
                            </div>
                            <div class="col-md-6">
                                <label for="upload.r2_base_url" class="form-label small">公开访问地址（必填）</label>
                                <input type="text" class="form-control form-control-sm" id="upload.r2_base_url"
                                       name="options[upload.r2_base_url]" value="<?php echo e($options['upload.r2_base_url'] ?? ''); ?>" placeholder="https://pub-xxxx.r2.dev" />
                                <div class="form-text">自定义域名或 <code>https://pub-xxx.r2.dev</code>，用于前台展示。</div>
                            </div>
                            <div class="col-md-6">
                                <label for="upload.r2_prefix" class="form-label small">对象 Key 前缀（可选）</label>
                                <input type="text" class="form-control form-control-sm" id="upload.r2_prefix"
                                       name="options[upload.r2_prefix]" value="<?php echo e($options['upload.r2_prefix'] ?? ''); ?>" placeholder="cms" />
                            </div>
                            <div class="col-md-6">
                                <label for="upload.r2_thumb" class="form-label small">缩略图处理</label>
                                <select class="form-select form-select-sm" id="upload.r2_thumb"
                                        name="options[upload.r2_thumb]">
                                    <option value="none" <?php if(($options['upload.r2_thumb'] ?? 'none') === 'none') echo 'selected';?>>原图（默认）</option>
                                    <option value="resizing" <?php if(($options['upload.r2_thumb'] ?? '') === 'resizing') echo 'selected';?>>Image Resizing</option>
                                </select>
                                <div class="form-text">选「Image Resizing」需公开地址为经 Cloudflare 代理的域名，并开通 Image Resizing。</div>
                            </div>
                            <?php if ($crypto_available): ?>
                            <div class="col-md-6">
                                <label for="secret.r2.access_key_id" class="form-label small">Access Key ID</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.r2.access_key_id"
                                       name="secrets[storage.r2.access_key_id]"
                                       placeholder="<?php echo !empty($secrets_configured['storage.r2.access_key_id']) ? '已配置，留空保持不变' : 'Access Key ID'; ?>" />
                            </div>
                            <div class="col-md-6">
                                <label for="secret.r2.secret_access_key" class="form-label small">Secret Access Key</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.r2.secret_access_key"
                                       name="secrets[storage.r2.secret_access_key]"
                                       placeholder="<?php echo !empty($secrets_configured['storage.r2.secret_access_key']) ? '已配置，留空保持不变' : 'Secret Access Key'; ?>" />
                            </div>
                            <div class="col-12">
                                <label class="form-check form-check-inline small mb-0">
                                    <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="r2">
                                    <span class="form-check-label text-danger">清除已保存的 R2 密钥</span>
                                </label>
                            </div>
                            <?php endif; ?>
                                </div></div>
                            </div>

                            <div class="col-12 js-cloud-only">
                                <div class="soft-note py-2 px-3 small mb-2">
                                    <?php if ($crypto_available): ?>
                                    密钥可直接在上方各厂商面板填写，会用 <code>config/app_key</code> 派生密钥加密后存入数据库（<code>secret.*</code>，不参与自动加载），读取时解密，绝不回显明文；留空表示保留原值。
                                    <?php else: ?>
                                    <strong>尚未配置加密密钥。</strong>请在 <code>config/config.php</code> 中设置 <code>'app_key' => '随机字符串'</code>（或环境变量 <code>ZAP_APP_KEY</code>），才能在此页面填写并加密存储密钥；在此之前请改用 <code>config/storage.php</code> 或环境变量配置密钥。
                                    <?php endif; ?>
                                    <div class="mt-1 text-muted">各厂商均自签鉴权、无需安装 SDK，且要求 Bucket 公共读。环境变量兜底：OSS 用 <code>OSS_ACCESS_KEY_ID</code>/<code>OSS_ACCESS_KEY_SECRET</code>，COS 用 <code>COS_SECRET_ID</code>/<code>COS_SECRET_KEY</code>，R2 用 <code>R2_ACCESS_KEY_ID</code>/<code>R2_SECRET_ACCESS_KEY</code>。</div>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" id="storageTestBtn">
                                    <i class="fa fa-plug me-1"></i>测试存储连接
                                </button>
                                <span id="storageTestResult" class="small ms-2 text-muted"></span>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="server-tab-pane" role="tabpanel" aria-labelledby="server-tab"
                         tabindex="0">
                        <div class="alert alert-info d-flex align-items-center mb-3 py-2 px-3 small" role="alert">
                            <i class="fa fa-info-circle me-2"></i>
                            <div>这些选项保存在数据库（<code>options</code> 表）中，保存后立即生效，无需修改任何配置文件。</div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="inner-panel h-100">
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="server[maintenance]" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                               id="server.maintenance" name="server[maintenance]" value="1"
                                            <?php echo $server['maintenance'] ? 'checked' : '';?>>
                                        <label class="form-check-label" for="server.maintenance">
                                            维护模式 <span class="text-muted small">Maintenance Mode</span>
                                        </label>
                                    </div>
                                    <div class="form-text mb-0">开启后前台访问显示「系统维护中」（HTTP 503），后台
                                        <code>/<?php echo htmlspecialchars($server['admin_prefix'], ENT_QUOTES); ?></code> 仍可正常访问以关闭维护。</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="inner-panel h-100">
                                    <label for="server.admin_prefix" class="form-label small">
                                        后台路径前缀 <span class="text-muted small">Admin Prefix</span>
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">/</span>
                                        <input type="text" class="form-control form-control-sm" id="server.admin_prefix"
                                               name="server[admin_prefix]" placeholder="z-admin"
                                               value="<?php echo htmlspecialchars($server['admin_prefix'], ENT_QUOTES);?>" />
                                    </div>
                                    <div class="form-text mb-0">1-32 位字母/数字/短横线/下划线。修改保存后旧地址立即失效，系统将提供新后台入口跳转。</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="inner-panel h-100">
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="server[log]" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                               id="server.log" name="server[log]" value="1"
                                            <?php echo $server['log'] ? 'checked' : '';?>>
                                        <label class="form-check-label" for="server.log">
                                            日志 <span class="text-muted small">Log</span>
                                        </label>
                                    </div>
                                    <div class="form-text mb-0">开启后记录应用运行日志；关闭后不再写入日志文件。</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="inner-panel h-100">
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="server[debug]" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                               id="server.debug" name="server[debug]" value="1"
                                            <?php echo $server['debug'] ? 'checked' : '';?>>
                                        <label class="form-check-label" for="server.debug">
                                            调试模式 <span class="text-muted small">Debug</span>
                                        </label>
                                    </div>
                                    <div class="form-text mb-0">开启后显示详细错误信息（生产环境请关闭）。</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="cache-tab-pane" role="tabpanel" aria-labelledby="cache-tab"
                         tabindex="0">
                        <div class="alert alert-info d-flex align-items-center mb-3 py-2 px-3 small" role="alert">
                            <i class="fa fa-info-circle me-2"></i>
                            <div>缓存配置保存在数据库（<code>options</code> 表）中，默认使用文件缓存；启用缓存可提升站点性能。</div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label for="cache.status" class="form-label small">缓存状态</label>
                                <select class="form-select form-select-sm" id="cache.status" name="cache[status]">
                                    <option value="disabled" <?php echo $cache['status'] === 'disabled' ? 'selected' : '';?>>禁用</option>
                                    <option value="enabled" <?php echo $cache['status'] === 'enabled' ? 'selected' : '';?>>启用</option>
                                </select>
                                <div class="form-text mb-0">启用后 options 等数据将缓存到文件或 Redis，减少数据库查询。</div>
                            </div>
                            <div class="col-md-6">
                                <label for="cache.default" class="form-label small">缓存驱动</label>
                                <select class="form-select form-select-sm" id="cache.default" name="cache[default]">
                                    <option value="file" <?php echo $cache['default'] === 'file' ? 'selected' : '';?>>文件缓存 (File)</option>
                                    <option value="redis" <?php echo $cache['default'] === 'redis' ? 'selected' : '';?>>Redis 缓存</option>
                                </select>
                                <div class="form-text mb-0">选择 Redis 时需填写下方连接信息。</div>
                            </div>
                            <div class="col-md-6">
                                <label for="cache.ttl" class="form-label small">缓存过期时间（秒）</label>
                                <input type="number" min="0" class="form-control form-control-sm" id="cache.ttl"
                                       name="cache[ttl]" placeholder="0" value="<?php echo (int)$cache['ttl'];?>" />
                                <div class="form-text mb-0">0 表示使用默认值（10000 秒）。</div>
                            </div>
                        </div>
                        <div class="soft-note py-2 px-3 small mt-2 mb-1" id="cacheDriverNote" style="display:none;"></div>
                        <div id="cacheRedisPanel" style="display:none;">
                        <hr class="my-2">
                        <h6 class="text-muted small mb-2"><i class="fa fa-server me-1"></i>Redis 连接信息</h6>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label for="cache.redis_host" class="form-label small">Redis 主机</label>
                                <input type="text" class="form-control form-control-sm" id="cache.redis_host"
                                       name="cache[redis_host]" placeholder="127.0.0.1"
                                       value="<?php echo htmlspecialchars($cache['redis_host'], ENT_QUOTES);?>" />
                            </div>
                            <div class="col-md-3">
                                <label for="cache.redis_port" class="form-label small">端口</label>
                                <input type="number" min="1" max="65535" class="form-control form-control-sm"
                                       id="cache.redis_port" name="cache[redis_port]" placeholder="6379"
                                       value="<?php echo (int)$cache['redis_port'];?>" />
                            </div>
                            <div class="col-md-3">
                                <label for="cache.redis_database" class="form-label small">数据库</label>
                                <input type="number" min="0" class="form-control form-control-sm"
                                       id="cache.redis_database" name="cache[redis_database]" placeholder="0"
                                       value="<?php echo (int)$cache['redis_database'];?>" />
                            </div>
                            <div class="col-md-6">
                                <label for="cache.redis_password" class="form-label small">密码</label>
                                <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="cache.redis_password"
                                       name="secrets[cache.redis_password]"
                                       placeholder="<?php echo !empty($secrets_configured['cache.redis_password']) ? '已配置，留空保持不变' : '留空表示无需密码'; ?>" />
                                <?php if ($crypto_available && !empty($secrets_configured['cache.redis_password'])): ?>
                                <label class="form-check form-check-inline small mb-0 mt-1">
                                    <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="cache">
                                    <span class="form-check-label text-danger">清除已保存的密码</span>
                                </label>
                                <?php elseif (!$crypto_available): ?>
                                <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密码无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                <?php endif; ?>
                            </div>
                        </div>
                        </div>
                        <hr class="my-3">
                        <div>
                            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" id="btnClearCache">
                                <i class="fa-solid fa-trash-can me-1"></i>清空全部缓存
                            </button>
                            <span class="form-text ms-2">清除当前缓存驱动中的全部缓存数据（配置分组缓存、路由等）。</span>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="sms-tab-pane" role="tabpanel" aria-labelledby="sms-tab" tabindex="0">
                        <div class="soft-note py-2 px-3 small mb-3">
                            短信为「模板 + 签名」模式：请先在对应云控制台申请签名与模板，再在此填写。配置主/备服务商后，发送失败自动切换。
                            <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                                <span class="badge text-bg-primary">默认</span><span class="text-muted">当前主用服务商</span>
                                <span class="badge text-bg-warning">备用</span><span class="text-muted">主用失败时的候选</span>
                                <span class="badge text-bg-success">已配置</span><span class="text-muted">已填写凭据（密钥已保存）</span>
                            </div>
                        </div>
                        <?php
                        $smsCfg = [
                            'tencent' => !empty($options['sms.tencent_app_id']) && !empty($options['sms.tencent_sign']) && !empty($secrets_configured['sms.tencent_secret_id']),
                            'aliyun'  => !empty($options['sms.aliyun_sign']) && !empty($secrets_configured['sms.aliyun_access_key']),
                        ];
                        ?>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label for="sms.default" class="form-label small">默认服务商</label>
                                <select class="form-select form-select-sm" id="sms.default" name="options[sms.default]">
                                    <option value="tencent" <?php if(($options['sms.default'] ?? 'tencent') === 'tencent') echo 'selected';?>>腾讯云短信</option>
                                    <option value="aliyun" <?php if(($options['sms.default'] ?? '') === 'aliyun') echo 'selected';?>>阿里云短信</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small d-block mb-1">备用服务商（按点击顺序排列优先级）</label>
                                <input type="hidden" id="sms.failover" name="options[sms.failover]" value="<?php echo e($options['sms.failover'] ?? ''); ?>" />
                                <div class="failover-chips" data-channel="sms"></div>
                                <div class="form-text mt-1">点击选择主用失败时依次尝试的服务商，再次点击取消；默认服务商自动排除。</div>
                            </div>
                        </div>
                        <div class="provider-block" data-provider="tencent">
                            <div class="provider-head" role="button" tabindex="0" aria-expanded="false">腾讯云短信
                                <span class="badge text-bg-primary ms-1" data-badge="default" hidden>默认</span>
                                <span class="badge text-bg-warning ms-1" data-badge="failover" hidden>备用</span>
                                <span class="badge text-bg-success ms-1" data-badge="configured"<?php echo $smsCfg['tencent'] ? '' : ' hidden';?>>已配置</span><i class="fa-solid fa-chevron-down chevron ms-auto"></i></div>
                            <div class="row g-2 provider-body">
                                <div class="col-md-6">
                                    <label for="sms.tencent_app_id" class="form-label small">SmsSdkAppId</label>
                                    <input type="text" class="form-control form-control-sm" id="sms.tencent_app_id" name="options[sms.tencent_app_id]" placeholder="1400000000" value="<?php echo e($options['sms.tencent_app_id'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="sms.tencent_sign" class="form-label small">签名（SignName）</label>
                                    <input type="text" class="form-control form-control-sm" id="sms.tencent_sign" name="options[sms.tencent_sign]" placeholder="如 某某网" value="<?php echo e($options['sms.tencent_sign'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="sms.tencent_region" class="form-label small">地域</label>
                                    <input type="text" class="form-control form-control-sm" id="sms.tencent_region" name="options[sms.tencent_region]" placeholder="ap-guangzhou" value="<?php echo e($options['sms.tencent_region'] ?? 'ap-guangzhou'); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.sms.tencent_secret_id" class="form-label small">SecretId</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.sms.tencent_secret_id" name="secrets[sms.tencent_secret_id]" placeholder="<?php echo !empty($secrets_configured['sms.tencent_secret_id']) ? '已配置，留空保持不变' : 'SecretId'; ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.sms.tencent_secret_key" class="form-label small">SecretKey</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.sms.tencent_secret_key" name="secrets[sms.tencent_secret_key]" placeholder="<?php echo !empty($secrets_configured['sms.tencent_secret_key']) ? '已配置，留空保持不变' : 'SecretKey'; ?>" />
                                    <?php if ($crypto_available && !empty($secrets_configured['sms.tencent_secret_id'])): ?>
                                    <label class="form-check form-check-inline small mb-0 mt-1">
                                        <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="sms_tencent">
                                        <span class="form-check-label text-danger">清除已保存的密钥</span>
                                    </label>
                                    <?php elseif (!$crypto_available): ?>
                                    <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密钥无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="provider-block" data-provider="aliyun">
                            <div class="provider-head" role="button" tabindex="0" aria-expanded="false">阿里云短信
                                <span class="badge text-bg-primary ms-1" data-badge="default" hidden>默认</span>
                                <span class="badge text-bg-warning ms-1" data-badge="failover" hidden>备用</span>
                                <span class="badge text-bg-success ms-1" data-badge="configured"<?php echo $smsCfg['aliyun'] ? '' : ' hidden';?>>已配置</span><i class="fa-solid fa-chevron-down chevron ms-auto"></i></div>
                            <div class="row g-2 provider-body">
                                <div class="col-md-6">
                                    <label for="sms.aliyun_sign" class="form-label small">签名（SignName）</label>
                                    <input type="text" class="form-control form-control-sm" id="sms.aliyun_sign" name="options[sms.aliyun_sign]" placeholder="如 某某网" value="<?php echo e($options['sms.aliyun_sign'] ?? ''); ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.sms.aliyun_access_key" class="form-label small">AccessKey ID</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.sms.aliyun_access_key" name="secrets[sms.aliyun_access_key]" placeholder="<?php echo !empty($secrets_configured['sms.aliyun_access_key']) ? '已配置，留空保持不变' : 'AccessKey ID'; ?>" />
                                </div>
                                <div class="col-md-6">
                                    <label for="secret.sms.aliyun_access_secret" class="form-label small">AccessKey Secret</label>
                                    <input type="password" autocomplete="new-password" class="form-control form-control-sm" id="secret.sms.aliyun_access_secret" name="secrets[sms.aliyun_access_secret]" placeholder="<?php echo !empty($secrets_configured['sms.aliyun_access_secret']) ? '已配置，留空保持不变' : 'AccessKey Secret'; ?>" />
                                    <?php if ($crypto_available && !empty($secrets_configured['sms.aliyun_access_key'])): ?>
                                    <label class="form-check form-check-inline small mb-0 mt-1">
                                        <input type="checkbox" class="form-check-input" name="secrets_clear[]" value="sms_aliyun">
                                        <span class="form-check-label text-danger">清除已保存的密钥</span>
                                    </label>
                                    <?php elseif (!$crypto_available): ?>
                                    <div class="form-text text-warning mt-1">未配置 <code>app_key</code>，密钥无法加密保存，请先设置 <code>config/app_key</code>。</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-2">
                                <div class="flex-grow-1">
                                    <label class="form-label small mb-0">发送测试短信：</label>
                                    <div class="form-text">需先在云控制台准备好模板与签名；验证码类模板参数形如 <code>{"code":"1234"}</code>。</div>
                                </div>
                            </div>
                            <div class="row g-2 mt-1">
                                <div class="col-md-4">
                                    <input type="text" class="form-control form-control-sm" id="test_phone" placeholder="手机号，如 13800138000">
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control form-control-sm" id="test_template" placeholder="模板 ID，如 SMS_123456">
                                </div>
                                <div class="col-md-4">
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control form-control-sm" id="test_params" placeholder='参数 JSON，如 {"code":"1234"}'>
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" id="btnTestSms">
                                            <i class="fa fa-paper-plane me-1"></i>发送
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="card-footer settings-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small" style="color:var(--bs-secondary-color);" id="saveStatusText">
                        <?php if ($canEdit): ?>
                        <span>仅保存当前标签页的配置</span>
                        <?php else: ?>
                        <span><i class="fa-solid fa-lock me-1"></i>当前账号为只读权限，表单已锁定</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($canEdit): ?>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted me-1 d-none d-md-inline" style="font-size:.75rem;">快捷键 Ctrl + S</span>
                        <button type="button" id="btnSaveSettings" class="btn btn-primary rounded-pill px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i><span id="btnSaveLabel">保存当前设置</span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</form>

<script>
(function ($) {
    'use strict';

    var urls = {
        save: <?php echo json_encode(Url::action('System@settings')); ?>,
        mailTest: <?php echo json_encode(Url::action('System@mailTest')); ?>,
        smsTest: <?php echo json_encode(Url::action('System@smsTest')); ?>,
        cacheClear: <?php echo json_encode(Url::action('System@cacheClear')); ?>,
        storageTest: <?php echo json_encode(Url::action('Upload@storageTest')); ?>
    };
    var $form = $('#zapForm');
    if (!$form.length) {
        return;
    }

    var canEdit = <?php echo $canEdit ? 'true' : 'false'; ?>;
    var cryptoAvailable = <?php echo $crypto_available ? 'true' : 'false'; ?>;
    var initialServer = {
        admin_prefix: <?php echo json_encode((string)$server['admin_prefix'], JSON_UNESCAPED_UNICODE); ?>,
        maintenance: <?php echo !empty($server['maintenance']) ? 'true' : 'false'; ?>
    };
    var tabDefs = [
        {key: 'general', label: '站点设置'},
        {key: 'third-party', label: '统计与嵌入代码'},
        {key: 'smtp', label: '邮件设置'},
        {key: 'sms', label: '短信设置'},
        {key: 'upload', label: '文件上传'},
        {key: 'server', label: '系统'},
        {key: 'cache', label: '缓存'}
    ];
    var currentKey = 'general';
    var savedSnapshots = {};
    var lastSavedAt = '';

    function notify(msg, bgColor) {
        ZapToast.alert(msg || '操作失败', {bgColor: bgColor, position: Toast_Pos_Center});
    }

    function confirmDialog(title, text, okText, danger) {
        if (window.Swal) {
            return Swal.fire({
                icon: danger ? 'warning' : 'question',
                title: title,
                text: text,
                showCancelButton: true,
                reverseButtons: true,
                confirmButtonText: okText || '确定',
                cancelButtonText: '取消',
                confirmButtonColor: danger ? '#dc3545' : '#0d6efd'
            }).then(function (r) { return !!r.isConfirmed; });
        }
        return Promise.resolve(window.confirm(title + '\n\n' + text));
    }

    function requestErrorText(xhr, fallback) {
        if (xhr && xhr.responseJSON && xhr.responseJSON.msg) {
            return xhr.responseJSON.msg;
        }
        return fallback + (xhr && xhr.status ? '（HTTP ' + xhr.status + '）' : '，请检查网络连接');
    }

    $form.validate({
        ignore: ':hidden',
        errorElement: 'div',
        errorClass: 'field-error',
        highlight: function (el) { $(el).addClass('is-invalid'); },
        unhighlight: function (el) { $(el).removeClass('is-invalid'); },
        errorPlacement: function (error, el) {
            var $group = el.closest('.input-group');
            if ($group.length) { error.insertAfter($group); } else { error.insertAfter(el); }
        }
    });

    // 与后端 FILTER_VALIDATE_URL 对齐的 http(s) 地址校验（允许 127.0.0.1 / 局域网 IP，内置 url 规则会误拒）
    if ($.validator && $.validator.addMethod) {
        $.validator.addMethod('zaphttpurl', function (value) {
            if (!value || !$.trim(value)) { return true; }
            try {
                var u = new URL(String(value).trim());
                return (u.protocol === 'http:' || u.protocol === 'https:') && u.hostname !== '';
            } catch (e) { return false; }
        }, '请输入完整的 http:// 或 https:// 地址');
        $('input[name="options[website.url]"], input[name="options[website.market_api]"]').each(function () {
            $(this).rules('add', {zaphttpurl: true});
        });
    }

    function tabPaneId(key) { return '#' + key + '-tab-pane'; }

    // 密码/密钥显隐切换、清除勾选与输入互斥、无 app_key 时禁用
    function initSecretFields() {
        $('input[name^="secrets["]').each(function () {
            var $input = $(this);
            if (!$input.parent().hasClass('secret-input-group')) {
                $input.wrap('<div class="input-group secret-input-group"></div>');
            }
            $input.after('<button type="button" class="btn btn-outline-secondary btn-sm btn-secret-eye" title="显示 / 隐藏" aria-label="显示或隐藏密钥"><i class="fa-regular fa-eye"></i></button>');
        });

        $(document).off('click.settingsSecretEye').on('click.settingsSecretEye', '.btn-secret-eye', function () {
            var $btn = $(this);
            var $input = $btn.siblings('input');
            var show = $input.attr('type') === 'password';
            $input.attr('type', show ? 'text' : 'password');
            $btn.find('i').toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show);
        });

        function clearTargets(cb) {
            var $cb = $(cb);
            if (String($cb.val()) === 'cache') { return document.getElementById('cache.redis_password') ? $(document.getElementById('cache.redis_password')) : $(); }
            var $block = $cb.closest('.provider-block, .js-provider-block');
            return $block.length ? $block.find('input[name^="secrets["]') : $();
        }

        $(document).off('change.settingsSecretClear').on('change.settingsSecretClear', 'input[name="secrets_clear[]"]', function () {
            var checked = this.checked;
            clearTargets(this).each(function () {
                var $inp = $(this);
                if (checked) {
                    $inp.data('clearStash', String($inp.val() || '')).val('').prop('disabled', true);
                } else {
                    $inp.prop('disabled', false).val($inp.data('clearStash') || '');
                }
            });
        });

        $(document).off('input.settingsSecretType').on('input.settingsSecretType', 'input[name^="secrets["]', function () {
            var $scope = $(this).closest('.provider-block, .js-provider-block');
            if (!$scope.length) { $scope = $(this).closest('.tab-pane'); }
            $scope.find('input[name="secrets_clear[]"]:checked').prop('checked', false);
        });

        if (!cryptoAvailable) {
            $('input[name^="secrets["], input[name="secrets_clear[]"]').prop('disabled', true);
            $('.btn-secret-eye').prop('disabled', true);
        }
    }
    initSecretFields();

    // 备用服务商多选胶囊（按点击顺序表示优先级）
    var failoverProviderMap = {
        mail: [['smtp', 'SMTP'], ['sendgrid', 'SendGrid'], ['mailgun', 'Mailgun'], ['resend', 'Resend'], ['tencent', '腾讯云邮件'], ['aliyun', '阿里云邮件']],
        sms: [['tencent', '腾讯云短信'], ['aliyun', '阿里云短信']]
    };
    function setupFailoverPicker(channel) {
        var input = document.getElementById(channel + '.failover');
        var defSel = document.getElementById(channel + '.default');
        var $wrap = $('.failover-chips[data-channel="' + channel + '"]');
        if (!input || !$wrap.length) { return; }
        var pairs = failoverProviderMap[channel];
        var validKeys = pairs.map(function (p) { return p[0]; });

        function cleanList() {
            var def = defSel ? defSel.value : '';
            var list = String(input.value || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
            var out = [];
            list.forEach(function (k) {
                if (validKeys.indexOf(k) !== -1 && k !== def && out.indexOf(k) === -1) { out.push(k); }
            });
            return out;
        }

        function render() {
            var def = defSel ? defSel.value : '';
            var list = cleanList();
            $wrap.empty();
            pairs.forEach(function (pair) {
                var k = pair[0];
                var idx = list.indexOf(k);
                var $chip = $('<button type="button" class="failover-chip"></button>').attr('data-p', k);
                if (k === def) {
                    $chip.addClass('is-default-provider').attr('title', '当前默认服务商，无需设为备用');
                    $chip.text(pair[1]).append('<span class="badge text-bg-secondary" style="font-size:.65rem;">默认</span>');
                } else if (idx !== -1) {
                    $chip.addClass('is-active');
                    $chip.append('<span class="order-badge">' + (idx + 1) + '</span>').append(document.createTextNode(pair[1]));
                } else {
                    $chip.text(pair[1]);
                }
                $wrap.append($chip);
            });
        }

        $wrap.off('click.failoverChips').on('click.failoverChips', '.failover-chip', function () {
            if (!canEdit) { return; }
            var k = String($(this).data('p') || '');
            var def = defSel ? defSel.value : '';
            if (k === def) { return; }
            var list = cleanList();
            var idx = list.indexOf(k);
            if (idx === -1) { list.push(k); } else { list.splice(idx, 1); }
            input.value = list.join(',');
            render();
            $(input).trigger('change');
        });

        if (defSel) {
            $(defSel).off('change.failoverChips').on('change.failoverChips', function () {
                var cleaned = cleanList().join(',');
                if (input.value !== cleaned) {
                    input.value = cleaned;
                    $(input).trigger('change');
                }
                render();
            });
        }
        render();
    }
    setupFailoverPicker('mail');
    setupFailoverPicker('sms');

    function setBlockOpen($block, open) {
        $block.toggleClass('is-open', open);
        $block.children('.provider-head').attr('aria-expanded', open ? 'true' : 'false');
    }

    function syncProviderBlocks(channel, initial) {
        var isMail = channel === 'mail';
        var pane = isMail ? '#smtp-tab-pane' : '#sms-tab-pane';
        var defEl = document.getElementById(isMail ? 'mail.default' : 'sms.default');
        var foEl = document.getElementById(isMail ? 'mail.failover' : 'sms.failover');
        var def = defEl ? String(defEl.value || '') : '';
        var fo = String((foEl && foEl.value) || '').split(',').map(function (item) {
            return item.trim();
        }).filter(Boolean);

        $(pane + ' .provider-block').each(function () {
            var $block = $(this);
            var p = String($block.data('provider'));
            var isDefault = p === def;
            var isFailover = fo.indexOf(p) !== -1;
            $block.find('[data-badge="default"]').prop('hidden', !isDefault);
            $block.find('[data-badge="failover"]').prop('hidden', !isFailover);
            $block.toggleClass('is-default', isDefault);
            if (initial) {
                var configured = $block.find('[data-badge="configured"]').filter(function () {
                    return !this.hidden;
                }).length > 0;
                setBlockOpen($block, isDefault || isFailover || configured);
            } else if (isDefault || isFailover) {
                setBlockOpen($block, true);
            }
        });
    }

    function bindProviderChannel(channel) {
        var isMail = channel === 'mail';
        var pane = isMail ? '#smtp-tab-pane' : '#sms-tab-pane';
        var defEl = document.getElementById(isMail ? 'mail.default' : 'sms.default');
        var foEl = document.getElementById(isMail ? 'mail.failover' : 'sms.failover');

        syncProviderBlocks(channel, true);

        $(pane + ' .provider-head').off('.providerToggle')
            .on('click.providerToggle', function () {
                var $block = $(this).closest('.provider-block');
                setBlockOpen($block, !$block.hasClass('is-open'));
            })
            .on('keydown.providerToggle', function (e) {
                if (e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32) {
                    e.preventDefault();
                    var $block = $(this).closest('.provider-block');
                    setBlockOpen($block, !$block.hasClass('is-open'));
                }
            });

        if (defEl) {
            $(defEl).off('.providerSync').on('change.providerSync', function () {
                syncProviderBlocks(channel, false);
            });
        }
        if (foEl) {
            $(foEl).off('.providerSync').on('input.providerSync keyup.providerSync change.providerSync', function () {
                syncProviderBlocks(channel, false);
            });
        }
    }

    bindProviderChannel('mail');
    bindProviderChannel('sms');

    function updateUploadPanels() {
        var modeEl = document.getElementById('upload.storage_mode');
        var driverEl = document.getElementById('upload.cloud_driver');
        if (!modeEl || !driverEl) {
            return;
        }
        var mode = modeEl.value;
        var driver = driverEl.value || 'oss';
        var isBoth = mode === 'both';
        var isCloud = isBoth || mode === 'oss' || mode === 'cos' || mode === 'r2';
        var $pane = $('#upload-tab-pane');
        $pane.find('.js-both-only').toggle(isBoth);
        $pane.find('.js-cloud-only').toggle(isCloud);
        $pane.find('.js-provider-block').each(function () {
            var p = $(this).data('provider');
            $(this).toggle(isCloud && (isBoth ? driver === p : mode === p));
        });
    }

    var modeEl = document.getElementById('upload.storage_mode');
    var driverEl = document.getElementById('upload.cloud_driver');
    if (modeEl) {
        $(modeEl).off('.uploadPanel').on('change.uploadPanel', updateUploadPanels);
    }
    if (driverEl) {
        $(driverEl).off('.uploadPanel').on('change.uploadPanel', updateUploadPanels);
    }
    updateUploadPanels();

    $('#storageTestBtn').off('click.settingsStorage').on('click.settingsStorage', function () {
        var $btn = $(this);
        var $out = $('#storageTestResult');
        if ($btn.prop('disabled')) {
            return;
        }
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>测试中...');
        $out.text('正在测试存储连接…').css('color', 'var(--bs-secondary-color)');
        $.ajax({
            url: urls.storageTest,
            method: 'GET',
            dataType: 'json'
        }).done(function (res) {
            var ok = !!(res && (res.ok === true || res.code === 0));
            $out.text((ok ? '✓ ' : '✗ ') + ((res && res.msg) || (ok ? '连接正常' : '连接失败')))
                .css('color', ok ? '#0d6efd' : '#dc3545');
        }).fail(function (xhr) {
            $out.text('✗ ' + requestErrorText(xhr, '存储测试请求失败')).css('color', '#dc3545');
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fa fa-plug me-1"></i>测试存储连接');
        });
    });

    function tabLabel(key) {
        for (var i = 0; i < tabDefs.length; i++) { if (tabDefs[i].key === key) { return tabDefs[i].label; } }
        return key;
    }

    function paneSnapshot(key) {
        var out = [];
        $(tabPaneId(key)).find('input, select, textarea').each(function () {
            if (!this.name) { return; }
            var t = (this.type || '').toLowerCase();
            if (t === 'checkbox' || t === 'radio') {
                if (this.checked) { out.push([this.name, this.value || '1']); }
            } else {
                out.push([this.name, this.value]);
            }
        });
        return JSON.stringify(out);
    }

    tabDefs.forEach(function (d) { savedSnapshots[d.key] = paneSnapshot(d.key); });

    function dirtyKeys() {
        var keys = [];
        tabDefs.forEach(function (d) { if (paneSnapshot(d.key) !== savedSnapshots[d.key]) { keys.push(d.key); } });
        return keys;
    }

    function refreshDirtyUI() {
        $('.settings-tabs .nav-link').removeClass('is-dirty');
        var dirty = dirtyKeys();
        dirty.forEach(function (k) { $('#' + k + '-tab').addClass('is-dirty'); });
        if (!canEdit) { return; }
        var curDirty = dirty.indexOf(currentKey) !== -1;
        var others = dirty.filter(function (k) { return k !== currentKey; }).length;
        var $txt = $('#saveStatusText');
        if (curDirty) {
            $txt.html('<span style="color:#d97706;"><i class="fa-solid fa-circle-exclamation me-1"></i>「' + tabLabel(currentKey) + '」有未保存的修改</span>' + (others ? ' <span class="text-muted ms-1">（另有 ' + others + ' 个标签页待保存）</span>' : ''));
        } else {
            $txt.html('<span style="color:#198754;"><i class="fa-solid fa-circle-check me-1"></i>「' + tabLabel(currentKey) + '」已同步</span>' + (lastSavedAt ? ' <span class="text-muted ms-1">上次保存 ' + lastSavedAt + '</span>' : '') + (others ? ' <span class="ms-1" style="color:#d97706;">（另有 ' + others + ' 个标签页待保存）</span>' : ''));
        }
        $('#btnSaveLabel').text('保存' + tabLabel(currentKey));
    }

    // 缓存驱动切换：仅 Redis 驱动显示 Redis 连接配置
    function updateCachePanels() {
        var statusEl = document.getElementById('cache.status');
        var driverEl = document.getElementById('cache.default');
        if (!statusEl || !driverEl) { return; }
        var status = statusEl.value;
        var driver = driverEl.value;
        $('#cacheRedisPanel').toggle(driver === 'redis');
        var note = '';
        if (driver !== 'redis' && status !== 'enabled') {
            note = '缓存当前已禁用且使用文件驱动，无需配置 Redis；切换上方选项即可调整。';
        } else if (driver !== 'redis') {
            note = '当前使用文件缓存驱动，无需填写 Redis 连接信息；缓存驱动选择「Redis 缓存」后可配置连接。';
        } else if (status !== 'enabled') {
            note = 'Redis 连接信息可预先填写，「缓存状态」切换为「启用」保存后生效。';
        }
        $('#cacheDriverNote').text(note).toggle(note !== '');
    }
    $(document).off('change.cachePanel').on('change.cachePanel', '#cache\\.status, #cache\\.default', function () {
        updateCachePanels();
    });
    updateCachePanels();

    // 网站简介字数统计
    function updateDescCounter() {
        var el = document.getElementById('website.description');
        var len = el ? Array.from(el.value || '').length : 0;
        $('[data-target="website.description"]').text(len + '/200');
    }
    updateDescCounter();
    $(document).off('input.descCounter').on('input.descCounter', '#website\\.description', updateDescCounter);

    $('#btnFillCurrentUrl').off('click.fillUrl').on('click.fillUrl', function () {
        if (!canEdit) { return; }
        document.getElementById('website.url').value = window.location.origin;
        $('#website\\.url').trigger('input');
    });

    // 变更追踪与离开提醒
    $(document).off('input.settingsDirty change.settingsDirty')
        .on('input.settingsDirty change.settingsDirty', '#zapForm', function () {
            refreshDirtyUI();
        });

    window.addEventListener('beforeunload', function (e) {
        if (canEdit && dirtyKeys().length) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // 捕获阶段拦截侧边栏导航，避免 PJAX 局部跳转绕过 beforeunload
    document.addEventListener('click', function (e) {
        if (!canEdit || !dirtyKeys().length) { return; }
        var link = e.target && e.target.closest ? e.target.closest('aside a[href], .app-sidebar a[href]') : null;
        if (!link) { return; }
        var href = link.getAttribute('href');
        if (!href || href === '#' || href.indexOf('javascript:') === 0) { return; }
        e.preventDefault();
        e.stopPropagation();
        confirmDialog('有未保存的修改', '当前还有标签页存在未保存的修改，离开后将丢失。确定离开吗？', '仍然离开', true).then(function (ok) {
            if (ok) { window.location.href = href; }
        });
    }, true);

    function applyReadOnly() {
        if (canEdit) { return; }
        $form.find('input, select, textarea').prop('disabled', true);
        $('#btnClearCache, #btnTestEmail, #btnTestSms, #storageTestBtn, #btnFillCurrentUrl, .btn-secret-eye').hide();
        $form.find('input[name="secrets_clear[]"]').closest('label').hide();
    }

    $(function () {
        $('.settings-tabs .nav-link').each(function () {
            if (!$(this).find('.tab-dirty-dot').length) {
                $(this).append('<span class="tab-dirty-dot" title="有未保存的修改"></span>');
            }
        });

        applyReadOnly();

        $(document).off('shown.bs.tab.settingsTab').on('shown.bs.tab.settingsTab', '.settings-tabs button[data-bs-toggle="tab"]', function (e) {
            var id = (e.target && e.target.id) || '';
            var key = id.replace(/-tab$/, '');
            if (!key || !tabPaneId(key)) { return; }
            currentKey = key;
            try { history.replaceState(null, '', '#' + key); } catch (err) {}
            refreshDirtyUI();
        });

        var initialTab = '';
        try {
            var qp = new URLSearchParams(window.location.search).get('tab');
            initialTab = qp || (window.location.hash || '').replace(/^#/, '').replace(/-tab$/, '');
        } catch (err) {}
        var exists = tabDefs.some(function (d) { return d.key === initialTab; });
        if (!exists) { initialTab = 'general'; }
        currentKey = initialTab;
        if (window.bootstrap && bootstrap.Tab) {
            var tabEl = document.getElementById(initialTab + '-tab');
            if (tabEl && !tabEl.classList.contains('active')) {
                bootstrap.Tab.getOrCreateInstance(tabEl).show();
            }
        }
        refreshDirtyUI();
    });

    function validateActivePane(key) {
        var $firstInvalid = $();
        $(tabPaneId(key)).find('input, select, textarea').each(function () {
            var $el = $(this);
            var t = (this.type || '').toLowerCase();
            if (this.disabled || t === 'hidden' || t === 'button' || t === 'submit') { return; }
            if (!$el.is(':visible')) { return; }
            if (!$el.valid() && !$firstInvalid.length) { $firstInvalid = $el; }
        });
        if ($firstInvalid.length) {
            var $block = $firstInvalid.closest('.provider-block');
            if ($block.length) { setBlockOpen($block, true); }
            $firstInvalid.closest('details').prop('open', true);
            setTimeout(function () {
                try { $firstInvalid[0].scrollIntoView({behavior: 'smooth', block: 'center'}); } catch (e) {}
                $firstInvalid.trigger('focus');
            }, 60);
            notify('「' + tabLabel(key) + '」中有必填项未填或格式不正确，请查看红色提示', bgWarning);
            return false;
        }
        return true;
    }

    function collectScopeData(key) {
        var $fields = $(tabPaneId(key)).find('input, select, textarea').filter(function () {
            var t = (this.type || '').toLowerCase();
            if (this.disabled || t === 'button' || t === 'submit') { return false; }
            if ((t === 'checkbox' || t === 'radio') && !this.checked) { return false; }
            return true;
        });
        var arr = $fields.serializeArray();
        arr.push({name: 'scope', value: key});
        return arr;
    }

    var saving = false;
    function doSave() {
        if (!canEdit || saving || !$form.length) { return false; }
        var key = currentKey;
        if (!validateActivePane(key)) { return false; }

        if (key === 'server') {
            var newPrefix = String((document.getElementById('server.admin_prefix') || {}).value || '').replace(/^\//, '').trim();
            var maintChecked = !!(document.getElementById('server.maintenance') && document.getElementById('server.maintenance').checked);
            var chain = Promise.resolve(true);
            if (newPrefix !== initialServer.admin_prefix) {
                var previewUrl = window.location.origin + '/' + newPrefix;
                chain = confirmDialog('确认修改后台路径前缀？', '保存后新后台地址为 ' + previewUrl + '，旧地址将失效。系统将在保存后引导你跳转新地址。', '确认修改', true);
            }
            chain.then(function (ok) {
                if (!ok) { return false; }
                if (maintChecked && !initialServer.maintenance) {
                    return confirmDialog('确认开启维护模式？', '开启后前台所有访客访问将显示「系统维护中」（HTTP 503），后台仍可正常访问以关闭维护。', '开启维护模式', true);
                }
                return true;
            }).then(function (ok) {
                if (ok) { sendSave(key); }
            });
            return false;
        }

        sendSave(key);
        return false;
    }

    function sendSave(key) {
        if (saving) { return; }
        saving = true;
        var $btn = $('#btnSaveSettings');
        var btnHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>保存中...');

        $.ajax({
            url: urls.save,
            method: 'POST',
            data: collectScopeData(key),
            dataType: 'json'
        }).done(function (data) {
            if (data && data.code === 0) {
                savedSnapshots[key] = paneSnapshot(key);
                if (key === 'server') {
                    var prefixInput = document.getElementById('server.admin_prefix');
                    var maintInput = document.getElementById('server.maintenance');
                    initialServer.admin_prefix = prefixInput ? prefixInput.value.replace(/^\//, '').trim() : initialServer.admin_prefix;
                    initialServer.maintenance = maintInput ? maintInput.checked : initialServer.maintenance;
                }
                var now = new Date();
                lastSavedAt = ('0' + now.getHours()).slice(-2) + ':' + ('0' + now.getMinutes()).slice(-2) + ':' + ('0' + now.getSeconds()).slice(-2);
                refreshDirtyUI();

                if (data.data && data.data.admin_prefix_changed && data.data.new_admin_url) {
                    var newUrl = String(data.data.new_admin_url);
                    if (window.Swal) {
                        var $box = $('<div class="text-start"></div>');
                        $box.append($('<p class="small mb-2"></p>').text('新的后台设置页地址（可全选复制保存）：'));
                        $box.append($('<input type="text" class="form-control" readonly>').val(newUrl).on('focus click', function () { this.select(); }));
                        Swal.fire({
                            icon: 'success',
                            title: '后台访问地址已变更',
                            html: $box[0],
                            showCancelButton: true,
                            reverseButtons: true,
                            confirmButtonText: '立即前往新后台',
                            cancelButtonText: '留在当前页',
                            confirmButtonColor: '#0d6efd'
                        }).then(function (r) {
                            if (r.isConfirmed) { window.location.href = newUrl; }
                        });
                    } else {
                        notify(data.msg || '保存成功', bgSuccess);
                    }
                } else {
                    notify(data.msg || '保存成功', bgSuccess);
                }
            } else {
                notify((data && data.msg) || '保存失败', bgDanger);
            }
        }).fail(function (xhr) {
            notify(requestErrorText(xhr, '保存请求失败'), bgDanger);
        }).always(function () {
            saving = false;
            $btn.prop('disabled', false).html(btnHtml);
        });
    }

    $('#btnSaveSettings').off('click.settingsSave').on('click.settingsSave', doSave);
    $form.off('submit.settingsSave').on('submit.settingsSave', function (e) {
        e.preventDefault();
        doSave();
    });
    $(document).off('keydown.settingsHotkey').on('keydown.settingsHotkey', function (e) {
        if (canEdit && (e.ctrlKey || e.metaKey) && String(e.key || '').toLowerCase() === 's') {
            e.preventDefault();
            doSave();
        }
    });

    var clearing = false;
    function doClearCache() {
        if (clearing || !canEdit) { return; }
        confirmDialog('清空全部缓存', '确定要清空当前缓存驱动中的所有缓存数据吗？清空后下次访问会自动重建缓存。', '确认清空', true).then(function (ok) {
            if (!ok) { return; }
            clearing = true;
            var $btn = $('#btnClearCache');
            var btnHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>清空中...');
            $.ajax({
                url: urls.cacheClear,
                method: 'POST',
                data: {type: 'cache'},
                dataType: 'json'
            }).done(function (data) {
                if (data && data.code === 0) {
                    notify(data.msg || '缓存已清空', bgSuccess);
                } else {
                    notify((data && data.msg) || '清理缓存失败', bgDanger);
                }
            }).fail(function (xhr) {
                notify(requestErrorText(xhr, '清理缓存请求失败'), bgDanger);
            }).always(function () {
                clearing = false;
                $btn.prop('disabled', false).html(btnHtml);
            });
        });
    }

    $('#btnClearCache').off('click.settingsCache').on('click.settingsCache', doClearCache);

    var sendingMail = false;
    function doSendTestEmail() {
        if (sendingMail || !canEdit) { return; }
        var testEmail = String($('#test_email').val() || '').trim();
        if (!testEmail) {
            notify('请输入测试邮箱地址', bgWarning);
            return;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(testEmail)) {
            notify('请输入有效的邮箱地址', bgWarning);
            return;
        }
        sendingMail = true;
        var $btn = $('#btnTestEmail');
        var btnHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>发送中...');
        $.ajax({
            url: urls.mailTest,
            method: 'POST',
            data: {test_email: testEmail},
            dataType: 'json'
        }).done(function (data) {
            if (data && data.code === 0) {
                notify(data.msg || '测试邮件已发送', bgSuccess);
            } else {
                notify((data && data.msg) || '邮件发送失败', bgDanger);
            }
        }).fail(function (xhr) {
            notify(requestErrorText(xhr, '测试邮件请求失败'), bgDanger);
        }).always(function () {
            sendingMail = false;
            $btn.prop('disabled', false).html(btnHtml);
        });
    }

    $('#btnTestEmail').off('click.settingsMailTest').on('click.settingsMailTest', doSendTestEmail);

    var sendingSms = false;
    function doSendTestSms() {
        if (sendingSms || !canEdit) { return; }
        var phone = String($('#test_phone').val() || '').trim();
        var template = String($('#test_template').val() || '').trim();
        var params = String($('#test_params').val() || '').trim() || '{}';
        if (!phone || !template) {
            notify('请填写手机号与模板 ID', bgWarning);
            return;
        }
        try {
            JSON.parse(params);
        } catch (e) {
            notify('参数 JSON 格式不正确', bgWarning);
            return;
        }
        sendingSms = true;
        var $btn = $('#btnTestSms');
        var btnHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i>发送中...');
        $.ajax({
            url: urls.smsTest,
            method: 'POST',
            data: {test_phone: phone, test_template: template, test_params: params},
            dataType: 'json'
        }).done(function (data) {
            if (data && data.code === 0) {
                notify(data.msg || '测试短信已发送', bgSuccess);
            } else {
                notify((data && data.msg) || '短信发送失败', bgDanger);
            }
        }).fail(function (xhr) {
            notify(requestErrorText(xhr, '测试短信请求失败'), bgDanger);
        }).always(function () {
            sendingSms = false;
            $btn.prop('disabled', false).html(btnHtml);
        });
    }

    $('#btnTestSms').off('click.settingsSmsTest').on('click.settingsSmsTest', doSendTestSms);
})(jQuery);
</script>
<script>
(function () {
    function byId(id) { return document.getElementById(id); }
    var logoInp = byId('website.logo'), iconInp = byId('website.favicon'), titleInp = byId('website.title');
    if (!logoInp || !iconInp) { return; }

    function refreshLogo() {
        var val = logoInp.value.trim();
        ['logoStageDark', 'logoStageLight'].forEach(function (sid, idx) {
            var st = byId(sid);
            if (!st) { return; }
            var img = st.querySelector('img');
            st.classList.toggle('has-img', val !== '');
            if (img) {
                if (val !== '' && img.getAttribute('src') !== val) { img.src = val; }
                if (val === '') { img.removeAttribute('src'); }
            }
        });
    }
    function refreshFavicon() {
        var val = iconInp.value.trim();
        var tab = byId('faviconTabPreview'), img = byId('faviconPreviewImg');
        if (tab) { tab.classList.toggle('has-img', val !== ''); }
        if (img) {
            if (val !== '' && img.getAttribute('src') !== val) { img.src = val; }
            if (val === '') { img.removeAttribute('src'); }
        }
    }
    function refreshTitle() {
        var t = byId('faviconPreviewTitle');
        var siteTitle = titleInp ? titleInp.value.trim() : '';
        if (t) { t.textContent = siteTitle !== '' ? siteTitle : 'ZAP CMS'; }
    }

    logoInp.addEventListener('input', refreshLogo);
    logoInp.addEventListener('change', refreshLogo);
    iconInp.addEventListener('input', refreshFavicon);
    iconInp.addEventListener('change', refreshFavicon);
    if (titleInp) { titleInp.addEventListener('input', refreshTitle); }

    document.querySelectorAll('.js-brand-clear').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var inp = byId(btn.getAttribute('data-input'));
            if (!inp) { return; }
            inp.value = '';
            inp.dispatchEvent(new Event('input', { bubbles: true }));
            inp.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
})();
</script>

