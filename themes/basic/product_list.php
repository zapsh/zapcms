<?php
defined('IN_ZAPCMS') or die('No permission to access');
$this->extend('layout/default');
$this->beginBlock('content');
?>
    <?php echo $this->partial('partials/_breadcrumb'); ?>
    <div class="container product-list-page">
        <div class="row">
            <?php
            if (function_exists('basic_product_sidebar_data')) {
                echo $this->partial('partials/_product_sidebar');
            } else {
                echo $this->partial('partials/_sidebar');
            }
            ?>
            <div class="col-sm-9">
                <div class="content-wrap pd-content-wrap">
                    <?php
                    // mall 高级搜索集成：mall 启用且注册 mall_product_list 时，由其渲染
                    // 规格/价格/库存/分类筛选 + 结果网格；否则回退到核心默认列表。
                    $pageNode = pageState()->node ?: [];
                    $currentCatalog = (($pageNode['node_type'] ?? '') === 'catalog')
                        ? (int) $pageNode['id']
                        : (int) ($catalogId ?? ($_GET['cid'] ?? 0));
                    $adv = \zapcms\Hook::fire('mall_product_list', $currentCatalog);
                    if (trim($adv) !== '') {
                        echo $adv;
                    } else {
                        $plCat   = pageState()->catalog ?: (pageState()->node ?: []);
                        $plTitle = trim((string) ($plCat['title'] ?? '')) ?: '产品中心';
                        $plDesc  = trim(strip_tags((string) ($plCat['description'] ?? '')));
                        if ($plDesc === '') {
                            $plDesc = '汇集各系列优质产品，品质保障与贴心服务，点击查看详细规格与报价';
                        }
                        $plTotal = (!empty($page) && is_object($page) && method_exists($page, 'total')) ? (int) $page->total() : count($nodes ?? []);
                        $psd     = function_exists('basic_product_sidebar_data') ? basic_product_sidebar_data() : null;
                    ?>
                    <div class="pd-list-head">
                        <div class="pd-head-icon" aria-hidden="true"><i class="fa fa-cube"></i></div>
                        <div class="pd-head-body">
                            <div class="pd-head-title-row">
                                <h1 class="pd-head-title"><?php echo htmlspecialchars($plTitle); ?></h1>
                                <span class="pd-head-count">共 <?php echo number_format($plTotal); ?> 件商品</span>
                            </div>
                            <p class="pd-head-desc"><?php echo htmlspecialchars($plDesc); ?></p>
                        </div>
                    </div>

                    <?php if (!empty($psd['flatCats'])): ?>
                    <div class="pd-cat-pills">
                        <a href="<?php echo htmlspecialchars((string) ($psd['rootUrl'] ?? '#'), ENT_QUOTES); ?>" class="<?php echo empty(array_filter($psd['flatCats'], static fn($c) => !empty($c['active']))) ? 'active' : ''; ?>">全部</a>
                        <?php foreach ($psd['flatCats'] as $fc): ?>
                        <a href="<?php echo htmlspecialchars((string) $fc['url'], ENT_QUOTES); ?>" class="<?php echo !empty($fc['active']) ? 'active' : ''; ?>"><?php echo htmlspecialchars((string) $fc['title']); ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (empty($nodes)): ?>
                        <div class="pd-empty-card">
                            <i class="fa fa-inbox"></i>
                            <p><?php echo __t('front.no_content', '暂无内容'); ?></p>
                        </div>
                    <?php else:
                        $catLabels = function_exists('basic_product_cat_labels') ? basic_product_cat_labels(array_column($nodes, 'id')) : [];
                        // 列表默认只挂载 list_columns（通常仅 price），单独批量补读 gallery（1 条 SQL）
                        $galleryMeta = \zapcms\services\NodeMeta::loadByObjectIds(array_column($nodes, 'id'), ['gallery']);
                        // 原图地址（不经过居中裁剪缩略图，配合 CSS object-fit: contain 完整展示商品外观）
                        $rawImgUrl = static function ($img) {
                            $img = trim((string) $img);
                            if ($img === '') {
                                return \zapcms\helpers\ThumbHelper::thumb('', 600, 450);
                            }
                            $key = function_exists('storage_key') ? storage_key($img) : null;
                            if ($key !== null && $key !== '' && function_exists('storage_url')) {
                                return storage_url($key);
                            }
                            return $img;
                        };
                    ?>
                    <div class="row pd-grid">
                        <?php foreach ($nodes as $node):
                            $nid    = (int) ($node['id'] ?? 0);
                            $pUrl   = smart_node_url($node);
                            $mainSrc = $rawImgUrl($node['image'] ?? '');
                            $pDesc  = trim(strip_tags((string) ($node['excerpt'] ?? '')));
                            if ($pDesc === '') {
                                $pDesc = trim(strip_tags((string) ($node['description'] ?? '')));
                            }
                            if (mb_strlen($pDesc) > 70) {
                                $pDesc = mb_substr($pDesc, 0, 70) . '…';
                            }

                            // 解析多图图集（与 product.php 逻辑一致），用于悬停换图与图集数量角标
                            $pGallery = [];
                            if (!empty($node['image'])) {
                                $pGallery[] = (string) $node['image'];
                            }
                            $gRaw = $galleryMeta[$nid]['gallery'] ?? ($node['meta']['gallery'] ?? '');
                            if ($gRaw !== '' && $gRaw !== null) {
                                $gDec = json_decode((string) $gRaw, true);
                                if (is_array($gDec)) {
                                    foreach ($gDec as $gv) {
                                        if ((string) $gv !== '') $pGallery[] = (string) $gv;
                                    }
                                } else {
                                    $pGallery[] = (string) $gRaw;
                                }
                            }
                            $pGallery = array_values(array_unique(array_filter($pGallery)));
                            $altSrc   = '';
                            foreach ($pGallery as $gi) {
                                $candidate = $rawImgUrl($gi);
                                if ($candidate !== $mainSrc) {
                                    $altSrc = $candidate;
                                    break;
                                }
                            }

                            $priceVal = floatval($node['meta']['price'] ?? 0);
                            $priceParts = explode('.', number_format($priceVal, 2, '.', ','));
                            $catLabel = trim((string) ($catLabels[$nid] ?? ''));
                        ?>
                        <div class="col-6 col-md-4 pd-grid-col">
                            <article class="pd-card">
                                <a href="<?php echo $pUrl; ?>" class="pd-card-thumb">
                                    <img class="pd-card-img" src="<?php echo htmlspecialchars($mainSrc, ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars($node['title']); ?>" loading="lazy" />
                                    <?php if ($altSrc !== ''): ?>
                                    <img class="pd-card-img pd-card-img-alt" src="<?php echo htmlspecialchars($altSrc, ENT_QUOTES); ?>" alt="" aria-hidden="true" loading="lazy" />
                                    <?php endif; ?>
                                    <?php if ($catLabel !== ''): ?>
                                    <span class="pd-cat-chip"><?php echo htmlspecialchars($catLabel); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($node['is_top'])): ?>
                                    <span class="pd-top-badge"><?php echo __t('front.top', '置顶'); ?></span>
                                    <?php endif; ?>
                                    <?php if (count($pGallery) > 1): ?>
                                    <span class="pd-gallery-tag"><i class="fa fa-picture-o" aria-hidden="true"></i> <?php echo count($pGallery); ?></span>
                                    <?php endif; ?>
                                </a>
                                <div class="pd-card-body">
                                    <h3 class="pd-card-title"><a href="<?php echo $pUrl; ?>"><?php echo htmlspecialchars($node['title']); ?></a></h3>
                                    <?php if ($pDesc !== ''): ?>
                                    <p class="pd-card-desc"><?php echo htmlspecialchars($pDesc); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="pd-card-foot">
                                    <?php if ($priceVal > 0): ?>
                                    <div class="pd-price">
                                        <span class="pd-currency">¥</span><span class="pd-amount"><?php echo $priceParts[0]; ?></span><span class="pd-decimal">.<?php echo $priceParts[1] ?? '00'; ?></span>
                                    </div>
                                    <?php else: ?>
                                    <span class="pd-price-none">暂无报价</span>
                                    <?php endif; ?>
                                    <a href="<?php echo $pUrl; ?>" class="pd-detail-btn">详情 <i class="fa fa-angle-right" aria-hidden="true"></i></a>
                                </div>
                            </article>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php
                    $plPerPage = (!empty($page) && is_object($page) && method_exists($page, 'getLimit')) ? (int) $page->getLimit() : 12;
                    if ($plTotal > max(1, $plPerPage)):
                        echo $this->partial('partials/_pagination', ['page' => $page ?? null]);
                    endif; ?>
                    <?php
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
<?php $this->endBlock(); ?>
