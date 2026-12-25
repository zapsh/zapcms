<?php

use zap\facades\Url;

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
    padding: .7rem 1rem; margin-bottom: .9rem;
    background: rgba(13, 110, 253, .045); border: 1px solid rgba(13, 110, 253, .14); border-radius: .85rem;
}
.lk-top-tip { font-size: .8rem; color: var(--bs-body-color); line-height: 1.55; }
.lk-top-tip > span { color: var(--bs-secondary-color); }
.lk-top-tip code { font-size: .76rem; color: #0d6efd; background: rgba(13, 110, 253, .09); padding: .1rem .4rem; border-radius: .35rem; }
.lk-dirty-pill {
    display: none; align-items: center; gap: .35rem; padding: .26rem .65rem; border-radius: 999px;
    font-size: .75rem; font-weight: 500; background: rgba(255, 193, 7, .14); color: #b8860b;
}
.lk-dirty-pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.lk-dirty-pill.is-show { display: inline-flex; }
[data-bs-theme="dark"] .lk-dirty-pill { color: #f5c842; }

.lk-panel.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .03); background: var(--bs-body-bg); overflow: hidden; }
.lk-card-head { display: flex; align-items: center; flex-wrap: wrap; gap: .65rem; padding: .85rem 1.1rem; border-bottom: 1px solid var(--bs-border-color); }
.lk-card-title { display: flex; align-items: center; gap: .55rem; font-size: .92rem; font-weight: 600; color: var(--bs-emphasis-color); }
.lk-icon-box {
    width: 32px; height: 32px; border-radius: .55rem; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .86rem; color: #0d6efd; background: rgba(13, 110, 253, .1);
}
.lk-count-pill { display: inline-block; padding: .16rem .55rem; border-radius: 999px; font-size: .72rem; font-weight: 500; background: rgba(13, 110, 253, .1); color: #0d6efd; }
.lk-body { padding: .9rem 1.1rem 1rem; }

#lkGroups { display: flex; flex-direction: column; gap: .35rem; }
.lk-group-item {
    display: flex; align-items: center; gap: .65rem; width: 100%; text-align: left;
    padding: .58rem .65rem; border: 1px solid transparent; border-radius: .7rem;
    background: transparent; color: var(--bs-body-color); cursor: pointer;
    transition: background-color .15s ease, border-color .15s ease;
}
.lk-group-item:hover { background: rgba(13, 110, 253, .05); }
.lk-group-item.active { background: rgba(13, 110, 253, .09); border-color: rgba(13, 110, 253, .2); }
.lk-g-icon {
    width: 34px; height: 34px; border-radius: .55rem; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .85rem; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color);
}
.lk-group-item.active .lk-g-icon { background: rgba(13, 110, 253, .14); color: #0d6efd; }
.lk-g-info { flex: 1 1 auto; min-width: 0; }
.lk-g-name { display: block; font-size: .85rem; font-weight: 500; color: var(--bs-body-color); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.lk-group-item.active .lk-g-name { color: #0d6efd; font-weight: 600; }
.lk-g-code { display: block; font-family: var(--bs-font-monospace); font-size: .71rem; color: var(--bs-secondary-color); margin-top: .12rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.lk-g-side { display: flex; flex-direction: column; align-items: flex-end; gap: .25rem; flex-shrink: 0; }
.lk-gcnt { font-size: .7rem; padding: .08rem .45rem; border-radius: 999px; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }
.lk-group-item.active .lk-gcnt { background: rgba(13, 110, 253, .14); color: #0d6efd; font-weight: 600; }
.lk-off-tag { font-size: .67rem; color: var(--bs-secondary-color); }

.lk-head-left { display: flex; align-items: center; gap: .55rem; flex-wrap: wrap; min-width: 0; }
.lk-name-input {
    width: 190px; max-width: 100%; font-weight: 600; font-size: .92rem; color: var(--bs-emphasis-color);
    background: transparent; border-color: transparent; box-shadow: none; padding-left: .45rem;
}
.lk-name-input:hover, .lk-name-input:focus { background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-emphasis-color); }
.lk-name-input[readonly] { background: transparent !important; border-color: transparent !important; padding-left: 0; cursor: default; }
.lk-code-chip {
    display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .35rem .2rem .55rem;
    border-radius: 999px; background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color);
}
.lk-code-chip code { font-size: .74rem; color: var(--bs-body-color); }
.lk-copy-btn {
    border: 0; background: transparent; color: var(--bs-secondary-color); width: 22px; height: 22px;
    border-radius: 50%; font-size: .72rem; display: inline-flex; align-items: center; justify-content: center;
}
.lk-copy-btn:hover { background: rgba(13, 110, 253, .12); color: #0d6efd; }
.lk-right-head { flex-direction: column; align-items: stretch; gap: .65rem; }
.lk-right-head .lk-head-left { width: 100%; }
.lk-head-right { display: flex; align-items: center; flex-wrap: wrap; gap: .85rem; width: 100%; margin-left: 0; padding-top: .6rem; border-top: 1px dashed var(--bs-border-color); }
.lk-head-right #lkRemoveGroupBtn { margin-left: auto; }
.lk-type-select { width: auto; min-width: 136px; border-radius: 999px; background-color: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); font-size: .82rem; }
.lk-switch .form-check-input { cursor: pointer; }
.lk-switch .form-check-input:checked { background-color: #0d6efd; border-color: #0d6efd; }

.lk-subbar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem;
    margin-bottom: .8rem; padding-bottom: .7rem; border-bottom: 1px dashed var(--bs-border-color);
}
.lk-subbar-title { display: flex; align-items: center; gap: .5rem; font-size: .88rem; font-weight: 600; color: var(--bs-emphasis-color); }
.lk-subbar-hint { font-size: .76rem; color: var(--bs-secondary-color); }

.lk-items { display: flex; flex-direction: column; gap: .8rem; }
.lk-item-row {
    border: 1px solid var(--bs-border-color); border-radius: .8rem; background: var(--bs-body-bg);
    transition: border-color .15s ease, box-shadow .15s ease; overflow: hidden;
}
.lk-item-row:hover { border-color: rgba(13, 110, 253, .32); box-shadow: 0 3px 12px rgba(15, 23, 42, .04); }
.lk-item-row.is-off { background: color-mix(in srgb, var(--bs-body-bg) 85%, var(--bs-tertiary-bg)); }
.lk-item-bar {
    display: flex; align-items: center; justify-content: space-between; gap: .5rem;
    padding: .45rem .95rem; background: var(--bs-tertiary-bg); border-bottom: 1px solid var(--bs-border-color);
}
.lk-bar-left { display: flex; align-items: center; gap: .75rem; }
.lk-seq { font-size: .76rem; font-weight: 600; color: #0d6efd; background: rgba(13, 110, 253, .1); padding: .12rem .5rem; border-radius: 999px; font-variant-numeric: tabular-nums; }
.lk-state-pill { display: inline-flex; align-items: center; gap: .3rem; font-size: .74rem; color: #198754; }
.lk-state-pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.lk-state-pill.is-off { color: var(--bs-secondary-color); }
.lk-row-actions { display: flex; align-items: center; gap: .35rem; }
.lk-icon-btn {
    width: 28px; height: 28px; border: 1px solid transparent; border-radius: .45rem; background: transparent;
    color: var(--bs-secondary-color); font-size: .76rem; display: inline-flex; align-items: center; justify-content: center;
    transition: all .15s ease;
}
.lk-icon-btn:hover:not(:disabled) { background: var(--bs-body-bg); color: #0d6efd; border-color: var(--bs-border-color); }
.lk-icon-btn:disabled { opacity: .32; cursor: not-allowed; }
.lk-icon-btn.lk-del-row:hover { color: #dc3545; border-color: rgba(220, 53, 69, .35); background: rgba(220, 53, 69, .06); }

.lk-item-body { display: grid; grid-template-columns: 160px minmax(0, 1fr); gap: 1rem; padding: .9rem 1rem 1rem; align-items: start; }
.lk-img-thumb {
    position: relative; width: 100%; aspect-ratio: 16 / 10; border: 1px solid var(--bs-border-color); border-radius: .6rem;
    background: var(--bs-tertiary-bg); overflow: hidden; cursor: zoom-in;
}
.lk-img-thumb img { display: block; width: 100%; height: 100%; object-fit: contain; }
.lk-img-thumb.is-empty { border-style: dashed; cursor: default; display: flex; align-items: center; justify-content: center; }
.lk-img-thumb.is-empty img { display: none; }
.lk-img-empty { display: flex; flex-direction: column; align-items: center; gap: .25rem; color: var(--bs-secondary-color); font-size: .75rem; }
.lk-img-empty i { font-size: 1.3rem; opacity: .65; }
.lk-img-thumb.is-empty .lk-img-empty { display: flex; }
.lk-thumb-mask {
    position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .25rem;
    background: rgba(15, 23, 42, .58); color: #fff; font-size: .76rem; opacity: 0; transition: opacity .18s ease; pointer-events: none;
}
.lk-img-thumb.can-pick { cursor: pointer; }
.lk-img-thumb.can-pick:hover .lk-thumb-mask { opacity: 1; }
.lk-thumb-zoom {
    position: absolute; top: 6px; right: 6px; width: 25px; height: 25px; border-radius: 50%; border: 0;
    background: rgba(15, 23, 42, .55); color: #fff; font-size: .7rem; display: inline-flex; align-items: center; justify-content: center;
    opacity: 0; transition: opacity .18s ease; z-index: 2;
}
.lk-img-thumb:not(.is-empty):hover .lk-thumb-zoom { opacity: 1; }
.lk-thumb-zoom:hover { background: #0d6efd; }
.lk-item-media .input-group { margin-top: .5rem; border: 1px solid var(--bs-border-color); border-radius: .45rem; overflow: hidden; background: var(--bs-body-bg); flex-wrap: nowrap; }
.lk-item-media .input-group:focus-within { border-color: #86b7fe; }
.lk-item-media .input-group .form-control { border: 0 !important; border-radius: 0 !important; min-width: 0; font-size: .78rem; box-shadow: none !important; background: transparent !important; color: var(--bs-body-color); }
.lk-item-media .input-group .btn.lk-pick { flex-shrink: 0; background: transparent !important; color: var(--bs-secondary-color) !important; border: 0 !important; border-left: 1px solid var(--bs-border-color) !important; border-radius: 0 !important; padding: 0 .5rem !important; box-shadow: none !important; }
.lk-item-media .input-group .btn.lk-pick:hover { color: #0d6efd !important; background: rgba(13, 110, 253, .08) !important; }

.lk-item-fields { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: .6rem .8rem; align-content: start; }
.lk-field { min-width: 0; }
.lk-f-title { grid-column: span 5; }
.lk-f-link { grid-column: span 7; }
.lk-f-desc { grid-column: span 8; }
.lk-f-target { grid-column: span 4; }
.lk-f-time { grid-column: 1 / -1; }
.lk-field-label { display: block; margin-bottom: .25rem; font-size: .76rem; font-weight: 500; color: var(--bs-secondary-color); }
.lk-label-hint { font-weight: 400; font-size: .72rem; opacity: .85; margin-left: .25rem; }
.lk-item-row .form-control, .lk-item-row .form-select { background-color: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .5rem; font-size: .83rem; }
.lk-time-range { display: flex; align-items: center; flex-wrap: nowrap; gap: .5rem; }
.lk-time-range .form-control { width: auto; flex: 1 1 170px; min-width: 0; max-width: 224px; }
.lk-time-sep { font-size: .78rem; color: var(--bs-secondary-color); }
.lk-clear-time { border: 0; background: transparent; color: #0d6efd; font-size: .78rem; padding: .2rem .4rem; border-radius: .35rem; }
.lk-clear-time:hover { background: rgba(13, 110, 253, .08); }
.lk-time-hint { font-size: .74rem; color: var(--bs-secondary-color); }

.lk-empty { border: 1.5px dashed var(--bs-border-color); border-radius: .8rem; font-size: .85rem; background: transparent; padding: 2rem 1rem; text-align: center; }
.lk-add-bar {
    display: flex; align-items: center; justify-content: center; width: 100%; margin-top: .8rem; padding: .6rem;
    border: 1.5px dashed rgba(13, 110, 253, .35); border-radius: .75rem; background: rgba(13, 110, 253, .03);
    color: #0d6efd; font-size: .83rem; font-weight: 500; transition: all .15s ease;
}
.lk-add-bar:hover { background: rgba(13, 110, 253, .08); border-color: #0d6efd; }

#lkAddGroupModal .modal-content { border: 1px solid var(--bs-border-color); border-radius: 1rem; background: var(--bs-body-bg); overflow: hidden; }
#lkAddGroupModal .modal-header { border-bottom: 1px solid var(--bs-border-color) !important; }
#lkAddGroupModal .form-label { font-size: .85rem; font-weight: 500; }
#lkAddGroupModal .form-control, #lkAddGroupModal .form-select { border-radius: .5rem; background-color: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); }

@media (max-width: 1199.98px) {
    .lk-f-title, .lk-f-link { grid-column: span 6; }
    .lk-f-desc { grid-column: span 7; }
    .lk-f-target { grid-column: span 5; }
}
@media (max-width: 991.98px) {
    .lk-item-body { grid-template-columns: 1fr; }
    .lk-item-media { max-width: 260px; }
}
@media (max-width: 575.98px) {
    .lk-f-title, .lk-f-link, .lk-f-desc, .lk-f-target { grid-column: 1 / -1; }
    .lk-time-range { flex-wrap: wrap; }
    .lk-time-range .form-control { flex: 1 1 150px; max-width: 100%; }
}
</style>

<div class="lk-top-bar">
    <div class="lk-top-tip">
        <i class="fa-solid fa-circle-info me-1" style="color:#0d6efd;"></i>
        <span>轮播分组用于大图位，文字/图标分组用于友情链接；前台通过 <code>ad_items('分组code')</code> 调用。</span>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="lk-dirty-pill" id="lkDirtyPill">有未保存的修改</span>
        <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" id="lkSaveAllBtn">
            <i class="fa-solid fa-floppy-disk me-1"></i>保存全部
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-3">
        <div class="lk-panel card mb-0">
            <div class="lk-card-head">
                <div class="lk-card-title">
                    <span class="lk-icon-box"><i class="fa-solid fa-folder-tree"></i></span>分组
                    <span class="lk-count-pill" id="lkGroupTotal">0</span>
                </div>
                <?php if ($canEdit): ?>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill ms-auto" id="lkAddGroupBtn">
                    <i class="fa-solid fa-plus me-1"></i>新增
                </button>
                <?php endif; ?>
            </div>
            <div class="lk-body">
                <div id="lkGroups"></div>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="lk-panel card">
            <div class="lk-card-head lk-right-head">
                <div class="lk-head-left">
                    <span class="lk-icon-box" id="lkGroupTypeIcon"><i class="fa-solid fa-images"></i></span>
                    <input type="text" class="form-control form-control-sm lk-name-input" id="lkGroupName"
                           maxlength="60" placeholder="分组名称" title="点击修改分组名称，保存全部后生效"
                           <?php echo $canEdit ? '' : 'readonly'; ?>>
                    <span class="lk-code-chip" id="lkCodeChip">
                        <code id="lkCurGroupCode"></code>
                        <button type="button" class="lk-copy-btn" id="lkCopyCallCode" title="复制前台调用代码">
                            <i class="fa-regular fa-copy"></i>
                        </button>
                    </span>
                </div>
                <div class="lk-head-right">
                    <div class="d-flex align-items-center gap-2">
                        <label class="mb-0 small" style="color:var(--bs-secondary-color);" for="lkGroupType">类型</label>
                        <select id="lkGroupType" class="form-select form-select-sm lk-type-select" <?php echo $canEdit ? '' : 'disabled'; ?>>
                            <?php foreach ($types as $k => $title): ?>
                            <option value="<?php echo e($k); ?>"><?php echo e($title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-check form-switch mb-0 lk-switch">
                        <input class="form-check-input" type="checkbox" id="lkGroupStatus" checked <?php echo $canEdit ? '' : 'disabled'; ?>>
                        <label class="form-check-label small" for="lkGroupStatus">启用分组</label>
                    </div>
                    <?php if ($canDelete): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" id="lkRemoveGroupBtn" title="删除该分组及其全部条目">
                        <i class="fa-regular fa-trash-can me-1"></i>删除分组
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="lk-body">
                <div class="lk-subbar">
                    <div class="lk-subbar-title">
                        条目列表
                        <span class="lk-count-pill" id="lkItemCountPill">共 0 条</span>
                        <span class="lk-subbar-hint" id="lkItemEnabledText"></span>
                    </div>
                    <div class="lk-subbar-hint">点击缩略图可直接从媒体库选图，使用右上角箭头调整顺序</div>
                </div>
                <div id="lkItems" class="lk-items"></div>
                <?php if ($canEdit): ?>
                <button type="button" class="lk-add-bar" data-lk-act="add-item">
                    <i class="fa-solid fa-plus me-1"></i>添加条目
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="lkAddGroupModal" tabindex="-1" aria-labelledby="lkAddGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h5 class="modal-title fs-6 fw-semibold" id="lkAddGroupModalLabel"><i class="fa-solid fa-folder-plus me-2" style="color:#0d6efd;"></i>新增分组</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3">
                <div class="mb-3">
                    <label class="form-label" for="lkGroupNameInput">分组名称 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="lkGroupNameInput" maxlength="60" placeholder="如：首页轮播 / 友情链接">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="lkGroupCodeInput">调用标识 code</label>
                    <input type="text" class="form-control font-monospace" id="lkGroupCodeInput" maxlength="40" placeholder="英文小写/数字/下划线；首页轮播请填 home_slide">
                    <div class="form-text small">留空自动生成；前台通过 <code>ad_items('code')</code> 调用，创建后不可修改。</div>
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
    'use strict';
    var groups = JSON.parse(JSON.stringify(window.__LK_DATA.groups || []));
    var items  = Object.assign({}, window.__LK_DATA.items || {});
    var urls   = window.__LK_URLS;
    var perms  = window.__LK_PERMS;
    var current = groups.length ? groups[0].code : null;
    var savingAll = false;
    var dirty = false;
    var imgIdSeq = 0;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }
    function toast(msg, bg) {
        if (window.ZapToast) {
            ZapToast.alert(msg, {bgColor: bg || bgSuccess, position: window.Toast_Pos_Center || undefined});
        }
    }
    function groupBy(code) {
        for (var i = 0; i < groups.length; i++) if (groups[i].code === code) return groups[i];
        return null;
    }
    function pad2(n) { return n < 10 ? '0' + n : String(n); }

    function toDatetimeLocal(v) {
        v = String(v == null ? '' : v).trim();
        if (!v) return '';
        if (/^\d+$/.test(v)) {
            var d = new Date(parseInt(v, 10) * 1000);
            if (isNaN(d.getTime())) return '';
            return pad2(d.getFullYear()) + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) + 'T' + pad2(d.getHours()) + ':' + pad2(d.getMinutes());
        }
        var m = v.match(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/);
        if (m) return m[1] + 'T' + m[2];
        if (/^\d{4}-\d{2}-\d{2}$/.test(v)) return v + 'T00:00';
        return '';
    }

    function fromDatetimeLocal(v) {
        v = String(v || '').trim().replace('T', ' ');
        if (!v) return '';
        return v.length === 16 ? v + ':00' : v;
    }

    function setDirty(flag) {
        dirty = flag;
        var el = document.getElementById('lkDirtyPill');
        if (el) el.classList.toggle('is-show', dirty && perms.edit);
    }

    function updateGroupMetaControlsState() {
        var has = !!current;
        var nameInput = document.getElementById('lkGroupName');
        if (nameInput) nameInput.disabled = !has;
        document.getElementById('lkGroupType').disabled = !has || !perms.edit;
        document.getElementById('lkGroupStatus').disabled = !has || !perms.edit;
        var delBtn = document.getElementById('lkRemoveGroupBtn');
        if (delBtn) delBtn.style.display = (has && perms.delete) ? '' : 'none';
        document.getElementById('lkCodeChip').style.display = has ? '' : 'none';
    }

    function lkRenderGroups() {
        var html = '';
        document.getElementById('lkGroupTotal').textContent = String(groups.length);
        if (!groups.length) {
            html = '<div class="text-center py-4 small" style="color:var(--bs-secondary-color);"><i class="fa-regular fa-folder-open d-block mb-2" style="font-size:1.5rem;"></i>暂无分组' + (perms.edit ? '<br>点击右上角「新增」创建' : '') + '</div>';
        }
        groups.forEach(function (g) {
            var cnt = (items[g.code] || []).length;
            var enabled = String(g.status) !== '0';
            var icon = g.type === 'slide' ? 'fa-images' : 'fa-link';
            html += '<button type="button" class="lk-group-item' + (g.code === current ? ' active' : '') + '" data-code="' + esc(g.code) + '">'
                + '<span class="lk-g-icon"><i class="fa-solid ' + icon + '"></i></span>'
                + '<span class="lk-g-info">'
                + '<span class="lk-g-name" title="' + esc(g.name) + '">' + esc(g.name || '未命名分组') + '</span>'
                + '<span class="lk-g-code">' + esc(g.code) + '</span>'
                + '</span>'
                + '<span class="lk-g-side"><span class="lk-gcnt">' + cnt + '</span>'
                + (!enabled ? '<span class="lk-off-tag">已停用</span>' : '')
                + '</span></button>';
        });
        document.getElementById('lkGroups').innerHTML = html;
    }

    function renderCurMeta(g) {
        document.getElementById('lkGroupName').value = g ? (g.name || '') : '';
        document.getElementById('lkCurGroupCode').textContent = g ? g.code : '';
        document.getElementById('lkGroupType').value = g ? (g.type || 'link') : 'link';
        document.getElementById('lkGroupStatus').checked = g ? String(g.status) !== '0' : false;
        syncGroupTypeIcon();
        updateGroupMetaControlsState();
    }

    function syncGroupTypeIcon() {
        var t = document.getElementById('lkGroupType').value;
        document.getElementById('lkGroupTypeIcon').innerHTML = '<i class="fa-solid ' + (t === 'slide' ? 'fa-images' : 'fa-link') + '"></i>';
    }

    function itemField(label, control, cls, hint) {
        return '<div class="lk-field ' + cls + '"><label class="lk-field-label">' + label + (hint ? ' <span class="lk-label-hint">' + hint + '</span>' : '') + '</label>' + control + '</div>';
    }

    function itemRow(it, idx, total) {
        it = it || {};
        var checked = String(it.status) !== '0';
        var target = it.target === '_blank' ? '_blank' : '_self';
        var ro = perms.edit ? '' : 'readonly';
        var dis = perms.edit ? '' : 'disabled';
        var imgDomId = 'lk_img_' + (++imgIdSeq);
        var stDomId = 'lk_st_' + imgDomId;
        var startVal = toDatetimeLocal(it.start_time);
        var endVal = toDatetimeLocal(it.end_time);

        var html = '<div class="lk-item-row' + (checked ? '' : ' is-off') + '" data-idx="' + idx + '">'
            + '<div class="lk-item-bar"><div class="lk-bar-left">'
            + '<span class="lk-seq">#' + (idx + 1) + '</span>'
            + '<div class="form-check form-switch mb-0 lk-switch">'
            + '<input class="form-check-input lk-status" type="checkbox" id="' + stDomId + '" ' + (checked ? 'checked' : '') + ' ' + dis + '>'
            + '<label class="form-check-label visually-hidden" for="' + stDomId + '">启用该条目</label>'
            + '</div>'
            + '<span class="lk-state-pill' + (checked ? '' : ' is-off') + '">' + (checked ? '启用中' : '已停用') + '</span>'
            + '</div>'
            + '<div class="lk-row-actions">'
            + '<button type="button" class="lk-icon-btn lk-act" data-act="up" title="上移"' + (idx === 0 ? ' disabled' : '') + '><i class="fa-solid fa-arrow-up"></i></button>'
            + '<button type="button" class="lk-icon-btn lk-act" data-act="down" title="下移"' + (idx >= total - 1 ? ' disabled' : '') + '><i class="fa-solid fa-arrow-down"></i></button>'
            + (perms.edit ? '<button type="button" class="lk-icon-btn lk-del-row lk-act" data-act="remove" title="移除该条目"><i class="fa-regular fa-trash-can"></i></button>' : '')
            + '</div></div>'
            + '<div class="lk-item-body">'
            + '<div class="lk-item-media">'
            + '<div class="lk-img-thumb is-empty' + (perms.edit ? ' can-pick' : '') + '" title="' + (perms.edit ? '点击从媒体库选择图片' : '') + '">'
            + '<img alt="">'
            + '<span class="lk-img-empty"><i class="fa-regular fa-image"></i><span>' + (perms.edit ? '点击选图' : '暂无图片') + '</span></span>'
            + '<div class="lk-thumb-mask"><i class="fa-solid fa-folder-open"></i><span>选择图片</span></div>'
            + '<button type="button" class="lk-thumb-zoom lk-act" data-act="preview" title="查看原图"><i class="fa-solid fa-magnifying-glass-plus"></i></button>'
            + '</div>'
            + '<div class="input-group input-group-sm">'
            + '<input type="text" id="' + imgDomId + '" class="form-control lk-img" value="' + esc(it.img_path) + '" placeholder="图片路径" title="' + esc(it.img_path) + '" ' + ro + '>'
            + (perms.edit ? '<button type="button" class="btn lk-pick lk-act" data-act="pick" data-target="' + imgDomId + '" title="从媒体库选择"><i class="fa-solid fa-folder-open"></i></button>' : '')
            + '</div></div>'
            + '<div class="lk-item-fields">'
            + itemField('标题', '<input type="text" class="form-control form-control-sm lk-title" value="' + esc(it.title) + '" placeholder="选填，图片标题或链接文字" ' + ro + '>', 'lk-f-title')
            + itemField('链接地址', '<input type="text" class="form-control form-control-sm lk-link" value="' + esc(it.link) + '" placeholder="https://... 或站内路径（如 /about）" ' + ro + '>', 'lk-f-link')
            + itemField('描述', '<input type="text" class="form-control form-control-sm lk-desc" value="' + esc(it.desc) + '" placeholder="选填，轮播副标题或链接说明" ' + ro + '>', 'lk-f-desc')
            + itemField('打开方式', '<select class="form-select form-select-sm lk-target" ' + dis + '>'
                + '<option value="_self"' + (target === '_self' ? ' selected' : '') + '>当前窗口打开</option>'
                + '<option value="_blank"' + (target === '_blank' ? ' selected' : '') + '>新窗口打开</option>'
                + '</select>', 'lk-f-target')
            + itemField('生效时间段', '<div class="lk-time-range">'
                + '<input type="datetime-local" class="form-control form-control-sm lk-start-time" value="' + esc(startVal) + '" title="开始生效时间（留空不限）" aria-label="生效开始时间" ' + ro + '>'
                + '<span class="lk-time-sep">至</span>'
                + '<input type="datetime-local" class="form-control form-control-sm lk-end-time" value="' + esc(endVal) + '" title="结束生效时间（留空长期有效）" aria-label="生效结束时间" ' + ro + '>'
                + (perms.edit ? '<button type="button" class="lk-clear-time lk-act" data-act="clear-time" title="清空起止时间">清空</button>' : '')
                + '</div>', 'lk-f-time', '支持起止日期时间选择，留空表示长期有效')
            + '</div></div></div>';
        return html;
    }

    function updateItemSummary() {
        var rows = items[current] || [];
        var activeCount = rows.filter(function (it) { return String(it.status) !== '0'; }).length;
        document.getElementById('lkItemCountPill').textContent = '共 ' + rows.length + ' 条';
        document.getElementById('lkItemEnabledText').textContent = rows.length ? '启用 ' + activeCount + ' 条' : '';
    }

    function renderItemsWithCurrent() {
        var rows = items[current] || [];
        var html = rows.map(function (it, i) { return itemRow(it, i, rows.length); }).join('');
        if (!html) {
            html = '<div class="lk-empty text-muted"><i class="fa-regular fa-rectangle-list d-block mb-2" style="font-size:1.7rem;opacity:.55;"></i>该分组暂无条目'
                + (perms.edit ? '<div class="mt-2 small">点击下方「添加条目」按钮创建第一个内容</div>' : '') + '</div>';
        }
        document.getElementById('lkItems').innerHTML = html;
        syncPreviews();
        lkRenderGroups();
        updateItemSummary();
    }

    function lkSelect(code) {
        if (code === current && document.getElementById('lkItems').children.length) return;
        if (code !== current && current) collectCurrent();
        current = code;
        renderCurMeta(groupBy(code));
        renderItemsWithCurrent();
    }

    function previewSrc(v) {
        v = String(v == null ? '' : v).trim();
        if (!v) return '';
        if (/^(https?:)?\/\//i.test(v) || v.charAt(0) === '/') return v;
        return '/' + v.replace(/^\.?\//, '');
    }

    function syncPreview(row) {
        if (!row) return;
        var input = row.querySelector('.lk-img');
        var thumb = row.querySelector('.lk-img-thumb');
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
        thumb.setAttribute('title', perms.edit ? '点击更换图片' : '点击查看原图');
        img.onerror = function () {
            thumb.classList.add('is-empty');
            img.removeAttribute('src');
        };
        if (img.getAttribute('src') !== src) img.src = src;
    }

    function syncPreviews() {
        document.querySelectorAll('#lkItems .lk-item-row').forEach(syncPreview);
    }

    function collectCurrent() {
        if (!current) return;
        var rows = [];
        document.querySelectorAll('#lkItems .lk-item-row').forEach(function (el) {
            rows.push({
                img_path: el.querySelector('.lk-img').value.trim(),
                title:    el.querySelector('.lk-title').value.trim(),
                link:     el.querySelector('.lk-link').value.trim(),
                target:   el.querySelector('.lk-target').value,
                start_time: fromDatetimeLocal(el.querySelector('.lk-start-time').value),
                end_time:   fromDatetimeLocal(el.querySelector('.lk-end-time').value),
                status:   el.querySelector('.lk-status').checked ? '1' : '0',
                desc:     (el.querySelector('.lk-desc').value || '').trim()
            });
        });
        items[current] = rows;
        updateItemSummary();
        var g = groupBy(current);
        if (g) {
            g.name = document.getElementById('lkGroupName').value.trim();
            g.type = document.getElementById('lkGroupType').value;
            g.status = document.getElementById('lkGroupStatus').checked ? '1' : '0';
        }
    }

    function openPicker(targetId) {
        if (!perms.edit) return;
        if (window.Zap && typeof window.Zap.finder === 'function') {
            if (window.zapFinder && typeof window.zapFinder.dispose === 'function') {
                try { window.zapFinder.dispose(); } catch (e) {}
                window.zapFinder = null;
            }
            window.Zap.finder({target: '#' + targetId, size: 'original', path: '', title: '选择图片'});
        } else {
            var input = document.getElementById(targetId);
            if (input) { input.focus(); toast('可直接在路径输入框填写图片地址', bgSuccess); }
        }
    }

    function addItem() {
        if (!perms.edit) return;
        if (!current) {
            Swal.fire({icon: 'info', title: '请先新增一个分组', confirmButtonColor: '#0d6efd', confirmButtonText: '知道了'});
            return;
        }
        collectCurrent();
        if (!items[current]) items[current] = [];
        items[current].push({status: '1', target: '_blank'});
        renderItemsWithCurrent();
        setDirty(true);
        var rows = document.querySelectorAll('#lkItems .lk-item-row');
        if (rows.length) {
            var last = rows[rows.length - 1];
            var t = last.querySelector('.lk-title');
            if (t) t.focus();
            last.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        }
    }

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
        jQuery.ajax({
            url: urls.addGroup,
            method: 'POST',
            dataType: 'json',
            data: {name: name, type: type, code: code}
        }).done(function (res) {
            if (res.code !== 0) {
                err.textContent = res.msg || '添加失败';
                err.style.display = 'block';
                return;
            }
            var m = window.bootstrap && bootstrap.Modal ? bootstrap.Modal.getOrCreateInstance(document.getElementById('lkAddGroupModal')) : null;
            if (m) m.hide();
            groups.push(res.data);
            items[res.data.code] = [];
            current = null;
            lkSelect(res.data.code);
            lkRenderGroups();
            if (dirty) toast('新分组已创建；其他分组的未保存修改请点击「保存全部」', bgSuccess);
            else toast('分组已添加', bgSuccess);
        }).fail(function () {
            err.textContent = '网络错误，请重试';
            err.style.display = 'block';
        }).always(function () {
            btn.disabled = false;
            btn.textContent = '确定添加';
        });
    }

    function lkSaveAll() {
        if (!perms.edit || savingAll) return;
        collectCurrent();
        for (var i = 0; i < groups.length; i++) {
            if (!String(groups[i].name || '').trim()) {
                lkSelect(groups[i].code);
                toast('分组名称不能为空，请补全后再保存', bgDanger);
                document.getElementById('lkGroupName').focus();
                return;
            }
        }
        for (var code in items) {
            var list = items[code] || [];
            for (var j = 0; j < list.length; j++) {
                var it = list[j];
                if (it.start_time && it.end_time && it.start_time > it.end_time) {
                    lkSelect(code);
                    toast('第 ' + (j + 1) + ' 条目的生效开始时间晚于结束时间，请检查', bgDanger);
                    return;
                }
            }
        }

        savingAll = true;
        var $btn = $('#lkSaveAllBtn');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>保存中…');
        jQuery.ajax({
            url: urls.save,
            method: 'POST',
            dataType: 'json',
            data: {groups: groups, items: items}
        }).done(function (res) {
            if (res.code === 0) {
                setDirty(false);
                toast('保存成功');
                setTimeout(function () { Zap.reload(); }, 400);
            } else {
                toast(res.msg || '保存失败', bgDanger);
            }
        }).fail(function () {
            toast('保存请求失败，请重试', bgDanger);
        }).always(function () {
            savingAll = false;
            $btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk me-1"></i>保存全部');
        });
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
        return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy') ? resolve() : reject(); } catch (e) { reject(e); }
            document.body.removeChild(ta);
        });
    }

    $(document).off('.lkPage')
        .on('click.lkPage', '#lkGroups .lk-group-item', function () {
            lkSelect(String($(this).data('code')));
        })
        .on('click.lkPage', '#lkSaveAllBtn', lkSaveAll)
        .on('click.lkPage', '#lkAddGroupBtn', function () {
            if (!perms.edit || !window.bootstrap) return;
            document.getElementById('lkGroupNameInput').value = '';
            document.getElementById('lkGroupCodeInput').value = '';
            document.getElementById('lkGroupTypeInput').value = 'link';
            var err = document.getElementById('lkGroupErr');
            err.style.display = 'none';
            err.textContent = '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('lkAddGroupModal')).show();
            setTimeout(function () { document.getElementById('lkGroupNameInput').focus(); }, 200);
        })
        .on('click.lkPage', '#lkGroupSubmitBtn', lkSubmitAddGroup)
        .on('keydown.lkPage', '#lkGroupNameInput, #lkGroupCodeInput', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); lkSubmitAddGroup(); }
        })
        .on('click.lkPage', '#lkRemoveGroupBtn', function () {
            if (!current || !perms.delete) return;
            var curCode = current;
            var curName = (groupBy(curCode) || {}).name || curCode;
            Swal.fire({
                title: '删除分组「' + curName + '」？',
                text: '将同时删除该分组下的全部条目，删除后立即生效（其它未保存的修改不受影响）。',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '确认删除',
                cancelButtonText: '取消',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then(function (r) {
                if (!r.isConfirmed) return;
                jQuery.ajax({url: urls.removeGroup, method: 'POST', dataType: 'json', data: {code: curCode}})
                    .done(function (res) {
                        if (res.code !== 0) {
                            toast(res.msg || '删除失败', bgDanger);
                            return;
                        }
                        groups = groups.filter(function (g) { return g.code !== curCode; });
                        delete items[curCode];
                        var nextCode = groups.length ? groups[0].code : null;
                        current = null;
                        if (nextCode) lkSelect(nextCode);
                        else {
                            renderCurMeta(null);
                            lkRenderGroups();
                            document.getElementById('lkItems').innerHTML = '<div class="lk-empty text-muted">暂无分组，请先点击左上角「新增」创建分组。</div>';
                            updateItemSummary();
                        }
                        toast('分组已删除');
                    })
                    .fail(function () { toast('删除请求失败，请重试', bgDanger); });
            });
        })
        .on('click.lkPage', '#lkCopyCallCode', function () {
            if (!current) return;
            var text = "ad_items('" + current + "')";
            copyText(text).then(function () {
                toast('已复制调用代码：' + text);
            }).catch(function () {
                toast('复制失败，调用代码为 ' + text, bgDanger);
            });
        })
        .on('input.lkPage', '#lkGroupName', function () {
            var g = groupBy(current);
            if (g) {
                g.name = $(this).val();
                lkRenderGroups();
            }
            setDirty(true);
        })
        .on('change.lkPage', '#lkGroupType, #lkGroupStatus', function () {
            if (!current) return;
            collectCurrent();
            lkRenderGroups();
            syncGroupTypeIcon();
            setDirty(true);
        })
        .on('input.lkPage', '#lkItems', function (e) {
            var t = e.target;
            if (!t || !t.classList) return;
            if (t.classList.contains('lk-img')) syncPreview(t.closest('.lk-item-row'));
            setDirty(true);
        })
        .on('change.lkPage', '#lkItems', function (e) {
            var t = e.target;
            if (!t || !t.classList) return;
            var row = t.closest('.lk-item-row');
            if (t.classList.contains('lk-img')) syncPreview(row);
            if (t.classList.contains('lk-status') && row) {
                var on = t.checked;
                row.classList.toggle('is-off', !on);
                var pill = row.querySelector('.lk-state-pill');
                if (pill) {
                    pill.classList.toggle('is-off', !on);
                    pill.textContent = on ? '启用中' : '已停用';
                }
            }
            collectCurrent();
            setDirty(true);
        })
        .on('click.lkPage', '#lkItems .lk-item-row', function (e) {
            var rowEl = $(this)[0];
            var actEl = $(e.target).closest('.lk-act')[0] || $(e.target).closest('.lk-img-thumb')[0];
            if (!actEl) return;
            var $actEl = $(actEl);
            var act = $actEl.data('act') || 'pick';

            if (act === 'preview') {
                e.preventDefault();
                var im = rowEl.querySelector('.lk-img-thumb img');
                if (im && im.getAttribute('src')) window.open(im.getAttribute('src'), '_blank');
                return;
            }
            if (act === 'pick') {
                e.preventDefault();
                if (perms.edit) {
                    var input = rowEl.querySelector('.lk-img');
                    if (input) openPicker(input.id);
                } else {
                    var img = rowEl.querySelector('.lk-img-thumb img');
                    if (img && img.getAttribute('src')) window.open(img.getAttribute('src'), '_blank');
                }
                return;
            }

            e.preventDefault();
            if (!perms.edit) return;
            var idx = parseInt(rowEl.getAttribute('data-idx'), 10);
            if (act === 'up' || act === 'down') {
                var dir = act === 'up' ? -1 : 1;
                var targetIdx = idx + dir;
                if (targetIdx < 0 || targetIdx >= (items[current] || []).length) return;
                collectCurrent();
                var tmp = items[current][idx];
                items[current][idx] = items[current][targetIdx];
                items[current][targetIdx] = tmp;
                renderItemsWithCurrent();
                setDirty(true);
            } else if (act === 'remove') {
                collectCurrent();
                (items[current] || []).splice(idx, 1);
                renderItemsWithCurrent();
                setDirty(true);
            } else if (act === 'clear-time') {
                rowEl.querySelector('.lk-start-time').value = '';
                rowEl.querySelector('.lk-end-time').value = '';
                collectCurrent();
                setDirty(true);
            }
        })
        .on('click.lkPage', '[data-lk-act="add-item"]', function (e) {
            e.preventDefault();
            addItem();
        });

    window.addEventListener('beforeunload', function (e) {
        if (dirty && perms.edit) { e.preventDefault(); e.returnValue = ''; }
    });

    var firstCode = groups.length ? groups[0].code : null;
    current = null;
    if (firstCode) lkSelect(firstCode);
    else {
        renderCurMeta(null);
        lkRenderGroups();
        document.getElementById('lkItems').innerHTML = '<div class="lk-empty text-muted">暂无分组' + (perms.edit ? '，请先点击左侧「新增」创建分组。' : '。') + '</div>';
        updateItemSummary();
    }
    setDirty(false);
})();
</script>
