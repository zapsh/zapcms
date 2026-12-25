<?php
use zap\facades\Url;

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit = (bool)($can_edit ?? false);
$canView = (bool)($can_view ?? false);
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
/**
 * @var string $path 当前目录路径
 */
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

.zap-dev-container {
    display: flex;
    height: calc(100vh - 175px);
    min-height: 500px;
    margin: 0;
    border: 1px solid var(--bs-border-color);
    border-radius: .85rem;
    overflow: hidden;
    background: var(--bs-body-bg);
    box-shadow: 0 2px 10px rgba(15,23,42,.035);
}
.zap-dev-sidebar {
    width: 260px;
    min-width: 260px;
    min-height: 0;
    border-right: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg);
    display: flex;
    flex-direction: column;
}
.zap-dev-sidebar-header {
    padding: .75rem .75rem .6rem;
    border-bottom: 1px solid var(--bs-border-color);
    flex-shrink: 0;
}
.zap-dev-search {
    display: flex;
    align-items: center;
    background: var(--bs-tertiary-bg);
    border: 1px solid var(--bs-border-color);
    border-radius: 999px;
    padding: 0 .75rem;
    transition: border-color .15s, box-shadow .15s;
}
.zap-dev-search:focus-within {
    border-color: rgba(13,110,253,.55);
    box-shadow: 0 0 0 .18rem rgba(13,110,253,.1);
    background: var(--bs-body-bg);
}
.zap-dev-search .input-group-text {
    background: transparent;
    border: 0;
    color: var(--bs-secondary-color);
    padding: .35rem .4rem 0 0;
}
.zap-dev-search .form-control {
    border: 0;
    background: transparent;
    color: var(--bs-body-color);
    font-size: .8rem;
    border-radius: 999px;
    padding-left: .25rem;
}
.zap-dev-search .form-control:focus { box-shadow: none; background: transparent; }
.zap-dev-file-tree {
    flex: 1;
    overflow-y: auto;
    padding: .4rem 0;
    min-height: 0;
}
.zap-dev-file-tree .list-group { border-radius: 0; }
.zap-dev-file-tree .list-group-item {
    border: none;
    border-radius: .45rem;
    margin: 1px .45rem;
    padding: .38rem .6rem;
    cursor: pointer;
    font-size: .85rem;
    line-height: 1.5;
    color: var(--bs-body-color);
    display: flex;
    align-items: center;
    gap: .45rem;
    white-space: nowrap;
    overflow: hidden;
    user-select: none;
    border-left: 3px solid transparent;
    background: transparent;
}
.zap-dev-file-tree .list-group-item:hover { background: rgba(13,110,253,.06); }
.zap-dev-file-tree .list-group-item.active {
    background: rgba(13,110,253,.11);
    border-left-color: #0d6efd;
    color: var(--bs-emphasis-color);
    font-weight: 500;
}
.zap-dev-file-tree .list-group-item .item-icon {
    width: 16px;
    text-align: center;
    flex-shrink: 0;
    font-size: .85rem;
    color: var(--bs-secondary-color);
}
.zap-dev-file-tree .list-group-item.dir-item { font-weight: 500; }
.zap-dev-file-tree .list-group-item.dir-item .item-icon { color: #3b82f6; }
.zap-dev-file-tree .list-group-item.dir-item .chevron {
    transition: transform .2s;
    font-size: .68rem;
    margin-left: auto;
    color: var(--bs-secondary-color);
}
.zap-dev-file-tree .list-group-item.dir-item.expanded .chevron { transform: rotate(90deg); }
.zap-dev-file-tree .list-group-item .item-name {
    overflow: hidden;
    text-overflow: ellipsis;
    flex: 1;
}
.zap-dev-file-tree .child-list {
    display: none;
    position: relative;
    margin-left: 1rem;
    padding-left: .3rem;
    border-left: 1px solid var(--bs-border-color);
}
.zap-dev-file-tree .child-list.open { display: block; }
.zap-dev-file-tree .child-list .list-group-item { position: relative; padding-left: .75rem; }
.zap-dev-file-tree .child-list .list-group-item::before {
    content: '';
    position: absolute;
    left: -.3rem;
    top: 50%;
    width: .3rem;
    height: 1px;
    background: var(--bs-border-color);
}
.zap-dev-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    background: var(--bs-body-bg);
}
.zap-dev-tabs {
    display: flex;
    align-items: flex-end;
    gap: .3rem;
    padding: .35rem .5rem 0;
    border-bottom: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg);
    overflow-x: auto;
    flex-shrink: 0;
    scrollbar-width: none;
}
.zap-dev-tabs::-webkit-scrollbar { display: none; }
.zap-dev-tabs .os-scrollbar { display: none !important; }
.zap-dev-tab {
    display: flex;
    align-items: center;
    gap: .45rem;
    padding: .4rem .7rem;
    border: 1px solid transparent;
    border-bottom: 2px solid transparent;
    border-radius: .55rem .55rem 0 0;
    cursor: pointer;
    font-size: .8rem;
    white-space: nowrap;
    color: var(--bs-secondary-color);
    background: transparent;
    min-width: 0;
    transition: background .15s, color .15s;
}
.zap-dev-tab:hover { background: rgba(13,110,253,.06); color: var(--bs-body-color); }
.zap-dev-tab.active {
    background: rgba(13,110,253,.09);
    color: #0d6efd;
    font-weight: 500;
    border-color: rgba(13,110,253,.14);
    border-bottom-color: #0d6efd;
    margin-bottom: -1px;
}
.zap-dev-tab .tab-name { overflow: hidden; text-overflow: ellipsis; max-width: 140px; }
.zap-dev-tab .tab-close {
    flex-shrink: 0;
    width: 18px;
    height: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-size: .65rem;
    color: var(--bs-secondary-color);
}
.zap-dev-tab .tab-close:hover { background: rgba(13,110,253,.15); color: #0d6efd; }
.zap-dev-tab .tab-modified {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #d97706;
    flex-shrink: 0;
}
.zap-dev-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: .45rem .85rem;
    border-bottom: 1px solid var(--bs-border-color);
    background: var(--bs-body-bg);
    flex-shrink: 0;
    gap: .75rem;
}
.zap-dev-toolbar .file-info {
    font-size: .8rem;
    color: var(--bs-secondary-color);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    flex: 1;
}
.zap-dev-toolbar .file-info .file-lang {
    display: inline-block;
    padding: .12rem .5rem;
    background: rgba(13,110,253,.1);
    color: #0d6efd;
    border-radius: 999px;
    font-size: .68rem;
    font-weight: 600;
    margin-left: .5rem;
    text-transform: uppercase;
}
.zap-dev-toolbar .toolbar-actions { display: flex; gap: .4rem; align-items: center; flex-shrink: 0; }
.zap-dev-toolbar .toolbar-actions .btn { font-size: .8rem; }
.zap-dev-toolbar .toolbar-actions .btn-icon { width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
.zap-dev-editor-wrap {
    flex: 1;
    display: flex;
    flex-direction: column;
    position: relative;
    min-height: 0;
}
.zap-dev-editor-wrap .editor-pane {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: none;
}
.zap-dev-editor-wrap .editor-pane.active { display: block; }
.zap-dev-statusbar {
    display: flex;
    align-items: center;
    padding: .28rem .85rem;
    background: var(--bs-tertiary-bg);
    color: var(--bs-secondary-color);
    border-top: 1px solid var(--bs-border-color);
    font-size: .74rem;
    flex-shrink: 0;
    gap: 1rem;
}
.zap-dev-statusbar span { display: inline-flex; align-items: center; gap: .35rem; }
.zap-dev-welcome {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: var(--bs-secondary-color);
    gap: .75rem;
    padding: 2rem;
}
.zap-dev-welcome-icon {
    width: 76px;
    height: 76px;
    border-radius: 50%;
    background: rgba(13,110,253,.09);
    color: #0d6efd;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: .25rem;
}
.zap-dev-welcome-icon i { font-size: 2rem; }
.zap-dev-welcome .hint { font-size: .8rem; color: var(--bs-secondary-color); }
.zap-dev-welcome .shortcuts { display: flex; gap: 1.5rem; margin-top: .75rem; font-size: .8rem; }
.zap-dev-welcome .shortcuts kbd {
    background: var(--bs-tertiary-bg);
    border: 1px solid var(--bs-border-color);
    border-radius: .45rem;
    padding: .2rem .5rem;
    font-size: .74rem;
    font-weight: 500;
    color: var(--bs-body-color);
    box-shadow: 0 1px 2px rgba(15,23,42,.05);
}
.empty-state {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: var(--bs-secondary-color);
    gap: .5rem;
    padding: 1.5rem;
}
.empty-state i { font-size: 2rem; color: rgba(13,110,253,.45); }
.empty-state p { font-size: .86rem; margin: 0; }
.loading-spinner { padding: .75rem; font-size: .8rem; color: var(--bs-secondary-color); text-align: center; }
.dev-tree-ctx {
    position: fixed !important;
    z-index: 2000 !important;
    display: none;
    min-width: 184px;
    padding: .35rem;
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .65rem !important;
    background: var(--bs-body-bg) !important;
    box-shadow: 0 .5rem 1.4rem rgba(15,23,42,.13) !important;
}
.dev-tree-ctx .dropdown-item {
    display: flex;
    align-items: center;
    gap: .6rem;
    padding: .45rem .75rem;
    border-radius: .42rem;
    font-size: .83rem;
    color: var(--bs-body-color);
    cursor: pointer;
}
.dev-tree-ctx .dropdown-item:hover,
.dev-tree-ctx .dropdown-item:focus { background: rgba(13,110,253,.08); color: var(--bs-emphasis-color); }
.dev-tree-ctx .dropdown-item i { width: 1rem; text-align: center; color: var(--bs-secondary-color); }
.dev-tree-ctx .dropdown-item.disabled { opacity: .4; pointer-events: none; }
.dev-tree-ctx .dropdown-divider { border-color: var(--bs-border-color); margin: .3rem .4rem; }
#devPromptModal .modal-content,
#devDeleteModal .modal-content { border: 0; border-radius: 1rem; background: var(--bs-body-bg); }
#devPromptModal .modal-footer .btn,
#devDeleteModal .modal-footer .btn { border-radius: 999px !important; padding-left: .95rem !important; padding-right: .95rem !important; }
#devPromptModal .modal-footer,
#devDeleteModal .modal-footer { border-top: 0; }
</style>

<div class="zap-dev-container">
    <div class="zap-dev-sidebar">
        <div class="zap-dev-sidebar-header">
            <div class="zap-dev-search input-group-sm">
                <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="text" class="form-control" id="fileSearch" placeholder="<?php echo $canView ? '搜索文件...' : '无查看权限'; ?>" <?php echo $canView ? '' : 'disabled'; ?>>
            </div>
        </div>
        <div class="zap-dev-file-tree" id="fileTreeView">
            <?php if ($canView): ?>
                <div class="loading-spinner"><i class="fa-solid fa-spinner fa-spin me-1"></i>加载中...</div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-lock"></i>
                    <p>当前账号无查看权限</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="zap-dev-main">
        <div class="zap-dev-tabs" id="fileToolbarTabs"></div>

        <div class="zap-dev-toolbar" id="editorToolbar" style="display:none;">
            <div class="file-info">
                <span id="currentFilePath">-</span>
                <span class="file-lang" id="currentFileLang">-</span>
            </div>
            <div class="toolbar-actions">
                <?php if ($canEdit): ?>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill" id="btnSave" title="保存文件 (Ctrl+S)">
                        <i class="fa-solid fa-floppy-disk me-1"></i>保存
                    </button>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-icon rounded-pill" data-zui-toggle="fullscreen" title="全屏编辑 (Esc 退出)">
                    <i class="fa-solid fa-expand"></i>
                </button>
            </div>
        </div>

        <div class="zap-dev-editor-wrap" id="fileContentTabs">
            <div class="zap-dev-welcome" id="welcomeScreen">
                <div class="zap-dev-welcome-icon"><i class="fa-solid fa-code"></i></div>
                <p class="fw-semibold mb-0" style="color:var(--bs-body-color);">从左侧文件树选择文件开始编辑</p>
                <div class="hint">支持目录懒加载、文件搜索与语法高亮</div>
                <div class="shortcuts">
                    <span><kbd>Ctrl</kbd> + <kbd>S</kbd> 保存文件</span>
                </div>
            </div>
        </div>

        <div class="zap-dev-statusbar" id="statusBar">
            <span><i class="fa-solid fa-folder-open"></i><span id="statusRoot"><?php echo e($path); ?></span></span>
            <span class="ms-auto" id="statusInfo">就绪</span>
        </div>
    </div>
</div>

<div id="devTreeContextMenu" class="dropdown-menu dev-tree-ctx" role="menu">
    <?php if ($canEdit): ?>
        <button type="button" class="dropdown-item" data-act="newfile" role="menuitem">
            <i class="fa-solid fa-file-circle-plus"></i>在此新建文件
        </button>
        <button type="button" class="dropdown-item" data-act="newdir" role="menuitem">
            <i class="fa-solid fa-folder-plus"></i>在此新建文件夹
        </button>
        <div class="dropdown-divider" data-write-divider="1"></div>
        <button type="button" class="dropdown-item" data-act="rename" role="menuitem">
            <i class="fa-solid fa-pen"></i>重命名
        </button>
        <button type="button" class="dropdown-item text-danger" data-act="delete" role="menuitem">
            <i class="fa-regular fa-trash-can"></i>删除
        </button>
        <div class="dropdown-divider" data-write-divider="1"></div>
    <?php endif; ?>
    <button type="button" class="dropdown-item" data-act="refresh" role="menuitem">
        <i class="fa-solid fa-rotate"></i>刷新
    </button>
</div>

<script>
(function ($) {
    'use strict';

    var perms = <?php echo json_encode([
        'can_edit' => $canEdit,
        'can_view' => $canView,
        'initial_path' => $path,
    ], $jsonFlags); ?>;
    var urls = <?php echo json_encode([
        'getDir' => Url::action('Development@getDir'),
        'saveFile' => Url::action('Development@saveFile'),
        'createFile' => Url::action('Development@createFile'),
        'createDir' => Url::action('Development@createDir'),
        'rename' => Url::action('Development@rename'),
        'delete' => Url::action('Development@delete'),
    ], $jsonFlags); ?>;

    var fileTreeView = $('#fileTreeView');
    var editorToolbar = $('#editorToolbar');
    var welcomeScreen = $('#welcomeScreen');
    var fileToolbarTabs = $('#fileToolbarTabs');
    var fileContentTabs = $('#fileContentTabs');
    var statusInfo = $('#statusInfo');
    var editorInstances = {};
    var activeFilePath = null;
    var editorSeq = 0;
    var zapEditorPromise = null;
    var searchTimer = null;

    var DevApi = {
        createFile: urls.createFile,
        createDir: urls.createDir,
        rename: urls.rename,
        delete: urls.delete
    };

    function esc(str) {
        var map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
        return String(str == null ? '' : str).replace(/[&<>"']/g, function (ch) { return map[ch]; });
    }

    function showToast(msg, type) {
        var color = type === 'success' ? bgSuccess : (type === 'warning' ? bgWarning : bgDanger);
        ZapToast.alert(String(msg == null ? '' : msg), {bgColor: color, position: Toast_Pos_Center});
    }

    function loadZapEditor() {
        if (window.ZapEditor) {
            return Promise.resolve(window.ZapEditor);
        }
        if (zapEditorPromise) {
            return zapEditorPromise;
        }
        zapEditorPromise = new Promise(function(resolve, reject) {
            const script = document.createElement('script');
            script.type = 'module';
            script.src = (window.ZAP_ASSETS_URL || '') + '/<?php echo \zapcms\support\Vite::jsPath('editor'); ?>';
            script.onload = function() {
                window.ZapEditor ? resolve(window.ZapEditor) : reject(new Error('编辑器初始化失败'));
            };
            script.onerror = function() {
                reject(new Error('编辑器加载失败'));
            };
            document.head.appendChild(script);
        }).catch(function(err) {
            zapEditorPromise = null;
            throw err;
        });
        return zapEditorPromise;
    }

    function getDir(path, pEl) {
        if (!perms.can_view) {
            return;
        }
        path = path || '/';

        var iconEl = pEl ? $(pEl).find('.item-icon:first') : null;
        var iconClass = iconEl ? iconEl.attr('class') : '';
        if (iconEl) {
            iconEl.attr('class', 'fa-solid fa-spinner fa-spin item-icon');
        }
        if (pEl) {
            $(pEl).addClass('loading');
        }

        $.ajax({
            url: urls.getDir,
            type: 'GET',
            dataType: 'json',
            data: {path: path}
        }).done(function (resp) {
            if (!resp || resp.code !== 0) {
                showToast((resp && resp.msg) || '加载失败', 'error');
                return;
            }
            if (resp.type === 'list') {
                renderFileList(resp.data || [], pEl);
            } else if (resp.type === 'content') {
                openFile(resp.path, resp.filename, resp.content || '').catch(function (err) {
                    showToast(err.message || '编辑器加载失败', 'error');
                });
            }
        }).fail(function (xhr) {
            if (xhr.status !== 403) {
                showToast('加载失败，网络错误', 'error');
            } else {
                showToast('当前账号无查看权限', 'warning');
            }
        }).always(function () {
            if (iconEl) {
                iconEl.attr('class', iconClass);
            }
            if (pEl) {
                $(pEl).removeClass('loading');
            }
        });
    }

    function renderFileList(data, pEl) {
        var container;
        if (pEl && $(pEl).hasClass('dir-item')) {
            var childList = $(pEl).next('.child-list');
            if (childList.length === 0) {
                childList = $('<div class="child-list open"></div>').insertAfter(pEl);
            }
            childList.empty();
            container = childList;
        } else {
            fileTreeView.find('.loading-spinner').remove();
            fileTreeView.children('.list-group').remove();
            container = $('<div class="list-group list-group-flush"></div>').appendTo(fileTreeView);
        }

        for (var i = 0; i < data.length; i++) {
            var f = data[i];
            var isDir = f.type === 'dir';
            var item = $(
                '<div class="list-group-item ' + (isDir ? 'dir-item' : 'file-item') + '"' +
                ' data-filename="' + esc(f.filename) + '"' +
                ' data-path="' + esc(f.path) + '"' +
                ' data-type="' + esc(f.type) + '">' +
                '<i class="' + esc(f.icon) + ' item-icon"></i>' +
                '<span class="item-name">' + esc(f.filename) + '</span>' +
                (isDir ? '<i class="fa-solid fa-chevron-right chevron"></i>' : '') +
                '</div>'
            );
            container.append(item);
        }
    }

    function highlightTreePath(path) {
        fileTreeView.find('.list-group-item').removeClass('active').filter(function () {
            return String($(this).attr('data-path')) === String(path);
        }).addClass('active');
    }

    async function openFile(path, filename, content) {
        if (!perms.can_view) {
            return;
        }
        content = String(content == null ? '' : content);
        if (editorInstances[path]) {
            editorInstances[path].originalContent = content;
            editorInstances[path].editor.setValue(content);
            editorInstances[path].editor.resetUndo();
            editorInstances[path].dirty = false;
            updateTabDirty(path, false);
            activateTab(path);
            return;
        }

        var ZapEditor = await loadZapEditor();
        var uId = 'zap-editor-' + (++editorSeq);

        var editorPane = $('<div class="editor-pane" id="' + uId + '-pane"></div>').appendTo(fileContentTabs);
        var editorDiv = $('<div id="' + uId + '" style="width:100%;height:100%;"></div>').appendTo(editorPane);

        welcomeScreen.hide();
        fileToolbarTabs.find('.zap-dev-tab').removeClass('active');
        fileContentTabs.find('.editor-pane').removeClass('active');
        editorPane.addClass('active');

        var tabEl = $(
            '<div class="zap-dev-tab active" data-path="' + esc(path) + '">' +
            '<span class="tab-name" title="' + esc(path) + '">' + esc(filename) + '</span>' +
            '<span class="tab-modified" style="display:none;"></span>' +
            '<span class="tab-close"><i class="fa-solid fa-xmark"></i></span>' +
            '</div>'
        );
        fileToolbarTabs.append(tabEl);

        var editor = ZapEditor.create(editorDiv[0], {
            filename: filename,
            content: content,
            onChange: function () {
                var inst = editorInstances[path];
                if (!inst) {
                    return;
                }
                var dirty = editor.getValue() !== inst.originalContent;
                if (inst.dirty !== dirty) {
                    inst.dirty = dirty;
                    updateTabDirty(path, dirty);
                }
            }
        });

        editorInstances[path] = {
            id: uId,
            editor: editor,
            tab: tabEl,
            pane: editorPane,
            filename: filename,
            path: path,
            originalContent: content,
            dirty: false,
            type: 'editor'
        };

        activeFilePath = path;
        editorToolbar.css('display', 'flex');
        updateToolbar(path, filename);
        editorPane.addClass('active');
        editor.resize();
        updateStatusBar('已打开: ' + filename);
        highlightTreePath(path);
    }

    function activateTab(path) {
        if (!editorInstances[path]) {
            return;
        }
        fileToolbarTabs.find('.zap-dev-tab').removeClass('active');
        fileContentTabs.find('.editor-pane').removeClass('active');

        editorInstances[path].tab.addClass('active');
        editorInstances[path].pane.addClass('active');
        editorInstances[path].editor.resize();
        activeFilePath = path;

        welcomeScreen.hide();
        editorToolbar.css('display', 'flex');
        updateToolbar(path, editorInstances[path].filename);
        updateStatusBar('已打开: ' + editorInstances[path].filename);
        highlightTreePath(path);
    }

    function doCloseTab(path) {
        var inst = editorInstances[path];
        if (!inst) {
            return;
        }
        inst.editor.destroy();
        inst.tab.remove();
        inst.pane.remove();
        delete editorInstances[path];

        if (activeFilePath === path) {
            var paths = Object.keys(editorInstances);
            if (paths.length > 0) {
                activateTab(paths[paths.length - 1]);
            } else {
                activeFilePath = null;
                editorToolbar.hide();
                welcomeScreen.css('display', 'flex');
                updateToolbar(null, null);
                updateStatusBar('就绪');
            }
        }
    }

    function closeTab(path) {
        var inst = editorInstances[path];
        if (!inst) {
            return;
        }
        if (!inst.dirty) {
            doCloseTab(path);
            return;
        }
        Swal.fire({
            title: '关闭未保存的文件？',
            text: '该文件有未保存的修改，确定关闭吗？（' + inst.filename + '）',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            confirmButtonColor: '#d97706',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function (result) {
            if (result.isConfirmed) {
                doCloseTab(path);
            }
        });
    }

    function saveCurrentFile() {
        if (!activeFilePath || !editorInstances[activeFilePath]) {
            return;
        }
        if (!perms.can_edit) {
            showToast('当前账号无编辑权限', 'warning');
            return;
        }

        var savePath = activeFilePath;
        var inst = editorInstances[savePath];
        var content = inst.editor.getValue();
        var $btn = $('#btnSave');
        if ($btn.prop('disabled')) {
            return;
        }
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> 保存中...');

        $.ajax({
            url: urls.saveFile,
            type: 'POST',
            dataType: 'json',
            data: {path: savePath, content: content}
        }).done(function (resp) {
            if (resp && resp.code === 0) {
                inst.originalContent = content;
                inst.dirty = false;
                inst.editor.resetUndo();
                updateTabDirty(savePath, false);
                showToast('文件保存成功', 'success');
                updateStatusBar('已保存: ' + inst.filename + ' (' + formatSize(resp.size || content.length) + ')');
            } else {
                showToast((resp && resp.msg) || '保存失败', 'error');
            }
        }).fail(function () {
            showToast('保存失败，网络错误', 'error');
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk me-1"></i>保存');
        });
    }

    function updateTabDirty(path, dirty) {
        if (!editorInstances[path]) {
            return;
        }
        editorInstances[path].tab.find('.tab-modified').toggle(!!dirty);
    }

    function updateToolbar(path, filename) {
        if (!path) {
            $('#currentFilePath').text('-');
            $('#currentFileLang').text('-');
            return;
        }
        $('#currentFilePath').text(path);
        $('#currentFileLang').text(filename.split('.').pop().toUpperCase());
    }

    function updateStatusBar(msg) {
        statusInfo.text(msg);
    }

    function formatSize(bytes) {
        bytes = Number(bytes) || 0;
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function devParent(path) {
        var p = String(path || '');
        var i = p.lastIndexOf('/');
        return i <= 0 ? '/' : p.substring(0, i);
    }

    function devJoin(dir, name) {
        var d = String(dir || '');
        if (d === '' || d === '/') return '/' + name;
        return d.replace(/\/+$/, '') + '/' + name;
    }

    function devActiveDir() {
        return activeFilePath ? devParent(activeFilePath) : '/';
    }

    function devTargetFromItem($item) {
        var type = String($item.attr('data-type') || 'file');
        var path = String($item.attr('data-path') || '');
        var name = String($item.attr('data-filename') || path.split('/').pop());
        if (type === 'dir') {
            return {type: 'dir', path: path, createIn: path, parent: devParent(path), name: name};
        }
        var parent = devParent(path);
        return {type: 'file', path: path, createIn: parent, parent: parent, name: name};
    }

    function devTargetBlank() {
        var dir = devActiveDir();
        return {type: 'blank', path: dir, createIn: dir, parent: dir, name: ''};
    }

    function reloadDevDir(path) {
        if (!perms.can_view) {
            return;
        }
        path = path || '/';
        if (path === '/' || path === '') {
            fileTreeView.children('.list-group').remove();
            getDir('/', null);
            return;
        }
        var $item = fileTreeView.find('.list-group-item.dir-item').filter(function () {
            return String($(this).attr('data-path')) === path;
        }).first();
        if ($item.length) {
            $item.next('.child-list').remove();
            $item.data('loaded', true).addClass('expanded');
            getDir(path, $item[0]);
        } else {
            fileTreeView.children('.list-group').remove();
            getDir('/', null);
        }
    }

    function closeDevTabsUnder(prefix) {
        var root = String(prefix || '').replace(/\/+$/, '');
        if (!root) {
            return;
        }
        Object.keys(editorInstances).forEach(function (p) {
            if (p === root || p.indexOf(root + '/') === 0) {
                var inst = editorInstances[p];
                inst.editor.destroy();
                inst.tab.remove();
                inst.pane.remove();
                delete editorInstances[p];
                if (activeFilePath === p) {
                    activeFilePath = null;
                }
            }
        });
        if (!activeFilePath) {
            var paths = Object.keys(editorInstances);
            if (paths.length > 0) {
                activateTab(paths[paths.length - 1]);
            } else {
                editorToolbar.hide();
                welcomeScreen.css('display', 'flex');
                updateToolbar(null, null);
                updateStatusBar('就绪');
            }
        }
    }

    function devPrompt(opts) {
        if (!perms.can_edit) {
            return;
        }
        var id = 'devPromptModal';
        var content = '<div class="mb-1">' +
            '<label class="form-label small fw-semibold" style="color:var(--bs-secondary-color);">' + esc(opts.label || '名称') + '</label>' +
            '<input type="text" class="form-control dev-prompt-input" placeholder="' + esc(opts.placeholder || '') + '"' +
            ' value="' + esc(opts.value || '') + '">' +
            '</div>';

        var submitting = false;
        var m = ZapModal.create({
            id: id,
            title: opts.title,
            dialog_class: 'modal-dialog-centered modal-dialog-scrollable modal-sm',
            header_class: 'border-bottom-0 pt-4 pb-0 px-4',
            body_class: 'px-4 pt-2 pb-3',
            content: content,
            buttons: [
                {title: '取消', class: 'btn-outline-secondary', close: true},
                {title: opts.okText || '确定', class: 'btn-outline-primary'}
            ],
            btn2: function () {
                var $modal = $('#' + id);
                var $input = $modal.find('.dev-prompt-input');
                var $saveBtn = $modal.find('.modal-footer button[data-index="2"]');
                var val = String($input.val() || '').trim();
                if (!val) {
                    $input.addClass('is-invalid').trigger('focus');
                    showToast('请输入名称', 'warning');
                    return;
                }
                if (submitting) {
                    return;
                }
                submitting = true;
                $saveBtn.prop('disabled', true);

                opts.request(val).done(function (res) {
                    var ok = !!(res && res.code === 0);
                    showToast((res && res.msg) ? res.msg : (ok ? '操作成功' : '操作失败'), ok ? 'success' : 'error');
                    if (!ok) {
                        return;
                    }
                    m.hide();
                    if (typeof opts.onSuccess === 'function') {
                        opts.onSuccess(res, val);
                    }
                }).fail(function () {
                    showToast(opts.errorText || '请求失败，网络错误', 'error');
                }).always(function () {
                    submitting = false;
                    $saveBtn.prop('disabled', false);
                });
            }
        }, true);
        m.show();

        setTimeout(function () {
            $('#' + id).find('.dev-prompt-input').trigger('focus').trigger('select');
        }, 200);
    }

    function openDevNewFile(dir) {
        devPrompt({
            title: '新建文件',
            label: '文件名（含扩展名）',
            placeholder: 'example.php',
            okText: '创建',
            errorText: '创建失败，网络错误',
            request: function (name) {
                return $.ajax({url: DevApi.createFile, type: 'POST', dataType: 'json', data: {path: dir, filename: name}});
            },
            onSuccess: function (data) {
                reloadDevDir(dir);
                if (data.path) {
                    getDir(data.path, null);
                }
            }
        });
    }

    function openDevNewDir(dir) {
        devPrompt({
            title: '新建文件夹',
            label: '文件夹名称',
            placeholder: 'my-folder',
            okText: '创建',
            errorText: '创建失败，网络错误',
            request: function (name) {
                return $.ajax({url: DevApi.createDir, type: 'POST', dataType: 'json', data: {path: dir, dirname: name}});
            },
            onSuccess: function () {
                reloadDevDir(dir);
            }
        });
    }

    function openDevRename(name, parent) {
        devPrompt({
            title: '重命名',
            label: '新名称',
            value: name,
            okText: '确定',
            errorText: '重命名失败，网络错误',
            request: function (newName) {
                return $.ajax({url: DevApi.rename, type: 'POST', dataType: 'json', data: {path: parent, old_name: name, new_name: newName}});
            },
            onSuccess: function () {
                closeDevTabsUnder(devJoin(parent, name));
                reloadDevDir(parent);
            }
        });
    }

    function confirmDevDelete(t) {
        if (!perms.can_edit) {
            return;
        }
        var isDir = t.type === 'dir';
        var submitting = false;
        var m = ZapModal.create({
            id: 'devDeleteModal',
            title: isDir ? '确认删除文件夹' : '确认删除文件',
            dialog_class: 'modal-dialog-centered modal-dialog-scrollable modal-sm',
            header_class: 'border-bottom-0 pt-4 pb-0 px-4',
            body_class: 'px-4 pt-2 pb-3',
            content: '<div class="py-1"><p class="mb-2">确定删除 <b>' + esc(t.name) + '</b>？</p>' +
                '<span class="small" style="color:var(--bs-danger);">此操作不可恢复，目录内文件也会被删除。</span></div>',
            buttons: [
                {title: '取消', class: 'btn-outline-secondary', close: true},
                {title: '删除', class: 'btn-danger'}
            ],
            btn2: function () {
                var $btn = $('#devDeleteModal .modal-footer button[data-index="2"]');
                if (submitting) {
                    return;
                }
                submitting = true;
                $btn.prop('disabled', true);

                $.ajax({
                    url: DevApi.delete,
                    type: 'POST',
                    dataType: 'json',
                    data: {path: t.parent, names: [t.name]}
                }).done(function (res) {
                    var ok = !!(res && res.code === 0);
                    showToast((res && res.msg) ? res.msg : (ok ? '删除成功' : '删除失败'), ok ? 'success' : 'error');
                    if (!ok) {
                        return;
                    }
                    m.hide();
                    closeDevTabsUnder(devJoin(t.parent, t.name));
                    reloadDevDir(t.parent);
                }).fail(function () {
                    showToast('删除失败，网络错误', 'error');
                }).always(function () {
                    submitting = false;
                    $btn.prop('disabled', false);
                });
            }
        }, true);
        m.show();
    }

    $(document).off('.devEditor')
        .on('keydown.devEditor', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 's' && activeFilePath && perms.can_edit) {
                e.preventDefault();
                saveCurrentFile();
            }
        })
        .on('keydown.devEditor', '#devPromptModal .dev-prompt-input', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $('#devPromptModal .modal-footer button[data-index="2"]').trigger('click');
            }
        })
        .on('input.devEditor', '#devPromptModal .dev-prompt-input', function () {
            $(this).removeClass('is-invalid');
        })
        .on('click.devEditor', '#btnSave', function (e) {
            e.preventDefault();
            saveCurrentFile();
        });

    $('#fileSearch').off('.devTree').on('input.devTree', function () {
        if (!perms.can_view) {
            return;
        }
        clearTimeout(searchTimer);
        var query = String($(this).val() || '').toLowerCase();
        searchTimer = setTimeout(function () {
            fileTreeView.find('.list-group-item.file-item').each(function () {
                var name = $(this).find('.item-name').text().toLowerCase();
                $(this).toggle(query === '' || name.indexOf(query) !== -1);
            });
            if (query !== '') {
                fileTreeView.find('.child-list').addClass('open');
                fileTreeView.find('.dir-item').addClass('expanded');
            }
        }, 300);
    });

    fileTreeView.off('.devTree')
        .on('click.devTree', '.list-group-item', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!perms.can_view) {
                return;
            }
            var type = $(this).attr('data-type');
            var path = String($(this).attr('data-path') || '');

            if (type === 'dir') {
                $(this).toggleClass('expanded');
                $(this).next('.child-list').toggleClass('open');
                if (!$(this).data('loaded')) {
                    getDir(path, this);
                    $(this).data('loaded', true);
                }
            } else if (type === 'file') {
                if (editorInstances[path]) {
                    activateTab(path);
                } else {
                    getDir(path, this);
                }
                fileTreeView.find('.list-group-item').removeClass('active');
                $(this).addClass('active');
            }
        })
        .on('contextmenu.devTree', function (e) {
            if (!perms.can_view) {
                e.preventDefault();
                return;
            }
            var $item = $(e.target).closest('.list-group-item');
            var target = $item.length ? devTargetFromItem($item) : devTargetBlank();
            showDevCtx(e, target);
        })
        .on('scroll.devTree', hideDevCtx);

    fileToolbarTabs.off('.devTree')
        .on('click.devTree', '.zap-dev-tab', function (e) {
            if ($(e.target).closest('.tab-close').length) {
                return;
            }
            activateTab(String($(this).attr('data-path') || ''));
        })
        .on('click.devTree', '.tab-close', function (e) {
            e.stopPropagation();
            closeTab(String($(this).closest('.zap-dev-tab').attr('data-path') || ''));
        });

    var $devCtx = $('#devTreeContextMenu');
    var devCtxTarget = null;

    function showDevCtx(e, target) {
        if (!perms.can_view) {
            return;
        }
        devCtxTarget = target;
        $devCtx.find('[data-act="newfile"], [data-act="newdir"], [data-act="rename"], [data-act="delete"], [data-write-divider]').toggle(!!perms.can_edit);
        $devCtx.find('[data-act="rename"], [data-act="delete"]').toggleClass('disabled', !target.name);
        $devCtx.css({display: 'block', left: 0, top: 0});
        var w = $devCtx.outerWidth();
        var h = $devCtx.outerHeight();
        var left = Math.max(4, Math.min(e.clientX, window.innerWidth - w - 8));
        var top = Math.max(4, Math.min(e.clientY, window.innerHeight - h - 8));
        $devCtx.css({left: left + 'px', top: top + 'px'});
        e.preventDefault();
    }

    function hideDevCtx() {
        $devCtx.hide();
        devCtxTarget = null;
    }

    $devCtx.off('.devEditor')
        .on('click.devEditor', '[data-act]', function (e) {
            e.preventDefault();
            var act = $(this).attr('data-act');
            var t = devCtxTarget;
            hideDevCtx();
            if (!t || (act !== 'refresh' && !perms.can_edit)) {
                return;
            }
            if (act === 'newfile') {
                openDevNewFile(t.createIn);
            } else if (act === 'newdir') {
                openDevNewDir(t.createIn);
            } else if (act === 'rename' && t.name) {
                openDevRename(t.name, t.parent);
            } else if (act === 'delete' && t.name) {
                confirmDevDelete(t);
            } else if (act === 'refresh') {
                reloadDevDir(t.type === 'dir' ? t.path : t.createIn);
            }
        });

    $(document).off('mousedown.devEditor keyup.devEditor')
        .on('mousedown.devEditor', function (e) {
            if (!$(e.target).closest('#devTreeContextMenu').length) {
                hideDevCtx();
            }
        })
        .on('keyup.devEditor', function (e) {
            if (e.key === 'Escape') {
                hideDevCtx();
            }
        });
    $(window).off('.devEditor').on('scroll.devEditor resize.devEditor', hideDevCtx);

    if (perms.can_view) {
        getDir(perms.initial_path || '/', null);
    }
})(jQuery);
</script>
