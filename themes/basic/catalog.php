<?php
defined('IN_ZAPCMS') or die('No permission to access');
$this->extend('layout/default');
$this->beginBlock('content');

// 栏目列表显示样式（存于 node_meta）：card / list / list_image / list_multi_image / mixed
// mixed 另有「混合模式」子选项（listMixedMode）：image（左图右文）/ text（纯文本无图）
$style = strtolower(trim((string) ($listStyle ?? 'card')));
if (!in_array($style, ['card', 'list', 'list_image', 'list_multi_image', 'mixed'], true)) {
    $style = 'card';
}
?>
    <?php echo $this->partial('partials/_breadcrumb'); ?>
    <div class="container">
        <div class="row">
            <?php echo $this->partial('partials/_sidebar'); ?>
            <div class="col-sm-9">
                <div class="content-wrap">
                    <?php
                    // 产品栏目：mall 启用时用高级搜索（规格/价格/库存/分类筛选）替换默认网格
                    $catalogNode = pageState()->node ?: [];
                    $isProductCatalog = (($catalogNode['node_type'] ?? '') === 'catalog' && ($catalogNode['mime_type'] ?? '') === 'product');
                    $adv = $isProductCatalog ? \zapcms\Hook::fire('mall_product_list', (int) ($catalogNode['id'] ?? 0)) : '';
                    ?>
                    <?php if (trim($adv) !== ''): ?>
                        <?php echo $adv; ?>
                    <?php else: ?>
                        <?php if (in_array($style, ['list', 'list_multi_image'], true)): ?>
                            <?php
                            $nlCat   = pageState()->catalog ?: (pageState()->node ?: []);
                            $nlTitle = trim((string) ($nlCat['title'] ?? '')) ?: '资讯列表';
                            $nlDesc  = trim(strip_tags((string) ($nlCat['description'] ?? '')));
                            $nlTotal = (!empty($page) && is_object($page) && method_exists($page, 'total')) ? (int) $page->total() : count($nodes);
                            ?>
                            <div class="news-list-head">
                                <div class="nl-head-icon" aria-hidden="true"><i class="fa fa-newspaper-o"></i></div>
                                <div class="nl-head-body">
                                    <div class="nl-head-title-row">
                                        <h1 class="nl-head-title"><?php echo htmlspecialchars($nlTitle); ?></h1>
                                        <span class="nl-head-count">共 <?php echo number_format($nlTotal); ?> 篇</span>
                                    </div>
                                    <?php if ($nlDesc !== ''): ?>
                                        <p class="nl-head-desc"><?php echo htmlspecialchars($nlDesc); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if (empty($nodes)): ?>
                            <div class="col-sm-12 news-empty-card">
                                <i class="fa fa-inbox"></i>
                                <p><?php echo __t('front.no_content', '暂无内容'); ?></p>
                            </div>
                        <?php elseif ($style === 'card'): ?>
                            <div class="row">
                                <?php foreach ($nodes as $node):
                                    $imgW = \zapcms\services\NodeType::getConfig($node['node_type'] ?? 'article', 'list_image_width', 270);
                                    $imgH = \zapcms\services\NodeType::getConfig($node['node_type'] ?? 'article', 'list_image_height', 210);
                                ?>
                                <div class="col-sm-4">
                                    <div class="post-content">
                                        <a href="<?php echo smart_node_url($node); ?>" class="zap-list-img-link">
                                            <img class="zap-list-img" src="<?php echo \zapcms\helpers\ThumbHelper::thumb($node['image'] ?? '', $imgW, $imgH); ?>" alt="<?php echo htmlspecialchars($node['title']); ?>" loading="lazy" />
                                        </a>
                                        <div class="content-wrap">
                                            <h4><a href="<?php echo smart_node_url($node); ?>"><?php echo htmlspecialchars($node['title']); ?></a></h4>
                                            <ul class="list-inline post-meta">
                                                <li><i class="fa fa-calendar"></i> <?php echo date('Y-m-d', intval($node['pub_time'] ?? 0)); ?></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($style === 'list'): ?>
                            <div class="list-style-list news-list-card">
                                <?php foreach ($nodes as $node):
                                    $nlUrl  = smart_node_url($node);
                                    $nlEx   = trim(strip_tags((string) ($node['excerpt'] ?? '')));
                                    $nlDesc = ($nlEx !== '' ? $nlEx : trim(strip_tags((string) ($node['description'] ?? ''))));
                                    if (mb_strlen($nlDesc) > 90) { $nlDesc = mb_substr($nlDesc, 0, 90) . '…'; }
                                ?>
                                <a href="<?php echo $nlUrl; ?>" class="news-list-row">
                                    <span class="nl-main">
                                        <span class="nl-title">
                                            <?php if (!empty($node['is_top'])): ?><span class="nl-top-badge"><?php echo __t('front.top', '置顶'); ?></span><?php endif; ?>
                                            <span class="nl-title-text"><?php echo htmlspecialchars($node['title']); ?></span>
                                        </span>
                                        <?php if ($nlDesc !== ''): ?>
                                        <span class="nl-desc"><?php echo htmlspecialchars($nlDesc); ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="nl-meta">
                                        <time class="nl-date"><i class="fa fa-calendar-o"></i><?php echo date('Y-m-d', intval($node['pub_time'] ?? 0)); ?></time>
                                        <i class="fa fa-angle-right nl-arrow" aria-hidden="true"></i>
                                    </span>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($style === 'list_image'): ?>
                            <div class="list-style-list-image zap-article-list">
                                <?php foreach ($nodes as $node): ?>
                                    <?php echo $this->partial('partials/_list_item', ['node' => $node]); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($style === 'list_multi_image'): ?>
                            <div class="row list-style-multi">
                                <?php foreach ($nodes as $node):
                                    $imgW   = \zapcms\services\NodeType::getConfig($node['node_type'] ?? 'article', 'list_image_width', 270);
                                    $imgH   = \zapcms\services\NodeType::getConfig($node['node_type'] ?? 'article', 'list_image_height', 210);
                                    $ngUrl  = smart_node_url($node);
                                    $ngEx   = trim(strip_tags((string) ($node['excerpt'] ?? '')));
                                    $ngDesc = ($ngEx !== '' ? $ngEx : trim(strip_tags((string) ($node['description'] ?? ''))));
                                    if (mb_strlen($ngDesc) > 60) { $ngDesc = mb_substr($ngDesc, 0, 60) . '…'; }
                                ?>
                                <div class="col-12 col-sm-6 col-md-4 zap-grid-col">
                                    <article class="zap-grid-card">
                                        <a href="<?php echo $ngUrl; ?>" class="zap-grid-thumb">
                                            <img class="zap-list-grid-img" src="<?php echo \zapcms\helpers\ThumbHelper::thumb($node['image'] ?? '', $imgW, $imgH); ?>" alt="<?php echo htmlspecialchars($node['title']); ?>" loading="lazy" />
                                            <?php if (!empty($node['is_top'])): ?><span class="zap-grid-top-badge"><?php echo __t('front.top', '置顶'); ?></span><?php endif; ?>
                                        </a>
                                        <div class="zap-grid-body">
                                            <h3 class="zap-grid-title"><a href="<?php echo $ngUrl; ?>"><?php echo htmlspecialchars($node['title']); ?></a></h3>
                                            <?php if ($ngDesc !== ''): ?>
                                            <p class="zap-grid-desc"><?php echo htmlspecialchars($ngDesc); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="zap-grid-foot">
                                            <span><?php echo date('Y-m-d', intval($node['pub_time'] ?? 0)); ?></span>
                                            <a href="<?php echo $ngUrl; ?>" class="zap-grid-more">详情 <i class="fa fa-angle-right"></i></a>
                                        </div>
                                    </article>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($style === 'mixed'): ?>
                            <?php
                            $nodes = array_values($nodes);
                            $mixedText = (strtolower(trim((string) ($listMixedMode ?? 'image'))) === 'text');
                            // 首条特推：on 取第一条做大图/特推块；off 不特推，全部进入下方列表
                            $mixedFeature = (strtolower(trim((string) ($listMixedFeature ?? 'on'))) === 'on');
                            $feature = $mixedFeature ? array_shift($nodes) : null;
                            ?>
                            <?php if ($feature): ?>
                            <div class="mb-3<?php echo $mixedText ? ' pb-2 border-bottom' : ''; ?>">
                                <?php if (!$mixedText && !empty($feature['image'])): ?>
                                    <?php
                                    $imgW = \zapcms\services\NodeType::getConfig($feature['node_type'] ?? 'article', 'list_image_width', 720);
                                    $imgH = \zapcms\services\NodeType::getConfig($feature['node_type'] ?? 'article', 'list_image_height', 360);
                                    ?>
                                    <a href="<?php echo smart_node_url($feature); ?>" class="zap-list-feature-link">
                                        <img class="zap-list-feature-img" src="<?php echo \zapcms\helpers\ThumbHelper::thumb($feature['image'], $imgW, $imgH); ?>" alt="<?php echo htmlspecialchars($feature['title']); ?>" loading="lazy" />
                                    </a>
                                <?php endif; ?>
                                <h4 class="mt-2 mb-1">
                                    <a href="<?php echo smart_node_url($feature); ?>">
                                        <?php if (!empty($feature['is_top'])): ?><span class="badge bg-warning text-dark me-1 align-middle"><?php echo __t('front.top', '置顶'); ?></span><?php endif; ?>
                                        <?php echo htmlspecialchars($feature['title']); ?>
                                    </a>
                                </h4>
                                <small class="text-muted"><i class="fa fa-calendar me-1"></i><?php echo date('Y-m-d', intval($feature['pub_time'] ?? 0)); ?></small>
                                <?php if ($mixedText && trim((string) ($feature['description'] ?? '')) !== ''): ?>
                                <p class="text-muted small mt-2 mb-0"><?php echo htmlspecialchars($feature['description']); ?></p>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <div class="<?php echo $mixedText ? 'list-style-list' : 'list-style-list-image zap-article-list'; ?>">
                                <?php foreach ($nodes as $node): ?>
                                <?php if ($mixedText): ?>
                                <a href="<?php echo smart_node_url($node); ?>" class="list-group-item list-group-item-action border-0 border-bottom py-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold">
                                            <?php if (!empty($node['is_top'])): ?><span class="badge bg-warning text-dark me-1 align-middle"><?php echo __t('front.top', '置顶'); ?></span><?php endif; ?>
                                            <?php echo htmlspecialchars($node['title']); ?>
                                        </span>
                                        <small class="text-muted"><i class="fa fa-calendar me-1"></i><?php echo date('Y-m-d', intval($node['pub_time'] ?? 0)); ?></small>
                                    </div>
                                </a>
                                <?php else: ?>
                                <?php echo $this->partial('partials/_list_item', ['node' => $node]); ?>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php echo $this->partial('partials/_pagination', ['page' => $page ?? null]); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php $this->endBlock(); ?>
