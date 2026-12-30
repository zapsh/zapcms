<?php
use zap\facades\Url;
use zapcms\models\Comment;

IS_AJAX !== true && $this->layout('layouts/common');

$totalAll    = $totalAll ?? 0;
$pendingCnt  = $pendingCnt ?? 0;
$approvedCnt = $approvedCnt ?? 0;
$spamCnt     = $spamCnt ?? 0;
$parentMap   = $parentMap ?? [];
$page        = $page ?? 1;
$pages       = $pages ?? 1;
$perPage     = $perPage ?? 20;
$canEdit     = $can_edit ?? false;
$canDelete   = $can_delete ?? false;
$hasFilter   = $keyword !== '' || $status !== '' || $objectType !== '';
$showCheck   = $canEdit || $canDelete;

$baseParams = [];
if ($keyword !== '') { $baseParams['keyword'] = $keyword; }
if ($status !== '') { $baseParams['status'] = $status; }
if ($objectType !== '') { $baseParams['object_type'] = $objectType; }
if ($perPage !== 20) { $baseParams['per_page'] = $perPage; }

$cmUrl = function (array $overrides = []) use ($baseParams): string {
    $q = array_merge($baseParams, $overrides);
    foreach ($q as $k => $v) {
        if ($v === '' || $v === null || ($k === 'page' && (int)$v === 1) || ($k === 'per_page' && (int)$v === 20)) {
            unset($q[$k]);
        }
    }
    return Url::action('Comment@index') . ($q ? '?' . http_build_query($q) : '');
};

$fromNum = $total > 0 ? ($page - 1) * $perPage + 1 : 0;
$toNum   = min($page * $perPage, $total);

$pageItems = [];
if ($pages <= 7) {
    $pageItems = range(1, $pages);
} else {
    $pageItems = [1];
    $start = max(2, $page - 2);
    $end = min($pages - 1, $page + 2);
    if ($start > 2) { $pageItems[] = '…'; }
    for ($i = $start; $i <= $end; $i++) { $pageItems[] = $i; }
    if ($end < $pages - 1) { $pageItems[] = '…'; }
    $pageItems[] = $pages;
}
$colspan = ($showCheck ? 1 : 0) + 6;
$statusCntMap = ['0' => $pendingCnt, '1' => $approvedCnt, '2' => $spamCnt];
$pillThemeMap = ['0' => 'amber', '1' => 'green', '2' => 'red'];
$actionColWidth = $canEdit ? 172 : 96;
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

.cm-stat-link { display: block; border-radius: .85rem; text-decoration: none !important; color: inherit !important; }
.cm-stat-link:focus-visible { outline: 2px solid #86b7fe; outline-offset: 2px; }
.cm-stat.card {
    position: relative; border: 1px solid var(--bs-border-color) !important; border-radius: .85rem;
    background: var(--bs-body-bg); box-shadow: 0 2px 8px rgba(15, 23, 42, .03);
    transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
}
.cm-stat.card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(15, 23, 42, .07); border-color: rgba(13, 110, 253, .3) !important; }
.cm-stat-ico { width: 40px; height: 40px; border-radius: .7rem; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
.cm-stat-num { font-size: 1.35rem; font-weight: 700; color: var(--bs-emphasis-color); line-height: 1.2; font-variant-numeric: tabular-nums; }
.cm-stat-label { font-size: .77rem; color: var(--bs-secondary-color); margin-top: .15rem; }
.cm-stat-arrow { margin-left: auto; align-self: flex-start; font-size: .72rem; color: var(--bs-secondary-color); opacity: 0; transform: translateX(-4px); transition: all .18s ease; }
.cm-stat-link:hover .cm-stat-arrow, .cm-stat.is-active .cm-stat-arrow { opacity: .75; transform: translateX(0); }
.cm-stat.s-blue.is-active { border-color: rgba(13, 110, 253, .45) !important; box-shadow: 0 4px 14px rgba(13, 110, 253, .12); }
.cm-stat.s-blue .cm-stat-ico { background: rgba(13, 110, 253, .1); color: #0d6efd; }
.cm-stat.s-blue .cm-stat-arrow { color: #0d6efd; }
.cm-stat.s-amber.is-active { border-color: rgba(217, 154, 0, .5) !important; box-shadow: 0 4px 14px rgba(217, 154, 0, .13); }
.cm-stat.s-amber .cm-stat-ico { background: rgba(255, 193, 7, .15); color: #d68910; }
.cm-stat.s-amber .cm-stat-arrow { color: #d68910; }
.cm-stat.s-green.is-active { border-color: rgba(25, 135, 84, .45) !important; box-shadow: 0 4px 14px rgba(25, 135, 84, .12); }
.cm-stat.s-green .cm-stat-ico { background: rgba(25, 135, 84, .11); color: #198754; }
.cm-stat.s-green .cm-stat-arrow { color: #198754; }
.cm-stat.s-red.is-active { border-color: rgba(220, 53, 69, .45) !important; box-shadow: 0 4px 14px rgba(220, 53, 69, .11); }
.cm-stat.s-red .cm-stat-ico { background: rgba(220, 53, 69, .1); color: #dc3545; }
.cm-stat.s-red .cm-stat-arrow { color: #dc3545; }

.cm-card.card { border: 1px solid var(--bs-border-color) !important; border-radius: .85rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .035); background: var(--bs-body-bg); overflow: hidden; }
.cm-head { padding: 1rem 1.15rem .85rem; }
.cm-head-main { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .7rem 1rem; }
.cm-view-title { display: inline-flex; align-items: center; gap: .55rem; font-size: .98rem; font-weight: 600; color: var(--bs-emphasis-color); }
.cm-view-icon { width: 32px; height: 32px; border-radius: .55rem; display: inline-flex; align-items: center; justify-content: center; font-size: .85rem; color: #0d6efd; background: rgba(13, 110, 253, .1); }
.cm-count-pill { padding: .15rem .58rem; border-radius: 999px; font-size: .74rem; font-weight: 600; background: rgba(13, 110, 253, .09); color: #0d6efd; font-variant-numeric: tabular-nums; }
.cm-sub-count { font-size: .75rem; font-weight: 400; color: var(--bs-secondary-color); }

.cm-tools { display: flex; align-items: center; flex-wrap: nowrap; gap: .5rem; }
.cm-search-group { width: 264px; flex-shrink: 0; height: 32px; border-radius: 999px; }
.cm-search-group > .input-group-text {
    height: 32px; background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-secondary-color);
    border-radius: 999px 0 0 999px !important; border-right: 0 !important; padding-left: .8rem; padding-right: .4rem; font-size: .76rem;
}
.cm-search-group > .form-control {
    height: 32px; background: var(--bs-body-bg); border-color: var(--bs-border-color); color: var(--bs-body-color);
    border-left: 0 !important; border-right: 0 !important; font-size: .8rem; padding: 0 .3rem; border-radius: 0 !important; box-shadow: none !important;
}
.cm-search-group > .form-control::placeholder { color: var(--bs-secondary-color); opacity: .85; }
.cm-tools .cm-search-btn.btn {
    height: 32px; display: inline-flex; align-items: center; justify-content: center;
    padding: 0 .85rem !important; font-size: .78rem; line-height: 1; border-radius: 0 999px 999px 0 !important;
    background: rgba(13, 110, 253, .09); color: #0d6efd; border: 1px solid var(--bs-border-color); border-left: 1px solid rgba(13, 110, 253, .16);
}
.cm-tools .cm-search-btn.btn:hover { background: rgba(13, 110, 253, .17); color: #0d6efd; }
.cm-search-group:focus-within > .input-group-text,
.cm-search-group:focus-within > .form-control,
.cm-search-group:focus-within > .cm-search-btn.btn { border-color: #86b7fe !important; }
.cm-type-select.form-select-sm {
    width: auto; min-width: 116px; height: 32px; flex-shrink: 0;
    border-radius: 999px !important; font-size: .8rem; padding: 0 2rem 0 .8rem;
    background-color: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color);
}
.cm-type-select.form-select-sm:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .1); }
.cm-reset-btn {
    height: 32px; display: inline-flex; align-items: center; gap: .35rem; padding: 0 .7rem; border-radius: 999px;
    font-size: .78rem; color: var(--bs-secondary-color); text-decoration: none; border: 1px solid transparent; transition: all .15s ease; white-space: nowrap;
}
.cm-reset-btn:hover { color: #0d6efd; background: rgba(13, 110, 253, .07); border-color: rgba(13, 110, 253, .18); }

.cm-pills { display: flex; align-items: center; flex-wrap: wrap; gap: .45rem; margin-top: .85rem; }
.cm-pill {
    display: inline-flex; align-items: center; gap: .4rem; padding: .3rem .75rem;
    border: 1px solid var(--bs-border-color); border-radius: 999px; background: var(--bs-body-bg);
    color: var(--bs-secondary-color); font-size: .8rem; text-decoration: none; transition: all .15s ease; white-space: nowrap;
}
.cm-pill:hover { color: #0d6efd; border-color: rgba(13, 110, 253, .3); background: rgba(13, 110, 253, .04); }
.cm-pill-cnt {
    min-width: 20px; text-align: center; padding: .04rem .36rem; border-radius: 999px; font-size: .69rem; line-height: 1.3;
    background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-weight: 600; font-variant-numeric: tabular-nums;
}
.cm-pill .cm-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.cm-pill.p-amber .cm-dot { background: #e0a800; }
.cm-pill.p-green .cm-dot { background: #198754; }
.cm-pill.p-red .cm-dot { background: #dc3545; }
.cm-pill.p-blue.active { background: rgba(13, 110, 253, .1); border-color: rgba(13, 110, 253, .32); color: #0d6efd; font-weight: 600; }
.cm-pill.p-blue.active .cm-pill-cnt { background: #0d6efd; color: #fff; }
.cm-pill.p-amber.active { background: rgba(255, 193, 7, .13); border-color: rgba(217, 154, 0, .42); color: #a16207; font-weight: 600; }
.cm-pill.p-amber.active .cm-pill-cnt { background: #d99a00; color: #fff; }
.cm-pill.p-green.active { background: rgba(25, 135, 84, .11); border-color: rgba(25, 135, 84, .35); color: #198754; font-weight: 600; }
.cm-pill.p-green.active .cm-pill-cnt { background: #198754; color: #fff; }
.cm-pill.p-red.active { background: rgba(220, 53, 69, .1); border-color: rgba(220, 53, 69, .32); color: #dc3545; font-weight: 600; }
.cm-pill.p-red.active .cm-pill-cnt { background: #dc3545; color: #fff; }

.cm-filter-chips { display: inline-flex; align-items: center; flex-wrap: wrap; gap: .35rem; margin-left: auto; }
.cm-filter-chip {
    display: inline-flex; align-items: center; gap: .3rem; max-width: 100%; padding: .22rem .38rem .22rem .6rem;
    border-radius: 999px; font-size: .74rem; background: rgba(13, 110, 253, .07); color: #0d6efd; border: 1px solid rgba(13, 110, 253, .16);
}
.cm-filter-chip .chip-label { max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.cm-filter-chip a { display: inline-flex; align-items: center; justify-content: center; width: 18px; height: 18px; border-radius: 50%; color: inherit; text-decoration: none; font-size: .68rem; }
.cm-filter-chip a:hover { background: rgba(13, 110, 253, .16); color: #0d6efd; }

.cm-table { --bs-table-bg: transparent; }
.cm-table > :not(caption) > * > * { padding: .85rem .8rem; border-color: var(--bs-border-color); vertical-align: middle; }
.cm-table > tbody > tr:first-child > * { border-top: 1px solid var(--bs-border-color); }
.cm-table thead th { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .75rem; font-weight: 600; border-bottom: 1px solid var(--bs-border-color); border-top: 0; padding-top: .62rem !important; padding-bottom: .62rem !important; white-space: nowrap; }
.cm-table.table-hover > tbody > tr:hover > * { background-color: rgba(13, 110, 253, .024); }
.cm-table > tbody > tr.is-checked > * { background-color: rgba(13, 110, 253, .055); }
.cm-table .form-check-input { cursor: pointer; }
.cm-id { font-size: .77rem; color: var(--bs-secondary-color); }
.cm-avatar { width: 34px; height: 34px; border-radius: .62rem; font-weight: 600; font-size: .86rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
.cm-avatar.cv-0 { background: rgba(13, 110, 253, .11); color: #0d6efd; }
.cm-avatar.cv-1 { background: rgba(111, 66, 193, .11); color: #6f42c1; }
.cm-avatar.cv-2 { background: rgba(25, 135, 84, .11); color: #198754; }
.cm-avatar.cv-3 { background: rgba(194, 37, 92, .11); color: #c2255c; }
.cm-avatar.cv-4 { background: rgba(230, 150, 0, .14); color: #b46800; }
.cm-avatar.cv-5 { background: rgba(13, 166, 196, .13); color: #0b8798; }
[data-bs-theme="dark"] .cm-avatar.cv-0 { color: #6ea8fe; background: rgba(13, 110, 253, .18); }
[data-bs-theme="dark"] .cm-avatar.cv-1 { color: #b197fc; background: rgba(111, 66, 193, .2); }
[data-bs-theme="dark"] .cm-avatar.cv-2 { color: #4ade80; background: rgba(25, 135, 84, .2); }
[data-bs-theme="dark"] .cm-avatar.cv-3 { color: #f472b6; background: rgba(194, 37, 92, .2); }
[data-bs-theme="dark"] .cm-avatar.cv-4 { color: #fbbf24; background: rgba(230, 150, 0, .2); }
[data-bs-theme="dark"] .cm-avatar.cv-5 { color: #22d3ee; background: rgba(13, 166, 196, .2); }

.cm-author { font-weight: 600; font-size: .86rem; color: var(--bs-emphasis-color); }
.cm-admin-badge { font-size: .67rem; padding: .08rem .4rem; border-radius: .3rem; background: rgba(111, 66, 193, .1); color: #6f42c1; font-weight: 500; }
[data-bs-theme="dark"] .cm-admin-badge { color: #b197fc; background: rgba(111, 66, 193, .2); }
.cm-reply-badge { background: rgba(13, 110, 253, .08); color: #0d6efd; font-size: .68rem; padding: .08rem .42rem; border-radius: .3rem; font-weight: 500; }
.cm-link-chip { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; font-size: .7rem; color: var(--bs-secondary-color); text-decoration: none; }
.cm-link-chip:hover { background: rgba(13, 110, 253, .09); color: #0d6efd; }
.cm-meta-line { display: flex; align-items: center; flex-wrap: wrap; gap: .15rem .85rem; margin-top: .18rem; font-size: .72rem; color: var(--bs-secondary-color); }
.cm-meta-item { display: inline-flex; align-items: center; gap: .28rem; font-size: .72rem; color: var(--bs-secondary-color); }
.cm-meta-item i { font-size: .67rem; opacity: .8; }
.cm-meta-email { cursor: copy; border-radius: .3rem; transition: color .15s ease; }
.cm-meta-email:hover { color: #0d6efd; }

.cm-parent-quote {
    margin-top: .38rem; padding: .28rem .6rem; border-left: 2px solid rgba(13, 110, 253, .3); border-radius: 0 .4rem .4rem 0;
    background: var(--bs-tertiary-bg); font-size: .74rem; line-height: 1.5; color: var(--bs-secondary-color);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 680px;
}
.cm-parent-quote .cm-pq-author { color: #0d6efd; font-weight: 500; }
.cm-parent-quote.is-deleted { border-left-color: rgba(108, 117, 125, .35); font-style: normal; opacity: .85; }

.cm-content-wrap { margin-top: .32rem; max-width: 760px; }
.cm-content { font-size: .83rem; line-height: 1.65; color: var(--bs-body-color); white-space: pre-wrap; word-break: break-word; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
.cm-content-wrap.is-expanded .cm-content { display: block; -webkit-line-clamp: unset; overflow: visible; }
.cm-expand-btn { border: 0; background: transparent; padding: 0; margin-top: .2rem; font-size: .73rem; color: #0d6efd; display: inline-flex; align-items: center; gap: .25rem; cursor: pointer; }
.cm-expand-btn:hover { text-decoration: underline; }

.cm-obj-pill { display: inline-block; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); font-size: .69rem; padding: .1rem .45rem; border-radius: .35rem; margin-bottom: .28rem; border: 1px solid var(--bs-border-color); }
.cm-obj-title { font-size: .79rem; color: var(--bs-body-color); line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; max-width: 205px; text-decoration: none; margin-bottom: .22rem; }
.cm-obj-link:hover { color: #0d6efd; }
.cm-obj-meta { display: flex; align-items: center; flex-wrap: nowrap; gap: .55rem; font-size: .71rem; color: var(--bs-secondary-color); white-space: nowrap; }
.cm-obj-meta > span { flex-shrink: 0; }
.cm-obj-preview { flex-shrink: 0; white-space: nowrap; color: var(--bs-secondary-color); text-decoration: none; font-size: .7rem; display: inline-flex; align-items: center; gap: .22rem; }
.cm-date-main { font-size: .78rem; color: var(--bs-body-color); white-space: nowrap; font-variant-numeric: tabular-nums; }
.cm-obj-preview:hover { color: #0d6efd; }

.cm-status-pill { display: inline-flex; align-items: center; gap: .35rem; padding: .22rem .62rem; border-radius: 999px; font-size: .74rem; font-weight: 500; white-space: nowrap; }
.cm-status-pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; }
.cm-status-pill.is-0 { background: rgba(255, 193, 7, .14); color: #a16207; }
.cm-status-pill.is-0::before { background: #e0a800; }
.cm-status-pill.is-1 { background: rgba(25, 135, 84, .11); color: #198754; }
.cm-status-pill.is-1::before { background: #198754; }
.cm-status-pill.is-2 { background: rgba(220, 53, 69, .1); color: #dc3545; }
.cm-status-pill.is-2::before { background: #dc3545; }
[data-bs-theme="dark"] .cm-status-pill.is-0 { color: #fbbf24; }
[data-bs-theme="dark"] .cm-status-pill.is-1 { color: #4ade80; }
[data-bs-theme="dark"] .cm-status-pill.is-2 { color: #f87171; }

.cm-row-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: .15rem; }
.cm-act {
    width: 30px; height: 30px; padding: 0; border-radius: .5rem; border: 0; background: transparent;
    color: var(--bs-secondary-color); display: inline-flex; align-items: center; justify-content: center; font-size: .84rem; transition: all .15s ease;
}
.cm-act:hover { color: #0d6efd; background: rgba(13, 110, 253, .09); }
.cm-act.ok:hover { color: #198754; background: rgba(25, 135, 84, .1); }
.cm-act.pend:hover, .cm-act.warn:hover { color: #d68910; background: rgba(255, 193, 7, .14); }
.cm-act.del:hover { color: #dc3545; background: rgba(220, 53, 69, .1); }

.cm-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .65rem .9rem; padding: .75rem 1.15rem; border-top: 1px solid var(--bs-border-color); background: var(--bs-body-bg); }
.cm-foot-left { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; }
.cm-range { font-size: .77rem; color: var(--bs-secondary-color); white-space: nowrap; }
.cm-sel-cnt { font-size: .77rem; color: var(--bs-secondary-color); font-weight: 500; white-space: nowrap; font-variant-numeric: tabular-nums; transition: color .15s ease; }
.cm-sel-cnt.has-sel { color: #0d6efd; }
.cm-foot-sep { width: 1px; height: 16px; background: var(--bs-border-color); margin: 0 .2rem; }
.cm-batch-btn { font-size: .77rem; line-height: 1.4; }
.cm-batch-btn:disabled, .cm-batch-btn.disabled {
    background: var(--bs-tertiary-bg) !important; border-color: var(--bs-border-color) !important;
    color: var(--bs-secondary-color) !important; opacity: .75;
}
.cm-batch-btn.has-selected[data-kind="approve"] { background: rgba(25, 135, 84, .1); border-color: rgba(25, 135, 84, .32); color: #198754; }
.cm-batch-btn.has-selected[data-kind="approve"]:hover { background: #198754 !important; border-color: #198754 !important; color: #fff !important; }
.cm-batch-btn.has-selected[data-kind="spam"] { background: rgba(230, 150, 0, .12); border-color: rgba(217, 154, 0, .35); color: #b46800; }
.cm-batch-btn.has-selected[data-kind="spam"]:hover { background: #d99a00 !important; border-color: #d99a00 !important; color: #fff !important; }
.cm-batch-btn.has-selected[data-kind="remove"] { background: rgba(220, 53, 69, .1); border-color: rgba(220, 53, 69, .32); color: #dc3545; }
.cm-batch-btn.has-selected[data-kind="remove"]:hover { background: #dc3545 !important; border-color: #dc3545 !important; color: #fff !important; }
.cm-foot-right { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: .6rem; margin-left: auto; }
.cm-per-page.form-select-sm { border-radius: 999px !important; font-size: .77rem; padding: .22rem 1.8rem .22rem .7rem; background-color: var(--bs-body-bg); color: var(--bs-body-color); border-color: var(--bs-border-color); width: auto; min-width: 94px; height: 30px; }
.cm-per-page:disabled { opacity: .6; }
.cm-pagination .page-link { border: 0; border-radius: 999px !important; margin: 0 2px; font-size: .78rem; min-width: 30px; text-align: center; color: var(--bs-body-color); background: transparent; padding: .28rem .5rem; }
.cm-pagination .page-item.active .page-link { background: #0d6efd; color: #fff; }
.cm-pagination .page-item.disabled .page-link { color: var(--bs-secondary-color); opacity: .5; background: transparent; }

.cm-empty { text-align: center; padding: 3rem 1.25rem 2.8rem; color: var(--bs-secondary-color); }
.cm-empty-illust { position: relative; width: 84px; height: 84px; margin: 0 auto 1.1rem; }
.cm-ei-ring { position: absolute; inset: 0; border-radius: 50%; background: radial-gradient(circle at 50% 45%, rgba(13, 110, 253, .14), rgba(13, 110, 253, .04) 72%); border: 1px dashed rgba(13, 110, 253, .25); }
.cm-ei-main { position: absolute; inset: 14px; border-radius: 50%; background: #0d6efd; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; box-shadow: 0 8px 20px rgba(13, 110, 253, .24); }
.cm-ei-badge { position: absolute; right: 0; bottom: 2px; width: 28px; height: 28px; border-radius: 50%; background: #198754; color: #fff; border: 3px solid var(--bs-body-bg); display: flex; align-items: center; justify-content: center; font-size: .68rem; }
.cm-empty-title { font-size: .96rem; font-weight: 600; color: var(--bs-emphasis-color); margin-bottom: .4rem; }
.cm-empty-desc { font-size: .81rem; color: var(--bs-secondary-color); max-width: 470px; margin: 0 auto 1.1rem; line-height: 1.7; }
.cm-empty-tips { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: .5rem .65rem; }
.cm-empty-tips span { display: inline-flex; align-items: center; padding: .3rem .7rem; border-radius: 999px; font-size: .74rem; background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); border: 1px solid var(--bs-border-color); }
.cm-empty-tips span i { color: #0d6efd; }
.cm-empty-icon { width: 58px; height: 58px; margin: 0 auto .85rem; border-radius: 50%; background: rgba(13, 110, 253, .08); color: #0d6efd; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; }

#commentEditModal .modal-content, #commentReplyModal .modal-content { border: 0; border-radius: 1rem; overflow: hidden; box-shadow: 0 20px 50px rgba(15, 23, 42, .2); }
#commentEditModal .modal-header, #commentReplyModal .modal-header { border-bottom: 1px solid var(--bs-border-color) !important; padding: 1rem 1.35rem .85rem !important; background: var(--bs-body-bg); }
#commentEditModal .modal-title, #commentReplyModal .modal-title { font-size: 1.02rem; font-weight: 600; color: var(--bs-emphasis-color); }
#commentEditModal .modal-body, #commentReplyModal .modal-body { padding: 1rem 1.35rem 1.1rem !important; }
#commentEditModal .modal-footer, #commentReplyModal .modal-footer { border-top: 0; padding: .2rem 1.35rem 1.15rem !important; gap: .5rem; }
#commentEditModal .modal-footer .btn, #commentReplyModal .modal-footer .btn { border-radius: 999px !important; min-width: 82px; padding: .38rem 1rem !important; font-size: .82rem; }

@media (max-width: 767.98px) {
    .cm-filter-chips { margin-left: 0; }
}
@media (max-width: 575.98px) {
    .cm-stat .card-body { padding: .75rem !important; gap: .65rem !important; }
    .cm-stat-ico { width: 34px; height: 34px; border-radius: .6rem; font-size: .88rem; }
    .cm-stat-num { font-size: 1.2rem; }
    .cm-stat-label { white-space: nowrap; font-size: .72rem; }
    .cm-stat-arrow { display: none; }
    .cm-tools { flex-wrap: wrap; width: 100%; }
    .cm-search-group { width: 100%; }
    .cm-type-select.form-select-sm { flex: 1 1 auto; }
    .cm-foot-left, .cm-foot-right { width: 100%; }
    .cm-foot-sep { display: none; }
    .cm-foot-left { gap: .45rem; }
}
</style>

<!-- 统计卡片 -->
<div class="row g-3 mb-3">
    <?php
    $statCards = [
        ['key' => '',  'label' => '评论总数', 'num' => $totalAll,    'theme' => 's-blue',  'icon' => 'fa-comments',        'title' => '查看全部评论'],
        ['key' => '0', 'label' => '待审核',   'num' => $pendingCnt,  'theme' => 's-amber', 'icon' => 'fa-hourglass-half',  'title' => '筛选待审核评论'],
        ['key' => '1', 'label' => '已通过',   'num' => $approvedCnt, 'theme' => 's-green', 'icon' => 'fa-circle-check',    'title' => '筛选已通过的评论'],
        ['key' => '2', 'label' => '垃圾评论', 'num' => $spamCnt,     'theme' => 's-red',   'icon' => 'fa-ban',             'title' => '筛选垃圾评论'],
    ];
    foreach ($statCards as $sc): ?>
    <div class="col-6 col-lg-3">
        <a class="cm-stat-link" href="<?php echo e($cmUrl(['status' => $sc['key'], 'page' => 1])); ?>" title="<?php echo e($sc['title']); ?>">
            <div class="cm-stat card h-100 <?php echo $sc['theme']; ?> <?php echo $status === $sc['key'] ? 'is-active' : ''; ?>">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="cm-stat-ico"><i class="fa <?php echo $sc['icon']; ?>"></i></span>
                    <div>
                        <div class="cm-stat-num"><?php echo (int)$sc['num']; ?></div>
                        <div class="cm-stat-label"><?php echo e($sc['label']); ?></div>
                    </div>
                    <i class="fa fa-chevron-right cm-stat-arrow"></i>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="cm-card card">
    <div class="cm-head">
        <div class="cm-head-main">
            <div class="cm-view-title">
                <span class="cm-view-icon"><i class="fa fa-comments"></i></span>评论列表
                <span class="cm-count-pill" title="<?php echo $hasFilter ? '当前筛选结果条数' : '当前评论总条数'; ?>"><?php echo (int)$total; ?></span>
                <?php if ($hasFilter): ?>
                <span class="cm-sub-count">/ 全部 <?php echo (int)$totalAll; ?></span>
                <?php endif; ?>
            </div>
            <form class="cm-tools" method="get" action="<?php echo Url::action('Comment@index'); ?>">
                <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?php echo e($status); ?>"><?php endif; ?>
                <?php if ($perPage !== 20): ?><input type="hidden" name="per_page" value="<?php echo (int) $perPage; ?>"><?php endif; ?>
                <div class="input-group input-group-sm cm-search-group">
                    <span class="input-group-text"><i class="fa fa-magnifying-glass"></i></span>
                    <input type="text" name="keyword" value="<?php echo e($keyword); ?>" class="form-control" placeholder="搜索内容、昵称、邮箱或标题…" autocomplete="off" aria-label="搜索评论">
                    <button type="submit" class="btn cm-search-btn">搜索</button>
                </div>
                <select name="object_type" class="form-select form-select-sm cm-type-select" onchange="this.form.submit()" aria-label="关联模块筛选">
                    <option value="">全部模块</option>
                    <?php foreach ($objectTypes as $val => $label): ?>
                    <option value="<?php echo e((string)$val); ?>" <?php echo $objectType === (string)$val ? 'selected' : ''; ?>><?php echo e((string)$label); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($hasFilter): ?>
                <a href="<?php echo Url::action('Comment@index'); ?>" class="cm-reset-btn" title="清除全部筛选条件"><i class="fa fa-rotate-left"></i><span>重置</span></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="cm-pills">
            <a class="cm-pill p-blue <?php echo $status === '' ? 'active' : ''; ?>" href="<?php echo e($cmUrl(['status' => '', 'page' => 1])); ?>">
                全部 <span class="cm-pill-cnt"><?php echo (int)$totalAll; ?></span>
            </a>
            <?php foreach ($statusOptions as $val => $label):
                $theme = $pillThemeMap[(string)$val] ?? 'blue';
            ?>
            <a class="cm-pill p-<?php echo $theme; ?> <?php echo (string)$val === $status ? 'active' : ''; ?>" href="<?php echo e($cmUrl(['status' => (string)$val, 'page' => 1])); ?>">
                <span class="cm-dot"></span><?php echo e((string)$label); ?>
                <span class="cm-pill-cnt"><?php echo (int)($statusCntMap[(string)$val] ?? 0); ?></span>
            </a>
            <?php endforeach; ?>

            <?php if ($keyword !== '' || $objectType !== ''): ?>
            <div class="cm-filter-chips">
                <?php if ($keyword !== ''): ?>
                <span class="cm-filter-chip" title="当前关键词筛选：<?php echo e($keyword); ?>">
                    <i class="fa fa-magnifying-glass"></i><span class="chip-label">关键词：<?php echo e($keyword); ?></span>
                    <a href="<?php echo e($cmUrl(['keyword' => '', 'page' => 1])); ?>" aria-label="清除关键词筛选" title="移除关键词筛选"><i class="fa fa-xmark"></i></a>
                </span>
                <?php endif; ?>
                <?php if ($objectType !== ''): ?>
                <span class="cm-filter-chip" title="当前模块筛选">
                    <span class="chip-label">模块：<?php echo e((string)($objectTypes[$objectType] ?? $objectType)); ?></span>
                    <a href="<?php echo e($cmUrl(['object_type' => '', 'page' => 1])); ?>" aria-label="清除模块筛选" title="移除模块筛选"><i class="fa fa-xmark"></i></a>
                </span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <form id="reqForm" method="post" onsubmit="return false;">
        <div class="table-responsive">
            <table class="table table-hover cm-table mb-0">
                <thead>
                    <tr>
                        <?php if ($showCheck): ?>
                        <th class="text-center" style="width:42px;">
                            <input class="form-check-input m-0" type="checkbox" id="cmCheckAll" aria-label="全选评论" <?php echo empty($comments) ? 'disabled' : ''; ?>>
                        </th>
                        <?php endif; ?>
                        <th style="width:58px;">ID</th>
                        <th>评论内容</th>
                        <th style="width:205px;" class="d-none d-md-table-cell">关联内容</th>
                        <th style="width:96px;" class="text-center">状态</th>
                        <th style="width:114px;" class="d-none d-sm-table-cell">时间</th>
                        <th class="text-end" style="width:<?php echo $actionColWidth; ?>px;">操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($comments)): ?>
                    <tr>
                        <td colspan="<?php echo $colspan; ?>">
                            <div class="cm-empty">
                                <?php if ($hasFilter): ?>
                                    <div class="cm-empty-icon"><i class="fa fa-filter"></i></div>
                                    <div class="cm-empty-title">没有符合条件的评论</div>
                                    <div class="cm-empty-desc">当前筛选条件下没有找到评论，试试减少关键词长度、切换状态标签或更换模块筛选。</div>
                                    <a href="<?php echo Url::action('Comment@index'); ?>" class="btn btn-primary btn-sm rounded-pill px-3"><i class="fa fa-rotate-left me-1"></i>清除全部筛选</a>
                                <?php else: ?>
                                    <div class="cm-empty-illust" aria-hidden="true">
                                        <span class="cm-ei-ring"></span>
                                        <span class="cm-ei-main"><i class="fa fa-comments"></i></span>
                                        <span class="cm-ei-badge"><i class="fa fa-shield-halved"></i></span>
                                    </div>
                                    <div class="cm-empty-title">暂无评论数据</div>
                                    <div class="cm-empty-desc">访客在文章、产品等内容页面发表的评论会自动汇总到这里。收到新评论后，可在这里快速审核、回复或清理垃圾信息。</div>
                                    <div class="cm-empty-tips">
                                        <span><i class="fa fa-check-double me-1"></i>单条与批量快捷审核</span>
                                        <span><i class="fa fa-reply me-1"></i>后台直接回复访客</span>
                                        <span><i class="fa fa-filter me-1"></i>按状态与模块精准筛选</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($comments as $comment):
                        $objKey = $comment['object_type'] . ':' . $comment['object_id'];
                        $obj    = $objectInfos[$objKey] ?? null;
                        $pid    = (int)$comment['parent'];
                        $isReply = $pid > 0;
                        $parentInfo = $isReply ? ($parentMap[$pid] ?? null) : null;
                        $cid = (int) $comment['comment_id'];
                        $author = trim((string) ($comment['author'] ?? '')) !== '' ? (string)$comment['author'] : '游客';
                        $cv = hexdec(substr(md5($author), 0, 6)) % 6;
                        $statusVal = (int)$comment['approved'];
                        $authorUrl = trim((string)($comment['author_url'] ?? ''));
                        if ($authorUrl !== '' && !preg_match('#^https?://#i', $authorUrl)) { $authorUrl = ''; }
                        $createdAt = (int)($comment['created_at'] ?? 0);
                    ?>
                    <tr data-cid="<?php echo $cid; ?>">
                        <?php if ($showCheck): ?>
                        <td class="text-center">
                            <input name="ids[]" value="<?php echo $cid; ?>" class="form-check-input m-0 cm-check" type="checkbox" aria-label="选择评论 #<?php echo $cid; ?>">
                        </td>
                        <?php endif; ?>
                        <td><span class="cm-id font-monospace">#<?php echo $cid; ?></span></td>
                        <td>
                            <div class="d-flex align-items-start gap-2">
                                <span class="cm-avatar cv-<?php echo $cv; ?> mt-1"><?php echo e(mb_substr($author, 0, 1, 'UTF-8')); ?></span>
                                <div style="min-width:0;flex:1;">
                                    <div class="d-flex align-items-center flex-wrap gap-1">
                                        <span class="cm-author"><?php echo e($author); ?></span>
                                        <?php if (!empty($comment['author_id'])): ?><span class="cm-admin-badge">管理员</span><?php endif; ?>
                                        <?php if ($authorUrl !== ''): ?>
                                        <a class="cm-link-chip" href="<?php echo e($authorUrl); ?>" target="_blank" rel="nofollow noopener" title="作者主页：<?php echo e($authorUrl); ?>" aria-label="打开作者主页"><i class="fa fa-link"></i></a>
                                        <?php endif; ?>
                                        <?php if ($isReply): ?><span class="cm-reply-badge"><i class="fa fa-reply me-1"></i>回复</span><?php endif; ?>
                                    </div>
                                    <?php if (!empty($comment['author_email']) || !empty($comment['author_ip'])): ?>
                                    <div class="cm-meta-line">
                                        <?php if (!empty($comment['author_email'])): ?>
                                        <span class="cm-meta-item cm-meta-email" data-email="<?php echo e((string)$comment['author_email']); ?>" title="邮箱：<?php echo e((string)$comment['author_email']); ?>（点击复制）" role="button" tabindex="0"><i class="fa fa-envelope"></i><?php echo e((string)$comment['author_email']); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($comment['author_ip'])): ?>
                                        <span class="cm-meta-item" title="评论者 IP"><i class="fa fa-location-dot"></i><?php echo e((string)$comment['author_ip']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($isReply): ?>
                                    <?php if ($parentInfo): ?>
                                    <div class="cm-parent-quote" title="<?php echo e($parentInfo['full']); ?>"><i class="fa fa-share me-1"></i><span class="cm-pq-author">@<?php echo e($parentInfo['author']); ?></span><span>：<?php echo e($parentInfo['excerpt']); ?></span></div>
                                    <?php else: ?>
                                    <div class="cm-parent-quote is-deleted"><i class="fa fa-share me-1"></i>回复的评论 #<?php echo $pid; ?>（原评论已不在列表或已删除）</div>
                                    <?php endif; ?>
                                    <?php endif; ?>

                                    <div class="cm-content-wrap">
                                        <div class="cm-content"><?php echo e((string)$comment['content']); ?></div>
                                        <button type="button" class="cm-expand-btn d-none" aria-expanded="false">展开全文 <i class="fa fa-chevron-down"></i></button>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell">
                            <span class="cm-obj-pill"><?php echo e((string)($obj['type_title'] ?? $comment['object_type'])); ?></span>
                            <?php if (($obj['exists'] ?? true)): ?>
                                <?php if (!empty($obj['edit_url'])): ?>
                                <a class="cm-obj-title cm-obj-link" href="<?php echo e((string)$obj['edit_url']); ?>" target="_blank" rel="noopener" title="编辑关联内容：<?php echo e((string)($obj['title'] ?? '')); ?>"><?php echo e((string)($obj['title'] ?? "#{$comment['object_id']}")); ?></a>
                                <?php else: ?>
                                <div class="cm-obj-title"><?php echo e((string)($obj['title'] ?? "#{$comment['object_id']}")); ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="cm-obj-title text-danger">已删除（<?php echo e((string)($obj['title'] ?? "#{$comment['object_id']}")); ?>）</div>
                            <?php endif; ?>
                            <div class="cm-obj-meta">
                                <span>#<?php echo (int)$comment['object_id']; ?></span>
                                <?php if (!empty($obj['preview_url'])): ?>
                                <a class="cm-obj-preview" href="<?php echo e((string)$obj['preview_url']); ?>" target="_blank" rel="noopener" title="新窗口预览前台页面"><i class="fa fa-eye"></i>预览</a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="cm-status-pill is-<?php echo $statusVal; ?>"><?php echo Comment::getStatusTitle($statusVal); ?></span>
                        </td>
                        <td class="d-none d-sm-table-cell">
                            <div class="cm-date-main" title="<?php echo $createdAt > 0 ? date('Y-m-d H:i:s', $createdAt) : ''; ?>"><?php echo $createdAt > 0 ? date('Y-m-d', $createdAt) : '-'; ?></div>
                            <div class="cm-meta-item mt-1" style="white-space:nowrap;"><?php echo $createdAt > 0 ? date('H:i', $createdAt) : ''; ?></div>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="cm-row-actions">
                                <?php if ($canEdit && $statusVal !== Comment::APPROVED_YES): ?>
                                <button type="button" class="cm-act ok cm-status-btn" data-id="<?php echo $cid; ?>" data-status="<?php echo Comment::APPROVED_YES; ?>" title="通过审核" aria-label="通过评论 #<?php echo $cid; ?>"><i class="fa fa-check"></i></button>
                                <?php endif; ?>
                                <?php if ($canEdit && $statusVal !== Comment::APPROVED_PENDING): ?>
                                <button type="button" class="cm-act pend cm-status-btn" data-id="<?php echo $cid; ?>" data-status="<?php echo Comment::APPROVED_PENDING; ?>" title="退回待审" aria-label="退回评论 #<?php echo $cid; ?> 为待审核"><i class="fa fa-rotate-left"></i></button>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                <button type="button" class="cm-act cm-reply-btn" data-id="<?php echo $cid; ?>" title="回复评论" aria-label="回复评论 #<?php echo $cid; ?>"><i class="fa fa-reply"></i></button>
                                <button type="button" class="cm-act cm-edit-btn" data-id="<?php echo $cid; ?>" title="编辑评论" aria-label="编辑评论 #<?php echo $cid; ?>"><i class="fa fa-pen-to-square"></i></button>
                                <?php endif; ?>
                                <?php if ($canEdit && $statusVal !== Comment::APPROVED_SPAM): ?>
                                <button type="button" class="cm-act warn cm-status-btn" data-id="<?php echo $cid; ?>" data-status="<?php echo Comment::APPROVED_SPAM; ?>" title="标记为垃圾评论" aria-label="将评论 #<?php echo $cid; ?> 标记为垃圾评论"><i class="fa fa-ban"></i></button>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                <button type="button" class="cm-act del cm-remove-btn" data-id="<?php echo $cid; ?>" title="删除评论" aria-label="删除评论 #<?php echo $cid; ?>"><i class="fa fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="cm-foot">
            <div class="cm-foot-left">
                <span class="cm-range"><?php echo $total > 0 ? '显示 ' . $fromNum . '–' . $toNum . ' 条 / 共 ' . (int)$total . ' 条' : '共 0 条记录'; ?></span>
                <?php if ($showCheck && !empty($comments)): ?>
                    <span class="cm-foot-sep" aria-hidden="true"></span>
                    <span class="cm-sel-cnt" id="cmSelectedText">已选 <span id="cmSelectedCount">0</span> 条</span>
                    <?php if ($canEdit): ?>
                    <button type="button" class="btn btn-sm rounded-pill px-3 cm-batch-btn cm-batch-status" data-kind="approve" data-status="<?php echo Comment::APPROVED_YES; ?>" disabled title="请先勾选需要审核通过的评论">
                        <i class="fa fa-check me-1"></i><span class="batch-label">批量通过</span>
                    </button>
                    <button type="button" class="btn btn-sm rounded-pill px-3 cm-batch-btn cm-batch-status" data-kind="spam" data-status="<?php echo Comment::APPROVED_SPAM; ?>" disabled title="请先勾选需要标记为垃圾的评论">
                        <i class="fa fa-ban me-1"></i><span class="batch-label">标为垃圾</span>
                    </button>
                    <?php endif; ?>
                    <?php if ($canDelete): ?>
                    <button type="button" class="btn btn-sm rounded-pill px-3 cm-batch-btn cm-batch-remove" data-kind="remove" disabled title="请先勾选需要删除的评论">
                        <i class="fa fa-trash me-1"></i><span class="batch-label">批量删除</span>
                    </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="cm-foot-right">
                <select class="form-select form-select-sm cm-per-page" id="cmPerPage" aria-label="每页条数" title="<?php echo $total === 0 ? '当前没有评论记录' : '切换每页显示条数'; ?>" <?php echo $total === 0 ? 'disabled' : ''; ?>>
                    <?php foreach ([20, 50, 100] as $opt): ?>
                    <option value="<?php echo $opt; ?>" <?php echo $perPage === $opt ? 'selected' : ''; ?>><?php echo $opt; ?> 条/页</option>
                    <?php endforeach; ?>
                </select>
                <?php if ($pages > 1): ?>
                <ul class="pagination pagination-sm mb-0 cm-pagination">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo e($cmUrl(['page' => max(1, $page - 1)])); ?>" aria-label="上一页"><i class="fa fa-chevron-left"></i></a>
                    </li>
                    <?php foreach ($pageItems as $item): ?>
                        <?php if ($item === '…'): ?>
                        <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php else: ?>
                        <li class="page-item <?php echo $item === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo e($cmUrl(['page' => (int)$item])); ?>"><?php echo $item; ?></a>
                        </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <li class="page-item <?php echo $page >= $pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo e($cmUrl(['page' => min($pages, $page + 1)])); ?>" aria-label="下一页"><i class="fa fa-chevron-right"></i></a>
                    </li>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var cmModalInstance = null;
    var cmReplyModalInstance = null;
    var saving = false;
    var replying = false;
    var statusUrl = <?php echo json_encode(Url::action('Comment@setStatus')); ?>;
    var removeUrl = <?php echo json_encode(Url::action('Comment@remove')); ?>;
    var formUrl = <?php echo json_encode(Url::action('Comment@form')); ?>;
    var saveUrl = <?php echo json_encode(Url::action('Comment@save')); ?>;
    var replyFormUrl = <?php echo json_encode(Url::action('Comment@replyForm')); ?>;
    var replyUrl = <?php echo json_encode(Url::action('Comment@reply')); ?>;

    function getCheckedIds() {
        return $('.cm-check:checked').map(function () { return $(this).val(); }).get();
    }

    function refreshSelectionUI() {
        var $checks = $('.cm-check');
        var $checked = $checks.filter(':checked');
        var n = $checked.length;
        var $all = $('#cmCheckAll');
        if ($all.length) {
            $all.prop('checked', $checks.length > 0 && n === $checks.length);
            $all.prop('indeterminate', n > 0 && n < $checks.length);
        }
        $checks.each(function () {
            $(this).closest('tr').toggleClass('is-checked', this.checked);
        });
        $('#cmSelectedText').toggleClass('has-sel', n > 0);
        $('#cmSelectedCount').text(n);

        var labels = {
            approve: { idle: '批量通过', active: '通过 (' + n + ')', title: '将选中的 ' + n + ' 条评论设为已通过' },
            spam: { idle: '标为垃圾', active: '垃圾 (' + n + ')', title: '将选中的 ' + n + ' 条评论标为垃圾评论' },
            remove: { idle: '批量删除', active: '删除 (' + n + ')', title: '删除选中的 ' + n + ' 条评论（不可恢复）' }
        };
        $('.cm-batch-btn').each(function () {
            var $btn = $(this);
            var kind = $btn.data('kind');
            var cfg = labels[kind];
            $btn.prop('disabled', n === 0).toggleClass('has-selected', n > 0);
            if (cfg) {
                $btn.find('.batch-label').text(n > 0 ? cfg.active : cfg.idle);
                $btn.attr('title', n > 0 ? cfg.title : '请先勾选评论');
            }
        });
    }

    function initExpandable() {
        $('.cm-content-wrap').each(function () {
            var $wrap = $(this);
            if ($wrap.hasClass('is-expanded')) { return; }
            var el = $wrap.find('.cm-content').get(0);
            if (!el) { return; }
            var overflows = el.scrollHeight > el.clientHeight + 2;
            $wrap.find('.cm-expand-btn').toggleClass('d-none', !overflows);
        });
    }

    function legacyCopyText(text) {
        return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy') ? resolve() : reject(new Error('copy failed'));
            } catch (err) {
                reject(err);
            } finally {
                document.body.removeChild(ta);
            }
        });
    }

    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text).catch(function () { return legacyCopyText(text); });
        }
        return legacyCopyText(text);
    }

    function setStatus(ids, status) {
        if (!ids.length) { return; }
        $.ajax({
            url: statusUrl,
            method: 'POST',
            dataType: 'json',
            data: { ids: ids, status: status }
        }).done(function (data) {
            ZapToast.alert(data.msg || '操作完成', { bgColor: data.code === 0 ? bgSuccess : bgDanger });
            if (data.code === 0) { Zap.reload(); }
        }).fail(function () {
            ZapToast.alert('请求失败，请稍后重试', { bgColor: bgDanger });
        });
    }

    function confirmRemove(ids) {
        if (!ids.length) { return; }
        Swal.fire({
            title: ids.length > 1 ? '删除选中的 ' + ids.length + ' 条评论？' : '确定删除这条评论？',
            text: '删除后不可恢复，关联内容的评论数将同步更新。',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '确认删除',
            cancelButtonText: '取消',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function (r) {
            if (!r.isConfirmed) { return; }
            $.ajax({
                url: removeUrl,
                method: 'POST',
                dataType: 'json',
                data: { ids: ids }
            }).done(function (data) {
                ZapToast.alert(data.msg || '已删除', { bgColor: data.code === 0 ? bgSuccess : bgDanger });
                if (data.code === 0) { Zap.reload(); }
            }).fail(function () {
                ZapToast.alert('删除请求失败，请稍后重试', { bgColor: bgDanger });
            });
        });
    }

    function submitForm(m) {
        if (saving) { return; }
        var $form = $('#commentEditForm');
        if (!$form.length) { return; }
        if (!$.trim($form.find('[name="content"]').val() || '')) {
            ZapToast.alert('评论内容不能为空', { bgColor: bgWarning });
            $form.find('[name="content"]').trigger('focus');
            return;
        }
        saving = true;
        var $btn = $('#commentEditModal .modal-footer [data-index="2"]');
        $btn.prop('disabled', true).text('保存中...');
        $.ajax({
            url: saveUrl,
            method: 'POST',
            dataType: 'json',
            data: $form.serialize()
        }).done(function (data) {
            if (data.code === 0) {
                m.hide();
                ZapToast.alert(data.msg || '保存成功', { bgColor: bgSuccess });
                setTimeout(function () { Zap.reload(); }, 350);
            } else {
                ZapToast.alert(data.msg || '保存失败', { bgColor: bgDanger });
            }
        }).fail(function () {
            ZapToast.alert('保存请求失败，请稍后重试', { bgColor: bgDanger });
        }).always(function () {
            saving = false;
            $btn.prop('disabled', false).text('保存');
        });
    }

    function submitReply() {
        if (replying) { return; }
        var $form = $('#commentReplyForm');
        if (!$form.length) { return; }
        if (!$.trim($form.find('[name="content"]').val() || '')) {
            ZapToast.alert('回复内容不能为空', { bgColor: bgWarning });
            $form.find('[name="content"]').trigger('focus');
            return;
        }
        replying = true;
        var $btn = $('#commentReplyModal .modal-footer [data-index="2"]');
        $btn.prop('disabled', true).text('发布中...');
        $.ajax({
            url: replyUrl,
            method: 'POST',
            dataType: 'json',
            data: $form.serialize()
        }).done(function (data) {
            if (data.code === 0) {
                if (cmReplyModalInstance) { cmReplyModalInstance.hide(); }
                ZapToast.alert(data.msg || '回复成功', { bgColor: bgSuccess });
                setTimeout(function () { Zap.reload(); }, 350);
            } else {
                ZapToast.alert(data.msg || '回复失败', { bgColor: bgDanger });
            }
        }).fail(function () {
            ZapToast.alert('回复请求失败，请稍后重试', { bgColor: bgDanger });
        }).always(function () {
            replying = false;
            $btn.prop('disabled', false).text('发布回复');
        });
    }

    window.addOrEdit = function (id) {
        var m = ZapModal.create({
            id: 'commentEditModal',
            title: '编辑评论',
            content: '<div class="py-5 text-center"><div class="spinner-border text-primary" role="status"></div></div>',
            backdrop: false,
            url: formUrl + '?id=' + encodeURIComponent(id),
            callback: function (resp, status) {
                if (status !== 'success') {
                    $('#commentEditModal .modal-body').html('<div class="p-4 text-center text-muted"><i class="fa fa-circle-exclamation me-1"></i>加载失败，请稍后重试</div>');
                }
            },
            dialog_class: 'modal-dialog-centered modal-lg modal-dialog-scrollable',
            header_class: 'pt-4 pb-0 px-4',
            body_class: 'px-4 pt-3 pb-3',
            buttons: [
                { close: true, title: '取消', class: 'btn-outline-secondary' },
                { title: '保存', class: 'btn-primary' }
            ],
            btn2: function () { submitForm(m); }
        }, true);
        cmModalInstance = m;
        m.show();
    };

    function openReply(id) {
        var m = ZapModal.create({
            id: 'commentReplyModal',
            title: '回复评论',
            content: '<div class="py-5 text-center"><div class="spinner-border text-primary" role="status"></div></div>',
            backdrop: false,
            url: replyFormUrl + '?id=' + encodeURIComponent(id),
            callback: function (resp, status) {
                if (status !== 'success') {
                    $('#commentReplyModal .modal-body').html('<div class="p-4 text-center text-muted"><i class="fa fa-circle-exclamation me-1"></i>加载失败，请稍后重试</div>');
                    return;
                }
                setTimeout(function () { $('#commentReplyForm [name="content"]').trigger('focus'); }, 250);
            },
            dialog_class: 'modal-dialog-centered modal-lg modal-dialog-scrollable',
            header_class: 'pt-4 pb-0 px-4',
            body_class: 'px-4 pt-3 pb-3',
            buttons: [
                { close: true, title: '取消', class: 'btn-outline-secondary' },
                { title: '发布回复', class: 'btn-primary' }
            ],
            btn2: function () { submitReply(); }
        }, true);
        cmReplyModalInstance = m;
        m.show();
    }

    $(document).off('change.cmCheckAll').on('change.cmCheckAll', '#cmCheckAll', function () {
        $('.cm-check').prop('checked', $(this).prop('checked'));
        refreshSelectionUI();
    });
    $(document).off('change.cmCheck').on('change.cmCheck', '.cm-check', refreshSelectionUI);

    $(document).off('click.cmStatus').on('click.cmStatus', '.cm-status-btn', function () {
        setStatus([Number($(this).data('id'))], Number($(this).data('status')));
    });
    $(document).off('click.cmBatchStatus').on('click.cmBatchStatus', '.cm-batch-status', function () {
        setStatus(getCheckedIds(), Number($(this).data('status')));
    });
    $(document).off('click.cmBatchRemove').on('click.cmBatchRemove', '.cm-batch-remove', function () {
        confirmRemove(getCheckedIds());
    });
    $(document).off('click.cmRemove').on('click.cmRemove', '.cm-remove-btn', function () {
        confirmRemove([Number($(this).data('id'))]);
    });
    $(document).off('click.cmEdit').on('click.cmEdit', '.cm-edit-btn', function () {
        window.addOrEdit(Number($(this).data('id')));
    });
    $(document).off('click.cmReply').on('click.cmReply', '.cm-reply-btn', function () {
        openReply(Number($(this).data('id')));
    });
    $(document).off('click.cmExpand').on('click.cmExpand', '.cm-expand-btn', function () {
        var $btn = $(this);
        var $wrap = $btn.closest('.cm-content-wrap');
        var expanded = $wrap.toggleClass('is-expanded').hasClass('is-expanded');
        $btn.attr('aria-expanded', expanded ? 'true' : 'false')
            .html(expanded ? '收起 <i class="fa fa-chevron-up"></i>' : '展开全文 <i class="fa fa-chevron-down"></i>');
    });
    $(document).off('click.cmCopyEmail').on('click.cmCopyEmail', '.cm-meta-email', function () {
        var email = $(this).data('email');
        if (!email) { return; }
        copyText(String(email)).then(function () {
            ZapToast.alert('邮箱地址已复制', { bgColor: bgSuccess });
        }).catch(function () {});
    });
    $(document).off('keydown.cmCopyEmail').on('keydown.cmCopyEmail', '.cm-meta-email', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).trigger('click');
        }
    });
    $(document).off('change.cmPerPage').on('change.cmPerPage', '#cmPerPage', function () {
        var url = new URL(window.location.href);
        url.searchParams.set('per_page', $(this).val());
        url.searchParams.delete('page');
        window.location.href = url.toString();
    });
    $(document).off('submit.cmModal').on('submit.cmModal', '#commentEditForm, #commentReplyForm', function (e) {
        e.preventDefault();
        if ($(this).attr('id') === 'commentEditForm') {
            if (cmModalInstance) { submitForm(cmModalInstance); }
        } else if (cmReplyModalInstance) {
            submitReply();
        }
    });

    initExpandable();
})();
</script>
