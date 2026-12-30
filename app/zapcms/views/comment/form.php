<?php
use zapcms\models\Comment;

$comment       = $comment ?? [];
$objectInfo    = $comment['object_info'] ?? null;
$statusOptions = Comment::getStatusOptions();
$authorText    = trim((string)($comment['author'] ?? '')) !== '' ? (string)$comment['author'] : '游客';
$authorUrl     = trim((string)($comment['author_url'] ?? ''));
if ($authorUrl !== '' && !preg_match('#^https?://#i', $authorUrl)) { $authorUrl = ''; }
$curApproved   = (int)($comment['approved'] ?? 0);
?>
<style>
#commentEditForm .cm-f-label { display: block; font-size: .82rem; font-weight: 600; margin-bottom: .4rem; color: var(--bs-emphasis-color); }
#commentEditForm .form-control { border-radius: .55rem; font-size: .86rem; background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); }
#commentEditForm .form-control:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .1); }
#commentEditForm .cm-info-card { background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color); border-radius: .7rem; padding: .8rem .95rem; font-size: .8rem; }
#commentEditForm .cm-info-avatar { width: 36px; height: 36px; border-radius: .6rem; background: rgba(13, 110, 253, .11); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-weight: 600; font-size: .92rem; flex-shrink: 0; }
#commentEditForm .cm-info-meta { font-size: .75rem; color: var(--bs-secondary-color); display: flex; flex-wrap: wrap; gap: .2rem .8rem; margin-top: .2rem; }
#commentEditForm .cm-quote { border-left: 3px solid rgba(13, 110, 253, .35); background: var(--bs-body-bg); border-radius: 0 .5rem .5rem 0; padding: .45rem .7rem; font-size: .78rem; color: var(--bs-secondary-color); line-height: 1.55; }
#commentEditForm .cm-obj-box { border: 1px dashed var(--bs-border-color); background: var(--bs-body-bg); border-radius: .55rem; padding: .5rem .7rem; font-size: .8rem; }
#commentEditForm .cm-status-check:checked + .btn-outline-warning { --bs-btn-active-bg: rgba(255, 193, 7, .16); }
#commentEditForm .cm-status-radio label { font-size: .79rem; }
</style>

<form id="commentEditForm" onsubmit="return false;">
    <input type="hidden" name="comment_id" value="<?php echo (int)($comment['comment_id'] ?? 0); ?>"/>

    <div class="cm-info-card mb-3">
        <div class="d-flex align-items-start gap-2">
            <span class="cm-info-avatar"><?php echo e(mb_substr($authorText, 0, 1, 'UTF-8')); ?></span>
            <div class="flex-grow-1" style="min-width:0;">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span class="fw-semibold text-body" style="font-size:.88rem;"><?php echo e($authorText); ?></span>
                    <span class="text-muted" style="font-size:.74rem;"><i class="fa fa-clock me-1"></i><?php echo date('Y-m-d H:i:s', (int)($comment['created_at'] ?? 0)); ?></span>
                </div>
                <div class="cm-info-meta">
                    <?php if (!empty($comment['author_email'])): ?>
                    <span><i class="fa fa-envelope me-1"></i><?php echo e((string)$comment['author_email']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($comment['author_ip'])): ?>
                    <span><i class="fa fa-location-dot me-1"></i>IP：<?php echo e((string)$comment['author_ip']); ?></span>
                    <?php endif; ?>
                    <?php if ($authorUrl !== ''): ?>
                    <a href="<?php echo e($authorUrl); ?>" target="_blank" rel="nofollow noopener" class="text-decoration-none"><i class="fa fa-link me-1"></i>作者主页</a>
                    <?php endif; ?>
                    <span class="text-muted ms-auto">评论 #<?php echo (int)($comment['comment_id'] ?? 0); ?></span>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($comment['parent_title'])): ?>
    <div class="mb-3">
        <label class="cm-f-label text-muted">回复的原评论</label>
        <div class="cm-quote"><i class="fa fa-reply me-1"></i><?php echo e($comment['parent_title']); ?></div>
    </div>
    <?php endif; ?>

    <?php if ($objectInfo): ?>
    <div class="mb-3">
        <label class="cm-f-label text-muted">所属内容</label>
        <div class="cm-obj-box d-flex align-items-center flex-wrap gap-2">
            <span class="badge rounded-pill" style="background:rgba(13,110,253,.1);color:#0d6efd;"><?php echo e((string)($objectInfo['type_title'] ?? $comment['object_type'] ?? '')); ?></span>
            <span class="text-body text-truncate" style="max-width:calc(100% - 110px);"><?php echo e((string)($objectInfo['title'] ?? '#' . ($comment['object_id'] ?? ''))); ?></span>
            <span class="text-muted ms-auto">#<?php echo (int)($comment['object_id'] ?? 0); ?></span>
        </div>
    </div>
    <?php endif; ?>

    <div class="mb-3">
        <label for="data_author" class="cm-f-label">评论者昵称</label>
        <input type="text" name="author" id="data_author" class="form-control"
               value="<?php echo e((string)($comment['author'] ?? '')); ?>" maxlength="191" placeholder="留空时默认为「游客」"/>
    </div>

    <div class="mb-3">
        <label for="data_content" class="cm-f-label">评论内容 <span class="text-danger">*</span></label>
        <textarea name="content" id="data_content" class="form-control" rows="4"
                  placeholder="输入评论内容" required><?php echo e((string)($comment['content'] ?? '')); ?></textarea>
    </div>

    <div>
        <label class="cm-f-label">审核状态</label>
        <div class="cm-status-radio d-flex flex-wrap gap-2">
            <?php
            $statusIconMap = [
                Comment::APPROVED_PENDING => 'fa-hourglass-half',
                Comment::APPROVED_YES     => 'fa-circle-check',
                Comment::APPROVED_SPAM    => 'fa-ban',
            ];
            foreach ($statusOptions as $val => $label):
                $color = $val == Comment::APPROVED_YES ? 'success' : ($val == Comment::APPROVED_SPAM ? 'danger' : 'warning');
            ?>
            <input type="radio" class="btn-check cm-status-check" name="approved" id="data_approved_<?php echo (int)$val; ?>"
                   value="<?php echo (int)$val; ?>" <?php echo $curApproved === (int)$val ? 'checked' : ''; ?>/>
            <label class="btn btn-outline-<?php echo $color; ?> rounded-pill px-3 py-2" for="data_approved_<?php echo (int)$val; ?>">
                <i class="fa <?php echo $statusIconMap[(int)$val] ?? 'fa-circle'; ?> me-1"></i><?php echo e((string)$label); ?>
            </label>
            <?php endforeach; ?>
        </div>
    </div>
</form>
