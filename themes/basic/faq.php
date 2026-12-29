<?php
defined('IN_ZAPCMS') or die('No permission to access');
$this->extend('layout/default');
$this->beginBlock('content');
/**
 * @var array $nodes
 */
$faqCatalog = pageState()->catalog ?: (pageState()->node ?: []);
$faqTitle   = trim((string) ($faqCatalog['title'] ?? '')) ?: __t('front.faq', '常见问题');
$faqDesc    = trim(strip_tags((string) ($faqCatalog['description'] ?? '')));
$hasItems   = !empty($nodes) && is_array($nodes);

$faqAnchor = static function (array $item, int $idx): string {
    $id = (int) ($item['id'] ?? 0);
    return 'faq-' . ($id > 0 ? $id : substr(md5((string) ($item['title'] ?? $idx)), 0, 8));
};

// 左侧「相关分类」：当前 FAQ 子分类 + 其它 FAQ 分类（点击切换分类页，右侧展示该分类下的 FAQ）
$curNode   = pageState()->node ?: [];
$curCatId  = (int) ($curNode['id'] ?? 0);
$catById   = [];
$allCatMap = [];
try {
    $allCats = \zap\DB::table('node')
        ->select('id', 'title', 'slug', 'node_type', 'mime_type', 'parent_id', 'sort_order', 'path')
        ->where('node_type', 'category')->where('status', 'publish')
        ->orderBy('sort_order ASC, id ASC')->get(FETCH_ASSOC) ?: [];
    foreach ($allCats as $c) {
        $allCatMap[(int) $c['id']] = $c;
    }
    $curPath = rtrim((string) ($curNode['path'] ?? ''), ',');
    $picked  = [];
    foreach ($allCats as $c) {
        $cid = (int) $c['id'];
        $cpath = (string) ($c['path'] ?? '');
        // 收录：全部 FAQ 模型分类、当前分类本身、以及当前分类的子分类
        $isCurrent = ($cid === $curCatId);
        $isChildOfCurrent = $curPath !== '' && $cpath !== '' && strpos($cpath, $curPath . ',') === 0 && $cpath !== $curPath . ',';
        if (($c['mime_type'] ?? '') === 'faq' || $isCurrent || $isChildOfCurrent) {
            $picked[$cid] = true;
        }
    }
    // 补齐已选分类的祖先，保证层级链路完整
    foreach (array_keys($picked) as $pid) {
        $guard = 0;
        $p = (int) ($allCatMap[$pid]['parent_id'] ?? 0);
        while ($p > 0 && isset($allCatMap[$p]) && $guard++ < 20) {
            $picked[$p] = true;
            $p = (int) ($allCatMap[$p]['parent_id'] ?? 0);
        }
    }
    if (!isset($picked[$curCatId]) && $curCatId > 0) {
        $picked[$curCatId] = true;
    }
    foreach ($allCats as $c) {
        $cid = (int) $c['id'];
        if (isset($picked[$cid])) {
            $catById[$cid] = $c;
        }
    }
    if (!isset($catById[$curCatId]) && !empty($curNode['id'])) {
        $catById[$curCatId] = $curNode;
    }
} catch (\Throwable $e) {
    $catById[$curCatId] = $curNode;
}

// 统计每个分类（含其子分类）下的已发布 FAQ 去重数量，与右侧父分类汇总口径一致
$countMap = [];
$subtreeIds = [];
foreach ($catById as $cid => $c) {
    $sub = [$cid => true];
    $guardChanged = true;
    while ($guardChanged) {
        $guardChanged = false;
        foreach ($allCatMap as $aid => $ac) {
            if (isset($sub[$aid])) continue;
            $ap = (int) ($ac['parent_id'] ?? 0);
            if ($ap > 0 && isset($sub[$ap])) {
                $sub[$aid] = true;
                $guardChanged = true;
            }
        }
    }
    $subtreeIds[$cid] = array_keys($sub);
}
$allRelCatIds = array_values(array_unique(array_merge(...array_values($subtreeIds ?: [[]]))));
if ($allRelCatIds) {
    try {
        $relRows = \zap\DB::table('node_relation', 'nr')
            ->join(['node', 'n'], 'nr.node_id=n.id')
            ->select('nr.catalog_id', 'n.id AS node_id')
            ->whereIn('nr.catalog_id', $allRelCatIds)
            ->where('n.status', 'publish')
            ->where('n.node_type', 'faq')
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
    } catch (\Throwable $e) {
        $countMap = [];
    }
}

// 引用方式组装分类树（避免按值拷贝导致后挂载的子分类丢失）
$menuById = [];
foreach ($catById as $cid => $c) {
    $menuById[$cid] = [
        '_cat_id'  => (int) $cid,
        '_parent'  => (int) ($c['parent_id'] ?? 0),
        'title'    => (string) ($c['title'] ?? ''),
        'url'      => smart_node_url($c),
        'active'   => ((int) $cid === $curCatId),
        '_count'   => $countMap[(int) $cid] ?? 0,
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
$faqSidebarTree = $cleanMenu($treeItems);
$faqSubCatalogList = [['title' => '相关分类', 'children' => $faqSidebarTree]];

// 扁平化分类列表供移动端胶囊切换（多于 1 个可选分类时显示）
$flatCatLinks = [];
$collectFlat = static function (array $items) use (&$collectFlat, &$flatCatLinks): void {
    foreach ($items as $it) {
        $flatCatLinks[] = ['title' => $it['title'], 'url' => $it['url'], 'active' => !empty($it['active'])];
        if (!empty($it['children'])) {
            $collectFlat($it['children']);
        }
    }
};
$collectFlat($faqSidebarTree);

$totalFaqCount = (!empty($page) && is_object($page) && method_exists($page, 'total')) ? (int) $page->total() : count($nodes);
$pagerPer      = (!empty($page) && is_object($page) && method_exists($page, 'perPage')) ? (int) $page->perPage() : 12;
$showFaqPager  = (!empty($page) && is_object($page) && $pagerPer > 0 && $totalFaqCount > $pagerPer);

// 侧栏底部「仍需帮助」入口：优先复用顶部菜单缓存中已解析的联系我们链接（零额外 SQL）
$faqHelpUrl = '';
try {
    $findHelpUrl = static function (array $items) use (&$findHelpUrl): string {
        foreach ($items as $it) {
            if (!is_array($it)) continue;
            $t = (string) ($it['title'] ?? '');
            $u = (string) ($it['url'] ?? '');
            if (($t !== '' && mb_strpos($t, '联系我们') !== false) || ($u !== '' && stripos($u, 'contact') !== false)) {
                return $u;
            }
            if (!empty($it['children']) && is_array($it['children'])) {
                $found = $findHelpUrl($it['children']);
                if ($found !== '') return $found;
            }
        }
        return '';
    };
    $faqHelpUrl = $findHelpUrl(nav_menu('top'));
} catch (\Throwable $e) {
    $faqHelpUrl = '';
}
if ($faqHelpUrl === '') {
    $faqHelpUrl = function_exists('site_url') ? site_url('contact.html') : '/contact.html';
}
$faqHelpHtml = '<div class="widget faq-side-help">'
    . '<div class="faq-side-help-icon"><i class="fa fa-comments-o" aria-hidden="true"></i></div>'
    . '<div class="faq-side-help-title">没找到答案？</div>'
    . '<p class="faq-side-help-text">如果以上解答未能解决您的问题，欢迎联系我们的团队获取进一步支持。</p>'
    . '<a class="faq-side-help-btn" href="' . htmlspecialchars($faqHelpUrl, ENT_QUOTES) . '"><span>联系我们咨询</span><i class="fa fa-angle-right" aria-hidden="true"></i></a>'
    . '</div>';
?>
    <?php echo $this->partial('partials/_breadcrumb'); ?>
    <div class="container">
        <div class="row faq-layout">
            <?php echo $this->partial('partials/_sidebar', [
                'subCatalogList'     => $faqSubCatalogList,
                'sidebarHeading'     => '相关分类',
                'sidebarHeadingIcon' => 'fa fa-list-ul',
                'sidebarAfterHtml'   => $faqHelpHtml,
            ]); ?>
            <div class="col-sm-9">
                <div class="content-wrap faq-page" style="margin-bottom:30px">
                    <div class="faq-page-head">
                        <div class="faq-head-icon" aria-hidden="true"><i class="fa fa-question-circle"></i></div>
                        <div class="faq-head-main">
                            <div class="faq-page-title-wrap">
                                <h1 class="faq-page-title"><?php echo htmlspecialchars($faqTitle); ?></h1>
                                <span class="faq-total-badge">共 <?php echo number_format($totalFaqCount); ?> 个问题</span>
                            </div>
                            <p class="faq-page-desc"><?php echo htmlspecialchars($faqDesc !== '' ? $faqDesc : '在这里查找关于产品功能、安装配置与使用技巧的常见解答'); ?></p>
                        </div>
                    </div>

                    <?php if (count($flatCatLinks) > 1): ?>
                    <div class="faq-cat-pills">
                        <?php foreach ($flatCatLinks as $catLink): ?>
                            <a href="<?php echo htmlspecialchars($catLink['url'], ENT_QUOTES); ?>" class="<?php echo !empty($catLink['active']) ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($catLink['title']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($hasItems): ?>
                    <!-- 搜索框 & 工具栏 -->
                    <div class="faq-toolbar">
                        <div class="faq-search-wrap">
                            <i class="fa fa-search faq-search-icon"></i>
                            <input type="text" id="faqSearch" class="faq-search-input" placeholder="<?php echo __t('front.faq_search', '搜索常见问题…'); ?>" autocomplete="off" />
                            <span class="faq-search-clear" id="faqSearchClear" style="display:none;">&times;</span>
                        </div>
                        <button type="button" class="faq-toggle-all" id="faqToggleAll" title="<?php echo __t('front.faq_expand', '展开全部'); ?>">
                            <i class="fa fa-plus" aria-hidden="true"></i> <?php echo __t('front.faq_expand', '展开全部'); ?>
                        </button>
                    </div>

                    <!-- 搜索结果提示 -->
                    <div class="faq-no-result" id="faqNoResult" style="display:none;">
                        <i class="fa fa-meh-o"></i>
                        <p><?php echo __t('front.faq_no_match', '没有找到匹配的问题，请尝试其他关键词'); ?></p>
                    </div>

                    <!-- FAQ 列表 -->
                    <div class="faq-list faq-card" id="faqList">
                        <?php foreach ($nodes as $index => $node):
                            $anchorId = $faqAnchor($node, (int) $index);
                            $isOpen = ($index === 0);
                        ?>
                            <div class="faq-item<?php echo $isOpen ? ' open' : ''; ?>" data-keywords="<?php echo htmlspecialchars($node['title'] . ' ' . strip_tags($node['content'] ?? '')); ?>">
                                <div class="faq-question" role="button" tabindex="0"
                                     id="<?php echo $anchorId; ?>"
                                     aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>"
                                     aria-controls="<?php echo $anchorId; ?>-answer">
                                    <span class="faq-q-icon">Q</span>
                                    <span class="faq-q-text"><?php echo htmlspecialchars($node['title']); ?></span>
                                    <i class="fa fa-chevron-down faq-chevron"></i>
                                </div>
                                <div class="faq-answer" id="<?php echo $anchorId; ?>-answer" role="region" aria-labelledby="<?php echo $anchorId; ?>">
                                    <div class="faq-answer-inner">
                                        <span class="faq-a-icon">A</span>
                                        <div class="faq-a-content">
                                            <?php echo $node['content']; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($showFaqPager): ?>
                        <?php echo $this->partial('partials/_pagination', ['page' => $page ?? null]); ?>
                    <?php endif; ?>
                    <?php else: ?>
                    <div class="faq-no-result faq-card faq-empty-state">
                        <i class="fa fa-inbox"></i>
                        <p><?php echo __t('front.faq_empty', '暂无常见问题'); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        var DUR = 300;
        var list = document.getElementById('faqList');
        if (!list) return;

        var search = document.getElementById('faqSearch');
        var clearBtn = document.getElementById('faqSearchClear');
        var noResult = document.getElementById('faqNoResult');
        var toggleAll = document.getElementById('faqToggleAll');

        function each(root, selector, fn) {
            Array.prototype.forEach.call(root.querySelectorAll(selector), fn);
        }

        function isVisible(el) {
            return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
        }

        // ---- 高度过渡动画（原生 JS，无 jQuery 依赖）----
        function finish(answer) {
            var handler = function(e) {
                if (e && e.target !== answer) return;
                answer.removeEventListener('transitionend', handler);
                clearTimeout(answer._faqTimer);
                answer.style.display = '';
                answer.style.height = '';
                answer.style.overflow = '';
                answer.style.transition = '';
            };
            answer.removeEventListener('transitionend', answer._faqFinishHandler);
            answer._faqFinishHandler = handler;
            answer.addEventListener('transitionend', handler);
            clearTimeout(answer._faqTimer);
            answer._faqTimer = setTimeout(handler, DUR + 60);
        }

        function setOpen(item, open, animate) {
            var answer = item.querySelector('.faq-answer');
            if (!answer) return;
            var q = item.querySelector('.faq-question');
            if (q) q.setAttribute('aria-expanded', open ? 'true' : 'false');

            clearTimeout(answer._faqTimer);
            if (!animate) {
                if (answer._faqFinishHandler) {
                    answer.removeEventListener('transitionend', answer._faqFinishHandler);
                }
                item.classList.toggle('open', open);
                answer.style.display = '';
                answer.style.height = '';
                answer.style.overflow = '';
                answer.style.transition = '';
                return;
            }

            if (open) {
                item.classList.add('open');
                answer.style.display = 'block';
                answer.style.overflow = 'hidden';
                answer.style.height = '0px';
                var target = answer.scrollHeight;
                void answer.offsetHeight;
                answer.style.transition = 'height ' + DUR + 'ms ease';
                answer.style.height = target + 'px';
            } else {
                // 先保持可见再收拢，避免 display:none 打断动画
                answer.style.display = 'block';
                answer.style.overflow = 'hidden';
                answer.style.height = answer.scrollHeight + 'px';
                void answer.offsetHeight;
                item.classList.remove('open');
                answer.style.transition = 'height ' + DUR + 'ms ease';
                answer.style.height = '0px';
            }
            finish(answer);
        }

        function updateToggleBtn() {
            if (!toggleAll) return;
            var total = 0;
            var opened = 0;
            each(list, '.faq-item', function(item) {
                if (!isVisible(item)) return;
                total++;
                if (item.classList.contains('open')) opened++;
            });
            var expanded = total > 0 && opened === total;
            var LANG = window.LANG || {};
            var label = expanded ? (LANG.faq_collapse || '收起全部') : (LANG.faq_expand || '展开全部');
            toggleAll.innerHTML = (expanded ? '<i class="fa fa-minus" aria-hidden="true"></i> ' : '<i class="fa fa-plus" aria-hidden="true"></i> ') + label;
            toggleAll.setAttribute('title', label);
        }

        // ---- 侧栏快速定位高亮 ----
        function syncSidebarActive(anchorId) {
            each(document, 'aside a[href^="#faq-"]', function(a) {
                var li = a.closest('li');
                if (!li) return;
                var match = (a.getAttribute('href') === '#' + anchorId);
                li.classList.toggle('current', match);
            });
        }

        function focusFaqElement(q, updateHash) {
            var item = q.closest('.faq-item');
            if (!item) return;
            if (item.style.display === 'none') {
                item.style.display = '';
                syncNoResultVisibility();
            }
            if (!item.classList.contains('open')) setOpen(item, true, false);
            syncSidebarActive(q.id);
            if (updateHash && history.replaceState) {
                try { history.replaceState(null, '', '#' + q.id); } catch (err) {}
            }
            var top = q.getBoundingClientRect().top + window.pageYOffset - 100;
            window.scrollTo({ top: top, behavior: 'smooth' });
            updateToggleBtn();
        }

        // ---- 折叠 / 展开单个 ----
        list.addEventListener('click', function(e) {
            var q = e.target.closest('.faq-question');
            if (!q || !list.contains(q)) return;
            var item = q.closest('.faq-item');
            if (!item) return;
            var open = !item.classList.contains('open');
            setOpen(item, open, true);
            if (open) syncSidebarActive(q.id);
            updateToggleBtn();
        });

        // ---- 展开 / 收起全部 ----
        if (toggleAll) {
            toggleAll.addEventListener('click', function() {
                var expanded = 0;
                var total = 0;
                each(list, '.faq-item', function(item) {
                    if (!isVisible(item)) return;
                    total++;
                    if (item.classList.contains('open')) expanded++;
                });
                var open = !(total > 0 && expanded === total);
                each(list, '.faq-item', function(item) {
                    if (!isVisible(item)) return;
                    setOpen(item, open, true);
                });
                updateToggleBtn();
            });
        }

        function syncNoResultVisibility() {
            if (!noResult) return;
            var anyVisible = false;
            each(list, '.faq-item', function(item) {
                if (isVisible(item)) anyVisible = true;
            });
            noResult.style.display = anyVisible ? 'none' : '';
        }

        // ---- 搜索过滤 ----
        if (search) {
            search.addEventListener('input', function() {
                var val = this.value.trim().toLowerCase();
                if (clearBtn) clearBtn.style.display = val.length > 0 ? '' : 'none';

                each(list, '.faq-item', function(item) {
                    var kw = (item.getAttribute('data-keywords') || item.textContent || '').toLowerCase();
                    var matched = kw.indexOf(val) !== -1;
                    item.style.display = matched ? '' : 'none';
                    if (matched && val.length > 0) {
                        setOpen(item, true, false);
                    }
                });
                syncNoResultVisibility();
                updateToggleBtn();
            });
        }

        if (clearBtn && search) {
            clearBtn.addEventListener('click', function() {
                search.value = '';
                search.dispatchEvent(new Event('input', { bubbles: true }));
                search.focus();
            });
        }

        // ---- URL hash 直接定位到某个 FAQ ----
        function openByHash() {
            var hash = window.location.hash;
            if (!hash || hash.indexOf('#faq-') !== 0) return;
            var target = document.getElementById(hash.slice(1));
            if (!target || !target.classList.contains('faq-question')) return;
            focusFaqElement(target, false);
        }

        // 侧栏锚点点击：即时展开并平滑滚动（重复点击同一锚点也生效）
        document.addEventListener('click', function(e) {
            var a = e.target.closest('aside a[href^="#faq-"]');
            if (!a) return;
            var q = document.getElementById(a.getAttribute('href').slice(1));
            if (!q) return;
            e.preventDefault();
            focusFaqElement(q, true);
        });

        openByHash();
        window.addEventListener('hashchange', openByHash);

        // ---- 键盘支持 ----
        list.addEventListener('keydown', function(e) {
            var q = e.target.closest('.faq-question');
            if (!q) return;
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                q.click();
            }
        });
    })();
    </script>
<?php $this->endBlock(); ?>
