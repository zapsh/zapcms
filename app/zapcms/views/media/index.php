<?php

IS_AJAX !== true && $this->layout('layouts/common');
/**
 * @var \zap\view\View $this
 * @var bool $can_delete
 * @var bool $can_upload
 */
$canUpload = !empty($can_upload);
$canDelete = !empty($can_delete);
$uploadExts = trim((string)option('upload.extensions', ''));
if ($uploadExts === '') {
    $uploadExts = 'jpg,jpeg,png,gif,webp,svg,bmp,ico,zip,rar,7z,tar,gz,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,md,csv,mp3,mp4,avi,mov,wmv,flv,webm,json,xml';
}
$uploadExtList = '.' . preg_replace('/[\s,]+/', '|.', $uploadExts);
$uploadMaxSize = max(1, (int)option('upload.max_size', 20));

$storageMode = \zapcms\services\storage\StorageManager::mode();
$hasCloud    = $storageMode === 'both' || \zapcms\services\storage\StorageManager::isCloud();
$defaultStorage = $hasCloud ? ($storageMode === 'both' ? 'local' : 'cloud') : '';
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

.media-panel {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15,23,42,.035);
    background: var(--bs-body-bg);
    overflow: hidden;
}
.media-card-head {
    padding: .9rem 1.15rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    flex-wrap: wrap;
    border-bottom: 1px solid var(--bs-border-color);
}
.media-card-foot {
    padding: .8rem 1.15rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    flex-wrap: wrap;
    border-top: 1px solid var(--bs-border-color);
}
.media-head-icon, .media-modal-icon {
    width: 32px;
    height: 32px;
    border-radius: .55rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #0d6efd;
    background: rgba(13,110,253,.1);
    flex-shrink: 0;
    font-size: .95rem;
}
.media-modal-icon { width: 28px; height: 28px; font-size: .85rem; }
.media-head-title { font-size: .92rem; font-weight: 600; color: var(--bs-emphasis-color); }
.media-count-pill {
    background: rgba(13,110,253,.09);
    color: #0d6efd;
    border-radius: 999px;
    font-size: .7rem;
    font-weight: 600;
    padding: .22rem .55rem;
    line-height: 1.2;
}
.media-segment {
    display: inline-flex;
    align-items: center;
    padding: .18rem;
    background: var(--bs-tertiary-bg);
    border-radius: 999px;
    border: 1px solid var(--bs-border-color);
}
.media-segment .btn {
    border: 0 !important;
    border-radius: 999px !important;
    background: transparent;
    color: var(--bs-secondary-color);
    font-size: .78rem;
    line-height: 1.5;
    padding: .2rem .65rem;
}
.media-segment .btn-check:checked + .btn {
    background: var(--bs-body-bg);
    color: #0d6efd;
    box-shadow: 0 1px 4px rgba(15,23,42,.08);
}
.media-search { width: 210px; max-width: 100%; }
.media-search .form-control {
    border-radius: 999px 0 0 999px !important;
    border-color: var(--bs-border-color);
    background: var(--bs-body-bg);
    color: var(--bs-body-color);
    box-shadow: none;
}
.media-search .btn {
    border-radius: 0 999px 999px 0 !important;
    border-color: var(--bs-border-color);
    border-left: 0;
    background: var(--bs-body-bg);
    color: #0d6efd;
    padding-left: .8rem;
    padding-right: .85rem;
}
.media-search .btn:hover { background: rgba(13,110,253,.08); }
.media-search .form-control:focus + .btn,
.media-search:focus-within { border-color: rgba(13,110,253,.45); }
#media-crumbs {
    font-size: .8rem;
    --bs-breadcrumb-divider-color: var(--bs-secondary-color);
    --bs-breadcrumb-item-active-color: var(--bs-emphasis-color);
}
#media-crumbs .breadcrumb-item a { color: #0d6efd; text-decoration: none; }
#media-crumbs .breadcrumb-item a:hover { text-decoration: underline; }
#media-crumbs .breadcrumb-item.active { color: var(--bs-emphasis-color); font-weight: 500; }

.media-panel > .media-upload-bar { flex: 0 0 auto; padding: 0 .9rem .8rem !important; }
.media-tree {
    flex: 1 1 auto !important;
    min-height: 12rem;
    padding: .5rem !important;
    border-top: 1px solid var(--bs-border-color);
    background: transparent;
}
.media-tree .tree-item {
    display: flex;
    align-items: center;
    gap: .35rem;
    padding: .36rem .5rem;
    border-radius: .5rem;
    cursor: pointer;
    user-select: none;
    white-space: nowrap;
    font-size: .83rem;
    line-height: 1.3;
    color: var(--bs-body-color);
    position: relative;
    transition: background-color .15s ease, color .15s ease;
}
.media-tree .tree-item:hover { background: rgba(13, 110, 253, 0.07); color: var(--bs-body-color); }
.media-tree .tree-item.active { background: rgba(13, 110, 253, 0.1); color: #0d6efd; font-weight: 600; }
.media-tree .tree-children {
    margin-left: .55rem;
    padding-left: .5rem;
    border-left: 1px solid var(--bs-border-color);
}
.media-tree .tree-children .tree-item::after {
    content: '';
    position: absolute;
    left: calc(-0.5rem - 1px);
    top: 50%;
    width: calc(0.5rem + 1px);
    height: 1px;
    background: var(--bs-border-color);
    pointer-events: none;
}
.media-tree .tree-toggle {
    width: .8rem;
    height: 1.1rem;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: var(--bs-secondary-color);
    font-size: .68rem;
}
.media-tree .tree-leaf-dot {
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: var(--bs-border-color);
}
.media-tree .tree-caret { transition: transform .2s ease; }
.media-tree .tree-caret.expanded { transform: rotate(90deg); }
.media-tree .tree-folder-icon { width: 1.05rem; flex-shrink: 0; text-align: center; color: #e8a33d; font-size: .88rem; }
.media-tree .tree-folder-icon.icon-root { color: #0d6efd; }
.media-tree .tree-item.active .tree-folder-icon { color: #0d6efd; }
.media-tree .tree-name { flex: 1 1 auto; min-width: 0; }
.media-tree .tree-badge {
    flex-shrink: 0;
    min-width: 1.35rem;
    padding: .12rem .38rem;
    border-radius: 999px;
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-size: .68rem;
    font-weight: 500;
    line-height: 1.2;
    text-align: center;
}
.media-tree .tree-item.active .tree-badge { background: rgba(13, 110, 253, 0.14); color: #0d6efd; }

.media-file-card {
    border: 1px solid var(--bs-border-color);
    border-radius: .75rem;
    background: var(--bs-body-bg);
    transition: border-color .15s ease, box-shadow .15s ease;
    overflow: hidden;
}
.media-file-card:hover { border-color: rgba(13, 110, 253, .42); box-shadow: 0 .4rem 1rem rgba(13, 110, 253, .08); }
.media-file-card.selected { border-color: #0d6efd !important; outline: 2px solid rgba(13,110,253,.2); outline-offset: -1px; }
.media-file-card .media-thumb {
    height: 124px;
    margin: .5rem .5rem 0;
    border-radius: .6rem;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: var(--bs-tertiary-bg);
    position: relative;
}
.media-file-card .media-thumb img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: .45rem; }
.media-type-icon {
    width: 54px;
    height: 54px;
    border-radius: .75rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(13,110,253,.09);
    color: #0d6efd;
    font-size: 1.6rem;
}
.media-dir-badge {
    position: absolute;
    bottom: .4rem;
    right: .4rem;
    background: rgba(13,110,253,.1);
    color: #0d6efd;
    border-radius: 999px;
    padding: .18rem .48rem;
    font-size: .68rem;
    line-height: 1.2;
}
.media-file-card .form-check { position: absolute; top: .75rem; left: .75rem; z-index: 2; }
.media-file-card .media-actions { position: absolute; top: .7rem; right: .7rem; z-index: 2; opacity: 0; transition: opacity 0.15s; display: flex; gap: .3rem; }
.media-file-card:hover .media-actions, .media-file-card:focus-within .media-actions { opacity: 1; }
@media (hover: none) { .media-file-card .media-actions { opacity: 1; } }
.btn-icon-soft {
    width: 30px;
    height: 30px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: .45rem;
    border: 1px solid rgba(13,110,253,.28);
    background: var(--bs-body-bg);
    color: #0d6efd;
    font-size: .78rem;
}
.btn-icon-soft:hover { background: rgba(13,110,253,.1); color: #0d6efd; border-color: rgba(13,110,253,.45); }
.media-soft-badge {
    display: inline-block;
    padding: .22rem .5rem;
    border-radius: 999px;
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-size: .72rem;
    font-weight: 500;
    line-height: 1.2;
}
.media-table-wrap { border: 1px solid var(--bs-border-color); border-radius: .75rem; overflow: hidden; }
.media-table-wrap .table { --bs-table-bg: transparent; --bs-table-color: var(--bs-body-color); color: var(--bs-body-color); }
.media-table-wrap thead th {
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    font-weight: 600;
    font-size: .76rem;
    border-bottom: 1px solid var(--bs-border-color);
    padding: .65rem .75rem;
}
.media-table-wrap tbody td { padding: .6rem .75rem; border-color: var(--bs-border-color); font-size: .82rem; color: var(--bs-body-color); }
.media-list-row:hover td { background: rgba(13, 110, 253, .05); }
.media-list-icon {
    width: 28px; height: 28px; border-radius: .45rem;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(13,110,253,.08); color: #0d6efd; margin-right: .5rem; flex-shrink: 0;
}

#mediaDropHint {
    pointer-events: none;
    border: 1px dashed rgba(13,110,253,.26);
    background: rgba(13,110,253,.05);
    color: var(--bs-secondary-color);
    border-radius: .65rem;
    font-size: .78rem;
    padding: .5rem .75rem;
}
#mediaDropHint i { color: #0d6efd; }
#media-progress { background-color: #0d6efd; }
#media-progress-wrap { background: rgba(13,110,253,.1); border-radius: 999px; overflow: hidden; }
#mediaContent.highlight {
    outline: 2px dashed #0d6efd;
    outline-offset: -4px;
    background: rgba(13,110,253,.06);
    border-radius: .75rem;
}
.media-tree-ctx { position: fixed !important; z-index: 2000 !important; display: none; min-width: 176px; padding: .35rem 0; border-radius: .65rem; }
.media-tree-ctx .dropdown-item { display: flex; align-items: center; gap: .55rem; padding: .4rem .85rem; font-size: .85rem; cursor: pointer; }
.media-tree-ctx .dropdown-item i { width: 1rem; text-align: center; }
.media-tree-ctx .dropdown-item.disabled { opacity: .4; pointer-events: none; }

#mkdirModal .modal-content, #renameModal .modal-content, #moveModal .modal-content, #previewModal .modal-content {
    border-radius: 1rem;
    border: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg);
}
.media-modal-foot .btn, .zap-media-modal .modal-footer .btn {
    border-radius: 999px !important;
    padding-left: .95rem !important;
    padding-right: .95rem !important;
}
.media-preview-stage { background: #0f172a; border-radius: .75rem; padding: .75rem; }
#mediaDeleteModal .modal-content, #mediaTreeDeleteModal .modal-content {
    border-radius: 1rem !important;
    border: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg);
}
#mediaDeleteModal .modal-header, #mediaTreeDeleteModal .modal-header { background: var(--bs-body-bg); }
#mediaDeleteModal .modal-title, #mediaTreeDeleteModal .modal-title { font-size: 1rem; font-weight: 600; color: var(--bs-emphasis-color); }
#mediaDeleteModal .modal-footer, #mediaTreeDeleteModal .modal-footer { border-top: 0; }
#mediaDeleteModal .modal-footer .btn, #mediaTreeDeleteModal .modal-footer .btn {
    border-radius: 999px !important;
    padding-left: .95rem !important;
    padding-right: .95rem !important;
}
</style>

<div class="row g-3">
    <div class="col-lg-3">
        <div class="card media-panel h-100 mb-0">
            <div class="media-card-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="media-head-icon"><i class="fa-solid fa-folder-tree"></i></span>
                    <span class="media-head-title">目录</span>
                </div>
                <button type="button" id="btn-mkdir" class="btn btn-outline-primary btn-sm rounded-pill py-1 px-2" title="新建文件夹">
                    <i class="fa-solid fa-folder-plus me-1"></i>新建
                </button>
            </div>
            <div class="card-body media-upload-bar">
                <input type="file" id="mediaUploadInput" multiple accept="<?php echo e($uploadExtList); ?>" style="display:none;">
                <button type="button" id="btn-upload" class="btn btn-primary btn-sm rounded-pill w-100 py-2 <?php echo $canUpload ? '' : 'd-none'; ?>">
                    <i class="fa-solid fa-upload me-1"></i>上传文件
                </button>
            </div>
            <div class="card-body overflow-auto media-tree" id="media-tree" style="max-height: 64vh;"></div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="card media-panel mb-0">
            <div class="media-card-head">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="media-head-icon"><i class="fa-solid fa-images"></i></span>
                    <span class="media-head-title">文件浏览</span>
                    <?php if ($hasCloud): ?>
                    <div class="media-segment ms-1" role="group" aria-label="存储切换">
                        <input type="radio" class="btn-check" name="media-storage" id="storage-cloud"
                               <?php echo $defaultStorage === 'cloud' ? 'checked' : ''; ?>>
                        <label class="btn" for="storage-cloud" title="管理云端存储">
                            <i class="fa-solid fa-cloud me-1"></i>云端
                        </label>
                        <input type="radio" class="btn-check" name="media-storage" id="storage-local"
                               <?php echo $defaultStorage === 'local' ? 'checked' : ''; ?>>
                        <label class="btn" for="storage-local" title="管理服务器本地存储">
                            <i class="fa-solid fa-hard-drive me-1"></i>本地
                        </label>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="ms-auto d-flex align-items-center flex-wrap gap-2">
                    <div class="input-group input-group-sm media-search">
                        <input type="text" class="form-control" id="media-search" placeholder="搜索文件名...">
                        <button class="btn" type="button" id="btn-search" title="搜索"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                    <div class="media-segment" role="group" aria-label="视图切换">
                        <input type="radio" class="btn-check" name="media-view" id="view-grid" checked>
                        <label class="btn" for="view-grid" title="网格视图"><i class="fa-solid fa-table-cells-large"></i></label>
                        <input type="radio" class="btn-check" name="media-view" id="view-list">
                        <label class="btn" for="view-list" title="列表视图"><i class="fa-solid fa-list"></i></label>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center p-0" style="width:30px;height:30px;" id="btn-refresh" title="刷新">
                        <i class="fa-solid fa-rotate"></i>
                    </button>
                </div>
                <nav aria-label="breadcrumb" class="w-100 pt-1">
                    <ol class="breadcrumb mb-0" id="media-crumbs"></ol>
                </nav>
            </div>

            <div class="card-body p-3" id="mediaDropZone">
                <div id="mediaDropHint" class="text-center mb-3">
                    <i class="fa-solid fa-cloud-arrow-up me-1"></i>
                    <?php echo $canUpload ? '支持拖拽文件或整个文件夹到此处上传，也可点击「上传文件」选择' : '当前目录文件浏览'; ?>
                </div>
                <div class="progress mb-2 d-none" style="height: 4px;" id="media-progress-wrap">
                    <div class="progress-bar" id="media-progress" style="width: 0%;"></div>
                </div>
                <div id="mediaContent"></div>
            </div>

            <div class="media-card-foot">
                <span class="small" style="color: var(--bs-secondary-color);" id="media-count">加载中...</span>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" id="btn-move" disabled>
                        <i class="fa-solid fa-arrow-right-arrow-left me-1"></i>移动
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill" id="btn-download" disabled>
                        <i class="fa-solid fa-download me-1"></i>下载
                    </button>
                    <?php if ($canDelete): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" id="btn-delete" disabled>
                        <i class="fa-solid fa-trash-can me-1"></i>删除
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="mkdirModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sm">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h6 class="modal-title d-flex align-items-center gap-2">
                    <span class="media-modal-icon"><i class="fa-solid fa-folder-plus"></i></span>新建文件夹
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-3">
                <input type="text" class="form-control rounded-3" id="mkdir-name" placeholder="如：test1/test2/test3">
                <div class="form-text">支持多级目录，用 <code>/</code> 分隔，例如 <code>test1/test2/test3</code></div>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4 media-modal-foot">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary btn-sm" id="btn-mkdir-ok">创建</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="renameModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sm">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h6 class="modal-title d-flex align-items-center gap-2">
                    <span class="media-modal-icon"><i class="fa-solid fa-pen"></i></span>重命名
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-3">
                <input type="text" class="form-control rounded-3" id="rename-name" placeholder="新名称">
                <div class="form-text mt-2" id="rename-old"></div>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4 media-modal-foot">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary btn-sm" id="btn-rename-ok">保存</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="moveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h6 class="modal-title d-flex align-items-center gap-2">
                    <span class="media-modal-icon"><i class="fa-solid fa-arrow-right-arrow-left"></i></span>移动到目录
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-3">
                <select class="form-select rounded-3" id="move-target" size="8"></select>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4 media-modal-foot">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary btn-sm" id="btn-move-ok">移动</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pt-4 pb-0 px-4">
                <h6 class="modal-title d-flex align-items-center gap-2 text-truncate" style="min-width:0;">
                    <span class="media-modal-icon"><i class="fa-solid fa-eye"></i></span>
                    <span id="preview-title" class="text-truncate"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body text-center px-4 pt-3 pb-3">
                <div class="media-preview-stage">
                    <img src="" id="preview-img" class="img-fluid rounded-3" style="max-height: 68vh;" alt="预览">
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4 justify-content-center media-modal-foot">
                <a href="#" id="preview-original" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
                    <i class="fa-solid fa-up-right-from-square me-1"></i>新窗口打开
                </a>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="preview-copy">
                    <i class="fa-solid fa-link me-1"></i>复制链接
                </button>
            </div>
        </div>
    </div>
</div>

<div id="mediaTreeContextMenu" class="dropdown-menu media-tree-ctx" role="menu">
    <button type="button" class="dropdown-item" data-act="create" role="menuitem">
        <i class="fa-solid fa-folder-plus"></i>在此新建文件夹</button>
    <button type="button" class="dropdown-item" data-act="rename" role="menuitem">
        <i class="fa-solid fa-pen"></i>重命名</button>
    <div class="dropdown-divider"></div>
    <button type="button" class="dropdown-item text-danger" data-act="delete" role="menuitem">
        <i class="fa-solid fa-trash-can"></i>删除</button>
    <div class="dropdown-divider"></div>
    <button type="button" class="dropdown-item" data-act="refresh" role="menuitem">
        <i class="fa-solid fa-rotate"></i>刷新目录树</button>
</div>

<script>
(function ($) {
    'use strict';

    $(function () {
        Zap.EnableToolTip();

        const MediaApi = {
            browse: '<?php echo url_action('Media@browse'); ?>',
            tree: '<?php echo url_action('Media@tree'); ?>',
            createDir: '<?php echo url_action('Media@createDir'); ?>',
            rename: '<?php echo url_action('Media@rename'); ?>',
            delete: '<?php echo url_action('Media@delete'); ?>',
            move: '<?php echo url_action('Media@move'); ?>',
            upload: '<?php echo url_action('Upload@file'); ?>'
        };
        const canUpload = <?php echo $canUpload ? 'true' : 'false'; ?>;
        const canDelete = <?php echo $canDelete ? 'true' : 'false'; ?>;

        const media = {
            path: '',
            search: '',
            view: 'grid',
            storage: '<?php echo $defaultStorage; ?>',
            dirs: [],
            files: [],
            selected: new Set(),
            actionPath: null
        };

        function notify(msg, bgColor) {
            ZapToast.alert(msg, {bgColor: bgColor, position: Toast_Pos_Center});
        }

        function showBsModal(id) {
            const el = document.getElementById(id);
            if (el) bootstrap.Modal.getOrCreateInstance(el).show();
        }

        function hideBsModal(id) {
            const el = document.getElementById(id);
            if (el) bootstrap.Modal.getOrCreateInstance(el).hide();
        }

        function renderTree(nodes, container) {
            container.empty();
            appendTreeItem({name: '根目录', path: '', count: 0, children: nodes}, container);
        }

        function appendTreeItems(nodes, container) {
            nodes.forEach(function (node) {
                appendTreeItem(node, container);
            });
        }

        function appendTreeItem(node, container) {
            const hasChildren = node.children && node.children.length > 0;
            const isRoot = node.path === '';
            const isActive = media.path === node.path;
            const isAncestor = !isActive && node.path !== '' && media.path.indexOf(node.path + '/') === 0;
            const expandedInit = isRoot || isAncestor;
            const iconCls = isRoot ? 'fa-house icon-root' : (expandedInit ? 'fa-folder-open' : 'fa-folder');

            const $label = $('<span class="tree-name text-truncate">')
                .text(node.name)
                .attr('title', node.name);
            const item = $('<div>')
                .addClass('tree-item' + (isActive ? ' active' : ''))
                .attr('data-path', node.path)
                .attr('data-name', isRoot ? '' : node.name)
                .append(
                    $('<span class="tree-toggle">').html(
                        hasChildren
                            ? '<i class="fa-solid fa-chevron-right tree-caret' + (expandedInit ? ' expanded' : '') + '"></i>'
                            : '<span class="tree-leaf-dot"></span>'
                    ),
                    $('<i class="tree-folder-icon fa-solid ' + iconCls + '"></i>'),
                    $label,
                    node.count > 0 ? $('<span class="tree-badge">').text(node.count) : ''
                );

            const childrenBox = $('<div class="tree-children">');
            if (!expandedInit) childrenBox.hide();
            if (hasChildren) {
                appendTreeItems(node.children, childrenBox);
            }
            container.append($('<div class="tree-node">').append(item, childrenBox));

            item.on('click.mediaTreeItem', function (e) {
                e.stopPropagation();
                if (media.path === node.path) {
                    if (hasChildren) {
                        const expanded = childrenBox.is(':visible');
                        childrenBox.toggle(150);
                        item.find('.tree-caret').toggleClass('expanded', !expanded);
                        item.find('.tree-folder-icon').toggleClass('fa-folder-open', !expanded).toggleClass('fa-folder', expanded);
                    }
                    return;
                }
                media.path = node.path;
                media.search = '';
                $('#media-search').val('');
                media.selected.clear();
                $('#media-tree .tree-item').removeClass('active');
                item.addClass('active');
                loadBrowse();
            });
            item.find('.tree-toggle').on('click.mediaTreeToggle', function (e) {
                e.stopPropagation();
                if (hasChildren) {
                    childrenBox.toggle(150);
                    const expanded = childrenBox.is(':visible');
                    item.find('.tree-caret').toggleClass('expanded', expanded);
                    item.find('.tree-folder-icon').toggleClass('fa-folder-open', expanded).toggleClass('fa-folder', !expanded);
                }
            });
        }

        function syncTreeActive() {
            $('#media-tree .tree-item').each(function () {
                const $item = $(this);
                const path = String($item.attr('data-path') || '');
                const isActive = path === media.path;
                $item.toggleClass('active', isActive);
                if (!isActive && path !== '' && media.path.indexOf(path + '/') === 0) {
                    const $children = $item.parent().children('.tree-children');
                    if ($children.length && !$children.is(':visible')) {
                        $children.show();
                        $item.find('.tree-caret').addClass('expanded');
                        $item.find('.tree-folder-icon').addClass('fa-folder-open').removeClass('fa-folder');
                    }
                }
            });
            const $tree = $('#media-tree');
            const $active = $tree.find('.tree-item.active');
            if ($active.length) {
                const treeTop = $tree.offset().top;
                const activeTop = $active.offset().top;
                if (activeTop < treeTop || activeTop > treeTop + $tree.height()) {
                    $tree.scrollTop($tree.scrollTop() + (activeTop - treeTop) - $tree.height() / 2);
                }
            }
        }

        function expandTreeTo(path) {
            const targets = [''];
            let acc = '';
            String(path || '').split('/').filter(Boolean).forEach(function (seg) {
                acc = acc ? acc + '/' + seg : seg;
                targets.push(acc);
            });
            $('#media-tree .tree-item').each(function () {
                const $item = $(this);
                if (targets.indexOf(String($item.attr('data-path') || '')) < 0) return;
                const $children = $item.parent().children('.tree-children');
                if ($children.length && $children.children().length && !$children.is(':visible')) {
                    $children.show();
                    $item.find('.tree-caret').addClass('expanded');
                    $item.find('.tree-folder-icon').addClass('fa-folder-open').removeClass('fa-folder');
                }
            });
        }

        function loadTree(after) {
            return $.getJSON(MediaApi.tree, {storage: media.storage}).done(function (data) {
                if (data && data.code === 0) {
                    renderTree(Array.isArray(data.data) ? data.data : [], $('#media-tree'));
                    syncTreeActive();
                    if (typeof after === 'function') after();
                } else {
                    notify(data && data.msg ? data.msg : '目录树加载失败', bgDanger);
                }
            }).fail(function () {
                notify('目录树请求失败，请检查网络后重试', bgDanger);
            });
        }

        function renderCrumbs() {
            const $crumbs = $('#media-crumbs').empty();
            $('<li class="breadcrumb-item active">根目录</li>').appendTo($crumbs);
            if (media.path !== '') {
                $crumbs.empty();
                $('<li class="breadcrumb-item"><a href="javascript:;" data-path=""></a></li>')
                    .find('a').text('根目录').end().appendTo($crumbs);
                const parts = media.path.split('/');
                let acc = '';
                parts.forEach(function (part, i) {
                    acc = acc === '' ? part : acc + '/' + part;
                    const last = i === parts.length - 1;
                    const li = $('<li>').addClass('breadcrumb-item' + (last ? ' active' : ''));
                    if (last) {
                        li.attr('aria-current', 'page').text(part);
                    } else {
                        li.append($('<a href="javascript:;">').attr('data-path', acc).text(part));
                    }
                    $crumbs.append(li);
                });
            }
        }

        $(document).off('click.mediaCrumb').on('click.mediaCrumb', '#media-crumbs a[data-path]', function (e) {
            e.preventDefault();
            media.path = String($(this).attr('data-path') || '');
            media.selected.clear();
            loadBrowse();
        });

        function makeCheckbox(name) {
            return $('<input type="checkbox" class="form-check-input media-check">').val(name);
        }

        function softButton(cls, icon, title) {
            return $('<button type="button">').addClass('btn-icon-soft ' + cls).attr('title', title)
                .append($('<i>').addClass(icon));
        }

        function renderContent() {
            renderCrumbs();
            const $content = $('#mediaContent').empty();
            const hasDirs = media.dirs.length > 0;
            const hasFiles = media.files.length > 0;

            if (!hasDirs && !hasFiles) {
                $content.append(
                    $('<div class="text-center py-5">').css('color', 'var(--bs-secondary-color)').append(
                        $('<i class="fa-solid fa-folder-open fa-3x d-block mb-3"></i>').css('color', 'rgba(13,110,253,.35)'),
                        $('<p class="mb-0 small">').text(media.search ? '未找到匹配的文件或文件夹' : '该目录为空')
                    )
                );
            } else if (media.view === 'grid') {
                const $row = $('<div class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 row-cols-xl-5 g-3"></div>');
                media.dirs.forEach(function (dir) {
                    const $check = makeCheckbox(dir.name).addClass('media-check');
                    const $card = $('<div class="media-file-card position-relative h-100 cursor-pointer">')
                        .attr({'data-type': 'dir', 'data-path': dir.path, 'data-name': dir.name});
                    const $thumb = $('<div class="media-thumb">').append(
                        $('<span class="media-type-icon"><i class="fa-solid fa-folder"></i></span>'),
                        $('<span class="media-dir-badge">').text(dir.count + ' 个文件')
                    );
                    $card.append(
                        $('<div class="form-check">').append($check),
                        $thumb,
                        $('<div class="p-2">').append(
                            $('<div class="text-truncate small fw-semibold px-1" style="color:var(--bs-body-color)">')
                                .text(dir.name).attr('title', dir.name)
                        )
                    );
                    $card.on('click', function (e) {
                        if ($(e.target).closest('.media-check').length) return;
                        media.path = dir.path;
                        media.selected.clear();
                        loadBrowse();
                    });
                    $check.on('change', function () {
                        if ($(this).is(':checked')) {
                            media.selected.add(dir.path);
                            $card.addClass('selected');
                        } else {
                            media.selected.delete(dir.path);
                            $card.removeClass('selected');
                        }
                        updateActions();
                    });
                    $row.append($('<div class="col"></div>').append($card));
                });

                media.files.forEach(function (file) {
                    const $check = makeCheckbox(file.name);
                    const $card = $('<div class="media-file-card position-relative h-100">')
                        .attr({'data-type': 'file', 'data-path': file.path});
                    const $actions = $('<div class="media-actions">').append(
                        softButton('btn-preview', 'fa-solid fa-eye', '预览'),
                        softButton('btn-rename', 'fa-solid fa-pen', '重命名')
                    );
                    const $thumbInner = file.is_image
                        ? $('<img>').attr({'src': file.thumb || file.url, loading: 'lazy', alt: file.name}).on('error', function () {
                            $(this).replaceWith($('<span class="media-type-icon"><i class="fa-solid fa-image"></i></span>'));
                        })
                        : $('<span class="media-type-icon"><i class="fa-solid fa-file-lines"></i></span>');
                    $card.append(
                        $('<div class="form-check">').append($check),
                        $actions,
                        $('<div class="media-thumb">').append($thumbInner),
                        $('<div class="p-2">').append(
                            $('<div class="text-truncate small fw-semibold px-1" style="color:var(--bs-body-color)">')
                                .text(file.name).attr('title', file.name),
                            $('<div class="text-truncate px-1 mt-1" style="font-size:0.7rem;color:var(--bs-secondary-color)">')
                                .text(file.size + ' · ' + file.date).attr('title', file.size + ' · ' + file.date)
                        )
                    );
                    $card.on('click', function (e) {
                        if ($(e.target).closest('.media-check, .media-actions').length) return;
                        if (file.is_image) openPreview(file);
                        else window.open(file.url, '_blank', 'noopener');
                    });
                    $card.find('.btn-preview').on('click', function (e) {
                        e.stopPropagation();
                        if (file.is_image) openPreview(file);
                        else window.open(file.url, '_blank', 'noopener');
                    });
                    $card.find('.btn-rename').on('click', function (e) {
                        e.stopPropagation();
                        openRename(file.name);
                    });
                    $check.on('change', function () {
                        if ($(this).is(':checked')) {
                            media.selected.add(file.path);
                            $card.addClass('selected');
                        } else {
                            media.selected.delete(file.path);
                            $card.removeClass('selected');
                        }
                        updateActions();
                    });
                    $row.append($('<div class="col"></div>').append($card));
                });
                $content.append($row);
            } else {
                const $table = $('<table class="table table-hover align-middle mb-0"></table>');
                $table.append(
                    $('<thead>').append(
                        $('<tr>').append(
                            $('<th style="width:42px"></th>'),
                            $('<th>名称</th>'),
                            $('<th style="width:90px">类型</th>'),
                            $('<th style="width:100px">大小</th>'),
                            $('<th style="width:150px" class="d-none d-md-table-cell">修改时间</th>'),
                            $('<th style="width:90px">操作</th>')
                        )
                    )
                );
                const $tbody = $('<tbody></tbody>');
                media.dirs.forEach(function (dir) {
                    const $check = makeCheckbox(dir.name);
                    const $tr = $('<tr class="media-list-row cursor-pointer">').attr('data-type', 'dir');
                    const $nameTd = $('<td>').append(
                        $('<span class="d-inline-flex align-items-center" style="min-width:0">').append(
                            $('<span class="media-list-icon"><i class="fa-solid fa-folder"></i></span>'),
                            $('<span class="text-truncate">').text(dir.name).attr('title', dir.name)
                        )
                    );
                    $tr.append(
                        $('<td>').append($check),
                        $nameTd,
                        $('<td>').append($('<span class="media-soft-badge">').text('目录')),
                        $('<td>').text('-'),
                        $('<td class="d-none d-md-table-cell">').text('-'),
                        $('<td>').append($('<span class="media-soft-badge">').text(dir.count + ' 项'))
                    );
                    $tr.on('click', function (e) {
                        if ($(e.target).closest('.media-check').length) return;
                        media.path = dir.path;
                        media.selected.clear();
                        loadBrowse();
                    });
                    $check.on('change', function () {
                        if ($(this).is(':checked')) {
                            media.selected.add(dir.path);
                            $tr.addClass('table-primary');
                        } else {
                            media.selected.delete(dir.path);
                            $tr.removeClass('table-primary');
                        }
                        updateActions();
                    });
                    $tbody.append($tr);
                });
                media.files.forEach(function (file) {
                    const $check = makeCheckbox(file.name);
                    const $tr = $('<tr class="media-list-row">').attr('data-type', 'file');
                    const iconCls = file.is_image ? 'fa-solid fa-image' : 'fa-solid fa-file-lines';
                    const $nameTd = $('<td>').append(
                        $('<span class="d-inline-flex align-items-center" style="min-width:0">').append(
                            $('<span class="media-list-icon">').append($('<i>').addClass(iconCls)),
                            $('<span class="text-truncate">').text(file.name).attr('title', file.name)
                        )
                    );
                    $tr.append(
                        $('<td>').append($check),
                        $nameTd,
                        $('<td>').append($('<span class="media-soft-badge">').text(file.ext ? String(file.ext).toUpperCase() : '-')),
                        $('<td>').text(file.size),
                        $('<td class="d-none d-md-table-cell">').text(file.date || '-'),
                        $('<td>').append(
                            $('<div class="d-flex gap-1">').append(
                                softButton('btn-preview', 'fa-solid fa-eye', '预览'),
                                softButton('btn-rename', 'fa-solid fa-pen', '重命名')
                            )
                        )
                    );
                    $tr.find('.btn-preview').on('click', function (e) {
                        e.stopPropagation();
                        if (file.is_image) openPreview(file);
                        else window.open(file.url, '_blank', 'noopener');
                    });
                    $tr.find('.btn-rename').on('click', function (e) {
                        e.stopPropagation();
                        openRename(file.name);
                    });
                    $check.on('change', function () {
                        if ($(this).is(':checked')) {
                            media.selected.add(file.path);
                            $tr.addClass('table-primary');
                        } else {
                            media.selected.delete(file.path);
                            $tr.removeClass('table-primary');
                        }
                        updateActions();
                    });
                    $tbody.append($tr);
                });
                $table.append($tbody);
                $content.append($('<div class="media-table-wrap table-responsive"></div>').append($table));
            }

            $('#media-count').text('共 ' + media.dirs.length + ' 个文件夹，' + media.files.length + ' 个文件');
            updateActions();
        }

        function loadBrowse() {
            const $content = $('#mediaContent');
            $content.html('<div class="text-center py-5 small" style="color:var(--bs-secondary-color)"><div class="spinner-border spinner-border-sm me-2 text-primary"></div>加载中...</div>');
            $.ajax({
                url: MediaApi.browse,
                method: 'post',
                dataType: 'json',
                data: {path: media.path, search: media.search, storage: media.storage}
            }).done(function (data) {
                if (data && data.code === 0) {
                    media.dirs = Array.isArray(data.dirs) ? data.dirs : [];
                    media.files = Array.isArray(data.files) ? data.files : [];
                    renderContent();
                    syncTreeActive();
                } else {
                    $content.empty().append($('<div class="alert alert-warning mb-0">').text(data && data.msg ? data.msg : '加载失败'));
                }
            }).fail(function () {
                $content.empty().append($('<div class="alert alert-warning mb-0">').text('加载文件列表失败，请稍后重试'));
                notify('加载文件列表请求失败，请稍后重试', bgDanger);
            });
        }

        function updateActions() {
            const n = media.selected.size;
            $('#btn-move').prop('disabled', n === 0);
            $('#btn-delete').prop('disabled', n === 0);
            $('#btn-download').prop('disabled', n === 0);
        }

        function getSelectedNames() {
            return Array.from(media.selected).map(function (p) {
                return p.split('/').pop();
            });
        }

        // 新建文件夹
        function openMkdir(basePath) {
            media.actionPath = (typeof basePath === 'string') ? basePath : null;
            $('#mkdir-name').val('');
            showBsModal('mkdirModal');
            setTimeout(function () { $('#mkdir-name').trigger('focus'); }, 200);
        }
        $('#btn-mkdir').on('click.mediaPage', openMkdir);
        $('#btn-mkdir-ok').on('click.mediaPage', function () {
            const targetPath = media.actionPath === null ? media.path : media.actionPath;
            const name = $.trim($('#mkdir-name').val())
                .replace(/\\/g, '/')
                .replace(/\/{2,}/g, '/')
                .replace(/^\/+|\/+$/g, '');
            if (name === '') { notify('请输入文件夹名称', bgWarning); return; }
            const badSegment = name.split('/').some(function (s) { return s === '' || s === '.' || s === '..'; });
            if (/[:*?"<>|]/.test(name) || badSegment) {
                notify('名称不能包含 : * ? " < > | 等字符，也不能有空层级或 ..', bgWarning);
                return;
            }
            const $btn = $(this);
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).text('创建中...');
            $.ajax({
                url: MediaApi.createDir,
                method: 'post',
                dataType: 'json',
                data: {path: targetPath, dir_name: name, storage: media.storage}
            }).done(function (data) {
                const isOk = !!(data && data.code === 0);
                notify(data && data.msg ? data.msg : (isOk ? '创建成功' : '创建失败'), isOk ? bgSuccess : bgDanger);
                if (isOk) {
                    hideBsModal('mkdirModal');
                    loadTree(function () { expandTreeTo(targetPath); });
                    if (targetPath === media.path) loadBrowse();
                }
            }).fail(function () {
                notify('创建文件夹请求失败，请稍后重试', bgDanger);
            }).always(function () {
                media.actionPath = null;
                $btn.prop('disabled', false).html(originalHtml);
            });
        });
        $('#mkdir-name').on('keydown.mediaPage', function (e) { if (e.key === 'Enter') $('#btn-mkdir-ok').trigger('click'); });

        // 重命名
        function openRename(oldName, basePath) {
            media.actionPath = (typeof basePath === 'string') ? basePath : null;
            $('#rename-name').val(oldName);
            $('#rename-old').text('原名称：' + oldName);
            showBsModal('renameModal');
            setTimeout(function () {
                const $input = $('#rename-name');
                $input.trigger('focus');
                if ($input.length) {
                    const dot = $input.val().lastIndexOf('.');
                    if (dot > 0) $input.get(0).setSelectionRange(0, dot);
                }
            }, 200);
        }
        $('#btn-rename-ok').on('click.mediaPage', function () {
            const newName = $.trim($('#rename-name').val());
            if (newName === '') { notify('请输入新名称', bgWarning); return; }
            if (/[\/\\:*?"<>|]/.test(newName)) { notify('名称不能包含 \\ / : * ? " < > | 等字符', bgWarning); return; }
            const oldName = $('#rename-old').text().replace('原名称：', '');
            const targetPath = media.actionPath === null ? media.path : media.actionPath;
            const $btn = $(this);
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).text('保存中...');
            $.ajax({
                url: MediaApi.rename,
                method: 'post',
                dataType: 'json',
                data: {path: targetPath, old_name: oldName, new_name: newName, storage: media.storage}
            }).done(function (data) {
                const isOk = !!(data && data.code === 0);
                notify(data && data.msg ? data.msg : (isOk ? '重命名成功' : '重命名失败'), isOk ? bgSuccess : bgDanger);
                if (isOk) {
                    hideBsModal('renameModal');
                    const oldFull = targetPath ? targetPath + '/' + oldName : oldName;
                    if (media.path === oldFull || media.path.indexOf(oldFull + '/') === 0) {
                        const rest = media.path.substring(oldFull.length);
                        media.path = (targetPath ? targetPath + '/' : '') + newName + rest;
                    }
                    loadBrowse();
                    loadTree();
                }
            }).fail(function () {
                notify('重命名请求失败，请稍后重试', bgDanger);
            }).always(function () {
                media.actionPath = null;
                $btn.prop('disabled', false).html(originalHtml);
            });
        });
        $('#rename-name').on('keydown.mediaPage', function (e) { if (e.key === 'Enter') $('#btn-rename-ok').trigger('click'); });

        // 批量删除
        $('#btn-delete').on('click.mediaPage', function () {
            if (!canDelete) { notify('当前账号没有删除权限', bgWarning); return; }
            if (media.selected.size === 0) return;
            const names = getSelectedNames();
            const m = ZapModal.create({
                id: 'mediaDeleteModal',
                title: '确认删除',
                dialog_class: 'modal-dialog-centered modal-dialog-scrollable',
                header_class: 'border-bottom-0 pt-4 pb-0 px-4',
                body_class: 'px-4 pt-2 pb-3',
                content: '<div class="text-center py-2"><p class="mb-2">确定删除选中的 <b>' + names.length + '</b> 项？</p><span class="text-danger">此操作不可恢复！</span></div>',
                buttons: [
                    {title: '取消', class: 'btn-outline-secondary', close: true},
                    {title: '确认删除', class: 'btn-danger'}
                ],
                btn2: function (e) {
                    const $modalBtn = $(e.currentTarget).closest('button');
                    $modalBtn.prop('disabled', true).text('删除中...');
                    $.ajax({
                        url: MediaApi.delete,
                        method: 'post',
                        dataType: 'json',
                        data: {path: media.path, names: names, storage: media.storage}
                    }).done(function (data) {
                        const isOk = !!(data && data.code === 0);
                        notify(data && data.msg ? data.msg : (isOk ? '删除成功' : '删除失败'), isOk ? bgSuccess : bgDanger);
                        if (isOk) {
                            m.hide();
                            media.selected.clear();
                            loadBrowse();
                            loadTree();
                        }
                    }).fail(function () {
                        notify('删除请求失败，请稍后重试', bgDanger);
                    }).always(function () {
                        $modalBtn.prop('disabled', false).text('确认删除');
                    });
                }
            }, true);
            m.show();
        });

        // 移动
        function loadMoveTargets() {
            const $select = $('#move-target').empty();
            $('<option value="">根目录 /</option>').appendTo($select);
            (function walk(nodes, prefix) {
                nodes.forEach(function (node) {
                    const $opt = $('<option>').val(node.path).text(prefix + node.name + '/');
                    $select.append($opt);
                    if (node.children && node.children.length) walk(node.children, prefix + '　');
                });
            })(media.treeData || [], '　');
            $('#move-target').val(media.path);
        }
        $('#btn-move').on('click.mediaPage', function () {
            if (media.selected.size === 0) return;
            $.getJSON(MediaApi.tree, {storage: media.storage}).done(function (data) {
                if (data && data.code === 0) {
                    media.treeData = Array.isArray(data.data) ? data.data : [];
                    loadMoveTargets();
                    showBsModal('moveModal');
                } else {
                    notify(data && data.msg ? data.msg : '读取目录树失败', bgDanger);
                }
            }).fail(function () {
                notify('读取目录树请求失败，请稍后重试', bgDanger);
            });
        });
        $('#btn-move-ok').on('click.mediaPage', function () {
            const target = $('#move-target').val();
            const names = getSelectedNames();
            if (target === media.path) {
                notify('目标目录与当前目录相同', bgWarning);
                return;
            }
            const $btn = $(this);
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).text('移动中...');
            $.ajax({
                url: MediaApi.move,
                method: 'post',
                dataType: 'json',
                data: {path: media.path, target: target, names: names, storage: media.storage}
            }).done(function (data) {
                const isOk = !!(data && data.code === 0);
                notify(data && data.msg ? data.msg : (isOk ? '移动成功' : '移动失败'), isOk ? bgSuccess : bgDanger);
                if (isOk) {
                    hideBsModal('moveModal');
                    media.selected.clear();
                    loadBrowse();
                    loadTree();
                }
            }).fail(function () {
                notify('移动请求失败，请稍后重试', bgDanger);
            }).always(function () {
                $btn.prop('disabled', false).html(originalHtml);
            });
        });

        // 下载
        $('#btn-download').on('click.mediaPage', function () {
            if (media.selected.size !== 1) {
                notify('请选择单个文件下载', bgWarning);
                return;
            }
            window.location.href = '<?php echo url_action('Media@download'); ?>?path=' + encodeURIComponent(Array.from(media.selected)[0]) + '&storage=' + encodeURIComponent(media.storage);
        });

        // 预览
        function openPreview(file) {
            $('#preview-title').text(file.name).attr('title', file.name);
            $('#preview-img').attr('src', file.url);
            $('#preview-original').attr('href', file.url);
            showBsModal('previewModal');
        }
        $('#preview-copy').on('click.mediaPage', function () {
            const url = $('#preview-original').attr('href');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    notify('链接已复制', bgSuccess);
                }).catch(function () {
                    notify('复制失败，请手动复制链接', bgWarning);
                });
            } else {
                const $tmp = $('<textarea>').val(url).appendTo('body').select();
                try {
                    document.execCommand('copy');
                    notify('链接已复制', bgSuccess);
                } catch (err) {
                    notify('复制失败，请手动复制链接', bgWarning);
                }
                $tmp.remove();
            }
        });

        // 搜索 / 刷新 / 视图 / 存储切换
        function doSearch() {
            media.search = $.trim($('#media-search').val());
            media.selected.clear();
            loadBrowse();
        }
        $('#btn-search').on('click.mediaPage', doSearch);
        $('#media-search').on('keydown.mediaPage', function (e) { if (e.key === 'Enter') doSearch(); });
        $('#btn-refresh').on('click.mediaPage', function () { loadBrowse(); loadTree(); });
        $('input[name="media-view"]').on('change.mediaPage', function () {
            media.view = this.id === 'view-grid' ? 'grid' : 'list';
            renderContent();
        });
        $('input[name="media-storage"]').on('change.mediaPage', function () {
            const next = this.id === 'storage-cloud' ? 'cloud' : 'local';
            if (next === media.storage) return;
            media.storage = next;
            media.path = '';
            media.search = '';
            media.selected.clear();
            $('#media-search').val('');
            loadTree();
            loadBrowse();
        });

        // 上传
        $('#btn-upload').on('click.mediaPage', function () {
            if (!canUpload) { notify('当前账号没有上传权限', bgWarning); return; }
            $('#mediaUploadInput').trigger('click');
        });
        $('#mediaUploadInput').on('change.mediaPage', function () {
            if (this.files.length) uploadFiles(this.files);
            this.value = '';
        });

        function uploadFiles(fileList) {
            uploadItems(Array.prototype.map.call(fileList, function (file) {
                return {file: file, dir: ''};
            }));
        }

        function uploadItems(items) {
            if (!canUpload) {
                notify('当前账号没有上传权限', bgWarning);
                return;
            }
            const total = items.length;
            if (total === 0) {
                notify('没有可上传的文件（或文件夹为空）', bgWarning);
                return;
            }
            let done = 0, failed = 0;
            $('#media-progress-wrap').removeClass('d-none');
            $('#media-progress').css('width', '0%');

            function next() {
                if (items.length === 0) {
                    $('#media-progress').css('width', '100%');
                    setTimeout(function () { $('#media-progress-wrap').addClass('d-none'); }, 500);
                    if (failed > 0) {
                        notify('上传完成，成功 ' + (total - failed) + ' / ' + total + '，失败 ' + failed, failed === total ? bgDanger : bgWarning);
                    } else {
                        notify('全部上传成功', bgSuccess);
                    }
                    loadBrowse();
                    loadTree();
                    return;
                }
                const item = items.shift();
                const fd = new FormData();
                fd.append('file', item.file);
                fd.append('path', media.path);
                fd.append('storage', media.storage);
                if (item.dir) {
                    fd.append('fullPath', '/' + item.dir + '/' + item.file.name);
                }
                $.ajax({
                    url: MediaApi.upload,
                    method: 'post',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    xhr: function () {
                        const xhr = $.ajaxSettings.xhr();
                        if (xhr.upload) {
                            xhr.upload.addEventListener('progress', function (e) {
                                if (e.lengthComputable) {
                                    const p = Math.round(((done + e.loaded / e.total) / total) * 100);
                                    $('#media-progress').css('width', p + '%');
                                }
                            });
                        }
                        return xhr;
                    },
                    success: function (data) {
                        done++;
                        if (!data || data.code !== 0) failed++;
                    },
                    error: function () {
                        done++;
                        failed++;
                    },
                    complete: function () { next(); }
                });
            }
            next();
        }

        // 拖拽上传
        const $contentBox = $('#mediaContent');
        const dropZone = document.getElementById('mediaDropZone') || $contentBox[0];
        let dragDepth = 0;

        function readAllEntries(dirEntry) {
            return new Promise(function (resolve) {
                const reader = dirEntry.createReader();
                let all = [];
                (function read() {
                    reader.readEntries(function (batch) {
                        if (!batch.length) { resolve(all); return; }
                        all = all.concat(Array.prototype.slice.call(batch));
                        read();
                    }, function () { resolve(all); });
                })();
            });
        }

        function walkEntry(entry, dir, out) {
            if (entry.isFile) {
                return new Promise(function (resolve) {
                    entry.file(function (file) {
                        if (file.name.charAt(0) !== '.') {
                            out.push({file: file, dir: dir});
                        }
                        resolve();
                    }, function () { resolve(); });
                });
            }
            if (entry.isDirectory) {
                const childDir = dir ? dir + '/' + entry.name : entry.name;
                return readAllEntries(entry).then(function (children) {
                    return children.reduce(function (p, child) {
                        return p.then(function () { return walkEntry(child, childDir, out); });
                    }, Promise.resolve());
                });
            }
            return Promise.resolve();
        }

        function collectDropItems(dataTransfer) {
            const out = [];
            const items = dataTransfer.items;
            const hasEntries = items && items.length && typeof items[0].webkitGetAsEntry === 'function';
            if (!hasEntries) {
                return Promise.resolve(Array.prototype.map.call(dataTransfer.files || [], function (file) {
                    return {file: file, dir: ''};
                }));
            }
            const entries = [];
            for (let i = 0; i < items.length; i++) {
                if (items[i].kind !== 'file') continue;
                const entry = items[i].webkitGetAsEntry();
                if (entry) entries.push(entry);
            }
            return entries.reduce(function (p, entry) {
                return p.then(function () { return walkEntry(entry, '', out); });
            }, Promise.resolve()).then(function () { return out; });
        }

        if (dropZone) {
            dropZone.addEventListener('dragenter', function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (!canUpload) return;
                dragDepth++;
                $contentBox.addClass('highlight');
            }, false);
            dropZone.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (e.dataTransfer) {
                    e.dataTransfer.dropEffect = canUpload ? 'copy' : 'none';
                }
            }, false);
            dropZone.addEventListener('dragleave', function (e) {
                e.preventDefault();
                e.stopPropagation();
                dragDepth = Math.max(0, dragDepth - 1);
                if (dragDepth === 0) $contentBox.removeClass('highlight');
            }, false);
            dropZone.addEventListener('drop', function (e) {
                e.preventDefault();
                e.stopPropagation();
                dragDepth = 0;
                $contentBox.removeClass('highlight');
                if (!canUpload) {
                    notify('当前账号没有上传权限', bgWarning);
                    return;
                }
                if (!e.dataTransfer) return;
                collectDropItems(e.dataTransfer).then(function (list) {
                    if (list.length) uploadItems(list);
                    else notify('没有可上传的文件（或文件夹为空）', bgWarning);
                });
            }, false);
        }

        $(document).off('dragover.mediaDropGuard drop.mediaDropGuard')
            .on('dragover.mediaDropGuard drop.mediaDropGuard', function (e) { e.preventDefault(); });

        // 目录树右键菜单（事件委托挂在 document，局部刷新不会重复绑定）
        const $treeCtx = $('#mediaTreeContextMenu');
        let treeCtxTarget = null;

        function treeParentPath(path) {
            const p = String(path || '');
            const i = p.lastIndexOf('/');
            return i < 0 ? '' : p.substring(0, i);
        }

        function treeContextFromItem($item) {
            const path = String($item.attr('data-path') || '');
            if (path === '') {
                return {path: '', createIn: '', parent: '', name: '', label: '根目录'};
            }
            return {
                path: path,
                createIn: path,
                parent: treeParentPath(path),
                name: String($item.attr('data-name') || path.split('/').pop()),
                label: path
            };
        }

        function treeContextBlank() {
            return {path: media.path, createIn: media.path, parent: media.path, name: '', label: '当前目录'};
        }

        function showTreeCtx(e, target) {
            treeCtxTarget = target;
            $treeCtx.find('[data-act="rename"]').toggleClass('disabled', !target.name);
            $treeCtx.find('[data-act="delete"]').toggleClass('disabled', !canDelete || !target.name);
            $treeCtx.css({display: 'block', left: 0, top: 0});
            const w = $treeCtx.outerWidth();
            const h = $treeCtx.outerHeight();
            const left = Math.max(4, Math.min(e.clientX, window.innerWidth - w - 8));
            const top = Math.max(4, Math.min(e.clientY, window.innerHeight - h - 8));
            $treeCtx.css({left: left + 'px', top: top + 'px'});
            e.preventDefault();
        }

        function hideTreeCtx() {
            $('#mediaTreeContextMenu').hide();
            treeCtxTarget = null;
        }

        $(document).off('contextmenu.mediaTreeCtx mousedown.mediaTreeCtx keydown.mediaTreeCtx click.mediaTreeCtx')
            .on('contextmenu.mediaTreeCtx', '#media-tree .tree-item', function (e) {
                e.preventDefault();
                showTreeCtx(e, treeContextFromItem($(this)));
            })
            .on('contextmenu.mediaTreeCtx', '#media-tree', function (e) {
                if (!$(e.target).closest('.tree-item').length) {
                    e.preventDefault();
                    showTreeCtx(e, treeContextBlank());
                }
            })
            .on('mousedown.mediaTreeCtx', function (e) {
                if (!$(e.target).closest('#mediaTreeContextMenu').length) hideTreeCtx();
            })
            .on('keydown.mediaTreeCtx', function (e) {
                if (e.key === 'Escape') hideTreeCtx();
            })
            .on('click.mediaTreeCtx', '#mediaTreeContextMenu [data-act]', function (e) {
                e.preventDefault();
                const act = $(this).attr('data-act');
                if ($(this).hasClass('disabled')) return;
                const t = treeCtxTarget;
                hideTreeCtx();
                if (!t) return;
                if (act === 'create') {
                    openMkdir(t.createIn);
                } else if (act === 'rename' && t.name) {
                    openRename(t.name, t.parent);
                } else if (act === 'delete' && t.name) {
                    if (!canDelete) { notify('当前账号没有删除权限', bgWarning); return; }
                    confirmTreeDelete(t);
                } else if (act === 'refresh') {
                    loadTree();
                    loadBrowse();
                }
            });
        $('#media-tree').off('scroll.mediaTreeCtx').on('scroll.mediaTreeCtx', hideTreeCtx);
        $(window).off('scroll.mediaTreeCtx resize.mediaTreeCtx').on('scroll.mediaTreeCtx resize.mediaTreeCtx', hideTreeCtx);

        function confirmTreeDelete(t) {
            const m = ZapModal.create({
                id: 'mediaTreeDeleteModal',
                title: '确认删除文件夹',
                dialog_class: 'modal-dialog-centered modal-dialog-scrollable',
                header_class: 'border-bottom-0 pt-4 pb-0 px-4',
                body_class: 'px-4 pt-2 pb-3',
                content: '<div class="text-center py-2"><p class="mb-2">确定删除文件夹 <b class="media-tree-del-name"></b>？</p>' +
                    '<span class="text-danger">该文件夹及其所有内容会被递归删除，不可恢复！</span></div>',
                buttons: [
                    {title: '取消', class: 'btn-outline-secondary', close: true},
                    {title: '确认删除', class: 'btn-danger'}
                ],
                btn2: function (e) {
                    const $modalBtn = $(e.currentTarget).closest('button');
                    $modalBtn.prop('disabled', true).text('删除中...');
                    $.ajax({
                        url: MediaApi.delete,
                        method: 'post',
                        dataType: 'json',
                        data: {path: t.parent, names: [t.name], storage: media.storage}
                    }).done(function (data) {
                        const isOk = !!(data && data.code === 0);
                        notify(data && data.msg ? data.msg : (isOk ? '删除成功' : '删除失败'), isOk ? bgSuccess : bgDanger);
                        if (!isOk) return;
                        m.hide();
                        if (media.path === t.path || media.path.indexOf(t.path + '/') === 0) {
                            media.path = t.parent;
                            media.search = '';
                            $('#media-search').val('');
                        }
                        media.selected.clear();
                        loadBrowse();
                        loadTree();
                    }).fail(function () {
                        notify('删除请求失败，请稍后重试', bgDanger);
                    }).always(function () {
                        $modalBtn.prop('disabled', false).text('确认删除');
                    });
                }
            }, true);
            m.show();
            $('#mediaTreeDeleteModal .media-tree-del-name').text(t.name);
        }

        loadTree();
        loadBrowse();
    });
})(jQuery);
</script>
