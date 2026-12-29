<?php defined('IN_ZAPCMS') or die('No permission to access');

// 优先使用传入参数，否则按需惰性获取（Nav 服务，带请求级缓存）
$state = pageState();
$title = htmlspecialchars(
    ($node['title'] ?? '') ?: ($state->node['title'] ?? '')
);

// 侧栏栏目导航：显式传入 subCatalogList（含空数组）时不回退 category_nav()，避免额外菜单查询
$catalogs = isset($subCatalogList) ? $subCatalogList : category_nav();

// 栏目路径首项作为标题（搜索页等无栏目路径时安全降级）
$catalogPaths = catalog_path();
$firstCatalog = $catalogPaths[0] ?? null;
$firstCatalogTitle = $firstCatalog['title'] ?? '';

$lastCatalog = !empty($catalogPaths) ? end($catalogPaths) : null;
$lastCatalogId = (int)($lastCatalog['id'] ?? 0);

/**
 * 判断菜单项或其子孙是否处于激活链路
 *
 * MenuItem 结构带 active 标记（PageState::markActivePath 已标记自身及全部祖先）；
 * 旧栏目树结构无该标记，用「当前栏目 id」兜底比对。
 */
if (!function_exists('_zap_sidebar_item_active')) {
    function _zap_sidebar_item_active(array $item, int $lastCatalogId): bool
    {
        if (!empty($item['active'])) {
            return true;
        }
        if ($lastCatalogId > 0 && (int)($item['id'] ?? 0) === $lastCatalogId) {
            return true;
        }
        foreach (($item['children'] ?? []) as $child) {
            if (is_array($child) && _zap_sidebar_item_active($child, $lastCatalogId)) {
                return true;
            }
        }
        return false;
    }
}

/**
 * 递归渲染侧边栏菜单
 *
 * 数据源统一是 menu_items 菜单树（含 url/target/active/children）；
 * 仍保留对旧栏目行（slug/node_type/link_*）的渲染兼容，便于第三方传入。
 * 选中子项时父级追加 current-ancestor 类同步高亮。
 */
if (!function_exists('_zap_sidebar_render_menu')) {
    function _zap_sidebar_render_menu(array $items, int $lastCatalogId, int $level = 0): string
    {
        $html = '';
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $hasChildren = !empty($item['children']);

            $hasActiveChild = false;
            foreach (($item['children'] ?? []) as $child) {
                if (is_array($child) && _zap_sidebar_item_active($child, $lastCatalogId)) {
                    $hasActiveChild = true;
                    break;
                }
            }
            $selfActive = _zap_sidebar_item_active($item, $lastCatalogId) && !$hasActiveChild;

            $classes = [];
            if ($selfActive) {
                $classes[] = 'current';
            }
            if ($hasActiveChild) {
                $classes[] = 'current-ancestor';
            }

            // MenuItem 项已解析好 url/target；旧栏目行走 smart_node_url
            $isLinkUrl  = ($item['node_type'] ?? '') === 'link-url';
            $href       = $item['url'] ?? smart_node_url($item);
            $linkTarget = $item['target'] ?? ($isLinkUrl ? ($item['link_target'] ?? '') : '');

            $html .= '<li' . ($classes ? ' class="' . implode(' ', $classes) . '"' : '') . '>';
            $html .= '<a href="' . htmlspecialchars($href, ENT_QUOTES) . '"'
                . ' title="' . htmlspecialchars($item['title'] ?? '', ENT_QUOTES) . '"'
                . (($linkTarget === '_blank') ? ' target="_blank" rel="noopener"' : '') . '>';
            $html .= htmlspecialchars($item['title'] ?? '', ENT_QUOTES);
            if (isset($item['_count']) && $item['_count'] !== '') {
                $html .= '<span class="faq-cat-count">' . (int) $item['_count'] . '</span>';
            }
            $html .= '</a>';

            if ($hasChildren) {
                $html .= '<ul class="sub-menu">';
                $html .= _zap_sidebar_render_menu($item['children'], $lastCatalogId, $level + 1);
                $html .= '</ul>';
            }
            $html .= '</li>';
        }
        return $html;
    }
}

if (!function_exists('_zap_sidebar_menu_icon')) {
    function _zap_sidebar_menu_icon(array $item): string
    {
        $t = (string) ($item['title'] ?? '');
        $u = strtolower((string) ($item['url'] ?? ''));
        if (mb_strpos($t, '联系我们') !== false || mb_strpos($t, '联系') !== false) return 'fa-envelope-o';
        if (mb_strpos($t, '荣耀') !== false || mb_strpos($t, '荣誉') !== false || mb_strpos($t, '资质') !== false) return 'fa-trophy';
        if (mb_strpos($t, '历程') !== false || mb_strpos($t, '历史') !== false || mb_strpos($t, '发展') !== false) return 'fa-history';
        if (mb_strpos($t, '公司简介') !== false || mb_strpos($t, '关于我们') !== false || mb_strpos($t, '关于') !== false) return 'fa-building-o';
        if (mb_strpos($t, '新闻') !== false || mb_strpos($t, '资讯') !== false) return 'fa-newspaper-o';
        if (mb_strpos($t, '产品') !== false) return 'fa-cube';
        if (mb_strpos($t, '下载') !== false) return 'fa-download';
        if (mb_strpos($t, '常见') !== false || mb_strpos($t, '问答') !== false) return 'fa-question-circle-o';
        if (strpos($u, 'contact') !== false) return 'fa-envelope-o';
        if (strpos($u, 'about') !== false) return 'fa-building-o';
        return 'fa-file-text-o';
    }
}

// 单个后台菜单分支（如 left 菜单的「公司简介」支）：平铺根节点与子项为同级图标菜单
$flatBranch = null;
if (!isset($subCatalogList) && count($catalogs) === 1
    && isset($catalogs[0]['url']) && !empty($catalogs[0]['children']) && is_array($catalogs[0]['children'])) {
    $flatBranch = $catalogs[0];
}
$flatItems = [];
if ($flatBranch !== null) {
    $curNodeId = (int) ($state['nodeId'] ?? 0);
    $curCatId  = (int) ($state['catalogId'] ?? 0);
    $rootCopy  = $flatBranch;
    $rootKids  = $rootCopy['children'];
    unset($rootCopy['children']);
    $flatItems = array_merge([$rootCopy], $rootKids);

    // 优先精确命中当前内容节点 id，其次所属栏目 id，最后叶子 active 兜底
    foreach ($flatItems as $fi) {
        $ids = array_filter([(int) ($fi['id'] ?? 0), (int) ($fi['ref_id'] ?? 0)]);
        if ($curNodeId > 0 && in_array($curNodeId, $ids, true)) {
            $flatActiveKey = md5((string) ($fi['url'] ?? '') . '|' . $fi['title']);
            break;
        }
    }
    if (!isset($flatActiveKey)) {
        foreach ($flatItems as $fi) {
            $ids = array_filter([(int) ($fi['id'] ?? 0), (int) ($fi['ref_id'] ?? 0)]);
            if (($curCatId > 0 && in_array($curCatId, $ids, true)) || (!empty($fi['active']) && empty($fi['children']))) {
                $flatActiveKey = md5((string) ($fi['url'] ?? '') . '|' . $fi['title']);
                break;
            }
        }
    }
}
?>
<aside class="sidebar col-sm-3<?php echo $flatBranch !== null ? ' sidebar-flat-aside' : ' catalog-nav-aside'; ?>">
    <?php
    // widget area
    echo widget('sidebar');
    ?>
    <?php if ($flatBranch !== null): ?>
    <div class="widget sidebar-flat-widget">
        <h4><i class="fa fa-folder-open-o sf-h4-icon" aria-hidden="true"></i> <?php echo e((string) ($flatBranch['title'] ?? '')); ?></h4>
        <ul class="sidebar-flat-menu">
            <?php foreach ($flatItems as $fi):
                $fiHref   = htmlspecialchars((string) ($fi['url'] ?? '#'), ENT_QUOTES);
                $fiText   = (string) ($fi['title'] ?? '');
                $fiEsc    = htmlspecialchars($fiText, ENT_QUOTES);
                $fiKey    = md5((string) ($fi['url'] ?? '') . '|' . $fiText);
                $isCur    = isset($flatActiveKey) && $fiKey === $flatActiveKey;
                $fiTarget = (($fi['target'] ?? '') === '_blank') ? ' target="_blank" rel="noopener"' : '';
            ?>
            <li<?php echo $isCur ? ' class="current"' : ''; ?>>
                <a href="<?php echo $fiHref; ?>" title="<?php echo $fiEsc; ?>"<?php echo $fiTarget; ?>>
                    <i class="fa <?php echo _zap_sidebar_menu_icon($fi); ?> flat-item-icon" aria-hidden="true"></i>
                    <span class="flat-item-text"><?php echo htmlspecialchars($fiText); ?></span>
                    <i class="fa fa-angle-right flat-item-arrow" aria-hidden="true"></i>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php elseif (!empty($catalogs)): ?>
    <?php
    $rootBranch = is_array($catalogs[0] ?? null) ? $catalogs[0] : [];
    // 仅剥离「单根虚拟包装节点」（无 url 键、仅含 title+children，来自 getCatalogSidebarMenu / wrapFullTree）；
    // 后台菜单树（带 url 的多个顶级菜单项）整棵渲染，避免只剩第一个菜单分支的子项。
    if (count($catalogs) === 1 && !isset($rootBranch['url']) && !empty($rootBranch['children']) && is_array($rootBranch['children'])) {
        $sidebarItems = $rootBranch['children'];
    } else {
        $sidebarItems = $catalogs;
    }
    ?>
    <div class="widget catalog-nav-widget">
        <h4><?php $navHeadingIcon = !empty($sidebarHeadingIcon) ? $sidebarHeadingIcon : 'fa fa-folder-open-o'; ?><i class="<?php echo htmlspecialchars($navHeadingIcon, ENT_QUOTES); ?> cat-nav-h4-icon" aria-hidden="true"></i> <?php echo e(isset($sidebarHeading) && $sidebarHeading !== '' ? $sidebarHeading : (!empty($firstCatalogTitle) ? $firstCatalogTitle : $title)); ?></h4>
        <ul>
            <?php echo _zap_sidebar_render_menu($sidebarItems, $lastCatalogId); ?>
        </ul>
    </div>
    <?php endif; ?>
    <?php if (!empty($sidebarAfterHtml)): ?>
        <?php echo $sidebarAfterHtml; ?>
    <?php endif; ?>
</aside>
