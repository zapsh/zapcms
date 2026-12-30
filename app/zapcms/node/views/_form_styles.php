<style>
/* ── 顶部栏目导航条：独立浅色圆角条，禁止链接下划线与层级挤压 ── */
.app-main > .app-content-header > .container-fluid > .row { display: none !important; }
.app-main > .app-content-header { padding: 0 !important; border-bottom: 0 !important; background: transparent !important; }
.app-content-header .zap-top-catalog-nav {
    margin: 0 0 .7rem !important; padding: .3rem .5rem !important;
    background: var(--bs-body-bg); border: 1px solid var(--bs-border-color) !important;
    border-radius: .5rem; box-shadow: 0 1px 2px rgba(16,24,40,.03);
}
.app-content-header .zap-top-catalog-nav a,
.app-content-header .zap-top-catalog-nav a:hover,
.app-content-header .zap-top-catalog-nav a:focus { text-decoration: none !important; }
.app-content-header .zap-top-catalog-menu { display: flex; flex-wrap: wrap; align-items: center; gap: .15rem; }
.app-content-header .zap-top-catalog-entry {
    border-radius: .4rem; min-height: 32px; background: transparent !important;
}
.app-content-header .zap-top-catalog-entry:hover { background: var(--bs-tertiary-bg, #f1f3f5) !important; }
.app-content-header .zap-top-catalog-entry.active { background: transparent !important; }
.app-content-header .zap-top-catalog-link {
    padding: .3rem .55rem; font-size: .8125rem; line-height: 1.4; gap: .35rem;
    color: var(--bs-body-color); border-radius: .4rem; text-decoration: none;
}
.app-content-header .zap-top-catalog-link i { color: var(--bs-secondary-color); font-size: .75rem; width: 14px; text-align: center; }
.app-content-header .zap-top-catalog-entry.active > .zap-top-catalog-link,
.app-content-header .zap-top-catalog-dropdown .zap-top-catalog-entry.active > .zap-top-catalog-link {
    color: var(--bs-primary); font-weight: 600; background: rgba(13, 110, 253, .09);
}
.app-content-header .zap-top-catalog-entry.active > .zap-top-catalog-link i { color: var(--bs-primary); }
.app-content-header .zap-top-catalog-toggle {
    border-radius: .3rem; margin-right: .15rem; padding: .28rem .35rem; color: var(--bs-secondary-color);
}
.app-content-header .zap-top-catalog-toggle:hover { color: var(--bs-primary); background: rgba(13,110,253,.08); }
.app-content-header .zap-top-catalog-dropdown {
    min-width: 200px; padding: .3rem; border-radius: .5rem; z-index: 1075 !important;
    background: var(--bs-body-bg); border: 1px solid var(--bs-border-color);
}
.app-content-header .zap-top-catalog-dropdown .zap-top-catalog-node { position: relative; }
.app-content-header .zap-top-catalog-dropdown .zap-top-catalog-entry { border-radius: .35rem; }
.app-content-header .zap-top-catalog-dropdown .zap-top-catalog-link {
    width: 100%; padding: .4rem .55rem; font-weight: 400; border-radius: .35rem; color: var(--bs-body-color);
}
.app-content-header .zap-top-catalog-dropdown .zap-top-catalog-entry.active > .zap-top-catalog-link { font-weight: 600; }
.app-content-header .zap-top-catalog-dropdown .zap-top-catalog-entry:hover > .zap-top-catalog-link { background: rgba(13,110,253,.07); color: var(--bs-primary); }
.app-content-header .zap-top-catalog-dropdown .dropdown-submenu > .dropdown-menu { left: 100%; top: -.3rem; margin-left: 2px; }
[data-bs-theme="dark"] .app-content-header .zap-top-catalog-entry:hover { background: rgba(255,255,255,.06) !important; }
[data-bs-theme="dark"] .app-content-header .zap-top-catalog-link { color: #d0d5dd; }
[data-bs-theme="dark"] .app-content-header .zap-top-catalog-entry.active > .zap-top-catalog-link { color: #84b6ff; background: rgba(13,110,253,.2); }

/* ── 编辑器主卡片 ── */
.zap-editor-card {
    border: 1px solid var(--bs-border-color); border-radius: .6rem;
    box-shadow: 0 1px 3px rgba(16,24,40,.04); background: var(--bs-body-bg);
}
.zap-editor-card > .card-header { padding: 0; border-bottom: 0; background: transparent; border-radius: .6rem .6rem 0 0; }
.zap-editor-topbar { min-height: 52px; gap: .65rem; }
.zap-editor-doc-title { min-width: 0; display: flex; align-items: center; font-size: .9rem; font-weight: 600; color: var(--bs-body-color); }
.zap-editor-doc-title .fa-file-alt { flex: 0 0 auto; }
.zap-editor-doc-title-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
.zap-editor-topbar .btn-tool {
    width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center;
    color: var(--bs-secondary-color); border: 1px solid transparent; border-radius: .375rem; text-decoration: none;
}
.zap-editor-topbar .btn-tool:hover,
.zap-editor-topbar .btn-tool.active { color: var(--bs-primary); background: rgba(13,110,253,.08); border-color: rgba(13,110,253,.15); }
.zap-editor-topbar .btn-primary.btn-sm { height: 32px; display: inline-flex; align-items: center; padding: 0 .75rem; font-size: .8125rem; }
.zap-editor-topbar .dropdown-menu { z-index: 1080; font-size: .82rem; }
.zap-status-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; flex: 0 0 auto; }

/* ── 双栏布局：左侧正文 + 右侧分组卡片栏 ── */
.zap-editor-card > .card-body { padding: 0; }
.zap-editor-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; align-items: stretch; }
.zap-editor-main { padding: 1.2rem 1.35rem; min-width: 0; }
.zap-editor-side {
    padding: .95rem; border-left: 1px solid var(--bs-border-color);
    background: var(--bs-tertiary-bg, #f8f9fa); display: flex; flex-direction: column; gap: .8rem;
    border-bottom-right-radius: .6rem; min-width: 0;
}
.zap-editor-card > .card-footer { background: var(--bs-body-bg); border-top: 1px solid var(--bs-border-color); font-size: .78rem; border-radius: 0 0 .6rem .6rem; }

/* 侧栏可折叠分组卡片 */
.zap-side-card { background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .5rem; padding: .7rem .8rem; }
.zap-side-head {
    display: flex; align-items: center; justify-content: space-between; width: 100%;
    padding: 0; border: 0; background: transparent; font-weight: 600; font-size: .82rem; color: var(--bs-body-color); text-align: left;
}
.zap-side-head > span { display: inline-flex; align-items: center; gap: .45rem; }
.zap-side-head > span > i:first-child { color: var(--bs-primary); font-size: .8rem; width: 14px; text-align: center; }
.zap-side-head .zap-side-chevron { font-size: .68rem; color: var(--bs-secondary-color); transition: transform .18s ease; }
.zap-side-head[aria-expanded="false"] .zap-side-chevron { transform: rotate(-90deg); }
.zap-side-body { padding-top: .75rem; }
.zap-side-card .form-label { font-size: .77rem; font-weight: 500; margin-bottom: .32rem; color: var(--bs-body-color); }
.zap-side-card .form-control-sm, .zap-side-card .form-select-sm { font-size: .8rem; border-color: var(--bs-border-color); }
.zap-side-card .form-control-sm:focus, .zap-side-card .form-select-sm:focus { border-color: rgba(13,110,253,.55); box-shadow: 0 0 0 .18rem rgba(13,110,253,.12); }
.zap-side-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .65rem .7rem; }
.zap-side-span2 { grid-column: 1 / -1; }
.zap-author-box { display: flex; align-items: center; gap: .45rem; height: 31px; min-width: 0; }
.zap-author-avatar {
    display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto;
    width: 24px; height: 24px; border-radius: 50%; background: rgba(13,110,253,.12); color: var(--bs-primary);
    font-size: .75rem; font-weight: 600;
}
.zap-pub-quick { display: flex; align-items: center; gap: .4rem; margin-top: .4rem; }
.zap-pub-quick .btn { font-size: .73rem; padding: .15rem .5rem; }
.zap-top-switch-row { display: flex; align-items: center; justify-content: space-between; padding: .35rem 0 .1rem; }
.zap-top-switch-row .form-check { min-height: auto; padding-left: 2.4rem; margin-bottom: 0; }

/* 分类树 */
.zap-cat-list {
    max-height: 205px; overflow-y: auto; border: 1px solid var(--bs-border-color);
    border-radius: .4rem; padding: .3rem; background: var(--bs-body-bg);
}
.zap-cat-item {
    display: flex; align-items: center; gap: .45rem; margin: 0; padding: .24rem .4rem;
    border-radius: .3rem; cursor: pointer; font-size: .8rem; line-height: 1.4; color: var(--bs-body-color);
}
.zap-cat-item:hover { background: var(--bs-tertiary-bg, #f3f5f7); }
.zap-cat-item .form-check-input {
    float: none; margin: 0; flex: 0 0 auto; width: 15px; height: 15px; cursor: pointer; accent-color: var(--bs-primary);
}
.zap-cat-item .zap-cat-title { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.zap-cat-item.is-checked .zap-cat-title { color: var(--bs-primary); font-weight: 500; }
.zap-cat-count { font-size: .72rem; font-weight: 400; color: var(--bs-secondary-color); }
.zap-cat-filter { margin-bottom: .4rem; }

/* 标签输入 */
.zap-tag-box {
    display: flex; flex-wrap: wrap; align-items: center; gap: .3rem;
    min-height: 34px; padding: .25rem .45rem; border: 1px solid var(--bs-border-color);
    border-radius: .4rem; background: var(--bs-body-bg); cursor: text;
}
.zap-tag-box:focus-within { border-color: rgba(13,110,253,.55); box-shadow: 0 0 0 .18rem rgba(13,110,253,.12); }
.zap-tag-chip {
    display: inline-flex; align-items: center; gap: .25rem; padding: .14rem .45rem .14rem .55rem;
    font-size: .74rem; line-height: 1.4; border-radius: .3rem;
    background: rgba(13,110,253,.1); color: var(--bs-primary);
}
.zap-tag-chip button { border: 0; background: transparent; color: inherit; padding: 0 .05rem; line-height: 1; font-size: .85rem; opacity: .75; }
.zap-tag-chip button:hover { opacity: 1; }
.zap-tag-input { border: 0; outline: none; background: transparent; flex: 1 1 90px; min-width: 80px; font-size: .8rem; color: var(--bs-body-color); padding: .15rem .1rem; }

/* 标题 / Slug / 正文 */
.zap-title-input { font-size: 1.05rem !important; font-weight: 600; padding: .5rem .8rem !important; }
.zap-slug-host { max-width: 175px; font-size: .75rem; color: var(--bs-secondary-color); background: var(--bs-tertiary-bg, #f8f9fa); }
.zap-slug-preview { display: flex; align-items: center; gap: .35rem; margin-top: .35rem; font-size: .75rem; color: var(--bs-secondary-color); min-width: 0; }
.zap-slug-preview a { color: var(--bs-secondary-color); text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
.zap-slug-preview a:hover { color: var(--bs-primary); text-decoration: underline; }
.zap-slug-preview .zap-copy-slug { flex: 0 0 auto; border: 0; background: transparent; color: var(--bs-secondary-color); padding: 0 .2rem; font-size: .75rem; }
.zap-slug-preview .zap-copy-slug:hover { color: var(--bs-primary); }

/* Summernote 外观 */
.zap-editor-main .note-editor.note-frame { border-color: var(--bs-border-color); border-radius: .5rem; overflow: hidden; background: var(--bs-body-bg); }
.zap-editor-main .note-editor.note-frame .note-toolbar {
    background: var(--bs-tertiary-bg, #f8f9fa); border-bottom: 1px solid var(--bs-border-color);
    padding: .3rem .4rem; display: flex; flex-wrap: wrap; align-items: center;
}
.zap-editor-main .note-toolbar .note-btn-group { float: none; margin-right: .12rem; }
.zap-editor-main .note-toolbar .note-btn { padding: .26rem .5rem; font-size: .8rem; line-height: 1.35; }
.zap-editor-main .note-editor .note-editable { padding: 1rem 1.25rem; font-size: .92rem; line-height: 1.75; overflow-wrap: break-word; word-break: break-word; background: var(--bs-body-bg); color: var(--bs-body-color); }
.zap-editor-main .note-editor .note-editable pre { white-space: pre-wrap; word-break: break-word; }
[data-bs-theme="dark"] .zap-editor-main .note-editor.note-frame .note-toolbar { background: #232931; }
[data-bs-theme="dark"] .zap-editor-main .note-toolbar .note-btn { background: transparent; color: #d0d5dd; }
[data-bs-theme="dark"] .zap-editor-main .note-toolbar .note-btn:hover { background: rgba(255,255,255,.08); color: #fff; }
[data-bs-theme="dark"] .zap-editor-main .note-toolbar .note-dropdown-menu { background: #2a313b; border-color: #3b4452; }
[data-bs-theme="dark"] .zap-editor-main .note-toolbar .note-dropdown-item { color: #d0d5dd; }

.zap-editor-meta { margin-left: auto; display: flex; align-items: center; gap: .65rem; position: relative; z-index: 8; padding-right: .25rem; }
.zap-editor-meta .dropdown-menu { z-index: 1085; min-width: 220px; }
.zap-outline-menu { max-height: 300px; overflow-y: auto; font-size: .82rem; }
.zap-outline-menu .dropdown-item { white-space: normal; }
.note-editable .zap-outline-hit { background: rgba(255, 193, 7, .3); }

/* 主图与附加图库 */
.zap-main-thumb-wrap { display: flex; align-items: center; gap: .8rem; }
.zap-main-thumb { width: 96px; height: 96px; object-fit: cover; border-radius: .45rem; border: 1px solid var(--bs-border-color); background: var(--bs-tertiary-bg); flex: 0 0 auto; }
.zap-main-thumb-actions { display: flex; flex-direction: column; align-items: stretch; gap: .3rem; min-width: 0; flex: 1; }
.gallery-list { display: flex; flex-direction: column; gap: .45rem; }
.gallery-item {
    display: flex; align-items: center; gap: .5rem; padding: .35rem;
    border: 1px solid var(--bs-border-color); border-radius: .45rem; background: var(--bs-body-bg);
}
.gallery-item img.gallery-thumb { width: 52px; height: 52px; object-fit: cover; border-radius: .35rem; flex: 0 0 auto; }
.gallery-item .gallery-meta { flex: 1 1 auto; min-width: 0; }
.gallery-item .gallery-path { font-size: .72rem; color: var(--bs-secondary-color); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.gallery-item .gallery-item-btns { display: flex; align-items: center; gap: .15rem; }
.gallery-handle { cursor: grab; color: var(--bs-secondary-color); padding: 0 .1rem; user-select: none; font-size: .8rem; }
.gallery-handle:active { cursor: grabbing; }
.gallery-item.gallery-dragging { opacity: .4; }
.gallery-item.drag-over { outline: 2px dashed var(--bs-primary); outline-offset: 2px; }

/* 自定义字段 */
.zap-meta-field-item { position: relative; border: 1px solid var(--bs-border-color); border-radius: .45rem; padding: .55rem .6rem .15rem; margin-bottom: .55rem; background: var(--bs-body-bg); }
.zap-meta-field-item > .form-label, .zap-meta-field-item .form-label { padding-right: 1rem; font-size: .77rem; }
.zap-meta-field-item > .meta-field-remove { position: absolute; top: .35rem; right: .35rem; font-size: .7rem; padding: .2rem; opacity: .65; }
.zap-meta-field-item > .meta-field-remove:hover { opacity: 1; }
.zap-meta-panel {
    position: fixed !important; width: min(390px, calc(100vw - 16px)); max-height: min(420px, calc(100vh - 24px));
    overflow-y: auto; z-index: 1090 !important; border: 1px solid var(--bs-border-color) !important;
    background: var(--bs-body-bg); color: var(--bs-body-color); border-radius: .55rem !important;
}
.meta-field-option { border-radius: .35rem; padding: .3rem .35rem; }
.meta-field-option:hover { background: var(--bs-tertiary-bg); }

/* SEO 搜索预览 */
.zap-serp-preview { padding: .65rem .75rem; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .45rem; }
.zap-serp-label { color: var(--bs-secondary-color); font-size: .7rem; margin-bottom: .25rem; }
.zap-serp-title { color: #1a0dab; font-size: .95rem; line-height: 1.35; margin-bottom: .15rem; word-break: break-word; }
.zap-serp-url { color: #006621; font-size: .73rem; margin-bottom: .25rem; word-break: break-all; }
.zap-serp-desc { color: #545454; font-size: .78rem; line-height: 1.5; word-break: break-word; }
[data-bs-theme="dark"] .zap-serp-preview { background: var(--bs-body-bg); }
[data-bs-theme="dark"] .zap-serp-title { color: #8ab4f8; }
[data-bs-theme="dark"] .zap-serp-url { color: #81c995; }
[data-bs-theme="dark"] .zap-serp-desc { color: #c9d1d9; }

/* 未保存状态标记 */
.zap-dirty-badge { font-size: .7rem; font-weight: 500; padding: .2rem .45rem; border-radius: .3rem; background: rgba(255, 193, 7, .18); color: #997404; flex: 0 0 auto; }
[data-bs-theme="dark"] .zap-dirty-badge { color: #ffd35a; }
.zap-saving #zapSaveMainBtn { pointer-events: none; opacity: .85; }

/* 专注模式与 Summernote 全屏 */
.zap-editor-card.zap-editor-focus .zap-editor-layout { grid-template-columns: 1fr; }
.zap-editor-card.zap-editor-focus .zap-editor-side { display: none; }
body.note-fullscreen-body .app-header,
body.note-fullscreen-body .app-sidebar,
body.note-fullscreen-body .app-content-header,
body.note-fullscreen-body .app-footer,
body.note-fullscreen-body .zap-editor-card > .card-header,
body.note-fullscreen-body .zap-editor-card > .card-footer,
body.note-fullscreen-body .zap-editor-side { display: none !important; }
body.note-fullscreen-body .note-editor.note-frame.fullscreen { z-index: 3000 !important; height: 100vh !important; background: var(--bs-body-bg, #fff); }

@media (max-width: 1199.98px) {
    .zap-editor-layout { grid-template-columns: minmax(0, 1fr) 312px; }
}
@media (max-width: 991.98px) {
    .zap-editor-layout { grid-template-columns: 1fr; }
    .zap-editor-side { border-left: 0; border-top: 1px solid var(--bs-border-color); border-radius: 0 0 .6rem .6rem; }
    .zap-editor-main { padding: 1rem; }
    .zap-editor-doc-title { font-size: .82rem; }
}
</style>
