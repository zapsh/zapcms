<?php
/**
 * zap2026 主题前台函数（由 app/Startup.php 在前台请求时自动加载）。
 *
 * 通过 Hook 过滤器向 Twig 首页模板提供首页模块数据，避免修改全局 Twig 扩展：
 *   {% set home = apply_filters('zap2026_home_data', {}) %}
 */
if (defined('IN_ZAPCMS') && !defined('IN_ZAPCMS_ADMIN')) {

    /**
     * 规范化图标类名为 FA4.7（zap2026 前台加载 css/font-awesome.min.css）。
     */
    function zap2026_home_icon_class($icon): string
    {
        $raw = trim((string) $icon);
        if ($raw === '') return '';
        $raw = (string) preg_replace('/[^a-zA-Z0-9 _-]/', '', $raw);
        $raw = (string) preg_replace('/\s+/', ' ', $raw);
        $raw = (string) preg_replace('/^(?:fa-solid|fa-regular|fa-brands|fa-light)\s+/i', 'fa ', $raw);
        if (stripos($raw, 'fa-') === 0) $raw = 'fa ' . $raw;
        $aliases = [
            'fa-gear' => 'fa-cog', 'fa-gears' => 'fa-cogs', 'fa-house' => 'fa-home',
            'fa-tv' => 'fa-television', 'fa-shield-halved' => 'fa-shield',
            'fa-lightbulb' => 'fa-lightbulb-o', 'fa-clock' => 'fa-clock-o',
            'fa-money-bill' => 'fa-money', 'fa-pen' => 'fa-pencil', 'fa-image' => 'fa-picture-o',
            'fa-magnifying-glass' => 'fa-search',
        ];
        return strtr($raw, $aliases);
    }

    /**
     * 分类自身 + 所有下级子分类 ID（限定模型 mime_type）。
     */
    function zap2026_home_category_subtree_ids(int $cid, string $mimeType): array
    {
        if ($cid <= 0) return [];
        try {
            $cats = \zap\DB::table('node')->select('id', 'parent_id')
                ->where('node_type', 'category')->where('mime_type', $mimeType)
                ->get(FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [-1];
        }
        $children = [];
        $exists = false;
        foreach ($cats as $c) {
            $id = (int) $c['id'];
            $children[(int) ($c['parent_id'] ?? 0)][] = $id;
            if ($id === $cid) $exists = true;
        }
        if (!$exists) return [-1];
        $out = [];
        $stack = [$cid];
        while ($stack) {
            $cur = array_pop($stack);
            if (isset($out[$cur])) continue;
            $out[$cur] = true;
            foreach ($children[$cur] ?? [] as $childId) {
                if (!isset($out[$childId])) $stack[] = $childId;
            }
        }
        return array_map('intval', array_keys($out));
    }

    function zap2026_home_node_ids_in_cats(string $modelType, array $catIds): array
    {
        if ($catIds === []) return [];
        try {
            $rows = \zap\DB::table('node_relation', 'nr')
                ->join(['node', 'n'], 'nr.node_id=n.id')
                ->select('n.id')
                ->whereIn('nr.catalog_id', $catIds)
                ->where('n.node_type', $modelType)->where('n.status', 'publish')
                ->get(FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [0];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'id')))));
        return $ids !== [] ? $ids : [0];
    }

    /**
     * 精选产品（含封面 URL、分类标签、价格元数据、详情 URL）。
     */
    function zap2026_home_products(int $limit = 4, int $cid = 0, string $orderby = 'hits'): array
    {
        static $cache = [];
        $limit   = max(1, min(12, $limit));
        $cid     = max(0, $cid);
        $orderby = in_array($orderby, ['hits', 'top', 'new'], true) ? $orderby : 'hits';
        $key     = "{$limit}|{$cid}|{$orderby}";
        if (isset($cache[$key])) return $cache[$key];

        $items = [];
        try {
            $q = \zap\DB::table('node')
                ->select('id', 'title', 'slug', 'node_type', 'image', 'excerpt', 'description', 'pub_time', 'hits')
                ->where('node_type', 'product')->where('status', 'publish');
            if ($cid > 0) {
                $ids = zap2026_home_node_ids_in_cats('product', zap2026_home_category_subtree_ids($cid, 'product'));
                $q->whereIn('id', $ids !== [] ? $ids : [0]);
            }
            if ($orderby === 'top') {
                $q->orderBy('is_top DESC, pub_time DESC, id DESC');
            } elseif ($orderby === 'new') {
                $q->orderBy('pub_time DESC, id DESC');
            } else {
                $q->orderBy('hits DESC, pub_time DESC, id DESC');
            }
            $rows = $q->limit($limit)->get(FETCH_ASSOC) ?: [];
            $rows = \zapcms\services\NodeMeta::attachList($rows, ['price']);

            // 批量取分类标签（取最深层级分类）
            $labels = [];
            $nodeIds = array_map('intval', array_column($rows, 'id'));
            if ($nodeIds !== []) {
                $catRows = \zap\DB::table('node_relation', 'nr')
                    ->join(['node', 'n'], 'nr.catalog_id=n.id')
                    ->select('nr.node_id', 'n.title', 'n.path')
                    ->whereIn('nr.node_id', $nodeIds)
                    ->where('n.node_type', 'category')->where('n.mime_type', 'product')
                    ->get(FETCH_ASSOC) ?: [];
                $bestDepth = [];
                foreach ($catRows as $cr) {
                    $nid = (int) $cr['node_id'];
                    $depth = substr_count((string) ($cr['path'] ?? ''), ',');
                    if (!isset($bestDepth[$nid]) || $depth > $bestDepth[$nid]) {
                        $bestDepth[$nid] = $depth;
                        $labels[$nid] = (string) $cr['title'];
                    }
                }
            }

            foreach ($rows as $r) {
                $img = trim((string) ($r['image'] ?? ''));
                $src = '';
                if ($img !== '') {
                    $k = function_exists('storage_key') ? storage_key($img) : null;
                    $src = ($k !== null && $k !== '' && function_exists('storage_url')) ? storage_url($k) : $img;
                }
                $desc = trim(strip_tags((string) ($r['excerpt'] ?? '')));
                if ($desc === '') $desc = trim(strip_tags((string) ($r['description'] ?? '')));
                $desc = preg_replace('/\s+/u', ' ', $desc);
                if (mb_strlen($desc) > 60) $desc = mb_substr($desc, 0, 60) . '…';

                $items[] = [
                    'id'       => (int) $r['id'],
                    'node_type'=> (string) $r['node_type'],
                    'title'    => (string) $r['title'],
                    'url'      => smart_node_url($r),
                    'image'    => $src,
                    'desc'     => $desc,
                    'price'    => floatval($r['meta']['price'] ?? 0),
                    'catLabel' => (string) ($labels[(int) $r['id']] ?? ''),
                ];
            }
        } catch (\Throwable $e) {
            $items = [];
        }
        return $cache[$key] = $items;
    }

    /**
     * 最新动态（不走 PageState 的 300 秒缓存，保存后立即生效）。
     */
    function zap2026_home_news(int $limit = 4, int $cid = 0, string $orderby = 'new'): array
    {
        static $cache = [];
        $limit   = max(1, min(12, $limit));
        $cid     = max(0, $cid);
        $orderby = in_array($orderby, ['new', 'hits', 'top'], true) ? $orderby : 'new';
        $key     = "{$limit}|{$cid}|{$orderby}";
        if (isset($cache[$key])) return $cache[$key];

        try {
            $q = \zap\DB::table('node')
                ->select('id', 'title', 'slug', 'node_type', 'image', 'excerpt', 'description', 'content', 'pub_time', 'hits')
                ->where('node_type', 'article')->where('status', 'publish');
            if ($cid > 0) {
                $ids = zap2026_home_node_ids_in_cats('article', zap2026_home_category_subtree_ids($cid, 'article'));
                $q->whereIn('id', $ids !== [] ? $ids : [0]);
            }
            if ($orderby === 'hits') {
                $q->orderBy('hits DESC, pub_time DESC, id DESC');
            } elseif ($orderby === 'top') {
                $q->orderBy('is_top DESC, pub_time DESC, id DESC');
            } else {
                $q->orderBy('pub_time DESC, id DESC');
            }
            $rows = $q->limit($limit)->get(FETCH_ASSOC) ?: [];
            foreach ($rows as &$r) {
                $ex = trim(strip_tags((string) ($r['excerpt'] ?? '')));
                if ($ex === '') $ex = trim(strip_tags((string) ($r['description'] ?? '')));
                if ($ex === '') $ex = trim(strip_tags((string) ($r['content'] ?? '')));
                $ex = preg_replace('/\s+/u', ' ', (string) $ex);
                if (mb_strlen($ex) > 80) $ex = mb_substr($ex, 0, 80) . '…';
                $r['excerpt_text'] = $ex;
                $r['pub_time'] = (int) $r['pub_time'];
            }
            unset($r);
        } catch (\Throwable $e) {
            $rows = [];
        }
        return $cache[$key] = $rows;
    }

    /**
     * 顶部菜单中按标题或 URL 关键词匹配第一个链接。
     */
    function zap2026_home_menu_url(array $menu, array $keywords): string
    {
        foreach ($menu as $it) {
            if (!is_array($it)) continue;
            $t = (string) ($it['title'] ?? '');
            $u = (string) ($it['url'] ?? '');
            foreach ($keywords as $kw) {
                if (($t !== '' && mb_strpos($t, $kw) !== false) || ($u !== '' && stripos($u, $kw) !== false)) {
                    return $u;
                }
            }
            if (!empty($it['children']) && is_array($it['children'])) {
                $found = zap2026_home_menu_url($it['children'], $keywords);
                if ($found !== '') return $found;
            }
        }
        return '';
    }

    function zap2026_home_build_data(): array
    {
        $topMenu = nav_menu('top');

        // 关于我们
        $aboutEnabled   = option('zap2026_home.about_enabled', '1') !== '0';
        $aboutTitle     = (string) option('zap2026_home.about_title', '关于我们');
        if (trim($aboutTitle) === '') $aboutTitle = __t('front.about_us', '关于我们');
        $aboutSubtitle  = (string) option('zap2026_home.about_subtitle', 'About Us');
        $aboutTagline   = (string) option('zap2026_home.about_tagline', "专注企业数字化，\n打造有温度的产品。");
        $aboutBody      = (string) option('zap2026_home.about_us', '');
        $aboutMoreText  = (string) option('zap2026_home.about_more_text', '了解更多');
        $aboutMoreUrlOpt = trim((string) option('zap2026_home.about_more_url', ''));
        $aboutMoreUrl   = $aboutMoreUrlOpt !== '' ? $aboutMoreUrlOpt : zap2026_home_menu_url($topMenu, ['关于我们', '公司简介']);

        // 服务项目
        $svcEnabled = option('zap2026_home.service_enabled', '1') !== '0';
        $svcTitle   = (string) option('zap2026_home.service_title', '服务项目');
        $svcSub     = (string) option('zap2026_home.service_subtitle', 'SERVICES');
        $svcItems   = [];
        for ($i = 1; $i <= 6; $i++) {
            $t = trim((string) option("zap2026_home.service{$i}_title", ''));
            if ($t === '') continue;
            $svcItems[] = [
                'icon'    => zap2026_home_icon_class(option("zap2026_home.service{$i}_icon", '')),
                'title'   => $t,
                'content' => trim(strip_tags((string) option("zap2026_home.service{$i}_content", ''))),
            ];
        }

        // 精选产品
        $pdEnabled  = option('zap2026_home.product_enabled', '1') !== '0';
        $pdTitle    = trim((string) option('zap2026_home.product_title', '精选产品')) ?: '精选产品';
        $pdSub      = (string) option('zap2026_home.product_subtitle', 'FEATURED PRODUCTS');
        $pdLimit    = max(1, min(12, (int) option('zap2026_home.product_limit', 4)));
        $pdCid      = max(0, (int) option('zap2026_home.product_cid', 0));
        $pdOrder    = (string) option('zap2026_home.product_orderby', 'hits');
        if (!in_array($pdOrder, ['hits', 'top', 'new'], true)) $pdOrder = 'hits';
        $pdMoreText = (string) option('zap2026_home.product_more_text', '查看全部');
        $pdMoreUrlOpt = trim((string) option('zap2026_home.product_more_url', ''));
        $pdMoreUrl  = $pdMoreUrlOpt !== '' ? $pdMoreUrlOpt : zap2026_home_menu_url($topMenu, ['产品中心']);
        if ($pdMoreUrl === '') {
            $pdMoreUrl = zap2026_home_menu_url($topMenu, ['products']);
        }

        // 最新动态
        $newsEnabled = option('zap2026_home.news_enabled', '1') !== '0';
        $newsTitle   = trim((string) option('zap2026_home.news_title', '最新动态')) ?: __t('front.latest_news', '最新动态');
        $newsSub     = (string) option('zap2026_home.news_subtitle', 'Latest News');
        $newsLimit   = max(1, min(12, (int) option('zap2026_home.news_limit', 4)));
        $newsCid     = max(0, (int) option('zap2026_home.news_cid', 0));
        $newsOrder   = (string) option('zap2026_home.news_orderby', 'new');
        if (!in_array($newsOrder, ['new', 'hits', 'top'], true)) $newsOrder = 'new';
        $newsMoreText = (string) option('zap2026_home.news_more_text', '查看全部');
        $newsMoreUrlOpt = trim((string) option('zap2026_home.news_more_url', ''));
        $newsMoreUrl = $newsMoreUrlOpt !== '' ? $newsMoreUrlOpt : zap2026_home_menu_url($topMenu, ['新闻中心']);
        if ($newsMoreUrl === '') $newsMoreUrl = site_url('news.html');

        return [
            'aboutEnabled'  => $aboutEnabled,
            'aboutTitle'    => $aboutTitle,
            'aboutSubtitle' => $aboutSubtitle,
            'aboutTagline'  => $aboutTagline,
            'aboutBody'     => $aboutBody,
            'aboutMoreText' => $aboutMoreText,
            'aboutMoreUrl'  => $aboutMoreUrl,
            'serviceEnabled'  => $svcEnabled,
            'serviceTitle'    => $svcTitle,
            'serviceSubtitle' => $svcSub,
            'serviceItems'    => $svcItems,
            'productEnabled'  => $pdEnabled,
            'productTitle'    => $pdTitle,
            'productSubtitle' => $pdSub,
            'productMoreText' => $pdMoreText,
            'productMoreUrl'  => $pdMoreUrl,
            'products'        => $pdEnabled ? zap2026_home_products($pdLimit, $pdCid, $pdOrder) : [],
            'newsEnabled'  => $newsEnabled,
            'newsTitle'    => $newsTitle,
            'newsSubtitle' => $newsSub,
            'newsMoreText' => $newsMoreText,
            'newsMoreUrl'  => $newsMoreUrl,
            'news'         => $newsEnabled ? zap2026_home_news($newsLimit, $newsCid, $newsOrder) : [],
        ];
    }

    \zapcms\Hook::filter('zap2026_home_data', static function ($value) {
        return zap2026_home_build_data();
    });

    /* ─────────────────────────────────────────────────────────────
     * 内页公共数据助手（侧栏导航、列表增强、详情页上下文）
     * ───────────────────────────────────────────────────────────── */

    if (!function_exists('zap2026_inner_image_url')) {
        function zap2026_inner_image_url($img): string
        {
            $img = trim((string) $img);
            if ($img === '') return '';
            if (preg_match('#^(https?:)?//#i', $img) || stripos($img, 'data:') === 0) return $img;
            $k = function_exists('storage_key') ? storage_key($img) : null;
            if ($k !== null && $k !== '' && function_exists('storage_url')) {
                return storage_url($k);
            }
            return $img;
        }
    }

    if (!function_exists('zap2026_inner_summary')) {
        function zap2026_inner_summary(array $row, int $len = 90): string
        {
            $html = '';
            foreach (['excerpt', 'description', 'list_excerpt', 'content'] as $field) {
                if (trim((string) ($row[$field] ?? '')) !== '') {
                    $html = (string) $row[$field];
                    break;
                }
            }
            if ($html === '') return '';
            // 块级标签替换为空格，避免 strip_tags 后相邻段落文字粘连
            $text = (string) preg_replace('/<(br|\/p|\/div|\/li|\/h\d|\/tr)[^>]*>/i', ' ', $html);
            $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = trim((string) preg_replace('/\s+/u', ' ', $text));
            return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
        }
    }

    if (!function_exists('zap2026_inner_cover_src')) {
        function zap2026_inner_cover_src(array $row, int $w = 0, int $h = 0): string
        {
            $img = trim((string) ($row['image'] ?? ''));
            if ($img !== '') {
                if ($w <= 0 || $h <= 0) {
                    $model = (string) ($row['node_type'] ?? 'article');
                    $w = $w > 0 ? $w : (int) \zapcms\services\NodeType::getConfig($model, 'list_image_width', 270);
                    $h = $h > 0 ? $h : (int) \zapcms\services\NodeType::getConfig($model, 'list_image_height', 210);
                }
                return \zapcms\helpers\ThumbHelper::thumb($img, $w, $h);
            }
            $content = (string) ($row['content'] ?? '');
            if ($content !== '' && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m)) {
                $src = trim($m[1]);
                if ($src !== '' && stripos($src, 'javascript:') !== 0) return $src;
            }
            return '';
        }
    }

    if (!function_exists('zap2026_sidebar_build')) {
        function zap2026_sidebar_build(): array
        {
            $empty = ['hasNav' => false, 'title' => '', 'url' => '', 'items' => []];
            try {
                $state = pageState();
                $node  = is_array($state['node'] ?? null) ? $state['node'] : [];
                $nodeId = (int) ($state['nodeId'] ?? ($node['id'] ?? 0));
                $paths = \zapcms\services\Nav::catalogPaths();
                $pathIds = array_values(array_filter(array_map(static fn($p) => (int) ($p['id'] ?? 0), (array) $paths)));
                $isCat = (($node['node_type'] ?? '') === 'category') || !empty($state['isCatalog']);
                $curCatId = $isCat
                    ? (int) ($node['id'] ?? $nodeId)
                    : (!empty($pathIds) ? (int) end($pathIds) : 0);

                $exactIds = array_values(array_unique(array_filter([$nodeId, $isCat ? $curCatId : $curCatId])));

                $decorate = null;
                $decorate = static function (array $items) use (&$decorate, $exactIds): array {
                    $out = [];
                    foreach ($items as $it) {
                        if (!is_array($it)) continue;
                        $id = (int) ($it['id'] ?? ($it['ref_id'] ?? 0));
                        if ($id <= 0 && empty($it['url'])) continue;
                        $children = (!empty($it['children']) && is_array($it['children'])) ? $decorate($it['children']) : [];
                        $hasActiveChild = false;
                        foreach ($children as $c) {
                            if (!empty($c['current']) || !empty($c['ancestor'])) { $hasActiveChild = true; break; }
                        }
                        $isCurrent = $id > 0 && in_array($id, $exactIds, true);
                        $url = trim((string) ($it['url'] ?? ''));
                        if ($url === '' && $id > 0) {
                            $row = \zapcms\services\Catalog::instance()->get($id) ?: \zap\DB::table('node')->where('id', $id)->first();
                            $url = $row ? smart_node_url($row) : '#';
                        }
                        $out[] = [
                            'id'       => $id,
                            'title'    => (string) ($it['title'] ?? ''),
                            'url'      => $url !== '' ? $url : '#',
                            'target'   => (string) ($it['target'] ?? '_self'),
                            'current'  => $isCurrent,
                            'ancestor' => !$isCurrent && $hasActiveChild,
                            'children' => $children,
                        ];
                    }
                    return $out;
                };

                $containsId = static function (array $item, int $target) use (&$containsId): bool {
                    foreach (['id', 'ref_id', 'link_object'] as $k) {
                        if (isset($item[$k]) && (string) $item[$k] === (string) $target && $item[$k] !== '') return true;
                    }
                    foreach (($item['children'] ?? []) as $ch) {
                        if (is_array($ch) && $containsId($ch, $target)) return true;
                    }
                    return false;
                };

                $title = '';
                $rootUrl = '';
                $items = [];

                if ($curCatId > 0) {
                    $catSvc  = \zapcms\services\Catalog::instance();
                    $curRow  = $catSvc->get($curCatId) ?: $node;
                    $children = $catSvc->getChildren($curCatId, ['status' => 'publish']);
                    if (!empty($children)) {
                        $title   = (string) ($curRow['title'] ?? '');
                        $rootUrl = smart_node_url($curRow);
                        $items   = $decorate($children);
                        array_unshift($items, [
                            'id' => 0, 'title' => __t('front.all', '全部'), 'url' => $rootUrl, 'target' => '_self',
                            'current' => $isCat, 'ancestor' => !$isCat && in_array($curCatId, $pathIds, true),
                            'children' => [], 'isAll' => true,
                        ]);
                    } else {
                        $parentId = (int) ($curRow['parent_id'] ?? 0);
                        if ($parentId <= 0 && count($pathIds) >= 2) {
                            $parentId = (int) $pathIds[count($pathIds) - 2];
                        }
                        if ($parentId > 0) {
                            $pRow = $catSvc->get($parentId);
                            if ($pRow) {
                                $siblings = $catSvc->getChildren($parentId, ['status' => 'publish']);
                                $title   = (string) ($pRow['title'] ?? '');
                                $rootUrl = smart_node_url($pRow);
                                $items   = $decorate($siblings);
                                array_unshift($items, [
                                    'id' => 0, 'title' => __t('front.all', '全部'), 'url' => $rootUrl, 'target' => '_self',
                                    'current' => false, 'ancestor' => false, 'children' => [], 'isAll' => true,
                                ]);
                            }
                        }
                    }
                } else {
                    // 无栏目路径的独立单页：优先左菜单所属分支，否则同类型顶级单页
                    foreach ((array) nav_menu('left') as $branch) {
                        if (!is_array($branch) || empty($branch['children'])) continue;
                        if ($containsId($branch, $nodeId)) {
                            $title   = (string) ($branch['title'] ?? '');
                            $rootUrl = (string) ($branch['url'] ?? '');
                            $items   = $decorate($branch['children']);
                            break;
                        }
                    }
                }

                if ($items === [] && $curCatId > 0) {
                    // 顶级无子栏目（如 FAQ / 下载）：同模型有多个顶级栏目时才展示同级切换
                    $mime = (string) ($node['mime_type'] ?? '');
                    if ($mime !== '') {
                        $tops = \zap\DB::table('node')->select('id', 'title', 'slug', 'node_type', 'mime_type')
                            ->where('node_type', 'category')->where('parent_id', 0)
                            ->where('status', 'publish')->where('mime_type', $mime)
                            ->orderBy('sort_order ASC, id ASC')->get(FETCH_ASSOC) ?: [];
                        if (count($tops) > 1) {
                            $items = $decorate($tops);
                            $title = __t('front.section_nav', '栏目导航');
                        }
                    }
                }

                if ($items === [] && !$isCat && $curCatId <= 0) {
                    $pages = \zap\DB::table('node')->select('id', 'title', 'slug', 'node_type')
                        ->where('node_type', 'page')->where('parent_id', 0)->where('status', 'publish')
                        ->orderBy('sort_order ASC, id ASC')->get(FETCH_ASSOC) ?: [];
                    if (count($pages) > 1) {
                        $title = __t('front.related_pages', '相关页面');
                        $items = $decorate($pages);
                    }
                }

                if ($title !== '' && $rootUrl === '') {
                    $curRow = $curCatId > 0 ? (\zapcms\services\Catalog::instance()->get($curCatId) ?: null) : null;
                    if ($curRow) $rootUrl = smart_node_url($curRow);
                }

                return [
                    'hasNav' => $items !== [],
                    'title'  => $title,
                    'url'    => $rootUrl !== '' ? $rootUrl : ($items[0]['url'] ?? ''),
                    'items'  => $items,
                ];
            } catch (\Throwable $e) {
                return $empty;
            }
        }
    }

    \zapcms\Hook::filter('zap2026_sidebar_data', static function ($value) {
        return zap2026_sidebar_build();
    });

    if (!function_exists('zap2026_list_enrich')) {
        function zap2026_list_enrich($nodes, $ctx = []): array
        {
            if (!is_array($nodes) || $nodes === []) return [];
            $ctx = is_array($ctx) ? $ctx : [];
            $model = (string) ($ctx['mime'] ?? ($nodes[0]['node_type'] ?? ''));
            try {
                if ($model === 'product') {
                    $nodes = \zapcms\services\NodeMeta::attachList($nodes, ['price']);
                } elseif ($model === 'download') {
                    $nodes = \zapcms\services\NodeMeta::attachList($nodes, ['file_url', 'file_size', 'file_ext']);
                }
            } catch (\Throwable $e) {
                // 元数据附加失败时保留原列表
            }
            foreach ($nodes as &$row) {
                if (!is_array($row)) continue;
                $row['summary']  = zap2026_inner_summary($row, 96);
                $row['coverSrc'] = zap2026_inner_cover_src($row);
                $row['url']      = smart_node_url($row);
                $row['priceVal'] = isset($row['meta']['price']) ? (float) $row['meta']['price'] : 0.0;
                $kw = trim((string) ($ctx['keyword'] ?? ''));
                if ($kw !== '') {
                    $escKw = htmlspecialchars($kw, ENT_QUOTES, 'UTF-8');
                    $escTitle = htmlspecialchars((string) ($row['title'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $escSum = htmlspecialchars((string) $row['summary'], ENT_QUOTES, 'UTF-8');
                    $row['titleHtml'] = str_replace($escKw, '<mark>' . $escKw . '</mark>', $escTitle);
                    $row['summaryHtml'] = str_replace($escKw, '<mark>' . $escKw . '</mark>', $escSum);
                }
                if ($model === 'download') {
                    $meta = is_array($row['meta'] ?? null) ? $row['meta'] : [];
                    $fileUrl = trim((string) ($meta['file_url'] ?? ''));
                    if (preg_match('/^\s*(javascript|vbscript|data)\s*:/i', $fileUrl)) $fileUrl = '';
                    $ext = strtolower(ltrim(trim((string) ($meta['file_ext'] ?? '')), '.'));
                    if ($ext === '' && $fileUrl !== '') {
                        $ext = strtolower((string) pathinfo(parse_url($fileUrl, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
                    }
                    $ext = preg_replace('/[^a-z0-9]/', '', $ext);
                    $row['fileUrl']  = zap2026_inner_image_url($fileUrl);
                    $row['fileExt']  = strtoupper(substr($ext, 0, 5));
                    $row['fileSize'] = trim((string) ($meta['file_size'] ?? ''));
                    if ($row['fileSize'] === '' && $fileUrl !== '') {
                        $localFile = realpath(__DIR__ . '/../../../' . ltrim(parse_url($fileUrl, PHP_URL_PATH) ?: '', '/'));
                        if ($localFile && is_file($localFile)) {
                            $bytes = filesize($localFile);
                            $row['fileSize'] = $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
                        }
                    }
                    $row['fileIcon'] = in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'], true) ? 'fa-file-archive-o'
                        : (in_array($ext, ['pdf'], true) ? 'fa-file-pdf-o'
                        : (in_array($ext, ['doc', 'docx'], true) ? 'fa-file-word-o'
                        : (in_array($ext, ['xls', 'xlsx', 'csv'], true) ? 'fa-file-excel-o'
                        : (in_array($ext, ['ppt', 'pptx'], true) ? 'fa-file-powerpoint-o'
                        : (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true) ? 'fa-file-image-o' : 'fa-file-o')))));
                }
            }
            unset($row);
            return $nodes;
        }
    }

    \zapcms\Hook::filter('zap2026_list_items', static function ($nodes, $ctx = []) {
        return zap2026_list_enrich($nodes, $ctx);
    });

    if (!function_exists('zap2026_detail_build')) {
        function zap2026_detail_build($node = null): array
        {
            $state = pageState();
            $node  = is_array($node) && $node !== [] ? $node : (is_array($state['node'] ?? null) ? $state['node'] : []);
            $type  = (string) ($node['node_type'] ?? 'article');
            $nid   = (int) ($node['id'] ?? 0);
            $data  = [
                'cat' => null, 'rootCat' => null, 'backUrl' => '', 'backTitle' => '', 'inquiryUrl' => '',
                'prev' => null, 'next' => null, 'related' => [], 'gallery' => [],
            ];
            if ($nid <= 0) return $data;

            try {
                $paths = \zapcms\services\Nav::catalogPaths();
                $catSvc = \zapcms\services\Catalog::instance();
                $makeCat = static function ($row) {
                    return $row ? ['id' => (int) $row['id'], 'title' => (string) $row['title'], 'url' => smart_node_url($row)] : null;
                };
                if (!empty($paths)) {
                    $first = $paths[0];
                    $last  = $paths[count($paths) - 1];
                    $data['rootCat'] = $makeCat($catSvc->get((int) $first['id']) ?: $first);
                    $data['cat']     = $makeCat($catSvc->get((int) $last['id']) ?: $last);
                }

                $catIds = [];
                $relRows = \zap\DB::table('node_relation')->select('catalog_id')->where('node_id', $nid)->get(FETCH_ASSOC) ?: [];
                foreach ($relRows as $rr) $catIds[] = (int) $rr['catalog_id'];
                $catIds = array_values(array_unique(array_filter($catIds)));

                // 同分类候选节点 ID 集（用于上下篇与相关推荐限定在同栏目内；无栏目则不限定）
                $candidateIds = null;
                if ($catIds !== []) {
                    $cRows = \zap\DB::table('node_relation')->select('node_id')->whereIn('catalog_id', $catIds)->get(FETCH_ASSOC) ?: [];
                    $candidateIds = array_values(array_unique(array_map('intval', array_column($cRows, 'node_id'))));
                    if (count($candidateIds) > 5000) $candidateIds = null;
                }

                if (in_array($type, ['article', 'product'], true)) {
                    $base = fn() => \zap\DB::table('node')->where('node_type', $type)->where('status', 'publish')->where('id', '<>', $nid);
                    $prevQ = $base(); $nextQ = $base(); $relQ = $base();
                    if ($candidateIds !== null && $candidateIds !== []) {
                        $prevQ->whereIn('id', $candidateIds);
                        $nextQ->whereIn('id', $candidateIds);
                        $relQ->whereIn('id', $candidateIds);
                    }
                    $prev = $prevQ->select('id', 'title', 'slug', 'node_type', 'pub_time')
                        ->where('id', '<', $nid)->orderBy('id DESC')->limit(1)->get(FETCH_ASSOC) ?: [];
                    $next = $nextQ->select('id', 'title', 'slug', 'node_type', 'pub_time')
                        ->where('id', '>', $nid)->orderBy('id ASC')->limit(1)->get(FETCH_ASSOC) ?: [];
                    foreach ([['prev', $prev], ['next', $next]] as [$k, $r]) {
                        if (!empty($r[0])) {
                            $data[$k] = ['title' => (string) $r[0]['title'], 'url' => smart_node_url($r[0]), 'pub_time' => (int) $r[0]['pub_time']];
                        }
                    }
                    // 若同栏目边界外还有同模型内容且一侧为空，不强行跨栏目补齐，保持栏目内导航语义
                    $relRowsN = $relQ->select('id', 'title', 'slug', 'node_type', 'image', 'excerpt', 'description', 'pub_time')
                        ->orderBy('pub_time DESC, id DESC')->limit(4)->get(FETCH_ASSOC) ?: [];
                    if ($type === 'product' && $relRowsN !== []) {
                        $relRowsN = \zapcms\services\NodeMeta::attachList($relRowsN, ['price']);
                    }
                    foreach ($relRowsN as $r) {
                        $data['related'][] = [
                            'id'       => (int) $r['id'],
                            'title'    => (string) $r['title'],
                            'url'      => smart_node_url($r),
                            'coverSrc' => zap2026_inner_cover_src($r, 360, 220),
                            'pub_time' => (int) $r['pub_time'],
                            'summary'  => zap2026_inner_summary($r, 60),
                            'price'    => (float) ($r['meta']['price'] ?? 0),
                        ];
                    }
                }

                if ($type === 'product') {
                    $gallery = [];
                    $pushImg = static function ($img) use (&$gallery) {
                        $u = zap2026_inner_image_url($img);
                        if ($u !== '' && !in_array($u, $gallery, true)) $gallery[] = $u;
                    };
                    $pushImg($node['image'] ?? '');
                    $rawGal = $node['meta']['gallery'] ?? '';
                    if (is_string($rawGal) && trim($rawGal) !== '') {
                        $decoded = json_decode($rawGal, true);
                        if (is_array($decoded)) $rawGal = $decoded;
                    }
                    if (is_array($rawGal)) {
                        foreach ($rawGal as $g) {
                            if (is_string($g) || is_numeric($g)) $pushImg($g);
                        }
                    }
                    $data['gallery'] = $gallery;
                }

                $data['backUrl']   = $data['rootCat']['url'] ?? ($data['cat']['url'] ?? '');
                $data['backTitle'] = $data['rootCat']['title'] ?? ($data['cat']['title'] ?? '');
                if ($data['backUrl'] === '') {
                    $data['backUrl'] = home_url();
                }
                $inquiry = zap2026_home_menu_url((array) nav_menu('top'), ['联系我们', 'contact']);
                $data['inquiryUrl'] = $inquiry !== '' ? $inquiry : home_url();
            } catch (\Throwable $e) {
                // 详情辅助数据失败不影响正文展示
            }
            return $data;
        }
    }

    \zapcms\Hook::filter('zap2026_detail_data', static function ($value, $node = null) {
        return zap2026_detail_build($node);
    });
}
