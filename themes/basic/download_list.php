<?php
defined('IN_ZAPCMS') or die('No permission to access');
$this->extend('layout/default');
$this->beginBlock('content');
/**
 * 文件下载模型列表页：组合侧栏 + 资源卡片（封面/格式角标/大小/下载入口）
 * @var array $nodes
 */
$dlSidebar  = basic_download_sidebar_data();
$dlCatalog  = pageState()->catalog ?: (pageState()->node ?: []);
$dlTitle    = trim((string) ($dlCatalog['title'] ?? '')) ?: '下载中心';
$dlDesc     = trim(strip_tags((string) ($dlCatalog['description'] ?? '')));
$totalDl    = (!empty($page) && is_object($page) && method_exists($page, 'total')) ? (int) $page->total() : count($nodes ?: []);
$hasItems   = !empty($nodes) && is_array($nodes);
$dlFormatIcon = static function (string $ext): string {
    return match ($ext) {
        'zip', 'rar', '7z', 'gz', 'tar', 'bz2' => 'fa-file-archive-o',
        'pdf' => 'fa-file-pdf-o',
        'doc', 'docx' => 'fa-file-word-o',
        'xls', 'xlsx', 'csv' => 'fa-file-excel-o',
        'ppt', 'pptx' => 'fa-file-powerpoint-o',
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp' => 'fa-file-image-o',
        'mp4', 'avi', 'mov', 'mkv' => 'fa-file-video-o',
        'mp3', 'wav', 'flac' => 'fa-file-audio-o',
        'exe', 'msi', 'apk', 'dmg' => 'fa-cogs',
        'php', 'js', 'css', 'html', 'json' => 'fa-file-code-o',
        default => 'fa-file-o',
    };
};
?>
    <?php echo $this->partial('partials/_breadcrumb'); ?>
    <div class="container">
        <div class="row download-layout">
            <?php echo $this->partial('partials/_download_sidebar', ['dlSidebar' => $dlSidebar]); ?>
            <div class="col-sm-9">
                <div class="content-wrap dl-page" style="margin-bottom:30px">
                    <div class="dl-page-head">
                        <div class="dl-page-title-wrap">
                            <h1 class="dl-page-title"><?php echo htmlspecialchars($dlTitle); ?></h1>
                            <span class="dl-total-badge">共 <?php echo number_format($totalDl); ?> 个资源</span>
                        </div>
                        <?php if ($dlDesc !== ''): ?>
                            <p class="dl-page-desc"><?php echo htmlspecialchars($dlDesc); ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($dlSidebar['showCats']) && count($dlSidebar['flatCats']) > 1): ?>
                    <div class="dl-cat-pills">
                        <?php foreach ($dlSidebar['flatCats'] as $catLink): ?>
                            <a href="<?php echo htmlspecialchars($catLink['url'], ENT_QUOTES); ?>" class="<?php echo !empty($catLink['active']) ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($catLink['title']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!$hasItems): ?>
                        <div class="dl-empty-card">
                            <i class="fa fa-cloud-download"></i>
                            <p><?php echo __t('front.no_download_content', '暂无下载资源，敬请期待'); ?></p>
                        </div>
                    <?php else: ?>
                    <div class="row dl-grid">
                        <?php foreach ($nodes as $node):
                            $nodeId   = (int) ($node['id'] ?? 0);
                            $imgW     = (int) \zapcms\services\NodeType::getConfig($node['node_type'] ?? 'download', 'list_image_width', 270);
                            $imgH     = (int) \zapcms\services\NodeType::getConfig($node['node_type'] ?? 'download', 'list_image_height', 210);
                            $meta     = $node['meta'] ?? [];
                            $fileExt  = strtolower(trim((string) ($meta['file_ext'] ?? '')));
                            $extLabel = $fileExt !== '' ? strtoupper($fileExt) : 'FILE';
                            $fileSize = trim((string) ($meta['file_size'] ?? ''));
                            $excerpt  = trim(strip_tags((string) ($node['excerpt'] ?? $node['description'] ?? '')));
                            $url      = smart_node_url($node);
                        ?>
                        <div class="col-sm-6 col-md-4 dl-col">
                            <div class="dl-card">
                                <a class="dl-card-thumb<?php echo trim((string) ($node['image'] ?? '')) === '' ? ' dl-thumb-cover' : ''; ?>" href="<?php echo htmlspecialchars($url, ENT_QUOTES); ?>" title="<?php echo htmlspecialchars($node['title'], ENT_QUOTES); ?>">
                                    <?php if (trim((string) ($node['image'] ?? '')) === ''): ?>
                                        <i class="fa <?php echo $dlFormatIcon($fileExt); ?>"></i>
                                        <span class="dl-cover-ext"><?php echo htmlspecialchars($extLabel); ?></span>
                                    <?php else: ?>
                                        <img src="<?php echo htmlspecialchars(\zapcms\helpers\ThumbHelper::thumb($node['image'], $imgW, $imgH), ENT_QUOTES); ?>"
                                             alt="<?php echo htmlspecialchars($node['title']); ?>" loading="lazy" />
                                    <?php endif; ?>
                                    <span class="dl-ext-badge"><?php echo htmlspecialchars($extLabel); ?></span>
                                </a>
                                <div class="dl-card-body">
                                    <h3 class="dl-card-title">
                                        <a href="<?php echo htmlspecialchars($url, ENT_QUOTES); ?>" title="<?php echo htmlspecialchars($node['title'], ENT_QUOTES); ?>">
                                            <?php echo htmlspecialchars($node['title']); ?>
                                        </a>
                                    </h3>
                                    <?php if ($excerpt !== ''): ?>
                                        <p class="dl-card-excerpt"><?php echo htmlspecialchars(mb_substr($excerpt, 0, 60)); ?></p>
                                    <?php endif; ?>
                                    <div class="dl-card-meta">
                                        <?php if ($fileExt !== ''): ?>
                                            <span><i class="fa fa-file-o"></i> <?php echo htmlspecialchars($extLabel); ?></span>
                                        <?php endif; ?>
                                        <?php if ($fileSize !== ''): ?>
                                            <span><i class="fa fa-hdd-o"></i> <?php echo htmlspecialchars($fileSize); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="dl-card-foot">
                                    <span class="dl-card-date">
                                        <?php if (!empty($node['pub_time'])): ?>
                                            <i class="fa fa-calendar-o"></i> <?php echo date('Y-m-d', is_numeric($node['pub_time']) ? (int) $node['pub_time'] : (int) strtotime((string) $node['pub_time'])); ?>
                                        <?php endif; ?>
                                    </span>
                                    <a class="dl-card-btn" href="<?php echo htmlspecialchars($url, ENT_QUOTES); ?>">
                                        <i class="fa fa-download"></i> 下载
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php echo $this->partial('partials/_pagination', ['page' => $page ?? null]); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php $this->endBlock(); ?>
