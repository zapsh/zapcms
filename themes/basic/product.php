<?php
defined('IN_ZAPCMS') or die('No permission to access');
$this->extend('layout/default');
$this->beginBlock('content');
/**
 * @var array $node
 */
// 原图地址（不经居中裁剪缩略图，画廊主图以 object-fit: contain 完整展示商品）
$rawImgUrl = static function ($img) {
    $img = trim((string) $img);
    if ($img === '') {
        return '';
    }
    $key = function_exists('storage_key') ? storage_key($img) : null;
    if ($key !== null && $key !== '' && function_exists('storage_url')) {
        return storage_url($key);
    }
    return $img;
};

// 多图画廊：主图 + node_meta.gallery 附加图（与后台 product/form.php 解析保持一致）
$galleryImgs = [];
if (!empty($node['image'])) {
    $galleryImgs[] = (string) $node['image'];
}
$galleryRaw = $node['meta']['gallery'] ?? '';
if ($galleryRaw !== '' && $galleryRaw !== null) {
    $galleryDecoded = json_decode((string) $galleryRaw, true);
    if (is_array($galleryDecoded)) {
        foreach (array_filter($galleryDecoded, static fn($v) => $v !== '') as $gi) {
            $galleryImgs[] = (string) $gi;
        }
    } elseif ((string) $galleryRaw !== '') {
        $galleryImgs[] = (string) $galleryRaw;
    }
}
$galleryImgs = array_values(array_unique($galleryImgs));
$galleryFull = array_values(array_filter(array_map($rawImgUrl, $galleryImgs)));
$hasThumbs = count($galleryImgs) > 1;

$mainImg     = $galleryFull[0] ?? ($node['image'] ?? '');
$mainDisplay = $rawImgUrl($mainImg);
if ($mainDisplay === '') {
    $mainDisplay = \zapcms\helpers\ThumbHelper::thumb('', 800, 600);
}

$priceVal = floatval($node['meta']['price'] ?? 0);
$priceHtml = $priceVal > 0
    ? '<span class="product-price-label">' . __t('front.price', '价格') . '</span><span class="product-price-currency">¥</span><span class="product-price-value">' . number_format($priceVal, 2) . '</span>'
    : '<span class="product-price-label">' . __t('front.price', '价格') . '</span><span class="pd-price-na">价格详询</span>';
/* mall 有 SKU 时由 sku 组件展示价格区间，隐藏核心单一价 */
$priceHtml = \zapcms\Hook::applyFilters('mall_product_price', $priceHtml, $node);

// 当前所属分类（用于高亮侧栏、分类标签与返回列表链接）
$pdPaths   = catalog_path();
$pdLastCat = !empty($pdPaths) ? end($pdPaths) : null;
$pdCatName = (string) ($pdLastCat['title'] ?? '');
$pdCatUrl  = '';
if (!empty($pdLastCat)) {
    $pdCatUrl = smart_node_url([
        'node_type' => 'category',
        'slug'      => (string) ($pdLastCat['slug'] ?? ''),
        'id'        => (int) ($pdLastCat['id'] ?? 0),
    ]);
}

// 咨询入口：复用顶部菜单请求缓存中已解析的「联系我们」链接（零额外 SQL）
$pdContactUrl = '';
try {
    $findPdContact = static function (array $items) use (&$findPdContact): string {
        foreach ($items as $it) {
            if (!is_array($it)) continue;
            $t = (string) ($it['title'] ?? '');
            $u = (string) ($it['url'] ?? '');
            if (($t !== '' && mb_strpos($t, '联系我们') !== false) || ($u !== '' && stripos($u, 'contact') !== false)) {
                return $u;
            }
            if (!empty($it['children']) && is_array($it['children'])) {
                $found = $findPdContact($it['children']);
                if ($found !== '') return $found;
            }
        }
        return '';
    };
    $pdContactUrl = $findPdContact(nav_menu('top'));
} catch (\Throwable $e) {
    $pdContactUrl = '';
}
if ($pdContactUrl === '') {
    $pdContactUrl = function_exists('site_url') ? site_url('contact.html') : '/contact.html';
}
?>
    <?php echo $this->partial('partials/_breadcrumb'); ?>
    <div class="container product-detail-page">
        <div class="row">
            <?php
            if (function_exists('basic_product_sidebar_data')) {
                echo $this->partial('partials/_product_sidebar');
            } else {
                echo $this->partial('partials/_sidebar');
            }
            ?>
            <div class="col-sm-9">
                <div class="content-wrap pd-detail-wrap">
                    <div class="product-detail">
                        <div class="pd-detail-hero">
                            <div class="row pd-detail-row">
                                <div class="col-md-6 pd-gallery-col">
                                    <div class="product-gallery">
                                        <div class="main-image-wrap pd-gallery-stage">
                                            <img src="<?php echo htmlspecialchars($mainDisplay, ENT_QUOTES); ?>" class="product-detail-img"
                                                 id="productMainImg"
                                                 data-original="<?php echo htmlspecialchars($mainImg, ENT_QUOTES); ?>"
                                                 alt="<?php echo htmlspecialchars($node['title'] ?? '', ENT_QUOTES); ?>">
                                            <button type="button" class="pd-zoom-btn"
                                                    id="productZoomBtn" title="<?php echo __t('front.zoom_in', '放大查看'); ?>" aria-label="<?php echo __t('front.zoom_in', '放大查看'); ?>">
                                                <i class="fa fa-search-plus"></i>
                                            </button>
                                        </div>
                                        <?php if ($hasThumbs): ?>
                                        <div class="product-thumbs" id="productThumbs">
                                            <?php foreach ($galleryImgs as $gi => $gRawPath):
                                                $fullUrl = $rawImgUrl($gRawPath);
                                                $tUrl    = \zapcms\helpers\ThumbHelper::thumb($gRawPath, 144, 144);
                                            ?>
                                            <button type="button"
                                                    class="product-thumb<?php echo $gi === 0 ? ' active' : ''; ?>"
                                                    data-thumb="<?php echo htmlspecialchars($tUrl, ENT_QUOTES); ?>"
                                                    data-full="<?php echo htmlspecialchars($fullUrl, ENT_QUOTES); ?>"
                                                    title="<?php echo __t('front.click_switch', '点击切换'); ?>"
                                                    aria-label="<?php echo __t('front.click_switch', '点击切换'); ?>">
                                                <img src="<?php echo htmlspecialchars($tUrl, ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars(($node['title'] ?? '') . ' ' . ($gi + 1)); ?>" loading="lazy">
                                            </button>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6 pd-info-col">
                                    <?php if ($pdCatName !== ''): ?>
                                    <div class="pd-detail-cat-row">
                                        <i class="fa fa-folder-open-o" aria-hidden="true"></i>
                                        <span>所属分类：</span>
                                        <?php if ($pdCatUrl !== ''): ?>
                                        <a href="<?php echo htmlspecialchars($pdCatUrl, ENT_QUOTES); ?>"><?php echo htmlspecialchars($pdCatName); ?></a>
                                        <?php else: ?>
                                        <span><?php echo htmlspecialchars($pdCatName); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    <h1 class="product-title pd-detail-title"><?php echo htmlspecialchars($node['title'] ?? ''); ?></h1>
                                    <?php if ($priceHtml !== ''): ?>
                                    <div class="pd-price-box">
                                        <div class="product-price pd-detail-price"><?php echo $priceHtml; ?></div>
                                    </div>
                                    <?php endif; ?>
                                    <?php $skuHtml = \zapcms\Hook::fire('mall_product_sku', $node); ?>
                                    <?php if (trim((string) $skuHtml) !== ''): ?>
                                    <div class="pd-sku-wrap"><?php echo $skuHtml; ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($node['excerpt'])): ?>
                                    <p class="product-excerpt pd-detail-excerpt"><?php echo htmlspecialchars($node['excerpt']); ?></p>
                                    <?php endif; ?>
                                    <div class="pd-detail-meta">
                                        <?php if (!empty($node['pub_time'])): ?>
                                        <span><i class="fa fa-calendar-o" aria-hidden="true"></i> <?php echo date('Y-m-d', is_numeric($node['pub_time']) ? intval($node['pub_time']) : strtotime($node['pub_time'])); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($node['hits'])): ?>
                                        <span><i class="fa fa-eye" aria-hidden="true"></i> <?php echo intval($node['hits']); ?> <?php echo __t('front.views', '次浏览'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="pd-detail-actions">
                                        <a class="pd-btn-primary" href="<?php echo htmlspecialchars($pdContactUrl, ENT_QUOTES); ?>"><i class="fa fa-comments-o" aria-hidden="true"></i> 咨询产品</a>
                                        <?php if ($pdCatUrl !== ''): ?>
                                        <a class="pd-btn-outline" href="<?php echo htmlspecialchars($pdCatUrl, ENT_QUOTES); ?>"><i class="fa fa-arrow-left" aria-hidden="true"></i> 返回列表</a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="pd-service-strip">
                                        <span><i class="fa fa-check-circle-o" aria-hidden="true"></i> 品质保障</span>
                                        <span><i class="fa fa-comments-o" aria-hidden="true"></i> 专业咨询</span>
                                        <span><i class="fa fa-heart-o" aria-hidden="true"></i> 用心服务</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if (!empty($node['content'])): ?>
                        <div class="pd-detail-section">
                            <div class="pd-detail-sec-head">
                                <h2 class="pd-detail-sec-title"><?php echo __t('front.product_detail', '产品详情'); ?></h2>
                            </div>
                            <div class="pd-detail-body">
                                <?php echo $node['content']; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<!-- 产品图片放大灯箱 -->
<div class="modal fade pd-zoom-modal" id="productZoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content bg-transparent border-0 shadow-none">
            <div class="modal-body p-0 text-center position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="<?php echo __t('front.close', '关闭'); ?>"></button>
                <button type="button" class="btn btn-light btn-sm rounded-circle shadow position-absolute top-50 start-0 translate-middle-y ms-3 d-none"
                        id="productZoomPrev" aria-label="<?php echo __t('front.prev_image', '上一张'); ?>">
                    <i class="fa fa-chevron-left"></i>
                </button>
                <button type="button" class="btn btn-light btn-sm rounded-circle shadow position-absolute top-50 end-0 translate-middle-y me-3 d-none"
                        id="productZoomNext" aria-label="<?php echo __t('front.next_image', '下一张'); ?>">
                    <i class="fa fa-chevron-right"></i>
                </button>
                <img id="productZoomImg" src="" alt="" class="img-fluid rounded" style="max-height:85vh;cursor:zoom-in;background:#fff;">
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var main    = document.getElementById('productMainImg');
    var thumbs  = document.querySelectorAll('#productThumbs .product-thumb');
    var zImg    = document.getElementById('productZoomImg');
    var modal   = document.getElementById('productZoomModal');
    var prevBtn = document.getElementById('productZoomPrev');
    var nextBtn = document.getElementById('productZoomNext');
    var gallery = [];
    var current = 0;

    Array.prototype.forEach.call(thumbs, function (btn) {
        var full = btn.getAttribute('data-full');
        if (full && gallery.indexOf(full) === -1) { gallery.push(full); }
    });
    if (!gallery.length && main) {
        var first = main.getAttribute('data-original') || main.getAttribute('src');
        if (first) { gallery.push(first); }
    }

    if (prevBtn) { prevBtn.classList.toggle('d-none', gallery.length <= 1); }
    if (nextBtn) { nextBtn.classList.toggle('d-none', gallery.length <= 1); }

    function resetZoom() {
        if (!zImg) { return; }
        zImg.style.transform = 'scale(1)';
        zImg.style.cursor = 'zoom-in';
        zImg.dataset.zoomed = '0';
    }

    function syncThumb(full) {
        var active = null;
        Array.prototype.forEach.call(thumbs, function (btn) {
            var match = btn.getAttribute('data-full') === full;
            btn.classList.toggle('active', match);
            if (match) { active = btn; }
        });
        return active;
    }

    function selectImage(index, updateMain) {
        if (!gallery.length) { return; }
        current = (index % gallery.length + gallery.length) % gallery.length;
        var full = gallery[current];
        if (zImg) { zImg.setAttribute('src', full); }
        resetZoom();
        if (updateMain && main) {
            syncThumb(full);
            // 主图使用原图（非 90x90 小缩略图），避免放大后模糊
            main.setAttribute('src', full);
            main.setAttribute('data-original', full);
        }
    }

    Array.prototype.forEach.call(thumbs, function (btn) {
        btn.addEventListener('click', function () {
            var full = btn.getAttribute('data-full');
            var idx = gallery.indexOf(full);
            selectImage(idx >= 0 ? idx : 0, true);
        });
    });

    if (zImg) {
        zImg.addEventListener('click', function () {
            var zoomed = zImg.dataset.zoomed === '1';
            zImg.style.transform = zoomed ? 'scale(1)' : 'scale(2)';
            zImg.style.cursor = zoomed ? 'zoom-in' : 'zoom-out';
            zImg.dataset.zoomed = zoomed ? '0' : '1';
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            selectImage(current - 1, true);
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            selectImage(current + 1, true);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (!modal || !modal.classList.contains('show')) { return; }
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            selectImage(current - 1, true);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            selectImage(current + 1, true);
        }
    });

    function openZoom(e) {
        if (e) { e.stopPropagation(); }
        if (!main || !modal || typeof bootstrap === 'undefined') { return; }
        var full = main.getAttribute('data-original') || main.getAttribute('src');
        var idx = gallery.indexOf(full);
        if (idx >= 0) { current = idx; }
        selectImage(current, false);
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
    if (main) { main.addEventListener('click', openZoom); }
    var zoomBtn = document.getElementById('productZoomBtn');
    if (zoomBtn) { zoomBtn.addEventListener('click', openZoom); }
})();
</script>
<?php $this->endBlock(); ?>
