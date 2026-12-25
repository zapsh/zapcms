<?php
/**
 * 权限编辑表单（Modal 片段）
 */
?>

<style>
.pf-form-box .form-control, .pf-form-box .form-select { border-color: var(--bs-border-color); background: var(--bs-body-bg); color: var(--bs-body-color); }
.pf-form-box .form-control:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13,110,253,.1); }
.pf-extras-box { border: 1px solid var(--bs-border-color); border-radius: .85rem; background: var(--bs-tertiary-bg); padding: .9rem; }
.extras-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto; gap: .5rem; align-items: center; padding: .5rem; margin-bottom: .5rem; border: 1px solid var(--bs-border-color); border-radius: .65rem; background: var(--bs-body-bg); }
.extras-row .form-control { border-radius: .45rem; }
.extras-row-del { width: 30px; height: 30px; padding: 0; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; }
.extras-input-wrap .form-control { border-radius: .5rem; }
</style>

<form id="permissionForm" class="pf-form-box" onsubmit="return false;">
    <input type="hidden" name="perm_id" value="<?php echo e($data['perm_id'] ?? 0); ?>" />
    <input type="hidden" name="data[pid]" value="<?php echo e($pid ?? 0); ?>" />

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="data_title" class="form-label fw-semibold small">权限名称 <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="data_title" name="data[title]"
                   value="<?php echo e($data['title'] ?? ''); ?>" placeholder="请输入权限名称" required />
        </div>
        <div class="col-md-6">
            <label for="data_perm_key" class="form-label fw-semibold small">权限标识（perm_key）</label>
            <input type="text" class="form-control font-monospace" id="data_perm_key" name="data[perm_key]"
                   value="<?php echo e($data['perm_key'] ?? ''); ?>" placeholder="如 admin_menu_8 或 controller/action" />
        </div>
        <div class="col-12">
            <label for="data_description" class="form-label fw-semibold small">权限描述</label>
            <textarea class="form-control" id="data_description" name="data[description]" rows="2"
                      placeholder="请输入权限描述（可选）"><?php echo e($data['description'] ?? ''); ?></textarea>
        </div>
    </div>

    <div class="pf-extras-box">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <label class="form-label fw-semibold small mb-0">子权限项（extras）</label>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 js-quick-extras" data-key="view" data-title="查看">查看</button>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 js-quick-extras" data-key="add" data-title="新增">新增</button>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 js-quick-extras" data-key="edit" data-title="编辑">编辑</button>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 js-quick-extras" data-key="delete" data-title="删除">删除</button>
            </div>
        </div>
        <p class="text-muted small mb-3">定义子权限后，角色必须显式勾选对应子项才会放行；删除全部子项并保存则不启用子权限细分。</p>

        <div class="row g-2 align-items-center mb-3 extras-input-wrap">
            <div class="col-md-5">
                <input type="text" class="form-control form-control-sm" id="extras_title_input" placeholder="子权限名称，如：查看">
            </div>
            <div class="col-md-5">
                <input type="text" class="form-control form-control-sm font-monospace" id="extras_key_input" placeholder="子权限标识，如：view">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary btn-sm rounded-pill w-100 js-add-extras" type="button">添加子项</button>
            </div>
        </div>

        <div id="perm-extras-container" class="overflow-y-auto" style="max-height: 260px;">
            <?php $idx = 0; foreach ($extras as $key => $title) { ?>
            <div class="extras-row">
                <input type="text" class="form-control form-control-sm extras-label-input" placeholder="子权限名称"
                       name="extras[<?php echo (int)$idx; ?>][title]" value="<?php echo e($title); ?>">
                <input type="text" class="form-control form-control-sm extras-key-input font-monospace" placeholder="子权限标识"
                       name="extras[<?php echo (int)$idx; ?>][key]" value="<?php echo e((string)$key); ?>">
                <button class="btn btn-outline-danger btn-sm extras-row-del" type="button" title="删除该子权限项">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>
            <?php $idx++; } ?>
        </div>
    </div>
</form>

<script>
(function ($) {
    var $form = $('#permissionForm');
    var $container = $('#perm-extras-container');
    var nextIdx = 0;

    $container.find('input.extras-key-input').each(function () {
        var match = (this.name || '').match(/^extras\[(\d+)\]\[key\]$/);
        if (match) {
            nextIdx = Math.max(nextIdx, parseInt(match[1], 10) + 1);
        }
    });

    function _escape(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function addExtras() {
        var elTitle = document.getElementById('extras_title_input');
        var elKey = document.getElementById('extras_key_input');
        var title = elTitle.value.trim();
        var key = elKey.value.trim();
        if (title === '' || key === '') {
            ZapToast.alert('请同时填写子权限名称和标识', {bgColor: bgWarning, position: Toast_Pos_Center});
            return false;
        }

        var duplicated = false;
        $container.find('.extras-key-input').each(function () {
            if ($.trim($(this).val()) === key) { duplicated = true; }
        });
        if (duplicated) {
            ZapToast.alert('子权限标识「' + key + '」已存在', {bgColor: bgWarning, position: Toast_Pos_Center});
            return false;
        }

        var idx = nextIdx++;
        var html = '<div class="extras-row">' +
            '<input type="text" class="form-control form-control-sm extras-label-input" name="extras[' + _escape(idx) + '][title]" value="' + _escape(title) + '" placeholder="子权限名称">' +
            '<input type="text" class="form-control form-control-sm extras-key-input font-monospace" name="extras[' + _escape(idx) + '][key]" value="' + _escape(key) + '" placeholder="子权限标识">' +
            '<button type="button" class="btn btn-outline-danger btn-sm extras-row-del" title="删除该子权限项"><i class="fa fa-xmark"></i></button>' +
            '</div>';
        $container.append(html);
        elTitle.value = '';
        elKey.value = '';
        elTitle.focus();
        return true;
    }

    $form.off('click.pfExtrasForm keydown.pfExtrasForm')
        .on('click.pfExtrasForm', '.js-quick-extras', function () {
            document.getElementById('extras_key_input').value = $(this).data('key');
            document.getElementById('extras_title_input').value = $(this).data('title');
            addExtras();
        })
        .on('click.pfExtrasForm', '.js-add-extras', function () {
            addExtras();
        })
        .on('click.pfExtrasForm', '.extras-row-del', function () {
            $(this).closest('.extras-row').remove();
        })
        .on('keydown.pfExtrasForm', '#extras_key_input, #extras_title_input', function (e) {
            if (e.key === 'Enter' || e.which === 13) {
                e.preventDefault();
                addExtras();
            }
        });
})(jQuery);
</script>
