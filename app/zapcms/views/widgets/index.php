<?php

use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

/**
 * @var array $areas
 * @var array $registered
 * @var array $areaCounts
 * @var bool  $can_edit
 * @var bool  $can_delete
 */
$canEdit   = $can_edit ?? false;
$canDelete = $can_delete ?? false;
$areaCounts = $areaCounts ?? [];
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

.wg-panel.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .03); background: var(--bs-body-bg); overflow: hidden; }
.wg-panel-head { display: flex; align-items: center; flex-wrap: wrap; gap: .6rem; padding: 1rem 1.15rem .85rem; border-bottom: 1px solid var(--bs-border-color); }
.wg-icon-box {
    width: 32px; height: 32px; border-radius: .55rem;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .86rem; color: #0d6efd; background: rgba(13, 110, 253, .1); flex-shrink: 0;
}
.wg-panel-sub { font-size: .76rem; color: var(--bs-secondary-color); line-height: 1.5; }

.wg-areas { padding: .65rem; display: flex; flex-direction: column; gap: .25rem; }
.wg-area-btn {
    display: flex; align-items: center; gap: .6rem; width: 100%; text-align: left;
    padding: .62rem .8rem; border: 1px solid transparent; border-radius: .65rem;
    background: transparent; color: var(--bs-body-color); font-size: .86rem; transition: all .15s ease;
}
.wg-area-btn:hover { background: rgba(13, 110, 253, .05); color: #0d6efd; }
.wg-area-btn.active { background: rgba(13, 110, 253, .1); border-color: rgba(13, 110, 253, .18); color: #0d6efd; font-weight: 600; }
.wg-area-btn .wg-area-ico { color: var(--bs-secondary-color); font-size: .82rem; width: 18px; text-align: center; }
.wg-area-btn.active .wg-area-ico { color: #0d6efd; }
.wg-area-count {
    margin-left: auto; padding: .08rem .48rem; border-radius: 999px; font-size: .72rem; font-weight: 600;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
}
.wg-area-btn.active .wg-area-count { background: #0d6efd; color: #fff; }

.wg-body { padding: 1rem 1.15rem 1.15rem; }
.wg-card-item {
    display: flex; align-items: center; gap: .8rem;
    padding: .75rem .9rem; margin-bottom: .55rem;
    border: 1px solid var(--bs-border-color); border-radius: .75rem; background: var(--bs-body-bg);
    transition: border-color .15s ease, box-shadow .15s ease;
}
.wg-card-item:hover { border-color: rgba(13, 110, 253, .32); box-shadow: 0 3px 10px rgba(15, 23, 42, .04); }
.wg-item-icon {
    width: 38px; height: 38px; border-radius: .65rem; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(13, 110, 253, .09); color: #0d6efd; font-size: .95rem;
}
.wg-item-key { font-family: var(--bs-font-monospace); font-size: .72rem; color: var(--bs-secondary-color); }
.wg-act {
    width: 30px; height: 30px; padding: 0; border-radius: .5rem; font-size: .78rem;
    display: inline-flex; align-items: center; justify-content: center;
}
.wg-empty {
    border: 1.5px dashed var(--bs-border-color); border-radius: .85rem;
    text-align: center; color: var(--bs-secondary-color); padding: 2.8rem 1rem;
}
.wg-empty-icon {
    width: 56px; height: 56px; margin: 0 auto .8rem; border-radius: 50%;
    background: rgba(13, 110, 253, .07); color: #0d6efd;
    display: flex; align-items: center; justify-content: center; font-size: 1.3rem;
}
#wgModal .modal-content { border: 0; border-radius: 1rem; box-shadow: 0 16px 48px rgba(15, 23, 42, .18); }
#wgModal .modal-title { font-size: .98rem; font-weight: 600; }
#wgModal .form-label { font-size: .83rem; font-weight: 500; }
#wgModal .form-control, #wgModal .form-select { border-radius: .5rem; font-size: .85rem; }
</style>

<div class="row g-3">
    <!-- 左：区域 -->
    <div class="col-lg-4 col-xl-3">
        <div class="wg-panel card">
            <div class="wg-panel-head" style="display:block;">
                <div class="d-flex align-items-center gap-2 fw-semibold mb-1" style="font-size:.93rem;">
                    <span class="wg-icon-box"><i class="fa fa-layer-group"></i></span>小工具区域
                </div>
                <div class="wg-panel-sub">由当前主题声明可用区域；选择区域后管理其中的小工具。</div>
            </div>
            <div class="wg-areas" id="wgAreas">
                <?php if (empty($areas)): ?>
                    <div class="text-muted small text-center py-4">当前主题未声明小工具区域</div>
                <?php endif; ?>
                <?php foreach ($areas as $key => $title): ?>
                    <button type="button" class="wg-area-btn"
                            data-area="<?php echo e($key); ?>" data-title="<?php echo e($title); ?>">
                        <i class="fa fa-folder-open wg-area-ico"></i>
                        <span class="text-truncate"><?php echo e($title); ?></span>
                        <span class="wg-area-count"><?php echo (int) ($areaCounts[$key] ?? 0); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- 右：该区域的小工具 -->
    <div class="col-lg-8 col-xl-9">
        <div class="wg-panel card">
            <div class="wg-panel-head">
                <span class="wg-icon-box"><i class="fa fa-puzzle-piece"></i></span>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-semibold" id="wgAreaTitle" style="font-size:.94rem;">-</span>
                    <span class="wg-area-count" id="wgCountBadge">0</span>
                </div>
                <?php if ($canEdit): ?>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 ms-auto" onclick="widgetOpenAdd()">
                    <i class="fa fa-plus me-1"></i>添加小工具
                </button>
                <?php endif; ?>
            </div>
            <div class="wg-body" id="wgList">
                <div class="text-muted small py-4 text-center">正在加载…</div>
            </div>
        </div>
    </div>
</div>

<!-- 新增 / 编辑弹窗 -->
<div class="modal fade" id="wgModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="wgForm" onsubmit="return false;">
                <div class="modal-header border-bottom-0 pt-4 pb-1 px-4">
                    <h6 class="modal-title" id="wgModalTitle">添加小工具</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
                </div>
                <div class="modal-body px-4 pt-2 pb-2">
                    <input type="hidden" id="wgId" value="0">
                    <input type="hidden" id="wgArea" value="">
                    <div class="mb-3">
                        <label class="form-label" for="wgKey">小工具类型</label>
                        <select id="wgKey" class="form-select" onchange="widgetTypeChange()"></select>
                        <div class="form-text small" id="wgKeyDesc" style="font-size:.76rem;"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="wgTitle">标题 <span class="text-muted fw-normal">（可选，留空则不显示标题）</span></label>
                        <input type="text" id="wgTitle" class="form-control" placeholder="输入小工具标题">
                    </div>
                    <div id="wgFields"></div>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4 pt-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">取消</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" id="wgSaveBtn" onclick="widgetSave()">
                        <i class="fa fa-save me-1"></i>保存
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.__WIDGET_REGISTERED = <?php echo json_encode($registered, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
window.__WIDGET_URLS = {
    list: <?php echo json_encode(Url::action('Widget@areaList')); ?>,
    save: <?php echo json_encode(Url::action('Widget@save')); ?>,
    reorder: <?php echo json_encode(Url::action('Widget@reorder')); ?>,
    remove: <?php echo json_encode(Url::action('Widget@remove')); ?>,
};
window.__WIDGET_PERMS = {
    edit: <?php echo $canEdit ? 'true' : 'false'; ?>,
    delete: <?php echo $canDelete ? 'true' : 'false'; ?>,
};
</script>
<script>
(function () {
    var currentArea = null;
    var currentRows = [];
    var currentId = 0;
    var saving = false;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }

    function modalInstance() {
        return bootstrap.Modal.getOrCreateInstance(document.getElementById('wgModal'));
    }

    function widgetSetConfig(config) {
        config = config || {};
        var key = $('#wgKey').val();
        var def = window.__WIDGET_REGISTERED[key] || {};
        window.__WIDGET_CONFIG = Object.assign({}, def.defaults || {}, config);
    }

    window.widgetTypeChange = function () {
        widgetSetConfig(null);
        widgetRenderFields();
    };

    window.widgetRenderFields = function () {
        var key = $('#wgKey').val();
        var def = window.__WIDGET_REGISTERED[key] || {};
        $('#wgKeyDesc').text(def.description || '');
        var cfg = window.__WIDGET_CONFIG || {};
        var html = '';
        (def.fields || []).forEach(function (f) {
            var v = cfg[f.name] !== undefined && cfg[f.name] !== null ? cfg[f.name] : '';
            html += '<div class="mb-3"><label class="form-label">' + esc(f.label) + '</label>';
            if (f.type === 'textarea') {
                html += '<textarea class="form-control wg-field" data-name="' + esc(f.name) + '" rows="3">' + esc(v) + '</textarea>';
            } else if (f.type === 'select') {
                html += '<select class="form-select wg-field" data-name="' + esc(f.name) + '">';
                var opts = f.options || {};
                Object.keys(opts).forEach(function (ov) {
                    html += '<option value="' + esc(ov) + '"' + (String(v) === String(ov) ? ' selected' : '') + '>' + esc(opts[ov]) + '</option>';
                });
                html += '</select>';
            } else if (f.type === 'checkbox') {
                html += '<div class="form-check form-switch"><input type="checkbox" class="form-check-input wg-field" id="wg_f_' + esc(f.name) + '" data-name="' + esc(f.name) + '"' + (v ? ' checked' : '') + '><label class="form-check-label small text-muted" for="wg_f_' + esc(f.name) + '">开启</label></div>';
            } else {
                var type = f.type === 'number' ? 'number' : 'text';
                html += '<input type="' + type + '" class="form-control wg-field" data-name="' + esc(f.name) + '" value="' + esc(v) + '"' + (f.placeholder ? ' placeholder="' + esc(f.placeholder) + '"' : '') + '>';
            }
            html += '</div>';
        });
        $('#wgFields').html(html || '<div class="text-muted small py-2">该类型小工具无需额外参数，直接保存即可。</div>');
    };

    window.widgetOpenAdd = function () {
        if (!window.__WIDGET_PERMS.edit) { return; }
        if (!currentArea) { Swal.fire({icon: 'info', title: '请先选择左侧区域'}); return; }
        currentId = 0;
        $('#wgModalTitle').text('添加小工具');
        $('#wgId').val(0);
        $('#wgArea').val(currentArea);
        $('#wgTitle').val('');
        var sel = $('#wgKey').prop('disabled', false).empty();
        Object.keys(window.__WIDGET_REGISTERED).forEach(function (key) {
            sel.append('<option value="' + esc(key) + '">' + esc(window.__WIDGET_REGISTERED[key].title) + '</option>');
        });
        widgetSetConfig(null);
        widgetRenderFields();
        modalInstance().show();
    };

    window.widgetOpenEdit = function (id) {
        if (!window.__WIDGET_PERMS.edit) { return; }
        var row = null;
        currentRows.forEach(function (r) { if (String(r.id) === String(id)) { row = r; } });
        if (!row) { return; }
        currentId = row.id;
        $('#wgModalTitle').text('编辑小工具');
        $('#wgId').val(row.id);
        $('#wgArea').val(currentArea);
        $('#wgTitle').val(row.title || '');
        var d = window.__WIDGET_REGISTERED[row.widget_key] || {};
        var sel = $('#wgKey').prop('disabled', true).empty();
        sel.append('<option value="' + esc(row.widget_key) + '">' + esc(d.title || row.widget_key) + '</option>');
        widgetSetConfig(row.config);
        widgetRenderFields();
        modalInstance().show();
    };

    window.widgetSave = function () {
        if (saving) { return; }
        var key = $('#wgKey').val();
        var config = {};
        $('#wgFields .wg-field').each(function () {
            var name = $(this).data('name');
            var type = $(this).attr('type');
            if (type === 'checkbox') { config[name] = $(this).is(':checked') ? 1 : 0; }
            else { config[name] = $(this).val(); }
        });
        saving = true;
        $('#wgSaveBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>保存中…');
        $.ajax({
            url: window.__WIDGET_URLS.save,
            method: 'POST',
            dataType: 'json',
            data: {
                id: $('#wgId').val(),
                widget_key: key,
                area: $('#wgArea').val(),
                title: $('#wgTitle').val(),
                config: config
            }
        }).done(function (res) {
            if (res.code !== 0) {
                Swal.fire({icon: 'warning', title: res.msg || '保存失败'});
                return;
            }
            modalInstance().hide();
            ZapToast.alert('小工具已保存', {bgColor: bgSuccess});
            widgetLoadArea(currentArea);
        }).fail(function () {
            ZapToast.alert('保存请求失败，请重试', {bgColor: bgDanger});
        }).always(function () {
            saving = false;
            $('#wgSaveBtn').prop('disabled', false).html('<i class="fa fa-save me-1"></i>保存');
        });
    };

    window.widgetRemove = function (id) {
        if (!window.__WIDGET_PERMS.delete) { return; }
        Swal.fire({
            icon: 'warning',
            title: '删除该小工具？',
            text: '删除后前台对应区域将不再显示它。',
            showCancelButton: true,
            confirmButtonText: '删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d'
        }).then(function (r) {
            if (!r.isConfirmed) { return; }
            $.ajax({
                url: window.__WIDGET_URLS.remove,
                method: 'POST',
                dataType: 'json',
                data: {id: id}
            }).done(function (res) {
                if (res.code !== 0) { Swal.fire({icon: 'warning', title: res.msg || '删除失败'}); return; }
                ZapToast.alert('已删除', {bgColor: bgSuccess});
                widgetLoadArea(currentArea);
            }).fail(function () {
                ZapToast.alert('删除请求失败，请重试', {bgColor: bgDanger});
            });
        });
    };

    window.widgetMove = function (id, dir) {
        if (!window.__WIDGET_PERMS.edit) { return; }
        var idx = -1;
        currentRows.forEach(function (r, i) { if (String(r.id) === String(id)) { idx = i; } });
        var target = idx + dir;
        if (idx < 0 || target < 0 || target >= currentRows.length) { return; }
        var tmp = currentRows[idx];
        currentRows[idx] = currentRows[target];
        currentRows[target] = tmp;
        widgetRenderList();
        $.post(window.__WIDGET_URLS.reorder, {area: currentArea, ids: currentRows.map(function (r) { return r.id; })}, null, 'json');
    };

    function widgetRenderList() {
        var box = $('#wgList');
        $('#wgCountBadge').text(currentRows.length);
        $('.wg-area-btn[data-area="' + currentArea + '"] .wg-area-count').text(currentRows.length);

        if (!currentRows.length) {
            var cta = window.__WIDGET_PERMS.edit
                ? '<button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 mt-3" onclick="widgetOpenAdd()"><i class="fa fa-plus me-1"></i>添加第一个小工具</button>'
                : '';
            box.html('<div class="wg-empty"><div class="wg-empty-icon"><i class="fa fa-puzzle-piece"></i></div><div class="fw-semibold text-body mb-1">该区域还没有小工具</div><div class="small">添加后小工具会按此处的顺序依次输出到前台。</div>' + cta + '</div>');
            return;
        }
        var html = '';
        currentRows.forEach(function (r, i) {
            html += '<div class="wg-card-item" data-id="' + r.id + '">';
            html += '<span class="wg-item-icon"><i class="' + esc(r.widget_icon) + '"></i></span>';
            html += '<div class="flex-grow-1 text-truncate" style="min-width:0">';
            html += '<div class="fw-semibold text-truncate" style="font-size:.88rem;">' + esc(r.title || r.widget_title) + '</div>';
            html += '<div class="wg-item-key">' + esc(r.widget_title) + ' · ' + esc(r.widget_key) + '</div>';
            html += '</div>';
            if (window.__WIDGET_PERMS.edit) {
                html += '<div class="btn-group me-1">';
                html += '<button type="button" class="btn btn-outline-secondary btn-sm wg-act" title="上移" ' + (i === 0 ? 'disabled' : '') + ' onclick="widgetMove(' + r.id + ',-1)"><i class="fa fa-arrow-up"></i></button>';
                html += '<button type="button" class="btn btn-outline-secondary btn-sm wg-act" title="下移" ' + (i === currentRows.length - 1 ? 'disabled' : '') + ' onclick="widgetMove(' + r.id + ',1)"><i class="fa fa-arrow-down"></i></button>';
                html += '</div>';
                html += '<button type="button" class="btn btn-outline-primary btn-sm wg-act" title="编辑" onclick="widgetOpenEdit(' + r.id + ')"><i class="fa fa-pen"></i></button>';
            }
            if (window.__WIDGET_PERMS.delete) {
                html += '<button type="button" class="btn btn-outline-danger btn-sm wg-act" title="删除" onclick="widgetRemove(' + r.id + ')"><i class="fa fa-trash"></i></button>';
            }
            html += '</div>';
        });
        box.html(html);
    }

    function widgetLoadArea(area) {
        currentArea = area;
        $.ajax({url: window.__WIDGET_URLS.list, method: 'GET', dataType: 'json', data: {area: area}})
            .done(function (res) {
                if (res.code !== 0) { return; }
                currentRows = res.data || [];
                widgetRenderList();
            })
            .fail(function () {
                $('#wgList').html('<div class="wg-empty"><div class="wg-empty-icon" style="color:#dc3545;background:rgba(220,53,69,.08);"><i class="fa fa-exclamation-circle"></i></div><div class="small mb-2">小工具加载失败</div><button type="button" class="btn btn-outline-primary btn-sm rounded-pill" onclick="window.__wgRetry()">重新加载</button></div>');
            });
    }

    window.__wgRetry = function () { if (currentArea) { widgetLoadArea(currentArea); } };

    $('#wgAreas').on('click', '.wg-area-btn', function () {
        $('#wgAreas .wg-area-btn').removeClass('active');
        $(this).addClass('active');
        $('#wgAreaTitle').text($(this).data('title'));
        $('#wgCountBadge').text($(this).find('.wg-area-count').text());
        widgetLoadArea($(this).data('area'));
    });

    $(function () {
        var first = $('#wgAreas .wg-area-btn').first();
        if (first.length) {
            first.addClass('active');
            $('#wgAreaTitle').text(first.data('title'));
            widgetLoadArea(first.data('area'));
        }
    });
})();
</script>
