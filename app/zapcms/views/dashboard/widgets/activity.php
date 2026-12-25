<?php
/**
 * @var array $logs
 */
$levelClass = [
    'ERROR'     => 'bg-danger-subtle text-danger-emphasis',
    'CRITICAL'  => 'bg-danger-subtle text-danger-emphasis',
    'ALERT'     => 'bg-danger-subtle text-danger-emphasis',
    'EMERGENCY' => 'bg-danger-subtle text-danger-emphasis',
    'WARNING'   => 'bg-warning-subtle text-warning-emphasis',
    'NOTICE'    => 'bg-info-subtle text-info-emphasis',
    'INFO'      => 'bg-secondary-subtle text-secondary-emphasis',
    'DEBUG'     => 'bg-light text-secondary',
];
$avatarPalette = ['bg-primary-subtle text-primary-emphasis', 'bg-success-subtle text-success-emphasis', 'bg-info-subtle text-info-emphasis', 'bg-warning-subtle text-warning-emphasis'];
?>
<div class="card dash-card mb-4">
    <div class="card-header dash-card-header">
        <h3 class="card-title dash-card-title">
            <span class="dash-card-icon bg-warning-subtle text-warning-emphasis"><i class="fa fa-clock-rotate-left"></i></span>
            <?php echo __('admin.widget_activity'); ?>
        </h3>
        <div class="card-tools">
            <span class="dash-count-pill bg-light text-secondary"><?php echo e(__('admin.log_count', ['count' => count($logs)])); ?></span>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($logs)): ?>
            <div class="dash-empty p-4 text-center text-muted">
                <i class="fa fa-inbox d-block mb-2"></i>
                <?php echo __('admin.empty_activity'); ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table dash-table table-hover align-middle mb-0">
                    <thead class="dash-table-head">
                    <tr>
                        <th class="ps-3"><?php echo __('admin.action_label'); ?></th>
                        <th><?php echo __('admin.admin'); ?></th>
                        <th><?php echo __('admin.category'); ?></th>
                        <th><?php echo __('admin.level'); ?></th>
                        <th class="text-end pe-3"><?php echo __('admin.time'); ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($logs as $log):
                        $level = strtoupper((string)($log['level'] ?? 'INFO'));
                        $badge = $levelClass[$level] ?? $levelClass['INFO'];
                        $uname = (string)($log['username'] ?? '');
                        $avCls = $avatarPalette[abs(crc32($uname)) % count($avatarPalette)];
                        $ts    = (int)($log['request_time'] ?? 0);
                    ?>
                        <tr>
                            <td class="ps-3 text-body-emphasis"><?php echo e($log['title'] ?? ''); ?></td>
                            <td>
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span class="dash-user-dot <?php echo e($avCls); ?>"><?php echo e(strtoupper(mb_substr($uname, 0, 1))); ?></span>
                                    <span><?php echo e($uname); ?></span>
                                </span>
                            </td>
                            <td><span class="dash-cat-badge"><?php echo e($log['category'] ?? ''); ?></span></td>
                            <td><span class="dash-level-badge badge rounded-pill fw-normal <?php echo e($badge); ?>"><?php echo e($level); ?></span></td>
                            <td class="text-end pe-3 text-secondary small font-monospace" title="<?php echo e(date('Y-m-d H:i:s', $ts)); ?>">
                                <?php echo e(date('m-d H:i', $ts)); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
