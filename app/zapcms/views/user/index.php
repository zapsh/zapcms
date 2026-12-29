<?php
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = !empty($can_edit);
$canDelete = !empty($can_delete);
$canViewSub = isset($can_view_sub) ? (bool)$can_view_sub : !empty($can_view);
$userRoleMap = $user_role_map ?? [];
$totalUsers = $totalAll ?? count($users);
$hasActions = $canEdit || $canDelete;
$colspan = 6 + ($canDelete ? 1 : 0) + ($hasActions ? 1 : 0);
?>

<div class="um-section-nav mb-3">
    <a class="um-section-pill active" href="<?php echo e(Url::action('User@index')); ?>">
        <i class="fa fa-users me-1"></i>用户管理
    </a>
    <?php if ($canViewSub): ?>
    <a class="um-section-pill" href="<?php echo e(Url::action('User@roles')); ?>">
        <i class="fa fa-user-gear me-1"></i>角色管理
    </a>
    <a class="um-section-pill" href="<?php echo e(Url::action('User@permissions')); ?>">
        <i class="fa fa-shield-halved me-1"></i>权限管理
    </a>
    <?php endif; ?>
</div>

<div class="card um-card mb-4">
    <div class="um-card-head">
        <div class="um-card-heading">
            <span class="um-head-icon"><i class="fa fa-users"></i></span>
            <span class="um-card-title">用户列表</span>
            <span class="um-count-pill"><?php echo e($totalUsers); ?></span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form method="get" action="<?php echo e(Url::action('User@index')); ?>" class="d-flex align-items-center gap-2 flex-wrap um-filter-form">
                <select name="status" class="form-select form-select-sm um-filter-select" aria-label="状态筛选" onchange="this.form.submit()">
                    <option value=""<?php echo ($status ?? '') === '' ? ' selected' : ''; ?>>全部状态</option>
                    <option value="activated"<?php echo ($status ?? '') === 'activated' ? ' selected' : ''; ?>>启用</option>
                    <option value="disabled"<?php echo ($status ?? '') === 'disabled' ? ' selected' : ''; ?>>停用</option>
                </select>
                <div class="input-group input-group-sm um-search-group">
                    <input type="text" name="keyword" class="form-control" value="<?php echo e($keyword ?? ''); ?>" placeholder="搜索用户名">
                    <button type="submit" class="btn um-search-btn" title="搜索"><i class="fa fa-magnifying-glass"></i></button>
                </div>
                <?php if (($keyword ?? '') !== '' || ($status ?? '') !== ''): ?>
                <a href="<?php echo e(Url::action('User@index')); ?>" class="btn btn-sm btn-link text-secondary text-decoration-none px-1" title="清除筛选"><i class="fa fa-rotate-left"></i></a>
                <?php endif; ?>
            </form>
            <?php if ($canDelete): ?>
            <button type="button" id="umBatchDeleteBtn" class="btn btn-sm um-batch-btn rounded-pill px-3" disabled title="请先勾选需要删除的用户">
                <i class="fa fa-trash me-1"></i><span class="batch-label">批量删除</span>
            </button>
            <?php endif; ?>
            <?php if ($canEdit): ?>
            <button type="button" id="umAddBtn" class="btn btn-primary btn-sm rounded-pill px-3" title="添加用户">
                <i class="fa fa-plus me-1"></i>添加用户
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 um-table">
                <thead>
                    <tr>
                        <?php if ($canDelete): ?>
                        <th class="text-center" style="width: 44px;">
                            <input class="form-check-input" type="checkbox" id="userCheckAll" aria-label="全选用户">
                        </th>
                        <?php endif; ?>
                        <th style="width: 68px;">ID</th>
                        <th>用户</th>
                        <th class="d-none d-lg-table-cell">邮箱</th>
                        <th class="d-none d-xl-table-cell">手机</th>
                        <th class="d-none d-md-table-cell">角色</th>
                        <th class="text-center" style="width: 92px;">状态</th>
                        <?php if ($hasActions): ?>
                        <th class="text-end" style="width: 104px;">操作</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="<?php echo (int)$colspan; ?>" class="text-center py-5 um-muted">
                            <i class="fa fa-inbox fs-2 d-block mb-2"></i>暂无用户数据
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user):
                        $uid = (int)$user['id'];
                        $uRoles = $userRoleMap[$uid] ?? [];
                        $fullName = (string)($user['full_name'] ?? '');
                    ?>
                    <tr>
                        <?php if ($canDelete): ?>
                        <td class="text-center">
                            <?php if ($uid !== 1): ?>
                            <input name="admin[<?php echo $uid; ?>][id]"
                                   value="<?php echo $uid; ?>"
                                   class="form-check-input users_list" type="checkbox" aria-label="选择该用户">
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <td><span class="um-id">#<?php echo $uid; ?></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="um-avatar"><?php echo e(mb_substr((string)$user['username'], 0, 1)); ?></span>
                                <div class="min-width-0">
                                    <div class="fw-semibold um-username"><?php echo e($user['username']); ?></div>
                                    <div class="um-fullname"><?php echo ($fullName !== '' && $fullName !== (string)$user['username']) ? e($fullName) : '<span class="um-muted">未填写姓名</span>'; ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-lg-table-cell um-muted small"><?php echo !empty($user['email']) ? e($user['email']) : '-'; ?></td>
                        <td class="d-none d-xl-table-cell um-muted small"><?php echo !empty($user['phone_number']) ? e($user['phone_number']) : '-'; ?></td>
                        <td class="d-none d-md-table-cell">
                            <?php if (empty($uRoles)): ?>
                                <span class="um-muted small">未分配</span>
                            <?php else: ?>
                                <?php foreach ($uRoles as $ur): ?>
                                    <span class="um-role-pill"><?php echo e($ur['name']); ?></span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($user['status'] === 'activated'): ?>
                                <span class="um-status-pill is-on"><span class="um-status-dot"></span>启用</span>
                            <?php else: ?>
                                <span class="um-status-pill is-off"><span class="um-status-dot"></span>停用</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($hasActions): ?>
                        <td class="text-end">
                            <div class="um-row-actions">
                                <?php if ($canEdit): ?>
                                <button type="button" class="um-act-btn um-act-edit um-edit-btn" data-id="<?php echo $uid; ?>" title="编辑用户" aria-label="编辑用户 <?php echo e($user['username']); ?>">
                                    <i class="fa fa-pen-to-square"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($canDelete && $uid !== 1): ?>
                                <button type="button" class="um-act-btn um-act-del um-del-btn" data-id="<?php echo $uid; ?>" title="删除用户" aria-label="删除用户 <?php echo e($user['username']); ?>">
                                    <i class="fa fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="um-card-foot">
            <span class="um-muted small">
                共 <?php echo (int)$totalUsers; ?> 个用户
                <?php if ($canDelete): ?> · 已选 <span id="umSelectedCount">0</span> 项<?php endif; ?>
            </span>
            <div class="um-pagination">
                <?php echo $pageHelper->render(7, 'pagination justify-content-center justify-content-sm-end mb-0', 'page-item', 'page-link'); ?>
            </div>
        </div>
    </div>
</div>

<style>
.app-main > .app-content-header { padding: 1rem 1rem .75rem !important; border-bottom: 0 !important; margin-bottom: 0 !important; background: transparent !important; }
.app-main > .app-content-header h1 { font-weight: 600; font-size: 1.12rem !important; color: var(--bs-emphasis-color); }
.app-main > .app-content-header .page-subtitle { font-size: .8rem; color: var(--bs-secondary-color); }
.app-main > .app-content-header .breadcrumb { font-size: .78rem; margin-bottom: 0; }
.app-main > .app-content-header .breadcrumb a { color: var(--bs-secondary-color); text-decoration: none; }
.app-main > .app-content-header .breadcrumb a:hover { color: #0d6efd; }
.app-main > .app-content-header .breadcrumb-item.active { color: var(--bs-secondary-color); }
#zContent { padding-top: 0 !important; padding-left: 1rem !important; padding-right: 1rem !important; }

.um-section-nav { display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; }
.um-section-pill { display: inline-flex; align-items: center; padding: .36rem .85rem; border-radius: 999px; border: 1px solid transparent; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .82rem; text-decoration: none; transition: all .15s ease; }
.um-section-pill:hover { color: #0d6efd; background: rgba(13,110,253,.06); }
.um-section-pill.active { background: rgba(13,110,253,.1); border-color: rgba(13,110,253,.2); color: #0d6efd; font-weight: 600; }
.um-card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); }
.um-card-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; padding: .9rem 1.15rem; border-bottom: 1px solid var(--bs-border-color); }
.um-card-heading { display: flex; align-items: center; gap: .65rem; }
.um-head-icon { width: 32px; height: 32px; border-radius: .55rem; background: rgba(13,110,253,.1); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .95rem; }
.um-card-title { font-size: .98rem; font-weight: 600; color: var(--bs-emphasis-color); }
.um-count-pill { padding: .12rem .55rem; border-radius: 999px; background: rgba(13,110,253,.1); color: #0d6efd; font-size: .76rem; font-weight: 600; }
.um-table { --bs-table-bg: transparent; color: var(--bs-body-color); }
.um-table > :not(caption) > * > * { padding: .72rem .8rem; border-color: var(--bs-border-color); }
.um-table > tbody > tr:first-child > * { border-top: 0; }
.um-table thead th { background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .8rem; font-weight: 500; border-bottom: 1px solid var(--bs-border-color); }
.um-table.table-hover > tbody > tr:hover > * { background-color: rgba(13,110,253,.03); }
.um-muted { color: var(--bs-secondary-color); }
.um-id { font-family: var(--bs-font-monospace); font-size: .8rem; color: var(--bs-secondary-color); }
.um-avatar { width: 34px; height: 34px; border-radius: .6rem; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; background: rgba(13,110,253,.1); color: #0d6efd; font-size: .88rem; font-weight: 600; }
.um-username { font-size: .88rem; color: var(--bs-emphasis-color); }
.um-fullname { font-size: .76rem; color: var(--bs-secondary-color); }
.um-role-pill { display: inline-block; margin: .12rem .25rem .12rem 0; padding: .18rem .55rem; border-radius: 999px; background: rgba(13,110,253,.08); color: #0d6efd; font-size: .75rem; line-height: 1.35; }
.um-status-pill { display: inline-flex; align-items: center; gap: .38rem; padding: .2rem .62rem; border-radius: 999px; font-size: .75rem; font-weight: 500; }
.um-status-dot { width: 6px; height: 6px; border-radius: 50%; }
.um-status-pill.is-on { background: rgba(25,135,84,.1); color: #198754; }
.um-status-pill.is-on .um-status-dot { background: #198754; }
.um-status-pill.is-off { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.um-status-pill.is-off .um-status-dot { background: var(--bs-secondary-color); }
.um-batch-btn { background: var(--bs-tertiary-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color); font-size: .8rem; font-weight: 500; }
.um-batch-btn:disabled, .um-batch-btn.disabled { background: var(--bs-tertiary-bg) !important; border-color: var(--bs-border-color) !important; color: var(--bs-secondary-color) !important; opacity: .8; }
.um-batch-btn.has-selected { background: rgba(220,53,69,.1); border-color: rgba(220,53,69,.35); color: #dc3545; }
.um-batch-btn.has-selected:hover { background: #dc3545 !important; border-color: #dc3545 !important; color: #fff !important; }
.um-row-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: .2rem; }
.um-act-btn { width: 30px; height: 30px; padding: 0; border-radius: .5rem; border: 0; background: transparent; color: var(--bs-secondary-color); display: inline-flex; align-items: center; justify-content: center; font-size: .84rem; transition: all .15s ease; }
.um-act-edit:hover { color: #0d6efd; background: rgba(13,110,253,.09); }
.um-act-del:hover { color: #dc3545; background: rgba(220,53,69,.09); }
.um-card-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color); }
.um-pagination .pagination .page-item .page-link, .um-pagination .page-item .page-link { border-radius: 999px; border: 0; margin: 0 .15rem; color: var(--bs-body-color); background: transparent; font-size: .82rem; }
.um-pagination .page-item .page-link:hover { background: var(--bs-tertiary-bg); color: #0d6efd; }
.um-pagination .page-item.active .page-link { background: #0d6efd; color: #fff; }
.um-pagination .page-item.disabled .page-link { color: var(--bs-secondary-color); opacity: .6; background: transparent; }
[data-bs-theme="dark"] .um-role-pill, [data-bs-theme="dark"] .um-section-pill.active, [data-bs-theme="dark"] .um-count-pill { color: #6ea8fe; }

#addOrEditUser .modal-content { border-radius: 1rem; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); overflow: hidden; box-shadow: 0 1rem 3rem rgba(15,23,42,.16); }
#addOrEditUser .modal-header { border-bottom: 1px solid var(--bs-border-color) !important; background: transparent; }
#addOrEditUser .modal-title { font-weight: 600; font-size: 1.05rem; color: var(--bs-emphasis-color); }
#addOrEditUser .modal-footer { border-top: 1px solid var(--bs-border-color); padding: .8rem 1.5rem; }
#addOrEditUser .modal-footer .btn { border-radius: 999px; padding: .42rem 1.1rem; font-weight: 500; }
.um-filter-select { width: auto; min-width: 104px; border-radius: 999px; border-color: var(--bs-border-color); background-color: var(--bs-body-bg); color: var(--bs-body-color); font-size: .8rem; }
.um-search-group { width: 196px; }
.um-search-group .form-control { border-radius: 999px 0 0 999px; border-color: var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); font-size: .8rem; }
.um-search-btn { border-radius: 0 999px 999px 0 !important; background: rgba(13,110,253,.09); color: #0d6efd; border-color: var(--bs-border-color); padding: 0 .75rem; }
.um-search-btn:hover { background: rgba(13,110,253,.16); color: #0d6efd; }
@media (max-width: 767.98px) { .um-search-group { width: 165px; } }
</style>

<script>
(function () {
    var formUrl = <?php echo json_encode(Url::action('User@form')); ?>;
    var saveUrl = <?php echo json_encode(Url::action('User@saveUser')); ?>;
    var removeUrl = <?php echo json_encode(Url::action('User@remove')); ?>;

    function toast(msg, bg) {
        ZapToast.alert(msg || '操作失败', {bgColor: bg, position: Toast_Pos_Center});
    }

    function syncSelection() {
        var $items = $('.users_list');
        var count = $items.filter(':checked').length;
        var $all = $('#userCheckAll');
        $all.prop('checked', $items.length > 0 && count === $items.length);
        $all.prop('indeterminate', count > 0 && count < $items.length);
        $('#umBatchDeleteBtn').prop('disabled', count === 0)
            .toggleClass('has-selected', count > 0)
            .attr('title', count > 0 ? '删除选中的 ' + count + ' 个用户' : '请先勾选需要删除的用户');
        $('#umBatchDeleteBtn .batch-label').text(count > 0 ? '删除所选 (' + count + ')' : '批量删除');
        $('#umSelectedCount').text(count);
    }

    function confirmRemove(data) {
        Swal.fire({
            title: '确定删除选中的用户？',
            text: '将同时清除其角色关联与权限缓存，且不可恢复！',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '确定删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            reverseButtons: true
        }).then(function (r) {
            if (!r.isConfirmed) { return; }
            $.ajax({
                url: removeUrl,
                method: 'post',
                data: data,
                dataType: 'json'
            }).done(function (res) {
                if (res && res.code === 0) {
                    toast(res.msg || '删除成功', bgSuccess);
                    setTimeout(function () { Zap.reload(); }, 400);
                } else {
                    toast((res && res.msg) ? res.msg : '删除失败', bgDanger);
                }
            }).fail(function (xhr) {
                toast((xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : '网络异常，删除失败', bgDanger);
            });
        });
    }

    function openUserModal(id) {
        id = parseInt(id, 10) || 0;
        var m = ZapModal.create({
            id: 'addOrEditUser',
            title: (id ? '修改' : '添加') + '系统管理员',
            content: ZapModal.loadding('text-primary'),
            header_class: 'border-bottom-0 pt-4 pb-0 px-4',
            body_class: 'px-4 pt-2 pb-3',
            dialog_class: 'modal-dialog-centered modal-dialog-scrollable modal-lg',
            backdrop: false,
            url: formUrl + '?id=' + encodeURIComponent(id),
            buttons: [
                {close: true, title: '关闭', class: 'btn-outline-secondary rounded-pill'},
                {title: '保存', class: 'btn-primary rounded-pill'}
            ],
            btn2: function () {
                var $btn = $('#addOrEditUser .modal-footer button[data-index="2"]');
                if ($btn.prop('disabled')) { return; }
                var $form = $('#addOrEditUser form#userForm');
                var username = $.trim($form.find('[name="data[username]"]').val() || '');
                var pwd = $form.find('[name="data[password]"]').val() || '';
                if (username === '') {
                    toast('请输入用户名', bgWarning);
                    return;
                }
                if (username.length < 3 || username.length > 20) {
                    toast('用户名长度须在 3~20 位之间', bgWarning);
                    return;
                }
                if (pwd !== '' && pwd.length < 6) {
                    toast('密码至少需要 6 个字符', bgWarning);
                    return;
                }
                $btn.prop('disabled', true);
                $.ajax({
                    url: saveUrl,
                    method: 'post',
                    data: $form.serialize(),
                    dataType: 'json'
                }).done(function (res) {
                    if (res && res.code === 0) {
                        m.hide();
                        toast(res.msg || '保存成功', bgSuccess);
                        setTimeout(function () { Zap.reload(); }, 500);
                    } else {
                        toast((res && res.msg) ? res.msg : '保存失败', bgDanger);
                    }
                }).fail(function (xhr) {
                    toast((xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : '网络异常，保存失败', bgDanger);
                }).always(function () {
                    $btn.prop('disabled', false);
                });
            }
        }, true);
        m.show();
    }

    $(document).off('change.umUserIndex click.umUserIndex')
        .on('change.umUserIndex', '#userCheckAll', function () {
            $('.users_list').prop('checked', this.checked);
            syncSelection();
        })
        .on('change.umUserIndex', '.users_list', function () {
            syncSelection();
        })
        .on('click.umUserIndex', '#umAddBtn', function () {
            openUserModal(0);
        })
        .on('click.umUserIndex', '.um-edit-btn', function () {
            openUserModal($(this).data('id'));
        })
        .on('click.umUserIndex', '#umBatchDeleteBtn', function () {
            var data = $('.users_list:checked').serialize();
            if (!data) {
                toast('请选择需要删除的用户', bgWarning);
                return;
            }
            confirmRemove(data);
        })
        .on('click.umUserIndex', '.um-del-btn', function () {
            var id = parseInt($(this).data('id'), 10) || 0;
            if (id > 0) {
                var payload = {};
                payload['admin[' + id + '][id]'] = id;
                confirmRemove(payload);
            }
        });
})();
</script>
