<?php
defined('IN_ZAPCMS') or die('No permission to access');
$this->extend('layout/default');

// 轮播数据来自「外观 > 链接管理」中 code 为 home_slide 的分组（系统 options 表，支持分组/定时上下线）；
// 未配置时回退到主题内置默认图，避免升级后首页空白。
$defaultSlides = [
    ['img_path' => '/themes/basic/img/banner1.png', 'link' => '', 'target' => '_self'],
    ['img_path' => '/themes/basic/img/banner2.png', 'link' => '', 'target' => '_self'],
];
$banners = ad_items('home_slide');
if (empty($banners)) {
    $banners = $defaultSlides;
}

// 首页扩展数据（新配置项在首次保存前未入库，均提供与历史表现一致的默认值）
$aboutEnabled = option('basic_home.about_enabled', '1') !== '0';
$aboutRaw     = (string) option('basic_home.about_us');
$aboutFmt     = function_exists('basic_home_about_format') ? basic_home_about_format($aboutRaw) : ['image' => '', 'content' => $aboutRaw];
$aboutImgOpt  = trim((string) option('basic_home.about_image', ''));
if ($aboutImgOpt !== '') {
    $aboutFmt['image'] = $aboutImgOpt;
}
$aboutTitleOpt = trim((string) option('basic_home.about_title', ''));
if ($aboutTitleOpt === '') $aboutTitleOpt = __t('front.about_us', '关于我们');
$aboutSubOpt   = (string) option('basic_home.about_subtitle', 'ABOUT US');
$aboutMoreUrlOpt = trim((string) option('basic_home.about_more_url', ''));

$svcEnabled  = option('basic_home.service_enabled', '1') !== '0';
$svcTitleOpt = (string) option('basic_home.service_title', '服务项目');
$svcSubOpt   = (string) option('basic_home.service_subtitle', 'SERVICES');
$serviceItems = [];
for ($i = 1; $i <= 6; $i++) {
    $sTitle = trim((string) option("basic_home.service{$i}_title"));
    if ($sTitle === '') continue;
    $rawIcon = (string) option("basic_home.service{$i}_icon");
    $serviceItems[] = [
        'icon'    => function_exists('basic_home_icon_class') ? basic_home_icon_class($rawIcon) : trim($rawIcon),
        'title'   => $sTitle,
        'content' => trim(strip_tags((string) option("basic_home.service{$i}_content"))),
    ];
}

$pdEnabled  = option('basic_home.product_enabled', '1') !== '0';
$pdTitleOpt = trim((string) option('basic_home.product_title', '')) ?: '精选产品';
$pdSubOpt   = (string) option('basic_home.product_subtitle', 'FEATURED PRODUCTS');
$pdLimitOpt = max(1, min(12, (int) option('basic_home.product_limit', 4)));
$pdCidOpt   = max(0, (int) option('basic_home.product_cid', 0));
$pdOrderOpt = (string) option('basic_home.product_orderby', 'hits');
$pdMoreText = (string) option('basic_home.product_more_text', '查看全部');
$pdMoreUrlOpt = trim((string) option('basic_home.product_more_url', ''));
$featPd = ($pdEnabled && function_exists('basic_home_featured_products'))
    ? basic_home_featured_products($pdLimitOpt, $pdCidOpt, $pdOrderOpt)
    : ['items' => [], 'listUrl' => ''];

$newsEnabled = option('basic_home.news_enabled', '1') !== '0';
$newsTitleOpt = trim((string) option('basic_home.news_title', '')) ?: __t('front.latest_news', '最新动态');
$newsSubOpt   = (string) option('basic_home.news_subtitle', 'LATEST NEWS');
$newsLimitOpt = max(1, min(12, (int) option('basic_home.news_limit', 4)));
$newsCidOpt   = max(0, (int) option('basic_home.news_cid', 0));
$newsOrderOpt = (string) option('basic_home.news_orderby', 'new');
$newsMoreText = (string) option('basic_home.news_more_text', '查看全部');
$newsMoreUrlOpt = trim((string) option('basic_home.news_more_url', ''));
$latestNews = ($newsEnabled && function_exists('basic_home_latest_news'))
    ? basic_home_latest_news($newsLimitOpt, $newsCidOpt, $newsOrderOpt)
    : [];

// 复用顶部菜单请求缓存解析栏目链接（零额外 SQL）
$findTopMenuUrl = static function (array $items, array $keywords) use (&$findTopMenuUrl): string {
    foreach ($items as $it) {
        if (!is_array($it)) continue;
        $t = (string) ($it['title'] ?? '');
        $u = (string) ($it['url'] ?? '');
        foreach ($keywords as $kw) {
            if (($kw !== '' && $t !== '' && mb_strpos($t, $kw) !== false) || ($kw !== '' && $u !== '' && stripos($u, $kw) !== false)) {
                return $u;
            }
        }
        if (!empty($it['children']) && is_array($it['children'])) {
            $f = $findTopMenuUrl($it['children'], $keywords);
            if ($f !== '') return $f;
        }
    }
    return '';
};
$topMenu     = nav_menu('top');
$aboutMoreUrl = $aboutMoreUrlOpt !== '' ? $aboutMoreUrlOpt : $findTopMenuUrl($topMenu, ['公司简介', '关于我们']);
$newsListUrl  = $newsMoreUrlOpt !== '' ? $newsMoreUrlOpt : $findTopMenuUrl($topMenu, ['新闻中心']);
if ($newsListUrl === '') {
    $newsListUrl = site_url('news.html');
}
$pdListUrl = $pdMoreUrlOpt !== '' ? $pdMoreUrlOpt : (string) ($featPd['listUrl'] ?? '');

?>
<main class="site-main home-modern">
    <!-- 轮播 -->
    <div class="blaze-slider home-slider">
        <div class="blaze-container">
            <div class="blaze-track-container">
                <div class="blaze-track">
                    <?php foreach($banners as $banner){
                        $slideTarget = (($banner['target'] ?? '_self') === '_blank') ? '_blank' : '_self';
                        $imgRaw = trim((string) ($banner['img_path'] ?? ''));
                        $imgUrl = htmlspecialchars($imgRaw, ENT_QUOTES);
                        // 本地图片追加 filemtime 版本号，替换轮播图后避免浏览器继续读旧缓存
                        if ($imgRaw !== '' && $imgRaw[0] === '/' && (strlen($imgRaw) < 2 || $imgRaw[1] !== '/')) {
                            $qPos = strpos($imgRaw, '?');
                            $relPath = $qPos !== false ? substr($imgRaw, 0, $qPos) : $imgRaw;
                            $localFile = dirname(__DIR__, 2) . $relPath;
                            if (is_file($localFile)) {
                                $imgUrl = htmlspecialchars($imgRaw . ($qPos !== false ? '&' : '?') . 'v=' . (int) filemtime($localFile), ENT_QUOTES);
                            }
                        }
                        $rawLink = trim((string) ($banner['link'] ?? ''));
                        $slideStyle = "background: url('" . $imgUrl . "') no-repeat center center; background-size: cover;";
                    ?>
                    <div class="blaze-slide">
                        <?php if ($rawLink === '' || $rawLink === '#'): ?>
                        <div class="home-slide-media" style="<?php echo $slideStyle; ?>"></div>
                        <?php else: ?>
                        <a class="home-slide-media" href="<?php echo htmlspecialchars($rawLink, ENT_QUOTES); ?>" target="<?php echo $slideTarget; ?>" <?php echo $slideTarget === '_blank' ? 'rel="noopener"' : ''; ?> style="<?php echo $slideStyle; ?>"></a>
                        <?php endif; ?>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <div class="blaze-pagination"></div>
            <button class="blaze-prev" type="button" aria-label="<?php echo __t('front.prev_image', '上一张'); ?>"><i class="fa fa-chevron-left"></i></button>
            <button class="blaze-next" type="button" aria-label="<?php echo __t('front.next_image', '下一张'); ?>"><i class="fa fa-chevron-right"></i></button>
        </div>
    </div>

    <?php if ($aboutEnabled && (trim(strip_tags($aboutFmt['content'])) !== '' || $aboutFmt['image'] !== '')): ?>
    <section class="about-section home-about-section">
        <div class="container">
            <div class="row align-items-center home-about-row">
                <?php if ($aboutFmt['image'] !== ''): ?>
                <div class="col-lg-5 col-md-5 home-about-media-col">
                    <div class="home-about-media">
                        <img src="<?php echo htmlspecialchars($aboutFmt['image'], ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars($aboutTitleOpt, ENT_QUOTES); ?>" loading="lazy">
                    </div>
                </div>
                <div class="col-lg-7 col-md-7">
                <?php else: ?>
                <div class="col-lg-10 offset-lg-1 col-md-12">
                <?php endif; ?>
                    <div class="home-about-body">
                        <?php if ($aboutSubOpt !== ''): ?><p class="home-eyebrow"><?php echo htmlspecialchars($aboutSubOpt, ENT_QUOTES); ?></p><?php endif; ?>
                        <h2 class="home-about-title"><?php echo htmlspecialchars($aboutTitleOpt, ENT_QUOTES); ?></h2>
                        <div class="about-content home-about-text" id="homeAboutText">
                            <?php echo $aboutFmt['content']; ?>
                        </div>
                        <div class="home-about-actions">
                            <button type="button" class="home-about-toggle" id="homeAboutToggle" style="display:none;">
                                <span>展开更多</span><i class="fa fa-angle-down" aria-hidden="true"></i>
                            </button>
                            <?php if ($aboutMoreUrl !== ''): ?>
                            <a class="home-about-more-link" href="<?php echo htmlspecialchars($aboutMoreUrl, ENT_QUOTES); ?>">了解更多 <i class="fa fa-angle-right" aria-hidden="true"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($svcEnabled && $svcTitleOpt !== '' && !empty($serviceItems)): ?>
    <section class="services services-modern">
        <div class="container">
            <div class="home-center-head">
                <?php if ($svcSubOpt !== ''): ?><p class="home-eyebrow"><?php echo htmlspecialchars($svcSubOpt, ENT_QUOTES); ?></p><?php endif; ?>
                <h2 class="home-sec-h2"><?php echo htmlspecialchars($svcTitleOpt, ENT_QUOTES); ?></h2>
            </div>
            <div class="row services-grid">
                <?php
                $serviceCount = count($serviceItems);
                $colClass = $serviceCount <= 3 ? 4 : ($serviceCount <= 4 ? 3 : 4);
                foreach ($serviceItems as $sItem) {
                    $sIcon  = (string) $sItem['icon'];
                    $sTitle = (string) $sItem['title'];
                    $sDesc  = (string) $sItem['content'];
                ?>
                <div class="col-lg-<?php echo $colClass; ?> col-md-6 col-sm-12 services-col">
                    <div class="service-card">
                        <?php if($sIcon !== ''): ?>
                        <div class="service-icon">
                            <i class="<?php echo htmlspecialchars($sIcon, ENT_QUOTES); ?>"></i>
                        </div>
                        <?php endif; ?>
                        <div class="service-body">
                            <h3 class="service-title"><?php echo htmlspecialchars($sTitle); ?></h3>
                            <p class="service-desc" title="<?php echo htmlspecialchars($sDesc, ENT_QUOTES); ?>"><?php echo htmlspecialchars($sDesc); ?></p>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($pdEnabled && !empty($featPd['items'])): ?>
    <section class="home-product-section">
        <div class="container">
            <div class="home-sec-head">
                <div class="home-sec-head-left">
                    <?php if ($pdSubOpt !== ''): ?><p class="home-eyebrow"><?php echo htmlspecialchars($pdSubOpt, ENT_QUOTES); ?></p><?php endif; ?>
                    <h2 class="home-sec-h2"><?php echo htmlspecialchars($pdTitleOpt, ENT_QUOTES); ?></h2>
                </div>
                <?php if ($pdListUrl !== '' && $pdMoreText !== ''): ?>
                <a class="home-more-btn" href="<?php echo htmlspecialchars($pdListUrl, ENT_QUOTES); ?>"><?php echo htmlspecialchars($pdMoreText, ENT_QUOTES); ?> <i class="fa fa-angle-right" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>
            <div class="row pd-grid home-product-grid">
                <?php foreach ($featPd['items'] as $pi): ?>
                <div class="col-6 col-md-6 col-lg-3 pd-grid-col home-pd-col">
                    <article class="pd-card">
                        <a href="<?php echo htmlspecialchars($pi['url'], ENT_QUOTES); ?>" class="pd-card-thumb">
                            <img class="pd-card-img" src="<?php echo htmlspecialchars($pi['image'] !== '' ? $pi['image'] : \zapcms\helpers\ThumbHelper::thumb('', 600, 450), ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars($pi['title']); ?>" loading="lazy" />
                            <?php if ($pi['catLabel'] !== ''): ?>
                            <span class="pd-cat-chip"><?php echo htmlspecialchars($pi['catLabel']); ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="pd-card-body">
                            <h3 class="pd-card-title"><a href="<?php echo htmlspecialchars($pi['url'], ENT_QUOTES); ?>"><?php echo htmlspecialchars($pi['title']); ?></a></h3>
                            <?php if ($pi['desc'] !== ''): ?>
                            <p class="pd-card-desc"><?php echo htmlspecialchars($pi['desc']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="pd-card-foot">
                            <?php if ($pi['price'] > 0): $pp = explode('.', number_format($pi['price'], 2, '.', ',')); ?>
                            <div class="pd-price">
                                <span class="pd-currency">¥</span><span class="pd-amount"><?php echo $pp[0]; ?></span><span class="pd-decimal">.<?php echo $pp[1] ?? '00'; ?></span>
                            </div>
                            <?php else: ?>
                            <span class="pd-price-none">暂无报价</span>
                            <?php endif; ?>
                            <a href="<?php echo htmlspecialchars($pi['url'], ENT_QUOTES); ?>" class="pd-detail-btn">详情 <i class="fa fa-angle-right" aria-hidden="true"></i></a>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($newsEnabled && !empty($latestNews)): ?>
    <section class="home-area home-news-section">
        <div class="container">
            <div class="home-sec-head">
                <div class="home-sec-head-left">
                    <?php if ($newsSubOpt !== ''): ?><p class="home-eyebrow"><?php echo htmlspecialchars($newsSubOpt, ENT_QUOTES); ?></p><?php endif; ?>
                    <h2 class="home-sec-h2"><?php echo htmlspecialchars($newsTitleOpt, ENT_QUOTES); ?></h2>
                </div>
                <?php if ($newsListUrl !== '' && $newsMoreText !== ''): ?>
                <a class="home-more-btn" href="<?php echo htmlspecialchars($newsListUrl, ENT_QUOTES); ?>"><?php echo htmlspecialchars($newsMoreText, ENT_QUOTES); ?> <i class="fa fa-angle-right" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>
            <div class="home_list home-news-grid">
                <div class="row home-news-row">
                    <?php foreach ($latestNews as $news){
                        $ex = trim(strip_tags((string) ($news['excerpt'] ?? '')));
                        if ($ex === '') {
                            $ex = trim(strip_tags((string) ($news['description'] ?? '')));
                        }
                        if ($ex === '') {
                            $ex = preg_replace('/\s+/u', ' ', trim(strip_tags((string) ($news['content'] ?? ''))));
                        }
                        if (mb_strlen($ex) > 50) {
                            $ex = mb_substr($ex, 0, 50) . '…';
                        }
                        $nUrl = smart_node_url($news);
                    ?>
                    <div class="col-6 col-md-6 col-lg-3 home-news-col">
                        <article class="news-card home-news-card">
                            <a href="<?php echo $nUrl; ?>" class="news-link">
                                <div class="news-image">
                                    <img src="<?php echo \zapcms\helpers\ThumbHelper::thumb($news['image'] ?? '', 400, 250); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>" loading="lazy">
                                </div>
                                <div class="news-content">
                                    <h3 class="news-title"><?php echo htmlspecialchars($news['title']); ?></h3>
                                    <?php if ($ex !== ''): ?>
                                    <p class="news-excerpt"><?php echo htmlspecialchars($ex); ?></p>
                                    <?php endif; ?>
                                    <div class="home-news-foot">
                                        <span class="news-date"><i class="fa fa-calendar-o"></i> <?php echo date('Y-m-d', intval($news['pub_time'])); ?></span>
                                        <span class="home-news-more">详情 <i class="fa fa-angle-right"></i></span>
                                    </div>
                                </div>
                            </a>
                        </article>
                    </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
</main>

<script>
    (function () {
        var sliderEl = document.querySelector('.home-slider');
        if (sliderEl && typeof BlazeSlider !== 'undefined') {
            new BlazeSlider(sliderEl, {
                all: {
                    slidesToShow: 1,
                    slidesToScroll: 1,
                    loop: true,
                    enableAutoplay: true,
                    autoplayInterval: 5000,
                    autoplayDirection: 'to left',
                    transitionDuration: 1000,
                    transitionTimingFunction: 'ease',
                    enablePagination: true,
                    draggable: true,
                },
            });
        }

        var aboutText = document.getElementById('homeAboutText');
        var aboutBtn  = document.getElementById('homeAboutToggle');
        if (aboutText && aboutBtn) {
            aboutText.classList.add('is-clamped');
            if (aboutText.scrollHeight > aboutText.clientHeight + 8) {
                aboutBtn.style.display = 'inline-flex';
                aboutBtn.addEventListener('click', function () {
                    var open = aboutText.classList.toggle('is-expanded');
                    aboutText.classList.toggle('is-clamped', !open);
                    aboutBtn.querySelector('span').textContent = open ? '收起内容' : '展开更多';
                    var ic = aboutBtn.querySelector('i');
                    if (ic) { ic.className = open ? 'fa fa-angle-up' : 'fa fa-angle-down'; }
                });
            } else {
                aboutText.classList.remove('is-clamped');
            }
        }
    })();
</script>
