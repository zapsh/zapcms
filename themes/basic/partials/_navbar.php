<?php defined('IN_ZAPCMS') or die('No permission to access');

/**
 * 导航菜单 partial（Bootstrap 5）
 * 使用时需在外层传入 $catalogMenu 变量
 *
 * @var array $catalogMenu 栏目菜单数据
 */
$state = pageState();
$navNodeId = $state->nodeId ?? null; // 首页等无 nodeId 时为 null，不做激活比较
$childLastId = [];
?>
<nav class="navbar navbar-expand-lg navbar-default">
    <div class="container">
        <?php
        $brandCustomLogo = trim((string) option('website.logo', ''));
        $brandLogoSrc = function_exists('site_logo_url') ? site_logo_url(theme_url('img/zap_logo_green.svg')) : ($brandCustomLogo !== '' ? $brandCustomLogo : theme_url('img/zap_logo_green.svg'));
        $brandTitle = trim((string) option('website.title', 'ZAP CMS')) ?: 'ZAP CMS';
        ?>
        <a href="<?php echo home_url(); ?>" class="navbar-brand">
            <img src="<?php echo htmlspecialchars($brandLogoSrc, ENT_QUOTES); ?>"<?php echo $brandCustomLogo === '' ? ' width="120"' : ' style="width:auto;max-width:220px;object-fit:contain;"'; ?> alt="<?php echo htmlspecialchars($brandTitle, ENT_QUOTES); ?>">
        </a>
        <button type="button" class="navbar-toggler navbar-toggle" data-bs-toggle="collapse" data-bs-target="#bs-navbar-collapse" aria-controls="bs-navbar-collapse" aria-expanded="false" aria-label="<?php echo __t('front.expand_nav', '展开导航'); ?>">
            <i class="fa fa-bars"></i>
        </button>
        <div class="collapse navbar-collapse" id="bs-navbar-collapse">
            <ul class="navbar-nav main-navbar-nav">
                <li class="nav-item<?php if ($state->isHome) echo ' active'; ?>">
                    <a class="nav-link" href="<?php echo home_url(); ?>"><?php echo __t('front.home', '首页'); ?></a>
                </li>
                <?php while ($menu = array_shift($catalogMenu)):
                    $hasChildren = !empty($menu['children']);
                    $isChild     = count($childLastId) > 0;
                    $isActive    = ($navNodeId !== null && $navNodeId !== ''
                        && (((string) ($menu['id'] ?? '') === (string) $navNodeId
                            || (isset($menu['link_object']) && (string) $menu['link_object'] === (string) $navNodeId)))
                        ) || !empty($menu['exact']); // 仅菜单结构内精确命中（含子项选中时的父级链路）；
                                                     // 不按栏目路径高亮，避免所属栏目分支跟着亮
                    $linkClass   = $isChild ? 'dropdown-item' : 'nav-link';
                    if ($hasChildren) {
                        $linkClass .= ' dropdown-toggle';
                    }
                ?>
                <li class="nav-item<?php
                    echo $hasChildren ? ' dropdown' : '';
                    echo $isActive ? ' active' : '';
                ?>">
                    <a data-id="<?php echo $menu['id']; ?>"
                       href="<?php echo $menu['url'] ?? smart_node_url($menu); ?>"
                       title="<?php echo htmlspecialchars($menu['title']); ?>"
                       class="<?php echo $linkClass; ?>"
                       <?php if ($hasChildren): ?>role="button" aria-expanded="false"<?php endif; ?>>
                        <?php echo htmlspecialchars($menu['title']); ?>
                    </a>
                    <?php if ($hasChildren): ?>
                        <ul class="dropdown-menu">
                        <?php
                        $childLastId[] = end($menu['children'])['id'];
                        while ($children = array_pop($menu['children'])) {
                            array_unshift($catalogMenu, $children);
                        }
                        ?>
                    <?php endif; ?>

                    <?php if ($menu['id'] == end($childLastId)): ?>
                        </ul>
                        <?php array_pop($childLastId); ?>
                    <?php endif; ?>
                </li>
                <?php endwhile; ?>
            </ul>
        </div>
    </div>
</nav>
