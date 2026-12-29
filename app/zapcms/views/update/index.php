<?php
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$canUpdate = (bool)($can_update ?? false);
$canUpdatePlugins = (bool)($can_update_plugins ?? false);
$hasUpdate = !empty($update_info['has_update']);
$phpOk = ($update_info['php_ok'] ?? true) !== false;
$pluginCount = is_array($plugin_updates) ? count($plugin_updates) : 0;
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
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

.update-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15,23,42,.035);
    background: var(--bs-body-bg);
    color: var(--bs-body-color);
}
.update-card-head {
    display: flex;
    align-items: center;
    gap: .65rem;
    padding: .9rem 1.15rem;
    border-bottom: 1px solid var(--bs-border-color);
}
.update-card-head.no-line { border-bottom: 0; padding-bottom: .35rem; }
.update-card-title { font-size: .95rem; font-weight: 600; margin: 0; color: var(--bs-emphasis-color); }
.card-icon {
    width: 32px;
    height: 32px;
    flex: 0 0 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(13,110,253,.1);
    color: #0d6efd;
    border-radius: .55rem;
    font-size: .95rem;
}
.count-pill {
    display: inline-flex;
    align-items: center;
    padding: .15rem .55rem;
    border-radius: 999px;
    background: rgba(13,110,253,.1);
    color: #0d6efd;
    font-size: .76rem;
    font-weight: 600;
}
.soft-pill {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .22rem .6rem;
    border-radius: 999px;
    font-size: .75rem;
    font-weight: 500;
    line-height: 1.4;
    white-space: nowrap;
}
.soft-pill-primary { background: rgba(13,110,253,.1); color: #0d6efd; }
.soft-pill-success { background: var(--bs-success-bg-subtle); color: var(--bs-success-text-emphasis); }
.soft-pill-warning { background: var(--bs-warning-bg-subtle); color: var(--bs-warning-text-emphasis); }
.soft-pill-danger { background: var(--bs-danger-bg-subtle); color: var(--bs-danger-text-emphasis); }
.soft-pill-secondary { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.status-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }

.zap-soft-notice {
    border-radius: .75rem;
    padding: .85rem 1rem;
    font-size: .84rem;
    border: 1px solid var(--bs-border-color);
}
.zap-soft-primary { background: rgba(13,110,253,.06); color: var(--bs-body-color); border-color: rgba(13,110,253,.18); }
.zap-soft-warning { background: var(--bs-warning-bg-subtle); color: var(--bs-warning-text-emphasis); border-color: transparent; }
.meta-chip, .version-chip {
    display: inline-flex;
    align-items: center;
    padding: .2rem .55rem;
    border-radius: 999px;
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-size: .76rem;
    line-height: 1.5;
}
.version-chip {
    font-family: var(--bs-font-monospace);
    color: var(--bs-body-color);
    border-radius: .45rem;
    padding: .25rem .65rem;
}
.version-chip-new { background: rgba(13,110,253,.1); color: #0d6efd; font-weight: 600; }
.soft-code-box {
    background: var(--bs-tertiary-bg);
    border: 1px solid var(--bs-border-color);
    border-radius: .7rem;
    padding: .9rem 1rem;
    max-height: 240px;
    overflow-y: auto;
    font-size: .85rem;
    line-height: 1.8;
    color: var(--bs-body-color);
}
.plugin-row {
    border: 1px solid var(--bs-border-color);
    border-radius: .75rem;
    background: var(--bs-body-bg);
    transition: border-color .15s, box-shadow .15s;
}
.plugin-row:hover { border-color: rgba(13,110,253,.3); box-shadow: 0 3px 12px rgba(15,23,42,.04); }
.plugin-avatar {
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: .7rem;
    background: rgba(13,110,253,.08);
    color: #0d6efd;
}
.min-w-0 { min-width: 0; }
.update-table thead th {
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-weight: 600;
    font-size: .78rem;
    border-bottom: 1px solid var(--bs-border-color);
    white-space: nowrap;
}
.update-table > tbody > tr > td { border-color: var(--bs-border-color); font-size: .8rem; }
.sys-info-table td { border-color: var(--bs-border-color); background: transparent; }
.sys-info-collapse-btn { cursor: pointer; user-select: none; }
.sys-info-collapse-btn[aria-expanded="false"] .sys-chevron { transform: rotate(-90deg); }
.sys-chevron { transition: transform .2s; }
#updateConfirmModal .modal-content,
#pluginUpdateModal .modal-content { border: 0; border-radius: 1rem; background: var(--bs-body-bg); }
#updateConfirmModal .modal-footer .btn,
#pluginUpdateModal .modal-footer .btn { border-radius: 999px !important; padding-left: .95rem !important; padding-right: .95rem !important; }
#updateConfirmModal .modal-footer,
#pluginUpdateModal .modal-footer { border-top: 0; }
#updateZip { height: 40px; border-radius: .65rem; font-size: .83rem; background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); padding: 5px 12px; }
#updateZip::file-selector-button { border-radius: .45rem; border: 0; background: rgba(13,110,253,.1); color: #0d6efd; font-size: .8rem; font-weight: 500; padding: .28rem .8rem; margin-right: .75rem; transition: background-color .15s ease; }
#updateZip:hover::file-selector-button { background: rgba(13,110,253,.18); }
#manualUpdateBtn { height: 40px; display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; font-size: .86rem; padding-left: 1.2rem; padding-right: 1.2rem; }
</style>

<div class="row g-3 mb-3">
    <div class="col-xl-4 col-md-6">
        <div class="card update-card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center mb-3">
                    <span class="card-icon me-2"><i class="fa-solid fa-code-branch"></i></span>
                    <span class="small fw-semibold" style="color:var(--bs-secondary-color);">当前版本</span>
                    <span class="ms-auto soft-pill <?php echo $hasUpdate ? 'soft-pill-warning' : ($update_info ? 'soft-pill-success' : 'soft-pill-warning'); ?>">
                        <span class="status-dot"></span>
                        <?php echo $hasUpdate ? '发现新版本' : ($update_info ? '已是最新' : '检查失败'); ?>
                    </span>
                </div>
                <div class="fs-3 fw-semibold mb-1" style="color:var(--bs-emphasis-color);">v<?php echo e(ZAP_CMS_VERSION); ?></div>
                <div class="small mb-3" style="color:var(--bs-secondary-color);">
                    <?php if ($hasUpdate): ?>
                        可升级至 <span class="fw-semibold" style="color:#0d6efd;">v<?php echo e($update_info['latest_version']); ?></span>
                        <?php if (!empty($update_info['is_critical'])): ?>
                            <span class="soft-pill soft-pill-danger ms-1">安全更新</span>
                        <?php endif; ?>
                    <?php elseif ($update_info): ?>
                        当前系统已是最新版本
                    <?php else: ?>
                        暂未获取到远程版本清单
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if ($canUpdate && $hasUpdate && !empty($update_info['download_url']) && $phpOk): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill js-open-update"
                                data-download-url="<?php echo e($update_info['download_url']); ?>"
                                data-version="<?php echo e($update_info['latest_version']); ?>">
                            <i class="fa-solid fa-arrow-right me-1"></i>立即更新
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill js-check-update">
                        <i class="fa-solid fa-arrows-rotate me-1"></i>重新检查
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-md-6">
        <div class="card update-card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center mb-3">
                    <span class="card-icon me-2"><i class="fa-solid fa-folder-tree"></i></span>
                    <span class="small fw-semibold" style="color:var(--bs-secondary-color);">文件权限</span>
                    <span class="ms-auto soft-pill <?php echo $file_permissions_ok ? 'soft-pill-success' : 'soft-pill-warning'; ?>">
                        <span class="status-dot"></span><?php echo $file_permissions_ok ? '可写正常' : '权限不足'; ?>
                    </span>
                </div>
                <div class="fs-3 fw-semibold mb-1" style="color:var(--bs-emphasis-color);"><?php echo $file_permissions_ok ? '可写' : '不可写'; ?></div>
                <p class="small mb-3" style="color:var(--bs-secondary-color);">
                    <?php echo $file_permissions_ok ? '核心目录具备在线更新所需的写入权限' : '请检查根目录、app、config、assets、storage 写权限'; ?>
                </p>
                <span class="meta-chip"><i class="fa-solid fa-shield-halved me-1"></i><?php echo $file_permissions_ok ? '环境检查通过' : '需先修复目录权限'; ?></span>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-md-6">
        <div class="card update-card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center mb-3">
                    <span class="card-icon me-2"><i class="fa-solid fa-server"></i></span>
                    <span class="small fw-semibold" style="color:var(--bs-secondary-color);">服务器信息</span>
                    <a href="<?php echo Url::action('System@sysInfo'); ?>" class="ms-auto btn btn-sm btn-outline-primary rounded-pill py-0">
                        运行环境详情<i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                    </a>
                </div>
                <div class="fs-4 fw-semibold mb-2" style="color:var(--bs-emphasis-color);">PHP <?php echo e(PHP_VERSION); ?></div>
                <p class="small text-truncate mb-3" style="color:var(--bs-secondary-color);" title="<?php echo e($_SERVER['SERVER_SOFTWARE'] ?? '未知'); ?>">
                    <i class="fa-solid fa-server me-1"></i><?php echo e($_SERVER['SERVER_SOFTWARE'] ?? '未知'); ?>
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="meta-chip">OS: <?php echo e(PHP_OS_FAMILY); ?></span>
                    <span class="meta-chip">SAPI: <?php echo e(PHP_SAPI); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($update_info && !$hasUpdate): ?>
<div class="zap-soft-notice zap-soft-primary d-flex align-items-center gap-2 mb-3">
    <i class="fa-solid fa-circle-check" style="color:#0d6efd;"></i>
    <div>
        <span class="fw-semibold">系统已是最新版本。</span>
        <span style="color:var(--bs-secondary-color);">当前版本 v<?php echo e(ZAP_CMS_VERSION); ?>，可定期重新检查更新。</span>
    </div>
</div>
<?php elseif (!$update_info): ?>
<div class="zap-soft-notice zap-soft-warning d-flex align-items-center flex-wrap gap-2 mb-3">
    <i class="fa-solid fa-triangle-exclamation me-1"></i>
    <div class="me-auto">
        <span class="fw-semibold">无法获取更新信息。</span>
        可能是更新镜像不可访问或网络受限，可重新检查或上传离线更新包。
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill js-check-update">
        <i class="fa-solid fa-arrows-rotate me-1"></i>重新检查
    </button>
</div>
<?php endif; ?>

<?php if (!$canUpdate): ?>
<div class="zap-soft-notice mb-3 d-flex align-items-center gap-2" style="background:var(--bs-tertiary-bg);color:var(--bs-secondary-color);">
    <i class="fa-solid fa-lock"></i><span>当前账号无更新执行权限，仅可查看版本与系统状态。</span>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card update-card mb-3">
            <div class="update-card-head">
                <span class="card-icon"><i class="fa-solid fa-cloud-arrow-down"></i></span>
                <h3 class="update-card-title">在线更新</h3>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <?php if ($hasUpdate && !empty($update_info['is_critical'])): ?>
                        <span class="soft-pill soft-pill-danger">安全更新</span>
                    <?php endif; ?>
                    <span class="soft-pill <?php echo $hasUpdate ? 'soft-pill-primary' : 'soft-pill-success'; ?>">
                        <?php echo $hasUpdate ? '发现新版本' : '状态正常'; ?>
                    </span>
                </div>
            </div>
            <div class="card-body p-3">
                <?php if ($hasUpdate): ?>
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
                        <span class="small fw-semibold me-1" style="color:var(--bs-secondary-color);">版本路径</span>
                        <code class="version-chip">v<?php echo e($update_info['current_version'] ?? ZAP_CMS_VERSION); ?></code>
                        <i class="fa-solid fa-arrow-right-long" style="color:#0d6efd;"></i>
                        <code class="version-chip version-chip-new">v<?php echo e($update_info['latest_version']); ?></code>
                    </div>

                    <?php if (!empty($update_info['changelog'])): ?>
                        <div class="small fw-semibold mb-2"><i class="fa-solid fa-clipboard-list me-1" style="color:#0d6efd;"></i>更新日志</div>
                        <div class="soft-code-box mb-3"><?php echo nl2br(e($update_info['changelog'])); ?></div>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php if (!empty($update_info['release_date'])): ?>
                            <span class="meta-chip"><i class="fa-regular fa-calendar me-1"></i><?php echo e($update_info['release_date']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($update_info['package_size'])): ?>
                            <span class="meta-chip"><i class="fa-solid fa-file-zipper me-1"></i><?php echo number_format($update_info['package_size'] / 1048576, 2); ?> MB</span>
                        <?php endif; ?>
                        <?php if (!empty($update_info['sha256'])): ?>
                            <span class="meta-chip" title="<?php echo e($update_info['sha256']); ?>">
                                <i class="fa-solid fa-shield-halved me-1"></i>SHA256: <code class="ms-1"><?php echo e(substr($update_info['sha256'], 0, 12)); ?>…</code>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($update_info['manifest_url'])): ?>
                            <span class="meta-chip" title="<?php echo e($update_info['manifest_url']); ?>">
                                <i class="fa-solid fa-server me-1"></i><?php echo e(parse_url($update_info['manifest_url'], PHP_URL_HOST) ?: '—'); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!$phpOk): ?>
                        <div class="zap-soft-notice zap-soft-warning py-2 mb-3">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                            当前 PHP <?php echo e(PHP_VERSION); ?> 低于新版本要求（&gt;= <?php echo e($update_info['min_php'] ?? ''); ?>），请先升级 PHP 再更新。
                        </div>
                    <?php endif; ?>

                    <?php if ($canUpdate): ?>
                        <button type="button" class="btn btn-outline-primary rounded-pill px-4 js-open-update"
                                data-download-url="<?php echo e($update_info['download_url'] ?? ''); ?>"
                                data-version="<?php echo e($update_info['latest_version'] ?? ''); ?>"
                                <?php echo ($phpOk && !empty($update_info['download_url'])) ? '' : 'disabled'; ?>>
                            <i class="fa-solid fa-rocket me-1"></i>一键更新到 v<?php echo e($update_info['latest_version']); ?>
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-4" style="color:var(--bs-secondary-color);">
                        <i class="fa-solid fa-circle-check fa-2x mb-2 d-block" style="color:#0d6efd;"></i>
                        <p class="mb-3 small"><?php echo $update_info ? '当前无需在线升级核心文件' : '暂未获取到在线更新包信息'; ?></p>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill js-check-update">
                            <i class="fa-solid fa-arrows-rotate me-1"></i>检查更新
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card update-card mb-3">
            <div class="update-card-head">
                <span class="card-icon"><i class="fa-solid fa-file-zipper"></i></span>
                <h3 class="update-card-title">手动上传</h3>
                <span class="ms-auto meta-chip">离线 ZIP 包</span>
            </div>
            <div class="card-body p-3">
                <p class="small mb-3" style="color:var(--bs-secondary-color);">
                    <i class="fa-solid fa-circle-info me-1"></i>在线更新不可用时，可从官网下载更新 ZIP 包上传；版本号会自动从包内识别。
                </p>
                <form id="manualUpdateForm" enctype="multipart/form-data">
                    <div class="row g-2 align-items-start">
                        <div class="col-md-8">
                            <input class="form-control" type="file" id="updateZip" name="update_zip" accept=".zip" <?php echo $canUpdate ? '' : 'disabled'; ?>>
                            <div class="form-text" style="color:var(--bs-secondary-color);">支持 .zip 格式；包内需包含 app/bootstrap.php（内含 ZAP_CMS_VERSION）</div>
                        </div>
                        <?php if ($canUpdate): ?>
                            <div class="col-md-4 text-md-end">
                                <button type="button" id="manualUpdateBtn" class="btn btn-outline-primary rounded-pill w-100">
                                    <i class="fa-solid fa-upload me-1"></i>上传并更新
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card update-card mb-3">
            <div class="update-card-head">
                <span class="card-icon"><i class="fa-solid fa-puzzle-piece"></i></span>
                <h3 class="update-card-title">插件更新</h3>
                <span class="count-pill" id="pluginUpdateCount"><?php echo $pluginCount; ?></span>
                <div class="ms-auto">
                    <button type="button" id="checkPluginUpdatesBtn" class="btn btn-sm btn-outline-primary rounded-pill">
                        <i class="fa-solid fa-arrows-rotate me-1"></i>检查插件更新
                    </button>
                </div>
            </div>
            <div class="card-body p-3" id="pluginUpdateWrapper">
                <div id="pluginUpdateArea">
                    <?php if (!empty($plugin_updates)): ?>
                        <div class="zap-soft-notice zap-soft-primary py-2 mb-3">
                            <i class="fa-solid fa-bell me-1" style="color:#0d6efd;"></i>发现 <strong><?php echo $pluginCount; ?></strong> 个插件有可用更新
                        </div>
                        <?php foreach ($plugin_updates as $pu): ?>
                            <div class="plugin-row d-flex align-items-center flex-wrap gap-3 p-3 mb-2" data-plugin-row="<?php echo e($pu['name']); ?>">
                                <div class="plugin-avatar"><i class="fa-solid fa-puzzle-piece fa-lg"></i></div>
                                <div class="flex-grow-1 min-w-0">
                                    <strong class="d-block text-truncate mb-1" title="<?php echo e($pu['title']); ?>"><?php echo e($pu['title']); ?></strong>
                                    <div class="d-flex align-items-center flex-wrap gap-1 small">
                                        <code class="version-chip"><?php echo e($pu['current_version']); ?></code>
                                        <i class="fa-solid fa-arrow-right-long mx-1" style="color:var(--bs-secondary-color);"></i>
                                        <code class="version-chip version-chip-new"><?php echo e($pu['latest_version']); ?></code>
                                    </div>
                                </div>
                                <div class="flex-shrink-0 ms-auto plugin-action">
                                    <?php if ($canUpdatePlugins): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill plugin-update-btn"
                                                data-name="<?php echo e($pu['name']); ?>"
                                                data-url="<?php echo e($pu['download_url']); ?>"
                                                data-version="<?php echo e($pu['latest_version']); ?>">
                                            <i class="fa-solid fa-download me-1"></i>更新
                                        </button>
                                    <?php else: ?>
                                        <span class="small" style="color:var(--bs-secondary-color);"><i class="fa-solid fa-lock me-1"></i>需插件编辑权限</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4" style="color:var(--bs-secondary-color);">
                            <i class="fa-solid fa-cube fa-2x mb-2 d-block opacity-50"></i>
                            <p class="mb-0 small">点击「检查插件更新」查看可用的插件更新</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card update-card mb-3">
            <div class="update-card-head">
                <span class="card-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                <h3 class="update-card-title">更新历史</h3>
                <span class="count-pill ms-auto"><?php echo is_array($update_history) ? count($update_history) : 0; ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($update_history)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle update-table mb-0">
                            <thead>
                            <tr>
                                <th class="ps-3">目标</th>
                                <th>版本变更</th>
                                <th>状态</th>
                                <th class="pe-3">时间</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($update_history as $h):
                                $rawStatus = (string)($h['status'] ?? '');
                                $isOk = in_array($rawStatus, ['success', '成功'], true);
                                $isFail = in_array($rawStatus, ['failed', 'fail', 'error', '失败'], true);
                                $statusLabel = $isOk ? '成功' : ($isFail ? '失败' : ($rawStatus !== '' ? $rawStatus : '—'));
                                $statusClass = $isOk ? 'soft-pill-success' : ($isFail ? 'soft-pill-danger' : 'soft-pill-secondary');
                                $target = (string)($h['target'] ?? '');
                            ?>
                                <tr>
                                    <td class="ps-3">
                                        <?php if ($target === 'core'): ?>
                                            <span class="soft-pill soft-pill-primary">核心</span>
                                        <?php else: ?>
                                            <span class="soft-pill soft-pill-secondary" title="<?php echo e($target); ?>"><?php echo e(preg_replace('/^plugin:/', '', $target)); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center flex-wrap gap-1">
                                            <code style="color:var(--bs-secondary-color);"><?php echo e($h['from_version']); ?></code>
                                            <i class="fa-solid fa-arrow-right-long" style="color:var(--bs-secondary-color);font-size:.7rem;"></i>
                                            <code style="color:#0d6efd;"><?php echo e($h['to_version']); ?></code>
                                        </div>
                                    </td>
                                    <td><span class="soft-pill <?php echo $statusClass; ?>"><span class="status-dot"></span><?php echo e($statusLabel); ?></span></td>
                                    <td class="pe-3 text-nowrap" style="color:var(--bs-secondary-color);"><?php echo date('m-d H:i', (int)$h['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5" style="color:var(--bs-secondary-color);">
                        <i class="fa-solid fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                        <p class="small mb-0">暂无更新记录</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card update-card mb-3">
            <div class="update-card-head sys-info-collapse-btn" data-bs-toggle="collapse" data-bs-target="#sysInfoCollapse" role="button" aria-expanded="false" aria-controls="sysInfoCollapse">
                <span class="card-icon"><i class="fa-solid fa-circle-info"></i></span>
                <h3 class="update-card-title">系统环境</h3>
                <i class="fa-solid fa-chevron-down ms-auto sys-chevron" style="color:var(--bs-secondary-color);"></i>
            </div>
            <div id="sysInfoCollapse" class="collapse">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm sys-info-table small mb-0">
                            <tbody>
                            <?php foreach ((array)$system_info as $key => $value): ?>
                                <tr>
                                    <td class="fw-semibold ps-3" style="width:38%;color:var(--bs-secondary-color);"><?php echo e($key); ?></td>
                                    <td class="pe-3 text-break">
                                        <?php echo is_array($value) ? e(implode(', ', array_keys(array_filter($value)))) : e((string)$value); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="updateConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fw-semibold fs-6"><i class="fa-solid fa-cloud-arrow-down text-primary me-2"></i>确认系统更新</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pt-2 pb-3">
                <div class="zap-soft-notice zap-soft-warning py-3 mb-3">
                    <div class="fw-semibold mb-2"><i class="fa-solid fa-circle-exclamation me-1"></i>更新前请确认</div>
                    <ul class="mb-0 ps-3 small" style="line-height:1.9;">
                        <li>更新包将自动下载并解压覆盖现有文件</li>
                        <li>更新期间网站将短暂不可访问</li>
                        <li>建议提前备份数据库与文件，并在非高峰时段更新</li>
                    </ul>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="small fw-semibold" style="color:var(--bs-secondary-color);">目标版本</span>
                    <span id="confirmVersion" class="version-chip version-chip-new">v<?php echo e($update_info['latest_version'] ?? ''); ?></span>
                </div>
                <div id="updateProgress" class="d-none pt-2">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <span id="updateStatusText" class="small" style="color:var(--bs-secondary-color);">正在准备更新...</span>
                    </div>
                    <div class="progress rounded-pill" style="height:7px;background:var(--bs-tertiary-bg);">
                        <div id="updateProgressBar" class="progress-bar progress-bar-striped progress-bar-animated"
                             style="width:0%;background-color:#0d6efd;"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-1 pb-4 px-4">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-sm btn-primary" id="confirmUpdateBtn"
                        data-download-url="<?php echo e($update_info['download_url'] ?? ''); ?>"
                        data-version="<?php echo e($update_info['latest_version'] ?? ''); ?>" <?php echo $canUpdate ? '' : 'disabled'; ?>>确认更新</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="pluginUpdateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sm">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fw-semibold fs-6"><i class="fa-solid fa-puzzle-piece text-primary me-2"></i>插件更新</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pt-2 pb-3">
                <p class="small mb-0">确定要更新插件 <strong id="pluginUpdateName"></strong> 到版本 <strong id="pluginUpdateVersion" style="color:#0d6efd;"></strong> 吗？</p>
            </div>
            <div class="modal-footer border-top-0 pt-1 pb-4 px-4 justify-content-end">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-sm btn-outline-primary" id="confirmPluginUpdateBtn" <?php echo $canUpdatePlugins ? '' : 'disabled'; ?>>确定更新</button>
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    'use strict';

    var urls = <?php echo json_encode([
        'checkCore' => Url::action('Update@ajaxCheckCore'),
        'checkPlugins' => Url::action('Update@ajaxCheckPlugins'),
        'doUpdate' => Url::action('Update@doUpdate'),
        'manualUpdate' => Url::action('Update@manualUpdate'),
        'pluginUpdate' => Url::action('Plugin@update'),
    ], $jsonFlags); ?>;
    var coreDefaults = <?php echo json_encode([
        'download_url' => $update_info['download_url'] ?? '',
        'version' => $update_info['latest_version'] ?? '',
    ], $jsonFlags); ?>;
    var perms = <?php echo json_encode(['update' => $canUpdate, 'plugins' => $canUpdatePlugins], $jsonFlags); ?>;

    var pendingPlugin = null;
    var progressTimer = null;

    function esc(value) {
        var map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) { return map[ch]; });
    }

    function toast(msg, bgColor) {
        ZapToast.alert(msg, {bgColor: bgColor, position: Toast_Pos_Center});
    }

    function resetCoreProgress() {
        if (progressTimer) {
            clearInterval(progressTimer);
            progressTimer = null;
        }
        $('#updateProgress').addClass('d-none');
        $('#updateProgressBar').css('width', '0%').addClass('progress-bar-striped progress-bar-animated');
        $('#updateStatusText').text('正在准备更新...').css('color', 'var(--bs-secondary-color)');
        $('#confirmUpdateBtn').prop('disabled', false);
    }

    function showUpdateConfirm($trigger) {
        if (!perms.update) {
            return;
        }
        resetCoreProgress();
        var url = $trigger && $trigger.length ? ($trigger.attr('data-download-url') || '') : '';
        var version = $trigger && $trigger.length ? ($trigger.attr('data-version') || '') : '';
        var btn = document.getElementById('confirmUpdateBtn');
        btn.dataset.downloadUrl = url || coreDefaults.download_url || '';
        btn.dataset.version = version || coreDefaults.version || '';
        $('#confirmVersion').text('v' + (btn.dataset.version || ''));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('updateConfirmModal')).show();
    }

    function checkUpdate($btn) {
        if ($btn && $btn.prop('disabled')) {
            return;
        }
        var $buttons = $('.js-check-update');
        $buttons.prop('disabled', true);
        var load = Zap.loading('正在检查核心更新...');

        $.ajax({
            url: urls.checkCore,
            method: 'GET',
            dataType: 'json'
        }).done(function (res) {
            if (res && res.code === 0 && res.data && res.data.has_update) {
                toast('发现新版本 v' + res.data.latest_version + '，页面即将刷新', bgWarning);
                setTimeout(function () { Zap.reload(); }, 1500);
            } else if (res && res.code === 0) {
                toast('当前已是最新版本', bgSuccess);
            } else {
                toast((res && res.msg) || '检查更新失败，请稍后重试', bgWarning);
            }
        }).fail(function () {
            toast('检查更新网络异常，请稍后重试', bgDanger);
        }).always(function () {
            load.dispose();
            $buttons.prop('disabled', false);
        });
    }

    function doSystemUpdate() {
        if (!perms.update) {
            return;
        }
        var btn = document.getElementById('confirmUpdateBtn');
        if (!btn || btn.disabled) {
            return;
        }
        var $btn = $(btn);
        var progressDiv = $('#updateProgress');
        var progressBar = $('#updateProgressBar');
        var statusText = $('#updateStatusText');

        if (progressTimer) {
            clearInterval(progressTimer);
        }
        $btn.prop('disabled', true);
        progressDiv.removeClass('d-none');
        progressBar.css('width', '0%').addClass('progress-bar-striped progress-bar-animated');

        var progress = 0;
        var messages = ['正在准备更新...', '正在下载更新包...', '正在解压文件...', '正在安装更新...', '更新即将完成...'];
        var msgIdx = 0;
        statusText.text(messages[0]).css('color', 'var(--bs-secondary-color)');

        progressTimer = setInterval(function () {
            progress = Math.min(85, progress + Math.random() * 12);
            progressBar.css('width', progress + '%');
            if (progress > (msgIdx + 1) * 18 && msgIdx < messages.length - 1) {
                msgIdx++;
                statusText.text(messages[msgIdx]);
            }
        }, 800);

        function restoreOnError(message, isNetwork) {
            if (progressTimer) {
                clearInterval(progressTimer);
                progressTimer = null;
            }
            statusText.text(message).css('color', 'var(--bs-danger)');
            toast(isNetwork ? '网络请求失败，请检查网络连接' : message, bgDanger);
            setTimeout(function () {
                resetCoreProgress();
            }, 600);
        }

        $.ajax({
            url: urls.doUpdate,
            method: 'POST',
            dataType: 'json',
            data: {
                download_url: btn.dataset.downloadUrl || '',
                version: btn.dataset.version || ''
            }
        }).done(function (res) {
            if (res && res.code === 0) {
                if (progressTimer) {
                    clearInterval(progressTimer);
                    progressTimer = null;
                }
                progressBar.css('width', '100%').removeClass('progress-bar-animated');
                statusText.text('更新成功！').css('color', 'var(--bs-success)');
                toast(res.msg || '系统更新成功，页面即将刷新', bgSuccess);
                setTimeout(function () {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('updateConfirmModal')).hide();
                    window.location.reload();
                }, 1800);
            } else {
                restoreOnError((res && res.msg) || '更新失败，请查看日志', false);
            }
        }).fail(function () {
            restoreOnError('请求失败', true);
        });
    }

    function manualUpdate() {
        if (!perms.update) {
            return;
        }
        var fileInput = document.getElementById('updateZip');
        var $btn = $('#manualUpdateBtn');
        if (!fileInput || !fileInput.files.length) {
            toast('请选择 ZIP 更新包', bgWarning);
            return;
        }

        var load = Zap.loading('正在上传并安装更新，请稍后...');
        $btn.prop('disabled', true);

        $.ajax({
            url: urls.manualUpdate,
            method: 'POST',
            data: new FormData(document.getElementById('manualUpdateForm')),
            dataType: 'json',
            processData: false,
            contentType: false
        }).done(function (res) {
            if (res && res.code === 0) {
                toast('更新成功！页面即将刷新', bgSuccess);
                setTimeout(function () { window.location.reload(); }, 2000);
            } else {
                toast((res && res.msg) || '更新失败', bgDanger);
            }
        }).fail(function () {
            toast('上传失败，网络异常', bgDanger);
        }).always(function () {
            load.dispose();
            $btn.prop('disabled', false);
        });
    }

    function pluginRowHtml(item) {
        var name = item.name || '';
        var actionHtml = '';
        if (perms.plugins) {
            actionHtml = '<button type="button" class="btn btn-sm btn-outline-primary rounded-pill plugin-update-btn"' +
                ' data-name="' + esc(name) + '" data-url="' + esc(item.download_url || '') + '"' +
                ' data-version="' + esc(item.latest_version || '') + '">' +
                '<i class="fa-solid fa-download me-1"></i>更新</button>';
        } else {
            actionHtml = '<span class="small" style="color:var(--bs-secondary-color);"><i class="fa-solid fa-lock me-1"></i>需插件编辑权限</span>';
        }
        return '<div class="plugin-row d-flex align-items-center flex-wrap gap-3 p-3 mb-2" data-plugin-row="' + esc(name) + '">' +
            '<div class="plugin-avatar"><i class="fa-solid fa-puzzle-piece fa-lg"></i></div>' +
            '<div class="flex-grow-1 min-w-0">' +
            '<strong class="d-block text-truncate mb-1" title="' + esc(item.title || name) + '">' + esc(item.title || name) + '</strong>' +
            '<div class="d-flex align-items-center flex-wrap gap-1 small">' +
            '<code class="version-chip">' + esc(item.current_version) + '</code>' +
            '<i class="fa-solid fa-arrow-right-long mx-1" style="color:var(--bs-secondary-color);"></i>' +
            '<code class="version-chip version-chip-new">' + esc(item.latest_version) + '</code>' +
            '</div></div><div class="flex-shrink-0 ms-auto plugin-action">' + actionHtml + '</div></div>';
    }

    function checkPluginUpdates() {
        var $btn = $('#checkPluginUpdatesBtn');
        if ($btn.prop('disabled')) {
            return;
        }
        $btn.prop('disabled', true);
        var load = Zap.loading('正在检查插件更新...');

        $.ajax({
            url: urls.checkPlugins,
            method: 'GET',
            dataType: 'json'
        }).done(function (res) {
            var list = res && Array.isArray(res.data) ? res.data : [];
            $('#pluginUpdateArea .plugin-check-warning').remove();
            if (res && res.code === 0) {
                $('#pluginUpdateCount').text(list.length);
            }
            if (res && res.code === 0 && list.length > 0) {
                var html = '<div class="zap-soft-notice zap-soft-primary py-2 mb-3">' +
                    '<i class="fa-solid fa-bell me-1" style="color:#0d6efd;"></i>发现 <strong>' + list.length + '</strong> 个插件有可用更新</div>';
                list.forEach(function (item) { html += pluginRowHtml(item); });
                $('#pluginUpdateArea').html(html);
            } else if (res && res.code === 0) {
                $('#pluginUpdateArea').html('<div class="text-center py-4" style="color:var(--bs-secondary-color);">' +
                    '<i class="fa-solid fa-circle-check fa-2x mb-2 d-block" style="color:#0d6efd;"></i>' +
                    '<p class="mb-0 small">未发现可用的插件更新</p></div>');
            } else {
                $('#pluginUpdateArea').prepend('<div class="plugin-check-warning zap-soft-notice zap-soft-warning py-2 mb-3"><i class="fa-solid fa-circle-exclamation me-1"></i>' + esc((res && res.msg) || '检查插件更新失败，请稍后重试') + '</div>');
                toast('检查插件更新失败', bgWarning);
            }
        }).fail(function () {
            toast('检查插件更新网络异常，请稍后重试', bgDanger);
        }).always(function () {
            load.dispose();
            $btn.prop('disabled', false);
        });
    }

    function openPluginUpdate(el) {
        if (!perms.plugins) {
            toast('当前账号无插件编辑权限', bgWarning);
            return;
        }
        var name = el.getAttribute('data-name') || '';
        pendingPlugin = {
            name: name,
            downloadUrl: el.getAttribute('data-url') || '',
            version: el.getAttribute('data-version') || '',
            row: $(el).closest('.plugin-row')
        };
        $('#pluginUpdateName').text(name);
        $('#pluginUpdateVersion').text('v' + pendingPlugin.version);
        $('#confirmPluginUpdateBtn').prop('disabled', false).text('确定更新');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('pluginUpdateModal')).show();
    }

    function executePluginUpdate() {
        if (!perms.plugins || !pendingPlugin) {
            return;
        }
        var current = pendingPlugin;
        var $btn = $('#confirmPluginUpdateBtn');
        if ($btn.prop('disabled')) {
            return;
        }
        $btn.prop('disabled', true).text('更新中...');

        $.ajax({
            url: urls.pluginUpdate,
            method: 'POST',
            dataType: 'json',
            data: {
                name: current.name,
                download_url: current.downloadUrl,
                version: current.version
            }
        }).done(function (res) {
            if (res && res.code === 0) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('pluginUpdateModal')).hide();
                toast('插件「' + current.name + '」更新成功！', bgSuccess);
                if (current.row && current.row.length) {
                    current.row.find('.plugin-action').html('<span class="soft-pill soft-pill-success"><i class="fa-solid fa-circle-check me-1"></i>已更新</span>');
                }
                var $count = $('#pluginUpdateCount');
                $count.text(Math.max(0, parseInt($count.text(), 10) - 1 || 0));
                pendingPlugin = null;
                setTimeout(function () { Zap.reload(); }, 1500);
            } else {
                toast((res && res.msg) || '插件更新失败', bgDanger);
            }
        }).fail(function () {
            toast('插件更新网络异常，请稍后重试', bgDanger);
        }).always(function () {
            $btn.prop('disabled', false).text('确定更新');
        });
    }

    $(document).off('.updatePage')
        .on('click.updatePage', '.js-open-update', function (e) {
            e.preventDefault();
            showUpdateConfirm($(this));
        })
        .on('click.updatePage', '.js-check-update', function (e) {
            e.preventDefault();
            checkUpdate($(this));
        })
        .on('click.updatePage', '#manualUpdateBtn', function (e) {
            e.preventDefault();
            manualUpdate();
        })
        .on('submit.updatePage', '#manualUpdateForm', function (e) {
            e.preventDefault();
            manualUpdate();
        })
        .on('click.updatePage', '#checkPluginUpdatesBtn', function (e) {
            e.preventDefault();
            checkPluginUpdates();
        })
        .on('click.updatePage', '#confirmUpdateBtn', function (e) {
            e.preventDefault();
            doSystemUpdate();
        })
        .on('click.updatePage', '.plugin-update-btn', function (e) {
            e.preventDefault();
            openPluginUpdate(this);
        })
        .on('click.updatePage', '#confirmPluginUpdateBtn', function (e) {
            e.preventDefault();
            executePluginUpdate();
        });
})(jQuery);
</script>
