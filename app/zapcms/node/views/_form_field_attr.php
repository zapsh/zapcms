<?php
/** 发布属性字段 partial：状态 / 发布人 / 发布时间 / 点击量 / 排序 / 列表置顶 */
$showIsTop = $showIsTop ?? true;
$currentStatus = (string) ($node->status ?: \zapcms\models\Node::STATUS_PUBLISH);
?>
<div class="zap-side-grid">
    <div>
        <label for="node_status_select" class="form-label">状态</label>
        <select class="form-select form-select-sm" name="node[status]" id="node_status_select">
            <?php foreach ($node->getStatus() as $id => $title) {
                if ($id == \zapcms\models\Node::STATUS_SOFT_DELETE || $id == \zapcms\models\Node::STATUS_TRASH) {
                    continue;
                } ?>
                <option value="<?= e($id) ?>" <?= $currentStatus === (string)$id ? 'selected' : '' ?>><?= e($title) ?></option>
            <?php } ?>
        </select>
    </div>
    <div>
        <span class="form-label d-block">发布人</span>
        <div class="zap-author-box">
            <span class="zap-author-avatar"><?= e($authorInitial) ?></span>
            <span class="small text-body-secondary text-truncate" title="<?= e($authorName) ?>"><?= e($authorName) ?></span>
        </div>
    </div>
    <div class="zap-side-span2">
        <div class="d-flex align-items-center gap-1 mb-1">
            <label for="node_pub_time" class="form-label mb-0">发布时间</label>
            <i class="fa fa-question-circle text-muted" style="font-size:.72rem;" aria-hidden="true"
               title="未来时间仅记录发布时间；到点自动发布需配置队列 Worker。"></i>
        </div>
        <input type="text" class="form-control form-control-sm datetimepicker w-100" name="node[pub_time]"
               id="node_pub_time" value="<?= e($node->getPubTimeToDate()) ?>" required autocomplete="off">
        <div class="zap-pub-quick">
            <button type="button" class="btn btn-outline-secondary" onclick="setPubTimeNow()" title="设为当前时间">现在</button>
            <button type="button" class="btn btn-outline-secondary" onclick="setPubTimeLater()" title="设为明天此时">明天此时</button>
        </div>
    </div>
    <div>
        <label for="node_hits" class="form-label">点击量</label>
        <input type="number" min="0" class="form-control form-control-sm" name="node[hits]" id="node_hits"
               value="<?= e($node->hits ?? 0) ?>">
    </div>
    <div>
        <label for="node_sort_order" class="form-label">排序</label>
        <input type="number" class="form-control form-control-sm" name="node[sort_order]" id="node_sort_order"
               value="<?= e($node->sort_order ?? 0) ?>">
    </div>
    <?php if ($showIsTop): ?>
    <div class="zap-side-span2">
        <input type="hidden" name="node[is_top]" value="0">
        <div class="zap-top-switch-row">
            <label class="form-label mb-0" for="node_is_top">列表置顶</label>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="node_is_top" name="node[is_top]" value="1"
                       aria-label="列表置顶" <?= !empty($node->is_top) ? 'checked' : '' ?>>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
