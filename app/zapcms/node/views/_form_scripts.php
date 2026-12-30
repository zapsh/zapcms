<?php
$formJsConfig = $formJsConfig ?? [];
?>
<script>
window.ZapNodeFormConfig = <?= json_encode(array_merge([
    'siteRoot'    => $siteRoot,
    'siteSuffix'  => $siteSuffix,
    'placeholder' => $imagePlaceholder,
    'draftKey'    => 'zap_draft_' . ($_controller ?? 'node') . '_' . (int)$node->id,
    'titleMsg'    => '请填写标题',
    'hasMetaPicker' => !empty($formJsConfig['hasMetaPicker']),
    'tagSuggestUrl' => url_action('Tag@suggest'),
    'slugConfig'  => [
        'separator' => option('slug.separator', '-'),
        'style'     => option('slug.style', 'default'),
        'ajaxUrl'   => url_action('System@ajaxSlug'),
    ],
], $formJsConfig), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.ZapNodeSiteUrl = window.ZapNodeFormConfig.siteRoot;
window.ZapNodeSiteSuffix = window.ZapNodeFormConfig.siteSuffix;
window.slugConfig = window.ZapNodeFormConfig.slugConfig;

(function () {
    var CFG = window.ZapNodeFormConfig;
    window.zapDirty = false;
    var draftTimer = null;
    var tagList = [];
    var tagSuggestTimer = null;
    var metaSelected = [];

    function escHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // ── 脏状态与本地草稿 ──
    function setDirty(on) {
        window.zapDirty = !!on;
        var badge = document.getElementById('zapDirtyBadge');
        if (badge) badge.classList.toggle('d-none', !on);
        if (on) {
            clearTimeout(draftTimer);
            draftTimer = setTimeout(function () { window.zapDraftSave(); }, 2000);
        }
    }
    window.markDirty = function () { setDirty(true); };
    window.zapMarkContentDirty = function () { setDirty(true); };
    window.zapDirtyReset = function () {
        window.zapDirty = false;
        clearTimeout(draftTimer);
        var badge = document.getElementById('zapDirtyBadge');
        if (badge) badge.classList.add('d-none');
    };
    window.zapDraftClear = function () {
        try { localStorage.removeItem(CFG.draftKey); } catch (e) {}
    };
    function readField(id) {
        var el = document.getElementById(id);
        return el ? String($(el).val() || '') : null;
    }
    function contentHtml() {
        var $ed = $('#node_content');
        if (!$ed.length) return null;
        if ($ed.data('summernote')) return String($ed.summernote('code') || '');
        return String($ed.val() || '');
    }
    window.zapDraftSave = function () {
        if (!window.zapDirty) return;
        var data = {
            title: readField('node_title'), slug: readField('node_slug'),
            content: contentHtml(), description: readField('node_description'),
            keywords: readField('node_keywords'), tags: readField('node_tags'),
            excerpt: readField('node_excerpt'), saved_at: Date.now()
        };
        try { localStorage.setItem(CFG.draftKey, JSON.stringify(data)); } catch (e) {}
        var t = document.getElementById('zapSavedAt');
        if (t) t.textContent = '已本地暂存 ' + new Date().toTimeString().slice(0, 5);
    };
    function currentSnapshot() {
        return {
            title: readField('node_title'), slug: readField('node_slug'),
            content: contentHtml(), description: readField('node_description'),
            keywords: readField('node_keywords'), tags: readField('node_tags'),
            excerpt: readField('node_excerpt')
        };
    }
    function maybeRestoreDraft() {
        var raw = null;
        try { raw = JSON.parse(localStorage.getItem(CFG.draftKey) || 'null'); } catch (e) {}
        if (!raw || !raw.saved_at) return;
        var cur = currentSnapshot();
        var diff = false;
        Object.keys(cur).forEach(function (k) {
            if (cur[k] !== null && raw[k] != null && String(raw[k]) !== cur[k]) diff = true;
        });
        if (!diff) { window.zapDraftClear(); return; }
        if (typeof Swal === 'undefined') { return; }
        Swal.fire({
            title: '发现未保存的内容',
            html: '本地暂存于 <strong>' + new Date(raw.saved_at).toLocaleString('zh-CN') + '</strong> 的编辑内容尚未保存，是否恢复？',
            icon: 'question', showCancelButton: true,
            confirmButtonText: '恢复内容', cancelButtonText: '放弃',
            reverseButtons: true
        }).then(function (r) {
            if (r.isConfirmed) {
                if (raw.title != null && document.getElementById('node_title')) $('#node_title').val(raw.title);
                if (raw.slug != null && document.getElementById('node_slug')) $('#node_slug').val(raw.slug);
                if (raw.description != null && document.getElementById('node_description')) $('#node_description').val(raw.description);
                if (raw.keywords != null && document.getElementById('node_keywords')) $('#node_keywords').val(raw.keywords);
                if (raw.excerpt != null && document.getElementById('node_excerpt')) $('#node_excerpt').val(raw.excerpt);
                if (raw.tags != null && typeof window.zapSetTags === 'function') window.zapSetTags(raw.tags);
                if (raw.content != null && document.getElementById('node_content')) {
                    $('#node_content').val(raw.content);
                    if ($('#node_content').data('summernote')) $('#node_content').summernote('code', raw.content);
                }
                window.updateContentCount();
                window.updateDescCount();
                window.updateSerpPreview();
                window.updateSlugPreview();
                setDirty(true);
            } else {
                window.zapDraftClear();
            }
        });
    }

    // ── 标签 chips ──
    function renderTagChips() {
        var html = '';
        tagList.forEach(function (t, idx) {
            html += '<span class="zap-tag-chip">' + escHtml(t)
                + '<button type="button" class="zap-tag-remove" data-idx="' + idx + '" aria-label="移除标签 ' + escHtml(t) + '">×</button></span>';
        });
        var list = document.getElementById('tagChipList');
        if (list) list.innerHTML = html;
        var hidden = document.getElementById('node_tags');
        if (hidden) hidden.value = tagList.join(',');
    }
    function addTagTokens(raw) {
        var parts = String(raw || '').split(/[\s,，、]+/u), added = false;
        parts.forEach(function (p) {
            var t = p.trim();
            if (t !== '' && tagList.indexOf(t) === -1) { tagList.push(t); added = true; }
        });
        return added;
    }
    window.zapSetTags = function (str) {
        tagList = [];
        addTagTokens(str);
        renderTagChips();
    };
    function commitTagInput() {
        var inp = document.getElementById('tagChipInput');
        if (!inp) return;
        if (addTagTokens(inp.value)) {
            inp.value = '';
            renderTagChips();
            setDirty(true);
        }
    }
    window.zapSyncTagsInput = function () {
        var inp = document.getElementById('tagChipInput');
        if (inp && inp.value.trim()) commitTagInput();
    };

    function initTags() {
        var hidden = document.getElementById('node_tags');
        if (!hidden) return;
        tagList = [];
        addTagTokens(hidden.value);
        renderTagChips();

        $('#tagChipInput').off('keydown.zapTag input.zapTag change.zapTag blur.zapTag paste.zapTag');
        $('#tagChipInput').on('keydown.zapTag', function (e) {
            if (e.key === 'Enter' || e.key === ',' || e.key === '，' || e.key === '、') {
                e.preventDefault();
                commitTagInput();
            } else if (e.key === 'Backspace' && !this.value && tagList.length) {
                tagList.pop();
                renderTagChips();
                setDirty(true);
            }
        }).on('input.zapTag', function () {
            var kw = $(this).val().split(/[,，、\s]+/).pop().trim();
            clearTimeout(tagSuggestTimer);
            if (kw.length < 1) { $('#tag-suggest-list').empty(); return; }
            tagSuggestTimer = setTimeout(function () {
                $.getJSON(CFG.tagSuggestUrl, { keyword: kw }).done(function (res) {
                    if (!res || res.code !== 0 || !res.list) return;
                    var $list = $('#tag-suggest-list').empty();
                    $.each(res.list, function (i, t) {
                        $('<option>').val(t.title).appendTo($list);
                    });
                });
            }, 180);
        }).on('change.zapTag blur.zapTag', function () {
            commitTagInput();
        }).on('paste.zapTag', function (e) {
            var text = (e.originalEvent && e.originalEvent.clipboardData) ? e.originalEvent.clipboardData.getData('text') : '';
            if (text && /[,，、\s]/.test(text)) {
                e.preventDefault();
                if (addTagTokens(text)) { this.value = ''; renderTagChips(); setDirty(true); }
            }
        });
        $('#zapTagBox').off('click.zapTag').on('click.zapTag', function (e) {
            if ($(e.target).closest('.zap-tag-remove').length) return;
            $('#tagChipInput').trigger('focus');
        });
        $('#tagChipList').off('click.zapTag').on('click.zapTag', '.zap-tag-remove', function (e) {
            e.stopPropagation();
            var idx = parseInt($(this).attr('data-idx'), 10);
            if (!isNaN(idx)) { tagList.splice(idx, 1); renderTagChips(); setDirty(true); }
        });
    }

    // ── 分类筛选与计数 ──
    function refreshCatCount() {
        var $checks = $('#zapCatList input[type="checkbox"]');
        if (!$checks.length) return;
        var n = $checks.filter(':checked').length;
        $('#zapCatCount').text('已选 ' + n + ' 项');
        $checks.each(function () {
            $(this).closest('.zap-cat-item').toggleClass('is-checked', this.checked);
        });
    }

    // ── 状态徽标 ──
    var statusColors = { publish: '#12b76a', draft: '#f79009', pending: '#f79009' };
    function updateHeaderStatus() {
        var sel = document.getElementById('node_status_select');
        var badge = document.getElementById('zapHeaderStatus');
        if (!sel || !badge) return;
        var text = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : sel.value;
        var dotColor = statusColors[sel.value] || '#667085';
        badge.innerHTML = '<span class="zap-status-dot" style="background:' + dotColor + '"></span>' + escHtml(text);
    }

    // ── Slug 与 SEO 预览 ──
    function fullPreviewUrl() {
        var slug = String($('#node_slug').val() || '').trim().replace(/^\/+|\/+$/g, '');
        return slug ? CFG.siteRoot + slug + CFG.siteSuffix : CFG.siteRoot;
    }
    window.updateSlugPreview = function () {
        var url = fullPreviewUrl();
        var link = document.getElementById('slugPreviewLink');
        if (link) { link.textContent = url; link.setAttribute('href', url); link.setAttribute('title', url); }
        var $topPrev = $('[data-zap-preview-url]');
        if ($topPrev.length) $topPrev.attr('href', url);
        window.updateSerpPreview();
    };
    window.generateSlug = function () {
        var title = String($('#node_title').val() || '').trim();
        if (!title) { ZapToast.error('请先填写标题'); return; }
        var sep = window.slugConfig.separator || '-';
        if (window.slugConfig.style === 'pinyin' || window.slugConfig.style === 'translate') {
            $.getJSON(window.slugConfig.ajaxUrl, { title: title }).done(function (res) {
                if (res && res.code === 0 && res.slug) {
                    $('#node_slug').val(res.slug);
                    window.updateSlugPreview();
                    setDirty(true);
                }
            });
        } else {
            var slug = title.toLowerCase().replace(/[^\w\u4e00-\u9fa5]+/g, sep);
            var q = sep.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            slug = slug.replace(new RegExp('^' + q + '+|' + q + '+$', 'g'), '');
            $('#node_slug').val(slug);
            window.updateSlugPreview();
            setDirty(true);
        }
    };
    function copyPreviewUrl() {
        var url = fullPreviewUrl();
        var done = function () { ZapToast.success('链接已复制', { delay: 1500 }); };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(done, function () { fallbackCopy(url, done); });
        } else {
            fallbackCopy(url, done);
        }
    }
    function fallbackCopy(text, cb) {
        var ta = document.createElement('textarea');
        ta.value = text; ta.style.position = 'fixed'; ta.style.left = '-9999px';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); cb(); } catch (e) {}
        document.body.removeChild(ta);
    }

    window.zapCountText = function (html) {
        return $('<div>').html(html || '').text().replace(/\s+/g, '').length;
    };
    window.updateContentCount = function () {
        var html = contentHtml() || '';
        var el = document.getElementById('zapContentCount');
        if (el) el.textContent = window.zapCountText(html) + ' 字';
        var menu = document.getElementById('zapOutlineMenu');
        if (!menu) return;
        var heads = $('<div>').html(html).find('h2, h3').toArray();
        if (!heads.length) {
            menu.innerHTML = '<li><span class="dropdown-item-text text-muted small">暂无标题（用 H2/H3 生成）</span></li>';
            return;
        }
        menu.innerHTML = heads.map(function (h, i) {
            var t = ($(h).text() || '').replace(/\s+/g, ' ').trim() || ('标题 ' + (i + 1));
            var cls = h.tagName.toLowerCase() === 'h3' ? ' ps-3' : '';
            return '<li><button type="button" class="dropdown-item' + cls + '" data-zap-jump="' + i + '">' + escHtml(t) + '</button></li>';
        }).join('');
    };
    window.updateOutline = window.updateContentCount;
    window.jumpToHeading = function (index) {
        var $visibleEd = $('.zap-editor-main .note-editable:visible').first();
        var target = $visibleEd.find('h2, h3').get(index);
        if (!target) return;
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        $(target).addClass('zap-outline-hit');
        setTimeout(function () { $(target).removeClass('zap-outline-hit'); }, 1200);
    };
    window.updateDescCount = function () {
        var el = $('#zapDescCount');
        if (!el.length) return;
        var n = window.zapCountText($('#node_description').val());
        el.text(n + ' / 150').toggleClass('text-danger', n > 150);
    };
    window.updateSerpPreview = function () {
        var title = String($('#node_title').val() || '').trim() || '页面标题';
        var url = fullPreviewUrl();
        var descVal = String($('#node_description').val() || '').trim();
        var desc = descVal || '页面描述，建议控制在 150 字以内。';
        $('#serpTitle').text(title.length > 60 ? title.slice(0, 60) + '…' : title);
        $('#serpUrl').text(url);
        $('#serpDesc').text(desc.length > 150 ? desc.slice(0, 150) + '…' : desc);
        $('#serpDesc').toggleClass('text-danger', window.zapCountText($('#node_description').val()) > 150);
    };
    window.fillDescFromContent = function () {
        var text = $('<div>').html(contentHtml() || '').text().replace(/\s+/g, ' ').trim();
        if (!text) { ZapToast.error('正文为空，无法提取'); return; }
        $('#node_description').val(text.slice(0, 150));
        window.updateDescCount();
        window.updateSerpPreview();
        setDirty(true);
        ZapToast.success('已从正文提取描述', { delay: 1500 });
    };

    // ── 日期时间快捷设置 ──
    window.zapFormatDateTime = function (d) {
        var p = function (n) { return String(n).padStart(2, '0'); };
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' '
            + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    };
    window.setPubTimeNow = function () {
        $('#node_pub_time').val(window.zapFormatDateTime(new Date())).trigger('change');
    };
    window.setPubTimeLater = function () {
        var d = new Date(); d.setDate(d.getDate() + 1);
        $('#node_pub_time').val(window.zapFormatDateTime(d)).trigger('change');
    };

    // ── 主图与图库 ──
    window.removeImage = function () {
        var img = document.getElementById('node-image-thumb');
        if (img) { img.src = img.getAttribute('data-empty-src') || CFG.placeholder; img.removeAttribute('data-original'); }
        $('#node-image').val('').trigger('change');
    };
    var maxGalIdx = 0;
    document.querySelectorAll('#gallery-list .gallery-input').forEach(function (el) {
        var m = el.id.match(/(\d+)$/);
        if (m) maxGalIdx = Math.max(maxGalIdx, parseInt(m[1], 10) + 1);
    });
    var gallerySeq = maxGalIdx;

    window.addGalleryRow = function (src) {
        var list = document.getElementById('gallery-list');
        if (!list) return;
        var i = gallerySeq++;
        src = src || '';
        var div = document.createElement('div');
        div.className = 'gallery-item';
        div.innerHTML =
            '<span class="gallery-handle" title="拖拽排序" draggable="true"><i class="fa fa-grip-vertical"></i></span>' +
            '<img class="gallery-thumb img-thumbnail" data-empty-src="' + escHtml(CFG.placeholder) + '" style="cursor:pointer;" alt="">' +
            '<div class="gallery-meta">' +
                '<div class="gallery-path"></div>' +
                '<div class="d-flex align-items-center justify-content-between mt-1">' +
                    '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:.72rem;" data-zap-toggle="image">' +
                        '<i class="fa fa-folder-open me-1"></i>选择</button>' +
                    '<button type="button" class="btn btn-link btn-sm text-danger p-0" title="移除该图片" aria-label="移除图片" onclick="removeGalleryRow(this)">' +
                        '<i class="fa fa-trash-alt"></i></button>' +
                '</div>' +
            '</div>' +
            '<input type="hidden" class="gallery-input" name="meta[gallery][]">';
        var thumb = div.querySelector('img');
        thumb.id = 'gallery-thumb-' + i;
        thumb.src = src ? src : CFG.placeholder;
        var inp = div.querySelector('input');
        inp.id = 'gallery-input-' + i;
        inp.value = src;
        div.querySelector('[data-zap-toggle="image"]').setAttribute('data-zap-target', '#gallery-input-' + i + '|#gallery-thumb-' + i);
        var pathEl = div.querySelector('.gallery-path');
        pathEl.textContent = src ? (src.split('/').pop() || src) : '待选择图片';
        pathEl.title = src;
        list.appendChild(div);
        setDirty(true);
        return div;
    };
    window.removeGalleryRow = function (btn) {
        var row = btn && btn.closest ? btn.closest('.gallery-item') : null;
        if (row) { row.remove(); setDirty(true); }
    };
    var disabledGalleryInputs = [];
    window.cleanGallery = function () {
        disabledGalleryInputs = [];
        document.querySelectorAll('#gallery-list .gallery-item').forEach(function (row) {
            var inp = row.querySelector('.gallery-input');
            var pathEl = row.querySelector('.gallery-path');
            if (inp && inp.value.trim()) {
                inp.disabled = false;
                if (pathEl) { pathEl.textContent = inp.value.split('/').pop() || inp.value; pathEl.title = inp.value; }
            } else if (inp) {
                inp.disabled = true;
                disabledGalleryInputs.push(inp);
            }
        });
    };
    window.zapRestoreGalleryDisabled = function () {
        disabledGalleryInputs.forEach(function (el) { el.disabled = false; });
        disabledGalleryInputs = [];
    };

    // 图库拖拽排序与缩略图快捷选择（移除旧原生监听后重绑，防止局部刷新叠加）
    if (window.__zapGalDrag) {
        ['dragstart', 'dragover', 'dragend', 'drop'].forEach(function (evt) {
            document.removeEventListener(evt, window.__zapGalDrag[evt], false);
        });
    }
    var dragItem = null;
    window.__zapGalDrag = {
        dragstart: function (e) {
            var handle = e.target.closest && e.target.closest('#gallery-list .gallery-handle');
            if (!handle) return;
            dragItem = handle.closest('.gallery-item');
            if (!dragItem) return;
            dragItem.classList.add('gallery-dragging');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                try { e.dataTransfer.setData('text/plain', ''); e.dataTransfer.setDragImage(dragItem, 12, 12); } catch (err) {}
            }
        },
        dragover: function (e) {
            if (!dragItem) return;
            var item = e.target.closest && e.target.closest('#gallery-list .gallery-item');
            if (!item || item === dragItem) return;
            e.preventDefault();
            var box = item.getBoundingClientRect();
            var before = (e.clientY - box.top) < box.height / 2;
            var list = document.getElementById('gallery-list');
            if (list) list.insertBefore(dragItem, before ? item : item.nextSibling);
        },
        dragend: function () {
            if (!dragItem) return;
            dragItem.classList.remove('gallery-dragging');
            dragItem = null;
            setDirty(true);
        },
        drop: function (e) { if (dragItem) e.preventDefault(); }
    };
    ['dragstart', 'dragover', 'dragend', 'drop'].forEach(function (evt) {
        document.addEventListener(evt, window.__zapGalDrag[evt], false);
    });

    // ── 自定义字段选择器 ──
    function metaBindPickers($scope) {
        if (!$scope || !$.fn.datetimepicker) return;
        $scope.find('.datetimepicker').each(function () {
            if (!$(this).data('zapDtInit')) {
                $(this).datetimepicker({ format: $(this).data('format') || 'Y-m-d H:i:s' });
                $(this).data('zapDtInit', 1);
            }
        });
    }
    window.metaSync = function () {
        $('#meta_selected_input').val(JSON.stringify(metaSelected));
        $('#meta-field-panel .meta-field-option').each(function () {
            var added = metaSelected.indexOf(String($(this).data('field'))) !== -1;
            $(this).find('.meta-field-add').prop('disabled', added).text(added ? '已添加' : '添加');
        });
        $('#meta-field-none').toggleClass('d-none', metaSelected.length > 0);
        $('#metaFieldCount').text(metaSelected.length);
    };
    window.metaAdd = function (name) {
        name = String(name);
        if (metaSelected.indexOf(name) !== -1) return;
        var tpl = null;
        document.querySelectorAll('#meta-field-templates template').forEach(function (el) {
            if (el.getAttribute('data-field') === name) tpl = el;
        });
        if (!tpl) return;
        metaSelected.push(name);
        $('#meta-field-list')[0].appendChild(tpl.content.cloneNode(true));
        var scope = $('#meta-field-list .meta-field-item').last();
        metaBindPickers(scope);
        window.metaSync();
        setDirty(true);
    };
    window.metaAddGroup = function (group) {
        $('#meta-field-panel .meta-field-option').filter(function () {
            return String($(this).data('group')) === String(group);
        }).each(function () { window.metaAdd($(this).data('field')); });
    };
    function positionMetaPanel($btn) {
        var $panel = $('#meta-field-panel');
        window.__zapMetaOpenedAt = Date.now();
        $panel.removeClass('d-none');
        var r = $btn[0].getBoundingClientRect();
        var w = $panel.outerWidth();
        var h = $panel.outerHeight();
        var left = Math.min(Math.max(8, r.right - w), Math.max(8, window.innerWidth - w - 8));
        var top = r.bottom + 6;
        if (top + h > window.innerHeight - 8) top = Math.max(8, r.top - h - 6);
        $panel.css({ top: Math.max(8, top) + 'px', left: Math.max(8, left) + 'px' });
    }

    // ── 布局高度与专注模式 ──
    window.fitEditorFill = function () {
        if (window.innerWidth <= 991 || document.querySelector('.note-editor.fullscreen')) return;
        var $ed = $('#zap-lang-default .note-editable:visible').first();
        if (!$ed.length) $ed = $('.zap-editor-main .note-editable:visible').first();
        var main = document.querySelector('.zap-editor-main');
        var side = document.querySelector('.zap-editor-side');
        if (!$ed.length || !main || !side) return;
        var curH = $ed.outerHeight() || 400;
        var targetH = side.offsetHeight - (main.offsetHeight - curH) - 8;
        var h = Math.max(420, targetH);
        $ed.css('height', h + 'px');
        var wrap = $ed.closest('.note-editor');
        wrap.find('.note-codable').css('height', h + 'px');
    };

    // ── 保存入口 ──
    window.save = function () {
        if (typeof Zap === 'undefined' || !Zap.saveNodeForm) { $('#zapForm').trigger('submit'); return; }
        window.zapSyncTagsInput();
        Zap.saveNodeForm({
            form: '#zapForm',
            invalidMsg: CFG.titleMsg,
            beforeSerialize: function () { window.cleanGallery(); window.zapSyncTagsInput(); },
            afterSerialize: function () { window.zapRestoreGalleryDisabled(); },
            complete: function () { window.zapRestoreGalleryDisabled(); },
            onSaved: function () {
                window.zapDraftClear();
                window.zapDirtyReset();
                var t = document.getElementById('zapSavedAt');
                if (t) t.textContent = '已保存 ' + new Date().toTimeString().slice(0, 5);
                window.updateSlugPreview();
                window.updateContentCount();
            }
        });
    };
    window.saveAsStatus = function (status) {
        var select = document.getElementById('node_status_select');
        if (select) { select.value = status; updateHeaderStatus(); }
        window.save();
    };
    window.toggleEditorFocus = function () {
        var card = document.querySelector('.zap-editor-card');
        if (!card) return;
        var on = card.classList.toggle('zap-editor-focus');
        var btn = document.getElementById('zapFocusBtn');
        if (btn) {
            btn.classList.toggle('active', on);
            btn.innerHTML = '<i class="fa ' + (on ? 'fa-compress' : 'fa-expand') + '"></i>';
            btn.title = on ? '退出专注模式' : '专注模式';
        }
        setTimeout(window.fitEditorFill, 80);
    };
    window.showEditorShortcuts = function () {
        Swal.fire({
            title: '快捷键',
            html: '<div class="text-start small">'
                + '<div><kbd>Ctrl / Cmd</kbd> + <kbd>S</kbd> 保存</div>'
                + '<div class="mt-1"><kbd>Ctrl / Cmd</kbd> + <kbd>Enter</kbd> 保存</div>'
                + '</div>',
            icon: 'info'
        });
    };

    // ── 初始化与事件绑定（全部使用命名空间解绑后重绑，保证 Zap.reload 局部刷新不叠加） ──
    $(function () {
        if (!document.getElementById('zapForm')) return;

        // 把大纲/字数工具组件放到主正文编辑器工具栏右侧
        var meta = document.getElementById('zapEditorMeta');
        if (meta) {
            var $mainToolbar = $('#zap-lang-default .note-editor .note-toolbar').first();
            if (!$mainToolbar.length) $mainToolbar = $('.zap-editor-main .note-editor .note-toolbar').first();
            if ($mainToolbar.length) {
                meta.classList.remove('d-none');
                meta.classList.add('zap-editor-meta');
                $mainToolbar.append(meta);
            }
        }

        if (window.__zapNodeBeforeUnload) {
            window.removeEventListener('beforeunload', window.__zapNodeBeforeUnload);
        }
        window.__zapNodeBeforeUnload = function (e) {
            if (!window.zapDirty) return;
            e.preventDefault();
            e.returnValue = '';
        };
        window.addEventListener('beforeunload', window.__zapNodeBeforeUnload);

        if (window.__zapMetaScroll) window.removeEventListener('scroll', window.__zapMetaScroll, true);
        window.__zapMetaScroll = function (e) {
            var panel = document.getElementById('meta-field-panel');
            if (!panel || panel.classList.contains('d-none')) return;
            if (Date.now() - (window.__zapMetaOpenedAt || 0) < 350) return;
            if (e.target && e.target.nodeType === 1 && panel.contains(e.target)) return;
            panel.classList.add('d-none');
        };
        window.addEventListener('scroll', window.__zapMetaScroll, true);

        if ($.datetimepicker) {
            $.datetimepicker.setLocale('zh');
            $('.zap-editor-card .datetimepicker, #zapForm > .datetimepicker').each(function () {
                var el = this;
                if (!$(el).closest('#meta-field-templates').length && !$(el).data('zapDtInit')) {
                    $(el).datetimepicker({ format: $(el).data('format') || 'Y-m-d H:i:s' });
                    $(el).data('zapDtInit', 1);
                }
            });
        }
        $('#zapForm').validate({ ignore: '', messages: { 'node[title]': CFG.titleMsg } });

        initTags();
        refreshCatCount();
        updateHeaderStatus();
        window.updateContentCount();
        window.updateDescCount();
        window.updateSerpPreview();
        window.updateSlugPreview();

        if ($('#meta-field-panel').length) {
            $('#meta-field-panel').appendTo(document.body);
            try { metaSelected = JSON.parse($('#meta_selected_input').val() || '[]') || []; } catch (e) { metaSelected = []; }
            if (!Array.isArray(metaSelected)) metaSelected = [];
            window.metaSync();
            $('#meta-field-search').val('').trigger('input');
        }

        var formEl = document.getElementById('zapForm');
        $(formEl).off('input.zapNodeForm change.zapNodeForm')
            .on('input.zapNodeForm change.zapNodeForm', 'input, textarea, select', function () {
                if (this.id === 'meta-field-search' || this.id === 'zapCatFilter') return;
                setDirty(true);
            });

        $('#zapForm').off('change.zapCatTree', '#zapCatList input[type="checkbox"]').on('change.zapCatTree', '#zapCatList input[type="checkbox"]', refreshCatCount);
        $('#zapCatFilter').off('input.zapCatFilter').on('input.zapCatFilter', function () {
            var kw = $(this).val().toLowerCase().trim();
            $('#zapCatList .zap-cat-item').each(function () {
                var label = String($(this).attr('data-cat-label') || '');
                $(this).toggle(kw === '' || label.indexOf(kw) !== -1);
            });
        });

        $('#node_title').off('input.zapSerp change.zapSlug')
            .on('input.zapSerp', window.updateSerpPreview)
            .on('change.zapSlug', function () { if (!$('#node_slug').val().trim() && $.trim($(this).val())) window.generateSlug(); });
        $('#node_slug').off('input.zapSlug').on('input.zapSlug', window.updateSlugPreview);
        $('#node_keywords').off('input.zapSeo').on('input.zapSeo', window.updateSerpPreview);
        $('#node_description').off('input.zapSeo').on('input.zapSeo', function () { window.updateDescCount(); window.updateSerpPreview(); });
        $('#node_status_select').off('change.zapStatus').on('change.zapStatus', updateHeaderStatus);
        $('#slugCopyBtn').off('click.zapCopy').on('click.zapCopy', copyPreviewUrl);
        $('#zapOutlineMenu').off('click.zapJump').on('click.zapJump', '[data-zap-jump]', function () {
            window.jumpToHeading(parseInt($(this).attr('data-zap-jump'), 10));
        });
        $('#gallery-list').off('click.zapGalThumb').on('click.zapGalThumb', 'img.gallery-thumb', function () {
            $(this).closest('.gallery-item').find('[data-zap-toggle="image"]').first().trigger('click');
        });
        $('#zapEditorMeta').off('mousedown.zapMeta').on('mousedown.zapMeta', function (e) { e.stopPropagation(); });

        $(document).off('click.zapMetaAdd click.zapMetaGroup click.zapMetaRemove click.zapMetaPanel click.zapMetaSearchOpen')
            .on('click.zapMetaAdd', '.meta-field-add', function (e) {
                e.stopPropagation();
                window.metaAdd($(this).data('field'));
            })
            .on('click.zapMetaGroup', '.meta-field-add-group', function (e) {
                e.stopPropagation();
                window.metaAddGroup(String($(this).data('group')));
            })
            .on('click.zapMetaRemove', '.meta-field-remove', function (e) {
                e.stopPropagation();
                var $item = $(this).closest('.meta-field-item'), name = String($item.data('field'));
                $item.remove();
                metaSelected = metaSelected.filter(function (n) { return n !== name; });
                window.metaSync();
                setDirty(true);
            })
            .on('click.zapMetaPanel', function (e) {
                if (!$(e.target).closest('#meta-field-panel, #meta-field-add-btn').length) {
                    $('#meta-field-panel').addClass('d-none');
                }
            });
        $('#meta-field-add-btn').off('click.zapMetaToggle').on('click.zapMetaToggle', function (e) {
            e.stopPropagation();
            var $p = $('#meta-field-panel');
            if ($p.hasClass('d-none')) {
                positionMetaPanel($(this));
                var searchEl = document.getElementById('meta-field-search');
                if (searchEl) { try { searchEl.focus({ preventScroll: true }); } catch (err) { searchEl.focus(); } }
            }
            else { $p.addClass('d-none'); }
        });
        $('#meta-field-search').off('input.zapMetaFilter').on('input.zapMetaFilter', function () {
            var kw = $(this).val().trim().toLowerCase(), any = false;
            $('#meta-field-panel .meta-field-option').each(function () {
                var hit = !kw || String($(this).data('search') || '').toLowerCase().indexOf(kw) !== -1;
                $(this).toggleClass('d-none', !hit);
                if (hit) any = true;
            });
            $('#meta-field-panel .meta-field-group').each(function () {
                var g = String($(this).data('group'));
                var has = $('#meta-field-panel .meta-field-option').filter(function () {
                    return String($(this).data('group')) === g && !$(this).hasClass('d-none');
                }).length > 0;
                $(this).toggleClass('d-none', kw !== '' && !has);
            });
            $('#meta-field-empty').toggleClass('d-none', any || kw === '');
        });

        $(window).off('resize.zapNodeForm shown.zapNodeCollapse hidden.zapNodeCollapse');
        $(window).on('resize.zapNodeForm', window.fitEditorFill);
        $(document).off('shown.bs.collapse.zapNodeForm hidden.bs.collapse.zapNodeForm shown.bs.tab.zapNodeForm')
            .on('shown.bs.collapse.zapNodeForm hidden.bs.collapse.zapNodeForm', '.zap-editor-side .collapse', function () {
                setTimeout(window.fitEditorFill, 80);
            })
            .on('shown.bs.tab.zapNodeForm', '#zap-main-lang-nav button[data-bs-toggle="tab"]', function () {
                setTimeout(function () { window.fitEditorFill(); }, 80);
            });
        $(document).off('keydown.zapNodeSave').on('keydown.zapNodeSave', function (e) {
            if ((e.ctrlKey || e.metaKey) && ['s', 'enter'].indexOf(String(e.key).toLowerCase()) !== -1) {
                if (!document.getElementById('zapForm')) return;
                e.preventDefault();
                window.save();
            }
        });

        // 主图选择器回写 value 后同步文件名等提示，并标记脏状态已由 change 覆盖
        setTimeout(function () {
            var timerCount = 0;
            var t = setInterval(function () {
                timerCount++;
                if (document.querySelector('.zap-editor-main .note-editable')) {
                    clearInterval(t);
                    window.fitEditorFill();
                    window.updateContentCount();
                } else if (timerCount > 60) { clearInterval(t); }
            }, 100);
        }, 100);

        setTimeout(maybeRestoreDraft, 350);
    });
})();
</script>
