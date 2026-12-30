<?php
defined('IN_ZAPCMS_ADMIN') or die('No permission');

/**
 * zap2026 主题 · 首页设置
 * 模块标签：服务项目 / 关于我们 / 精选产品 / 最新动态
 * 配置统一存于 options 表（zap2026_home.*），通过 Option::upsert 原子写入、同步归属键并清理分组缓存。
 */

use zap\http\Response;

require_once __DIR__ . '/functions.php';

$homeTabs = ['service', 'about', 'product', 'news'];
$activeTab = (string) req()->get('tab', 'service');
if (!in_array($activeTab, $homeTabs, true)) $activeTab = 'service';

// ============ POST 保存（顶部处理，PRG 显式 send 并结束，避免重复输出与缓存残留） ============
if (req()->isPost()) {
    $postedTab = (string) req()->post('active_tab', 'service');
    if (!in_array($postedTab, $homeTabs, true)) $postedTab = 'service';
    $activeTab = $postedTab;

    $save = static function (string $key, string $value): void {
        \zapcms\services\Option::upsert('zap2026_home.' . $key, $value);
    };
    $saveBool = static function (string $key) use ($save): void {
        $save($key, (string) req()->post($key, '0') === '1' ? '1' : '0');
    };
    $saveStr = static function (string $key, int $maxLen = 255) use ($save): void {
        $save($key, mb_substr(trim((string) req()->post($key, '')), 0, $maxLen));
    };

    // 1. 服务项目
    $saveBool('service_enabled');
    $saveStr('service_title', 120);
    $saveStr('service_subtitle', 120);
    for ($i = 1; $i <= 6; $i++) {
        $save("service{$i}_icon", zap2026_admin_icon_normalize((string) req()->post("service{$i}_icon", '')));
        $save("service{$i}_title", mb_substr(trim((string) req()->post("service{$i}_title", '')), 0, 200));
        $save("service{$i}_content", mb_substr(trim((string) req()->post("service{$i}_content", '')), 0, 2000));
    }

    // 2. 关于我们
    $saveBool('about_enabled');
    $saveStr('about_title', 120);
    $saveStr('about_subtitle', 120);
    $save('about_tagline', mb_substr(trim((string) req()->post('about_tagline', '')), 0, 255));
    $saveStr('about_more_text', 60);
    $save('about_more_url', zap2026_admin_safe_url((string) req()->post('about_more_url', '')));
    $save('about_us', (string) req()->post('about_us', ''));

    // 3. 精选产品
    $saveBool('product_enabled');
    $saveStr('product_title', 120);
    $saveStr('product_subtitle', 120);
    $save('product_limit', (string) max(1, min(12, (int) req()->post('product_limit', 4))));
    $save('product_cid', (string) max(0, (int) req()->post('product_cid', 0)));
    $pdOrder = (string) req()->post('product_orderby', 'hits');
    $save('product_orderby', in_array($pdOrder, ['hits', 'top', 'new'], true) ? $pdOrder : 'hits');
    $saveStr('product_more_text', 60);
    $save('product_more_url', zap2026_admin_safe_url((string) req()->post('product_more_url', '')));

    // 4. 最新动态
    $saveBool('news_enabled');
    $saveStr('news_title', 120);
    $saveStr('news_subtitle', 120);
    $save('news_limit', (string) max(1, min(12, (int) req()->post('news_limit', 4))));
    $save('news_cid', (string) max(0, (int) req()->post('news_cid', 0)));
    $newsOrder = (string) req()->post('news_orderby', 'new');
    $save('news_orderby', in_array($newsOrder, ['new', 'hits', 'top'], true) ? $newsOrder : 'new');
    $saveStr('news_more_text', 60);
    $save('news_more_url', zap2026_admin_safe_url((string) req()->post('news_more_url', '')));

    // 同步归属键（zap2026.option_keys 在首次激活后固定，需并入新增键供 Theme::getOptions 读取）
    zap2026_admin_sync_option_keys();

    zap2026_admin_clear_cache();

    $resp = Response::redirect(url_action('theme@settings', ['page' => '_settings', 'tab' => $activeTab]))
        ->with('success', '首页设置已保存');
    $resp->send();
    exit;
}

// ============ 读取当前值（显式默认值保证首次保存前与线上表现一致） ============
$esc = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$serviceEnabled = option('zap2026_home.service_enabled', '1') !== '0' ? '1' : '0';
$svcTitle       = (string) option('zap2026_home.service_title', '服务项目');
$svcSubtitle    = (string) option('zap2026_home.service_subtitle', 'SERVICES');
$services = [];
$serviceFilled = 0;
for ($i = 1; $i <= 6; $i++) {
    $icon  = zap2026_admin_icon_normalize((string) option("zap2026_home.service{$i}_icon", ''));
    $title = (string) option("zap2026_home.service{$i}_title", '');
    if (trim($title) !== '') $serviceFilled++;
    $services[$i] = [
        'icon'    => $icon,
        'title'   => $title,
        'content' => (string) option("zap2026_home.service{$i}_content", ''),
    ];
}

$aboutEnabled  = option('zap2026_home.about_enabled', '1') !== '0' ? '1' : '0';
$aboutTitle    = (string) option('zap2026_home.about_title', '关于我们');
$aboutSubtitle = (string) option('zap2026_home.about_subtitle', 'About Us');
$aboutTagline  = (string) option('zap2026_home.about_tagline', "专注企业数字化，\n打造有温度的产品。");
$aboutMoreText = (string) option('zap2026_home.about_more_text', '了解更多');
$aboutMoreUrl  = (string) option('zap2026_home.about_more_url', '');
$aboutUs       = (string) option('zap2026_home.about_us', '');

$productEnabled  = option('zap2026_home.product_enabled', '1') !== '0' ? '1' : '0';
$productTitle    = (string) option('zap2026_home.product_title', '精选产品');
$productSubtitle = (string) option('zap2026_home.product_subtitle', 'FEATURED PRODUCTS');
$productLimit    = max(1, min(12, (int) option('zap2026_home.product_limit', 4)));
$productCid      = max(0, (int) option('zap2026_home.product_cid', 0));
$productOrderby  = (string) option('zap2026_home.product_orderby', 'hits');
if (!in_array($productOrderby, ['hits', 'top', 'new'], true)) $productOrderby = 'hits';
$productMoreText = (string) option('zap2026_home.product_more_text', '查看全部');
$productMoreUrl  = (string) option('zap2026_home.product_more_url', '');

$newsEnabled  = option('zap2026_home.news_enabled', '1') !== '0' ? '1' : '0';
$newsTitle    = (string) option('zap2026_home.news_title', '最新动态');
$newsSubtitle = (string) option('zap2026_home.news_subtitle', 'Latest News');
$newsLimit    = max(1, min(12, (int) option('zap2026_home.news_limit', 4)));
$newsCid      = max(0, (int) option('zap2026_home.news_cid', 0));
$newsOrderby  = (string) option('zap2026_home.news_orderby', 'new');
if (!in_array($newsOrderby, ['new', 'hits', 'top'], true)) $newsOrderby = 'new';
$newsMoreText = (string) option('zap2026_home.news_more_text', '查看全部');
$newsMoreUrl  = (string) option('zap2026_home.news_more_url', '');

$productCats = zap2026_admin_cat_options('product');
$articleCats = zap2026_admin_cat_options('article');

// 同时存在于后台 FA6 与前台 FA4.7 的图标库（已实测双端 ::before 字形均存在）
$iconGroups = [
    ['name' => '科技开发', 'icons' => ['code', 'cubes', 'cube', 'laptop', 'mobile', 'desktop', 'television', 'database', 'server', 'microchip', 'sitemap', 'plug', 'wifi', 'signal', 'bug', 'cloud-upload', 'cloud-download', 'terminal']],
    ['name' => '云与安全', 'icons' => ['cloud', 'shield', 'lock', 'unlock', 'key', 'user-secret', 'check-circle', 'eye', 'ban']],
    ['name' => '数据与洞察', 'icons' => ['line-chart', 'bar-chart', 'pie-chart', 'bullseye', 'crosshairs', 'search']],
    ['name' => '商务与营销', 'icons' => ['briefcase', 'building', 'industry', 'shopping-cart', 'shopping-bag', 'credit-card', 'yen', 'dollar', 'calculator', 'trophy', 'bullhorn']],
    ['name' => '工具与创意', 'icons' => ['cog', 'cogs', 'wrench', 'magic', 'paint-brush', 'pencil', 'edit', 'scissors', 'sliders']],
    ['name' => '通用与场景', 'icons' => ['heart', 'star', 'globe', 'rocket', 'users', 'user', 'comments', 'envelope', 'phone', 'paper-plane', 'bell', 'calendar', 'map-marker', 'compass', 'gift', 'diamond', 'camera', 'film', 'music', 'headphones', 'leaf', 'tree', 'coffee', 'gamepad', 'bookmark', 'flag', 'tags', 'folder-open', 'file-text', 'book', 'graduation-cap', 'medkit', 'heartbeat', 'plane', 'car', 'truck']],
];

$formAction = url_action('theme@settings', ['page' => '_settings']);
$linkAdminUrl = url_action('Link');
?>
<style>
.z26-cfg { color: var(--bs-body-color); }
.z26-cfg .z26-main-card { border-radius: .85rem !important; border: 1px solid var(--bs-border-color) !important; background: var(--bs-body-bg); overflow: hidden; box-shadow: 0 2px 10px rgba(15,23,42,.03) !important; }
.z26-cfg .z26-hd-ic { width: 38px; height: 38px; border-radius: .65rem; background: rgba(13,110,253,.1); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
.z26-cfg .z26-title { font-size: .95rem; font-weight: 600; margin: 0; color: var(--bs-emphasis-color); }
.z26-cfg .z26-sub { font-size: .76rem; color: var(--bs-secondary-color); margin: 2px 0 0; }
.z26-cfg .z26-tabs-wrap { border-bottom: 1px solid var(--bs-border-color); padding: .55rem 1.15rem 0; background: var(--bs-body-bg); }
.z26-cfg #z26SettingTabs { border-bottom: 0; margin-bottom: -1px; }
.z26-cfg #z26SettingTabs .nav-link { border: 0; border-bottom: 2px solid transparent; border-radius: .5rem .5rem 0 0; color: var(--bs-secondary-color); font-size: .84rem; padding: .6rem .95rem .7rem; background: transparent; }
.z26-cfg #z26SettingTabs .nav-link:hover { color: #0d6efd; background: rgba(13,110,253,.04); }
.z26-cfg #z26SettingTabs .nav-link.active { color: #0d6efd; background: transparent; border-bottom: 2px solid #0d6efd !important; font-weight: 600; }
.z26-cfg .tab-content { background: var(--bs-body-bg); }
.z26-cfg .z26-mod-bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .75rem 1rem; border-radius: .65rem; background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color); margin-bottom: 1rem; }
.z26-cfg .z26-mod-bar .form-check-input { width: 2.2em; height: 1.2em; cursor: pointer; }
.z26-cfg .z26-panel { border: 1px solid var(--bs-border-color); border-radius: .7rem; padding: .95rem 1rem 1.05rem; margin-bottom: 1rem; background: var(--bs-body-bg); }
.z26-cfg .z26-panel-label { font-size: .82rem; font-weight: 600; color: var(--bs-emphasis-color); margin-bottom: .85rem; display: flex; align-items: center; gap: .45rem; }
.z26-cfg .z26-panel-label i { color: #0d6efd; font-size: .8rem; }
.z26-cfg .z26-label { font-size: .8rem; font-weight: 500; color: var(--bs-body-color); margin-bottom: .35rem; display: block; }
.z26-cfg .z26-help { font-size: .72rem; color: var(--bs-secondary-color); margin-top: .35rem; line-height: 1.55; }
.z26-cfg .z26-tip-line { font-size: .76rem; color: var(--bs-secondary-color); background: rgba(13,110,253,.05); border: 1px solid rgba(13,110,253,.12); border-radius: .6rem; padding: .6rem .85rem; line-height: 1.6; }
.z26-cfg .z26-tip-line i { color: #0d6efd; margin-right: .3rem; }
.z26-cfg .z26-tip-line a { color: #0d6efd; text-decoration: none; }
.z26-cfg .z26-svc-item { border: 1px solid var(--bs-border-color); border-radius: .75rem; overflow: hidden; background: var(--bs-body-bg); height: 100%; transition: border-color .15s, box-shadow .15s; }
.z26-cfg .z26-svc-item:focus-within { border-color: rgba(13,110,253,.45); box-shadow: 0 0 0 3px rgba(13,110,253,.06); }
.z26-cfg .z26-svc-item-head { display: flex; align-items: center; gap: .55rem; padding: .55rem .85rem; background: var(--bs-tertiary-bg); border-bottom: 1px solid var(--bs-border-color); }
.z26-cfg .z26-svc-num { font-size: .72rem; font-weight: 700; color: #0d6efd; background: rgba(13,110,253,.1); border-radius: .35rem; padding: .1rem .42rem; font-family: Consolas, monospace; }
.z26-cfg .z26-svc-live-title { font-size: .82rem; font-weight: 600; color: var(--bs-emphasis-color); flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.z26-cfg .z26-svc-state { font-size: .68rem; padding: .12rem .45rem; border-radius: 999px; background: rgba(25,135,84,.1); color: #198754; }
.z26-cfg .z26-svc-state.is-off { background: rgba(108,117,125,.12); color: var(--bs-secondary-color); }
.z26-cfg .z26-svc-item-body { padding: .8rem .85rem .85rem; }
.z26-cfg .z26-icon-tile { width: 38px; height: 38px; border-radius: .55rem; border: 1px solid var(--bs-border-color); background: var(--bs-tertiary-bg); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
.z26-cfg .z26-order-card { text-align: left; border-radius: .6rem !important; padding: .6rem .75rem !important; background: var(--bs-body-bg) !important; color: var(--bs-body-color) !important; border: 1px solid var(--bs-border-color) !important; }
.z26-cfg .z26-order-card strong { display: block; font-size: .82rem; font-weight: 600; margin-bottom: 2px; }
.z26-cfg .z26-order-card span { font-size: .72rem; color: var(--bs-secondary-color); font-weight: 400; }
.z26-cfg .btn-check:checked + .z26-order-card { background: rgba(13,110,253,.07) !important; color: #0d6efd !important; border-color: #0d6efd !important; }
.z26-cfg .z26-footer { border-top: 1px solid var(--bs-border-color); background: var(--bs-body-bg) !important; padding: .75rem 1.15rem !important; }

/* 图标弹窗被移动到 document.body，故使用 #z26IconModal 独立作用域（兼容暗色模式） */
#z26IconModal { --bs-modal-bg: var(--bs-body-bg); --bs-modal-color: var(--bs-body-color); }
#z26IconModal .modal-content { background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); }
#z26IconModal .modal-header, #z26IconModal .modal-footer { border-color: var(--bs-border-color); }
#z26IconModal .z26-icon-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(92px, 1fr)); gap: .45rem; padding: .15rem; max-height: 52vh; overflow-y: auto; }
#z26IconModal .z26-icon-btn { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; height: 62px; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .5rem; padding: .35rem .25rem; text-align: center; cursor: pointer; box-shadow: none; transition: border-color .12s, background-color .12s, color .12s; }
#z26IconModal .z26-icon-btn:hover, #z26IconModal .z26-icon-btn.active { border-color: #0d6efd; background: rgba(13,110,253,.08); color: #0d6efd; }
#z26IconModal .z26-icon-btn.active { box-shadow: 0 0 0 1px #0d6efd; }
#z26IconModal .z26-icon-btn i { display: block; font-size: 1.15rem; height: 22px; line-height: 22px; }
#z26IconModal .z26-icon-btn small { display: block; max-width: 100%; font-size: .64rem; line-height: 1.2; color: var(--bs-secondary-color); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 4px; }
#z26IconModal .z26-cat-btns .btn { font-size: .74rem; border-radius: 999px; }
</style>

<div class="z26-cfg">
    <div class="card z26-main-card">
        <div class="card-header bg-transparent px-3 py-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="z26-hd-ic"><i class="fa-solid fa-house"></i></span>
                    <div>
                        <h3 class="z26-title">首页模块设置</h3>
                        <p class="z26-sub">配置 zap2026 首页各展示模块的显示开关、标题文案与数据来源，保存后前台立即生效</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?php echo $esc(base_url('/')); ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>查看首页
                    </a>
                    <button type="submit" form="z26HomeForm" class="btn btn-primary btn-sm rounded-pill px-3" data-z26-submit>
                        <i class="fa-solid fa-floppy-disk me-1"></i>保存设置
                    </button>
                </div>
            </div>
        </div>

        <div class="z26-tabs-wrap">
            <ul class="nav nav-tabs z26-tabs" id="z26SettingTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link<?php echo $activeTab === 'service' ? ' active' : ''; ?>" id="tab-service" data-bs-toggle="tab" data-bs-target="#pane-service" type="button" role="tab" aria-controls="pane-service" aria-selected="<?php echo $activeTab === 'service' ? 'true' : 'false'; ?>">
                        <i class="fa-solid fa-cubes me-1"></i>服务项目
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link<?php echo $activeTab === 'about' ? ' active' : ''; ?>" id="tab-about" data-bs-toggle="tab" data-bs-target="#pane-about" type="button" role="tab" aria-controls="pane-about" aria-selected="<?php echo $activeTab === 'about' ? 'true' : 'false'; ?>">
                        <i class="fa-solid fa-circle-info me-1"></i>关于我们
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link<?php echo $activeTab === 'product' ? ' active' : ''; ?>" id="tab-product" data-bs-toggle="tab" data-bs-target="#pane-product" type="button" role="tab" aria-controls="pane-product" aria-selected="<?php echo $activeTab === 'product' ? 'true' : 'false'; ?>">
                        <i class="fa-solid fa-bag-shopping me-1"></i>精选产品
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link<?php echo $activeTab === 'news' ? ' active' : ''; ?>" id="tab-news" data-bs-toggle="tab" data-bs-target="#pane-news" type="button" role="tab" aria-controls="pane-news" aria-selected="<?php echo $activeTab === 'news' ? 'true' : 'false'; ?>">
                        <i class="fa-solid fa-newspaper me-1"></i>最新动态
                    </button>
                </li>
            </ul>
        </div>

        <form id="z26HomeForm" method="post" action="<?php echo $esc($formAction); ?>">
            <?php echo function_exists('csrf_field') ? csrf_field() : ''; ?>
            <input type="hidden" name="active_tab" id="active_tab" value="<?php echo $esc($activeTab); ?>">

            <div class="card-body p-3">
                <div class="z26-tip-line mb-3">
                    <i class="fa-solid fa-circle-info"></i>顶部轮播大图在「外观 → 链接管理」的 <code>home_slide</code> 分组中维护（<a href="<?php echo $esc($linkAdminUrl); ?>" target="_blank" rel="noopener">前往链接管理 ↗</a>）；四个模块的设置会在点击任意「保存」按钮时一起保存。
                </div>

                <div class="tab-content" id="z26TabContent">
                    <!-- ============ 服务项目 ============ -->
                    <div class="tab-pane fade<?php echo $activeTab === 'service' ? ' show active' : ''; ?>" id="pane-service" role="tabpanel" aria-labelledby="tab-service">
                        <div class="z26-mod-bar">
                            <div>
                                <div class="fw-semibold" style="font-size:.86rem;"><i class="fa-solid fa-cubes text-primary me-2"></i>服务项目模块</div>
                                <div class="z26-help mb-0">卡片带渐变序号与蓝底图标，标题留空的项目自动隐藏；建议设置 3、4 或 6 项以保持整行整齐。</div>
                            </div>
                            <div class="form-check form-switch mb-0 text-nowrap">
                                <input type="hidden" name="service_enabled" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="service_enabled" name="service_enabled" value="1" <?php echo $serviceEnabled === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="service_enabled">在首页显示此模块</label>
                            </div>
                        </div>

                        <div class="z26-panel">
                            <div class="z26-panel-label"><i class="fa-solid fa-heading"></i>区块标题</div>
                            <div class="row g-3 align-items-start">
                                <div class="col-12 col-md-6">
                                    <label class="z26-label" for="service_title">主标题</label>
                                    <input type="text" class="form-control form-control-sm" name="service_title" id="service_title" maxlength="120" value="<?php echo $esc($svcTitle); ?>" placeholder="服务项目">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="z26-label" for="service_subtitle">英文眉标（留空则不显示）</label>
                                    <input type="text" class="form-control form-control-sm" name="service_subtitle" id="service_subtitle" maxlength="120" value="<?php echo $esc($svcSubtitle); ?>" placeholder="SERVICES">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <span class="small text-muted" id="z26SvcSummary">已配置 <?php echo $serviceFilled; ?> / 6 项服务，点击「选择图标」从双端兼容图标库中挑选。</span>
                        </div>

                        <div class="row g-3">
                            <?php for ($i = 1; $i <= 6; $i++): $s = $services[$i]; $hasTitle = trim($s['title']) !== ''; ?>
                            <div class="col-12 col-md-6">
                                <div class="z26-svc-item" data-svc-card="<?php echo $i; ?>">
                                    <div class="z26-svc-item-head">
                                        <span class="z26-svc-num"><?php echo sprintf('%02d', $i); ?></span>
                                        <span class="z26-svc-live-title" data-live-title="<?php echo $i; ?>"><?php echo $esc($hasTitle ? $s['title'] : '第 ' . $i . ' 项服务（未设置标题）'); ?></span>
                                        <span class="z26-svc-state<?php echo $hasTitle ? '' : ' is-off'; ?>" data-svc-state="<?php echo $i; ?>"><?php echo $hasTitle ? '显示中' : '已隐藏'; ?></span>
                                    </div>
                                    <div class="z26-svc-item-body">
                                        <label class="z26-label">图标</label>
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="z26-icon-tile"><i id="icon_preview_<?php echo $i; ?>" class="<?php echo $esc($s['icon'] !== '' ? $s['icon'] : 'fa fa-icons'); ?>"></i></span>
                                            <input type="text" class="form-control form-control-sm font-monospace" style="min-width:0;" id="service<?php echo $i; ?>_icon" name="service<?php echo $i; ?>_icon" maxlength="80" value="<?php echo $esc($s['icon']); ?>" placeholder="fa fa-cube" data-icon-input="<?php echo $i; ?>">
                                            <button type="button" class="btn btn-outline-primary btn-sm text-nowrap px-2" data-pick-icon="<?php echo $i; ?>"><i class="fa-solid fa-icons me-1"></i>选择图标</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm px-2" title="清空图标" data-clear-icon="<?php echo $i; ?>"><i class="fa-solid fa-xmark"></i></button>
                                        </div>
                                        <label class="z26-label" for="service<?php echo $i; ?>_title">服务标题</label>
                                        <input type="text" class="form-control form-control-sm mb-2" id="service<?php echo $i; ?>_title" name="service<?php echo $i; ?>_title" maxlength="200" value="<?php echo $esc($s['title']); ?>" placeholder="例如：软件开发与定制服务" data-title-input="<?php echo $i; ?>">
                                        <label class="z26-label" for="service<?php echo $i; ?>_content">服务描述</label>
                                        <textarea class="form-control form-control-sm" rows="3" id="service<?php echo $i; ?>_content" name="service<?php echo $i; ?>_content" maxlength="2000" placeholder="简要说明服务内容与优势"><?php echo $esc($s['content']); ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <?php endfor; ?>
                        </div>

                        <div class="z26-tip-line mt-3">
                            <i class="fa-solid fa-circle-check"></i>图标库内置了同时兼容后台 FA6 与前台 FA4.7 的图标；手动输入 <code>fa-solid fa-xxx</code> 保存时也会自动转换为前台可显示的 <code>fa fa-xxx</code> 格式。
                        </div>
                    </div>

                    <!-- ============ 关于我们 ============ -->
                    <div class="tab-pane fade<?php echo $activeTab === 'about' ? ' show active' : ''; ?>" id="pane-about" role="tabpanel" aria-labelledby="tab-about">
                        <div class="z26-mod-bar">
                            <div>
                                <div class="fw-semibold" style="font-size:.86rem;"><i class="fa-solid fa-circle-info text-primary me-2"></i>关于我们模块</div>
                                <div class="z26-help mb-0">左栏展示眉标、标题、副标语与可选链接，右栏展示富文本正文；正文为空时前台自动隐藏该区块。</div>
                            </div>
                            <div class="form-check form-switch mb-0 text-nowrap">
                                <input type="hidden" name="about_enabled" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="about_enabled" name="about_enabled" value="1" <?php echo $aboutEnabled === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="about_enabled">在首页显示此模块</label>
                            </div>
                        </div>

                        <div class="z26-panel">
                            <div class="z26-panel-label"><i class="fa-solid fa-heading"></i>左栏标题与引导</div>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="z26-label" for="about_title">主标题</label>
                                    <input type="text" class="form-control form-control-sm" name="about_title" id="about_title" maxlength="120" value="<?php echo $esc($aboutTitle); ?>" placeholder="关于我们">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="z26-label" for="about_subtitle">英文眉标（留空则不显示）</label>
                                    <input type="text" class="form-control form-control-sm" name="about_subtitle" id="about_subtitle" maxlength="120" value="<?php echo $esc($aboutSubtitle); ?>" placeholder="About Us">
                                </div>
                                <div class="col-12">
                                    <label class="z26-label" for="about_tagline">副标语（支持换行，留空则不显示）</label>
                                    <textarea class="form-control form-control-sm" rows="2" name="about_tagline" id="about_tagline" maxlength="255" placeholder="专注企业数字化，打造有温度的产品。"><?php echo $esc($aboutTagline); ?></textarea>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="z26-label" for="about_more_text">「了解更多」按钮文字</label>
                                    <input type="text" class="form-control form-control-sm" name="about_more_text" id="about_more_text" maxlength="60" value="<?php echo $esc($aboutMoreText); ?>" placeholder="留空则不显示按钮">
                                </div>
                                <div class="col-12 col-md-8">
                                    <label class="z26-label" for="about_more_url">跳转链接</label>
                                    <input type="text" class="form-control form-control-sm" name="about_more_url" id="about_more_url" maxlength="255" value="<?php echo $esc($aboutMoreUrl); ?>" placeholder="留空自动匹配顶部菜单中的「关于我们 / 公司简介」链接">
                                    <div class="z26-help">可填写站内相对路径（如 <code>/about.html</code>）或完整 URL；链接与按钮文字任一为空时不显示按钮。</div>
                                </div>
                            </div>
                        </div>

                        <div class="z26-panel mb-0">
                            <div class="z26-panel-label"><i class="fa-solid fa-align-left"></i>正文内容（支持富文本与插图）</div>
                            <textarea id="z26_about_editor" name="about_us" class="form-control summernote"><?php echo $esc($aboutUs); ?></textarea>
                            <div class="z26-help">正文中的图片可在前台右栏自适应显示，建议图片宽度不超过 900px。</div>
                        </div>
                    </div>

                    <!-- ============ 精选产品 ============ -->
                    <div class="tab-pane fade<?php echo $activeTab === 'product' ? ' show active' : ''; ?>" id="pane-product" role="tabpanel" aria-labelledby="tab-product">
                        <div class="z26-mod-bar">
                            <div>
                                <div class="fw-semibold" style="font-size:.86rem;"><i class="fa-solid fa-bag-shopping text-primary me-2"></i>精选产品模块</div>
                                <div class="z26-help mb-0">以四列网格展示产品封面、分类标签、标题、简介与价格；关闭开关或来源下无产品时不显示该区块。</div>
                            </div>
                            <div class="form-check form-switch mb-0 text-nowrap">
                                <input type="hidden" name="product_enabled" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="product_enabled" name="product_enabled" value="1" <?php echo $productEnabled === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="product_enabled">在首页显示此模块</label>
                            </div>
                        </div>

                        <div class="z26-panel">
                            <div class="z26-panel-label"><i class="fa-solid fa-heading"></i>标题与「查看全部」按钮</div>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="z26-label" for="product_title">主标题</label>
                                    <input type="text" class="form-control form-control-sm" name="product_title" id="product_title" maxlength="120" value="<?php echo $esc($productTitle); ?>" placeholder="精选产品">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="z26-label" for="product_subtitle">英文眉标（留空则不显示）</label>
                                    <input type="text" class="form-control form-control-sm" name="product_subtitle" id="product_subtitle" maxlength="120" value="<?php echo $esc($productSubtitle); ?>" placeholder="FEATURED PRODUCTS">
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="z26-label" for="product_more_text">按钮文字</label>
                                    <input type="text" class="form-control form-control-sm" name="product_more_text" id="product_more_text" maxlength="60" value="<?php echo $esc($productMoreText); ?>" placeholder="查看全部">
                                    <div class="z26-help">留空则不显示右上角按钮。</div>
                                </div>
                                <div class="col-12 col-md-7">
                                    <label class="z26-label" for="product_more_url">按钮跳转链接</label>
                                    <input type="text" class="form-control form-control-sm" name="product_more_url" id="product_more_url" maxlength="255" value="<?php echo $esc($productMoreUrl); ?>" placeholder="留空自动取顶部菜单「产品中心」链接">
                                    <div class="z26-help">留空时自动匹配顶部菜单中的「产品中心」链接。</div>
                                </div>
                            </div>
                        </div>

                        <div class="z26-panel mb-0">
                            <div class="z26-panel-label"><i class="fa-solid fa-filter"></i>数据来源与展示规则</div>
                            <div class="row g-3 align-items-start">
                                <div class="col-12 col-md-7">
                                    <label class="z26-label" for="product_cid">来源产品分类</label>
                                    <select class="form-select form-select-sm" name="product_cid" id="product_cid">
                                        <option value="0" <?php echo $productCid === 0 ? 'selected' : ''; ?>>全部产品（不限分类）</option>
                                        <?php foreach ($productCats as $c): ?>
                                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $productCid === (int) $c['id'] ? 'selected' : ''; ?>><?php echo $esc($c['title']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="z26-help">选择分类后会同时包含其下级子分类中的产品。</div>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="z26-label" for="product_limit">展示数量</label>
                                    <input type="number" class="form-control form-control-sm" style="max-width:120px;" name="product_limit" id="product_limit" min="1" max="12" value="<?php echo $productLimit; ?>">
                                    <div class="z26-help">范围 1–12 个；每行排 4 个卡片，建议填 4、8 或 12。</div>
                                </div>
                                <div class="col-12">
                                    <label class="z26-label">排序方式</label>
                                    <div class="row g-2">
                                        <?php foreach ([['hits', '浏览量优先', '先展示热门高点击的产品'], ['top', '置顶优先', '列表置顶的产品排最前'], ['new', '最新发布', '按发布时间从新到旧']] as [$val, $t, $d]): ?>
                                        <div class="col-12 col-md-4">
                                            <input type="radio" class="btn-check" name="product_orderby" id="pd_order_<?php echo $val; ?>" value="<?php echo $val; ?>" <?php echo $productOrderby === $val ? 'checked' : ''; ?>>
                                            <label class="btn z26-order-card w-100" for="pd_order_<?php echo $val; ?>"><strong><?php echo $t; ?></strong><span><?php echo $d; ?></span></label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============ 最新动态 ============ -->
                    <div class="tab-pane fade<?php echo $activeTab === 'news' ? ' show active' : ''; ?>" id="pane-news" role="tabpanel" aria-labelledby="tab-news">
                        <div class="z26-mod-bar">
                            <div>
                                <div class="fw-semibold" style="font-size:.86rem;"><i class="fa-solid fa-newspaper text-primary me-2"></i>最新动态模块</div>
                                <div class="z26-help mb-0">左右双列横排卡片，展示缩略图、日期、标题、摘要与「阅读全文」；关闭开关后前台立即隐藏。</div>
                            </div>
                            <div class="form-check form-switch mb-0 text-nowrap">
                                <input type="hidden" name="news_enabled" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="news_enabled" name="news_enabled" value="1" <?php echo $newsEnabled === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="news_enabled">在首页显示此模块</label>
                            </div>
                        </div>

                        <div class="z26-panel">
                            <div class="z26-panel-label"><i class="fa-solid fa-heading"></i>标题与「查看全部」按钮</div>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="z26-label" for="news_title">主标题</label>
                                    <input type="text" class="form-control form-control-sm" name="news_title" id="news_title" maxlength="120" value="<?php echo $esc($newsTitle); ?>" placeholder="最新动态">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="z26-label" for="news_subtitle">英文眉标（留空则不显示）</label>
                                    <input type="text" class="form-control form-control-sm" name="news_subtitle" id="news_subtitle" maxlength="120" value="<?php echo $esc($newsSubtitle); ?>" placeholder="Latest News">
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="z26-label" for="news_more_text">按钮文字</label>
                                    <input type="text" class="form-control form-control-sm" name="news_more_text" id="news_more_text" maxlength="60" value="<?php echo $esc($newsMoreText); ?>" placeholder="查看全部">
                                    <div class="z26-help">留空则不显示右上角按钮。</div>
                                </div>
                                <div class="col-12 col-md-7">
                                    <label class="z26-label" for="news_more_url">按钮跳转链接</label>
                                    <input type="text" class="form-control form-control-sm" name="news_more_url" id="news_more_url" maxlength="255" value="<?php echo $esc($newsMoreUrl); ?>" placeholder="留空自动取顶部菜单「新闻中心」链接">
                                    <div class="z26-help">留空时自动匹配顶部菜单中的「新闻中心」链接。</div>
                                </div>
                            </div>
                        </div>

                        <div class="z26-panel mb-0">
                            <div class="z26-panel-label"><i class="fa-solid fa-filter"></i>数据来源与展示规则</div>
                            <div class="row g-3 align-items-start">
                                <div class="col-12 col-md-7">
                                    <label class="z26-label" for="news_cid">来源文章分类</label>
                                    <select class="form-select form-select-sm" name="news_cid" id="news_cid">
                                        <option value="0" <?php echo $newsCid === 0 ? 'selected' : ''; ?>>全部新闻文章（不限分类）</option>
                                        <?php foreach ($articleCats as $c): ?>
                                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $newsCid === (int) $c['id'] ? 'selected' : ''; ?>><?php echo $esc($c['title']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="z26-help">选择分类后会同时包含其下级子分类中的文章。</div>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="z26-label" for="news_limit">展示数量</label>
                                    <input type="number" class="form-control form-control-sm" style="max-width:120px;" name="news_limit" id="news_limit" min="1" max="12" value="<?php echo $newsLimit; ?>">
                                    <div class="z26-help">范围 1–12 篇；每行排 2 篇，建议填 2、4 或 6。</div>
                                </div>
                                <div class="col-12">
                                    <label class="z26-label">排序方式</label>
                                    <div class="row g-2">
                                        <?php foreach ([['new', '最新发布', '按发布时间从新到旧'], ['hits', '浏览量优先', '优先展示阅读量高的新闻'], ['top', '置顶优先', '列表置顶的文章排最前']] as [$val, $t, $d]): ?>
                                        <div class="col-12 col-md-4">
                                            <input type="radio" class="btn-check" name="news_orderby" id="news_order_<?php echo $val; ?>" value="<?php echo $val; ?>" <?php echo $newsOrderby === $val ? 'checked' : ''; ?>>
                                            <label class="btn z26-order-card w-100" for="news_order_<?php echo $val; ?>"><strong><?php echo $t; ?></strong><span><?php echo $d; ?></span></label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="z26-tip-line mt-3">
                            <i class="fa-solid fa-circle-info"></i>摘要优先取文章摘要字段，无摘要时依次取描述与正文纯文本前 80 字；保存后立即刷新缓存，无需等待系统默认的 5 分钟动态缓存过期。
                        </div>
                    </div>
                </div>
            </div>

            <div class="z26-footer d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="text-muted" style="font-size:.76rem;"><i class="fa-solid fa-circle-check me-1 text-success"></i>未保存的修改在刷新页面后不会生效；保存后自动回到当前标签页。</span>
                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4" data-z26-submit>
                    <i class="fa-solid fa-floppy-disk me-1"></i>保存全部首页设置
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 双端兼容图标选择弹窗（初始化后移动到 body） -->
<div class="modal fade" id="z26IconModal" tabindex="-1" aria-labelledby="z26IconModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title fs-6" id="z26IconModalLabel"><i class="fa-solid fa-icons me-2 text-primary"></i>选择图标（前后台兼容 FA4 / FA6）</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body p-3">
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-12 col-md-5">
                        <input type="text" class="form-control form-control-sm" id="z26IconSearch" placeholder="输入英文名称搜索，如 cloud、code、rocket...">
                    </div>
                    <div class="col-12 col-md-7 z26-cat-btns" id="z26IconCats">
                        <button type="button" class="btn btn-sm btn-primary active me-1 mb-1" data-cat="-1">全部</button>
                        <?php foreach ($iconGroups as $gi => $g): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary me-1 mb-1" data-cat="<?php echo $gi; ?>"><?php echo $esc($g['name']); ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div id="z26IconGrid" class="z26-icon-grid">
                    <?php foreach ($iconGroups as $gi => $g): foreach ($g['icons'] as $ic): ?>
                    <div data-icon-cell="<?php echo $gi; ?>" data-icon-name="<?php echo $esc($ic); ?>">
                        <button type="button" class="z26-icon-btn" data-icon-cls="fa fa-<?php echo $esc($ic); ?>" title="fa fa-<?php echo $esc($ic); ?>">
                            <i class="fa fa-<?php echo $esc($ic); ?>"></i>
                            <small><?php echo $esc($ic); ?></small>
                        </button>
                    </div>
                    <?php endforeach; endforeach; ?>
                </div>
                <div id="z26IconEmpty" class="text-center text-muted py-4 small" style="display:none;">没有匹配的图标，请换个关键词试试</div>
            </div>
            <div class="modal-footer py-2 px-3 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2 small">
                    <span class="text-muted">当前预览：</span>
                    <i id="z26IconModalPreview" class="fa fa-code" style="font-size:1.1rem; color:#0d6efd;"></i>
                    <code id="z26IconModalCode" class="user-select-all">fa fa-code</code>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">取消</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    window.z26SyncAboutEditor = function () {
        if (typeof jQuery === 'undefined') return;
        var $t = jQuery('#z26_about_editor');
        if ($t.length && $t.next('.note-editor').length) {
            $t.val($t.summernote('code'));
        }
    };

    function initZ26HomeUI() {
        var $modal = jQuery('#z26IconModal');
        if (!$modal.length || typeof bootstrap === 'undefined') return;
        if ($modal[0].parentNode !== document.body) {
            document.body.appendChild($modal[0]);
        }
        var modalEl = $modal[0];
        var currentIconIdx = 1;
        var curCat = -1;

        function applyIconFilter() {
            var kw = String(jQuery('#z26IconSearch').val() || '').trim().toLowerCase();
            var visible = 0;
            jQuery('#z26IconGrid [data-icon-cell]').each(function () {
                var $c = jQuery(this);
                var cellCat = parseInt($c.attr('data-icon-cell'), 10);
                var name = String($c.attr('data-icon-name') || '').toLowerCase();
                var show = (curCat === -1 || cellCat === curCat) && (kw === '' || name.indexOf(kw) !== -1);
                this.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            jQuery('#z26IconEmpty').toggle(visible === 0);
        }

        // 标签切换：同步隐藏字段与浏览器地址栏
        jQuery(document).off('shown.bs.tab.z26Tabs', '#z26SettingTabs .nav-link')
            .on('shown.bs.tab.z26Tabs', '#z26SettingTabs .nav-link', function () {
                var target = String(jQuery(this).attr('data-bs-target') || '').replace('#pane-', '');
                if (jQuery.inArray(target, ['service', 'about', 'product', 'news']) === -1) return;
                jQuery('#active_tab').val(target);
                try {
                    var u = new URL(window.location.href);
                    u.searchParams.set('page', '_settings');
                    u.searchParams.set('tab', target);
                    window.history.replaceState(window.history.state, '', u.toString());
                } catch (e) {}
            });

        function updateSvcCard(i) {
            var v = String(jQuery('#service' + i + '_title').val() || '').trim();
            var $live = jQuery('[data-live-title="' + i + '"]');
            $live.text(v !== '' ? v : ('第 ' + i + ' 项服务（未设置标题）'));
            var $st = jQuery('[data-svc-state="' + i + '"]');
            $st.text(v !== '' ? '显示中' : '已隐藏').toggleClass('is-off', v === '');
            var filled = 0;
            for (var k = 1; k <= 6; k++) {
                if (String(jQuery('#service' + k + '_title').val() || '').trim() !== '') filled++;
            }
            jQuery('#z26SvcSummary').text('已配置 ' + filled + ' / 6 项服务，点击「选择图标」从双端兼容图标库中挑选。');
        }

        jQuery(document).off('input.z26SvcTitle', '[data-title-input]').on('input.z26SvcTitle', '[data-title-input]', function () {
            updateSvcCard(jQuery(this).attr('data-title-input'));
        });

        jQuery(document).off('input.z26IconVal change.z26IconVal', '[data-icon-input]').on('input.z26IconVal change.z26IconVal', '[data-icon-input]', function () {
            var i = jQuery(this).attr('data-icon-input');
            var v = String(jQuery(this).val() || '').trim().replace(/^(?:fa-solid|fa-regular|fa-brands|fa-light)\s+/i, 'fa ');
            var el = document.getElementById('icon_preview_' + i);
            if (el) el.className = v !== '' ? v : 'fa fa-icons';
        });

        jQuery(document).off('click.z26PickIcon', '[data-pick-icon]').on('click.z26PickIcon', '[data-pick-icon]', function () {
            currentIconIdx = parseInt(jQuery(this).attr('data-pick-icon'), 10) || 1;
            var curVal = String(jQuery('#service' + currentIconIdx + '_icon').val() || '').trim();
            jQuery('#z26IconSearch').val('');
            curCat = -1;
            jQuery('#z26IconCats button').removeClass('btn-primary active').addClass('btn-outline-secondary');
            jQuery('#z26IconCats button[data-cat="-1"]').removeClass('btn-outline-secondary').addClass('btn-primary active');
            jQuery('#z26IconGrid .z26-icon-btn').removeClass('active');
            if (curVal !== '') jQuery('#z26IconGrid .z26-icon-btn[data-icon-cls="' + curVal + '"]').addClass('active');
            applyIconFilter();
            var pv = curVal !== '' ? curVal : 'fa fa-icons';
            jQuery('#z26IconModalPreview').attr('class', pv);
            jQuery('#z26IconModalCode').text(curVal);
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        jQuery(document).off('click.z26ClearIcon', '[data-clear-icon]').on('click.z26ClearIcon', '[data-clear-icon]', function () {
            var i = parseInt(jQuery(this).attr('data-clear-icon'), 10);
            var inp = document.getElementById('service' + i + '_icon');
            var prev = document.getElementById('icon_preview_' + i);
            if (inp) { inp.value = ''; jQuery(inp).trigger('input'); }
            if (prev) prev.className = 'fa fa-icons';
        });

        jQuery('#z26IconCats').off('click.z26Cat').on('click.z26Cat', 'button', function () {
            curCat = parseInt(jQuery(this).attr('data-cat'), 10);
            jQuery('#z26IconCats button').removeClass('btn-primary active').addClass('btn-outline-secondary');
            jQuery(this).removeClass('btn-outline-secondary').addClass('btn-primary active');
            applyIconFilter();
        });

        jQuery('#z26IconSearch').off('input.z26Search').on('input.z26Search', applyIconFilter);

        jQuery('#z26IconGrid').off('click.z26IconBtn').on('click.z26IconBtn', '.z26-icon-btn', function () {
            var cls = String(jQuery(this).attr('data-icon-cls'));
            var inp = document.getElementById('service' + currentIconIdx + '_icon');
            var prev = document.getElementById('icon_preview_' + currentIconIdx);
            if (inp) { inp.value = cls; jQuery(inp).trigger('input'); }
            if (prev) prev.className = cls;
            jQuery('#z26IconModalPreview').attr('class', cls);
            jQuery('#z26IconModalCode').text(cls);
            jQuery('#z26IconGrid .z26-icon-btn').removeClass('active');
            jQuery(this).addClass('active');
            bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        });

        jQuery('#z26HomeForm').off('submit.z26Form').on('submit.z26Form', function () {
            window.z26SyncAboutEditor();
            jQuery('[data-z26-submit]').prop('disabled', true);
        });
    }

    if (typeof jQuery !== 'undefined') {
        jQuery(initZ26HomeUI);
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initZ26HomeUI);
    } else {
        initZ26HomeUI();
    }
})();
</script>

<?php
\zapcms\support\Asset::library('summernote');
\zapcms\services\Editor::instance()->create('#z26_about_editor', [
    'height'       => 360,
    'image_upload' => 'zapSendFile',
    'upload_url'   => url_action('Upload@image'),
]);
