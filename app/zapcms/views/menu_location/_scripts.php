<?php
/**
 * 菜单管理共享 JS（供「外观 > 菜单」整页与「栏目管理」页抽屉复用）
 *
 * 数据流统一以 menu_id 为准：构建器片段（_builder.php）加载后设置 window.__mlMenuId，
 * 保存类函数均以 window.__mlMenuId 提交。
 *
 * 依赖宿主页提供 jQuery / Bootstrap / ZapModal / ZapToast / Swal 全局对象。
 * 注意：Zap.reload() 会重新执行本脚本，顶层只能用 var / function，
 * document 级事件委托统一使用命名空间 + off().on()。
 */
use zap\facades\Url;
?>
<style>
#menuLocationModal .modal-content { border: 0; border-radius: 1rem; }
#menuLocationModal .modal-footer .btn { border-radius: 999px !important; padding-left: .95rem !important; padding-right: .95rem !important; }
.mlm-tree-toggle {
    border: 0; background: transparent; padding: 0; width: 16px; height: 24px; line-height: 24px;
    font-size: .72rem; text-align: center; border-radius: .25rem; color: var(--bs-secondary-color);
}
.mlm-tree-toggle:hover { color: #0d6efd; background: rgba(13,110,253,.07); }
.mlm-sel-cnt-text.is-selected { color: #0d6efd !important; font-weight: 600; }
</style>
<script>
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    var mlBuilderUrl  = '<?php echo Url::action("MenuLocation@builder"); ?>';
    var mlSaveItemUrl = '<?php echo Url::action("MenuLocation@saveItem"); ?>';
    var mlmCatalogChildrenUrl = '<?php echo Url::action("Catalog@children"); ?>';

    // ───────────────────── 自动保存状态指示（替代频繁弹出的居中 Toast） ─────────────────────
    var mlSavePending = 0, mlSaveIdleTimer = null;

    function mlSetSaveState(state, text) {
        var $box = $('#mlAutoSaveStatus');
        if (!$box.length) { return; }
        $box.removeClass('is-saving is-saved is-error');
        if (mlSaveIdleTimer) { clearTimeout(mlSaveIdleTimer); mlSaveIdleTimer = null; }
        var icon = 'fa-circle-check', label = text || '修改项会自动保存';
        if (state === 'saving') {
            $box.addClass('is-saving');
            icon = 'fa-circle-notch fa-spin';
            label = text || '保存中…';
        } else if (state === 'saved') {
            $box.addClass('is-saved');
            icon = 'fa-circle-check';
            label = text || '已自动保存';
            mlSaveIdleTimer = setTimeout(function () {
                if (mlSavePending <= 0) { mlSetSaveState('idle'); }
            }, 2500);
        } else if (state === 'error') {
            $box.addClass('is-error');
            icon = 'fa-circle-exclamation';
            label = text || '保存失败，请检查';
        }
        $box.html('<i class="fa ' + icon + '"></i><span>' + escapeHtml(label) + '</span>');
    }

    function mlPostItem(data, cb) {
        mlSavePending++;
        mlSetSaveState('saving');
        var failed = false;
        $.ajax({ url: mlSaveItemUrl, method: 'post', data: data, dataType: 'json' })
            .done(function (res) {
                if (!res || res.code !== 0) { failed = true; }
                if (cb) { cb(res || {code: 1, msg: '响应异常'}); }
            })
            .fail(function (xhr) {
                failed = true;
                if (cb) { cb({code: 1, msg: (xhr && xhr.statusText) || '网络请求失败'}); }
            })
            .always(function () {
                mlSavePending = Math.max(0, mlSavePending - 1);
                if (mlSavePending === 0) {
                    mlSetSaveState(failed ? 'error' : 'saved');
                }
            });
    }

    // ───────────────────── 栏目目录树勾选  ─────────────────────
    function mlmCatalogNodeHtml(n, depth) {
        var toggle = n.has_children
            ? '<button type="button" class="mlm-tree-toggle me-1 flex-shrink-0" data-id="' + n.id + '" aria-expanded="false" aria-label="展开或收起子栏目">' +
              '<i class="fa fa-chevron-right"></i></button>'
            : '<span class="d-inline-block me-1 flex-shrink-0" style="width:16px;height:24px"></span>';
        return '<div class="list-group-item mlm-cat-node d-flex align-items-center" ' +
               'data-cat-id="' + n.id + '" data-depth="' + depth + '" ' +
               'style="padding-left:' + (8 + depth * 16) + 'px">' +
               toggle +
               '<label class="d-flex align-items-center flex-grow-1 mb-0 text-truncate" style="cursor:pointer;min-width:0">' +
               '<input class="form-check-input me-2 mlm-chk flex-shrink-0" type="checkbox" data-type="catalog" data-id="' + n.id + '">' +
               '<span class="text-truncate">' + escapeHtml(n.title) + '</span>' +
               '</label></div>';
    }

    function mlmLoadCatalogTree() {
        $('#mlmTreeBack').addClass('d-none');
        window.__mlmCatalogMode = 'tree';
        var box = $('#mlmRes_catalog');
        if (!box.length) { return; }
        box.html('<div class="text-muted p-2 mlm-empty-tip"><i class="fa fa-circle-notch fa-spin me-1"></i>正在加载栏目目录…</div>');
        $.getJSON(mlmCatalogChildrenUrl, {parent_id: 0}, function (res) {
            if (res.code !== 0) { box.html('<div class="text-danger p-2 mlm-empty-tip">栏目加载失败</div>'); return; }
            var nodes = res.nodes || [];
            if (!nodes.length) {
                box.html('<div class="text-muted p-2 mlm-empty-tip">暂无栏目，请先在「内容管理 › 栏目」中创建。</div>');
                mlmSyncSelectionUI();
                return;
            }
            var h = '<div class="list-group list-group-flush">';
            nodes.forEach(function (n) { h += mlmCatalogNodeHtml(n, 0); });
            h += '</div>';
            box.html(h);
            mlmSyncSelectionUI();
        });
    }

    // 懒加载展开子栏目（防止并发重复请求；Zap.reload 重执行本脚本时先解绑）
    $(document).off('click.mlmTreeToggle', '.mlm-tree-toggle')
        .on('click.mlmTreeToggle', '.mlm-tree-toggle', function (e) {
        e.preventDefault();
        var $a = $(this);
        var id = parseInt($a.data('id'), 10);
        var $node = $a.closest('.mlm-cat-node');
        var depth = parseInt($node.data('depth'), 10) || 0;
        var $children = $node.next('.mlm-tree-children[data-parent="' + id + '"]');
        if (!$children.length) {
            $children = $('<div class="mlm-tree-children" data-parent="' + id + '"></div>');
            $node.after($children);
        }
        var ic = $a.find('i');
        if ($children.hasClass('mlm-loaded')) {
            var nowHidden = $children.toggleClass('d-none').hasClass('d-none');
            ic.toggleClass('fa-chevron-right', nowHidden).toggleClass('fa-chevron-down', !nowHidden);
            $a.attr('aria-expanded', nowHidden ? 'false' : 'true');
            mlmSyncSelectionUI();
            return;
        }
        if ($children.data('loading')) { return; }
        $children.data('loading', true);
        $children.html('<div class="text-muted small py-1 px-2"><i class="fa fa-circle-notch fa-spin me-1"></i>加载中…</div>')
            .addClass('mlm-loaded').removeClass('d-none');
        ic.removeClass('fa-chevron-right').addClass('fa-chevron-down');
        $a.attr('aria-expanded', 'true');
        $.getJSON(mlmCatalogChildrenUrl, {parent_id: id}, function (res) {
            $children.data('loading', false);
            var nodes = (res && res.nodes) || [];
            var h = '';
            nodes.forEach(function (n) { h += mlmCatalogNodeHtml(n, depth + 1); });
            $children.html(h || '<div class="text-muted small py-1 px-2">无子栏目</div>');
        }).fail(function () {
            $children.data('loading', false).html('<div class="text-danger small py-1 px-2">加载失败</div>');
        });
    });

    // 勾选状态同步：选中数量、按面板独立的添加按钮禁用/文案、栏目全选框三态
    function mlmSyncSelectionUI() {
        $('#mlmAccordion .accordion-item').each(function () {
            var $item = $(this);
            var cnt = $item.find('.mlm-chk:checked').length;
            var $btn = $item.find('[data-mlm-add-btn]');
            if ($btn.length) {
                var base = $btn.attr('data-mlm-default') || '添加选中';
                $btn.find('.mlm-add-label').text(cnt > 0 ? base + ' (' + cnt + ')' : base);
                var locked = $btn.attr('data-mlm-locked') === '1';
                $btn.prop('disabled', locked || cnt === 0);
            }
            $item.find('.mlm-sel-cnt-text').text('已选 ' + cnt + ' 项').toggleClass('is-selected', cnt > 0);
        });

        var $allBox = $('#mlmTreeAll');
        if ($allBox.length) {
            var $vis = $('#mlmRes_catalog .mlm-chk:visible');
            var visLen = $vis.length;
            var chkLen = $vis.filter(':checked').length;
            $allBox.prop('checked', visLen > 0 && chkLen === visLen)
                   .prop('indeterminate', chkLen > 0 && chkLen < visLen);
        }
    }

    $(document).off('change.mlmChk', '.mlm-chk')
        .on('change.mlmChk', '.mlm-chk', function () { mlmSyncSelectionUI(); });

    // 全选（仅作用于栏目目录面板内当前可见展开的勾选框）
    function mlmToggleAll(el) {
        $('#mlmRes_catalog .mlm-chk:visible').prop('checked', $(el).prop('checked'));
        mlmSyncSelectionUI();
    }

    // 记忆左栏手风琴当前展开项
    $(document).off('shown.bs.collapse.mlmPanel', '#mlmAccordion .accordion-collapse')
        .on('shown.bs.collapse.mlmPanel', '#mlmAccordion .accordion-collapse', function () {
            try { sessionStorage.setItem('zap.mlmOpenPanel', this.id); } catch (e) {}
        });

    // 构建器初始加载（整页首次渲染 / 抽屉打开）
    function mlInitPanels(){
        if ($('#mlmRes_catalog').length) { mlmLoadCatalogTree(); }
        if ($('#mlmRes_page').length) {
            mlmSearch('page');
        }
        mlmSyncSelectionUI();
    }

    $(function () { mlInitPanels(); });

    // ───────────────────── 位置 CRUD（抽屉 / 管理位置 tab 共用） ─────────────────────
    function mlAddOrEdit(id){
        id = id || 0;
        var url = '<?php echo Url::action("MenuLocation@form"); ?>' + (id ? '?id=' + id : '');
        var m = ZapModal.create({
            id:'menuLocationModal',
            title: id ? '编辑位置' : '添加位置',
            url: url,
            dialog_class:'modal-dialog-centered modal-dialog-scrollable',
            header_class:'border-bottom-0 pt-4 pb-0 px-4',
            body_class:'px-4 pt-2 pb-3',
            buttons:[{close:true,title:'取消',class:'btn-outline-secondary'},{title:'保存',class:'btn-primary'}],
            btn2:function(){ mlSave(m); }
        }, true);
        m.show();
    }

    function mlSave(m){
        var $btn = $('#menuLocationModal .modal-footer [data-index="2"]');
        if(!$.trim($('#menuLocationForm [name="title"]').val())){
            Swal.fire({icon:'warning',title:'请填写位置名称'});
            return;
        }
        if(!$.trim($('#menuLocationForm [name="key"]').val())){
            Swal.fire({icon:'warning',title:'请填写位置标识'});
            return;
        }
        $btn.prop('disabled', true).text('保存中...');
        $.ajax({
            url:'<?php echo Url::action("MenuLocation@save"); ?>',
            method:'post',
            dataType:'json',
            data:$('#menuLocationForm').serialize()
        }).done(function (data){
            if(data.code !== 0){
                Swal.fire({icon:'error',title:'保存失败',text:data.msg});
                return;
            }
            m.hide();
            ZapToast.alert(data.msg,{bgColor:bgSuccess});
            mlReloadLocations();
        }).fail(function(xhr){
            Swal.fire({icon:'error',title:'保存失败',text:xhr.statusText || '网络错误'});
        }).always(function(){
            $btn.prop('disabled', false).text('保存');
        });
    }

    function mlRemove(id){
        Swal.fire({
            title:'确定删除该位置？',
            text:'菜单本身不会被删除，仅解除该位置的分配。',
            icon:'warning',
            showCancelButton:true,
            confirmButtonText:'删除',
            cancelButtonText:'取消',
            confirmButtonColor:'#d33'
        }).then(function (result){
            if(!result.isConfirmed) return;
            $.ajax({
                url:'<?php echo Url::action("MenuLocation@remove"); ?>',
                method:'post',
                data:{id:id}
            }).done(function (data){
                ZapToast.alert(data.msg,{bgColor:data.code===0?bgSuccess:bgDanger});
                if(data.code===0){ mlReloadLocations(); }
            }).fail(function(){
                ZapToast.alert('删除请求失败',{bgColor:bgDanger});
            });
        });
    }

    function mlReloadLocations(){
        if ($('#menuLocationDrawerBody').length && $('#menuLocationDrawer').hasClass('show')) {
            $.get('<?php echo Url::action("MenuLocation@listFragment"); ?>', function (html){
                $('#menuLocationDrawerBody').html(html);
            });
        }
        if ($('#mlLocationsTable').length) {
            mlSwitchTab('locations'); // 非静默：同步 tab=locations 到 URL，刷新后仍停留在「管理位置」
            Zap.reload();
        }
    }

    // ───────────────────── 菜单构建器 ─────────────────────
    // 抽屉内打开（栏目管理页）
    function mlOpenDrawer(keyOrId){
        var el = document.getElementById('menuLocationDrawer');
        if (el && window.bootstrap) {
            bootstrap.Offcanvas.getOrCreateInstance(el).show();
        }
        mlOpenBuilder(keyOrId || 'top');
    }

    function mlBuilderParams(keyOrId){
        return (typeof keyOrId === 'number' || /^\d+$/.test(String(keyOrId)))
            ? {menu_id: keyOrId}
            : {key: keyOrId};
    }

    function mlOpenBuilder(keyOrId){
        $.get(mlBuilderUrl, mlBuilderParams(keyOrId), function (html){
            if (typeof html !== 'string') {
                Swal.fire({icon:'error',title:'加载失败',text:(html && html.msg) || '菜单不存在'});
                return;
            }
            $('#menuLocationDrawerBody').html(html);
            mlInitPanels();
        });
    }

    // 捕获左栏手风琴与搜索状态，避免右侧构建器重载时左栏被重置
    function mlCaptureLeftState() {
        if (!$('#menuEditor .mlm-panel').length && !$('#menuLocationDrawerBody .mlm-panel').length) {
            return null;
        }
        var openId = '';
        $('#mlmAccordion .accordion-collapse.show').each(function () { openId = this.id; return false; });
        if (!openId) {
            try { openId = sessionStorage.getItem('zap.mlmOpenPanel') || ''; } catch (e) {}
        }
        if (!openId || $('#' + openId).length === 0) { openId = 'mlmBoxCatalog'; }
        return {
            openId: openId,
            catalogMode: window.__mlmCatalogMode || 'tree',
            kwCatalog: String($('#mlmKw_catalog').val() || ''),
            kwNode: String($('#mlmKw_node').val() || ''),
            kwPage: String($('#mlmKw_page').val() || ''),
            nodeLoaded: $('#mlmRes_node .mlm-chk').length > 0
        };
    }

    function mlApplyLeftState(st) {
        if (!st) { mlInitPanels(); return; }

        // 直接切换 collapse/show 类名，无 Bootstrap 折叠动画闪烁
        $('#mlmAccordion .accordion-collapse').removeClass('show').css('height', '');
        $('#mlmAccordion .accordion-button').addClass('collapsed').attr('aria-expanded', 'false');
        var $target = $('#' + st.openId);
        if ($target.length) {
            $target.addClass('show');
            $('#mlmAccordion .accordion-button[data-bs-target="#' + st.openId + '"]')
                .removeClass('collapsed').attr('aria-expanded', 'true');
        }

        $('#mlmKw_catalog').val(st.kwCatalog);
        $('#mlmKw_node').val(st.kwNode);
        $('#mlmKw_page').val(st.kwPage);
        window.__mlmCatalogMode = st.catalogMode || 'tree';

        if (window.__mlmCatalogMode === 'search') {
            mlmSearch('catalog');
        } else {
            mlmLoadCatalogTree();
        }
        if (st.kwNode !== '' || st.nodeLoaded || st.openId === 'mlmBoxNode') {
            mlmSearch('node');
        }
        mlmSearch('page'); // 始终保证单页面板有初始列表，且复用已恢复的关键词
        mlmSyncSelectionUI();
    }

    function mlSyncUrlMenuId(menuId) {
        // 仅整页同步 menu_id，抽屉内不改浏览器地址
        if (!$('#mlMenuSelect').length) { return; }
        if (window.history && history.replaceState) {
            try {
                var u = new URL(window.location.href);
                u.searchParams.set('menu_id', menuId);
                u.searchParams.set('tab', 'edit');
                history.replaceState(null, '', u.toString());
            } catch (e) {}
        }
    }

    // 整页加载编辑器（注意：$.load 传对象会发 POST，这里必须用 GET）
    function mlLoadEditor(menuId, opts){
        opts = opts || {};
        menuId = parseInt(menuId, 10) || window.__mlMenuId || 0;
        window.__mlMenuId = menuId;
        $('#mlMenuSelect').val(String(menuId));

        var st = opts.preserveLeft === false ? null : mlCaptureLeftState();
        $.get(mlBuilderUrl, {menu_id: menuId}).done(function (html){
            if (typeof html !== 'string') {
                Swal.fire({icon:'error',title:'加载失败',text:(html && html.msg) || '菜单不存在'});
                return;
            }
            window.__mlMenuId = menuId;
            $('#menuEditor').html(html);
            window.__mlMenuId = menuId;
            $('#mlMenuSelect').val(String(menuId));
            mlApplyLeftState(st);
            mlSyncUrlMenuId(menuId);
            if (opts.clearCustom) {
                $('#mlmCustomUrl').val('').trigger('focus');
                $('#mlmCustomLabel').val('');
            }
            if (typeof opts.doneCallback === 'function') { opts.doneCallback(); }
        }).fail(function (xhr) {
            Swal.fire({icon:'error',title:'加载失败',text:(xhr && xhr.statusText) || '网络错误'});
        });
    }

    function mlBackToList(){
        // 抽屉：返回位置列表；整页：回到「菜单列表」标签
        if ($('#menuLocationDrawerBody').length && $('#menuLocationDrawer').hasClass('show')) {
            mlReloadLocations();
        } else if ($('#mlTabList').length) {
            mlSwitchTab('list');
        }
    }

    function mlSaveTitle(id, val){
        val = String(val === undefined || val === null ? '' : val);
        var $row = $('#miList .mi-item[data-id="' + id + '"]');
        var origTitle = ($row.attr('data-orig-title') || '').trim();
        mlPostItem({id:id, menu_id:window.__mlMenuId, title:val}, function (res){
            if (res.code === 0) {
                var shown = $.trim(val) !== '' ? $.trim(val) : (origTitle !== '' ? origTitle : '(未命名)');
                $row.find('.mi-bar-title').text(shown);
            } else {
                Swal.fire({icon:'error',title:'标签保存失败',text:res.msg});
            }
        });
    }

    // 展开/折叠菜单项编辑面板（WordPress 式 ▼ 切换）
    function mlSyncExpandAllBtn() {
        var $btn = $('.ml-expand-all');
        if (!$btn.length) { return; }
        var $panels = $('#miList .mi-meta-panel');
        var allOpen = $panels.length > 0 && $panels.filter(':not(.d-none)').length === $panels.length;
        $btn.html(allOpen ? '<i class="fa fa-angles-up me-1"></i>全部收起' : '<i class="fa fa-angles-down me-1"></i>全部展开');
    }

    function mlToggleAllItems(btn){
        var $panels = $('#miList .mi-meta-panel');
        if (!$panels.length) { return; }
        var allOpen = $panels.filter(':not(.d-none)').length === $panels.length;
        if (allOpen) {
            $panels.addClass('d-none');
            $('#miList .mi-item').removeClass('is-open');
            $('#miList .mi-toggle i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
        } else {
            $panels.removeClass('d-none');
            $('#miList .mi-item').addClass('is-open');
            $('#miList .mi-toggle i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
        }
        mlSyncExpandAllBtn();
    }

    $(document).off('click.miToggle', '.mi-toggle')
        .on('click.miToggle', '.mi-toggle', function (e){
        e.preventDefault();
        var $item = $(this).closest('.mi-item');
        var nowOpen = $item.find('.mi-meta-panel').toggleClass('d-none').hasClass('d-none') === false;
        $(this).find('i').toggleClass('fa-chevron-down', !nowOpen).toggleClass('fa-chevron-up', nowOpen);
        $item.toggleClass('is-open', nowOpen);
        mlSyncExpandAllBtn();
    });

    // 菜单项字段异步保存（只提交单个字段，状态栏轻量提示不打断操作）
    function mlSaveMeta(id, field, val){
        var d = {id:id, menu_id:window.__mlMenuId};
        d[field] = val;
        mlPostItem(d, function (res){
            if (res.code !== 0) {
                Swal.fire({icon:'error',title:'保存失败',text:res.msg});
                return;
            }
            var $item = $('#miList .mi-item[data-id="' + id + '"]');
            if (field === 'link_target') {
                $item.find('.mi-target-icon').toggleClass('d-none', val !== '_blank');
            } else if (field === 'badge') {
                var txt = $.trim(String(val || ''));
                var $badge = $item.find('.mi-badge-preview');
                if (txt === '') {
                    $badge.remove();
                } else if ($badge.length) {
                    $badge.text(txt);
                } else {
                    $item.find('.mi-bar-title').after('<span class="mi-badge-preview">' + escapeHtml(txt) + '</span>');
                }
            }
        });
    }

    function mlRemoveItem(id){
        Swal.fire({
            title:'确定删除该菜单项？',
            text:'其下级菜单项将一并删除。',
            icon:'warning', showCancelButton:true,
            confirmButtonText:'删除', cancelButtonText:'取消', confirmButtonColor:'#d33'
        }).then(function (result){
            if(!result.isConfirmed) return;
            $.post('<?php echo Url::action("MenuLocation@removeItem"); ?>', {id:id}, function (data){
                ZapToast.alert(data.msg,{bgColor:data.code===0?bgSuccess:bgDanger});
                if(data.code === 0){ mlReloadBuilder(); }
            }, 'json').fail(function(){
                ZapToast.alert('删除请求失败',{bgColor:bgDanger});
            });
        });
    }

    // 重新加载当前构建器（抽屉 / 整页自适应）
    function mlReloadBuilder(opts){
        if ($('#menuLocationDrawerBody').length && $('#menuLocationDrawer').hasClass('show')) {
            mlOpenBuilder(window.__mlMenuId);
        } else if (window.__mlMenuId) {
            mlLoadEditor(window.__mlMenuId, opts || {preserveLeft: true});
        }
    }

    // ───────────────────── 菜单项拖拽排序（指针拖拽，彻底避免原生 DnD 卡死） ─────────────────────
    function miClearDropMarks(){
        $('.mi-item').removeClass('mi-drop-before mi-drop-after mi-drop-child');
    }

    // 根据各项 data-parent 重算缩进（拖拽后即时反馈）
    function miRefreshIndent(){
        $('#miList .mi-item').each(function (){
            var depth = 0, pid = parseInt($(this).attr('data-parent'), 10) || 0;
            var guard = 0;
            while (pid > 0 && guard++ < 20){
                var $p = $('#miList .mi-item[data-id="' + pid + '"]');
                if (!$p.length) { break; }
                depth++;
                pid = parseInt($p.attr('data-parent'), 10) || 0;
            }
            $(this).css('margin-left', (depth * 18) + 'px');
        });
    }

    // 目标的最后一个子树项（DOM 顺序即树序：后续项缩进大于目标即为其后代）
    function miSubtreeLast($target){
        var tMargin = parseInt($target.css('margin-left'), 10) || 0;
        var $last = $target, $n = $target.next();
        while ($n.length && $n.hasClass('mi-item') && !$n.hasClass('mi-dragging-src')) {
            if ((parseInt($n.css('margin-left'), 10) || 0) <= tMargin) { break; }
            $last = $n; $n = $n.next();
        }
        return $last;
    }

    // 目标是否在被拖项的子树内（防成环）
    function miInSubtree(dragId, targetEl){
        var $t = $(targetEl);
        var guard = 0;
        while ($t.length && guard++ < 100){
            if (parseInt($t.data('id'), 10) === parseInt(dragId, 10)) { return true; }
            var pid = parseInt($t.attr('data-parent'), 10) || 0;
            if (!pid) { return false; }
            $t = $('#miList .mi-item[data-id="' + pid + '"]');
        }
        return false;
    }

    // 条目当前层级（缩进 18px = 一级）
    function miLevel($el){
        return Math.round((parseInt($el.css('margin-left'), 10) || 0) / 18);
    }

    // 从 $target 向后跳过所有比 level 更深的行，返回插入锚点：
    // 「排到某项后面」必须落在其整棵子树之后，否则会把目标的子项挤到新条目名下
    function miSkipDeeper($target, level){
        var $pos = $target, $n = $target.next('.mi-item');
        while ($n.length) {
            if ($n.hasClass('mi-dragging-src')) { $n = $n.next('.mi-item'); continue; } // 被拖原件不参与
            if (miLevel($n) <= level) { break; }
            $pos = $n; $n = $n.next('.mi-item');
        }
        return $pos;
    }

    // 落点上方最近的浅一级条目 = 新父菜单（WordPress 式：父菜单由缩进层级推导，层级 0 = 顶级）
    function miParentAtLevel($from, level, dragId){
        if (level <= 0) { return 0; }
        var $p = $from.prev('.mi-item');
        while ($p.length) {
            if (!$p.hasClass('mi-dragging-src')) {
                if (miLevel($p) < level && !miInSubtree(dragId, $p[0])) {
                    return parseInt($p.data('id'), 10);
                }
            }
            $p = $p.prev('.mi-item');
        }
        return 0;
    }

    // 被拖条目连同其子树的所有行（DOM 顺序）——整块搬家，保证父子不被拆散
    function miSubtreeRows($src){
        var sLevel = miLevel($src), $rows = $src, $n = $src.next('.mi-item');
        while ($n.length) {
            if (miLevel($n) <= sLevel) { break; }
            $rows = $rows.add($n);
            $n = $n.next('.mi-item');
        }
        return $rows;
    }

    var miSrc = null, miGhost = null, miPlaceholder = null, miDropTarget = null, miDropMode = 'after', miDropLevel = 0,
        miDropAnchor = null, miOrigParent = 0, miMoved = false, miStarted = false, miStartX = 0, miStartY = 0,
        miZoneKey = null;

    // 整行（mi-bar）可起拽；点按钮/链接/输入框不触发；禁用文本选择与原生拖拽
    $(document).off('mousedown.miBar', '#miList .mi-bar')
        .on('mousedown.miBar', '#miList .mi-bar', function (e){
        if (e.which !== 1) { return; } // 仅左键
        if ($(e.target).closest('.mi-toggle, button, a, input, select, textarea, label').length) { return; }
        e.preventDefault();
        var $item = $(this).closest('.mi-item');
        if (!$item.length) { return; }
        miSrc = $item;
        miOrigParent = parseInt($item.attr('data-parent'), 10) || 0;
        miStartX = e.clientX;
        miStartY = e.clientY;
        miMoved = false;
        miStarted = false; // 按下不等于拖拽，移动超阈值才起拽
        $(document).on('mousemove.mi', onMiMove);
        $(document).on('mouseup.mi', onMiUp);
    });

    // 真正开始拖拽：隐藏原件、插入占位、创建跟随幽灵元素
    function miBeginDrag(e){
        if (miStarted || !miSrc || !miSrc.length) { return; }
        miStarted = true;
        var rect = miSrc[0].getBoundingClientRect();

        miPlaceholder = $('<li class="list-group-item mi-placeholder py-2" ' +
            'style="height:' + Math.round(rect.height) + 'px;margin-left:' + (parseInt(miSrc.css('margin-left'), 10) || 0) + 'px;' +
            'border:2px dashed #0d6efd;background:var(--bs-tertiary-bg);"></li>');
        miSrc.after(miPlaceholder);
        miSrc.addClass('mi-dragging-src'); // 隐藏原件（display:none）

        miGhost = miSrc.clone().removeClass('mi-dragging-src').addClass('mi-ghost')
            .css({
                position: 'fixed', zIndex: 9999, width: rect.width + 'px',
                left: (e.clientX + 8) + 'px', top: (e.clientY + 8) + 'px',
                pointerEvents: 'none', opacity: 0.92,
                boxShadow: '0 6px 18px rgba(0,0,0,.25)', listStyle: 'none'
            });
        $('body').append(miGhost);
        miZoneKey = null; // 首次 onMiMove 必然会应用一次落区
        miDropAnchor = null;
    }

    function onMiMove(e){
        // 移动超过 4px 才算开始拖拽：避免"点一下"原条目就跳动
        if (!miStarted) {
            if (Math.abs(e.clientX - miStartX) < 4 && Math.abs(e.clientY - miStartY) < 4) { return; }
            miBeginDrag(e);
        }
        miMoved = true;
        if (miGhost) { miGhost.css({left: (e.clientX + 8) + 'px', top: (e.clientY + 8) + 'px'}); }

        var $items = $('#miList .mi-item').not('.mi-dragging-src');
        if (!$items.length || !miPlaceholder) { return; }

        // 用「虚拟坐标」做落区判定：占位框会把其下方条目顶下去，若直接读真实坐标，
        // 等于用"被占位框自己改变的布局"做判定 → 判定变 → 占位框移动 → 布局又变 → 来回震荡（闪烁的根源）。
        // 把占位框高度从其下方条目的坐标里扣掉后，坐标与占位框位置无关，判定稳定不抖。
        var phRect = miPlaceholder[0].getBoundingClientRect();
        var best = null, bestDist = Infinity, bestTop = 0, bestH = 1, bestLeft = 0;
        $items.each(function (){
            var r = this.getBoundingClientRect();
            var top = r.top, bottom = r.bottom;
            if (top >= phRect.top) { top -= phRect.height; bottom -= phRect.height; }
            var d = Math.abs(e.clientY - (top + (bottom - top) / 2));
            if (d < bestDist) { bestDist = d; best = this; bestTop = top; bestH = bottom - top; bestLeft = r.left; }
        });
        if (!best) { return; }

        var $target = $(best);
        var tLevel = miLevel($target);
        var rel = (e.clientY - bestTop) / bestH;
        var dx  = e.clientX - bestLeft;
        var mode, level;
        if (rel < 0.35) {
            // 目标上半部 → 排到目标前面（与目标同级）
            mode = 'before'; level = tLevel;
        } else if (rel > 0.65 && dx < 32) {
            // 目标下半部靠左 → 排到目标（整棵子树）之后；层级由横向位置决定（WordPress 同款）：
            // 每向左 18px 浅一级，0 = 顶级 → 拖到列表末尾向左一抹即可变回一级菜单，占位框无需瞬移
            mode = 'after';
            level = Math.max(0, Math.min(tLevel, Math.floor((dx + tLevel * 18) / 18)));
        } else {
            // 目标中部 或 下方靠右 → 设为目标的子菜单
            mode = 'child'; level = tLevel + 1;
        }

        var $anchor;
        if (mode === 'before') {
            $anchor = $target;
        } else if (mode === 'after') {
            $anchor = miSkipDeeper($target, level);
        } else {
            $anchor = miSubtreeLast($target);
        }

        // 落区（模式+目标+层级）没变就不碰 DOM：占位框只在落区真正变化时更新一次
        var zoneKey = mode + ':' + $target.data('id') + ':' + level;
        if (zoneKey === miZoneKey) { return; }
        miZoneKey = zoneKey;

        miClearDropMarks();
        miDropTarget = $target;
        miDropMode = mode;
        miDropLevel = level;
        miDropAnchor = $anchor;

        $target.addClass(mode === 'before' ? 'mi-drop-before' : (mode === 'after' ? 'mi-drop-after' : 'mi-drop-child'));
        if (mode === 'before') { miPlaceholder.insertBefore($anchor); }
        else { miPlaceholder.insertAfter($anchor); }
        miPlaceholder.css('margin-left', (level * 18) + 'px');
    }

    function onMiUp(){
        $(document).off('mousemove.mi mouseup.mi');
        if (miGhost) { miGhost.remove(); miGhost = null; }
        miClearDropMarks();
        if (!miSrc) { cleanupMi(); return; }
        if (!miStarted) {
            miSrc.removeClass('mi-dragging-src');
            if (miPlaceholder) { miPlaceholder.remove(); }
            cleanupMi();
            return;
        }

        var $src = miSrc;
        var dragId = parseInt($src.data('id'), 10);
        var newPid = 0;

        var selfDrop = miDropAnchor && miDropAnchor.length
            && miDropAnchor[0] !== $src[0] && miInSubtree(dragId, miDropAnchor[0]);
        if (selfDrop) {
            newPid = miOrigParent;
        } else if (miDropMode === 'child' && miDropTarget && miDropTarget.length) {
            newPid = parseInt(miDropTarget.data('id'), 10);
        } else if (miDropMode === 'before' && miDropTarget && miDropTarget.length) {
            newPid = parseInt(miDropTarget.attr('data-parent'), 10) || 0;
        } else if (miDropMode === 'after' && miPlaceholder && miPlaceholder.length) {
            newPid = miParentAtLevel(miPlaceholder, miDropLevel, dragId);
        }

        $src.attr('data-parent', newPid);
        var $block = miSubtreeRows($src);
        miPlaceholder.after($block);
        $src.removeClass('mi-dragging-src');
        if (miPlaceholder) { miPlaceholder.remove(); }
        miRefreshIndent();
        cleanupMi();
        if (!selfDrop) { mlSaveOrder(); }
    }

    function cleanupMi(){
        miSrc = null; miPlaceholder = null; miDropTarget = null; miDropMode = 'after'; miDropLevel = 0;
        miDropAnchor = null; miOrigParent = 0; miMoved = false; miStarted = false; miZoneKey = null;
        $('.mi-item').removeClass('mi-dragging-src');
    }

    function mlSaveOrder(){
        var items = [];
        $('#miList .mi-item').each(function (idx){
            items.push({
                id:         $(this).data('id'),
                parent_id:  parseInt($(this).attr('data-parent'), 10) || 0,
                sort_order: idx
            });
        });
        mlSetSaveState('saving', '正在保存排序…');
        $.post('<?php echo Url::action("MenuLocation@reorderItems"); ?>', {items:items}, function (data){
            if(data.code === 0){
                mlSetSaveState('saved', '排序已保存');
                mlReloadBuilder({preserveLeft: true});
            }
            else {
                mlSetSaveState('error', '排序保存失败');
                Swal.fire({icon:'error',title:'保存失败',text:data.msg});
            }
        }, 'json').fail(function (xhr){
            mlSetSaveState('error', '排序保存失败');
            Swal.fire({icon:'error',title:'保存失败',text:xhr.statusText || '请求失败'});
        });
    }

    // WordPress 式：左栏搜索并添加菜单项（kind: catalog/node/page；sub: 内容模型类型）
    function mlmSearch(kind, sub){
        sub = sub || '';
        var suffix = sub ? '_' + sub : '';
        var kw = String($('#mlmKw_' + kind + suffix).val() || '').trim();
        var box = $('#mlmRes_' + kind + suffix);
        if (!box.length) { return; }
        box.html('<div class="text-muted p-2 mlm-empty-tip"><i class="fa fa-circle-notch fa-spin me-1"></i>正在加载…</div>');
        var params = {keyword:kw, limit:30};
        if (sub) { params.node_type = sub; }
        else if (kind === 'page') { params.node_type = 'page'; }
        $.getJSON('<?php echo Url::action("Catalog@searchLinkTarget"); ?>', params, function (resp){
            if(!resp || resp.code !== 0){ box.html('<div class="text-danger p-2 mlm-empty-tip">查询失败，请稍后重试</div>'); return; }
            var lists;
            if (kind === 'page') {
                lists = (resp.catalogs||[]).concat(resp.nodes||[]);
            } else {
                lists = kind === 'node' ? (resp.nodes||[]) : (resp.catalogs||[]);
            }
            if (kind === 'catalog') {
                $('#mlmTreeBack').removeClass('d-none');
                window.__mlmCatalogMode = 'search';
            }
            if(lists.length === 0){
                var emptyMsg = kw !== '' ? '没有找到匹配的内容' : (kind === 'page' ? '暂无可添加的单页' : '暂无结果');
                box.html('<div class="text-muted p-2 mlm-empty-tip">' + escapeHtml(emptyMsg) + '</div>');
                mlmSyncSelectionUI();
                return;
            }
            var h = '<div class="list-group list-group-flush">';
            lists.forEach(function (item){
                var t = item.kind || (kind === 'node' ? 'node' : 'catalog');
                h += '<label class="list-group-item d-flex align-items-center gap-2 mb-0" style="cursor:pointer">' +
                     '<input class="form-check-input mlm-chk flex-shrink-0" type="checkbox" data-type="' + escapeHtml(t) + '" data-id="' + parseInt(item.id, 10) + '">' +
                     '<span class="text-truncate flex-grow-1">' + escapeHtml(item.path_label || item.title) + '</span>' +
                     '<span class="ml-code flex-shrink-0">#' + parseInt(item.id, 10) + '</span></label>';
            });
            h += '</div>';
            box.html(h);
            mlmSyncSelectionUI();
        });
    }

    // 仅收集当前所在面板（未传按钮时退化为当前展开面板）内的勾选项，避免隐藏面板残留勾选混入
    function mlmAddSelected(btn){
        var $scope = btn ? $(btn).closest('.accordion-item') : $('.accordion-collapse.show');
        var sel = $scope.find('.mlm-chk:checked');
        if(!sel.length){ Swal.fire({icon:'info',title:'请先勾选要添加的项'}); return; }
        var arr = [];
        sel.each(function (){ arr.push({ item_type:String($(this).data('type')), ref_id:parseInt($(this).data('id'), 10) }); });
        mlmAddMany(arr, {btn: btn || null});
    }

    function mlmAddCustom(){
        var url = $.trim($('#mlmCustomUrl').val() || '');
        if(!url){ Swal.fire({icon:'warning',title:'请填写链接地址'}); $('#mlmCustomUrl').trigger('focus'); return; }
        mlmAddMany([{
            item_type:   'custom_link',
            url:         url,
            title:       $.trim($('#mlmCustomLabel').val() || '') || null,
            link_target: $('#mlmLinkTarget').val() || '_self'
        }], {isCustom: true});
    }

    // 串行提交保证顺序与 sort_order 确定；新项排在现有顶级项末尾；失败计数始终准确
    function mlmAddMany(arr, opts){
        opts = opts || {};
        if (!arr.length) { return; }

        var maxTopSort = 0;
        $('#miList .mi-item').each(function (){
            var pid = parseInt($(this).attr('data-parent'), 10) || 0;
            var so = parseInt($(this).attr('data-sort'), 10) || 0;
            if (pid === 0 && so > maxTopSort) { maxTopSort = so; }
        });
        var fallbackBase = $('#miList .mi-item').length;
        var baseSort = maxTopSort > 0 ? maxTopSort : fallbackBase;

        var menuId = window.__mlMenuId;
        if (!menuId) { Swal.fire({icon:'warning',title:'请先选择菜单'}); return; }

        var okCount = 0, failCount = 0, lastError = '';
        mlSetSaveState('saving', '正在添加 ' + arr.length + ' 项…');

        var chain = Promise.resolve();
        arr.forEach(function (a, idx){
            chain = chain.then(function (){
                var data = {
                    menu_id: menuId,
                    item_type: a.item_type,
                    sort_order: baseSort + idx + 1
                };
                if (a.item_type === 'custom_link') { data.url = a.url; }
                else { data.ref_id = a.ref_id; }
                if (a.title !== undefined) { data.title = a.title || null; }
                if (a.link_target) { data.link_target = a.link_target; }

                return new Promise(function (resolve){
                    $.ajax({url: mlSaveItemUrl, method: 'post', data: data, dataType: 'json'})
                        .done(function (res){
                            if (res && res.code === 0) { okCount++; }
                            else { failCount++; lastError = (res && res.msg) || ''; }
                            resolve();
                        })
                        .fail(function (){ failCount++; resolve(); });
                });
            });
        });

        chain.then(function (){
            if (failCount > 0) {
                mlSetSaveState('error', '部分添加失败');
                Swal.fire({
                    icon: okCount > 0 ? 'warning' : 'error',
                    title: okCount > 0 ? '部分添加失败' : '添加失败',
                    text: '成功添加 ' + okCount + ' 项，失败 ' + failCount + ' 项' + (lastError ? '（' + lastError + '）' : '')
                });
            } else {
                mlSetSaveState('saved', '已添加 ' + okCount + ' 项');
            }
            if (okCount > 0) {
                mlReloadBuilder({preserveLeft: true, clearCustom: !!opts.isCustom});
            }
        });
    }

    // ───────────────────── 菜单实体管理（外观 > 菜单 整页） ─────────────────────
    function mlSwitchTab(tab, silentUrl){
        if (['edit', 'list', 'locations'].indexOf(tab) === -1) { tab = 'edit'; }
        $('#tabMenuList').toggleClass('d-none', tab !== 'list');
        $('#tabEditMenu').toggleClass('d-none', tab !== 'edit');
        $('#tabLocations').toggleClass('d-none', tab !== 'locations');
        $('.ml-tab-pill').toggleClass('active', false);
        $('#mlTabList').toggleClass('active', tab === 'list');
        $('#mlTabEdit').toggleClass('active', tab === 'edit');
        $('#mlTabLoc').toggleClass('active', tab === 'locations');
        $('#mlCardWrap').toggleClass('d-none', tab === 'edit');

        if (!silentUrl && $('#mlTabEdit').length && window.history && history.replaceState) {
            try {
                var u = new URL(window.location.href);
                u.searchParams.set('tab', tab);
                history.replaceState(null, '', u.toString());
            } catch (e) {}
        }
    }

    // 从「菜单列表」或顶部下拉进入编辑
    function mlEditMenu(id){
        id = parseInt(id, 10) || 0;
        if (id <= 0) { return; }
        mlSwitchTab('edit');
        mlLoadEditor(id, {preserveLeft: true});
    }

    function mlCreateMenu(){
        Swal.fire({
            title:'创建新菜单',
            input:'text',
            inputPlaceholder:'菜单名称（如：主导航 / 页脚链接）',
            showCancelButton:true,
            confirmButtonText:'创建',
            cancelButtonText:'取消',
            confirmButtonColor:'#0d6efd',
            cancelButtonColor:'#6c757d',
            inputValidator:function(v){ return !$.trim(v || '') ? '请填写菜单名称' : undefined; }
        }).then(function (r){
            if(!r.isConfirmed) return;
            var title = (r.value || '').trim();
            if(!title){ return; }
            $.post('<?php echo Url::action("MenuLocation@saveMenu"); ?>', {title:title}, function (res){
                if(res.code === 0){ window.location.href = '<?php echo Url::action("MenuLocation"); ?>' + '?menu_id=' + res.menu_id + '&tab=edit'; }
                else { Swal.fire({icon:'error',title:'创建失败',text:res.msg}); }
            }, 'json').fail(function(){
                Swal.fire({icon:'error',title:'创建失败',text:'网络错误'});
            });
        });
    }

    function mlSaveMenuTitle(id){
        id = parseInt(id, 10) || window.__mlMenuId;
        var title = $.trim($('#mlMenuTitle').val() || '');
        if(!title){ Swal.fire({icon:'warning',title:'请填写菜单名称'}); $('#mlMenuTitle').trigger('focus'); return; }
        mlSetSaveState('saving', '正在保存菜单名称…');
        $.post('<?php echo Url::action("MenuLocation@saveMenu"); ?>', {id:id, title:title}, function (res){
            if(res.code === 0){
                $('#mlMenuTitle').val(title);
                $('#mlMenuSelect option[value="' + id + '"]').text(title + '（#' + id + '）');
                mlSetSaveState('saved', '菜单名称已保存');
            }
            else {
                mlSetSaveState('error', '名称保存失败');
                Swal.fire({icon:'error',title:'保存失败',text:res.msg});
            }
        }, 'json').fail(function(){
            mlSetSaveState('error', '名称保存失败');
            Swal.fire({icon:'error',title:'保存失败',text:'网络错误'});
        });
    }

    // 菜单名称输入框回车快捷保存（Zap.reload 重执行时先解绑）
    $(document).off('keydown.mlMenuTitle', '#mlMenuTitle')
        .on('keydown.mlMenuTitle', '#mlMenuTitle', function (e){
            if (e.key === 'Enter') { e.preventDefault(); mlSaveMenuTitle(window.__mlMenuId); }
        });

    function mlDeleteMenu(id){
        Swal.fire({
            title:'确定删除该菜单？',
            text:'其下所有菜单项将一并删除，引用它的位置恢复为未分配。',
            icon:'warning', showCancelButton:true,
            confirmButtonText:'删除', cancelButtonText:'取消', confirmButtonColor:'#d33'
        }).then(function (r){
            if(!r.isConfirmed) return;
            $.post('<?php echo Url::action("MenuLocation@deleteMenu"); ?>', {id:id}, function (res){
                if(res.code === 0){ window.location.href = '<?php echo Url::action("MenuLocation"); ?>'; }
                else { Swal.fire({icon:'error',title:'删除失败',text:res.msg}); }
            }, 'json').fail(function(){
                Swal.fire({icon:'error',title:'删除失败',text:'网络错误'});
            });
        });
    }

    function mlAssign(locationId, selectEl){
        var $sel = $(selectEl);
        var prev = $sel.attr('data-prev');
        if (prev === undefined) { prev = $sel.val(); }
        var menuId = parseInt($sel.val(), 10) || 0;
        $sel.prop('disabled', true);
        $.post('<?php echo Url::action("MenuLocation@assign"); ?>', {location_id:locationId, menu_id:menuId}, function (res){
            if (res && res.code === 0) {
                $sel.attr('data-prev', String(menuId));
                ZapToast.alert(res.msg || '分配已保存', {bgColor:bgSuccess});
                if ($('#mlCardWrap').length) {
                    mlSwitchTab('locations');
                    Zap.reload(); // 同步刷新「菜单列表」中的位置徽标与构建器头部位置标签
                }
            } else {
                $sel.val(String(prev));
                Swal.fire({icon:'error',title:'分配失败',text:(res && res.msg) || '保存失败'});
            }
        }, 'json').fail(function(){
            $sel.val(String(prev));
            Swal.fire({icon:'error',title:'分配失败',text:'网络错误'});
        }).always(function(){
            $sel.prop('disabled', false);
        });
    }
</script>
