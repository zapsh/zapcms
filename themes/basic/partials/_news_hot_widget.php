<?php
defined('IN_ZAPCMS') or die('No permission to access');
/**
 * 文章详情侧栏：热门阅读 Top 列表
 * @var array $hotArticles
 */
if (empty($hotArticles) || !is_array($hotArticles)) {
    return;
}
?>
<div class="widget news-hot-widget">
    <h4><i class="fa fa-fire nh-h4-icon" aria-hidden="true"></i> 热门阅读</h4>
    <ul class="news-hot-list">
        <?php foreach (array_values($hotArticles) as $idx => $ha):
            $rank = $idx + 1;
        ?>
        <li>
            <a href="<?php echo htmlspecialchars((string) ($ha['url'] ?? '#'), ENT_QUOTES); ?>" class="nh-item" title="<?php echo htmlspecialchars((string) ($ha['title'] ?? '')); ?>">
                <span class="nh-rank<?php echo $rank <= 3 ? ' nh-rank-top' : ''; ?>"><?php echo $rank; ?></span>
                <span class="nh-info">
                    <span class="nh-title"><?php echo htmlspecialchars((string) ($ha['title'] ?? '')); ?></span>
                    <span class="nh-meta"><?php echo (int) ($ha['hits'] ?? 0); ?> <?php echo __t('front.views', '次浏览'); ?></span>
                </span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
