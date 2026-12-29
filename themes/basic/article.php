<?php
defined('IN_ZAPCMS') or die('No permission to access');
$this->extend('layout/default');
$this->beginBlock('content');
/**
 * @var array $node
 */
$meta         = $node['meta'] ?? [];
$artCopyright = trim((string) ($meta['article_copyright'] ?? ''));
$imgCopyright = trim((string) ($meta['image_copyright'] ?? ''));
$nd = function_exists('basic_article_detail_data') ? basic_article_detail_data() : [
    'catTitle' => '', 'catUrl' => '', 'hot' => [], 'prev' => null, 'next' => null, 'tags' => [],
];

// 封面使用原图（按比例限制最大高度完整展示，避免 750x480 放大占满首屏）
$coverSrc = trim((string) ($node['image'] ?? ''));
if ($coverSrc !== '') {
    $coverKey = function_exists('storage_key') ? storage_key($coverSrc) : null;
    if ($coverKey !== null && $coverKey !== '' && function_exists('storage_url')) {
        $coverSrc = storage_url($coverKey);
    }
}

$hotWidgetHtml = '';
if (!empty($nd['hot'])) {
    $hotWidgetHtml = $this->partial('partials/_news_hot_widget', ['hotArticles' => $nd['hot']]);
}
?>
    <?php echo $this->partial('partials/_breadcrumb'); ?>
    <div class="container news-detail-page">
        <div class="row">
            <?php echo $this->partial('partials/_sidebar', ['sidebarAfterHtml' => $hotWidgetHtml]); ?>
            <div class="col-sm-9">
                <div class="content-wrap detail-wrap">
                    <div class="row">
                        <div class="col-sm-12">
                            <article class="single-post news-article">
                                <header class="entry-header">
                                    <?php if (!empty($nd['catTitle']) || !empty($node['is_top'])): ?>
                                    <div class="news-top-tags">
                                        <?php if (!empty($nd['catTitle'])): ?>
                                        <a class="news-cat-pill" href="<?php echo htmlspecialchars($nd['catUrl'], ENT_QUOTES); ?>"><i class="fa fa-folder-open-o" aria-hidden="true"></i> <?php echo htmlspecialchars($nd['catTitle']); ?></a>
                                        <?php endif; ?>
                                        <?php if (!empty($node['is_top'])): ?>
                                        <span class="news-top-pill"><?php echo __t('front.top', '置顶'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    <h1 class="entry-title"><?php echo htmlspecialchars($node['title']); ?></h1>
                                    <ul class="entry-meta">
                                        <li><i class="fa fa-calendar-o" aria-hidden="true"></i> <?php echo date('Y-m-d', intval($node['pub_time'] ?? 0) ?: time()); ?></li>
                                        <li><i class="fa fa-eye" aria-hidden="true"></i> <?php echo intval($node['hits'] ?? 0); ?> <?php echo __t('front.views', '次浏览'); ?></li>
                                        <?php if ($artCopyright !== ''): ?>
                                        <li><i class="fa fa-copyright" aria-hidden="true"></i> <?php echo __t('front.copyright', '版权：'); ?><?php echo htmlspecialchars($artCopyright); ?></li>
                                        <?php endif; ?>
                                    </ul>
                                </header><!-- /.entry-header -->
                                <?php if ($coverSrc !== ''): ?>
                                <div class="post-thumbnail">
                                    <img src="<?php echo htmlspecialchars($coverSrc, ENT_QUOTES); ?>" class="img-fluid" alt="<?php echo htmlspecialchars($node['title']); ?>">
                                    <?php if ($imgCopyright !== '' && $imgCopyright !== $artCopyright): ?>
                                    <span class="news-thumb-copyright"><i class="fa fa-copyright" aria-hidden="true"></i> <?php echo htmlspecialchars($imgCopyright); ?></span>
                                    <?php endif; ?>
                                </div><!-- /.post-thumbnail -->
                                <?php endif; ?>
                                <div class="entry-content">
                                    <?php echo $node['content']; ?>
                                </div><!-- /.entry-content -->
                                <div class="news-footer-tools">
                                    <?php if (!empty($nd['tags'])): ?>
                                    <div class="news-tags">
                                        <span class="news-tags-label"><i class="fa fa-tags" aria-hidden="true"></i> 标签：</span>
                                        <?php foreach ($nd['tags'] as $tg): ?>
                                        <a class="news-tag-pill" href="<?php echo htmlspecialchars($tg['url'], ENT_QUOTES); ?>" rel="tag"><?php echo htmlspecialchars($tg['title']); ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                    <div class="news-actions">
                                        <button type="button" class="news-share-btn" id="newsCopyLinkBtn">
                                            <i class="fa fa-link" aria-hidden="true"></i> <span>复制链接</span>
                                        </button>
                                        <?php if (!empty($nd['catUrl'])): ?>
                                        <a class="news-back-btn" href="<?php echo htmlspecialchars($nd['catUrl'], ENT_QUOTES); ?>"><i class="fa fa-arrow-left" aria-hidden="true"></i> 返回列表</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article><!-- /.single-post -->

                            <nav class="news-prev-next" aria-label="文章导航">
                                <?php if (!empty($nd['prev'])): ?>
                                <a class="npn-item npn-prev" href="<?php echo htmlspecialchars($nd['prev']['url'], ENT_QUOTES); ?>">
                                    <span class="npn-label"><i class="fa fa-angle-left" aria-hidden="true"></i> 上一篇</span>
                                    <span class="npn-title"><?php echo htmlspecialchars($nd['prev']['title']); ?></span>
                                </a>
                                <?php else: ?>
                                <div class="npn-item npn-prev npn-empty">
                                    <span class="npn-label"><i class="fa fa-angle-left" aria-hidden="true"></i> 上一篇</span>
                                    <span class="npn-title">没有更多了</span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($nd['next'])): ?>
                                <a class="npn-item npn-next" href="<?php echo htmlspecialchars($nd['next']['url'], ENT_QUOTES); ?>">
                                    <span class="npn-label">下一篇 <i class="fa fa-angle-right" aria-hidden="true"></i></span>
                                    <span class="npn-title"><?php echo htmlspecialchars($nd['next']['title']); ?></span>
                                </a>
                                <?php else: ?>
                                <div class="npn-item npn-next npn-empty">
                                    <span class="npn-label">下一篇 <i class="fa fa-angle-right" aria-hidden="true"></i></span>
                                    <span class="npn-title">没有更多了</span>
                                </div>
                                <?php endif; ?>
                            </nav>
                        </div>
                    </div>
                </div><!-- /.content-wrap -->
            </div>
        </div>
    </div>
<script>
(function () {
    var btn = document.getElementById('newsCopyLinkBtn');
    if (!btn) { return; }
    btn.addEventListener('click', function () {
        var url  = window.location.href;
        var text = btn.querySelector('span');
        function done() {
            if (!text) { return; }
            var old = text.textContent;
            text.textContent = '已复制';
            btn.classList.add('copied');
            setTimeout(function () {
                text.textContent = old;
                btn.classList.remove('copied');
            }, 1800);
        }
        function fallback() {
            try {
                var ta = document.createElement('textarea');
                ta.value = url;
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            } catch (e) {}
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(done).catch(fallback);
        } else {
            fallback();
        }
    });
})();
</script>
<?php $this->endBlock(); ?>
