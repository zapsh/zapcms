<?php defined('IN_ZAPCMS') or die('No permission to access');
/**
 * 下载中心组合侧栏：相关分类（可选，>1 个分类时显示）+ 热门下载 Top5 + 下载帮助卡片
 * 供 download_list.php 与 download.php 共用。
 */
$dl = (isset($dlSidebar) && is_array($dlSidebar)) ? $dlSidebar : basic_download_sidebar_data();

if (!function_exists('_zap_download_sidebar_menu')) {
    function _zap_download_sidebar_menu(array $items): string
    {
        $html = '';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $children = !empty($item['children']) && is_array($item['children']) ? $item['children'] : [];
            $selfActive = !empty($item['active']);
            $childActive = false;
            foreach ($children as $ch) {
                if (is_array($ch) && !empty($ch['active'])) {
                    $childActive = true;
                    break;
                }
            }

            $cls = [];
            if ($selfActive && !$childActive) {
                $cls[] = 'current';
            }
            if ($childActive) {
                $cls[] = 'current-ancestor';
            }

            $href = htmlspecialchars((string) ($item['url'] ?? '#'), ENT_QUOTES);
            $text = htmlspecialchars((string) ($item['title'] ?? ''), ENT_QUOTES);
            $html .= '<li' . ($cls ? ' class="' . implode(' ', $cls) . '"' : '') . '>';
            $html .= '<a href="' . $href . '" title="' . $text . '">' . $text;
            if (isset($item['_count']) && $item['_count'] !== '') {
                $html .= '<span class="faq-cat-count">' . (int) $item['_count'] . '</span>';
            }
            $html .= '</a>';
            if ($children) {
                $html .= '<ul class="sub-menu">' . _zap_download_sidebar_menu($children) . '</ul>';
            }
            $html .= '</li>';
        }
        return $html;
    }
}
?>
<aside class="sidebar col-sm-3 download-sidebar">
    <?php echo widget('sidebar'); ?>

    <?php if (!empty($dl['showCats']) && !empty($dl['catTree'])): ?>
    <div class="widget download-cat-widget">
        <h4><i class="fa fa-folder-open-o dl-h4-icon"></i>相关分类</h4>
        <ul>
            <?php echo _zap_download_sidebar_menu($dl['catTree']); ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="widget download-hot-widget">
        <h4><i class="fa fa-fire dl-h4-icon"></i>热门下载</h4>
        <?php if (!empty($dl['hot'])): ?>
        <ul class="download-hot-list">
            <?php foreach ($dl['hot'] as $idx => $item):
                $rank = $idx + 1;
                $isCurItem = !empty($item['id']) && (int) $item['id'] === (int) ($dl['currentNodeId'] ?? 0);
            ?>
            <li<?php echo $isCurItem ? ' class="current"' : ''; ?>>
                <a href="<?php echo htmlspecialchars($item['url'], ENT_QUOTES); ?>" title="<?php echo htmlspecialchars($item['title'], ENT_QUOTES); ?>">
                    <span class="dl-hot-rank<?php echo $rank <= 3 ? ' dl-rank-' . $rank : ''; ?>"><?php echo $rank; ?></span>
                    <span class="dl-hot-info">
                        <span class="dl-hot-title"><?php echo htmlspecialchars($item['title']); ?></span>
                        <span class="dl-hot-meta"><i class="fa fa-download"></i> <?php echo number_format((int) ($item['hits'] ?? 0)); ?> 次下载</span>
                    </span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="dl-side-empty">暂无下载资源</p>
        <?php endif; ?>
    </div>

    <div class="widget download-help-widget">
        <div class="dl-help-head">
            <span class="dl-help-badge"><i class="fa fa-question-circle"></i></span>
            <div>
                <div class="dl-help-title">下载帮助</div>
                <div class="dl-help-sub">遇到问题？看看这里</div>
            </div>
        </div>
        <p class="dl-help-text">下载、解压或安装过程中遇到问题？可以先查看我们的常见问题说明。</p>
        <a class="dl-help-link" href="<?php echo htmlspecialchars($dl['helpUrl'] ?? '/faq.html', ENT_QUOTES); ?>">
            <span><i class="fa fa-comments-o"></i> 常见问题解答</span>
            <i class="fa fa-angle-right dl-help-arrow"></i>
        </a>
    </div>
</aside>
