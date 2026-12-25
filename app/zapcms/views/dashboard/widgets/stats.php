<?php
use zapcms\services\NodeType;

$palettes = [
    ['rgb' => '37, 99, 235',  'icon' => 'fa-file-alt'],
    ['rgb' => '5, 150, 105',  'icon' => 'fa-box'],
    ['rgb' => '217, 119, 6',  'icon' => 'fa-circle-question'],
    ['rgb' => '8, 145, 178',  'icon' => 'fa-file-lines'],
    ['rgb' => '225, 29, 72',  'icon' => 'fa-download'],
    ['rgb' => '124, 58, 237', 'icon' => 'fa-layer-group'],
];
$typeIcons = [
    'article'  => 'fa-newspaper',
    'product'  => 'fa-bag-shopping',
    'faq'      => 'fa-circle-question',
    'page'     => 'fa-file-lines',
    'download' => 'fa-cloud-arrow-down',
];
$idx = 0;
?>
<div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-xl-5 g-3 mb-1">
    <?php foreach ($node_types_statistics as $type => $count):
        $palette = $palettes[$idx % count($palettes)];
        $icon    = $typeIcons[$type] ?? $palette['icon'];
        $title   = NodeType::getTitle($type);
        $idx++;
    ?>
    <div class="col">
        <div class="dash-stat-card" style="--stat-rgb: <?php echo e($palette['rgb']); ?>;">
            <div class="dash-stat-inner">
                <div class="dash-stat-icon">
                    <i class="fa <?php echo e($icon); ?>"></i>
                </div>
                <div class="dash-stat-meta">
                    <div class="dash-stat-value"><?php echo e(number_format((int)$count)); ?></div>
                    <div class="dash-stat-label"><?php echo e($title); ?></div>
                </div>
            </div>
            <a href="<?php echo url_action("Node@{$type}"); ?>" class="dash-stat-link stretched-link">
                <span><?php echo e(__('admin.manage', ['title' => $title])); ?></span>
                <i class="fa fa-arrow-right"></i>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
