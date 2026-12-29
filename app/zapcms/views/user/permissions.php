<?php
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = !empty($can_edit);
$canDelete = !empty($can_delete);
$canViewSub = isset($can_view_sub) ? (bool)$can_view_sub : !empty($can_view);
$permCount = count($data ?? []);
$hasActions = $canEdit || $canDelete;
$colspan = 5 + ($canDelete ? 1 : 0) + ($hasActions ? 1 : 0);
?>

<div class="pm-section-nav mb-3">
    <a class="pm-section-pill" href="<?php echo e(Url::action('User@index')); ?>">
        <i class="fa fa-users me-1"></i>用户管理
    </a>
    <?php if ($canViewSub): ?>
    <a class="pm-section-pill" href="<?php echo e(Url::action('User@roles')); ?>">
        <i class="fa fa-user-gear me-1"></i>角色管理
    </a>
    <a class="pm-section-pill active" href="<?php echo e(Url::action('User@permissions')); ?>">
        <i class="fa fa-shield-halved me-1"></i>权限管理
    </a>
    <?php endif; ?>
</div>

<div class="card pm-card mb-4">
    <div class="pm-card-head">
        <div class="pm-card-heading">
            <span class="pm-head-icon"><i class="fa fa-shield-halved"></i></span>
            <span class="pm-card-title">权限列表</span>
            <span class="pm-count-pill"><?php echo e($permCount); ?></span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($canDelete): ?>
            <button type="button" id="permBatchDeleteBtn" class="btn btn-sm pm-batch-btn rounded-pill px-3" disabled title="请先勾选需要删除的权限">
                <i class="fa fa-trash me-1"></i><span class="batch-label">批量删除</span>
            </button>
            <?php endif; ?>
            <?php if ($canEdit): ?>
            <button type="button" id="permAddBtn" class="btn btn-primary btn-sm rounded-pill px-3" data-pid="0" title="添加顶级权限">
                <i class="fa fa-plus me-1"></i>添加顶级权限
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 pm-table">
                <thead>
                    <tr>
                        <?php if ($canDelete): ?>
                        <th class="text-center" style="width: 44px;">
                            <input class="form-check-input" type="checkbox" id="permCheckAll" aria-label="全选权限">
                        </th>
                        <?php endif; ?>
                        <th style="width: 76px;">ID</th>
                        <th>权限名称</th>
                        <th class="d-none d-md-table-cell">权限标识</th>
                        <th class="d-none d-sm-table-cell">子权限</th>
                        <th class="d-none d-lg-table-cell">描述</th>
                        <?php if ($hasActions): ?>
                        <th class="text-end" style="width: 124px;">操作</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($data)): ?>
                    <tr>
                        <td colspan="<?php echo (int)$colspan; ?>" class="text-center py-5 text-muted">
                            <i class="fa fa-inbox fs-2 d-block mb-2"></i>暂无权限数据
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($data as $item):
                        $level = max(0, (int)$item['level']);
                        $extrasList = [];
                        if (!empty($item['extras'])) {
                            $decoded = json_decode($item['extras'], true);
                            if (is_array($decoded)) { $extrasList = $decoded; }
                        }
                        $extraKeys = array_map('strval', array_keys($extrasList));
                        $extraTitles = [];
                        foreach ($extrasList as $xKey => $xLabel) {
                            $extraTitles[] = $xKey . ': ' . $xLabel;
                        }
                        $extraTip = implode(' / ', $extraTitles);
                    ?>
                    <tr>
                        <?php if ($canDelete): ?>
                        <td class="text-center">
                            <input name="data[<?php echo (int)$item['perm_id']; ?>][perm_id]"
                                   value="<?php echo (int)$item['perm_id']; ?>"
                                   class="form-check-input perm-check" type="checkbox" aria-label="选择权限">
                        </td>
                        <?php endif; ?>
                        <td><span class="pm-id">#<?php echo (int)$item['perm_id']; ?></span></td>
                        <td>
                            <div class="d-flex align-items-center" style="padding-left:<?php echo $level * 22; ?>px;">
                                <?php if ($level > 0): ?>
                                    <span class="pm-tree-guide" aria-hidden="true"></span>
                                <?php endif; ?>
                                <span class="fw-semibold pm-title"><?php echo e($item['title']); ?></span>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell">
                            <?php if (!empty($item['perm_key'])): ?>
                                <code class="pm-key-code"><?php echo e($item['perm_key']); ?></code>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-sm-table-cell">
                            <?php if ($extrasList === []): ?>
                                <span class="text-muted small">全部操作</span>
                            <?php else: ?>
                                <div class="d-flex align-items-center flex-wrap gap-1" title="<?php echo e($extraTip); ?>">
                                    <?php foreach (array_slice($extraKeys, 0, 3) as $eKey): ?>
                                        <span class="pm-extra-pill"><?php echo e($eKey); ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($extraKeys) > 3): ?>
                                        <span class="pm-extra-more">+<?php echo count($extraKeys) - 3; ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-lg-table-cell text-muted small"><?php echo !empty($item['description']) ? e($item['description']) : '-'; ?></td>
                        <?php if ($hasActions): ?>
                        <td class="text-end">
                            <div class="pm-row-actions">
                                <?php if ($canEdit): ?>
                                <button type="button" class="pm-act-btn pm-act-edit perm-edit-btn"
                                        data-id="<?php echo (int)$item['perm_id']; ?>" data-pid="<?php echo (int)$item['pid']; ?>" title="编辑权限" aria-label="编辑权限 <?php echo e($item['title']); ?>">
                                    <i class="fa fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="pm-act-btn pm-act-child perm-add-child-btn"
                                        data-pid="<?php echo (int)$item['perm_id']; ?>" title="添加子权限" aria-label="为 <?php echo e($item['title']); ?> 添加子权限">
                                    <i class="fa fa-plus"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                <button type="button" class="pm-act-btn pm-act-del perm-del-btn"
                                        data-id="<?php echo (int)$item['perm_id']; ?>" title="删除权限" aria-label="删除权限 <?php echo e($item['title']); ?>">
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
        <div class="pm-card-foot">
            <span class="text-muted small">
                共 <?php echo (int)$permCount; ?> 项权限
                <?php if ($canDelete): ?> · 已选 <span id="permSelectedCount">0</span> 项<?php endif; ?>
            </span>
            <div class="pm-pagination">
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

.pm-section-nav { display: flex; align-items: center; gap: .45rem; flex-wrap: wrap; }
.pm-section-pill { display: inline-flex; align-items: center; padding: .36rem .85rem; border-radius: 999px; border: 1px solid transparent; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .82rem; text-decoration: none; transition: all .15s ease; }
.pm-section-pill:hover { color: #0d6efd; background: rgba(13,110,253,.06); }
.pm-section-pill.active { background: rgba(13,110,253,.1); border-color: rgba(13,110,253,.2); color: #0d6efd; font-weight: 600; }
.pm-card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15,23,42,.035); background: var(--bs-body-bg); }
.pm-card-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; padding: .9rem 1.15rem; border-bottom: 1px solid var(--bs-border-color); }
.pm-card-heading { display: flex; align-items: center; gap: .65rem; }
.pm-head-icon { width: 32px; height: 32px; border-radius: .55rem; background: rgba(13,110,253,.1); color: #0d6efd; display: inline-flex; align-items: center; justify-content: center; font-size: .95rem; }
.pm-card-title { font-size: .98rem; font-weight: 600; color: var(--bs-emphasis-color); }
.pm-count-pill { padding: .12rem .55rem; border-radius: 999px; background: rgba(13,110,253,.1); color: #0d6efd; font-size: .76rem; font-weight: 600; }
.pm-table { --bs-table-bg: transparent; color: var(--bs-body-color); }
.pm-table > :not(caption) > * > * { padding: .68rem .8rem; border-color: var(--bs-border-color); }
.pm-table > tbody > tr:first-child > * { border-top: 0; }
.pm-table thead th { background-color: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .8rem; font-weight: 500; border-bottom: 1px solid var(--bs-border-color); }
.pm-table.table-hover > tbody > tr:hover > * { background-color: rgba(13,110,253,.03); }
.pm-id { font-family: var(--bs-font-monospace); font-size: .8rem; color: var(--bs-secondary-color); }
.pm-title { font-size: .86rem; color: var(--bs-emphasis-color); }
.pm-tree-guide { display: inline-block; width: 12px; height: 14px; margin-right: .45rem; border-left: 1px solid var(--bs-border-color); border-bottom: 1px solid var(--bs-border-color); border-bottom-left-radius: .35rem; flex-shrink: 0; }
.pm-key-code { display: inline-block; padding: .2rem .52rem; border-radius: .4rem; background: var(--bs-tertiary-bg); color: var(--bs-body-color); border: 1px solid var(--bs-border-color); font-size: .75rem; font-family: var(--bs-font-monospace); }
.pm-extra-pill { display: inline-block; padding: .14rem .48rem; border-radius: 999px; background: rgba(13,110,253,.08); color: #0d6efd; font-size: .72rem; font-family: var(--bs-font-monospace); }
.pm-extra-more { font-size: .72rem; color: var(--bs-secondary-color); background: var(--bs-tertiary-bg); border-radius: 999px; padding: .14rem .42rem; }
.pm-batch-btn { background: var(--bs-tertiary-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color); font-size: .8rem; font-weight: 500; }
.pm-batch-btn:disabled, .pm-batch-btn.disabled { background: var(--bs-tertiary-bg) !important; border-color: var(--bs-border-color) !important; color: var(--bs-secondary-color) !important; opacity: .8; }
.pm-batch-btn.has-selected { background: rgba(220,53,69,.1); border-color: rgba(220,53,69,.35); color: #dc3545; }
.pm-batch-btn.has-selected:hover { background: #dc3545 !important; border-color: #dc3545 !important; color: #fff !important; }
.pm-row-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: .15rem; }
.pm-act-btn { width: 30px; height: 30px; padding: 0; border-radius: .5rem; border: 0; background: transparent; color: var(--bs-secondary-color); display: inline-flex; align-items: center; justify-content: center; font-size: .82rem; transition: all .15s ease; }
.pm-act-edit:hover, .pm-act-child:hover { color: #0d6efd; background: rgba(13,110,253,.09); }
.pm-act-del:hover { color: #dc3545; background: rgba(220,53,69,.09); }
.pm-card-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; padding: .7rem 1.15rem; border-top: 1px solid var(--bs-border-color); }
.pm-pagination .page-item .page-link { border-radius: 999px; border: 0; margin: 0 .15rem; color: var(--bs-body-color); background: transparent; font-size: .82rem; }
.pm-pagination .page-item .page-link:hover { background: var(--bs-tertiary-bg); color: #0d6efd; }
.pm-pagination .page-item.active .page-link { background: #0d6efd; color: #fff; }
.pm-pagination .page-item.disabled .page-link { color: var(--bs-secondary-color); opacity: .6; background: transparent; }
[data-bs-theme="dark"] .pm-extra-pill, [data-bs-theme="dark"] .pm-section-pill.active, [data-bs-theme="dark"] .pm-count-pill { color: #6ea8fe; }

#addPermission .modal-content { border-radius: 1rem; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); overflow: hidden; box-shadow: 0 1rem 3rem rgba(15,23,42,.16); }
#addPermission .modal-header { border-bottom: 1px solid var(--bs-border-color) !important; background: transparent; }
#addPermission .modal-title { font-weight: 600; font-size: 1.05rem; color: var(--bs-emphasis-color); }
#addPermission .modal-footer { border-top: 1px solid var(--bs-border-color); padding: .8rem 1.5rem; }
#addPermission .modal-footer .btn { border-radius: 999px; padding: .42rem 1.1rem; font-weight: 500; }
</style>

<script>
(function () {
    var formPermissionUrl = <?php echo json_encode(Url::action('User@formPermission')); ?>;
    var savePermissionUrl = <?php echo json_encode(Url::action('User@savePermission')); ?>;
    var removePermissionUrl = <?php echo json_encode(Url::action('User@removePermission')); ?>;

    function toast(msg, bg) {
        ZapToast.alert(msg || '操作失败', {bgColor: bg, position: Toast_Pos_Center});
    }

    function syncSelection() {
        var $items = $('.perm-check');
        var count = $items.filter(':checked').length;
        var $all = $('#permCheckAll');
        $all.prop('checked', $items.length > 0 && count === $items.length);
        $all.prop('indeterminate', count > 0 && count < $items.length);
        $('#permBatchDeleteBtn').prop('disabled', count === 0)
            .toggleClass('has-selected', count > 0)
            .attr('title', count > 0 ? '删除选中的 ' + count + ' 项权限' : '请先勾选需要删除的权限');
        $('#permBatchDeleteBtn .batch-label').text(count > 0 ? '删除所选 (' + count + ')' : '批量删除');
        $('#permSelectedCount').text(count);
    }

    function confirmRemove(data) {
        Swal.fire({
            title: '确定删除选中的权限？',
            text: '子权限将被级联删除，同时清除各角色对该权限的授权，且不可恢复！',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '确定删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            reverseButtons: true
        }).then(function (r) {
            if (!r.isConfirmed) { return; }
            $.ajax({
                url: removePermissionUrl,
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

    function openPermissionModal(id, pid) {
        id = parseInt(id, 10) || 0;
        pid = parseInt(pid, 10) || 0;
        var m = ZapModal.create({
            id: 'addPermission',
            title: (id ? '修改' : '添加') + '权限',
            content: ZapModal.loadding('text-primary'),
            header_class: 'border-bottom-0 pt-4 pb-0 px-4',
            body_class: 'px-4 pt-2 pb-3',
            dialog_class: 'modal-dialog-centered modal-dialog-scrollable modal-lg',
            backdrop: false,
            url: formPermissionUrl + '?id=' + encodeURIComponent(id) + '&pid=' + encodeURIComponent(pid),
            buttons: [
                {close: true, title: '关闭', class: 'btn-outline-secondary rounded-pill'},
                {title: '保存', class: 'btn-primary rounded-pill'}
            ],
            btn2: function () {
                var $btn = $('#addPermission .modal-footer button[data-index="2"]');
                if ($btn.prop('disabled')) { return; }
                var $form = $('#addPermission form');
                var title = $.trim($form.find('[name="data[title]"]').val() || '');
                if (title === '') {
                    toast('请输入权限名称', bgWarning);
                    return;
                }
                $btn.prop('disabled', true);
                $.ajax({
                    url: savePermissionUrl,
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

    $(document).off('change.pmPermPage click.pmPermPage')
        .on('change.pmPermPage', '#permCheckAll', function () {
            $('.perm-check').prop('checked', this.checked);
            syncSelection();
        })
        .on('change.pmPermPage', '.perm-check', function () {
            syncSelection();
        })
        .on('click.pmPermPage', '#permAddBtn', function () {
            openPermissionModal(0, $(this).data('pid'));
        })
        .on('click.pmPermPage', '.perm-edit-btn', function () {
            openPermissionModal($(this).data('id'), $(this).data('pid'));
        })
        .on('click.pmPermPage', '.perm-add-child-btn', function () {
            openPermissionModal(0, $(this).data('pid'));
        })
        .on('click.pmPermPage', '#permBatchDeleteBtn', function () {
            var data = $('.perm-check:checked').serialize();
            if (!data) {
                toast('请选择需要删除的权限', bgWarning);
                return;
            }
            confirmRemove(data);
        })
        .on('click.pmPermPage', '.perm-del-btn', function () {
            var id = parseInt($(this).data('id'), 10) || 0;
            if (id > 0) {
                var payload = {};
                payload['data[0][perm_id]'] = id;
                confirmRemove(payload);
            }
        });
})();
</script>
