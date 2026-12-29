<?php
defined('IN_ZAPCMS') or die('No permission to access');
/**
 * 产品中心组合侧栏：产品分类（全部产品 + 子分类计数） + 热销推荐
 * 可用变量：$productSidebarData（可选，不传则自动调用 basic_product_sidebar_data()）
 */
$psd = $productSidebarData ?? (function_exists('basic_product_sidebar_data') ? basic_product_sidebar_data() : null);

$psHasActiveChild = false;
if (!empty($psd['flatCats']) && is_array($psd['flatCats'])) {
    foreach ($psd['flatCats'] as $fc) {
        if (!empty($fc['active'])) {
            $psHasActiveChild = true;
            break;
        }
    }
}
$psRootActive = !$psHasActiveChild && !empty($psd['rootUrl']);

if (function_exists('_zap_product_menu_icon') === false) {
    function _zap_product_menu_icon(array $item) {
        $t = (string) ($item['title'] ?? '');
        if (mb_strpos($t, '手机') !== false || mb_stripos($t, 'phone') !== false) return 'fa-mobile';
        if (mb_strpos($t, '电脑') !== false || mb_strpos($t, '笔记本') !== false || mb_strpos($t, '平板') !== false) return 'fa-laptop';
        if (mb_strpos($t, '相机') !== false || mb_strpos($t, '影像') !== false) return 'fa-camera';
        if (mb_strpos($t, '配件') !== false) return 'fa-plug';
        return 'fa-cube';
    }
}

if (function_exists('_zap_product_render_menu') === false) {
    function _zap_product_render_menu(array $items, $level = 0) {
        $html = '';
        foreach ($items as $it) {
            $title = htmlspecialchars((string) ($it['title'] ?? ''));
            $url   = htmlspecialchars((string) ($it['url'] ?? '#'), ENT_QUOTES);
            $cur   = !empty($it['active']);
            $icon  = _zap_product_menu_icon($it);
            $cnt   = (int) ($it['_count'] ?? 0);
            $kids  = !empty($it['children']) && is_array($it['children']) ? $it['children'] : [];
            $cls   = trim(($cur ? 'current' : '') . ($level > 0 ? ' sub-item' : ''));
            $html .= '<li' . ($cls !== '' ? ' class="' . $cls . '"' : '') . '>';
            $html .= '<a href="' . $url . '" title="' . $title . '">';
            $html .= '<span class="pd-link-left"><i class="fa ' . $icon . ' pd-cat-icon" aria-hidden="true"></i><span class="pd-cat-text">' . $title . '</span></span>';
            $html .= '<span class="pd-cat-count">' . $cnt . '</span>';
            $html .= '</a>';
            if ($kids) {
                $html .= '<ul class="pd-sub-menu">' . _zap_product_render_menu($kids, $level + 1) . '</ul>';
            }
            $html .= '</li>';
        }
        return $html;
    }
}
?>
<aside class="sidebar col-sm-3 product-sidebar">
    <?php echo widget('sidebar'); ?>
    <?php if (!empty($psd['showCatBlock'])): ?>
    <div class="widget pd-cat-widget">
        <h4><i class="fa fa-cube pd-h4-icon" aria-hidden="true"></i> 产品分类</h4>
        <ul class="pd-cat-menu">
            <li class="root-item<?php echo $psRootActive ? ' current' : ''; ?>">
                <a href="<?php echo htmlspecialchars((string) ($psd['rootUrl'] ?? '#'), ENT_QUOTES); ?>" title="<?php echo htmlspecialchars((string) ($psd['rootTitle'] ?? '产品中心')); ?>">
                    <span class="pd-link-left"><i class="fa fa-th-large pd-cat-icon" aria-hidden="true"></i><span class="pd-cat-text">全部产品</span></span>
                    <span class="pd-cat-count"><?php echo (int) ($psd['rootCount'] ?? 0); ?></span>
                </a>
            </li>
            <?php if (!empty($psd['catTree'])): ?>
                <?php echo _zap_product_render_menu($psd['catTree']); ?>
            <?php endif; ?>
        </ul>
    </div>
    <?php endif; ?>
    <?php if (!empty($psd['hot'])): ?>
    <div class="widget pd-hot-widget">
        <h4><i class="fa fa-fire pd-h4-icon pd-h4-fire" aria-hidden="true"></i> 热销推荐</h4>
        <ul class="pd-hot-list">
            <?php foreach ($psd['hot'] as $hi): ?>
            <li>
                <a href="<?php echo htmlspecialchars((string) $hi['url'], ENT_QUOTES); ?>" class="pd-hot-item">
                    <span class="pd-hot-thumb"><img src="<?php echo htmlspecialchars((string) $hi['thumb'], ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars((string) $hi['title']); ?>" loading="lazy" /></span>
                    <span class="pd-hot-info">
                        <span class="pd-hot-title"><?php echo htmlspecialchars((string) $hi['title']); ?></span>
                        <?php if (($hi['price'] ?? 0) > 0): ?>
                        <span class="pd-hot-price">¥<?php echo number_format((float) $hi['price'], 2); ?></span>
                        <?php endif; ?>
                    </span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</aside>
