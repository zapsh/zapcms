<?php
defined('IN_ZAPCMS_ADMIN') or die('No permission');

/**
 * basic 主题 · 首页设置
 * 模块标签：服务项目 / 关于我们 / 精选产品 / 最新动态
 * 所有配置统一存于 options 表（basic_home.*），通过 Option::upsert 原子写入并清理缓存。
 */

use zap\DB;
use zap\http\Response;
use zap\facades\Cache;

if (!function_exists('basic_home_admin_clear_cache')) {
    function basic_home_admin_clear_cache(): void
    {
        if (app()->has('options_basic_home')) {
            app()->delete('options_basic_home');
        }
        try { Cache::delete('_opts_basic_home'); } catch (\Throwable $e) {}
        try { Cache::delete('_opts_' . md5(serialize(['basic_home']))); } catch (\Throwable $e) {}
    }
}

if (!function_exists('basic_home_admin_icon_normalize')) {
    function basic_home_admin_icon_normalize(string $icon): string
    {
        $clean = trim(preg_replace('/[^a-zA-Z0-9 _-]/', '', $icon));
        $clean = (string) preg_replace('/\s+/', ' ', $clean);
        if ($clean === '') return '';
        $clean = (string) preg_replace('/^(?:fa-solid|fa-regular|fa-brands|fa-light)\s+/i', 'fa ', $clean);
        if (stripos($clean, 'fa-') === 0) $clean = 'fa ' . $clean;
        $aliases = [
            'fa-gear' => 'fa-cog', 'fa-gears' => 'fa-cogs', 'fa-house' => 'fa-home',
            'fa-tv' => 'fa-television', 'fa-shield-halved' => 'fa-shield',
            'fa-lightbulb' => 'fa-lightbulb-o', 'fa-clock' => 'fa-clock-o',
            'fa-money-bill' => 'fa-money', 'fa-pen' => 'fa-pencil', 'fa-image' => 'fa-picture-o',
            'fa-magnifying-glass' => 'fa-search',
        ];
        return mb_substr(strtr($clean, $aliases), 0, 80);
    }
}

if (!function_exists('basic_home_admin_safe_url')) {
    function basic_home_admin_safe_url(string $url): string
    {
        $url = trim($url);
        if (preg_match('/^(?:javascript|vbscript|data)\s*:/i', $url)) {
            return '';
        }
        return mb_substr($url, 0, 255);
    }
}

if (!function_exists('basic_home_admin_cat_options')) {
    /**
     * 按 DFS 树序输出指定模型的分类下拉选项：[['id'=>int, 'label'=>string], ...]
     */
    function basic_home_admin_cat_options(string $mimeType): array
    {
        try {
            $rows = DB::table('node')->select('id', 'title', 'parent_id')
                ->where('node_type', 'category')->where('mime_type', $mimeType)
                ->orderBy('sort_order ASC, id ASC')->get(FETCH_ASSOC) ?: [];
            $byParent = [];
            foreach ($rows as $r) {
                $byParent[(int) ($r['parent_id'] ?? 0)][] = $r;
            }
            $out = [];
            $walk = static function (int $pid, int $depth) use (&$walk, $byParent, &$out): void {
                foreach ($byParent[$pid] ?? [] as $r) {
                    $out[] = [
                        'id'    => (int) $r['id'],
                        'label' => str_repeat('　', $depth) . (string) $r['title'],
                    ];
                    $walk((int) $r['id'], $depth + 1);
                }
            };
            $walk(0, 0);
            // 兜底孤立分类（父节点不在列表内）
            if (count($out) < count($rows)) {
                $seen = array_column($out, 'id');
                foreach ($rows as $r) {
                    if (!in_array((int) $r['id'], $seen, true)) {
                        $out[] = ['id' => (int) $r['id'], 'label' => (string) $r['title']];
                    }
                }
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }
}

$homeTabs = ['service', 'about', 'product', 'news'];
$activeTab = (string) req()->get('tab', 'service');
if (!in_array($activeTab, $homeTabs, true)) $activeTab = 'service';

// ============ POST 保存逻辑（保存成功后 PRG 重定向回到对应模块标签） ============
if (req()->isPost()) {
    $postedTab = (string) req()->post('active_tab', 'service');
    if (!in_array($postedTab, $homeTabs, true)) $postedTab = 'service';
    $activeTab = $postedTab;

    $save = static function (string $key, string $value): void {
        \zapcms\services\Option::upsert('basic_home.' . $key, $value);
    };
    $saveBool = static function (string $key) use ($save): void {
        $save($key, (string) req()->post($key, '0') === '1' ? '1' : '0');
    };
    $saveStr = static function (string $key, int $maxLen = 500) use ($save): void {
        $save($key, mb_substr(trim((string) req()->post($key, '')), 0, $maxLen));
    };

    // 1. 服务项目
    $saveBool('service_enabled');
    $saveStr('service_title', 120);
    $saveStr('service_subtitle', 120);
    for ($i = 1; $i <= 6; $i++) {
        $save("service{$i}_icon", basic_home_admin_icon_normalize((string) req()->post("service{$i}_icon", '')));
        $save("service{$i}_title", mb_substr(trim((string) req()->post("service{$i}_title", '')), 0, 200));
        $save("service{$i}_content", mb_substr(trim((string) req()->post("service{$i}_content", '')), 0, 2000));
    }

    // 2. 关于我们
    $saveBool('about_enabled');
    $saveStr('about_title', 120);
    $saveStr('about_subtitle', 120);
    $save('about_image', basic_home_admin_safe_url((string) req()->post('about_image', '')));
    $save('about_more_url', basic_home_admin_safe_url((string) req()->post('about_more_url', '')));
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
    $save('product_more_url', basic_home_admin_safe_url((string) req()->post('product_more_url', '')));

    // 4. 最新动态
    $saveBool('news_enabled');
    $saveStr('news_title', 120);
    $saveStr('news_subtitle', 120);
    $save('news_limit', (string) max(1, min(12, (int) req()->post('news_limit', 4))));
    $save('news_cid', (string) max(0, (int) req()->post('news_cid', 0)));
    $newsOrder = (string) req()->post('news_orderby', 'new');
    $save('news_orderby', in_array($newsOrder, ['new', 'hits', 'top'], true) ? $newsOrder : 'new');
    $saveStr('news_more_text', 60);
    $save('news_more_url', basic_home_admin_safe_url((string) req()->post('news_more_url', '')));

    basic_home_admin_clear_cache();

    $resp = Response::redirect(url_action('theme@settings', ['page' => '_settings', 'tab' => $activeTab]))
        ->with('success', '首页设置已保存');
    $resp->send();
    exit;
}

// ============ 读取当前值（带历史一致的默认值，兼容首次保存前未入库的新键） ============
$esc = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$serviceEnabled  = option('basic_home.service_enabled', '1') !== '0' ? '1' : '0';
$svcTitle        = (string) option('basic_home.service_title', '服务项目');
$svcSubtitle     = (string) option('basic_home.service_subtitle', 'SERVICES');
$services = [];
$serviceFilled = 0;
for ($i = 1; $i <= 6; $i++) {
    $icon = basic_home_admin_icon_normalize((string) option("basic_home.service{$i}_icon", ''));
    $title = (string) option("basic_home.service{$i}_title", '');
    if (trim($title) !== '') $serviceFilled++;
    $services[$i] = [
        'icon'    => $icon,
        'title'   => $title,
        'content' => (string) option("basic_home.service{$i}_content", ''),
    ];
}

$aboutEnabled  = option('basic_home.about_enabled', '1') !== '0' ? '1' : '0';
$aboutTitle    = (string) option('basic_home.about_title', '关于我们');
$aboutSubtitle = (string) option('basic_home.about_subtitle', 'ABOUT US');
$aboutImage    = (string) option('basic_home.about_image', '');
$aboutMoreUrl  = (string) option('basic_home.about_more_url', '');
$aboutUs       = (string) option('basic_home.about_us', '');

$productEnabled  = option('basic_home.product_enabled', '1') !== '0' ? '1' : '0';
$productTitle    = (string) option('basic_home.product_title', '精选产品');
$productSubtitle = (string) option('basic_home.product_subtitle', 'FEATURED PRODUCTS');
$productLimit    = max(1, min(12, (int) option('basic_home.product_limit', 4)));
$productCid      = max(0, (int) option('basic_home.product_cid', 0));
$productOrderby  = (string) option('basic_home.product_orderby', 'hits');
if (!in_array($productOrderby, ['hits', 'top', 'new'], true)) $productOrderby = 'hits';
$productMoreText = (string) option('basic_home.product_more_text', '查看全部');
$productMoreUrl  = (string) option('basic_home.product_more_url', '');

$newsEnabled  = option('basic_home.news_enabled', '1') !== '0' ? '1' : '0';
$newsTitle    = (string) option('basic_home.news_title', '最新动态');
$newsSubtitle = (string) option('basic_home.news_subtitle', 'LATEST NEWS');
$newsLimit    = max(1, min(12, (int) option('basic_home.news_limit', 4)));
$newsCid      = max(0, (int) option('basic_home.news_cid', 0));
$newsOrderby  = (string) option('basic_home.news_orderby', 'new');
if (!in_array($newsOrderby, ['new', 'hits', 'top'], true)) $newsOrderby = 'new';
$newsMoreText = (string) option('basic_home.news_more_text', '查看全部');
$newsMoreUrl  = (string) option('basic_home.news_more_url', '');

$productCats = basic_home_admin_cat_options('product');
$articleCats = basic_home_admin_cat_options('article');

// 双端兼容的图标库（已校验同时存在于后台 FA6 与前台 FA4.7）
$iconGroups = [
    ['name' => '科技开发', 'icons' => ['code', 'cubes', 'cube', 'laptop', 'mobile', 'desktop', 'television', 'database', 'server', 'microchip', 'sitemap', 'plug', 'wifi', 'signal', 'bug', 'cloud-upload', 'cloud-download', 'terminal']],
    ['name' => '云与安全', 'icons' => ['cloud', 'shield', 'lock', 'unlock', 'key', 'user-secret', 'check-circle', 'eye', 'ban']],
    ['name' => '数据与洞察', 'icons' => ['line-chart', 'bar-chart', 'pie-chart', 'bullseye', 'crosshairs', 'search']],
    ['name' => '商务与营销', 'icons' => ['briefcase', 'building', 'industry', 'shopping-cart', 'shopping-bag', 'credit-card', 'yen', 'dollar', 'calculator', 'trophy', 'bullhorn']],
    ['name' => '工具与创意', 'icons' => ['cog', 'cogs', 'wrench', 'magic', 'paint-brush', 'pencil', 'edit', 'scissors', 'sliders']],
    ['name' => '通用与场景', 'icons' => ['heart', 'star', 'globe', 'rocket', 'users', 'user', 'comments', 'envelope', 'phone', 'paper-plane', 'bell', 'calendar', 'map-marker', 'compass', 'gift', 'diamond', 'camera', 'film', 'music', 'headphones', 'leaf', 'tree', 'coffee', 'gamepad', 'bookmark', 'flag', 'tags', 'folder-open', 'file-text', 'book', 'graduation-cap', 'medkit', 'heartbeat', 'plane', 'car', 'truck']],
];

$aboutThumbPlaceholder = \zapcms\helpers\ThumbHelper::thumb('', 320, 200);
$aboutAutoImg = '';
if (preg_match('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $aboutUs, $mAboutImg)) {
    $aboutAutoImg = html_entity_decode($mAboutImg[1], ENT_QUOTES, 'UTF-8');
}
$aboutPreviewImg = $aboutImage !== '' ? $aboutImage : ($aboutAutoImg !== '' ? $aboutAutoImg : $aboutThumbPlaceholder);
$formAction = url_action('theme@settings', ['page' => '_settings']);
?>
<style>
.bs-home-cfg { color: var(--bs-body-color); }
.bs-home-cfg .card { border-radius: .85rem !important; }
.bs-home-cfg .card-header { background: var(--bs-body-bg) !important; border-bottom: 1px solid var(--bs-border-color) !important; }
.bs-home-hd-ic {
    width: 34px; height: 34px; border-radius: .65rem; display: inline-flex; align-items: center; justify-content: center;
    background: rgba(13,110,253,.1); color: #0d6efd; font-size: .95rem; flex-shrink: 0;
}
.bs-home-cfg .btn-success { background: #0d6efd !important; border-color: #0d6efd !important; }
.bs-home-tabs { gap: .35rem; border-bottom: 1px solid var(--bs-border-color); padding: 0 .25rem; flex-wrap: wrap; }
.bs-home-tabs .nav-item { margin-bottom: -1px; }
.bs-home-tabs .nav-link {
    color: var(--bs-secondary-color); border: 1px solid transparent; border-bottom-color: transparent;
    border-radius: .55rem .55rem 0 0; font-size: .86rem; font-weight: 500; padding: .6rem 1rem;
    background: transparent; white-space: nowrap;
}
.bs-home-tabs .nav-link:hover { color: #0d6efd; background: rgba(13,110,253,.04); }
.bs-home-tabs .nav-link.active {
    color: #0d6efd; background: var(--bs-body-bg); border-color: var(--bs-border-color);
    border-bottom-color: var(--bs-body-bg); font-weight: 600; box-shadow: 0 -1px 0 #0d6efd inset;
}
.bs-home-tab-body { border: 1px solid var(--bs-border-color); border-top: 0; border-radius: 0 0 .75rem .75rem; padding: 1.15rem; background: var(--bs-body-bg); }
.bs-mod-bar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .6rem;
    padding: .7rem .95rem; border-radius: .65rem; background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color); margin-bottom: 1rem;
}
.bs-mod-bar-title { font-weight: 600; font-size: .92rem; display: flex; align-items: center; gap: .5rem; }
.bs-mod-bar-title i { color: #0d6efd; }
.bs-panel { border: 1px solid var(--bs-border-color); border-radius: .7rem; background: var(--bs-body-bg); padding: .95rem 1rem; }
.bs-panel + .bs-panel { margin-top: .85rem; }
.bs-panel-label { font-size: .78rem; font-weight: 600; color: var(--bs-secondary-color); margin-bottom: .7rem; display: flex; align-items: center; gap: .35rem; }
.bs-panel-label i { color: #0d6efd; font-size: .78rem; }
.bs-label { font-size: .8rem; font-weight: 500; color: var(--bs-body-color); margin-bottom: .3rem; display: block; }
.bs-help { font-size: .74rem; color: var(--bs-secondary-color); margin-top: .28rem; line-height: 1.5; }
.bs-tip-line {
    font-size: .78rem; color: var(--bs-secondary-color); background: var(--bs-tertiary-bg);
    border-radius: .55rem; padding: .5rem .8rem; margin-top: .85rem; line-height: 1.55;
}
.bs-tip-line i { color: #0d6efd; margin-right: .35rem; }
.bs-svc-item { border: 1px solid var(--bs-border-color); border-radius: .75rem; overflow: hidden; background: var(--bs-body-bg); height: 100%; transition: border-color .15s, box-shadow .15s; }
.bs-svc-item:focus-within { border-color: rgba(13,110,253,.45); box-shadow: 0 0 0 3px rgba(13,110,253,.06); }
.bs-svc-item-head { display: flex; align-items: center; gap: .55rem; padding: .55rem .85rem; background: var(--bs-tertiary-bg); border-bottom: 1px solid var(--bs-border-color); }
.bs-svc-num { background: rgba(13,110,253,.12); color: #0d6efd; font-weight: 700; font-size: .76rem; border-radius: .4rem; padding: .15rem .45rem; min-width: 28px; text-align: center; }
.bs-svc-live-title { font-weight: 600; font-size: .85rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; min-width: 0; }
.bs-svc-state { font-size: .68rem; font-weight: 500; padding: .2rem .5rem; border-radius: 999px; flex-shrink: 0; }
.bs-svc-state.on { background: rgba(16,185,129,.13); color: #0ca678; }
.bs-svc-state.off { background: rgba(108,117,125,.14); color: var(--bs-secondary-color); }
.bs-svc-item-body { padding: .8rem .85rem .85rem; }
.bs-icon-tile {
    width: 46px; height: 38px; border-radius: .5rem; background: rgba(13,110,253,.08);
    border: 1px solid rgba(13,110,253,.16); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center;
    font-size: 1.05rem; flex-shrink: 0;
}
.bs-about-preview { border: 1px dashed var(--bs-border-color); border-radius: .6rem; background: var(--bs-tertiary-bg); padding: .5rem; text-align: center; }
.bs-about-preview img { max-height: 132px; width: 100%; object-fit: contain; border-radius: .4rem; background: #fff; }
.btn-check:checked + .bs-order-card { background: rgba(13,110,253,.07); border-color: #0d6efd !important; color: #0d6efd; }
.bs-order-card { text-align: left; border-radius: .6rem !important; padding: .6rem .75rem !important; background: var(--bs-body-bg) !important; color: var(--bs-body-color) !important; border-color: var(--bs-border-color) !important; }
.btn-check:checked + .bs-order-card { background: rgba(13,110,253,.07) !important; color: #0d6efd !important; border-color: #0d6efd !important; }
.bs-order-card strong { display: block; font-size: .82rem; font-weight: 600; margin-bottom: 2px; }
.bs-order-card span { font-size: .72rem; color: var(--bs-secondary-color); font-weight: 400; }
.bs-home-footer { border-top: 1px solid var(--bs-border-color); background: var(--bs-body-bg) !important; padding: .75rem 1.15rem !important; }
.bs-icon-modal-grid { max-height: 52vh; overflow-y: auto; }
#bsIconGrid { display: grid; grid-template-columns: repeat(auto-fill, minmax(92px, 1fr)); gap: .45rem; padding: .15rem; }
#bsIconGrid .bs-icon-btn { display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; height: 62px; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .5rem; padding: .35rem .25rem; text-align: center; cursor: pointer; box-shadow: none; transition: border-color .12s, background-color .12s, color .12s; }
#bsIconGrid .bs-icon-btn:hover, #bsIconGrid .bs-icon-btn.active { border-color: #0d6efd; background: rgba(13,110,253,.08); color: #0d6efd; }
#bsIconGrid .bs-icon-btn.active { box-shadow: 0 0 0 1px #0d6efd; }
#bsIconGrid .bs-icon-btn i { display: block; font-size: 1.15rem; height: 22px; line-height: 22px; }
#bsIconGrid .bs-icon-btn small { display: block; max-width: 100%; font-size: .64rem; line-height: 1.2; color: var(--bs-secondary-color); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 4px; }
.bs-icon-cat-btns .btn { font-size: .74rem; border-radius: 999px; }
</style>

<div class="bs-home-cfg">
<form id="homeSettingsForm" method="post" action="<?php echo $esc($formAction); ?>">
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
    <input type="hidden" name="active_tab" id="active_tab" value="<?php echo $esc($activeTab); ?>">

    <div class="card shadow-none">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="bs-home-hd-ic"><i class="fa-solid fa-house-chimney"></i></span>
                    <div>
                        <h5 class="card-title mb-0">首页模块设置</h5>
                        <div class="text-muted mt-1" style="font-size:.75rem;">配置首页各展示模块的显示开关、标题文案与数据来源，保存后前台立即生效</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?php echo base_url('/'); ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>查看首页
                    </a>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3" data-bs-home-submit>
                        <i class="fa-solid fa-floppy-disk me-1"></i>保存设置
                    </button>
                </div>
            </div>
        </div>

        <div class="card-body pb-0">
            <ul class="nav nav-tabs bs-home-tabs" id="homeSettingTabs" role="tablist">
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

        <div class="card-body pt-0">
            <div class="tab-content bs-home-tab-body">

                <!-- ============ Tab 1：服务项目 ============ -->
                <div class="tab-pane fade<?php echo $activeTab === 'service' ? ' show active' : ''; ?>" id="pane-service" role="tabpanel" aria-labelledby="tab-service">
                    <div class="bs-mod-bar">
                        <div class="bs-mod-bar-title"><i class="fa-solid fa-cubes"></i>服务项目模块</div>
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="service_enabled" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="service_enabled" name="service_enabled" value="1" <?php echo $serviceEnabled === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="service_enabled">在首页显示此模块</label>
                        </div>
                    </div>

                    <div class="bs-panel">
                        <div class="bs-panel-label"><i class="fa-solid fa-heading"></i>区块标题</div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="service_title">主标题</label>
                                <input type="text" class="form-control form-control-sm" name="service_title" id="service_title" value="<?php echo $esc($svcTitle); ?>" placeholder="服务项目">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="service_subtitle">英文眉标（显示在主标题上方）</label>
                                <input type="text" class="form-control form-control-sm" name="service_subtitle" id="service_subtitle" value="<?php echo $esc($svcSubtitle); ?>" placeholder="SERVICES">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 mb-2 px-1">
                        <span class="small fw-semibold">服务卡片列表 <span class="text-muted fw-normal">（6 个位置）</span></span>
                        <span class="text-muted" style="font-size:.76rem;" id="svcFilledSummary">已配置 <?php echo $serviceFilled; ?> / 6 项，标题留空的项目不会在首页显示</span>
                    </div>

                    <div class="row g-3">
                        <?php for ($i = 1; $i <= 6; $i++): $s = $services[$i]; $iconPreview = $s['icon'] !== '' ? $s['icon'] : 'fa fa-cube'; ?>
                        <div class="col-12 col-md-6">
                            <div class="bs-svc-item" data-svc-card="<?php echo $i; ?>">
                                <div class="bs-svc-item-head">
                                    <span class="bs-svc-num"><?php echo str_pad((string)$i, 2, '0', STR_PAD_LEFT); ?></span>
                                    <span class="bs-svc-live-title" data-live-title="<?php echo $i; ?>"><?php echo $esc($s['title'] !== '' ? $s['title'] : '未填写标题（首页隐藏）'); ?></span>
                                    <span class="bs-svc-state <?php echo trim($s['title']) !== '' ? 'on' : 'off'; ?>" data-svc-state="<?php echo $i; ?>"><?php echo trim($s['title']) !== '' ? '显示中' : '已隐藏'; ?></span>
                                </div>
                                <div class="bs-svc-item-body">
                                    <label class="bs-label">图标</label>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="bs-icon-tile"><i class="<?php echo $esc($iconPreview); ?>" id="icon_preview_<?php echo $i; ?>"></i></span>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control font-monospace service-icon-input" name="service<?php echo $i; ?>_icon"
                                                   id="service<?php echo $i; ?>_icon" data-icon-input="<?php echo $i; ?>"
                                                   value="<?php echo $esc($s['icon']); ?>" placeholder="fa fa-code">
                                            <button class="btn btn-outline-primary text-nowrap" type="button" data-pick-icon="<?php echo $i; ?>">
                                                <i class="fa-solid fa-icons me-1"></i>选择图标
                                            </button>
                                            <button class="btn btn-outline-secondary" type="button" data-clear-icon="<?php echo $i; ?>" title="清除图标" aria-label="清除图标">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <label class="bs-label" for="service<?php echo $i; ?>_title">标题</label>
                                        <input type="text" class="form-control form-control-sm service-title-input" name="service<?php echo $i; ?>_title"
                                               id="service<?php echo $i; ?>_title" data-title-input="<?php echo $i; ?>"
                                               value="<?php echo $esc($s['title']); ?>" placeholder="例如：软件开发与定制服务" maxlength="200">
                                    </div>
                                    <div class="mb-0">
                                        <label class="bs-label" for="service<?php echo $i; ?>_content">描述</label>
                                        <textarea class="form-control form-control-sm" name="service<?php echo $i; ?>_content"
                                                  id="service<?php echo $i; ?>_content" rows="3"
                                                  placeholder="简要说明该项服务的内容与优势，建议控制在 60 字以内"><?php echo $esc($s['content']); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                    <div class="bs-tip-line"><i class="fa-solid fa-circle-info"></i>图标库已做前后台兼容适配，所选图标在前台卡片中可以正常显示；建议图标风格保持统一（实心线条风格）。</div>
                </div>

                <!-- ============ Tab 2：关于我们 ============ -->
                <div class="tab-pane fade<?php echo $activeTab === 'about' ? ' show active' : ''; ?>" id="pane-about" role="tabpanel" aria-labelledby="tab-about">
                    <div class="bs-mod-bar">
                        <div class="bs-mod-bar-title"><i class="fa-solid fa-circle-info"></i>关于我们模块</div>
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="about_enabled" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="about_enabled" name="about_enabled" value="1" <?php echo $aboutEnabled === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="about_enabled">在首页显示此模块</label>
                        </div>
                    </div>

                    <div class="bs-panel">
                        <div class="bs-panel-label"><i class="fa-solid fa-heading"></i>标题信息</div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="about_title">主标题</label>
                                <input type="text" class="form-control form-control-sm" name="about_title" id="about_title" value="<?php echo $esc($aboutTitle); ?>" placeholder="关于我们">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="about_subtitle">英文眉标（留空则不显示）</label>
                                <input type="text" class="form-control form-control-sm" name="about_subtitle" id="about_subtitle" value="<?php echo $esc($aboutSubtitle); ?>" placeholder="ABOUT US">
                            </div>
                        </div>
                    </div>

                    <div class="bs-panel">
                        <div class="bs-panel-label"><i class="fa-solid fa-image"></i>配图与跳转链接</div>
                        <div class="row g-3 align-items-start">
                            <div class="col-12 col-lg-7">
                                <label class="bs-label">左侧配图</label>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bs-about-preview" style="width:190px; flex-shrink:0;">
                                        <img id="about_image_preview" src="<?php echo $esc($aboutPreviewImg); ?>" alt="关于我们配图预览">
                                    </div>
                                    <div class="d-flex flex-column align-items-start gap-2">
                                        <button type="button" class="btn btn-outline-primary btn-sm" data-zap-toggle="image" data-zap-target="#about_image_input|#about_image_preview">
                                            <i class="fa-regular fa-images me-1"></i>选择图片
                                        </button>
                                        <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0" id="aboutImageClearBtn">移除配图</button>
                                    </div>
                                </div>
                                <input type="hidden" name="about_image" id="about_image_input" value="<?php echo $esc($aboutImage); ?>">
                                <div class="bs-help">建议尺寸 600×420 左右；若留空，系统会自动提取下方正文中插入的第一张图片作为配图。</div>
                            </div>
                            <div class="col-12 col-lg-5">
                                <label class="bs-label" for="about_more_url">「了解更多」跳转链接</label>
                                <input type="text" class="form-control form-control-sm" name="about_more_url" id="about_more_url" value="<?php echo $esc($aboutMoreUrl); ?>" placeholder="留空自动取顶部菜单链接">
                                <div class="bs-help">可填写站内相对路径（如 /about.html）或完整 URL。留空时自动匹配顶部菜单中的「公司简介 / 关于我们」链接；找不到匹配菜单则不显示按钮。</div>
                            </div>
                        </div>
                    </div>

                    <div class="bs-panel">
                        <div class="bs-panel-label"><i class="fa-solid fa-align-left"></i>正文内容（支持富文本）</div>
                        <textarea id="about_us_editor" name="about_us" class="form-control summernote"><?php echo $esc($aboutUs); ?></textarea>
                        <div class="bs-help">正文过长时前台会自动折叠并提供「展开更多」按钮；正文中的第一张图片会自动从正文中移出并作为左侧配图，避免重复显示。</div>
                    </div>
                </div>

                <!-- ============ Tab 3：精选产品 ============ -->
                <div class="tab-pane fade<?php echo $activeTab === 'product' ? ' show active' : ''; ?>" id="pane-product" role="tabpanel" aria-labelledby="tab-product">
                    <div class="bs-mod-bar">
                        <div class="bs-mod-bar-title"><i class="fa-solid fa-bag-shopping"></i>精选产品模块</div>
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="product_enabled" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="product_enabled" name="product_enabled" value="1" <?php echo $productEnabled === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="product_enabled">在首页显示此模块</label>
                        </div>
                    </div>

                    <div class="bs-panel">
                        <div class="bs-panel-label"><i class="fa-solid fa-heading"></i>标题与「查看全部」按钮</div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="product_title">主标题</label>
                                <input type="text" class="form-control form-control-sm" name="product_title" id="product_title" value="<?php echo $esc($productTitle); ?>" placeholder="精选产品">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="product_subtitle">英文眉标（留空则不显示）</label>
                                <input type="text" class="form-control form-control-sm" name="product_subtitle" id="product_subtitle" value="<?php echo $esc($productSubtitle); ?>" placeholder="FEATURED PRODUCTS">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="product_more_text">按钮文字</label>
                                <input type="text" class="form-control form-control-sm" name="product_more_text" id="product_more_text" value="<?php echo $esc($productMoreText); ?>" placeholder="查看全部">
                                <div class="bs-help">留空则不显示右上角按钮。</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="product_more_url">按钮跳转链接</label>
                                <input type="text" class="form-control form-control-sm" name="product_more_url" id="product_more_url" value="<?php echo $esc($productMoreUrl); ?>" placeholder="留空自动取产品中心链接">
                                <div class="bs-help">留空时自动使用顶部菜单或产品根分类的链接。</div>
                            </div>
                        </div>
                    </div>

                    <div class="bs-panel">
                        <div class="bs-panel-label"><i class="fa-solid fa-filter"></i>数据来源与展示规则</div>
                        <div class="row g-3">
                            <div class="col-12 col-md-5">
                                <label class="bs-label" for="product_cid">来源产品分类</label>
                                <select class="form-select form-select-sm" name="product_cid" id="product_cid">
                                    <option value="0" <?php echo $productCid === 0 ? 'selected' : ''; ?>>全部产品（不限分类）</option>
                                    <?php foreach ($productCats as $c): ?>
                                    <option value="<?php echo (int) $c['id']; ?>" <?php echo $productCid === (int) $c['id'] ? 'selected' : ''; ?>><?php echo $esc($c['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="bs-help">选择分类后会同时包含其下级子分类中的产品。</div>
                            </div>
                            <div class="col-12 col-md-7">
                                <label class="bs-label" for="product_limit">展示数量</label>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" class="form-control form-control-sm" style="max-width:120px;" name="product_limit" id="product_limit" min="1" max="12" value="<?php echo $productLimit; ?>">
                                    <span class="bs-help mt-0">范围 1–12 个；每行排 4 个卡片，建议填 4、8 或 12。</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="bs-label">排序方式</label>
                                <div class="row g-2">
                                    <?php foreach ([['hits', '浏览量优先', '先展示热门高点击的产品'], ['top', '置顶优先', '列表置顶的产品排最前'], ['new', '最新发布', '按发布时间从新到旧']] as [$val, $t, $d]): ?>
                                    <div class="col-12 col-md-4">
                                        <input type="radio" class="btn-check" name="product_orderby" id="pd_order_<?php echo $val; ?>" value="<?php echo $val; ?>" <?php echo $productOrderby === $val ? 'checked' : ''; ?>>
                                        <label class="btn bs-order-card w-100" for="pd_order_<?php echo $val; ?>"><strong><?php echo $t; ?></strong><span><?php echo $d; ?></span></label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bs-tip-line"><i class="fa-solid fa-circle-info"></i>卡片样式沿用当前主题设计：自动展示产品封面、分类角标、标题、简介、价格与「详情」链接；当来源分类下没有已发布产品时，该区块自动隐藏。</div>
                </div>

                <!-- ============ Tab 4：最新动态 ============ -->
                <div class="tab-pane fade<?php echo $activeTab === 'news' ? ' show active' : ''; ?>" id="pane-news" role="tabpanel" aria-labelledby="tab-news">
                    <div class="bs-mod-bar">
                        <div class="bs-mod-bar-title"><i class="fa-solid fa-newspaper"></i>最新动态模块</div>
                        <div class="form-check form-switch mb-0">
                            <input type="hidden" name="news_enabled" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="news_enabled" name="news_enabled" value="1" <?php echo $newsEnabled === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="news_enabled">在首页显示此模块</label>
                        </div>
                    </div>

                    <div class="bs-panel">
                        <div class="bs-panel-label"><i class="fa-solid fa-heading"></i>标题与「查看全部」按钮</div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="news_title">主标题</label>
                                <input type="text" class="form-control form-control-sm" name="news_title" id="news_title" value="<?php echo $esc($newsTitle); ?>" placeholder="最新动态">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="news_subtitle">英文眉标（留空则不显示）</label>
                                <input type="text" class="form-control form-control-sm" name="news_subtitle" id="news_subtitle" value="<?php echo $esc($newsSubtitle); ?>" placeholder="LATEST NEWS">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="news_more_text">按钮文字</label>
                                <input type="text" class="form-control form-control-sm" name="news_more_text" id="news_more_text" value="<?php echo $esc($newsMoreText); ?>" placeholder="查看全部">
                                <div class="bs-help">留空则不显示右上角按钮。</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="bs-label" for="news_more_url">按钮跳转链接</label>
                                <input type="text" class="form-control form-control-sm" name="news_more_url" id="news_more_url" value="<?php echo $esc($newsMoreUrl); ?>" placeholder="留空自动取新闻中心链接">
                                <div class="bs-help">留空时自动使用顶部菜单中的「新闻中心」链接。</div>
                            </div>
                        </div>
                    </div>

                    <div class="bs-panel">
                        <div class="bs-panel-label"><i class="fa-solid fa-filter"></i>数据来源与展示规则</div>
                        <div class="row g-3">
                            <div class="col-12 col-md-5">
                                <label class="bs-label" for="news_cid">来源新闻分类</label>
                                <select class="form-select form-select-sm" name="news_cid" id="news_cid">
                                    <option value="0" <?php echo $newsCid === 0 ? 'selected' : ''; ?>>全部新闻文章（不限分类）</option>
                                    <?php foreach ($articleCats as $c): ?>
                                    <option value="<?php echo (int) $c['id']; ?>" <?php echo $newsCid === (int) $c['id'] ? 'selected' : ''; ?>><?php echo $esc($c['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="bs-help">仅显示所选文章模型分类（含下级子分类）中的已发布文章。</div>
                            </div>
                            <div class="col-12 col-md-7">
                                <label class="bs-label" for="news_limit">展示数量</label>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" class="form-control form-control-sm" style="max-width:120px;" name="news_limit" id="news_limit" min="1" max="12" value="<?php echo $newsLimit; ?>">
                                    <span class="bs-help mt-0">范围 1–12 篇；每行排 4 个卡片，建议填 4、8 或 12。</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="bs-label">排序方式</label>
                                <div class="row g-2">
                                    <?php foreach ([['new', '最新发布', '按发布时间从新到旧'], ['hits', '浏览量优先', '优先展示阅读量高的新闻'], ['top', '置顶优先', '列表置顶的文章排最前']] as [$val, $t, $d]): ?>
                                    <div class="col-12 col-md-4">
                                        <input type="radio" class="btn-check" name="news_orderby" id="news_order_<?php echo $val; ?>" value="<?php echo $val; ?>" <?php echo $newsOrderby === $val ? 'checked' : ''; ?>>
                                        <label class="btn bs-order-card w-100" for="news_order_<?php echo $val; ?>"><strong><?php echo $t; ?></strong><span><?php echo $d; ?></span></label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bs-tip-line"><i class="fa-solid fa-circle-info"></i>卡片自动展示封面图、标题、摘要（无摘要时截取正文前 50 字）和发布日期；来源分类下无已发布文章时，该区块自动隐藏。</div>
                </div>

            </div>
        </div>

        <div class="card-footer bs-home-footer d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span class="text-muted" style="font-size:.76rem;"><i class="fa-solid fa-circle-check me-1 text-success"></i>四个模块的设置会一起保存；未保存的修改在刷新页面后不会生效。</span>
            <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4" data-bs-home-submit>
                <i class="fa-solid fa-floppy-disk me-1"></i>保存全部首页设置
            </button>
        </div>
    </div>
</form>
</div>

<!-- ============ 图标选择弹窗（FA4 前台兼容图标） ============ -->
<div class="modal fade" id="bsSvcIconModal" tabindex="-1" aria-labelledby="bsSvcIconModalLabel" aria-hidden="true" data-bs-backdrop="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <div>
                    <h6 class="modal-title mb-0" id="bsSvcIconModalLabel">选择服务图标</h6>
                    <small class="text-muted">图标已适配前台显示，点击即可选中</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body">
                <div class="input-group input-group-sm mb-2">
                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="bsIconSearch" class="form-control" placeholder="搜索图标英文关键词，如 code、cloud、cart、shield..." autocomplete="off">
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2 bs-icon-cat-btns" id="bsIconCats">
                    <button type="button" class="btn btn-primary active" data-cat="-1">全部</button>
                    <?php foreach ($iconGroups as $gi => $g): ?>
                    <button type="button" class="btn btn-outline-secondary" data-cat="<?php echo $gi; ?>"><?php echo $esc($g['name']); ?></button>
                    <?php endforeach; ?>
                </div>
                <div id="bsIconGrid">
                    <?php foreach ($iconGroups as $gi => $g): foreach ($g['icons'] as $ic): ?>
                    <div data-icon-cell="<?php echo $gi; ?>" data-icon-name="<?php echo $esc($ic); ?>">
                        <button type="button" class="bs-icon-btn" data-icon-cls="fa fa-<?php echo $esc($ic); ?>" title="fa fa-<?php echo $esc($ic); ?>">
                            <i class="fa fa-<?php echo $esc($ic); ?>"></i>
                            <small><?php echo $esc($ic); ?></small>
                        </button>
                    </div>
                    <?php endforeach; endforeach; ?>
                </div>
                <div class="text-muted text-center py-4 small d-none" id="bsIconEmpty">没有匹配的图标，换个关键词试试</div>
            </div>
            <div class="modal-footer py-2 justify-content-between">
                <div class="small d-flex align-items-center gap-2">
                    <span class="text-muted">当前图标：</span>
                    <span class="bs-icon-tile" style="height:28px;width:30px;font-size:.85rem;"><i class="fa fa-code" id="bsIconModalPreview"></i></span>
                    <code class="small" id="bsIconModalCode"></code>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">取消</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function syncAboutEditor() {
        if (typeof jQuery === 'undefined') return;
        var $t = jQuery('#about_us_editor');
        if ($t.length && $t.next('.note-editor').length) {
            $t.val($t.summernote('code'));
        }
    }
    window.syncAboutEditor = syncAboutEditor;

    function initHomeSettingsUI() {
        if (typeof jQuery === 'undefined') return;
        var $ = jQuery;

        // 把弹窗移到 body 末尾，避免被卡片 overflow:hidden 或定位上下文影响
        var modalEl = document.getElementById('bsSvcIconModal');
        if (modalEl && modalEl.parentNode !== document.body) {
            document.body.appendChild(modalEl);
        }

        // 标签页切换同步 URL 与隐藏字段（刷新/保存后留在当前模块标签）
        $(document).off('shown.bs.tab.bsHomeTabs', '#homeSettingTabs [data-bs-toggle="tab"]')
            .on('shown.bs.tab.bsHomeTabs', '#homeSettingTabs [data-bs-toggle="tab"]', function (e) {
                var map = { '#pane-service': 'service', '#pane-about': 'about', '#pane-product': 'product', '#pane-news': 'news' };
                var tabKey = map[e.target.getAttribute('data-bs-target') || ''] || 'service';
                $('#active_tab').val(tabKey);
                try {
                    var url = new URL(window.location.href);
                    url.searchParams.set('page', '_settings');
                    url.searchParams.set('tab', tabKey);
                    window.history.replaceState(null, '', url.toString());
                } catch (err) {}
            });

        // 服务项目实时标题与显示状态预览
        $(document).off('input.bsSvcTitle', '.service-title-input')
            .on('input.bsSvcTitle', '.service-title-input', function () {
                var i = $(this).data('title-input');
                var t = $.trim($(this).val());
                $('[data-live-title="' + i + '"]').text(t !== '' ? t : '未填写标题（首页隐藏）');
                var st = $('[data-svc-state="' + i + '"]');
                st.toggleClass('on', t !== '').toggleClass('off', t === '').text(t !== '' ? '显示中' : '已隐藏');
                updateFilledSummary();
            });
        function updateFilledSummary() {
            var n = 0;
            $('.service-title-input').each(function () { if ($.trim($(this).val()) !== '') n++; });
            $('#svcFilledSummary').text('已配置 ' + n + ' / 6 项，标题留空的项目不会在首页显示');
        }

        // 图标输入实时预览（自动兼容 fa-solid 前缀显示）
        $(document).off('input.bsSvcIcon change.bsSvcIcon', '.service-icon-input')
            .on('input.bsSvcIcon change.bsSvcIcon', '.service-icon-input', function () {
                var i = $(this).data('icon-input');
                var cls = String($(this).val() || '').trim().replace(/^(?:fa-solid|fa-regular)\s+/i, 'fa ');
                $('#icon_preview_' + i).attr('class', cls !== '' ? cls : 'fa fa-cube');
            });

        // 内置图标选择弹窗
        var currentIconIdx = 1;
        var curCat = -1;

        function applyIconFilter() {
            var kw = $.trim($('#bsIconSearch').val() || '').toLowerCase();
            var visible = 0;
            $('[data-icon-cell]').each(function () {
                var cell = $(this);
                var catOk = (curCat === -1 || String(cell.data('icon-cell')) === String(curCat));
                var nameOk = (kw === '' || String(cell.data('icon-name')).toLowerCase().indexOf(kw) !== -1);
                var show = catOk && nameOk;
                cell.toggle(show);
                if (show) visible++;
            });
            $('#bsIconEmpty').toggleClass('d-none', visible > 0);
        }

        $(document).off('click.bsPickIcon', '[data-pick-icon]').on('click.bsPickIcon', '[data-pick-icon]', function (e) {
            e.preventDefault();
            currentIconIdx = parseInt($(this).data('pick-icon'), 10) || 1;
            var curVal = $('#service' + currentIconIdx + '_icon').val() || '';
            $('#bsIconModalPreview').attr('class', curVal !== '' ? curVal : 'fa fa-cube');
            $('#bsIconModalCode').text(curVal || '未设置');
            $('#bsIconSearch').val('');
            curCat = -1;
            $('#bsIconCats button').removeClass('btn-primary active').addClass('btn-outline-secondary');
            $('#bsIconCats button[data-cat="-1"]').removeClass('btn-outline-secondary').addClass('btn-primary active');
            $('#bsIconGrid .bs-icon-btn').removeClass('active');
            $('#bsIconGrid .bs-icon-btn[data-icon-cls="' + curVal + '"]').addClass('active');
            applyIconFilter();
            if (typeof bootstrap !== 'undefined' && modalEl) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        });

        $(document).off('click.bsIconBtn', '#bsIconGrid .bs-icon-btn').on('click.bsIconBtn', '#bsIconGrid .bs-icon-btn', function () {
            var cls = String($(this).data('icon-cls'));
            var inp = document.getElementById('service' + currentIconIdx + '_icon');
            var prev = document.getElementById('icon_preview_' + currentIconIdx);
            if (inp) { inp.value = cls; $(inp).trigger('change'); }
            if (prev) { prev.className = cls; }
            $('#bsIconModalPreview').attr('class', cls);
            $('#bsIconModalCode').text(cls);
            $('#bsIconGrid .bs-icon-btn').removeClass('active');
            $(this).addClass('active');
            if (typeof bootstrap !== 'undefined' && modalEl) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
        });

        $(document).off('click.bsClearIcon', '[data-clear-icon]').on('click.bsClearIcon', '[data-clear-icon]', function () {
            var i = $(this).data('clear-icon');
            $('#service' + i + '_icon').val('').trigger('change');
            $('#icon_preview_' + i).attr('class', 'fa fa-cube');
        });

        $('#bsIconSearch').off('input.bsIconSearch').on('input.bsIconSearch', applyIconFilter);
        $('#bsIconCats button').off('click.bsIconCat').on('click.bsIconCat', function () {
            curCat = parseInt($(this).data('cat'), 10);
            $('#bsIconCats button').removeClass('btn-primary active').addClass('btn-outline-secondary');
            $(this).removeClass('btn-outline-secondary').addClass('btn-primary active');
            applyIconFilter();
        });

        // 关于我们配图：清除与手动回写预览
        $('#aboutImageClearBtn').off('click.bsAboutClear').on('click.bsAboutClear', function () {
            $('#about_image_input').val('').trigger('change');
            $('#about_image_preview').prop('src', <?php echo json_encode($aboutPreviewImg); ?>).removeAttr('data-original');
        });
        $('#about_image_input').off('change.bsAboutVal').on('change.bsAboutVal', function () {
            var v = String($(this).val() || '').trim();
            if (v !== '') $('#about_image_preview').prop('src', v);
        });

        // 表单提交：同步富文本内容并给提交按钮短暂禁用防重复点击
        $('#homeSettingsForm').off('submit.bsHomeForm').on('submit.bsHomeForm', function () {
            syncAboutEditor();
            $('[data-bs-home-submit]').prop('disabled', true);
        });
    }

    if (typeof jQuery !== 'undefined') {
        jQuery(initHomeSettingsUI);
    }
})();
</script>

<?php
\zapcms\support\Asset::library('summernote');
\zapcms\services\Editor::instance()->create('#about_us_editor', [
    'height'       => 360,
    'image_upload' => 'zapSendFile',
    'upload_url'   => url_action('Upload@image'),
]);
