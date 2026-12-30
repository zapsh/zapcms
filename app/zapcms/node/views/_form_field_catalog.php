<?php
/**
 * 分类多选树 partial（服务端直接渲染，无 DOM 搬移）
 * 变量：$catalogList（树数组）、$node_relations（已选 catalog_id 映射）、$catalogFallbackId / $catalogFallbackLevel（可选隐藏兜底关联）
 */
$flatCats = [];
$walkCats = static function (array $nodes, int $depth) use (&$walkCats, &$flatCats): void {
    foreach ($nodes as $n) {
        if (!is_array($n) || !isset($n['id'])) {
            continue;
        }
        $children = $n['children'] ?? [];
        unset($n['children']);
        $n['_depth'] = $depth;
        $flatCats[] = $n;
        if (is_array($children) && $children !== []) {
            $walkCats($children, $depth + 1);
        }
    }
};
$walkCats(is_array($catalogList ?? null) ? $catalogList : [], 0);
$nodeRelations = is_array($node_relations ?? null) ? $node_relations : [];
$seenCatIds = [];
$checkedCount = 0;
$catItemsHtml = [];
foreach ($flatCats as $c) {
    $cid = (int) $c['id'];
    if ($cid <= 0 || isset($seenCatIds[$cid])) {
        continue;
    }
    $seenCatIds[$cid] = true;
    $isChecked = !empty($nodeRelations[$cid]) || array_key_exists($cid, $nodeRelations)
        || ($explicitCid > 0 && $cid === $explicitCid);
    if ($isChecked) {
        $checkedCount++;
    }
    $catItemsHtml[] = [
        'id' => $cid,
        'level' => (int) ($c['level'] ?? 1),
        'depth' => (int) ($c['_depth'] ?? 0),
        'title' => (string) ($c['title'] ?? ''),
        'checked' => $isChecked,
    ];
}
$explicitCid = (int) ($_GET['cid'] ?? 0);
$catFilterLabel = $catalogFilterLabel ?? '分类';
$catFallbackId = (int) ($catalogFallbackId ?? 0);
$catFallbackLevel = (int) ($catalogFallbackLevel ?? 1);
?>
<div class="zap-cat-wrap" data-cat-filter-label="<?= e($catFilterLabel) ?>">
    <div class="d-flex align-items-center justify-content-between mb-1">
        <label class="form-label mb-0"><?= e($catFilterLabel) ?></label>
        <span class="zap-cat-count" id="zapCatCount">已选 <?= $checkedCount ?> 项</span>
    </div>
    <?php if (count($catItemsHtml) >= 6): ?>
    <input type="text" class="form-control form-control-sm zap-cat-filter" id="zapCatFilter"
           placeholder="输入关键字筛选分类…" autocomplete="off" aria-label="筛选分类">
    <?php endif; ?>
    <div class="catalog-list zap-cat-list" id="zapCatList">
        <?php if (empty($catItemsHtml)): ?>
            <div class="text-muted small text-center py-2">暂无可用分类</div>
        <?php else: foreach ($catItemsHtml as $ci): ?>
            <label class="zap-cat-item<?= $ci['checked'] ? ' is-checked' : '' ?>"
                   data-depth="<?= $ci['depth'] ?>"
                   style="padding-left: <?= (0.35 + $ci['depth'] * 1.15) ?>rem;"
                   data-cat-label="<?= e(mb_strtolower($ci['title'], 'UTF-8')) ?>">
                <input class="form-check-input" type="checkbox" name="catalog[<?= $ci['id'] ?>]"
                       value="<?= $ci['level'] ?>" id="catalog-<?= $ci['id'] ?>"<?= $ci['checked'] ? ' checked' : '' ?>>
                <span class="zap-cat-title"><?= e($ci['title']) ?></span>
            </label>
        <?php endforeach; endif; ?>
    </div>
    <?php if ($catFallbackId > 0 && !isset($seenCatIds[$catFallbackId])): ?>
        <input type="hidden" name="catalog[<?= $catFallbackId ?>]" value="<?= $catFallbackLevel ?>">
    <?php endif; ?>
</div>
