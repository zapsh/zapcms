<?php
use zapcms\models\Comment;

$parent        = $parent ?? [];
$objectInfo    = $objectInfo ?? null;
$parentAuthor  = trim((string)($parent['author'] ?? '')) !== '' ? (string)$parent['author'] : '游客';
$parentStatus  = (int)($parent['approved'] ?? 0);
?>
<style>
#commentReplyForm .cm-r-label { display: block; font-size: .82rem; font-weight: 600; margin-bottom: .4rem; color: var(--bs-emphasis-color); }
#commentReplyForm .cm-r-parent { background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color); border-radius: .7rem; padding: .8rem .95rem; }
#commentReplyForm .cm-r-avatar { width: 30px; height: 30px; border-radius: 50%; background: rgba(13, 110, 253, .12); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .78rem; font-weight: 600; flex-shrink: 0; }
#commentReplyForm .cm-r-pcontent { margin-top: .45rem; font-size: .83rem; line-height: 1.6; color: var(--bs-body-color); white-space: pre-wrap; word-break: break-word; max-height: 118px; overflow-y: auto; }
#commentReplyForm .cm-r-input-group .input-group-text { background: var(--bs-body-bg); color: var(--bs-secondary-color); border-radius: .55rem 0 0 .55rem; font-size: .8rem; }
#commentReplyForm .cm-r-input-group .form-control { border-radius: 0 .55rem .55rem 0 !important; font-size: .85rem; background: var(--bs-body-bg); color: var(--bs-body-color); }
#commentReplyForm textarea.form-control { border-radius: .6rem !important; font-size: .86rem; line-height: 1.65; background: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); }
#commentReplyForm textarea.form-control:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .1); }
#commentReplyForm .cm-r-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; margin-top: .4rem; font-size: .74rem; color: var(--bs-secondary-color); }
#commentReplyForm .form-check-input:checked { background-color: #198754; border-color: #198754; }
#commentReplyForm .form-check-input:focus { box-shadow: 0 0 0 .2rem rgba(25, 135, 84, .15); border-color: #198754; }
</style>

<form id="commentReplyForm" onsubmit="return false;">
    <input type="hidden" name="parent_id" value="<?php echo (int)($parent['comment_id'] ?? 0); ?>"/>
    <?php if ($parentStatus !== Comment::APPROVED_YES): ?>
    <input type="hidden" name="approve_parent" value="0"/>
    <?php endif; ?>

    <div class="cm-r-parent mb-3">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <span class="cm-r-avatar"><?php echo e(mb_substr($parentAuthor, 0, 1, 'UTF-8')); ?></span>
            <span class="fw-semibold text-body" style="font-size:.85rem;"><?php echo e($parentAuthor); ?></span>
            <span class="cm-status-pill is-<?php echo $parentStatus; ?>" style="padding:.12rem .5rem;font-size:.69rem;"><?php echo Comment::getStatusTitle($parentStatus); ?></span>
            <span class="text-muted ms-auto" style="font-size:.73rem;">#<?php echo (int)($parent['comment_id'] ?? 0); ?> · <?php echo date('Y-m-d H:i', (int)($parent['created_at'] ?? 0)); ?></span>
        </div>
        <div class="cm-r-pcontent"><?php echo e((string)($parent['content'] ?? '')); ?></div>
        <?php if ($objectInfo): ?>
        <div class="mt-2 pt-2 border-top" style="font-size:.74rem;color:var(--bs-secondary-color);">
            <i class="fa fa-file-lines me-1"></i>所属内容：<span class="text-body"><?php echo e((string)($objectInfo['title'] ?? '')); ?></span>
        </div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label class="cm-r-label">回复身份</label>
        <div class="input-group cm-r-input-group">
            <span class="input-group-text"><i class="fa fa-user-shield"></i></span>
            <input type="text" class="form-control" value="<?php echo e($adminName ?? '管理员'); ?>" readonly aria-label="回复身份"/>
        </div>
        <div class="mt-1" style="font-size:.73rem;color:var(--bs-secondary-color);">以管理员身份发布<?php echo !empty($adminEmail) ? '（' . e($adminEmail) . '）' : ''; ?>，回复发布后默认为「已通过」状态。</div>
    </div>

    <div class="mb-3">
        <label for="cmReplyContent" class="cm-r-label">回复内容 <span class="text-danger">*</span></label>
        <textarea name="content" id="cmReplyContent" class="form-control" rows="4" maxlength="2000" placeholder="输入回复内容，Ctrl / Cmd + Enter 快速发布" required></textarea>
        <div class="cm-r-foot">
            <span><i class="fa fa-circle-info me-1"></i>回复将关联到同一篇内容下</span>
            <span><span id="cmReplyCharCount">0</span> / 2000</span>
        </div>
    </div>

    <?php if ($parentStatus !== Comment::APPROVED_YES): ?>
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" name="approve_parent" id="cmApproveParent" value="1" checked/>
        <label class="form-check-label small text-body" for="cmApproveParent">同时通过原评论的审核（设为「已通过」）</label>
    </div>
    <?php endif; ?>
</form>

<script>
(function () {
    var $ta = $('#cmReplyContent');
    $ta.on('input.cmReplyCount', function () {
        $('#cmReplyCharCount').text(Array.from(String($(this).val() || '')).length);
    });
    $ta.on('keydown.cmReplySubmit', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            $('#commentReplyModal .modal-footer [data-index="2"]').trigger('click');
        }
    });
})();
</script>
