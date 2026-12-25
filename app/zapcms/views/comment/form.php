<?php
use zapcms\models\Comment;

$comment       = $comment ?? [];
$objectInfo    = $comment['object_info'] ?? null;
$statusOptions = Comment::getStatusOptions();
?>
<style>
#commentEditForm .cm-f-label { display: block; font-size: .82rem; font-weight: 500; margin-bottom: .35rem; color: var(--bs-body-color); }
#commentEditForm .form-control { border-radius: .5rem; font-size: .86rem; background: var(--bs-body-bg); color: var(--bs-body-color); }
#commentEditForm .cm-info-box { background: var(--bs-tertiary-bg); border-radius: .65rem; padding: .75rem .9rem; font-size: .8rem; }
</style>

<form id="commentEditForm" onsubmit="return false;">
    <input type="hidden" name="comment_id" value="<?php echo e($comment['comment_id'] ?? 0); ?>"/>

    <div class="cm-info-box mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-sm-6">
                <span class="text-muted me-2">评论者</span>
                <span class="fw-semibold"><?php echo e($comment['author'] ?? '游客'); ?></span>
                <?php if (!empty($comment['author_email'])): ?>
                <div class="text-muted small mt-1"><i class="fa fa-envelope me-1"></i><?php echo e($comment['author_email']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="text-muted small"><i class="fa fa-clock me-1"></i><?php echo date('Y-m-d H:i:s', (int)($comment['created_at'] ?? 0)); ?></div>
                <?php if (!empty($comment['author_ip'])): ?>
                <div class="text-muted small mt-1">IP：<?php echo e($comment['author_ip']); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($comment['parent_title'])): ?>
    <div class="mb-3">
        <label class="cm-f-label text-muted">回复对象</label>
        <div class="border rounded-3 p-2 small text-muted bg-body-tertiary">
            <i class="fa fa-reply me-1"></i><?php echo e($comment['parent_title']); ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($objectInfo): ?>
    <div class="mb-3">
        <label class="cm-f-label text-muted">所属内容</label>
        <div class="border rounded-3 p-2 small">
            <span class="badge rounded-pill me-1" style="background:rgba(13,110,253,.1);color:#0d6efd;"><?php echo e($objectInfo['type_title'] ?? $comment['object_type'] ?? ''); ?></span>
            <span><?php echo e($objectInfo['title'] ?? '#' . ($comment['object_id'] ?? '')); ?></span>
            <span class="text-muted">#<?php echo e($comment['object_id'] ?? ''); ?></span>
        </div>
    </div>
    <?php endif; ?>

    <div class="mb-3">
        <label for="data_author" class="cm-f-label">评论者昵称 <span class="text-danger">*</span></label>
        <input type="text" name="author" id="data_author" class="form-control"
               value="<?php echo e($comment['author'] ?? ''); ?>" placeholder="评论者名称"/>
    </div>

    <div class="mb-3">
        <label for="data_content" class="cm-f-label">评论内容 <span class="text-danger">*</span></label>
        <textarea name="content" id="data_content" class="form-control" rows="4"
                  placeholder="输入评论内容" required><?php echo e($comment['content'] ?? ''); ?></textarea>
    </div>

    <div>
        <label class="cm-f-label">审核状态</label>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($statusOptions as $val => $label): ?>
            <?php
                $color = $val == Comment::APPROVED_YES ? 'success' : ($val == Comment::APPROVED_SPAM ? 'danger' : 'warning');
            ?>
            <input type="radio" class="btn-check" name="approved" id="data_approved_<?php echo e($val); ?>"
                   value="<?php echo e($val); ?>" <?php echo (int)($comment['approved'] ?? 0) === (int)$val ? 'checked' : ''; ?>/>
            <label class="btn btn-outline-<?php echo $color; ?> btn-sm rounded-pill px-3" for="data_approved_<?php echo e($val); ?>"><?php echo e($label); ?></label>
            <?php endforeach; ?>
        </div>
    </div>
</form>
