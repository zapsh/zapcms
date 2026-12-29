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
}
