<?php
/**
 * @var array $location
 */
?>
<style>
#menuLocationForm .ml-label { font-size: .82rem; font-weight: 500; color: var(--bs-body-color); margin-bottom: .35rem; display: block; }
#menuLocationForm .form-control { border-radius: .5rem; font-size: .86rem; background: var(--bs-body-bg); color: var(--bs-body-color); }
</style>
<form id="menuLocationForm" onsubmit="return false;">
    <input type="hidden" name="id" value="<?php echo e($location['id'] ?? 0); ?>">
    <div class="mb-3">
        <label class="ml-label">位置名称 <span class="text-danger">*</span></label>
        <input type="text" class="form-control" name="title"
               value="<?php echo e($location['title'] ?? ''); ?>" placeholder="如：主导航、页脚链接" autofocus>
    </div>
    <div class="mb-3">
        <label class="ml-label">位置标识 (key) <span class="text-danger">*</span></label>
        <input type="text" class="form-control font-monospace" name="key"
               value="<?php echo e($location['key'] ?? ''); ?>" placeholder="如：main-menu"
            <?php echo !empty($location['id']) ? 'readonly' : ''; ?>>
        <div class="form-text small text-muted" style="font-size:.75rem;">
            仅限字母、数字、下划线和连字符；模板通过
            <code>catalog_menu('<?php echo e($location['key'] ?? 'key'); ?>')</code> 调用。
            <?php if (!empty($location['id'])): ?>已存在的位置不可修改标识。<?php endif; ?>
        </div>
    </div>
    <div class="mb-3">
        <label class="ml-label">描述 <span class="text-muted fw-normal">（选填）</span></label>
        <input type="text" class="form-control" name="description"
               value="<?php echo e($location['description'] ?? ''); ?>" placeholder="便于识别该位置的用途">
    </div>
    <div>
        <label class="ml-label">排序</label>
        <input type="number" class="form-control" name="sort_order"
               value="<?php echo e($location['sort_order'] ?? 0); ?>" placeholder="数值越小越靠前">
    </div>
</form>
