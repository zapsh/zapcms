<?php
/** 标签 chips 输入 partial：提交时仍以 name="tags" 的逗号分隔字符串交给后端 parseTags */
$tagInitialValue = implode(',', array_map('strval', $nodeTagTitles ?? []));
?>
<div class="zap-tag-wrap">
    <label for="tagChipInput" class="form-label">标签</label>
    <div class="zap-tag-box" id="zapTagBox">
        <span id="tagChipList" style="display:contents"></span>
        <input type="text" id="tagChipInput" class="zap-tag-input" list="tag-suggest-list"
               placeholder="输入标签后回车添加" autocomplete="off" aria-label="输入标签">
    </div>
    <input type="hidden" name="tags" id="node_tags" value="<?= e($tagInitialValue) ?>">
    <datalist id="tag-suggest-list"></datalist>
    <div class="form-text small mt-1" style="font-size:.72rem;">回车或逗号分隔多个标签，点 × 移除</div>
</div>
