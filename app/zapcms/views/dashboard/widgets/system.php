<?php
$driver = \zap\DB::connection()->getAttribute(\PDO::ATTR_DRIVER_NAME);
if ($driver === 'mysql') {
    $rows  = \zap\DB::select('SELECT VERSION()');
    $dbVer = $rows[0]['VERSION()'] ?? '';
} elseif ($driver === 'sqlite') {
    $dbh = new \PDO('sqlite::memory:');
    $dbVer = $dbh ? $dbh->query('select sqlite_version()')->fetchColumn(0) : __('admin.sqlite_not_supported');
    $dbh = null;
} else {
    $dbVer = '';
}
$gdInfo = function_exists('gd_info') ? gd_info() : [];
?>
<div class="card dash-card mb-4">
    <div class="card-header dash-card-header">
        <h3 class="card-title dash-card-title">
            <span class="dash-card-icon bg-secondary-subtle text-secondary-emphasis"><i class="fa fa-server"></i></span>
            <?php echo __('admin.widget_system'); ?>
        </h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool" data-zui-toggle="card-collapse" aria-label="<?php echo __('admin.collapse'); ?>">
                <i data-zui-icon="expand" class="fa fa-plus"></i>
                <i data-zui-icon="collapse" class="fa fa-minus"></i>
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table dash-table dash-sys-table align-middle mb-0">
                <tbody>
                <tr>
                    <td class="dash-sys-label ps-3"><i class="fa fa-cube text-primary"></i><?php echo __('admin.zapcms_version'); ?></td>
                    <td class="font-monospace">v<?php echo e(ZAP_CMS_VERSION . '-' . ZAP_CMS_RELEASE_DATE); ?></td>
                    <td class="dash-sys-label"><i class="fa fa-code text-success"></i><?php echo __('admin.php_version'); ?></td>
                    <td class="font-monospace"><?php echo e(PHP_VERSION . ' (' . php_sapi_name() . ')'); ?></td>
                </tr>
                <tr>
                    <td class="dash-sys-label ps-3"><i class="fa fa-database text-warning"></i><?php echo e($driver); ?></td>
                    <td class="font-monospace">v<?php echo e($dbVer); ?></td>
                    <td class="dash-sys-label"><i class="fa fa-shield-halved text-info"></i>OpenSSL</td>
                    <td class="small"><?php echo e(defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : __('admin.unsupported')); ?></td>
                </tr>
                <tr>
                    <td class="dash-sys-label ps-3"><i class="fa fa-image text-danger"></i>PHP GD</td>
                    <td><?php echo e($gdInfo ? (string)current($gdInfo) : __('admin.not_installed')); ?></td>
                    <td class="dash-sys-label"><i class="fa fa-plug text-secondary"></i><?php echo __('admin.pdo_drivers'); ?></td>
                    <td class="font-monospace small"><?php echo e(join(' / ', \PDO::getAvailableDrivers())); ?></td>
                </tr>
                <tr>
                    <td class="dash-sys-label ps-3"><i class="fa fa-globe text-primary"></i>Web Server</td>
                    <td colspan="3" class="small text-break"><?php echo e(\zap\http\Request::server('SERVER_SOFTWARE')); ?></td>
                </tr>
                <tr>
                    <td class="dash-sys-label ps-3"><i class="fa fa-desktop text-success"></i><?php echo __('admin.os'); ?></td>
                    <td colspan="3" class="small text-break text-secondary"><?php echo e(php_uname()); ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
