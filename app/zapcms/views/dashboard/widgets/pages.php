<div class="card dash-card mb-4">
    <div class="card-header dash-card-header">
        <h3 class="card-title dash-card-title">
            <span class="dash-card-icon bg-primary-subtle text-primary-emphasis"><i class="fa fa-file-lines"></i></span>
            <?php echo __('admin.widget_pages'); ?>
        </h3>
        <div class="card-tools">
            <span class="dash-count-pill bg-primary-subtle text-primary-emphasis"><?php echo e(__('admin.page_count', ['count' => count($pages)])); ?></span>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($pages)): ?>
            <div class="dash-empty p-4 text-center text-muted">
                <i class="fa fa-inbox d-block mb-2"></i>
                <?php echo __('admin.empty_pages'); ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table dash-table table-hover align-middle mb-0">
                    <thead class="dash-table-head">
                    <tr>
                        <th class="ps-3"><?php echo __('admin.title'); ?></th>
                        <th><?php echo __('admin.status'); ?></th>
                        <th class="text-end pe-3"><?php echo __('admin.action'); ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pages as $page):
                        $isPublished = ($page['status'] ?? '') === 'publish';
                    ?>
                        <tr>
                            <td class="ps-3">
                                <a href="<?php echo url_action("Node@page/edit/{$page['id']}"); ?>"
                                   class="dash-page-link fw-medium text-decoration-none">
                                    <?php echo e($page['title']); ?>
                                </a>
                            </td>
                            <td>
                                <?php if ($isPublished): ?>
                                    <span class="dash-status badge bg-success-subtle text-success-emphasis rounded-pill"><i class="fa fa-circle me-1"></i><?php echo __('admin.published'); ?></span>
                                <?php else: ?>
                                    <span class="dash-status badge bg-warning-subtle text-warning-emphasis rounded-pill"><i class="fa fa-circle me-1"></i><?php echo __('admin.draft'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <a href="<?php echo url_action("Node@page/edit/{$page['id']}"); ?>"
                                   class="btn btn-sm dash-action-btn" title="<?php echo __('admin.edit'); ?>">
                                    <i class="fa fa-pen-to-square"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
