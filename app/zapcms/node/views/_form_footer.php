<div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span class="text-muted small" id="zapSavedAt"></span>
    <span class="text-muted small">
        <i class="fa fa-clock me-1"></i>创建于 <span id="node_pub_time_label"><?= date('Y-m-d H:i', $node->pub_time ?: time()) ?></span>
        &nbsp;·&nbsp;
        <i class="fa fa-edit me-1"></i>最后更新 <span id="node_update_time_label"><?= date('Y-m-d H:i', ($node->update_time ?: $node->pub_time) ?: time()) ?></span>
    </span>
</div>
