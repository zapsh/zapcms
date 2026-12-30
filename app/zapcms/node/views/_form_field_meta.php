<?php
/**
 * 自定义字段按需组合 partial（article / product 使用）
 * 变量：$node、$allMetaFields（字段库数组）、$selectedNames（初始显示字段名列表，可选）
 */
$allMetaFields = is_array($allMetaFields ?? null) ? $allMetaFields : [];
$fieldMap = [];
foreach ($allMetaFields as $mf) {
    $fieldMap[$mf['field_name']] = $mf;
}
if (!isset($selectedNames)) {
    $savedSelectedRaw = $node->get_node_meta('_meta_fields');
    $savedSelected = ($savedSelectedRaw !== '' && $savedSelectedRaw !== null) ? json_decode((string)$savedSelectedRaw, true) : null;
    $selectedNames = is_array($savedSelected) ? array_values($savedSelected) : [];
}
$selectedNames = array_values(array_map(static fn($n) => $n === 'source' ? 'article_copyright' : (string)$n, $selectedNames));
foreach ($allMetaFields as $mf) {
    if (!empty($mf['required']) && !in_array($mf['field_name'], $selectedNames, true)) {
        $selectedNames[] = $mf['field_name'];
    }
}
$selectedNames = array_values(array_filter($selectedNames, static fn($n) => isset($fieldMap[$n])));

$renderMetaFieldItem = static function (array $mf) use ($node): void {
    $nfName = $mf['field_name'];
    ?>
    <div class="meta-field-item zap-meta-field-item" data-field="<?= e($nfName) ?>">
        <?php if (empty($mf['required'])): ?>
            <button type="button" class="btn-close btn-sm meta-field-remove" title="移除该属性" aria-label="移除"></button>
        <?php endif; ?>
        <?php
        $node_fields = [$mf];
        $meta_show_header = false;
        include __DIR__ . '/_meta_fields.php';
        unset($node_fields, $meta_show_header);
        ?>
    </div>
    <?php
};
?>
<div id="meta-fields-section">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="text-muted small" style="font-size:.74rem;" id="metaFieldSummary">已添加 <span id="metaFieldCount"><?= count($selectedNames) ?></span> 项</span>
        <button type="button" class="btn btn-outline-primary btn-sm py-0" id="meta-field-add-btn">
            <i class="fa fa-plus me-1"></i>添加属性
        </button>
    </div>
    <div class="card shadow-lg p-2 d-none zap-meta-panel" id="meta-field-panel">
        <input type="text" class="form-control form-control-sm mb-2" id="meta-field-search"
               placeholder="搜索属性名称 / 标识…" autocomplete="off">
        <div id="meta-field-panel-list">
            <?php
            $currentGroup = null;
            foreach ($allMetaFields as $mf):
                $mfg = (string) ($mf['group_name'] ?? '');
                if ($mfg !== '' && $mfg !== $currentGroup):
                    $currentGroup = $mfg; ?>
                    <div class="d-flex align-items-center justify-content-between meta-field-group mt-2 mb-1 px-1" data-group="<?= e($mfg) ?>">
                        <span class="text-muted small fw-bold"><?= e($mfg) ?></span>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 meta-field-add-group" style="font-size:.7rem;" data-group="<?= e($mfg) ?>">
                            <i class="fa fa-plus me-1"></i>整组添加
                        </button>
                    </div>
                <?php elseif ($mfg === ''):
                    $currentGroup = $mfg;
                endif; ?>
                <div class="d-flex align-items-center justify-content-between meta-field-option"
                     data-field="<?= e($mf['field_name']) ?>" data-group="<?= e($mfg) ?>"
                     data-search="<?= e(mb_strtolower(($mf['field_label'] ?: $mf['field_name']) . ' ' . $mf['field_name'] . ' ' . $mfg, 'UTF-8')) ?>">
                    <div class="small text-truncate me-2" style="min-width:0;">
                        <span class="d-block text-truncate"><?= e($mf['field_label'] ?: $mf['field_name']) ?>
                            <span class="badge text-bg-light border fw-normal ms-1" style="font-size:.65rem;"><?= e($mf['type'] ?? 'text') ?></span>
                        </span>
                        <code class="text-muted" style="font-size:.68rem;"><?= e($mf['field_name']) ?></code>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 meta-field-add flex-shrink-0"
                            style="font-size:.72rem;" data-field="<?= e($mf['field_name']) ?>">添加</button>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-muted small text-center py-3 d-none" id="meta-field-empty">未找到匹配的属性</div>
    </div>
    <div id="meta-field-list">
        <?php foreach ($selectedNames as $sname) { $renderMetaFieldItem($fieldMap[$sname]); } ?>
    </div>
    <div class="text-muted small text-center py-3 border rounded bg-body-tertiary<?= $selectedNames !== [] ? ' d-none' : '' ?>" id="meta-field-none">
        暂无自定义属性，点击「添加属性」按需添加
    </div>
    <input type="hidden" name="meta[_meta_fields]" id="meta_selected_input" value="<?= e(json_encode($selectedNames, JSON_UNESCAPED_UNICODE)) ?>">
</div>
<div class="d-none" id="meta-field-templates">
    <?php foreach ($allMetaFields as $mf): ?>
        <template data-field="<?= e($mf['field_name']) ?>"><?php $renderMetaFieldItem($mf); ?></template>
    <?php endforeach; ?>
</div>
