<?php
/*
 * 插件市场
 * 支持搜索、分页浏览、安装与详情查看
 */
IS_AJAX !== true && $this->layout('layouts/common');

use zap\facades\Url;

$canEdit = $can_edit ?? false;
$initialTotal = is_array($result) ? (int) ($result['total'] ?? 0) : 0;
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

.pmkt-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); }
.pmkt-head { padding: .95rem 1.15rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; }
.pmkt-icon { width: 32px; height: 32px; border-radius: .55rem; display: inline-flex; align-items: center; justify-content: center; font-size: .86rem; color: #0d6efd; background: rgba(13,110,253,.1); }
.pmkt-search { width: 280px; }
.pmkt-search .input-group-text { background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color); border-top-left-radius: 999px; border-bottom-left-radius: 999px; border-right: 0; padding-left: .85rem; font-size: .78rem; }
.pmkt-search .form-control { background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-body-color); border-left: 0; border-right: 0; font-size: .81rem; border-radius: 0 !important; }
.pmkt-search .btn { border-top-right-radius: 999px !important; border-bottom-right-radius: 999px !important; border-left: 0; margin-right: -1px; font-size: .78rem; }
.pmkt-search .form-control:focus { box-shadow: none; }
.pmkt-search:focus-within .input-group-text, .pmkt-search:focus-within .form-control, .pmkt-search:focus-within .btn { border-color: #86b7fe; }

.pmkt-stat.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 8px rgba(15,23,42,.03); background: var(--bs-body-bg); }
.pmkt-stat-ico { width: 38px; height: 38px; border-radius: .65rem; display: inline-flex; align-items: center; justify-content: center; font-size: .95rem; flex-shrink: 0; }
.pmkt-stat-label { font-size: .75rem; color: var(--bs-secondary-color); }
.pmkt-stat-val { font-size: 1.05rem; font-weight: 600; color: var(--bs-emphasis-color); }

.pmp-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .9rem; background: var(--bs-body-bg); box-shadow: 0 2px 8px rgba(15,23,42,.03); transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease; }
.pmp-card.card:hover { transform: translateY(-2px); border-color: rgba(13,110,253,.3) !important; box-shadow: 0 8px 22px rgba(15,23,42,.06); }
.pmp-card.card.is-installed { border-color: rgba(25,135,84,.28) !important; }
.pmp-avatar { width: 42px; height: 42px; border-radius: .7rem; display: inline-flex; align-items: center; justify-content: center; background: rgba(13,110,253,.1); color: #0d6efd; font-weight: 700; font-size: .98rem; flex-shrink: 0; }
.pmp-desc { font-size: .79rem; color: var(--bs-secondary-color); line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; min-height: 3.5em; }
.pmp-meta { font-size: .73rem; color: var(--bs-secondary-color); display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .75rem; }
.pmp-cat { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); padding: .12rem .48rem; border-radius: 999px; font-size: .7rem; }

#pmktEmptyState, #pmktErrorState, #loadingState { background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .85rem; }
#detailModal .modal-content, #installModal .modal-content { border: 0; border-radius: 1rem; }
#detailModal .pmp-d-avatar { width: 60px; height: 60px; border-radius: 1rem; font-size: 1.4rem; margin: 0 auto; display: flex; align-items: center; justify-content: center; background: rgba(13,110,253,.1); color: #0d6efd; font-weight: 700; }
.pagination .page-link { border-radius: 50rem !important; border: 0; margin: 0 2px; font-size: .8rem; min-width: 31px; text-align: center; }
.py-2-5 { padding-top: .65rem !important; padding-bottom: .65rem !important; }
.min-width-0 { min-width: 0; }
</style>

<div class="pmkt-card card mb-3">
    <div class="pmkt-head">
        <div class="d-flex align-items-center gap-2 fw-semibold" style="font-size:.96rem;">
            <span class="pmkt-icon"><i class="fa fa-store"></i></span>市场扩展
            <span class="badge rounded-pill" style="background:rgba(13,110,253,.09);color:#0d6efd;font-size:.72rem;" id="totalCount"><?php echo (int)$initialTotal; ?></span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form class="pmkt-search input-group input-group-sm" onsubmit="searchPlugins(event)" style="width:270px;max-width:100%;">
                <span class="input-group-text"><i class="fa fa-magnifying-glass"></i></span>
                <input id="searchInput" class="form-control" type="search" placeholder="搜索插件名称或描述…"
                       value="<?php echo e($search); ?>">
                <button class="btn btn-primary" type="submit">搜索</button>
            </form>
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle" id="clearSearchBtn" onclick="clearSearch()" title="清空并刷新" style="width:31px;height:31px;padding:0;<?php echo $search === '' ? 'display:none;' : ''; ?>">
                <i class="fa fa-rotate-right"></i>
            </button>
            <a href="<?php echo Url::action('Plugin@index'); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa fa-arrow-left me-1"></i>返回插件列表
            </a>
        </div>
    </div>
</div>

<!-- 市场统计 -->
<div class="row g-3 mb-3">
    <div class="col-4">
        <div class="pmkt-stat card h-100">
            <div class="card-body py-2-5 px-3 d-flex align-items-center gap-3">
                <span class="pmkt-stat-ico" style="background:rgba(13,110,253,.1);color:#0d6efd;"><i class="fa fa-cubes"></i></span>
                <div class="min-width-0">
                    <div class="pmkt-stat-label text-truncate">市场插件</div>
                    <div class="pmkt-stat-val" id="totalCountText"><?php echo $initialTotal ?: '—'; ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="pmkt-stat card h-100">
            <div class="card-body py-2-5 px-3 d-flex align-items-center gap-3">
                <span class="pmkt-stat-ico" style="background:rgba(25,135,84,.1);color:#198754;"><i class="fa fa-circle-check"></i></span>
                <div class="min-width-0">
                    <div class="pmkt-stat-label text-truncate">已安装</div>
                    <div class="pmkt-stat-val" id="installedCount"><?php echo count($installed ?: []); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="pmkt-stat card h-100">
            <div class="card-body py-2-5 px-3 d-flex align-items-center gap-3">
                <span class="pmkt-stat-ico" style="background:rgba(111,66,193,.1);color:#6f42c1;"><i class="fa fa-layer-group"></i></span>
                <div class="min-width-0">
                    <div class="pmkt-stat-label text-truncate">当前页码</div>
                    <div class="pmkt-stat-val" id="currentPageLabel">第 <?php echo max(1, (int) $page); ?> 页</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 加载/错误/空状态 -->
<div id="loadingState" class="text-center py-5 d-none">
    <div class="spinner-border text-primary mb-3" role="status" style="width:2.4rem;height:2.4rem;">
        <span class="visually-hidden">加载中...</span>
    </div>
    <p class="text-muted small mb-0">正在从市场获取插件列表…</p>
</div>

<div id="pmktErrorState" class="text-center py-5 d-none">
    <div class="mx-auto mb-3" style="width:58px;height:58px;border-radius:50%;background:rgba(220,53,69,.08);color:#dc3545;display:flex;align-items:center;justify-content:center;font-size:1.35rem;"><i class="fa fa-plug-circle-xmark"></i></div>
    <h6 class="fw-semibold text-body mb-1">暂时无法连接到插件市场</h6>
    <p class="text-muted small mb-3">请检查市场接口地址配置、网络连接或稍后重试</p>
    <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" onclick="loadPlugins()">
        <i class="fa fa-refresh me-1"></i>重新加载
    </button>
</div>

<div id="pmktEmptyState" class="text-center py-5 d-none">
    <div class="mx-auto mb-3" style="width:58px;height:58px;border-radius:50%;background:rgba(13,110,253,.08);color:#0d6efd;display:flex;align-items:center;justify-content:center;font-size:1.35rem;"><i class="fa fa-box-open"></i></div>
    <h6 class="fw-semibold text-body mb-2" id="pmktEmptyTitle">暂无可用的插件</h6>
    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 mt-1 d-none" id="pmktClearFilterBtn" onclick="clearSearch()">
        <i class="fa fa-times me-1"></i>清除搜索条件
    </button>
</div>

<!-- 插件列表 -->
<div class="row g-3" id="pluginList"></div>

<!-- 分页 -->
<div id="pagination" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 px-1 d-none">
    <small class="text-muted" id="pmktPageInfo"></small>
    <nav>
        <ul class="pagination pagination-sm mb-0" id="pageButtons"></ul>
    </nav>
</div>

<!-- 插件详情 Modal -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fs-6 fw-semibold"><i class="fa fa-circle-info me-2 text-primary"></i>插件详情</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3" id="detailContent"></div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-2" id="detailFooter"></div>
        </div>
    </div>
</div>

<!-- 安装确认 Modal -->
<div class="modal fade" id="installModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fs-6 fw-semibold"><i class="fa fa-cloud-arrow-down me-2 text-primary"></i>安装插件</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3">
                <div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-body-tertiary mb-3">
                    <span class="pmp-avatar"><i class="fa fa-puzzle-piece"></i></span>
                    <div class="min-width-0">
                        <div class="fw-semibold text-truncate" id="installPluginTitle">—</div>
                        <code class="small text-muted" id="installPluginPackage">—</code>
                    </div>
                </div>
                <div class="alert alert-info small py-2 mb-0" style="font-size:.78rem;">
                    <i class="fa fa-circle-info me-1"></i>安装过程中将从市场下载插件包并自动解压到 mods 目录，安装完成后可在插件列表启用。
                </div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-3">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" id="confirmInstall">
                    <i class="fa fa-cloud-arrow-down me-1"></i>确认安装
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    let currentPage = <?php echo max(1, (int) $page ?: 1); ?>;
    let currentSearch = <?php echo json_encode((string) $search, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const installedPackages = <?php echo json_encode($installed ?? []); ?>;
    const canInstall = <?php echo $canEdit ? 'true' : 'false'; ?>;
    let allPlugins = [];
    let installPkg = null;
    let installTitle = null;

    function escapeHtml(text) {
        return String(text == null ? '' : text).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c];
        });
    }

    function detailModalInstance() {
        return bootstrap.Modal.getOrCreateInstance(document.getElementById('detailModal'));
    }

    window.installPlugin = function (packageName, title) {
        if (!canInstall || !packageName) { return; }
        installPkg = packageName;
        installTitle = title || packageName;
        document.getElementById('installPluginTitle').textContent = installTitle;
        document.getElementById('installPluginPackage').textContent = '包名：' + packageName;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('installModal')).show();
    };

    document.getElementById('confirmInstall').addEventListener('click', function () {
        const btn = this;
        if (!installPkg) { return; }
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>安装中…';

        $.ajax({
            url: <?php echo json_encode(Url::action('Plugin@install')); ?>,
            method: 'POST',
            dataType: 'json',
            data: { package: installPkg },
            success: function (data) {
                bootstrap.Modal.getInstance(document.getElementById('installModal'))?.hide();
                detailModalInstance().hide();
                if (Number(data.code) === 0) {
                    if (installedPackages.indexOf(installPkg) === -1) { installedPackages.push(installPkg); }
                    ZapToast.alert('安装成功：' + installTitle, { bgColor: bgSuccess });
                    document.getElementById('installedCount').textContent = installedPackages.length;
                    loadPlugins(true);
                } else {
                    ZapToast.alert(data.msg || '安装失败', { bgColor: bgDanger });
                }
            },
            error: function () {
                bootstrap.Modal.getInstance(document.getElementById('installModal'))?.hide();
                ZapToast.alert('网络请求失败', { bgColor: bgDanger });
            },
            complete: function () {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-cloud-arrow-down me-1"></i>确认安装';
            }
        });
    });

    window.searchPlugins = function (e) {
        e.preventDefault();
        currentSearch = document.getElementById('searchInput').value.trim();
        currentPage = 1;
        loadPlugins();
    };

    window.clearSearch = function () {
        document.getElementById('searchInput').value = '';
        currentSearch = '';
        currentPage = 1;
        loadPlugins();
    };

    window.loadPlugins = function (keepScroll) {
        showState('loading');
        $.ajax({
            url: <?php echo json_encode(Url::action('Plugin@ajaxMarketList')); ?>,
            method: 'GET',
            dataType: 'json',
            timeout: 20000,
            data: { page: currentPage, search: currentSearch }
        }).done(function (data) {
            if (Number(data.code) !== 0 || !data.data) {
                showState('error');
                return;
            }
            const plugins = data.data.plugins || [];
            if (plugins.length === 0) {
                allPlugins = [];
                showState('empty');
            } else {
                allPlugins = plugins;
                renderPlugins(plugins, data.data);
                hideAllStates();
            }
            if (!keepScroll) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }).fail(function () {
            showState('error');
        });
    };

    function renderPlugins(plugins, info) {
        let html = '';
        plugins.forEach(function (p) {
            const pkgName = String(p.package_name || '');
            const isInstalled = installedPackages.indexOf(pkgName) !== -1;
            const title = p.title || p.name || pkgName;
            const iconLetter = title.charAt(0).toUpperCase();
            const desc = String(p.description || '暂无描述');
            const shortDesc = desc.length > 110 ? desc.substring(0, 110) + '…' : desc;

            html += '<div class="col-xl-3 col-lg-4 col-md-6">'
                + '<div class="pmp-card card h-100 ' + (isInstalled ? 'is-installed' : '') + '">'
                + '<div class="card-body d-flex flex-column p-3">'
                + '<div class="d-flex align-items-start gap-2 mb-2">'
                + '<span class="pmp-avatar">' + escapeHtml(iconLetter) + '</span>'
                + '<div class="flex-grow-1 min-width-0">'
                + '<h6 class="mb-1 text-truncate fw-semibold" style="font-size:.88rem;" title="' + escapeHtml(title) + '">' + escapeHtml(title) + '</h6>'
                + '<div class="d-flex align-items-center gap-1 flex-wrap">'
                + '<span class="pmp-cat font-monospace">v' + escapeHtml(p.version || '—') + '</span>'
                + (isInstalled ? '<span class="badge rounded-pill" style="background:rgba(25,135,84,.12);color:#198754;font-size:.68rem;">已安装</span>' : '')
                + '</div></div></div>'
                + '<p class="pmp-desc mb-3" title="' + escapeHtml(desc) + '">' + escapeHtml(shortDesc) + '</p>'
                + '<div class="pmp-meta mb-1 mt-auto">'
                + (p.author ? '<span><i class="fa fa-user me-1"></i>' + escapeHtml(p.author) + '</span>' : '')
                + (p.downloads ? '<span><i class="fa fa-download me-1"></i>' + escapeHtml(p.downloads) + '</span>' : '')
                + (p.category ? '<span class="pmp-cat">' + escapeHtml(p.category) + '</span>' : '')
                + '</div></div>'
                + '<div class="card-footer bg-transparent border-top px-3 py-2-5" style="border-radius:0 0 .9rem .9rem;">'
                + '<div class="d-flex gap-2">'
                + '<button type="button" class="btn btn-outline-secondary btn-sm rounded-pill flex-fill pmp-detail-btn" data-pkg="' + escapeHtml(pkgName) + '" style="font-size:.78rem;"><i class="fa fa-circle-info me-1"></i>详情</button>';

            if (isInstalled) {
                html += '<button type="button" class="btn btn-outline-success btn-sm rounded-pill flex-fill" disabled style="font-size:.78rem;opacity:.85;"><i class="fa fa-check me-1"></i>已安装</button>';
            } else if (canInstall) {
                html += '<button type="button" class="btn btn-primary btn-sm rounded-pill flex-fill pmp-install-btn" data-pkg="' + escapeHtml(pkgName) + '" data-title="' + escapeHtml(title) + '" style="font-size:.78rem;"><i class="fa fa-cloud-arrow-down me-1"></i>安装</button>';
            }
            html += '</div></div></div></div>';
        });

        document.getElementById('pluginList').innerHTML = html;

        const total = parseInt(info.total || plugins.length, 10) || 0;
        const totalPages = parseInt(info.total_pages || 1, 10) || 1;
        document.getElementById('totalCount').textContent = total;
        document.getElementById('totalCountText').textContent = total;
        document.getElementById('currentPageLabel').textContent = '第 ' + currentPage + ' 页';

        const pag = document.getElementById('pagination');
        if (totalPages > 1) {
            let pageHtml = '';
            const start = Math.max(1, currentPage - 2);
            const end = Math.min(totalPages, currentPage + 2);

            if (currentPage > 1) {
                pageHtml += '<li class="page-item"><a class="page-link pmp-page-link" href="javascript:;" data-page="' + (currentPage - 1) + '"><i class="fa fa-chevron-left"></i></a></li>';
            }
            if (start > 1) {
                pageHtml += '<li class="page-item"><a class="page-link pmp-page-link" href="javascript:;" data-page="1">1</a></li>';
                if (start > 2) pageHtml += '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            for (let i = start; i <= end; i++) {
                pageHtml += '<li class="page-item ' + (i === currentPage ? 'active' : '') + '"><a class="page-link pmp-page-link" href="javascript:;" data-page="' + i + '">' + i + '</a></li>';
            }
            if (end < totalPages) {
                if (end < totalPages - 1) pageHtml += '<li class="page-item disabled"><span class="page-link">…</span></li>';
                pageHtml += '<li class="page-item"><a class="page-link pmp-page-link" href="javascript:;" data-page="' + totalPages + '">' + totalPages + '</a></li>';
            }
            if (currentPage < totalPages) {
                pageHtml += '<li class="page-item"><a class="page-link pmp-page-link" href="javascript:;" data-page="' + (currentPage + 1) + '"><i class="fa fa-chevron-right"></i></a></li>';
            }

            document.getElementById('pageButtons').innerHTML = pageHtml;
            document.getElementById('pmktPageInfo').textContent = '共 ' + total + ' 个插件，第 ' + currentPage + ' / ' + totalPages + ' 页';
            pag.classList.remove('d-none');
        } else {
            document.getElementById('pmktPageInfo').textContent = '共 ' + total + ' 个插件';
            if (total > 0) {
                pag.classList.remove('d-none');
                document.getElementById('pageButtons').innerHTML = '';
            } else {
                pag.classList.add('d-none');
            }
        }
    }

    function goPage(page) {
        currentPage = page;
        loadPlugins(true);
    }

    function showDetail(packageName) {
        detailModalInstance().show();
        const plugin = allPlugins.find(function (p) { return String(p.package_name) === String(packageName); });

        if (plugin) {
            const isInstalled = installedPackages.indexOf(packageName) !== -1;
            const homepage = String(plugin.homepage || '');
            const safeHome = /^https?:\/\//i.test(homepage) ? homepage : '';

            document.getElementById('detailContent').innerHTML = `
                <div class="text-center mb-3">
                    <span class="pmp-d-avatar">${escapeHtml((plugin.title || plugin.name || '?').charAt(0).toUpperCase())}</span>
                    <h5 class="fs-6 fw-semibold mt-3 mb-1">${escapeHtml(plugin.title || plugin.name)}</h5>
                    <code class="text-muted small">${escapeHtml(packageName)}</code>
                </div>
                <div class="row g-3 p-3 rounded-3 bg-body-tertiary mb-3 small">
                    <div class="col-sm-6"><span class="text-muted d-block mb-1">版本</span><span class="fw-medium">v${escapeHtml(plugin.version || '—')}</span></div>
                    <div class="col-sm-6"><span class="text-muted d-block mb-1">作者</span><span class="fw-medium">${escapeHtml(plugin.author || '—')}</span></div>
                    ${safeHome ? `<div class="col-12"><span class="text-muted d-block mb-1">主页</span><a href="${escapeHtml(safeHome)}" target="_blank" rel="noopener">${escapeHtml(safeHome)} <i class="fa fa-arrow-up-right-from-square ms-1 small"></i></a></div>` : ''}
                    ${plugin.downloads ? `<div class="col-sm-6"><span class="text-muted d-block mb-1">下载量</span><span>${escapeHtml(plugin.downloads)} 次</span></div>` : ''}
                    ${plugin.category ? `<div class="col-sm-6"><span class="text-muted d-block mb-1">分类</span><span>${escapeHtml(plugin.category)}</span></div>` : ''}
                </div>
                ${plugin.description ? `<div class="small"><div class="fw-semibold mb-2">功能简介</div><p class="text-muted mb-0" style="line-height:1.7;">${escapeHtml(plugin.description)}</p></div>` : ''}
            `;

            const footer = document.getElementById('detailFooter');
            if (!isInstalled && canInstall) {
                footer.innerHTML = '<button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">关闭</button>'
                    + '<button type="button" class="btn btn-primary btn-sm rounded-pill px-4 pmp-detail-install" data-pkg="' + escapeHtml(packageName) + '" data-title="' + escapeHtml(plugin.title || plugin.name) + '"><i class="fa fa-cloud-arrow-down me-1"></i>安装此插件</button>';
            } else {
                footer.innerHTML = '<span class="text-success small me-auto">' + (isInstalled ? '<i class="fa fa-circle-check me-1"></i>此插件已安装' : '') + '</span>'
                    + '<button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">关闭</button>';
            }
        } else {
            document.getElementById('detailContent').innerHTML = '<div class="text-center py-3 text-muted small">插件详情不可用</div>';
            document.getElementById('detailFooter').innerHTML = '<button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">关闭</button>';
        }
    }

    function showState(state) {
        document.getElementById('pluginList').innerHTML = '';
        document.getElementById('pagination').classList.add('d-none');
        hideAllStates();
        if (state === 'loading') document.getElementById('loadingState').classList.remove('d-none');
        if (state === 'error') document.getElementById('pmktErrorState').classList.remove('d-none');
        if (state === 'empty') {
            const hasSearch = currentSearch !== '';
            document.getElementById('pmktEmptyTitle').textContent = hasSearch ? '没有找到匹配「' + currentSearch + '」的插件' : '市场暂无可用的插件';
            document.getElementById('pmktClearFilterBtn').classList.toggle('d-none', !hasSearch);
            document.getElementById('pmktEmptyState').classList.remove('d-none');
        }
        document.getElementById('clearSearchBtn').style.display = hasActiveSearch() ? '' : 'none';
    }

    function hasActiveSearch() {
        return (document.getElementById('searchInput').value || '').trim() !== '';
    }

    function hideAllStates() {
        ['loadingState', 'pmktErrorState', 'pmktEmptyState'].forEach(function (id) {
            document.getElementById(id).classList.add('d-none');
        });
    }

    $(document).off('click.pmpDetail').on('click.pmpDetail', '.pmp-detail-btn', function () {
        showDetail(String($(this).data('pkg')));
    });
    $(document).off('click.pmpInstall').on('click.pmpInstall', '.pmp-install-btn, .pmp-detail-install', function () {
        detailModalInstance().hide();
        window.installPlugin(String($(this).data('pkg')), String($(this).data('title')));
    });
    $(document).off('click.pmpPage').on('click.pmpPage', '.pmp-page-link', function (e) {
        e.preventDefault();
        goPage(Number($(this).data('page')) || 1);
    });

    $(loadPlugins);
})();
</script>
