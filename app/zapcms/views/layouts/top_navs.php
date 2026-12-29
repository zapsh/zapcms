<aside class="app-sidebar bg-dark shadow" data-bs-theme="dark" data-enable-persistence="true">
    <style>
.app-sidebar.bg-dark { background-color: #1e2530 !important; }
.app-sidebar .sidebar-brand { border-bottom: 1px solid rgba(255, 255, 255, .07); }
.app-sidebar .brand-link { border-bottom: 0 !important; }
.app-sidebar .brand-text { color: rgba(255, 255, 255, .92); letter-spacing: .03em; }

.app-sidebar .sidebar-menu { padding-left: .65rem; padding-right: .65rem; }
.app-sidebar .sidebar-menu .nav-link {
  border-radius: .55rem;
  font-size: .875rem;
  margin-bottom: 2px;
  transition: background-color .18s ease, color .18s ease, box-shadow .18s ease;
}
.app-sidebar .sidebar-menu .nav-icon {
  color: rgba(255, 255, 255, .48);
  transition: color .18s ease;
}

/* 悬停与父级展开：保持低饱和，不与叶子激活项争夺视觉焦点 */
.app-sidebar .sidebar-menu .nav-link:hover,
.app-sidebar .sidebar-menu .nav-link:focus {
  background-color: rgba(255, 255, 255, .07);
  color: #fff;
}
.app-sidebar .sidebar-menu .nav-link:hover .nav-icon,
.app-sidebar .sidebar-menu .nav-link:focus .nav-icon { color: rgba(255, 255, 255, .88); }

.app-sidebar .sidebar-menu > .nav-item > .nav-link.active,
.app-sidebar .sidebar-menu > .nav-item.menu-open > .nav-link,
.app-sidebar .sidebar-menu > .nav-item.menu-open > .nav-link.active {
  background-color: rgba(255, 255, 255, .085);
  color: #fff;
}
.app-sidebar .sidebar-menu > .nav-item.menu-open > .nav-link .nav-icon { color: #60a5fa; }

/* 顶级叶子菜单激活态：品牌蓝渐变胶囊 */
.app-sidebar .sidebar-menu > .nav-item:not(.menu-open):not(:has(ul)) > .nav-link.active,
.app-sidebar .sidebar-menu > .nav-item > .nav-link.active:not([href="#"]) {
  background: linear-gradient(90deg, #2563eb 0%, #3b82f6 100%);
  color: #fff;
  font-weight: 500;
  box-shadow: 0 4px 12px rgba(37, 99, 235, .28);
}
.app-sidebar .sidebar-menu > .nav-item:not(.menu-open) > .nav-link.active .nav-icon { color: #fff; }

/* 子菜单：细引导线 + 缩进层级 */
.app-sidebar .sidebar-menu > .nav-item > .nav-treeview {
  background-color: transparent;
  border-left: 1px solid rgba(255, 255, 255, .09);
  border-radius: 0;
  margin: .1rem 0 .25rem .95rem;
  padding: 0 0 0 .4rem;
}
.app-sidebar .sidebar-menu > .nav-item > .nav-treeview > .nav-item > .nav-link {
  position: relative;
  padding: .45rem .65rem .45rem .95rem;
  font-size: .84rem;
  color: rgba(255, 255, 255, .64);
}
.app-sidebar .sidebar-menu > .nav-item > .nav-treeview > .nav-item > .nav-link:hover,
.app-sidebar .sidebar-menu > .nav-item > .nav-treeview > .nav-item > .nav-link:focus {
  background-color: rgba(255, 255, 255, .06);
  color: rgba(255, 255, 255, .95);
}
.app-sidebar .sidebar-menu > .nav-item > .nav-treeview > .nav-item > .nav-link.active,
.app-sidebar .sidebar-menu .nav-treeview .nav-link.active {
  background-color: rgba(59, 130, 246, .22);
  color: #fff;
  font-weight: 500;
  box-shadow: none;
}
.app-sidebar .sidebar-menu > .nav-item > .nav-treeview > .nav-item > .nav-link.active::before {
  content: '';
  position: absolute;
  left: 0;
  top: 24%;
  bottom: 24%;
  width: 3px;
  border-radius: 3px;
  background: #60a5fa;
}
.app-sidebar .sidebar-menu > .nav-item > .nav-treeview > .nav-item > .nav-link.active .nav-icon { color: #93c5fd; }
.app-sidebar .sidebar-menu .nav-treeview .nav-link .nav-icon { flex-shrink: 0; font-size: .8rem; opacity: .9; }
.app-sidebar .sidebar-menu .nav-treeview .nav-link.active .nav-icon { opacity: 1; }

.app-sidebar .nav-treeview .nav-treeview-nested {
  background-color: transparent;
  border-left: 1px solid rgba(255, 255, 255, .08);
  margin: .05rem 0 .2rem .95rem;
}

.app-sidebar .docs-btn {
  color: rgba(255, 255, 255, .78);
  border: 1px solid rgba(255, 255, 255, .15);
  background: rgba(255, 255, 255, .03);
  font-size: .8rem;
  padding: .42rem .75rem;
}
.app-sidebar .docs-btn:hover {
  color: #fff;
  border-color: rgba(255, 255, 255, .32);
  background: rgba(255, 255, 255, .08);
}

.docs-btn-text {
  white-space: nowrap;
  overflow: hidden;
  opacity: 1;
  max-width: 150px;
  transition: opacity .3s ease-in-out, max-width .4s ease-in-out;
}
body.sidebar-mini:not(.sidebar-open) .docs-btn-text { opacity: 0; max-width: 0; }
body.sidebar-mini:not(.sidebar-open) .app-sidebar .sidebar-menu { padding-left: .3rem; padding-right: .3rem; }
body.sidebar-mini:not(.sidebar-open) .app-sidebar .docs-btn i { margin-left: 0 !important; margin-right: 0 !important; }
    </style>
    <!-- 侧边栏品牌区域 -->
    <div class="sidebar-brand">
        <a href="<?php echo \zap\facades\Url::action('Index'); ?>" class="brand-link text-decoration-none">
            <img src="<?php echo base_url();?>/assets/admin/img/zap_logo_white.svg" alt="ZAP" class="brand-image opacity-75 shadow" width="26" height="26" onerror="this.style.display='none'">
            <span class="brand-text fw-light ms-2">CMS</span>
        </a>
    </div>

    <!-- 侧边栏菜单滚动区 -->
    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column nav-indent <?php echo \zapcms\Hook::fire('admin_menu_class'); ?>" data-zui-toggle="treeview" role="menu" data-accordion="false">
                <?php echo \zapcms\Hook::fire('admin_menu_before'); ?>
                <li class="nav-item">
                    <a href="<?php echo \zap\facades\Url::action('Index'); ?>" class="nav-link">
                        <i class="nav-icon fa-solid fa-gauge-high"></i>
                        <p><?php echo __t('menu.dashboard', '控制面板'); ?></p>
                    </a>
                </li>
                <?php
                use zap\facades\Url;
                use zapcms\services\AdminMenu;

                $menuTree = AdminMenu::instance()->getTreeArray();

                // 按角色权限递归过滤（约定：admin_menu_{id} 为权限 key）
                $rbac       = app()->rbac;
                $needFilter = $rbac !== null && !$rbac->isSuperAdmin();
                // 只取一次权限键，循环内 in_array 比对，避免逐菜单项调用 check()（N+1）
                $perms      = $needFilter ? $rbac->permissions() : [];
                $filterMenu = function (array $items) use (&$filterMenu, $perms, $needFilter): array {
                    $out = [];
                    foreach ($items as $item) {
                        $id = (int) ($item['id'] ?? 0);
                        if ($needFilter && !in_array("admin_menu_{$id}", $perms, true)) {
                            continue;
                        }
                        if (!empty($item['children'])) {
                            $item['children'] = $filterMenu($item['children']);
                            // 纯分组（自身无链接）且子项全被过滤 → 隐藏
                            if (empty($item['children']) && empty($item['link_to'])) {
                                continue;
                            }
                        }
                        $out[] = $item;
                    }
                    return $out;
                };
                $menuTree = $filterMenu($menuTree);

                // 自身或任意子孙命中当前路由 → 该项及其祖先高亮 / 展开
                $menuActive = function (array $item) use (&$menuActive): bool {
                    $rule = (string) ($item['active_rule'] ?? '');
                    if ($rule !== '' && Url::active($rule)) {
                        return true;
                    }
                    $action = Url::action($item['link_to'] ?? '');
                    if ($action && $action !== '#' && Url::active($action)) {
                        return true;
                    }
                    foreach (($item['children'] ?? []) as $child) {
                        if (is_array($child) && $menuActive($child)) {
                            return true;
                        }
                    }
                    return false;
                };

                $iconOf = function ($icon): string {
                    $icon = trim((string) ($icon ?: 'fas fa-circle'));
                    // 已带样式前缀（fa / fas / far / fab / fa-solid / fa-regular 等）时原样使用，避免拼出 "fa far" 或 "fa fa-solid"
                    if (preg_match('/(^|\s)(fa|fas|far|fab|fa-solid|fa-regular|fa-brands|fa-light|fa-duotone|fa-thin)(\s|$)/', $icon)) {
                        return $icon;
                    }
                    // 仅写类名（如 fa-home）时补 fa-solid，写裸名称（如 home）时补全为 fa-solid fa-home
                    if (preg_match('/(^|\s)fa-[a-z0-9-]+/', $icon)) {
                        return 'fa-solid ' . $icon;
                    }
                    return 'fa-solid fa-' . ltrim($icon, '-');
                };

                /**
                 * 递归渲染任意层级菜单。
                 * 二级及以下的「有子项且自身有 action」父项：主链接仍可进入自身页面，
                 * 展开箭头是独立的 href="#" 按钮（treeview JS 会阻止默认跳转变展开）。
                 */
                $renderMenu = function (array $items, int $depth = 0) use (&$renderMenu, $menuActive, $iconOf): void {
                    foreach ($items as $item) {
                        $title = (string) ($item['title'] ?? $item['name'] ?? '');
                        if ($title === '') {
                            continue;
                        }
                        // 菜单标题翻译：有 i18n_key 时按 key 查译文，查不到回退数据库里的 title
                        $i18nKey = trim((string) ($item['i18n_key'] ?? ''));
                        if ($i18nKey !== '') {
                            $title = __t('menu.' . $i18nKey, $title);
                        }
                        $children    = $item['children'] ?? [];
                        $hasChildren = !empty($children);
                        $action      = Url::action($item['link_to'] ?? '');
                        if (empty($action)) {
                            $action = '#';
                        }
                        $active    = $menuActive($item);
                        $liClass   = 'nav-item' . ($hasChildren && $active ? ' menu-open' : '');
                        $linkExtra = $active ? ' active' : '';
                        $icon      = $iconOf($item['icon'] ?? '');

                        echo '<li class="' . e($liClass) . '">';

                        if ($hasChildren && $depth > 0 && $action !== '#') {
                            echo '<div class="nav-link nav-link-group p-0 d-flex align-items-center' . $linkExtra . '">';
                            echo '<a href="' . e($action) . '" class="nav-link flex-grow-1' . $linkExtra . '">';
                            echo '<i class="nav-icon ' . htmlspecialchars($icon) . '"></i><p>' . htmlspecialchars($title) . '</p>';
                            echo '</a>';
                            echo '<a href="#" class="nav-link nav-link-toggle flex-grow-0 px-2" aria-label="展开子菜单">';
                            echo '<i class="nav-arrow fas fa-angle-left right"></i></a>';
                            echo '</div>';
                        } elseif ($hasChildren) {
                            echo '<a href="#" class="nav-link' . $linkExtra . '" role="button">';
                            echo '<i class="nav-icon ' . htmlspecialchars($icon) . '"></i>';
                            echo '<p>' . htmlspecialchars($title) . '<i class="nav-arrow fas fa-angle-left right"></i></p>';
                            echo '</a>';
                        } else {
                            echo '<a href="' . e($action) . '" class="nav-link' . $linkExtra . '">';
                            echo '<i class="nav-icon ' . htmlspecialchars($icon) . '"></i>';
                            echo '<p>' . htmlspecialchars($title) . '</p>';
                            echo '</a>';
                        }

                        if ($hasChildren) {
                            echo '<ul class="nav nav-treeview' . ($depth >= 1 ? ' nav-treeview-nested' : '') . '">';
                            $renderMenu($children, $depth + 1);
                            echo '</ul>';
                        }
                        echo '</li>';
                    }
                };

                $renderMenu($menuTree, 0);
                ?>
                <?php echo \zapcms\Hook::fire('admin_menu_after'); ?>
            </ul>
            <?php echo \zapcms\Hook::fire('admin_menu_footer'); ?>
            <div class="px-3 py-3 mt-3 border-top border-secondary border-opacity-10 docs-block">
              <a href="https://zap.cn/docs/zapcms" target="_blank" class="btn btn-sm w-100 d-flex align-items-center justify-content-center docs-btn rounded-pill" title="View documentation">
                <i class="fa fa-book-open me-2 flex-shrink-0" aria-hidden="true"></i>
                <span class="docs-btn-text">Documentation</span>
              </a>
            </div>
        </nav>
    </div>
</aside>
<script>
(function() {
    var body = document.body;
    if (!body.classList.contains('sidebar-mini')) return;
    var sidebar = document.querySelector('.app-sidebar');
    if (sidebar) {
        sidebar.addEventListener('mouseenter', function() {
            body.classList.add('sidebar-open');
        });
        sidebar.addEventListener('mouseleave', function() {
            body.classList.remove('sidebar-open');
        });
    }
})();
</script>
