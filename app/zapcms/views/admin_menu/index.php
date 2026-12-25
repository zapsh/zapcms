<?php
use zap\facades\Url;
use zapcms\services\AdminMenu;

IS_AJAX !== true && $this->layout('layouts/common');

$isSuperAdmin = (bool)($is_super_admin ?? false);
$menuRows = [];
$menu->forEachAll(function ($row) use (&$menuRows) {
    $menuRows[] = $row;
});
$visibleCols = $isSuperAdmin ? 5 : 3;
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<style>
.app-main > .app-content-header { padding: 1rem 1rem .75rem !important; border-bottom: 0 !important; margin-bottom: 0 !important; background: transparent !important; }
.app-main > .app-content-header h1 { font-weight: 600; font-size: 1.12rem !important; color: var(--bs-emphasis-color); }
.app-main > .app-content-header .page-subtitle { font-size: .8rem; color: var(--bs-secondary-color); }
.app-main > .app-content-header .breadcrumb { font-size: .78rem; margin-bottom: 0; }
.app-main > .app-content-header .breadcrumb a { color: var(--bs-secondary-color); text-decoration: none; }
.app-main > .app-content-header .breadcrumb a:hover { color: #0d6efd; }
.app-main > .app-content-header .breadcrumb-item.active { color: var(--bs-secondary-color); }
#zContent { padding-top: 0 !important; padding-left: 1rem !important; padding-right: 1rem !important; }

.am-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15,23,42,.035);
    background: var(--bs-body-bg);
    overflow: hidden;
}
.am-card-head {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: .65rem;
    padding: .9rem 1.15rem;
    border-bottom: 1px solid var(--bs-border-color);
}
.am-card-title { font-size: .95rem; font-weight: 600; margin: 0; color: var(--bs-emphasis-color); }
.am-icon-box {
    width: 32px;
    height: 32px;
    flex: 0 0 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(13,110,253,.1);
    color: #0d6efd;
    border-radius: .55rem;
}
.am-count-pill {
    padding: .15rem .55rem;
    border-radius: 999px;
    background: rgba(13,110,253,.1);
    color: #0d6efd;
    font-size: .76rem;
    font-weight: 600;
}
.am-soft-notice {
    margin: .85rem 1.15rem 0;
    padding: .6rem .85rem;
    border-radius: .65rem;
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-size: .8rem;
    border: 1px solid var(--bs-border-color);
}
.am-table thead th {
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-size: .78rem;
    font-weight: 600;
    border-bottom: 1px solid var(--bs-border-color);
    padding-top: .65rem;
    padding-bottom: .65rem;
    white-space: nowrap;
}
.am-table tbody td { border-color: var(--bs-border-color); vertical-align: middle; }
.am-table tbody tr:last-child td { border-bottom: 0; }
.menu-inline-input {
    background: transparent;
    border: 1px solid transparent;
    border-radius: .5rem;
    color: var(--bs-body-color);
    font-size: .84rem;
    padding: .28rem .5rem;
    transition: border-color .15s, background .15s, box-shadow .15s;
}
.menu-inline-input:hover:not(:read-only) { border-color: var(--bs-border-color); }
.menu-inline-input:focus {
    background: var(--bs-body-bg);
    border-color: #0d6efd;
    box-shadow: 0 0 0 .16rem rgba(13,110,253,.12);
    outline: 0;
}
.menu-inline-input:read-only { color: var(--bs-body-color); cursor: default; }
.menu-sort-input { width: 72px; text-align: center; }
.menu-title-input { width: 230px; max-width: 100%; font-weight: 500; }
.menu-icon-btn {
    width: 30px;
    height: 30px;
    flex: 0 0 30px;
    padding: 0;
    border-radius: .5rem !important;
    border: 1px solid var(--bs-border-color);
    background: var(--bs-tertiary-bg);
    color: #0d6efd;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: border-color .15s, background .15s;
}
.menu-icon-btn:hover:not(:disabled) { border-color: rgba(13,110,253,.4); background: rgba(13,110,253,.09); }
.menu-icon-btn:disabled { opacity: 1; cursor: default; }
.menu-level-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: rgba(13,110,253,.45);
    flex: 0 0 6px;
    display: inline-block;
}
.menu-level-dot.child { width: 5px; height: 5px; background: var(--bs-border-color); flex-basis: 5px; }
.menu-link-code {
    display: inline-block;
    padding: .2rem .5rem;
    border-radius: .45rem;
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-size: .76rem;
    max-width: 340px;
    overflow: hidden;
    text-overflow: ellipsis;
    vertical-align: middle;
}
.row-action-btn {
    width: 30px;
    height: 30px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
#adminMenu .modal-content { border: 0; border-radius: 1rem; background: var(--bs-body-bg); }
#adminMenu .modal-footer { border-top: 0; }
#adminMenu .modal-footer .btn { border-radius: 999px !important; padding-left: .95rem !important; padding-right: .95rem !important; }
</style>

<div class="card am-card">
    <div class="am-card-head">
        <span class="am-icon-box"><i class="fa-solid fa-bars"></i></span>
        <h3 class="am-card-title">菜单列表</h3>
        <span class="am-count-pill"><?php echo count($menuRows); ?></span>
        <?php if ($isSuperAdmin): ?>
            <div class="ms-auto d-flex align-items-center flex-wrap gap-2">
                <button type="button" id="menuRemoveBtn" class="btn btn-outline-danger btn-sm rounded-pill" disabled>
                    <i class="fa-regular fa-trash-can me-1"></i>批量删除
                </button>
                <button type="button" id="menuSaveBtn" class="btn btn-outline-primary btn-sm rounded-pill">
                    <i class="fa-solid fa-floppy-disk me-1"></i>保存修改
                </button>
                <button type="button" id="menuAddRootBtn" class="btn btn-primary btn-sm rounded-pill">
                    <i class="fa-solid fa-plus me-1"></i>添加顶级菜单
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$isSuperAdmin): ?>
        <div class="am-soft-notice mb-3"><i class="fa-solid fa-lock me-1"></i>菜单结构修改仅限超级管理员，当前为只读模式。</div>
    <?php endif; ?>

    <form id="reqForm" class="<?php echo $isSuperAdmin ? '' : 'mt-3'; ?>">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 am-table">
                <thead>
                <tr>
                    <?php if ($isSuperAdmin): ?>
                        <th style="width:44px;" class="ps-3">
                            <input class="form-check-input" id="amiCheckAll" type="checkbox" title="全选"/>
                        </th>
                    <?php endif; ?>
                    <th style="width:90px;">排序</th>
                    <th>菜单名称</th>
                    <th>链接</th>
                    <?php if ($isSuperAdmin): ?>
                        <th style="width:126px;" class="text-end pe-3">操作</th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($menuRows)): ?>
                    <tr>
                        <td colspan="<?php echo $visibleCols; ?>" class="text-center py-5" style="color:var(--bs-secondary-color);">暂无菜单数据</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($menuRows as $admin_menu):
                        $id = (int)$admin_menu['id'];
                        $level = (int)($admin_menu['level'] ?? 1);
                        $paddingLeft = $level <= 1 ? 0 : ($level - 1) * 1.5;
                    ?>
                        <tr>
                            <?php if ($isSuperAdmin): ?>
                                <td class="ps-3">
                                    <input name="admin_menu[<?php echo e($id); ?>][id]" value="<?php echo e($id); ?>"
                                           class="form-check-input zap_catalog" type="checkbox"/>
                                </td>
                            <?php endif; ?>
                            <td>
                                <input name="admin_menu[<?php echo e($id); ?>][sort_order]" type="text"
                                       value="<?php echo e($admin_menu['sort_order']); ?>"
                                       class="form-control form-control-sm menu-inline-input menu-sort-input"
                                       data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="数值越小越靠前"
                                       <?php echo $isSuperAdmin ? '' : 'readonly'; ?>/>
                            </td>
                            <td>
                                <div class="d-flex align-items-center flex-wrap gap-2" style="padding-left:<?php echo e($paddingLeft); ?>rem;">
                                    <span class="menu-level-dot <?php echo $level > 1 ? 'child' : ''; ?>"></span>
                                    <button type="button" class="menu-icon-btn js-pick-icon"
                                            data-preview-selector="#ami-<?php echo e($id); ?>"
                                            data-input-selector="#amii-<?php echo e($id); ?>"
                                            title="选择图标" <?php echo $isSuperAdmin ? '' : 'disabled'; ?>>
                                        <i class="<?php echo e($admin_menu['icon']); ?>" id="ami-<?php echo e($id); ?>"></i>
                                    </button>
                                    <input name="admin_menu[<?php echo e($id); ?>][icon]" type="hidden"
                                           value="<?php echo e($admin_menu['icon']); ?>" id="amii-<?php echo e($id); ?>"/>
                                    <input name="admin_menu[<?php echo e($id); ?>][title]" type="text"
                                           value="<?php echo e($admin_menu['title']); ?>"
                                           class="form-control form-control-sm menu-inline-input menu-title-input"
                                           <?php echo $isSuperAdmin ? '' : 'readonly'; ?>/>
                                    <small style="color:var(--bs-secondary-color);">ID: <?php echo e($id); ?></small>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($admin_menu['link_to'])): ?>
                                    <code class="menu-link-code" title="<?php echo e($admin_menu['link_to']); ?>"><?php echo e($admin_menu['link_to']); ?></code>
                                <?php else: ?>
                                    <span class="small" style="color:var(--bs-secondary-color);">—</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($isSuperAdmin): ?>
                                <td class="text-end text-nowrap pe-3">
                                    <button type="button" class="btn btn-outline-secondary row-action-btn rounded-pill me-1 js-menu-add"
                                            data-pid="<?php echo e($id); ?>" data-bs-toggle="tooltip" data-bs-title="添加子菜单">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary row-action-btn rounded-pill me-1 js-menu-edit"
                                            data-pid="<?php echo e((int)$admin_menu['pid']); ?>" data-menu-id="<?php echo e($id); ?>"
                                            data-bs-toggle="tooltip" data-bs-title="编辑">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger row-action-btn rounded-pill js-menu-remove"
                                            data-id="<?php echo e($id); ?>" data-bs-toggle="tooltip" data-bs-title="删除">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </button>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<script>
(function ($) {
    'use strict';

    var isSuperAdmin = <?php echo json_encode($isSuperAdmin, $jsonFlags); ?>;
    var urls = <?php echo json_encode([
        'save' => Url::action('AdminMenu@save'),
        'remove' => Url::action('AdminMenu@remove'),
        'saveForm' => Url::action('AdminMenu@saveAdminMenu'),
        'form' => Url::action('AdminMenu@form'),
    ], $jsonFlags); ?>;

    function toast(msg, color) {
        ZapToast.alert(msg, {bgColor: color, position: Toast_Pos_Center});
    }

    function syncCheckboxes() {
        var $items = $('#reqForm .zap_catalog');
        var $checked = $items.filter(':checked');
        var $all = $('#amiCheckAll');
        $all.prop('checked', $items.length > 0 && $items.length === $checked.length);
        $all.prop('indeterminate', $checked.length > 0 && $checked.length < $items.length);
        $('#menuRemoveBtn').prop('disabled', $checked.length === 0);
    }

    function confirmDelete(data, title, $btn) {
        Swal.fire({
            title: title,
            text: '将同时删除其所有子菜单及对应权限项，删除后可能影响角色权限匹配规则，且不可恢复。',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }
            $btn.prop('disabled', true);
            $.ajax({
                url: urls.remove,
                method: 'POST',
                dataType: 'json',
                data: data
            }).done(function (res) {
                if (res && res.code === 0) {
                    toast(res.msg || '删除成功', bgSuccess);
                    Zap.reload();
                } else {
                    toast((res && res.msg) || '删除失败', bgDanger);
                }
            }).fail(function () {
                toast('删除请求网络异常，请稍后重试', bgDanger);
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });
    }

    function saveMenu() {
        var $btn = $('#menuSaveBtn');
        if ($btn.prop('disabled')) {
            return;
        }
        $btn.prop('disabled', true);
        $.ajax({
            url: urls.save,
            method: 'POST',
            dataType: 'json',
            data: $('#reqForm').serialize()
        }).done(function (res) {
            if (res && res.code === 0) {
                toast(res.msg || '保存成功', bgSuccess);
                Zap.reload();
            } else {
                toast((res && res.msg) || '保存失败', bgDanger);
            }
        }).fail(function () {
            toast('保存请求网络异常，请稍后重试', bgDanger);
        }).always(function () {
            $btn.prop('disabled', false);
        });
    }

    function addOrEdit(pid, menuId) {
        if (!isSuperAdmin) {
            toast('菜单结构修改仅限超级管理员', bgWarning);
            return;
        }
        pid = parseInt(pid, 10) || 0;
        var hasMenuId = menuId !== undefined && menuId !== null && parseInt(menuId, 10) > 0;
        var params = {modalId: 'adminMenu', pid: pid};
        if (hasMenuId) {
            params.id = parseInt(menuId, 10);
        }
        var formUrl = urls.form + (urls.form.indexOf('?') === -1 ? '?' : '&') + $.param(params);
        var title = hasMenuId ? '编辑菜单' : (pid > 0 ? '新增子菜单' : '新增顶级菜单');
        var saving = false;

        var m = ZapModal.create({
            id: 'adminMenu',
            title: title,
            content: ZapModal.loadding('text-primary'),
            header_class: 'border-bottom-0 pt-4 pb-0 px-4',
            body_class: 'px-4 pt-2 pb-3',
            dialog_class: 'modal-dialog-centered modal-dialog-scrollable modal-lg',
            backdrop: false,
            url: formUrl,
            buttons: [
                {title: '取消', class: 'btn-outline-secondary', close: true},
                {title: '保存', class: 'btn-outline-primary'}
            ],
            btn2: function () {
                var $modal = $('#adminMenu');
                var $btn = $modal.find('.modal-footer button[data-index="2"]');
                var $titleInput = $('#data_title');
                var titleVal = $.trim(String($titleInput.val() || ''));
                if (!titleVal) {
                    $titleInput.addClass('is-invalid').trigger('focus');
                    toast('请填写菜单名称', bgWarning);
                    return;
                }
                if (saving) {
                    return;
                }
                saving = true;
                $btn.prop('disabled', true);

                $.ajax({
                    url: urls.saveForm,
                    method: 'POST',
                    dataType: 'json',
                    data: $modal.find('form').serialize()
                }).done(function (res) {
                    if (res && res.code === 0) {
                        m.hide();
                        toast(res.msg || '保存成功', bgSuccess);
                        Zap.reload();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '保存失败',
                            text: (res && res.msg) || '保存失败',
                            confirmButtonText: '确定',
                            confirmButtonColor: '#0d6efd'
                        });
                    }
                }).fail(function () {
                    toast('保存请求网络异常，请稍后重试', bgDanger);
                }).always(function () {
                    saving = false;
                    $btn.prop('disabled', false);
                });
            }
        }, true);
        m.show();
    }

    $(document).off('.amiMenu')
        .on('change.amiMenu', '#amiCheckAll', function () {
            $('#reqForm .zap_catalog').prop('checked', this.checked);
            syncCheckboxes();
        })
        .on('change.amiMenu', '#reqForm .zap_catalog', syncCheckboxes)
        .on('click.amiMenu', '.js-pick-icon', function (e) {
            e.preventDefault();
            if (!isSuperAdmin || this.disabled) {
                return;
            }
            if (typeof window.ZapFaIcons === 'function') {
                window.ZapFaIcons([$(this).attr('data-preview-selector'), $(this).attr('data-input-selector')]);
            } else {
                toast('图标选择组件未加载', bgWarning);
            }
        })
        .on('click.amiMenu', '#menuAddRootBtn', function (e) {
            e.preventDefault();
            addOrEdit(0);
        })
        .on('click.amiMenu', '.js-menu-add', function (e) {
            e.preventDefault();
            addOrEdit($(this).attr('data-pid'));
        })
        .on('click.amiMenu', '.js-menu-edit', function (e) {
            e.preventDefault();
            addOrEdit($(this).attr('data-pid'), $(this).attr('data-menu-id'));
        })
        .on('click.amiMenu', '#menuRemoveBtn', function (e) {
            e.preventDefault();
            if (!isSuperAdmin) {
                return;
            }
            var data = $('#reqForm .zap_catalog:checked').serialize();
            if (!data) {
                toast('请选择需要删除的菜单', bgWarning);
                return;
            }
            confirmDelete(data, '确定删除选中的菜单？', $(this));
        })
        .on('click.amiMenu', '.js-menu-remove', function (e) {
            e.preventDefault();
            if (!isSuperAdmin) {
                return;
            }
            var id = parseInt($(this).attr('data-id'), 10);
            if (!id) {
                return;
            }
            var data = {};
            data['admin_menu[' + id + '][id]'] = id;
            confirmDelete(data, '确定删除该菜单？', $(this));
        })
        .on('click.amiMenu', '#menuSaveBtn', function (e) {
            e.preventDefault();
            if (isSuperAdmin) {
                saveMenu();
            }
        })
        .on('submit.amiMenu', '#reqForm', function (e) {
            e.preventDefault();
        });

    syncCheckboxes();
    $(function () {
        if (typeof Zap !== 'undefined' && typeof Zap.EnableToolTip === 'function') {
            Zap.EnableToolTip();
        }
    });
})(jQuery);
</script>
