<?php
/**
 * @var array $tag
 */

$tagId = (int)($tag['id'] ?? 0);
?>
<form id="tagForm" class="tag-form" onsubmit="return false;">
    <input type="hidden" name="tag_id" value="<?php echo $tagId; ?>">

    <div class="mb-3">
        <label for="tag_title" class="form-label tag-form-label">
            标签名称 <span class="text-danger">*</span>
        </label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa fa-tag"></i></span>
            <input type="text" class="form-control" id="tag_title" name="title"
                   value="<?php echo e($tag['title'] ?? ''); ?>" placeholder="例如：PHP、前端开发" required>
        </div>
    </div>

    <div class="mb-2">
        <label for="tag_slug" class="form-label tag-form-label d-flex align-items-center justify-content-between">
            <span>别名 (Slug)</span>
            <span class="tag-label-hint">留空自动生成</span>
        </label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa fa-link"></i></span>
            <input type="text" class="form-control font-monospace" id="tag_slug" name="slug"
                   value="<?php echo e($tag['slug'] ?? ''); ?>" placeholder="自动生成">
        </div>
        <div class="form-text mt-2">用于标签页 URL 标识，建议使用小写字母、数字和连字符（如 <code>php-tips</code>）。</div>
    </div>
</form>
