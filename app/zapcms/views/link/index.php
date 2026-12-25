<?php

use zap\facades\Url;

// 媒体库弹窗（Zap.finder）的拖拽上传依赖 ZAPUploader，需在本页注册
register_scripts(base_url('/assets/plugins/zapuploader.js'));

IS_AJAX !== true && $this->layout('layouts/common');

/**
 * @var array $groups
 * @var array $types
 * @var array $itemsByGroup
 * @var bool  $can_edit
 * @var bool  $can_delete
 */
$canEdit   = $can_edit ?? false;
$canDelete = $can_delete ?? false;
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

.lk-top-bar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem;
    padding: .75rem 1rem; margin-bottom: .9rem;
    background: rgba(13, 110, 253, .045); border: 1px solid rgba(13, 110, 253, .14); border-radius: .85rem;
}
.lk-top-tip { font-size: .78rem; color: var(--bs-secondary-color); line-height: 1.55; }
.lk-top-tip code { font-size: .74rem; color: #0d6efd; background: rgba(13, 110, 253, .08); padding: .08rem .35rem; border-radius: .3rem; }

.lk-panel.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .03); background: var(--bs-body-bg); overflow: hidden; }
.lk-card-head { display: flex; align-items: center; flex-wrap: wrap; gap: .55rem; padding: .85rem 1rem; border-bottom: 1px solid var(--bs-border-color); }
.lk-card-title { display: flex; align-items: center; gap: .5rem; font-size: .92rem; font-weight: 600; color: var(--bs-emphasis-color); }
.lk-icon-box {
    width: 30px; height: 30px; border-radius: .5rem;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .8rem; color: #0d6efd; background: rgba(13, 110, 253, .1);
}
.lk-body { padding: .85rem 1rem 1rem; }

.list-group-item.lk-group-btn,
.list-group-flush > .list-group-item.lk-group-btn:first-child,
.list-group-flush > .list-group-item.lk-group-btn:last-child {
    border: 1px solid transparent !important; border-radius: .65rem !important; margin-bottom: .25rem;
    color: var(--bs-body-color); background: transparent; padding: .6rem .75rem;
}
.list-group-flush > .list-group-item.lk-group-btn { border-bottom: 1px solid transparent !important; }
.lk-group-btn:hover { background: rgba(13, 110, 253, .05); }
.lk-group-btn.active,
.lk-group-btn.active:hover,
.lk-group-btn.active:focus {
    border-color: rgba(13, 110, 253, .2) !important;
    background: rgba(13, 110, 253, .09) !important;
    color: var(--bs-body-color) !important;
}
.lk-group-btn .lk-name { color: var(--bs-body-color); font-size: .85rem; font-weight: 500; }
.lk-group-btn.active .lk-name { color: #0d6efd; font-weight: 600; }
.lk-group-icon { color: var(--bs-secondary-color); font-size: .8rem; }
.lk-group-btn.active .lk-group-icon { color: #0d6efd; }
.lk-code { font-family: var(--bs-font-monospace); font-size: .72rem; color: var(--bs-secondary-color); }
.lk-gcnt { margin-left: auto; font-size: .7rem; padding: .1rem .45rem; border-radius: 999px; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.lk-group-btn.active .lk-gcnt { background: rgba(13, 110, 253, .14); color: #0d6efd; font-weight: 600; }
#lkGroups { padding: .4rem; }

.lk-item-row input, .lk-item-row select { font-size: .83rem; }
.lk-empty { border: 1.5px dashed var(--bs-border-color); border-radius: .75rem; font-size: .85rem; }
.lk-img-thumb {
    position: relative; width: 100%; margin-top: 4px; aspect-ratio: 16 / 9;
    border: 1px solid var(--bs-border-color); border-radius: .5rem;
    background: var(--bs-tertiary-bg); overflow: hidden; cursor: zoom-in;
}
.lk-img-thumb img { display: block; width: 100%; height: 100%; object-fit: contain; }
.lk-img-thumb:not(.is-empty):hover { border-color: #0d6efd; }
.lk-img-thumb.is-empty { aspect-ratio: auto; height: 44px; cursor: default; border-style: dashed; }
.lk-img-thumb.is-empty img { display: none; }
.lk-img-thumb .lk-img-empty {
    position: absolute; inset: 0; display: none; align-items: center; justify-content: center;
    color: var(--bs-secondary-color); font-size: .74rem;
}
.lk-img-thumb.is-empty .lk-img-empty { display: flex; }

.lk-items { display: flex; flex-direction: column; gap: .65rem; }
.lk-item-row {
    display: grid; grid-template-columns: 172px minmax(0, 1fr) 64px; gap: .85rem;
    padding: .75rem .85rem; border: 1px solid var(--bs-border-color); border-radius: .75rem;
    background: var(--bs-body-bg); transition: border-color .15s ease, box-shadow .15s ease;
}
.lk-item-row:hover { border-color: rgba(13, 110, 253, .35); box-shadow: 0 2px 8px rgba(15, 23, 42, .04); }
.lk-item-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem .7rem; align-content: start; }
.lk-field { min-width: 0; }
.lk-field-wide { grid-column: 1 / -1; }
.lk-field-label { display: block; margin-bottom: .2rem; font-size: .74rem; color: var(--bs-secondary-color); }
.lk-item-row .form-control, .lk-item-row .form-select { background: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .45rem; }
.lk-item-media .input-group { border: 1px solid var(--bs-border-color); border-radius: .45rem; overflow: hidden; background: var(--bs-body-bg); flex-wrap: nowrap; }
.lk-item-media .input-group:focus-within { border-color: #86b7fe; }
.lk-item-media .input-group .form-control { border: 0 !important; border-radius: 0 !important; min-width: 0; box-shadow: none !important; }
.lk-item-media .input-group .btn.lk-pick { flex-shrink: 0; background: transparent !important; color: var(--bs-secondary-color) !important; border: 0 !important; border-left: 1px solid var(--bs-border-color) !important; border-radius: 0 !important; padding: 0 .55rem !important; box-shadow: none !important; }
.lk-item-media .input-group .btn.lk-pick:hover { color: #0d6efd !important; background: rgba(13, 110, 253, .08) !important; }
.lk-item-side { display: flex; flex-direction: column; align-items: center; gap: .45rem; padding-top: .15rem; }
.lk-del-row {
    width: 28px; height: 28px; border: 1px solid var(--bs-border-color); border-radius: .45rem;
    background: var(--bs-body-bg); color: var(--bs-secondary-color); font-size: .75rem; transition: all .15s ease;
}
.lk-del-row:hover { color: #dc3545; border-color: rgba(220, 53, 69, .35); background: rgba(220, 53, 69, .06); }
.form-switch .form-check-input:checked { background-color: #0d6efd; border-color: #0d6efd; }

#lkAddGroupModal .modal-content { border: 0; border-radius: 1rem; }
#lkAddGroupModal .form-label { font-size: .85rem; font-weight: 500; }
@media (max-width: 767.98px) {
    .lk-item-row { grid-template-columns: 1fr; }
    .lk-item-side { flex-direction: row; justify-content: flex-end; }
}
@media (max-width: 575.98px) {
    .lk-item-fields { grid-template-columns: 1fr; }
}
</style>

<div class="lk-top-bar">
    <div class="lk-top-tip">
        <i class="fa fa-circle-info me-1 text-primary"></i>
        <b>轮播</b>可作首页大图，<b>文字/图标链接</b>可作友情链接；前台用 <code>ad_items('分组code')</code> 调用。
    </div>
    <?php if ($canEdit): ?>
    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" id="lkSaveAllBtn" onclick="lkSave()">
        <i class="fa fa-save me-1"></i>保存全部
    </button>
    <?php endif; ?>
</div>

<div class="row g-3">
    <!-- 左：分组 -->
    <div class="col-lg-3">
        <div class="lk-panel card">
            <div class="lk-card-head">
                <div class="lk-card-title"><span class="lk-icon-box"><i class="fa fa-folder"></i></span>分组</div>
                <?php if ($canEdit): ?>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill ms-auto" onclick="lkAddGroup()">
                    <i class="fa fa-plus me-1"></i>新增
                </button>
                <?php endif; ?>
            </div>
            <div class="lk-body pt-2" style="padding-top:.6rem !important;">
                <div class="list-group list-group-flush" id="lkGroups" style="background:transparent;"></div>
            </div>
        </div>
    </div>

    <!-- 右：当前分组的条目 -->
    <div class="col-lg-9">
        <div class="lk-panel card">
            <div class="lk-card-head">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-semibold" id="lkCurGroupName" style="font-size:.93rem;">-</span>
                    <span class="lk-code" id="lkCurGroupCode"></span>
                </div>
                <div class="ms-auto d-flex align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <label class="mb-0 text-muted small" for="lkGroupType">类型</label>
                        <select id="lkGroupType" class="form-select form-select-sm rounded-pill" style="width:auto;background:var(--bs-body-bg);color:var(--bs-body-color);" <?php echo $canEdit ? '' : 'disabled'; ?>>
                            <?php foreach ($types as $k => $title): ?>
                            <option value="<?php echo e($k); ?>"><?php echo e($title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="lkGroupStatus" checked <?php echo $canEdit ? '' : 'disabled'; ?>>
                        <label class="form-check-label small" for="lkGroupStatus">启用分组</label>
                    </div>
                    <?php if ($canDelete): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" onclick="lkRemoveGroup()" title="删除该分组及其条目">
                        <i class="fa fa-trash me-1"></i>删除分组
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="lk-body">
                <div id="lkItems" class="lk-items mb-3"></div>
                <?php if ($canEdit): ?>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="lkAddItem()">
                        <i class="fa fa-plus me-1"></i>添加条目
                    </button>
                    <span class="form-text mb-0" style="font-size:.75rem;">生效时间格式为 <code>开始~结束</code>（如 <code>2026-01-01 00:00:00~2026-12-31 23:59:59</code>），留空长期有效</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 新增分组弹窗 -->
<div class="modal fade" id="lkAddGroupModal" tabindex="-1" aria-labelledby="lkAddGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fs-6 fw-semibold" id="lkAddGroupModalLabel"><i class="fa fa-folder-plus me-2 text-primary"></i>新增分组</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3">
                <div class="mb-3">
                    <label class="form-label" for="lkGroupNameInput">分组名称 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="lkGroupNameInput" maxlength="60"
                           placeholder="如：首页轮播 / 友情链接">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="lkGroupCodeInput">调用标识 code</label>
                    <input type="text" class="form-control font-monospace" id="lkGroupCodeInput" maxlength="40"
                           placeholder="英文小写/数字/下划线；首页轮播请填 home_slide">
                    <div class="form-text small">留空自动生成；前台通过 <code>ad_items('code')</code> 调用。</div>
                </div>
                <div class="mb-1">
                    <label class="form-label" for="lkGroupTypeInput">类型</label>
                    <select class="form-select" id="lkGroupTypeInput">
                        <?php foreach ($types as $k => $title): ?>
                        <option value="<?php echo e($k); ?>" <?php echo $k === 'link' ? 'selected' : ''; ?>><?php echo e($title); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="text-danger small mt-2" id="lkGroupErr" style="display:none"></div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-2">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" id="lkGroupSubmitBtn">确定添加</button>
            </div>
        </div>
    </div>
</div>

<script>
window.__LK_DATA = <?php echo json_encode([
    'groups' => array_values($groups),
    'items'  => (object)$itemsByGroup,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
window.__LK_URLS = {
    save:        <?php echo json_encode(Url::action('Link@save')); ?>,
    addGroup:    <?php echo json_encode(Url::action('Link@addGroup')); ?>,
    removeGroup: <?php echo json_encode(Url::action('Link@removeGroup')); ?>,
};
window.__LK_PERMS = {
    edit: <?php echo $canEdit ? 'true' : 'false'; ?>,
    delete: <?php echo $canDelete ? 'true' : 'false'; ?>,
};
</script>
<script>
(function () {
    var groups = JSON.parse(JSON.stringify(window.__LK_DATA.groups || []));
    var items  = Object.assign({}, window.__LK_DATA.items || {});
    var urls   = window.__LK_URLS;
    var perms  = window.__LK_PERMS;
    var current = groups.length ? groups[0].code : null;
    var savingAll = false;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }
    function groupBy(code) {
        for (var i=0;i<groups.length;i++) if (groups[i].code === code) return groups[i];
        return null;
    }

    window.lkRenderGroups = function () {
        var html = '';
        if (!groups.length) html = '<div class="p-3 text-muted small text-center">暂无分组，点「新增」创建。</div>';
        groups.forEach(function (g) {
            var cnt = (items[g.code] || []).length;
            html += '<button type="button" class="list-group-item list-group-item-action lk-group-btn '
                + (g.code === current ? 'active' : '') + '" data-code="' + esc(g.code) + '">'
                + '<div class="d-flex align-items-center">'
                + '<i class="fa ' + (g.type === 'slide' ? 'fa-images' : 'fa-link') + ' me-2 lk-group-icon"></i>'
                + '<span class="lk-name text-truncate">' + esc(g.name) + '</span>'
                + (String(g.status) !== '1' ? ' <span class="badge text-bg-secondary ms-1" style="font-size:.65rem;">停用</span>' : '')
                + '<span class="lk-gcnt">' + cnt + '</span>'
                + '</div>'
                + '<div class="lk-code mt-1 ps-4">' + esc(g.code) + '</div>'
                + '</button>';
        });
        document.getElementById('lkGroups').innerHTML = html;
    };

    $(document).off('click.lkGroupBtn').on('click.lkGroupBtn', '#lkGroups .lk-group-btn', function () {
        window.lkSelect(String($(this).data('code')));
    });

    function renderCurMeta(g) {
        document.getElementById('lkCurGroupName').textContent = g ? g.name : '-';
        document.getElementById('lkCurGroupCode').textContent = g ? g.code : '';
        document.getElementById('lkGroupType').value = g ? (g.type || 'link') : 'link';
        document.getElementById('lkGroupStatus').checked = g ? String(g.status) !== '0' : false;
    }

    function renderItemsWithCurrent() {
        var rows = items[current] || [];
        var html = rows.map(function (it, i) { return itemRow(it, i); }).join('');
        if (!html) html = '<div class="lk-empty text-muted text-center py-4">该分组暂无条目' + (perms.edit ? '，点击下方「添加条目」创建' : '') + '。</div>';
        document.getElementById('lkItems').innerHTML = html;
        bindPickers();
        syncPreviews();
        lkRenderGroups();
    }

    window.lkSelect = function (code) {
        if (code !== current) { collectCurrent(); }
        current = code;
        renderCurMeta(groupBy(code));
        renderItemsWithCurrent();
    };

    function itemRow(it, idx) {
        it = it || {};
        var checked = String(it.status) !== '0' ? 'checked' : '';
        var target = it.target === '_blank' ? '_blank' : '_self';
        var ro = perms.edit ? '' : 'readonly';
        var dis = perms.edit ? '' : 'disabled';
        var html = '<div class="lk-item-row" data-idx="' + idx + '">'
            + '<div class="lk-item-media">'
            + '<div class="lk-img-thumb is-empty">'
            + '<img alt="">'
            + '<span class="lk-img-empty"><i class="fa fa-image me-1"></i>无图</span>'
            + '</div>'
            + '<div class="input-group input-group-sm mt-1">'
            + '<input type="text" id="lk_img_' + idx + '" class="form-control lk-img" value="' + esc(it.img_path) + '" placeholder="/storage/..." title="' + esc(it.img_path) + '" ' + ro + '>'
            + (perms.edit ? '<button type="button" class="btn btn-outline-secondary lk-pick" data-target="lk_img_' + idx + '" title="从媒体库选择"><i class="fa fa-folder-open"></i></button>' : '')
            + '</div>'
            + '</div>'
            + '<div class="lk-item-fields">'
            + itemField('标题', '<input type="text" class="form-control form-control-sm lk-title" value="' + esc(it.title) + '" ' + ro + '>')
            + itemField('链接地址', '<input type="text" class="form-control form-control-sm lk-link" value="' + esc(it.link) + '" placeholder="https://" ' + ro + '>')
            + itemField('打开方式', '<select class="form-select form-select-sm lk-target" ' + dis + '>'
                + '<option value="_self"' + (target === '_self' ? ' selected' : '') + '>当前窗口</option>'
                + '<option value="_blank"' + (target === '_blank' ? ' selected' : '') + '>新窗口</option>'
                + '</select>')
            + itemField('生效时间段', '<input type="text" class="form-control form-control-sm lk-time" value="' + esc(it.start_time ? it.start_time + '~' + (it.end_time || '') : '') + '" placeholder="开始~结束，留空长期有效" ' + ro + '>')
            + itemField('描述', '<input type="text" class="form-control form-control-sm lk-desc" value="' + esc(it.desc) + '" placeholder="可选，留空不显示" ' + ro + '>', true)
            + '</div>'
            + '<div class="lk-item-side">'
            + '<div class="form-check form-switch mb-0" title="启用该条目"><input type="checkbox" class="form-check-input lk-status" ' + checked + ' ' + dis + '><label class="form-check-label small text-muted">启用</label></div>'
            + (perms.edit ? '<button type="button" class="lk-del-row" onclick="lkRemoveItem(' + idx + ')" title="移除该条目"><i class="fa fa-trash"></i></button>' : '')
            + '</div>'
            + '</div>';
        return html;
    }

    function itemField(label, control, wide) {
        return '<div class="lk-field' + (wide ? ' lk-field-wide' : '') + '">'
            + '<label class="lk-field-label">' + label + '</label>'
            + control
            + '</div>';
    }

    function previewSrc(v) {
        v = String(v == null ? '' : v).trim();
        if (!v) return '';
        if (/^(https?:)?\/\//i.test(v) || v.charAt(0) === '/') return v;
        return '/' + v.replace(/^\.?\//, '');
    }

    function syncPreview(tr) {
        if (!tr) return;
        var input = tr.querySelector('.lk-img');
        var thumb = tr.querySelector('.lk-img-thumb');
        if (!input || !thumb) return;
        var img = thumb.querySelector('img');
        input.title = input.value.trim();

        var src = previewSrc(input.value);
        if (!src) {
            thumb.classList.add('is-empty');
            thumb.removeAttribute('title');
            img.removeAttribute('src');
            return;
        }
        thumb.classList.remove('is-empty');
        thumb.setAttribute('title', '点击查看原图');
        img.onerror = function () {
            thumb.classList.add('is-empty');
            thumb.removeAttribute('title');
            this.removeAttribute('src');
        };
        if (img.getAttribute('src') !== src) img.src = src;
    }

    function syncPreviews() {
        document.querySelectorAll('#lkItems .lk-item-row').forEach(syncPreview);
    }

    var lkItemsBody = document.getElementById('lkItems');
    lkItemsBody.addEventListener('input', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('lk-img')) {
            syncPreview(e.target.closest('.lk-item-row'));
        }
    });
    lkItemsBody.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('lk-img')) {
            syncPreview(e.target.closest('.lk-item-row'));
        }
    });
    lkItemsBody.addEventListener('click', function (e) {
        var thumb = e.target && e.target.closest ? e.target.closest('.lk-img-thumb') : null;
        if (!thumb || thumb.classList.contains('is-empty')) return;
        var img = thumb.querySelector('img');
        if (img && img.getAttribute('src')) window.open(img.src, '_blank');
    });

    function bindPickers() {
        document.querySelectorAll('#lkItems .lk-pick').forEach(function (btn) {
            btn.onclick = function () {
                var target = btn.getAttribute('data-target');
                if (window.Zap && typeof window.Zap.finder === 'function') {
                    if (window.zapFinder && typeof window.zapFinder.dispose === 'function') {
                        try { window.zapFinder.dispose(); } catch (e) {}
                        window.zapFinder = null;
                    }
                    window.Zap.finder({target: '#' + target, size: 'original', path: '', title: '选择图片'});
                } else {
                    var input = document.getElementById(target);
                    var url = prompt('请输入图片路径', input.value);
                    if (url !== null) {
                        input.value = url;
                        syncPreview(input.closest('.lk-item-row'));
                    }
                }
            };
        });
    }

    window.lkAddItem = function () {
        if (!perms.edit) { return; }
        if (!current) {
            Swal.fire({icon:'info', title:'请先新增一个分组', confirmButtonColor:'#0d6efd'});
            return;
        }
        collectCurrent();
        if (!items[current]) items[current] = [];
        items[current].push({});
        renderItemsWithCurrent();
    };
    window.lkRemoveItem = function (idx) {
        if (!perms.edit) { return; }
        collectCurrent();
        (items[current] || []).splice(idx, 1);
        renderItemsWithCurrent();
    };

    function collectCurrent() {
        if (!current || !perms.edit) return;
        var rows = [];
        document.querySelectorAll('#lkItems .lk-item-row').forEach(function (el) {
            var time = (el.querySelector('.lk-time').value || '').trim();
            var parts = time.split('~');
            rows.push({
                img_path: el.querySelector('.lk-img').value.trim(),
                title:    el.querySelector('.lk-title').value.trim(),
                link:     el.querySelector('.lk-link').value.trim(),
                target:   el.querySelector('.lk-target').value,
                start_time: (parts[0] || '').trim(),
                end_time:   (parts[1] || '').trim(),
                status:   el.querySelector('.lk-status').checked ? '1' : '0',
                desc:     (el.querySelector('.lk-desc').value || '').trim()
            });
        });
        items[current] = rows;
        var g = groupBy(current);
        if (g) {
            g.type = document.getElementById('lkGroupType').value;
            g.status = document.getElementById('lkGroupStatus').checked ? '1' : '0';
        }
    }

    function getAddGroupModal() {
        if (!window.bootstrap || !bootstrap.Modal) return null;
        if (!window.__lkAddGroupModal) {
            var el = document.getElementById('lkAddGroupModal');
            if (!el) return null;
            window.__lkAddGroupModal = bootstrap.Modal.getOrCreateInstance(el);
        }
        return window.__lkAddGroupModal;
    }

    window.lkAddGroup = function () {
        if (!perms.edit) { return; }
        var addGroupModal = getAddGroupModal();
        if (!addGroupModal) { return; }
        document.getElementById('lkGroupNameInput').value = '';
        document.getElementById('lkGroupCodeInput').value = '';
        document.getElementById('lkGroupTypeInput').value = 'link';
        var err = document.getElementById('lkGroupErr');
        err.style.display = 'none';
        err.textContent = '';
        addGroupModal.show();
        setTimeout(function () { document.getElementById('lkGroupNameInput').focus(); }, 200);
    };

    function lkSubmitAddGroup() {
        var nameInput = document.getElementById('lkGroupNameInput');
        var codeInput = document.getElementById('lkGroupCodeInput');
        var typeInput = document.getElementById('lkGroupTypeInput');
        var err = document.getElementById('lkGroupErr');
        var name = nameInput.value.trim();
        var code = codeInput.value.trim();
        var type = typeInput.value;

        if (!name) {
            err.textContent = '请输入分组名称';
            err.style.display = 'block';
            nameInput.focus();
            return;
        }
        if (code && !/^[a-z0-9_]{1,40}$/.test(code)) {
            err.textContent = 'code 只能包含小写字母、数字、下划线';
            err.style.display = 'block';
            codeInput.focus();
            return;
        }
        err.style.display = 'none';

        var btn = document.getElementById('lkGroupSubmitBtn');
        btn.disabled = true;
        btn.textContent = '添加中…';
        collectCurrent();
        jQuery.post(urls.addGroup, {name: name, type: type, code: code}, function (res) {
            if (res.code !== 0) {
                err.textContent = res.msg || '添加失败';
                err.style.display = 'block';
                return;
            }
            var m = getAddGroupModal();
            if (m) m.hide();
            groups.push(res.data);
            items[res.data.code] = [];
            current = res.data.code;
            lkRenderGroups();
            window.lkSelect(current);
            ZapToast.alert('分组已添加', {bgColor: bgSuccess});
        }, 'json').fail(function () {
            err.textContent = '网络错误，请重试';
            err.style.display = 'block';
        }).always(function () {
            btn.disabled = false;
            btn.textContent = '确定添加';
        });
    }

    document.getElementById('lkGroupSubmitBtn').addEventListener('click', lkSubmitAddGroup);
    ['lkGroupNameInput', 'lkGroupCodeInput'].forEach(function (id) {
        document.getElementById(id).addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); lkSubmitAddGroup(); }
        });
    });

    window.lkRemoveGroup = function () {
        if (!current || !perms.delete) return;
        var curCode = current;
        Swal.fire({
            title: '删除该分组及其全部条目？',
            text: '删除后前台对应位置将不再有内容，此操作立即生效。',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '确认删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            jQuery.post(urls.removeGroup, {code: curCode}, function (res) {
                if (res.code !== 0) {
                    ZapToast.alert(res.msg || '删除失败', {bgColor: bgDanger});
                    return;
                }
                groups = groups.filter(function (g){ return g.code !== curCode; });
                delete items[curCode];
                current = groups.length ? groups[0].code : null;
                lkRenderGroups();
                if (current) {
                    window.lkSelect(current);
                } else {
                    renderCurMeta(null);
                    document.getElementById('lkItems').innerHTML = '<div class="lk-empty text-muted text-center py-4">请先新增一个分组。</div>';
                }
                ZapToast.alert('分组已删除', {bgColor: bgSuccess});
            }, 'json').fail(function () {
                ZapToast.alert('删除请求失败，请重试', {bgColor: bgDanger});
            });
        });
    };

    window.lkSave = function () {
        if (!perms.edit || savingAll) return;
        collectCurrent();
        savingAll = true;
        var $btn = $('#lkSaveAllBtn');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>保存中…');
        jQuery.ajax({
            url: urls.save,
            method: 'POST',
            dataType: 'json',
            data: { groups: groups, items: items }
        }).done(function (res) {
            if (res.code === 0) {
                ZapToast.alert('保存成功', {bgColor: bgSuccess});
                setTimeout(function () { Zap.reload(); }, 400);
            } else {
                ZapToast.alert(res.msg || '保存失败', {bgColor: bgDanger});
            }
        }).fail(function () {
            ZapToast.alert('保存请求失败，请重试', {bgColor: bgDanger});
        }).always(function () {
            savingAll = false;
            $btn.prop('disabled', false).html('<i class="fa fa-save me-1"></i>保存全部');
        });
    };

    lkRenderGroups();
    if (current) {
        current = null;
        window.lkSelect(groups.length ? groups[0].code : null);
    }
})();
</script>
