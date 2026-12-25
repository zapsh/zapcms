<?php
$infoItems = [
    ['icon' => 'fa-language',      'cls' => 'bg-primary-subtle text-primary-emphasis', 'label' => __('admin.system_language'), 'value' => req()->language(), 'mono' => false],
    ['icon' => 'fa-palette',       'cls' => 'bg-success-subtle text-success-emphasis', 'label' => __('admin.site_theme'),      'value' => option('website.theme', 'basic'), 'mono' => false],
    ['icon' => 'fa-upload',        'cls' => 'bg-warning-subtle text-warning-emphasis', 'label' => __('admin.upload_limit'),    'value' => ini_get('upload_max_filesize'), 'mono' => true],
    ['icon' => 'fa-memory',        'cls' => 'bg-info-subtle text-info-emphasis',       'label' => __('admin.memory_limit'),     'value' => ini_get('memory_limit'), 'mono' => true],
    ['icon' => 'fa-code',          'cls' => 'bg-danger-subtle text-danger-emphasis',   'label' => __('admin.php_version'),      'value' => PHP_VERSION, 'mono' => true],
    ['icon' => 'fa-database',      'cls' => 'bg-secondary-subtle text-secondary-emphasis', 'label' => __('admin.database'),    'value' => strtoupper((string)\zap\DB::connection()->getAttribute(\PDO::ATTR_DRIVER_NAME)), 'mono' => false],
];
?>
<div class="card dash-card mb-4">
    <div class="card-header dash-card-header">
        <h3 class="card-title dash-card-title">
            <span class="dash-card-icon bg-info-subtle text-info-emphasis"><i class="fa fa-circle-info"></i></span>
            <?php echo __('admin.widget_website'); ?>
        </h3>
    </div>
    <div class="card-body p-0">
        <ul class="list-unstyled dash-info-list mb-0">
            <?php foreach ($infoItems as $item): ?>
            <li class="dash-info-item d-flex justify-content-between align-items-center px-3 py-2">
                <span class="dash-info-label d-flex align-items-center text-secondary">
                    <span class="dash-mini-icon <?php echo e($item['cls']); ?>"><i class="fa <?php echo e($item['icon']); ?>"></i></span>
                    <?php echo e($item['label']); ?>
                </span>
                <span class="dash-info-value <?php echo $item['mono'] ? 'font-monospace' : 'fw-semibold'; ?>"><?php echo e($item['value']); ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
