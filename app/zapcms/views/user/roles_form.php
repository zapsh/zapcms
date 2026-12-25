<?php
/**
 * 角色编辑表单（Modal 片段）
 */
$extrasDefinedMap = [];
foreach ($permissions as $pItem) {
    $decoded = !empty($pItem['extras']) ? json_decode($pItem['extras'], true) : [];
    if (is_array($decoded) && $decoded !== []) {
        $extrasDefinedMap[(string)$pItem['perm_key']] = true;
    }
}
?>

<style>
.rf-box .form-control { border-color: var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .55rem; }
.rf-box .form-control:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13,110,253,.1); }
.rf-section-card { border: 1px solid var(--bs-border-color); border-radius: .85rem; background: var(--bs-body-bg); overflow: hidden; }
.rf-section-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; padding: .75rem 1rem; border-bottom: 1px solid var(--bs-border-color); background: var(--bs-tertiary-bg); }
.rf-section-title { display: flex; align-items: center; gap: .5rem; font-size: .9rem; font-weight: 600; color: var(--bs-emphasis-color); }
.rf-section-icon { width: 28px; height: 28px; border-radius: .5rem; background: rgba(13,110,253,.1); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .82rem; }
.rf-table-wrap { max-height: 360px; overflow: auto; }
.rf-table { --bs-table-bg: transparent; color: var(--bs-body-color); border-color: var(--bs-border-color); }
.rf-table > :not(caption) > * > * { padding: .58rem .75rem; border-color: var(--bs-border-color); vertical-align: middle; }
.rf-table > tbody > tr:first-child > * { border-top: 0; }
.rf-table thead th { position: sticky; top: 0; z-index: 2; background-color: var(--bs-body-bg); color: var(--bs-secondary-color); font-size: .78rem; font-weight: 500; border-bottom: 1px solid var(--bs-border-color); }
.rf-table tbody tr.rf-extras-missing > * { background-color: rgba(255, 193, 7, .09); }
.rf-key-text { font-family: var(--bs-font-monospace); font-size: .73rem; color: var(--bs-secondary-color); }
.rf-extras-panel { background: var(--bs-tertiary-bg); border-radius: .55rem; padding: .35rem .6rem; display: inline-block; }
.rf-extras-panel .form-check-label { font-size: .82rem; }
.rf-select-extras { font-size: .75rem; text-decoration: none; color: #0d6efd; padding: 0 .35rem; }
.rf-missing-tip { display: none; color: #b58900; font-size: .75rem; margin-top: .35rem; }
.rf-extras-missing .rf-missing-tip { display: block; }
.rf-note-box { border-radius: .65rem; background: rgba(13,110,253,.06); border: 1px solid rgba(13,110,253,.15); color: var(--bs-body-color); font-size: .8rem; padding: .6rem .85rem; }
@media (prefers-color-scheme: dark) { .rf-missing-tip { color: #f0c36d; } }
[data-bs-theme="dark"] .rf-missing-tip { color: #f0c36d; }
</style>

<form id="roleForm" class="rf-box" onsubmit="return false;">
    <input type="hidden" name="role_id" value="<?php echo e($data['role_id'] ?? 0); ?>" />

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="data_name" class="form-label fw-semibold small">角色名称 <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="data_name" name="data[name]"
                   value="<?php echo e($data['name'] ?? ''); ?>" placeholder="请输入角色名称" required />
        </div>
        <div class="col-md-6">
            <label for="data_description" class="form-label fw-semibold small">角色描述</label>
            <input type="text" class="form-control" id="data_description" name="data[description]"
                   value="<?php echo e($data['description'] ?? ''); ?>" placeholder="请输入角色描述" />
        </div>
    </div>

    <div class="rf-note-box mb-3">
        <i class="fa fa-circle-info me-1 text-primary"></i>
        勾选主权限后，请同时勾选需要的子权限；若一个子项都未勾选，该主权限下的所有子操作（含查看）都会被拒绝。
        下方「后台功能权限」与「后台菜单权限」中相同权限标识的勾选状态会自动同步。
    </div>

    <div class="rf-section-card mb-3">
        <div class="rf-section-head">
            <div class="rf-section-title">
                <span class="rf-section-icon"><i class="fa fa-shield-halved"></i></span>
                后台功能权限
                <span class="text-muted small fw-normal">（<?php echo count($permissions); ?> 项）</span>
            </div>
            <label class="d-inline-flex align-items-center gap-2 small text-muted mb-0 user-select-none">
                <input class="form-check-input rf-check-all mb-0" type="checkbox" data-target=".rf-perm-item">
                全选本区主权限
            </label>
        </div>
        <div class="rf-table-wrap">
            <table class="table table-hover mb-0 rf-table">
                <thead>
                    <tr>
                        <th style="width: 48px;" class="text-center">选择</th>
                        <th style="width: 34%;">权限名称</th>
                        <th>子权限（extras）</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($permissions)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">暂无功能权限数据</td></tr>
                <?php else: ?>
                    <?php foreach ($permissions as $item):
                        $permKey = (string)$item['perm_key'];
                        $extrasPerms = !empty($item['extras']) ? json_decode($item['extras'], true) : [];
                        if (!is_array($extrasPerms)) { $extrasPerms = []; }
                        $hasExtras = !empty($extrasPerms);
                        $isChecked = isset($role_permissions[$permKey]);
                    ?>
                    <tr class="rf-main-row" data-has-extras="<?php echo $hasExtras ? '1' : '0'; ?>"
                        data-extras-name="<?php echo e('extras[' . $permKey . '][]'); ?>">
                        <td class="text-center">
                            <input name="perms[]" value="<?php echo e($permKey); ?>"
                                   class="form-check-input rf-main-check rf-perm-item" type="checkbox"
                                   <?php echo $isChecked ? 'checked' : ''; ?> aria-label="选择权限">
                        </td>
                        <td>
                            <div style="padding-left: <?php echo (int)($item['level'] ?? 0) * 0.9; ?>rem;">
                                <?php if ((int)($item['level'] ?? 0) > 0): ?>
                                <i class="fa fa-angle-right text-muted me-1" style="font-size:.7rem;"></i>
                                <?php endif; ?>
                                <span class="fw-semibold"><?php echo e($item['title']); ?></span>
                            </div>
                            <div class="rf-key-text" style="padding-left: <?php echo (int)($item['level'] ?? 0) * 0.9; ?>rem;"><?php echo e($permKey); ?> · ID:<?php echo e($item['perm_id']); ?></div>
                        </td>
                        <td>
                            <?php if ($hasExtras): ?>
                            <div class="d-flex align-items-start flex-wrap gap-2">
                                <div class="rf-extras-panel">
                                    <?php foreach ($extrasPerms as $key => $value):
                                        $extraId = 'extra_' . md5($permKey . '_' . $key);
                                    ?>
                                    <div class="form-check form-check-inline me-2 mb-1">
                                        <input class="form-check-input rf-extra-check" type="checkbox"
                                               id="<?php echo e($extraId); ?>" value="<?php echo e((string)$key); ?>"
                                               name="extras[<?php echo e($permKey); ?>][]"
                                               <?php echo isset($role_permissions[$permKey][$key]) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="<?php echo e($extraId); ?>"><?php echo e($value); ?></label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="btn btn-link btn-sm rf-select-extras">全选子项</button>
                            </div>
                            <div class="rf-missing-tip"><i class="fa fa-circle-exclamation me-1"></i>已勾选主权限但未勾选任何子项，所有子操作（含查看）将被拒绝</div>
                            <?php else: ?>
                                <span class="text-muted small">拥有全部操作权限</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="rf-section-card">
        <div class="rf-section-head">
            <div class="rf-section-title">
                <span class="rf-section-icon"><i class="fa fa-users"></i></span>
                后台菜单权限
                <span class="text-muted small fw-normal">（<?php echo count($admin_menus); ?> 项）</span>
            </div>
            <label class="d-inline-flex align-items-center gap-2 small text-muted mb-0 user-select-none">
                <input class="form-check-input rf-check-all mb-0" type="checkbox" data-target=".rf-menu-check">
                全选本区菜单
            </label>
        </div>
        <div class="rf-table-wrap">
            <table class="table table-hover mb-0 rf-table">
                <thead>
                    <tr>
                        <th style="width: 48px;" class="text-center">选择</th>
                        <th style="width: 38%;">菜单名称</th>
                        <th>链接地址 / 子权限提示</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($admin_menus)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">暂无菜单数据</td></tr>
                <?php else: ?>
                    <?php foreach ($admin_menus as $item):
                        $menuKey = 'admin_menu_' . (int)$item['id'];
                        $menuHasExtras = !empty($extrasDefinedMap[$menuKey]);
                    ?>
                    <tr class="rf-main-row" data-has-extras="<?php echo $menuHasExtras ? '1' : '0'; ?>"
                        data-extras-name="<?php echo e('extras[' . $menuKey . '][]'); ?>">
                        <td class="text-center">
                            <input name="perms[]" value="<?php echo e($menuKey); ?>"
                                   class="form-check-input rf-main-check rf-menu-check" type="checkbox"
                                   <?php echo isset($role_permissions[$menuKey]) ? 'checked' : ''; ?> aria-label="选择菜单权限">
                        </td>
                        <td>
                            <div style="padding-left: <?php echo (int)$item['level'] * 0.9; ?>rem;">
                                <?php if (!empty($item['icon'])): ?>
                                <i class="<?php echo e($item['icon']); ?> me-1 text-muted"></i>
                                <?php endif; ?>
                                <span class="fw-semibold"><?php echo e($item['title']); ?></span>
                                <small class="text-muted ms-1">ID:<?php echo e($item['id']); ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="text-muted small text-truncate" style="max-width: 320px;"><?php echo e($item['link_to']); ?></div>
                            <?php if ($menuHasExtras): ?>
                            <div class="rf-missing-tip"><i class="fa fa-circle-exclamation me-1"></i>该菜单定义了子权限且尚未勾选任何子项，请到上方「后台功能权限」勾选子权限</div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</form>

<script>
(function ($) {
    var $form = $('#roleForm');

    function syncPeers(value, checked) {
        $form.find('.rf-main-check').filter(function () {
            return this.value === value;
        }).prop('checked', checked);
    }

    function refreshRows() {
        var checkedExtras = {};
        var i;

        $form.find('.rf-main-row').each(function () {
            var $row = $(this);
            var exName = $row.attr('data-extras-name') || '';
            if (!$row.find('.rf-main-check').is(':checked') && exName !== '') {
                $form.find('.rf-extra-check').filter(function () {
                    return this.name === exName;
                }).prop('checked', false);
            }
        });

        $form.find('.rf-extra-check:checked').each(function () {
            checkedExtras[this.name] = true;
        });

        $form.find('.rf-main-row').each(function () {
            var $row = $(this);
            var exName = $row.attr('data-extras-name') || '';
            var missing = $row.attr('data-has-extras') === '1'
                && $row.find('.rf-main-check').is(':checked')
                && !checkedExtras[exName];
            $row.toggleClass('rf-extras-missing', missing);
        });

        $form.find('.rf-check-all').each(function () {
            var target = $(this).attr('data-target');
            var $items = $form.find(target);
            var count = $items.filter(':checked').length;
            this.checked = $items.length > 0 && count === $items.length;
            this.indeterminate = count > 0 && count < $items.length;
        });
    }

    $form.off('change.rfForm click.rfForm')
        .on('change.rfForm', '.rf-main-check', function () {
            var checked = this.checked;
            syncPeers(this.value, checked);
            refreshRows();
        })
        .on('change.rfForm', '.rf-extra-check', function () {
            var $row = $(this).closest('.rf-main-row');
            if (this.checked) {
                var $main = $row.find('.rf-main-check');
                $main.prop('checked', true);
                syncPeers($main.val(), true);
            }
            refreshRows();
        })
        .on('change.rfForm', '.rf-check-all', function () {
            var checked = this.checked;
            var target = $(this).attr('data-target');
            $form.find(target).each(function () {
                this.checked = checked;
                syncPeers(this.value, checked);
            });
            refreshRows();
        })
        .on('click.rfForm', '.rf-select-extras', function () {
            var $row = $(this).closest('.rf-main-row');
            $row.find('.rf-extra-check').prop('checked', true);
            var $main = $row.find('.rf-main-check');
            $main.prop('checked', true);
            syncPeers($main.val(), true);
            refreshRows();
        });

    refreshRows();
})(jQuery);
</script>
