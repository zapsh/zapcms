<?php
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = !empty($can_edit);
$canDelete = !empty($can_delete);
$canViewSub = isset($can_view_sub) ? (bool)$can_view_sub : !empty($can_view);
$roleCount = $total ?? count($data ?? []);
$hasActions = $canEdit || $canDelete;
$colspan = 4 + ($canDelete ? 1 : 0) + ($hasActions ? 1 : 0);
?>

<div class="rm-section-nav mb-3">
    <a class="rm-section-pill" href="<?php echo e(Url::action('User@index')); ?>">
        <i class="fa fa-users me-1"></i>用户管理
    </a>
    <?php if ($canViewSub): ?>
    <a class="rm-section-pill active" href="<?php echo e(Url::action('User@roles')); ?>">
        <i class="fa fa-user-gear me-1"></i>角色管理
    </a>
    <a class="rm-section-pill" href="<?php echo e(Url::action('User@permissions')); ?>">
        <i class="fa fa-shield-halved me-1"></i>权限管理
    </a>
    <?php endif; ?>
</div>

<div class="card rm-card mb-4">
    <div class="rm-card-head">
        <div class="rm-card-heading">
            <span class="rm-head-icon"><i class="fa fa-user-gear"></i></span>
            <span class="rm-card-title">角色列表</span>
            <span class="rm-count-pill"><?php echo e($roleCount); ?></span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($canDelete): ?>
            <button type="button" id="roleBatchDeleteBtn" class="btn btn-sm rm-batch-btn rounded-pill px-3" disabled title="请先勾选需要删除的角色">
                <i class="fa fa-trash me-1"></i><span class="batch-label">批量删除</span>
            </button>
            <?php endif; ?>
            <?php if ($canEdit): ?>
            <button type="button" id="roleAddBtn" class="btn btn-primary btn-sm rounded-pill px-3" title="添加角色">
                <i class="fa fa-plus me-1"></i>添加角色
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 rm-table">
                <thead>
                    <tr>
                        <?php if ($canDelete): ?>
                        <th class="text-center" style="width: 44px;">
                            <input class="form-check-input" type="checkbox" id="roleCheckAll" aria-label="全选角色">
                        </th>
                        <?php endif; ?>
                        <th>角色名称</th>
                        <th class="d-none d-md-table-cell">描述</th>
                        <th class="text-center" style="width: 96px;">状态</th>
                        <th class="d-none d-lg-table-cell">修改时间</th>
                        <?php if ($hasActions): ?>
                        <th class="text-end" style="width: 88px;">操作</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($data)): ?>
                    <tr>
                        <td colspan="<?php echo (int)$colspan; ?>" class="text-center py-5 text-muted">
                            <i class="fa fa-inbox fs-2 d-block mb-2"></i>暂无角色数据
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($data as $item):
                        $rid = (int)$item['role_id'];
                        $isOn = (int)($item['status'] ?? 0) === 1;
                    ?>
                    <tr>
                        <?php if ($canDelete): ?>
                        <td class="text-center">
                            <?php if ($rid !== 1): ?>
                            <input name="data[<?php echo $rid; ?>][role_id]"
                                   value="<?php echo $rid; ?>"
                                   class="form-check-input roles_list" type="checkbox" aria-label="选择该角色">
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <td>
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="fw-semibold rm-name"><?php echo e($item['name']); ?></span>
                                <span class="rm-id-pill">ID:<?php echo $rid; ?></span>
                                <?php if ($rid === 1): ?>
                                <span class="rm-builtin-pill">系统内置</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell text-muted small"><?php echo !empty($item['description']) ? e($item['description']) : '-'; ?></td>
                        <td class="text-center">
                            <?php if ($isOn): ?>
                                <span class="rm-status-pill is-on"><span class="rm-status-dot"></span>启用</span>
                            <?php else: ?>
                                <span class="rm-status-pill is-off"><span class="rm-status-dot"></span>停用</span>
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-lg-table-cell text-muted small"><?php echo !empty($item['updated_at']) ? e(date('Y-m-d H:i', (int)$item['updated_at'])) : '-'; ?></td>
                        <?php if ($hasActions): ?>
                        <td class="text-end">
                            <?php if ($canEdit): ?>
                            <button type="button" class="rm-act-btn role-edit-btn" data-id="<?php echo $rid; ?>" title="编辑角色与权限" aria-label="编辑角色 <?php echo e($item['name']); ?>">
                                <i class="fa fa-pen-to-square"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="rm-card-foot">
            <span class="text-muted small">
                共 <?php echo e($roleCount); ?> 个角色
                <?php if ($canDelete): ?> · 已选 <span id="roleSelectedCount">0</span> 项<?php endif; ?>
            </span>
            <div class="rm-pagination">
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

.rm-section-nav { display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; }
.rm-section-pill { display: inline-flex; align-items: center; padding: .36rem .85rem; border-radius: 999px; border: 1px solid transparent; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .82rem; text-decoration: none; transition: all .15s ease; }
.rm-section-pill:hover { color: #0d6efd; background: rgba(13,110,253,.06); }
.rm-section-pill.active { background: rgba(13,110,253,.1); border-color: rgba(13,110,253,.2); color: #0d6efd; font-weight: 600; }
.rm-card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); }
.rm-card-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; padding: .9rem 1.15rem; border-bottom: 1px solid var(--bs-border-color); }
.rm-card-heading { display: flex; align-items: center; gap: .65rem; }
.rm-head-icon { width: 32px; height: 32px; border-radius: .55rem; background: rgba(13,110,253,.1); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .95rem; }
.rm-card-title { font-size: .98rem; font-weight: 600; color: var(--bs-emphasis-color); }
.rm-count-pill { padding: .12rem .55rem; border-radius: 999px; background: rgba(13,110,253,.1); color: #0d6efd; font-size: .76rem; font-weight: 600; }
.rm-table { --bs-table-bg: transparent; color: var(--bs-body-color); }
.rm-table > :not(caption) > * > * { padding: .72rem .8rem; border-color: var(--bs-border-color); }
.rm-table > tbody > tr:first-child > * { border-top: 0; }
.rm-table thead th { background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .8rem; font-weight: 500; border-bottom: 1px solid var(--bs-border-color); }
.rm-table.table-hover > tbody > tr:hover > * { background-color: rgba(13,110,253,.03); }
.rm-name { color: var(--bs-emphasis-color); font-size: .88rem; }
.rm-id-pill { font-family: var(--bs-font-monospace); font-size: .73rem; color: var(--bs-secondary-color); background: var(--bs-tertiary-bg); padding: .12rem .45rem; border-radius: 999px; }
.rm-builtin-pill { font-size: .72rem; color: #0d6efd; background: rgba(13,110,253,.08); padding: .14rem .52rem; border-radius: 999px; }
.rm-status-pill { display: inline-flex; align-items: center; gap: .38rem; padding: .2rem .62rem; border-radius: 999px; font-size: .75rem; font-weight: 500; }
.rm-status-dot { width: 6px; height: 6px; border-radius: 50%; }
.rm-status-pill.is-on { background: rgba(25,135,84,.1); color: #198754; }
.rm-status-pill.is-on .rm-status-dot { background: #198754; }
.rm-status-pill.is-off { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.rm-status-pill.is-off .rm-status-dot { background: var(--bs-secondary-color); }
.rm-batch-btn { background: var(--bs-tertiary-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color); font-size: .8rem; font-weight: 500; }
.rm-batch-btn:disabled, .rm-batch-btn.disabled { background: var(--bs-tertiary-bg) !important; border-color: var(--bs-border-color) !important; color: var(--bs-secondary-color) !important; opacity: .8; }
.rm-batch-btn.has-selected { background: rgba(220,53,69,.1); border-color: rgba(220,53,69,.35); color: #dc3545; }
.rm-batch-btn.has-selected:hover { background: #dc3545 !important; border-color: #dc3545 !important; color: #fff !important; }
.rm-act-btn { width: 30px; height: 30px; padding: 0; border-radius: .5rem; border: 0; background: transparent; color: var(--bs-secondary-color); display: inline-flex; align-items: center; justify-content: center; font-size: .84rem; transition: all .15s ease; }
.rm-act-btn:hover { color: #0d6efd; background: rgba(13,110,253,.09); }
.rm-card-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color); }
.rm-pagination .page-item .page-link { border-radius: 999px; border: 0; margin: 0 .15rem; color: var(--bs-body-color); background: transparent; font-size: .82rem; }
.rm-pagination .page-item .page-link:hover { background: var(--bs-tertiary-bg); color: #0d6efd; }
.rm-pagination .page-item.active .page-link { background: #0d6efd; color: #fff; }
.rm-pagination .page-item.disabled .page-link { color: var(--bs-secondary-color); opacity: .6; background: transparent; }
[data-bs-theme="dark"] .rm-section-pill.active, [data-bs-theme="dark"] .rm-builtin-pill, [data-bs-theme="dark"] .rm-count-pill { color: #6ea8fe; }

#addRole .modal-content { border-radius: 1rem; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); overflow: hidden; box-shadow: 0 1rem 3rem rgba(15,23,42,.16); }
#addRole .modal-header { border-bottom: 1px solid var(--bs-border-color) !important; background: transparent; }
#addRole .modal-title { font-weight: 600; font-size: 1.05rem; color: var(--bs-emphasis-color); }
#addRole .modal-footer { border-top: 1px solid var(--bs-border-color); padding: .8rem 1.5rem; }
#addRole .modal-footer .btn { border-radius: 999px; padding: .42rem 1.1rem; font-weight: 500; }
</style>

<script>
(function () {
    var formRoleUrl = <?php echo json_encode(Url::action('User@formRole')); ?>;
    var saveRoleUrl = <?php echo json_encode(Url::action('User@saveRole')); ?>;
    var removeRoleUrl = <?php echo json_encode(Url::action('User@removeRole')); ?>;

    function toast(msg, bg) {
        ZapToast.alert(msg || '操作失败', {bgColor: bg, position: Toast_Pos_Center});
    }

    function syncSelection() {
        var $items = $('.roles_list');
        var count = $items.filter(':checked').length;
        var $all = $('#roleCheckAll');
        $all.prop('checked', $items.length > 0 && count === $items.length);
        $all.prop('indeterminate', count > 0 && count < $items.length);
        $('#roleBatchDeleteBtn').prop('disabled', count === 0)
            .toggleClass('has-selected', count > 0)
            .attr('title', count > 0 ? '删除选中的 ' + count + ' 个角色' : '请先勾选需要删除的角色');
        $('#roleBatchDeleteBtn .batch-label').text(count > 0 ? '删除所选 (' + count + ')' : '批量删除');
        $('#roleSelectedCount').text(count);
    }

    function openRoleModal(id) {
        id = parseInt(id, 10) || 0;
        var m = ZapModal.create({
            id: 'addRole',
            title: (id ? '修改' : '添加') + '角色',
            content: ZapModal.loadding('text-primary'),
            header_class: 'border-bottom-0 pt-4 pb-0 px-4',
            body_class: 'px-4 pt-2 pb-3',
            dialog_class: 'modal-dialog-centered modal-dialog-scrollable modal-xl',
            backdrop: false,
            url: formRoleUrl + '?id=' + encodeURIComponent(id),
            buttons: [
                {close: true, title: '关闭', class: 'btn-outline-secondary rounded-pill'},
                {title: '保存', class: 'btn-primary rounded-pill'}
            ],
            btn2: function () {
                var $btn = $('#addRole .modal-footer button[data-index="2"]');
                if ($btn.prop('disabled')) { return; }
                var $form = $('#addRole form');
                var name = $.trim($form.find('[name="data[name]"]').val() || '');
                if (name === '') {
                    toast('请输入角色名称', bgWarning);
                    return;
                }
                $btn.prop('disabled', true);
                $.ajax({
                    url: saveRoleUrl,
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

    $(document).off('change.rmRolePage click.rmRolePage')
        .on('change.rmRolePage', '#roleCheckAll', function () {
            $('.roles_list').prop('checked', this.checked);
            syncSelection();
        })
        .on('change.rmRolePage', '.roles_list', function () {
            syncSelection();
        })
        .on('click.rmRolePage', '#roleAddBtn', function () {
            openRoleModal(0);
        })
        .on('click.rmRolePage', '.role-edit-btn', function () {
            openRoleModal($(this).data('id'));
        })
        .on('click.rmRolePage', '#roleBatchDeleteBtn', function () {
            var data = $('.roles_list:checked').serialize();
            if (!data) {
                toast('请选择需要删除的角色', bgWarning);
                return;
            }
            Swal.fire({
                title: '确定删除选中的角色？',
                text: '将同时清除该角色的权限配置与用户关联，且不可恢复！',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '确定删除',
                cancelButtonText: '取消',
                confirmButtonColor: '#dc3545',
                reverseButtons: true
            }).then(function (r) {
                if (!r.isConfirmed) { return; }
                $.ajax({
                    url: removeRoleUrl,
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
        });
})();
</script>
