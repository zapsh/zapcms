<?php
/*
 * Copyright (c) 2023-2026.  ZAP.CN  - ZAP CMS
 * Theme: Basic - 商务简约模板
 *
 * functions.php — 前台
 * admin/functions.php — 后台专用函数
 */

// Frontend
if(defined('IN_ZAPCMS') && !defined('IN_ZAPCMS_ADMIN')){
    
    // 获取主题 URL
    function themes_url_basic($path = '') {
        return base_url('/themes/basic/' . ltrim($path, '/'));
    }
    
    // 格式化日期
    function format_date($date, $format = 'Y-m-d') {
        return date($format, strtotime($date));
    }
    
    // 截断文本
    function truncate_text($text, $length = 100, $suffix = '...') {
        $text = strip_tags($text);
        if (mb_strlen($text) > $length) {
            return mb_substr($text, 0, $length) . $suffix;
        }
        return $text;
    }

    /**
     * 下载中心组合侧栏数据：相关分类（含子树去重计数）、热门下载 Top5、常见问题帮助链接。
     * 列表页与详情页共用，请求内静态缓存保证只查询一次。
     */
    function basic_download_sidebar_data() {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $curNode       = pageState()->node ?: [];
        $currentNodeId = (int) ($curNode['id'] ?? 0);
        $isTerm        = (($curNode['node_type'] ?? '') === 'category');
        $curCatId      = 0;
        if ($isTerm) {
            $curCatId = (int) ($curNode['id'] ?? 0);
        } else {
            $paths     = catalog_path();
            $lastPath  = !empty($paths) ? end($paths) : null;
            $curCatId  = (int) ($lastPath['id'] ?? (pageState()->catalog['id'] ?? 0));
        }

        $data = [
            'curCatId'      => $curCatId,
            'currentNodeId' => $currentNodeId,
            'showCats'      => false,
            'catTree'       => [],
            'flatCats'      => [],
            'hot'           => [],
            'helpUrl'       => '/faq.html',
        ];

        try {
            $allCats   = \zap\DB::table('node')
                ->select('id', 'title', 'slug', 'node_type', 'mime_type', 'parent_id', 'sort_order', 'path')
                ->where('node_type', 'category')->where('status', 'publish')
                ->orderBy('sort_order ASC, id ASC')->get(FETCH_ASSOC) ?: [];
            $allCatMap = [];
            foreach ($allCats as $c) {
                $allCatMap[(int) $c['id']] = $c;
            }

            $curPath = (string) ($allCatMap[$curCatId]['path'] ?? ($curNode['path'] ?? ''));
            $curPath = rtrim($curPath, ',');

            // 收录全部下载模型分类 + 当前分类及其子分类，并补齐祖先保证树连通
            $picked = [];
            foreach ($allCats as $c) {
                $cid   = (int) $c['id'];
                $cpath = (string) ($c['path'] ?? '');
                $isCurrent   = ($cid === $curCatId && $curCatId > 0);
                $isChildOfCur = ($curPath !== '' && $cpath !== '' && strpos($cpath, $curPath . ',') === 0 && $cpath !== $curPath . ',');
                if (($c['mime_type'] ?? '') === 'download' || $isCurrent || $isChildOfCur) {
                    $picked[$cid] = true;
                }
            }
            foreach (array_keys($picked) as $pid) {
                $guard = 0;
                $p = (int) ($allCatMap[$pid]['parent_id'] ?? 0);
                while ($p > 0 && isset($allCatMap[$p]) && $guard++ < 20) {
                    $picked[$p] = true;
                    $p = (int) ($allCatMap[$p]['parent_id'] ?? 0);
                }
            }

            $catById = [];
            foreach ($allCats as $c) {
                $cid = (int) $c['id'];
                if (isset($picked[$cid])) {
                    $catById[$cid] = $c;
                }
            }

            // 仅当存在多于 1 个分类（会显示「相关分类」块）时才查询子树计数并组装分类树，省 1 条 SQL
            if (count($catById) <= 1) {
                $catById = [];
            }
            $countMap  = [];
            $subtreeIds = [];
            foreach ($catById as $cid => $c) {
                $sub = [$cid => true];
                $changed = true;
                while ($changed) {
                    $changed = false;
                    foreach ($allCatMap as $aid => $ac) {
                        if (isset($sub[$aid])) continue;
                        $ap = (int) ($ac['parent_id'] ?? 0);
                        if ($ap > 0 && isset($sub[$ap])) {
                            $sub[$aid] = true;
                            $changed = true;
                        }
                    }
                }
                $subtreeIds[$cid] = array_keys($sub);
            }
            $allRelCatIds = $subtreeIds ? array_values(array_unique(array_merge(...array_values($subtreeIds)))) : [];
            if ($allRelCatIds) {
                $relRows = \zap\DB::table('node_relation', 'nr')
                    ->join(['node', 'n'], 'nr.node_id=n.id')
                    ->select('nr.catalog_id', 'n.id AS node_id')
                    ->whereIn('nr.catalog_id', $allRelCatIds)
                    ->where('n.status', 'publish')
                    ->where('n.node_type', 'download')
                    ->get(FETCH_ASSOC) ?: [];
                $nodeIdsByCat = [];
                foreach ($relRows as $rr) {
                    $nodeIdsByCat[(int) $rr['catalog_id']][(int) $rr['node_id']] = true;
                }
                foreach ($subtreeIds as $cid => $ids) {
                    $uniq = [];
                    foreach ($ids as $rid) {
                        if (!empty($nodeIdsByCat[$rid])) {
                            $uniq += $nodeIdsByCat[$rid];
                        }
                    }
                    $countMap[$cid] = count($uniq);
                }
            }

            $menuById = [];
            foreach ($catById as $cid => $c) {
                $menuById[$cid] = [
                    '_parent' => (int) ($c['parent_id'] ?? 0),
                    'title'   => (string) ($c['title'] ?? ''),
                    'url'     => smart_node_url($c),
                    'active'  => ((int) $cid === $curCatId),
                    '_count'  => $countMap[$cid] ?? 0,
                ];
            }
            $treeItems = [];
            foreach ($menuById as $cid => &$m) {
                if ($m['_parent'] > 0 && isset($menuById[$m['_parent']])) {
                    $menuById[$m['_parent']]['children'][] = &$m;
                } else {
                    $treeItems[] = &$m;
                }
            }
            unset($m);

            $cleanMenu = static function (array $items) use (&$cleanMenu): array {
                $out = [];
                foreach ($items as $it) {
                    $children = !empty($it['children']) ? $cleanMenu($it['children']) : [];
                    $row = [
                        'id'     => 0,
                        'title'  => $it['title'],
                        'url'    => $it['url'],
                        'target' => '_self',
                        'active' => !empty($it['active']),
                        '_count' => $it['_count'],
                    ];
                    if ($children) {
                        $row['children'] = $children;
                    }
                    $out[] = $row;
                }
                return $out;
            };
            $catTree = $cleanMenu($treeItems);

            $flatCats = [];
            $collectFlat = static function (array $items) use (&$collectFlat, &$flatCats): void {
                foreach ($items as $it) {
                    $flatCats[] = ['title' => $it['title'], 'url' => $it['url'], 'active' => !empty($it['active'])];
                    if (!empty($it['children'])) {
                        $collectFlat($it['children']);
                    }
                }
            };
            $collectFlat($catTree);

            // 仅当可选分类多于 1 个时显示「相关分类」，避免只有孤零零一项
            $data['catTree']  = $catTree;
            $data['flatCats'] = $flatCats;
            $data['showCats'] = (count($flatCats) > 1);

            // 下载帮助入口：优先指向 FAQ 模型分类
            foreach ($allCats as $c) {
                if (($c['mime_type'] ?? '') === 'faq') {
                    $data['helpUrl'] = smart_node_url($c);
                    break;
                }
            }
        } catch (\Throwable $e) {
            // 分类侧栏异常时静默降级为仅展示热门下载/帮助卡
        }

        try {
            $hotRows = \zap\DB::table('node')
                ->select('id', 'title', 'slug', 'node_type', 'hits', 'pub_time')
                ->where('node_type', 'download')->where('status', 'publish')
                ->orderBy('hits DESC, pub_time DESC, id DESC')
                ->limit(5)->get(FETCH_ASSOC) ?: [];
            foreach ($hotRows as $h) {
                $data['hot'][] = [
                    'id'    => (int) $h['id'],
                    'title' => (string) $h['title'],
                    'url'   => smart_node_url($h),
                    'hits'  => (int) ($h['hits'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            $data['hot'] = [];
        }

        $cache = $data;
        return $data;
    }

    /**
     * 产品中心组合侧栏数据：全部产品 + 产品分类树（含子树去重计数）、热销产品 Top5（含价格与缩略图）。
     * 请求内静态缓存保证只查询一次。
     */
    function basic_product_sidebar_data() {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $curNode = pageState()->node ?: [];
        $curCatId = (int) (pageState()->catalog['id'] ?? $curNode['id'] ?? pageState()->nodeId ?? 0);

        $data = [
            'curCatId'     => $curCatId,
            'rootTitle'    => '产品中心',
            'rootUrl'      => '',
            'rootCount'    => 0,
            'catTree'      => [],
            'flatCats'     => [],
            'hot'          => [],
            'showCatBlock' => false,
        ];

        try {
            $allCats = \zap\DB::table('node')
                ->select('id', 'title', 'slug', 'node_type', 'mime_type', 'parent_id', 'sort_order', 'path')
                ->where('node_type', 'category')->where('status', 'publish')
                ->where('mime_type', 'product')
                ->orderBy('sort_order ASC, id ASC')->get(FETCH_ASSOC) ?: [];

            $catMap = [];
            foreach ($allCats as $c) {
                $catMap[(int) $c['id']] = $c;
            }
            if (!isset($catMap[$curCatId]) && function_exists('catalog_path')) {
                $paths = catalog_path();
                $lastP = !empty($paths) ? end($paths) : null;
                if (!empty($lastP['id'])) {
                    $curCatId = (int) $lastP['id'];
                }
            }
            $data['curCatId'] = $curCatId;

            // 找到当前产品栏目所属的最顶级产品分类作为根分类
            $rootId = $curCatId;
            $guard  = 0;
            while ($rootId > 0 && $guard++ < 20) {
                $pid = (int) ($catMap[$rootId]['parent_id'] ?? 0);
                if ($pid > 0 && isset($catMap[$pid])) {
                    $rootId = $pid;
                } else {
                    break;
                }
            }
            if (!isset($catMap[$rootId])) {
                $rootId = !empty($allCats) ? (int) $allCats[0]['id'] : 0;
            }

            if ($rootId > 0 && isset($catMap[$rootId])) {
                $rootPath = rtrim((string) ($catMap[$rootId]['path'] ?? ''), ',');
                $data['rootTitle'] = (string) ($catMap[$rootId]['title'] ?? '产品中心');
                $data['rootUrl']   = smart_node_url($catMap[$rootId]);

                // 收集根分类下全部子分类及子树节点集合用于精确去重计数
                $subIds = [$rootId];
                foreach ($catMap as $cid => $c) {
                    $cp = rtrim((string) ($c['path'] ?? ''), ',');
                    if ($rootPath !== '' && $cp !== '' && strpos($cp, $rootPath . ',') === 0 && $cid !== $rootId) {
                        $subIds[] = $cid;
                    }
                }
                $subTreeIds = [];
                foreach (array_merge([$rootId], array_diff($subIds, [$rootId])) as $cid) {
                    $ids = [$cid];
                    $cp  = rtrim((string) ($catMap[$cid]['path'] ?? ''), ',');
                    foreach ($allCats as $gcid => $gc) {
                        $gcp = rtrim((string) ($gc['path'] ?? ''), ',');
                        if ($cid !== $gcid && $cp !== '' && $gcp !== '' && strpos($gcp, $cp . ',') === 0) {
                            $ids[] = $gcid;
                        }
                    }
                    $subTreeIds[$cid] = $ids;
                }

                $relRows = \zap\DB::table('node_relation', 'nr')
                    ->join(['node', 'n'], 'nr.node_id=n.id')
                    ->select('nr.catalog_id', 'n.id AS node_id')
                    ->whereIn('nr.catalog_id', $subIds)
                    ->where('n.status', 'publish')
                    ->where('n.node_type', 'product')
                    ->get(FETCH_ASSOC) ?: [];
                $nodesByCat = [];
                foreach ($relRows as $rr) {
                    $nodesByCat[(int) $rr['catalog_id']][(int) $rr['node_id']] = true;
                }
                $countMap = [];
                foreach ($subTreeIds as $cid => $ids) {
                    $uniq = [];
                    foreach ($ids as $cidItem) {
                        if (!empty($nodesByCat[$cidItem])) {
                            $uniq += $nodesByCat[$cidItem];
                        }
                    }
                    $countMap[$cid] = count($uniq);
                }
                $data['rootCount'] = $countMap[$rootId] ?? 0;

                // 组装根分类下的子分类树（根分类本身作为菜单中的「全部产品」项）
                $menuById = [];
                foreach ($catMap as $cid => $c) {
                    if ($cid === $rootId) continue;
                    $cp = rtrim((string) ($c['path'] ?? ''), ',');
                    if ($rootPath === '' || $cp === '' || strpos($cp, $rootPath . ',') !== 0) continue;
                    $menuById[$cid] = [
                        '_parent' => (int) ($c['parent_id'] ?? 0),
                        'title'   => (string) ($c['title'] ?? ''),
                        'url'     => smart_node_url($c),
                        'active'  => ($cid === $curCatId),
                        '_count'  => $countMap[$cid] ?? 0,
                    ];
                }
                $treeItems = [];
                foreach ($menuById as $cid => &$m) {
                    if ($m['_parent'] > 0 && $m['_parent'] !== $rootId && isset($menuById[$m['_parent']])) {
                        $menuById[$m['_parent']]['children'][] = &$m;
                    } else {
                        $treeItems[] = &$m;
                    }
                }
                unset($m);

                $cleanMenu = static function (array $items) use (&$cleanMenu): array {
                    $out = [];
                    foreach ($items as $it) {
                        $row = [
                            'title'   => $it['title'],
                            'url'     => $it['url'],
                            'active'  => !empty($it['active']),
                            '_count'  => $it['_count'],
                        ];
                        $children = !empty($it['children']) ? $cleanMenu($it['children']) : [];
                        if ($children) {
                            $row['children'] = $children;
                        }
                        $out[] = $row;
                    }
                    return $out;
                };
                $data['catTree'] = $cleanMenu($treeItems);

                $collectFlat = static function (array $items) use (&$collectFlat, &$data): void {
                    foreach ($items as $it) {
                        $data['flatCats'][] = ['title' => $it['title'], 'url' => $it['url'], 'active' => !empty($it['active']), '_count' => $it['_count']];
                        if (!empty($it['children'])) {
                            $collectFlat($it['children']);
                        }
                    }
                };
                $collectFlat($data['catTree']);
                $data['showCatBlock'] = true;
            }
        } catch (\Throwable $e) {
            // 分类查询异常时降级为仅展示热销推荐
        }

        try {
            $hotRows = \zap\DB::table('node')
                ->select('id', 'title', 'slug', 'node_type', 'image', 'hits', 'pub_time')
                ->where('node_type', 'product')->where('status', 'publish')
                ->orderBy('hits DESC, pub_time DESC, id DESC')
                ->limit(5)->get(FETCH_ASSOC) ?: [];
            $hotRows = \zapcms\services\NodeMeta::attachList($hotRows, ['price']);
            foreach ($hotRows as $h) {
                $img = (string) ($h['image'] ?? '');
                $data['hot'][] = [
                    'title' => (string) $h['title'],
                    'url'   => smart_node_url($h),
                    'thumb' => \zapcms\helpers\ThumbHelper::thumb($img, 96, 96),
                    'price' => floatval($h['meta']['price'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            $data['hot'] = [];
        }

        $cache = $data;
        return $data;
    }

    /**
     * 批量获取列表产品所属的最深层产品分类名（用于卡片角标，单次 SQL，避免 N+1）。
     * @param array $nodeIds 当前页产品节点 ID
     * @return array [nodeId => 分类标题]
     */
    function basic_product_cat_labels(array $nodeIds) {
        $ids = array_values(array_unique(array_filter(array_map('intval', $nodeIds))));
        if (!$ids) return [];

        $labels = [];
        try {
            $rows = \zap\DB::table('node_relation', 'nr')
                ->join(['node', 'n'], 'nr.catalog_id=n.id')
                ->select('nr.node_id', 'n.id AS cat_id', 'n.title', 'n.path')
                ->whereIn('nr.node_id', $ids)
                ->where('n.node_type', 'category')
                ->where('n.mime_type', 'product')
                ->get(FETCH_ASSOC) ?: [];
            $bestDepth = [];
            foreach ($rows as $r) {
                $nid   = (int) $r['node_id'];
                $depth = substr_count((string) ($r['path'] ?? ''), ',');
                if (!isset($bestDepth[$nid]) || $depth > $bestDepth[$nid]) {
                    $bestDepth[$nid] = $depth;
                    $labels[$nid]    = (string) $r['title'];
                }
            }
        } catch (\Throwable $e) {
            return [];
        }
        return $labels;
    }

    /**
     * 文章详情页扩展数据：所属分类、同分类热门阅读 Top5（排除当前篇）、上一篇/下一篇、标签。
     * 全部为轻量批量/单条查询并做请求内缓存。
     */
    function basic_article_detail_data() {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $curNode = pageState()->node ?: [];
        $curId   = (int) ($curNode['id'] ?? 0);
        $curTime = (int) ($curNode['pub_time'] ?? 0);
        $data    = [
            'catId'    => 0,
            'catTitle' => '',
            'catUrl'   => '',
            'hot'      => [],
            'prev'     => null,
            'next'     => null,
            'tags'     => [],
        ];

        try {
            $paths   = function_exists('catalog_path') ? catalog_path() : [];
            $lastCat = !empty($paths) ? end($paths) : null;
            if (!empty($lastCat['id'])) {
                $data['catId']    = (int) $lastCat['id'];
                $data['catTitle'] = (string) ($lastCat['title'] ?? '');
                $data['catUrl']   = smart_node_url([
                    'node_type' => 'category',
                    'slug'      => (string) ($lastCat['slug'] ?? ''),
                    'id'        => (int) $lastCat['id'],
                ]);
            }
        } catch (\Throwable $e) {
            // 分类路径获取失败时降级为无分类块
        }

        if ($data['catId'] > 0 && $curId > 0) {
            try {
                $hotRows = \zap\DB::table('node_relation', 'nr')
                    ->join(['node', 'n'], 'nr.node_id=n.id')
                    ->select('n.id', 'n.title', 'n.slug', 'n.node_type', 'n.hits')
                    ->where('nr.catalog_id', $data['catId'])
                    ->where('n.node_type', 'article')->where('n.status', 'publish')
                    ->whereRaw('n.id <> :cur_id', ['cur_id' => $curId])
                    ->orderBy('n.hits DESC, n.pub_time DESC, id DESC')
                    ->limit(5)->get(FETCH_ASSOC) ?: [];
                foreach ($hotRows as $h) {
                    $data['hot'][] = [
                        'title' => (string) $h['title'],
                        'url'   => smart_node_url($h),
                        'hits'  => (int) ($h['hits'] ?? 0),
                    ];
                }
            } catch (\Throwable $e) {
                $data['hot'] = [];
            }

            // 上一篇：列表排序（pub_time DESC, id DESC）中更靠前的一篇；下一篇：更靠后的一篇
            foreach ([
                'prev' => ['(n.pub_time > :p_t1 OR (n.pub_time = :p_t2 AND n.id > :p_id))', ['p_t1' => $curTime, 'p_t2' => $curTime, 'p_id' => $curId], 'n.pub_time ASC, n.id ASC'],
                'next' => ['(n.pub_time < :n_t1 OR (n.pub_time = :n_t2 AND n.id < :n_id))', ['n_t1' => $curTime, 'n_t2' => $curTime, 'n_id' => $curId], 'n.pub_time DESC, n.id DESC'],
            ] as $key => $cfg) {
                try {
                    $rows = \zap\DB::table('node_relation', 'nr')
                        ->join(['node', 'n'], 'nr.node_id=n.id')
                        ->select('n.id', 'n.title', 'n.slug', 'n.node_type')
                        ->where('nr.catalog_id', $data['catId'])
                        ->where('n.node_type', 'article')->where('n.status', 'publish')
                        ->whereRaw($cfg[0], $cfg[1])
                        ->orderBy($cfg[2])
                        ->limit(1)->get(FETCH_ASSOC) ?: [];
                    if (!empty($rows[0])) {
                        $data[$key] = [
                            'title' => (string) $rows[0]['title'],
                            'url'   => smart_node_url($rows[0]),
                        ];
                    }
                } catch (\Throwable $e) {
                    $data[$key] = null;
                }
            }
        }

        if ($curId > 0) {
            try {
                $tagRows = \zapcms\services\Tag::getNodeTags($curId);
                $searchBase = function_exists('locale_site_url') ? append_url_suffix(locale_site_url('/search')) : '/search.html';
                foreach (array_slice((array) $tagRows, 0, 8) as $tr) {
                    $title = trim((string) ($tr['title'] ?? ''));
                    if ($title === '') continue;
                    $data['tags'][] = [
                        'title' => $title,
                        'url'   => $searchBase . (strpos($searchBase, '?') !== false ? '&' : '?') . 'q=' . rawurlencode($title),
                    ];
                }
            } catch (\Throwable $e) {
                $data['tags'] = [];
            }
        }

        $cache = $data;
        return $data;
    }

    /**
     * 首页「关于我们」富文本整理：提取首图作为独立展示图，清理内联固定宽度/间距/零散 span 拼接为清晰段落。
     * @param string $rawHtml option('basic_home.about_us') 原始 HTML
     * @return array ['image' => string, 'content' => string]
     */
    function basic_home_about_format($rawHtml) {
        $raw = trim((string) $rawHtml);
        $img = '';
        if ($raw === '') {
            return ['image' => '', 'content' => ''];
        }
        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $raw, $m)) {
            $img = html_entity_decode((string) $m[1], ENT_QUOTES, 'UTF-8');
        }
        // 去掉图片标签与空段落
        $clean = preg_replace('/<img\b[^>]*>/i', '', $raw);
        $clean = preg_replace('/<p[^>]*>\s*(?:&nbsp;|\xc2\xa0)?\s*<\/p>/i', '', $clean);
        // 相邻 span 边界视为分段符，去掉外层零散 span 包装
        $clean = preg_replace('/<\/span>\s*<span[^>]*>/i', '<br><br>', $clean);
        $clean = preg_replace('/<\/?span[^>]*>/i', '', $clean);
        // 移除 p 标签上的内联样式（如 margin:0、固定 line-height）并统一换行符
        $clean = preg_replace('/(<p\b[^>]*?)\s+style="[^"]*"/i', '$1', $clean);
        $clean = preg_replace('/<br\s*\/?>/i', '<br>', $clean);
        // 将原有 p 标签统一拆为分段符，最后统一重建为干净的 <p> 段落
        $clean = preg_replace('/<p[^>]*>/i', '<br><br>', $clean);
        $clean = str_ireplace('</p>', '', $clean);
        $clean = str_replace(['&nbsp;', "\xc2\xa0"], ' ', $clean);
        $clean = trim($clean);
        if ($clean !== '') {
            $parts = preg_split('/(?:<br>\s*){2,}/', $clean) ?: [];
            $paras = [];
            foreach ($parts as $p) {
                $p = preg_replace('/^(?:<br>)+|(?:<br>)+$/i', '', trim($p));
                $p = ltrim($p);
                if ($p === '' || strip_tags($p) === '') continue;
                $paras[] = '<p>' . $p . '</p>';
            }
            $clean = implode("\n", $paras);
        }
        return ['image' => $img, 'content' => $clean];
    }

    /**
     * 取指定模型的某个分类及其全部子分类 ID 列表；分类不存在时返回 [-1] 保证查询结果为空。
     */
    function basic_home_category_subtree_ids(int $cid, string $mimeType): array {
        $cid = (int) $cid;
        if ($cid <= 0) return [];
        try {
            $cats = \zap\DB::table('node')->select('id', 'parent_id')
                ->where('node_type', 'category')->where('mime_type', $mimeType)
                ->get(FETCH_ASSOC) ?: [];
            $children = [];
            $exists   = false;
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
        } catch (\Throwable $e) {
            return [-1];
        }
    }

    /**
     * 按分类 ID 集合查询已发布节点 ID 列表（去重），供首页模块按栏目筛选内容使用。
     */
    function basic_home_node_ids_in_cats(string $modelType, array $catIds): array {
        if ($catIds === []) return [];
        try {
            $rows = \zap\DB::table('node_relation', 'nr')
                ->join(['node', 'n'], 'nr.node_id=n.id')
                ->select('n.id')
                ->whereIn('nr.catalog_id', $catIds)
                ->where('n.node_type', $modelType)->where('n.status', 'publish')
                ->get(FETCH_ASSOC) ?: [];
            $ids = array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'id')))));
            return $ids !== [] ? $ids : [0];
        } catch (\Throwable $e) {
            return [0];
        }
    }

    /**
     * 规范化首页服务图标类名，兼容后台误填 fa-solid 前缀或常见 FA6 新命名（前台 basic 使用 FA4.7）。
     */
    function basic_home_icon_class($icon): string {
        $raw = trim((string) $icon);
        if ($raw === '') return '';
        $raw = (string) preg_replace('/[^a-zA-Z0-9 _-]/', '', $raw);
        $raw = (string) preg_replace('/\s+/', ' ', $raw);
        $raw = preg_replace('/^(?:fa-solid|fa-regular|fa-brands|fa-light)\s+/i', 'fa ', $raw);
        if (stripos($raw, 'fa-') === 0) $raw = 'fa ' . $raw;
        $aliases = [
            'fa-gear' => 'fa-cog', 'fa-gears' => 'fa-cogs', 'fa-house' => 'fa-home',
            'fa-tv' => 'fa-television', 'fa-shield-halved' => 'fa-shield',
            'fa-lightbulb' => 'fa-lightbulb-o', 'fa-clock' => 'fa-clock-o',
            'fa-money-bill' => 'fa-money', 'fa-pen' => 'fa-pencil', 'fa-image' => 'fa-picture-o',
            'fa-magnifying-glass' => 'fa-search', 'fa-envelope-o' => 'fa-envelope',
        ];
        $raw = strtr($raw, $aliases);
        return $raw;
    }

    /**
     * 首页精选产品：支持显示数量、来源分类（含子分类）与排序方式（hits/top/new）。
     * 返回 ['items' => [...], 'listUrl' => string]。
     */
    function basic_home_featured_products($limit = 4, $cid = 0, $orderby = 'hits') {
        static $cache = [];
        $key      = max(1, min(12, (int) $limit));
        $cid      = max(0, (int) $cid);
        $orderby  = in_array($orderby, ['hits', 'top', 'new'], true) ? $orderby : 'hits';
        $cacheKey = $key . '|' . $cid . '|' . $orderby;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $result = ['items' => [], 'listUrl' => ''];
        try {
            // 优先从顶部菜单缓存取「产品中心」链接（零额外 SQL）
            $findMenuUrl = static function (array $items, $titleKw, $urlKw) use (&$findMenuUrl) {
                foreach ($items as $it) {
                    if (!is_array($it)) continue;
                    $t = (string) ($it['title'] ?? '');
                    $u = (string) ($it['url'] ?? '');
                    if (($t !== '' && mb_strpos($t, $titleKw) !== false) || ($u !== '' && stripos($u, $urlKw) !== false)) {
                        return $u;
                    }
                    if (!empty($it['children']) && is_array($it['children'])) {
                        $f = $findMenuUrl($it['children'], $titleKw, $urlKw);
                        if ($f !== '') return $f;
                    }
                }
                return '';
            };
            $result['listUrl'] = $findMenuUrl(nav_menu('top'), '产品中心', 'products');

            $q = \zap\DB::table('node')
                ->select('id', 'title', 'slug', 'node_type', 'image', 'excerpt', 'description', 'pub_time', 'hits')
                ->where('node_type', 'product')->where('status', 'publish');
            if ($cid > 0) {
                $ids = basic_home_node_ids_in_cats('product', basic_home_category_subtree_ids($cid, 'product'));
                $q->whereIn('id', $ids !== [] ? $ids : [0]);
            }
            if ($orderby === 'top') {
                $q->orderBy('is_top DESC, pub_time DESC, id DESC');
            } elseif ($orderby === 'new') {
                $q->orderBy('pub_time DESC, id DESC');
            } else {
                $q->orderBy('hits DESC, pub_time DESC, id DESC');
            }
            $rows = $q->limit($key)->get(FETCH_ASSOC) ?: [];
            $rows = \zapcms\services\NodeMeta::attachList($rows, ['price']);
            $catLabels = function_exists('basic_product_cat_labels') ? basic_product_cat_labels(array_column($rows, 'id')) : [];

            if ($result['listUrl'] === '') {
                $rootCats = \zap\DB::table('node')
                    ->select('id', 'title', 'slug')
                    ->where('node_type', 'category')->where('mime_type', 'product')
                    ->where('status', 'publish')->where('parent_id', 0)
                    ->orderBy('sort_order ASC, id ASC')->limit(1)->get(FETCH_ASSOC) ?: [];
                if (!empty($rootCats[0])) {
                    $result['listUrl'] = smart_node_url([
                        'node_type' => 'category',
                        'slug'      => (string) $rootCats[0]['slug'],
                        'id'        => (int) $rootCats[0]['id'],
                    ]);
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
                if ($desc === '') {
                    $desc = trim(strip_tags((string) ($r['description'] ?? '')));
                }
                if (mb_strlen($desc) > 60) {
                    $desc = mb_substr($desc, 0, 60) . '…';
                }
                $priceVal = floatval($r['meta']['price'] ?? 0);
                $result['items'][] = [
                    'id'       => (int) $r['id'],
                    'title'    => (string) $r['title'],
                    'url'      => smart_node_url($r),
                    'image'    => $src,
                    'desc'     => $desc,
                    'price'    => $priceVal,
                    'catLabel' => (string) ($catLabels[(int) $r['id']] ?? ''),
                ];
            }
        } catch (\Throwable $e) {
            // 查询失败时静默返回空列表，首页不显示该区块
        }

        $cache[$cacheKey] = $result;
        return $result;
    }

    /**
     * 首页「最新动态」列表：支持显示数量、来源文章分类（含子分类）与排序方式（new/hits/top）。
     * 仅使用请求内缓存，保存设置后首页立即生效（不依赖 300s 的 PageState 缓存）。
     */
    function basic_home_latest_news($limit = 4, $cid = 0, $orderby = 'new'): array {
        static $cache = [];
        $limit    = max(1, min(12, (int) $limit));
        $cid      = max(0, (int) $cid);
        $orderby  = in_array($orderby, ['new', 'hits', 'top'], true) ? $orderby : 'new';
        $cacheKey = $limit . '|' . $cid . '|' . $orderby;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $rows = [];
        try {
            $q = \zap\DB::table('node')
                ->select('id', 'title', 'slug', 'node_type', 'image', 'excerpt', 'description', 'content', 'pub_time', 'hits')
                ->where('node_type', 'article')->where('status', 'publish');
            if ($cid > 0) {
                $ids = basic_home_node_ids_in_cats('article', basic_home_category_subtree_ids($cid, 'article'));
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
        } catch (\Throwable $e) {
            $rows = [];
        }
        $cache[$cacheKey] = $rows;
        return $rows;
    }
}
