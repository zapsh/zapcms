<?php IS_AJAX !== true && $this->layout('layouts/common'); ?>
<?php
$typeIcons = [
    'category' => 'fa-folder-tree',
    'tag'      => 'fa-tags',
    'page'     => 'fa-file',
    'article'  => 'fa-newspaper',
    'product'  => 'fa-box',
    'faq'      => 'fa-circle-question',
];
$typeLabels = [
    'category' => '栏目',
    'tag'      => '标签',
    'page'     => '页面',
    'article'  => '文章',
    'product'  => '产品',
    'faq'      => '问答',
];
$sitemapIndexUrl = (string) ($sitemap_index_url ?? '');
$sitemapItems = is_array($sitemaps ?? null) ? $sitemaps : [];
$engines = [
    ['name' => 'Google Search Console', 'url' => 'https://search.google.com/search-console', 'badge' => 'G'],
    ['name' => 'Bing Webmaster Tools',  'url' => 'https://www.bing.com/webmasters',         'badge' => 'B'],
    ['name' => '百度站长平台',           'url' => 'https://ziyuan.baidu.com/linksubmit/index', 'badge' => '百'],
    ['name' => '360站长平台',            'url' => 'https://ziyuan.so.com/site/submit',       'badge' => '360'],
    ['name' => '搜狗站长平台',           'url' => 'https://www.sogou.com/webmasters',        'badge' => '搜'],
];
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

.sm-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); overflow: hidden; }
.sm-card .card-header { background: var(--bs-body-bg); border-bottom: 1px solid var(--bs-border-color); padding: .9rem 1.15rem; }
.sm-card .card-header::before, .sm-card .card-header::after { content: none !important; display: none !important; }
.sm-card .card-title { font-size: .95rem; font-weight: 600; color: var(--bs-emphasis-color); }
.sm-icon-box { width: 30px; height: 30px; border-radius: .55rem; display: inline-flex; align-items: center; justify-content: center; background: rgba(13,110,253,.1); color: #0d6efd; flex-shrink: 0; }
.sm-label { font-size: .85rem; font-weight: 500; color: var(--bs-body-color); }
.sitemap-url-input { width: auto; flex: 1 1 260px; min-width: 0; height: 38px; border-radius: 999px !important; background: var(--bs-body-bg); color: var(--bs-body-color); border: 1px solid var(--bs-border-color); font-family: var(--bs-font-monospace); font-size: .8rem; padding: .4rem 1.1rem; cursor: text; }
.sitemap-url-input:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13,110,253,.12); outline: 0; }
.sitemap-action-btn { display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 1rem !important; font-size: .83rem; white-space: nowrap; flex-shrink: 0; }

.sm-table-wrap { border: 1px solid var(--bs-border-color); border-radius: .75rem; overflow: hidden; }
.sm-table { margin: 0; }
.sm-table thead th { background: var(--bs-tertiary-bg) !important; color: var(--bs-secondary-color); font-size: .8rem; font-weight: 600; border-bottom: 1px solid var(--bs-border-color) !important; padding: .7rem .9rem; white-space: nowrap; }
.sm-table tbody td { background: var(--bs-body-bg); color: var(--bs-body-color); font-size: .83rem; border-bottom: 1px solid var(--bs-border-color); padding: .75rem .9rem; vertical-align: middle; }
.sm-table tbody tr:last-child td { border-bottom: 0; }
.sm-table tbody tr:hover > td { background: rgba(13,110,253,.025); }
.sm-type-icon { width: 32px; height: 32px; border-radius: .55rem; background: rgba(13,110,253,.09); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .85rem; flex-shrink: 0; }
.sm-count-pill { display: inline-block; padding: .2rem .65rem; border-radius: 999px; font-size: .76rem; font-weight: 600; background: rgba(13,110,253,.09); color: #0d6efd; white-space: nowrap; }
.sm-url-text { display: block; font-family: var(--bs-font-monospace); font-size: .76rem; color: var(--bs-secondary-color); max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sm-empty { border: 1.5px dashed var(--bs-border-color); border-radius: .85rem; background: var(--bs-tertiary-bg); }

.sm-check-list { list-style: none; margin: 0; padding: 0; }
.sm-check-list li { display: flex; align-items: flex-start; gap: .55rem; font-size: .83rem; line-height: 1.55; color: var(--bs-body-color); margin-bottom: .75rem; }
.sm-check-list li:last-child { margin-bottom: 0; }
.sm-check-list li > i { color: #0d6efd; margin-top: .22rem; flex-shrink: 0; }

.se-list { display: flex; flex-direction: column; gap: .5rem; }
.se-row { display: flex; align-items: center; gap: .7rem; padding: .55rem .75rem; border: 1px solid var(--bs-border-color); border-radius: .75rem; background: var(--bs-body-bg); text-decoration: none; color: var(--bs-body-color); font-size: .83rem; font-weight: 500; transition: border-color .18s ease, background-color .18s ease; }
.se-row:hover { border-color: rgba(13,110,253,.4); background: rgba(13,110,253,.04); color: #0d6efd; }
.se-badge { min-width: 28px; height: 28px; padding: 0 .3rem; border-radius: 50%; background: rgba(13,110,253,.1); color: #0d6efd; font-size: .72rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.se-row .se-ext { margin-left: auto; font-size: .72rem; color: var(--bs-secondary-color); }
</style>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card sm-card mb-3">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="sm-icon-box"><i class="fa-solid fa-sitemap"></i></span>
                <h3 class="card-title mb-0">XML Sitemap 索引</h3>
            </div>
            <div class="card-body">
                <p class="small mb-3" style="color:var(--bs-secondary-color);">
                    Sitemap 帮助搜索引擎发现和抓取网站内容。系统自动根据已发布的内容生成 XML 站点地图。
                </p>
                <label for="sitemapIndexUrl" class="form-label sm-label">Sitemap 索引地址</label>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <input type="text" id="sitemapIndexUrl" class="form-control sitemap-url-input" readonly
                           title="<?php echo htmlspecialchars($sitemapIndexUrl, ENT_QUOTES); ?>（点击选中）"
                           value="<?php echo htmlspecialchars($sitemapIndexUrl, ENT_QUOTES); ?>">
                    <button type="button" id="btnCopySitemap" class="btn btn-primary rounded-pill sitemap-action-btn">
                        <i class="fa-solid fa-copy me-1"></i>复制地址
                    </button>
                    <a href="<?php echo htmlspecialchars($sitemapIndexUrl, ENT_QUOTES); ?>" target="_blank" rel="noopener"
                       class="btn btn-outline-primary rounded-pill sitemap-action-btn">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>查看网站地图
                    </a>
                </div>
            </div>
        </div>

        <div class="card sm-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <span class="sm-icon-box"><i class="fa-solid fa-layer-group"></i></span>
                    <h3 class="card-title mb-0">分类型站点地图</h3>
                </div>
                <span class="small" style="color:var(--bs-secondary-color);">共 <?php echo count($sitemapItems); ?> 项</span>
            </div>
            <div class="card-body">
                <?php if (empty($sitemapItems)): ?>
                    <div class="sm-empty text-center py-5 px-3">
                        <span class="sm-icon-box mx-auto mb-3 d-flex" style="width:48px;height:48px;font-size:1.25rem;border-radius:.8rem;"><i class="fa-solid fa-sitemap"></i></span>
                        <p class="fw-semibold mb-1" style="color:var(--bs-body-color);">暂无可生成站点地图的内容</p>
                        <p class="small mb-0" style="color:var(--bs-secondary-color);">发布栏目、文章等内容后，对应的站点地图将在此显示</p>
                    </div>
                <?php else: ?>
                    <div class="sm-table-wrap table-responsive">
                        <table class="table sm-table">
                            <thead>
                                <tr>
                                    <th>类型</th>
                                    <th>URL 数量</th>
                                    <th>站点地图地址</th>
                                    <th class="text-end">操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sitemapItems as $item):
                                    $type = (string) ($item['type'] ?? '');
                                    $icon = $typeIcons[$type] ?? 'fa-file';
                                    $label = $typeLabels[$type] ?? $type;
                                    $url = (string) ($item['url'] ?? '');
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="sm-type-icon"><i class="fa-solid <?php echo e($icon); ?>"></i></span>
                                            <div>
                                                <div class="fw-semibold" style="font-size:.84rem;"><?php echo htmlspecialchars($label); ?></div>
                                                <div style="font-size:.72rem;color:var(--bs-secondary-color);"><?php echo htmlspecialchars($type); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="sm-count-pill"><?php echo (int) ($item['count'] ?? 0); ?> 条</span></td>
                                    <td>
                                        <code class="sm-url-text" title="<?php echo htmlspecialchars($url, ENT_QUOTES); ?>"><?php echo htmlspecialchars($url); ?></code>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?php echo htmlspecialchars($url, ENT_QUOTES); ?>" target="_blank" rel="noopener"
                                           class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                            <i class="fa-solid fa-eye me-1"></i>查看
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card sm-card mb-3">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="sm-icon-box"><i class="fa-solid fa-circle-info"></i></span>
                <h3 class="card-title mb-0">关于 Sitemap</h3>
            </div>
            <div class="card-body">
                <ul class="sm-check-list">
                    <li><i class="fa-solid fa-circle-check"></i><span>系统自动包含所有<strong>"已发布"</strong>状态的节点</span></li>
                    <li><i class="fa-solid fa-circle-check"></i><span>每个链接都包含 <code>lastmod</code>、<code>changefreq</code>、<code>priority</code></span></li>
                    <li><i class="fa-solid fa-circle-check"></i><span>支持将 Sitemap 地址提交到 Google Search Console 和 Bing Webmaster Tools</span></li>
                    <li><i class="fa-solid fa-circle-check"></i><span>可以打开相应类型的 Sitemap 链接查看完整 XML</span></li>
                </ul>
            </div>
        </div>

        <div class="card sm-card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="sm-icon-box"><i class="fa-solid fa-paper-plane"></i></span>
                <h3 class="card-title mb-0">提交到搜索引擎</h3>
            </div>
            <div class="card-body">
                <p class="small mb-3" style="color:var(--bs-secondary-color);">复制索引地址后，前往以下站长平台手动提交：</p>
                <div class="se-list">
                    <?php foreach ($engines as $engine): ?>
                    <a href="<?php echo htmlspecialchars($engine['url'], ENT_QUOTES); ?>" target="_blank" rel="noopener" class="se-row">
                        <span class="se-badge"><?php echo htmlspecialchars($engine['badge']); ?></span>
                        <span><?php echo htmlspecialchars($engine['name']); ?></span>
                        <i class="fa-solid fa-arrow-up-right-from-square se-ext"></i>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    'use strict';

    function legacyCopyText(text) {
        return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (e) {
                ok = false;
            }
            document.body.removeChild(ta);
            if (ok) {
                resolve();
            } else {
                reject(new Error('copy failed'));
            }
        });
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).catch(function () {
                return legacyCopyText(text);
            });
        }
        return legacyCopyText(text);
    }

    $('#sitemapIndexUrl').off('click.sitemapSelect').on('click.sitemapSelect', function () {
        this.select();
    });

    $('#btnCopySitemap').off('click.sitemapCopy').on('click.sitemapCopy', function () {
        var input = document.getElementById('sitemapIndexUrl');
        var value = input ? input.value : '';
        if (!value) {
            return;
        }
        copyText(value).then(function () {
            ZapToast.alert('Sitemap 地址已复制到剪贴板', {bgColor: bgSuccess, position: Toast_Pos_Center});
        }).catch(function () {
            ZapToast.alert('复制失败，请手动选中输入框内容复制', {bgColor: bgDanger, position: Toast_Pos_Center});
        });
    });
})(jQuery);
</script>
