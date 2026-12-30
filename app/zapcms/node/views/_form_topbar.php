<?php
/** 编辑器卡片顶部操作栏：标题 + 状态徽标 + 专注/预览/保存/更多/关闭 */
$previewActionLabel = $previewActionLabel ?? '在新窗口预览';
$saveDraftLabel = $saveDraftLabel ?? '保存草稿';
?>
<div class="zap-editor-topbar d-flex align-items-center gap-2 px-3 py-2 border-bottom">
    <div class="zap-editor-doc-title flex-grow-1" title="<?= e($nodeTitle) ?>">
        <i class="fa fa-file-alt me-2 text-muted"></i>
        <span class="zap-editor-doc-title-text"><?= e($nodeTitle) ?></span>
        <span id="zapHeaderStatus" class="badge text-bg-light border fw-normal ms-2 d-inline-flex align-items-center gap-1 flex-shrink-0"></span>
        <span id="zapDirtyBadge" class="zap-dirty-badge ms-1 d-none">未保存</span>
    </div>
    <div class="card-tools d-flex align-items-center gap-1 flex-shrink-0">
        <button type="button" class="btn btn-tool btn-sm" id="zapFocusBtn" title="专注模式" aria-label="专注模式" onclick="toggleEditorFocus()">
            <i class="fa fa-expand"></i>
        </button>
        <a class="btn btn-tool btn-sm" id="zapPreviewLink" data-zap-preview-url href="<?= e($previewAbsUrl) ?>"
           target="_blank" rel="noopener" title="<?= e($previewActionLabel) ?>" aria-label="<?= e($previewActionLabel) ?>">
            <i class="fa fa-eye"></i>
        </a>
        <div class="btn-group">
            <button type="button" class="btn btn-primary btn-sm" id="zapSaveMainBtn" data-zap-save-btn onclick="save();">
                <i class="fa fa-save me-1"></i>保存
            </button>
            <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split"
                    data-bs-toggle="dropdown" aria-expanded="false" title="更多保存选项" aria-label="更多保存选项"></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><button type="button" class="dropdown-item" onclick="saveAsStatus('<?= e(\zapcms\models\Node::STATUS_DRAFT) ?>')">
                    <i class="fa fa-save me-2 text-muted"></i><?= e($saveDraftLabel) ?></button></li>
                <li><button type="button" class="dropdown-item" onclick="saveAsStatus('<?= e(\zapcms\models\Node::STATUS_PUBLISH) ?>')">
                    <i class="fa fa-paper-plane me-2 text-muted"></i>立即发布</button></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e($listUrl) ?>" data-zap-back="<?= e($listUrl) ?>">
                    <i class="fa fa-arrow-left me-2 text-muted"></i>返回列表</a></li>
            </ul>
        </div>
        <div class="dropdown">
            <button type="button" class="btn btn-tool btn-sm" data-bs-toggle="dropdown" title="更多操作" aria-label="更多操作" aria-expanded="false">
                <i class="fa fa-ellipsis-v"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><button type="button" class="dropdown-item" onclick="showEditorShortcuts()">
                    <i class="fa fa-keyboard me-2 text-muted"></i>快捷键说明</button></li>
                <li><button type="button" class="dropdown-item" onclick="toggleEditorFocus()">
                    <i class="fa fa-expand me-2 text-muted"></i>切换专注模式</button></li>
            </ul>
        </div>
        <a class="btn btn-tool btn-sm" href="<?= e($listUrl) ?>" data-zap-back="<?= e($listUrl) ?>" title="关闭并返回列表" aria-label="关闭">
            <i class="fa fa-times"></i>
        </a>
    </div>
</div>
