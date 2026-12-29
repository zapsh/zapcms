<?php
use zap\facades\Url;
use zapcms\services\CacheManager;

IS_AJAX !== true && $this->layout('layouts/common');

$canEdit     = !empty($can_edit);
$isAudit     = ($active_tab === 'audit');
$relativeDir = str_replace(rtrim(str_replace('\\', '/', base_path()), '/') . '/', '', str_replace('\\', '/', $log_dir));
$levels      = ['EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR', 'WARNING', 'NOTICE', 'INFO', 'DEBUG'];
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

.lg-card {
    border: 1px solid var(--bs-border-color) !important;
    border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
    background: var(--bs-body-bg);
}
.lg-card-head {
    display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
    padding: .9rem 1.15rem; background: transparent !important; border-bottom: 1px solid var(--bs-border-color);
}
.lg-card-head::before, .lg-card-head::after { content: none !important; display: none !important; }
.lg-head-left { display: flex; align-items: center; gap: .65rem; font-weight: 600; font-size: .95rem; color: var(--bs-emphasis-color); }
.lg-icon-box {
    width: 32px; height: 32px; border-radius: .55rem; flex-shrink: 0;
    background: rgba(13, 110, 253, .1); color: #0d6efd;
    display: inline-flex; align-items: center; justify-content: center; font-size: .9rem;
}
.lg-code-pill {
    display: inline-block; padding: .22rem .65rem; border-radius: 999px; font-size: .76rem;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); font-family: var(--bs-font-monospace);
}

.lg-tab {
    display: inline-flex; align-items: center; padding: .38rem .95rem; border-radius: 999px;
    font-size: .84rem; font-weight: 500; text-decoration: none;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); transition: all .15s ease;
}
.lg-tab:hover { color: #0d6efd; background: rgba(13, 110, 253, .07); }
.lg-tab.active { background: rgba(13, 110, 253, .11); color: #0d6efd; }

.lg-select {
    width: auto !important; min-width: 124px; height: 32px; border-radius: 999px !important; font-size: .82rem;
    background-color: var(--bs-body-bg); border-color: var(--bs-border-color); padding-top: .2rem; padding-bottom: .2rem;
}
#logFile.lg-select { min-width: 240px; max-width: 380px; }
.lg-search-group { width: 320px; max-width: 100%; }
#logCard .lg-search-group .input-group-text,
#logCard .lg-search-group .form-control {
    height: 32px; border-color: var(--bs-border-color); background: var(--bs-body-bg); font-size: .82rem;
}
#logCard .lg-search-group .input-group-text {
    border-top-left-radius: 999px; border-bottom-left-radius: 999px; border-right: 0;
    padding-left: .8rem; padding-right: .3rem; color: var(--bs-secondary-color);
}
#logCard .lg-search-group .form-control {
    border-left: 0; border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important;
    border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important; padding-left: .2rem;
}
#logCard .lg-search-group .form-control:focus { border-color: var(--bs-border-color); box-shadow: none; }
#logCard .lg-search-group:focus-within { border-radius: 999px; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .1); }
#logCard .lg-search-group .lg-search-btn {
    height: 32px; border-radius: 0 999px 999px 0 !important; background: #0d6efd; color: #fff;
    border: 1px solid #0d6efd; font-weight: 500; font-size: .8rem; padding: 0 .95rem !important; line-height: 1;
}
#logCard .lg-search-group .lg-search-btn:hover,
#logCard .lg-search-group .lg-search-btn:focus { background: #0b5ed7; border-color: #0b5ed7; color: #fff; }

.lg-pill {
    display: inline-block; padding: .15rem .55rem; border-radius: 999px; font-size: .72rem; line-height: 1.4;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); white-space: nowrap;
}
.lg-level-pill {
    display: inline-flex; align-items: center; padding: .14rem .55rem; border-radius: 999px;
    font-size: .7rem; font-weight: 600; line-height: 1.4; white-space: nowrap;
}
.lg-level-pill::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: currentColor; margin-right: 5px; }
.lg-lv-red { background: rgba(220, 53, 69, .11); color: #dc3545; }
.lg-lv-orange { background: rgba(217, 119, 6, .12); color: #d97706; }
.lg-lv-blue { background: rgba(13, 110, 253, .1); color: #0d6efd; }
.lg-lv-teal { background: rgba(13, 148, 136, .11); color: #0d9488; }
.lg-lv-gray { background: var(--bs-tertiary-bg); color: var(--bs-secondary-color); }

#logList {
    background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: .75rem;
    max-height: 62vh; overflow: auto;
}
.log-viewer {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
    font-size: 12px; line-height: 1.6;
}
.log-viewer .log-line {
    display: flex; gap: 10px; padding: 6px 12px;
    border-bottom: 1px solid var(--bs-border-color-translucent);
}
.log-viewer .log-line:hover { background: rgba(13, 110, 253, .03); }
.log-viewer .log-line:last-child { border-bottom: 0; }
.log-viewer .log-time { flex: 0 0 142px; color: var(--bs-secondary-color); white-space: nowrap; }
.log-viewer .log-level { flex: 0 0 96px; text-align: center; }
.log-viewer .log-msg { flex: 1 1 auto; word-break: break-word; white-space: pre-wrap; color: var(--bs-body-color); }
.log-viewer .log-file { flex: 0 0 auto; color: var(--bs-secondary-color); white-space: nowrap; max-width: 220px; overflow: hidden; text-overflow: ellipsis; }
.log-empty { padding: 36px 20px; text-align: center; color: var(--bs-secondary-color); }

.log-audit-table { font-size: .78rem; --bs-table-bg: transparent; }
.log-audit-table > thead > tr > th { white-space: nowrap; }
.log-audit-table > tbody > tr > td { vertical-align: middle; }
.log-table-head th {
    background: var(--bs-tertiary-bg) !important; color: var(--bs-secondary-color);
    font-weight: 500; font-size: .8rem; position: sticky; top: 0; z-index: 2;
}
.log-audit-table .log-nowrap { white-space: nowrap; color: var(--bs-secondary-color); }
.log-audit-table .log-event { min-width: 220px; max-width: 420px; word-break: break-word; color: var(--bs-body-color); }
.log-url-cell { max-width: 200px; }
.log-audit-table .log-url { display: block; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--bs-secondary-color); font-family: var(--bs-font-monospace); font-size: .74rem; }
.log-detail-btn { width: 28px; height: 28px; padding: 0; border: 0; border-radius: 50%; background: transparent; color: var(--bs-secondary-color); display: inline-flex; align-items: center; justify-content: center; transition: background-color .15s ease, color .15s ease; }
.log-detail-btn:hover { background: rgba(13, 110, 253, .1); color: #0d6efd; }
.log-detail-btn.is-open { background: rgba(13, 110, 253, .12); color: #0d6efd; }
.log-detail-btn i { font-size: .72rem; transition: transform .18s ease; }
.log-detail-btn.is-open i { transform: rotate(180deg); }
.log-audit-detail > td { background: var(--bs-tertiary-bg); }
.log-audit-detail dt { color: var(--bs-secondary-color); font-weight: 500; }
.log-audit-detail dd { word-break: break-all; margin-bottom: .35rem; color: var(--bs-body-color); }

.lg-page-pill {
    display: inline-block; padding: .25rem .8rem; border-radius: 999px; font-size: .8rem;
    background: var(--bs-tertiary-bg); color: var(--bs-body-color); font-variant-numeric: tabular-nums;
}
</style>

<div class="row">
    <div class="col-12">
        <div class="card lg-card mb-3" id="logCard">
            <div class="card-header lg-card-head">
                <div class="lg-head-left">
                    <span class="lg-icon-box"><i class="fa <?php echo $isAudit ? 'fa-clipboard-list' : 'fa-file-lines'; ?>"></i></span>
                    <span><?php echo $isAudit ? '审计日志' : '系统日志'; ?></span>
                </div>
                <span class="lg-code-pill"><?php echo $isAudit ? 'admin_logs' : e($relativeDir); ?></span>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-3" role="tablist">
                    <a class="lg-tab <?php echo $isAudit ? 'active' : ''; ?>" href="<?php echo e($tab_urls['audit']); ?>" role="tab" aria-selected="<?php echo $isAudit ? 'true' : 'false'; ?>">
                        <i class="fa fa-clipboard-list me-1"></i>审计日志
                    </a>
                    <a class="lg-tab <?php echo $isAudit ? '' : 'active'; ?>" href="<?php echo e($tab_urls['file']); ?>" role="tab" aria-selected="<?php echo $isAudit ? 'false' : 'true'; ?>">
                        <i class="fa fa-file-lines me-1"></i>系统日志
                    </a>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <?php if ($isAudit): ?>
                    <select id="logCategory" class="form-select form-select-sm lg-select">
                        <option value="">全部分类</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo e($cat); ?>"><?php echo e($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php else: ?>
                    <select id="logFile" class="form-select form-select-sm lg-select">
                        <?php if (empty($log_files)): ?>
                        <option value="">暂无日志文件</option>
                        <?php endif; ?>
                        <?php foreach ($log_files as $file): ?>
                        <option value="<?php echo e($file['name']); ?>">
                            <?php echo e($file['name']); ?>
                            （<?php echo e(CacheManager::formatBytes($file['size'])); ?>，
                            <?php echo e(date('m-d H:i', $file['mtime'])); ?>）
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>

                    <select id="logLevel" class="form-select form-select-sm lg-select">
                        <option value="">全部级别</option>
                        <?php foreach ($levels as $level): ?>
                        <option value="<?php echo e($level); ?>"><?php echo e($level); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div class="input-group input-group-sm lg-search-group">
                        <span class="input-group-text"><i class="fa fa-magnifying-glass"></i></span>
                        <input type="text" id="logKeyword" class="form-control" placeholder="关键字（回车搜索）">
                        <button type="button" id="btnLogSearch" class="btn lg-search-btn">搜索</button>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <span id="logMeta" class="small text-secondary">—</span>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="form-check form-switch mb-0 me-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="logAuto">
                            <label class="form-check-label small text-secondary" for="logAuto">自动刷新（5 秒）</label>
                        </div>
                        <a href="#" id="logDownload" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="fa fa-download me-1"></i>下载
                        </a>
                        <?php if ($canEdit): ?>
                        <button type="button" id="logClear" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                            <i class="fa fa-trash-can me-1"></i>清空
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="logList" class="<?php echo $isAudit ? '' : 'log-viewer'; ?>">
                    <div class="log-empty">正在加载…</div>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                    <button type="button" id="logPrev" class="btn btn-sm btn-outline-secondary rounded-pill px-3" disabled>
                        <i class="fa fa-chevron-left me-1"></i>上一页
                    </button>
                    <span id="logPage" class="lg-page-pill">—</span>
                    <button type="button" id="logNext" class="btn btn-sm btn-outline-secondary rounded-pill px-3" disabled>
                        下一页<i class="fa fa-chevron-right ms-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    if (window.__zapLogTimer) {
        clearInterval(window.__zapLogTimer);
        window.__zapLogTimer = null;
    }

    var logDataUrl     = '<?php echo Url::action('System@logsData'); ?>';
    var logDownloadUrl = '<?php echo Url::action('System@logsDownload'); ?>';
    var logClearUrl    = '<?php echo Url::action('System@logsClear'); ?>';
    var logSource      = '<?php echo $isAudit ? 'db' : 'file'; ?>';
    var logState       = {page: 1, limit: 100, total: 0, loading: false, source: logSource};
    var clearing       = false;

    var logLevelTone = {
        EMERGENCY: 'lg-lv-red', ALERT: 'lg-lv-red', CRITICAL: 'lg-lv-red', ERROR: 'lg-lv-red',
        WARNING: 'lg-lv-orange', NOTICE: 'lg-lv-teal', INFO: 'lg-lv-blue', DEBUG: 'lg-lv-gray'
    };

    function toast(msg, ok) {
        ZapToast.alert(msg, {bgColor: ok ? bgSuccess : bgDanger, position: Toast_Pos_Center});
    }

    function logEscape(text) {
        return String(text == null ? '' : text).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }

    function logFormatTime(value) {
        var m = String(value || '').match(/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2}:\d{2})/);
        return m ? m[1] + ' ' + m[2] : String(value || '');
    }

    function logLevelPill(level) {
        var lv = String(level || 'LOG');
        var tone = logLevelTone[lv] || 'lg-lv-gray';
        return '<span class="lg-level-pill ' + tone + '">' + logEscape(lv) + '</span>';
    }

    function logParams() {
        var p = {
            source: logState.source,
            level: $('#logLevel').val() || '',
            keyword: $('#logKeyword').val() || '',
            page: logState.page
        };
        if (logState.source === 'db') {
            p.category = $('#logCategory').val() || '';
        } else {
            p.file = $('#logFile').val() || '';
        }
        return p;
    }

    function logLoad(scrollBottom) {
        if (logState.loading) {
            return;
        }
        if (logState.source !== 'db' && !$('#logFile').val()) {
            $('#logList').html('<div class="log-empty">暂无日志文件</div>');
            $('#logMeta').text('—');
            $('#logPage').text('—');
            $('#logPrev, #logNext').prop('disabled', true);
            return;
        }

        logState.loading = true;
        $.ajax({
            url: logDataUrl,
            method: 'post',
            dataType: 'json',
            data: logParams()
        }).done(function (res) {
            if (!res || res.code !== 0) {
                $('#logList').html('<div class="log-empty">' + logEscape((res && res.msg) ? res.msg : '加载失败') + '</div>');
                return;
            }
            logRender(res.data || {total: 0, limit: logState.limit, offset: 0, entries: []});
            var box = document.getElementById('logList');
            if (box) {
                box.scrollTop = scrollBottom ? box.scrollHeight : 0;
            }
        }).fail(function (xhr) {
            $('#logList').html('<div class="log-empty">请求失败：' + logEscape(xhr.status || '网络错误') + '</div>');
        }).always(function () {
            logState.loading = false;
        });
    }

    function logRender(data) {
        var entries = data.entries || [];
        logState.total = data.total || 0;

        if (logState.source === 'db') {
            logRenderAudit(entries);
        } else {
            logRenderFile(entries);
        }

        var limit = data.limit || logState.limit;
        var offset = data.offset || 0;
        var from = logState.total === 0 ? 0 : offset + 1;
        var to = Math.min(offset + limit, logState.total);
        var prefix = logState.source === 'db'
            ? '共 ' + logState.total + ' 条审计记录，当前显示 ' + from + '-' + to
            : '共 ' + logState.total + ' 条（读取最近 5000 行内），当前显示 ' + from + '-' + to;
        $('#logMeta').text(prefix);

        var pages = Math.max(1, Math.ceil(logState.total / limit));
        if (logState.page > pages) {
            logState.page = pages;
        }
        $('#logPage').text('第 ' + logState.page + ' / ' + pages + ' 页');
        $('#logPrev').prop('disabled', logState.page <= 1);
        $('#logNext').prop('disabled', logState.page >= pages);
    }

    function logRenderFile(entries) {
        if (!entries.length) {
            $('#logList').html('<div class="log-empty">没有匹配的日志</div>');
            return;
        }
        var html = '';
        entries.forEach(function (item) {
            html += '<div class="log-line">'
                + '<span class="log-time">' + logEscape(logFormatTime(item.time)) + '</span>'
                + '<span class="log-level">' + logLevelPill(item.level) + '</span>'
                + '<span class="log-msg">' + logEscape(item.message) + '</span>'
                + (item.file ? '<span class="log-file" title="' + logEscape(item.file) + '">' + logEscape(item.file) + '</span>' : '')
                + '</div>';
        });
        $('#logList').html(html);
    }

    function logRenderAudit(entries) {
        if (!entries.length) {
            $('#logList').html('<div class="log-empty">没有匹配的审计记录</div>');
            return;
        }

        var html = '<table class="table table-sm table-hover align-middle mb-0 log-audit-table">'
            + '<thead class="log-table-head"><tr>'
            + '<th>时间</th><th>级别</th><th>分类</th><th>用户</th><th>事件</th>'
            + '<th>IP</th><th>请求</th><th class="text-end">详情</th>'
            + '</tr></thead><tbody>';

        entries.forEach(function (item, i) {
            var detailId = 'logAuditDetail' + i;
            var event = item.title || item.message || '';

            html += '<tr>'
                + '<td class="log-nowrap">' + logEscape(logFormatTime(item.time)) + '</td>'
                + '<td>' + logLevelPill(item.level) + '</td>'
                + '<td><span class="lg-pill">' + logEscape(item.category || '-') + '</span></td>'
                + '<td class="log-nowrap">' + logEscape(item.username || 'system')
                + (item.uid ? ' <span class="text-secondary">#' + logEscape(item.uid) + '</span>' : '') + '</td>'
                + '<td class="log-event">' + logEscape(event) + '</td>'
                + '<td class="log-nowrap">' + logEscape(item.ipaddress || '-') + '</td>'
                + '<td class="log-url-cell"><span class="log-url" title="' + logEscape(item.request_url || '') + '">'
                + logEscape(item.request_url || '-') + '</span></td>'
                + '<td class="text-end"><button type="button" class="log-detail-btn"'
                + ' data-log-detail="' + detailId + '" title="展开详情" aria-label="展开详情" aria-expanded="false">'
                + '<i class="fa fa-chevron-down"></i></button></td>'
                + '</tr>';

            html += '<tr id="' + detailId + '" class="d-none log-audit-detail"><td colspan="8">'
                + '<dl class="row small mb-0">'
                + '<dt class="col-sm-2 col-lg-1">记录 ID</dt><dd class="col-sm-10 col-lg-11">'
                + logEscape(item.id || '-') + '</dd>'
                + '<dt class="col-sm-2 col-lg-1">完整内容</dt><dd class="col-sm-10 col-lg-11">'
                + logEscape(item.content || '-') + '</dd>'
                + '<dt class="col-sm-2 col-lg-1">请求 URL</dt><dd class="col-sm-10 col-lg-11">'
                + logEscape(item.request_url || '-') + '</dd>'
                + '<dt class="col-sm-2 col-lg-1">User-Agent</dt><dd class="col-sm-10 col-lg-11">'
                + logEscape(item.user_agent || '-') + '</dd>'
                + '</dl></td></tr>';
        });

        html += '</tbody></table>';
        $('#logList').html(html);
    }

    function logSearch() {
        logState.page = 1;
        logLoad(false);
    }

    $(document)
        .off('.lgPage')
        .on('click.lgPage', '#btnLogSearch', logSearch)
        .on('change.lgPage', '#logFile, #logCategory, #logLevel', logSearch)
        .on('keydown.lgPage', '#logKeyword', function (e) {
            if (e.key === 'Enter' || e.which === 13) {
                e.preventDefault();
                logSearch();
            }
        })
        .on('click.lgPage', '#logList [data-log-detail]', function () {
            var $btn = $(this);
            var target = document.getElementById(String($btn.attr('data-log-detail') || ''));
            if (target) {
                var collapsed = target.classList.toggle('d-none');
                $btn.attr('title', collapsed ? '展开详情' : '收起详情')
                    .attr('aria-label', collapsed ? '展开详情' : '收起详情')
                    .attr('aria-expanded', collapsed ? 'false' : 'true')
                    .toggleClass('is-open', !collapsed);
            }
        })
        .on('click.lgPage', '#logPrev', function () {
            if (logState.page > 1) {
                logState.page--;
                logLoad(false);
            }
        })
        .on('click.lgPage', '#logNext', function () {
            if (logState.page * logState.limit < logState.total) {
                logState.page++;
                logLoad(true);
            }
        })
        .on('click.lgPage', '#logDownload', function (e) {
            e.preventDefault();
            if (logState.source === 'db') {
                window.location.href = logDownloadUrl + '?source=db';
                return;
            }
            if (!$('#logFile').val()) {
                return;
            }
            window.location.href = logDownloadUrl + '?file=' + encodeURIComponent($('#logFile').val());
        })
        .on('click.lgPage', '#logClear', function (e) {
            e.preventDefault();
            if (clearing) {
                return;
            }

            var file = $('#logFile').val() || '';
            var label = logState.source === 'db' ? '审计日志' : (file || '全部日志');

            Swal.fire({
                icon: 'warning',
                title: '确认清空' + label + '？',
                text: '日志内容将被清空且不可恢复。',
                showCancelButton: true,
                confirmButtonText: '确定',
                cancelButtonText: '取消',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then(function (result) {
                if (!result.isConfirmed || clearing) {
                    return;
                }
                clearing = true;
                var load = Zap.loading('正在清空日志...');
                $.ajax({
                    url: logClearUrl,
                    method: 'post',
                    dataType: 'json',
                    data: {source: logState.source, file: file}
                }).done(function (res) {
                    var ok = res && res.code === 0;
                    toast((res && res.msg) ? res.msg : (ok ? '已清空' : '清空失败'), ok);
                    if (ok) {
                        logSearch();
                    }
                }).fail(function (xhr) {
                    toast('清空请求失败：' + (xhr.status || '网络错误'), false);
                }).always(function () {
                    load.dispose();
                    clearing = false;
                });
            });
        })
        .on('change.lgPage', '#logAuto', function () {
            if (window.__zapLogTimer) {
                clearInterval(window.__zapLogTimer);
                window.__zapLogTimer = null;
            }
            if (this.checked) {
                window.__zapLogTimer = setInterval(function () {
                    if (!document.getElementById('logList')) {
                        clearInterval(window.__zapLogTimer);
                        window.__zapLogTimer = null;
                        return;
                    }
                    if (logState.page === 1 && !logState.loading) {
                        var box = document.getElementById('logList');
                        var atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 40;
                        logLoad(atBottom);
                    }
                }, 5000);
            }
        });

    logLoad(false);
})(jQuery);
</script>
