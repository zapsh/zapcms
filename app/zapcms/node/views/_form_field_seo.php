<?php
/** SEO 字段 partial */
?>
<div class="zap-serp-preview mb-2">
    <div class="zap-serp-label"><i class="fa fa-search me-1"></i>搜索结果预览</div>
    <div class="zap-serp-title" id="serpTitle"><?= e($node->title ?: '页面标题') ?></div>
    <div class="zap-serp-url" id="serpUrl"><?= e($previewAbsUrl) ?></div>
    <div class="zap-serp-desc" id="serpDesc"><?= e($node->description ?: '页面描述，建议控制在 150 字以内。') ?></div>
</div>
<div class="mb-2">
    <label for="node_keywords" class="form-label">关键词</label>
    <input type="text" class="form-control form-control-sm" name="node[keywords]" id="node_keywords"
           placeholder="多个关键词用逗号分隔" value="<?= e($node->keywords) ?>">
</div>
<div class="mb-1">
    <div class="d-flex align-items-center justify-content-between mb-1">
        <label for="node_description" class="form-label mb-0">页面描述</label>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted" style="font-size:.7rem;" id="zapDescCount">0 / 150</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:.73rem;"
                    onclick="fillDescFromContent()" title="提取正文前 150 字作为描述">
                <i class="fa fa-magic me-1"></i>从正文提取
            </button>
        </div>
    </div>
    <textarea class="form-control form-control-sm" name="node[description]" id="node_description" rows="3"
              placeholder="建议控制在 150 字以内，用于搜索引擎摘要"><?= e($node->description) ?></textarea>
</div>
