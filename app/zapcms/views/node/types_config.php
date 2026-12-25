<?php use zap\facades\Url; ?>
<?php IS_AJAX !== true && $this->layout('layouts/common'); ?>
<?php
/**
 * @var array $types
 * @var array $configs
 * @var array $fields
 */
$configs  = $configs ?? [];
$fields   = $fields ?? [];
$defaults = \zapcms\services\NodeType::CONFIG_DEFAULTS;
$inputTypes = [
    'list_per_page'       => ['label' => '列表分页数量',   'hint' => '列表页每页显示的内容条数'],
    'list_image_width'    => ['label' => '列表图片宽度',   'hint' => '列表页缩略图宽度（px）'],
    'list_image_height'   => ['label' => '列表图片高度',   'hint' => '列表页缩略图高度（px）'],
    'detail_image_width'  => ['label' => '详情页图片宽度', 'hint' => '详情页内容图片宽度（px）'],
    'detail_image_height' => ['label' => '详情页图片高度', 'hint' => '详情页内容图片高度（px）'],
];
$navList = [];
foreach ($types as $type) {
    if (!\zapcms\services\NodeType::isVirtual((string)$type['type_name'])) {
        $navList[] = $type;
    }
}
?>
<style>
.app-main > .app-content-header { padding: 1rem 1rem .75rem !important; border-bottom: 0 !important; margin-bottom: 0 !important; background: transparent !important; }
.app-main > .app-content-header h1 { font-weight: 600; font-size: 1.12rem !important; color: var(--bs-emphasis-color); }
.app-main > .app-content-header .page-subtitle { font-size: .8rem; color: var(--bs-secondary-color); }
.app-main > .app-content-header .breadcrumb { font-size: .78rem; margin-bottom: 0; }
.app-main > .app-content-header .breadcrumb a { color: var(--bs-secondary-color); text-decoration: none; }
.app-main > .app-content-header .breadcrumb a:hover { color: #0d6efd; }
#zContent { padding-top: 0 !important; padding-left: 1rem !important; padding-right: 1rem !important; }

.types-config-toolbar { display: flex; justify-content: flex-end; margin-bottom: .75rem; }
.types-config-nav-card, .types-config-card.card {
    border: 1px solid var(--bs-border-color); border-radius: .85rem;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .035); overflow: hidden; background: var(--bs-body-bg);
}
.types-config-nav {
    background: var(--bs-body-bg); border: 0; padding: .45rem; gap: .2rem;
}
.types-config-nav .list-group-item {
    border: 0; border-radius: .55rem; padding: .6rem .75rem; margin-bottom: .15rem;
    background: transparent; color: var(--bs-body-color); font-size: .85rem;
    display: flex; align-items: center; justify-content: space-between; gap: .5rem;
}
.types-config-nav .list-group-item:hover { background: rgba(13, 110, 253, .06); color: #0d6efd; }
.types-config-nav .list-group-item.active { background: rgba(13, 110, 253, .11); color: #0d6efd; font-weight: 600; box-shadow: none; }
.types-config-nav .nav-code { font-family: var(--bs-font-monospace); font-size: .72rem; opacity: .75; font-weight: 400; }
.types-config-card > .card-header {
    background: var(--bs-body-bg); border-bottom: 1px solid var(--bs-border-color); padding: .95rem 1.2rem;
}
.types-config-card .cfg-type-title { font-size: .98rem; font-weight: 600; color: var(--bs-emphasis-color); display: flex; align-items: center; gap: .5rem; }
.types-config-card .cfg-section-label { font-size: .86rem; font-weight: 600; color: var(--bs-emphasis-color); margin-bottom: .75rem; }
.types-config-card .form-label { font-size: .83rem; font-weight: 500; color: var(--bs-emphasis-color); }
.types-config-card .form-control { border-color: var(--bs-border-color); font-size: .86rem; }
.types-config-card .form-control:focus { border-color: #86b7fe; box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .1); }
.types-cfg-check {
    display: flex; align-items: center; gap: .5rem; padding: .5rem .65rem; margin: 0;
    border: 1px solid var(--bs-border-color); border-radius: .5rem; background: var(--bs-body-bg);
    cursor: pointer; transition: border-color .15s ease, background-color .15s ease;
}
.types-cfg-check:hover { border-color: rgba(13, 110, 253, .35); }
.types-cfg-check:has(.form-check-input:checked) { background: rgba(13, 110, 253, .05); border-color: rgba(13, 110, 253, .35); }
.types-cfg-check .form-check-label { font-size: .8rem; cursor: pointer; flex: 1; min-width: 0; color: var(--bs-body-color); padding-left: 0; margin-left: 0; }
.types-cfg-check .form-check-input { margin: 0; flex-shrink: 0; }
.types-config-save-bar { margin-top: .85rem; }
.types-config-footer {
    background: var(--bs-body-bg); border-top: 0; padding: .75rem 1.2rem !important;
}
[data-bs-theme="dark"] .types-config-nav .list-group-item.active { color: #6ea8fe; }
</style>

<div class="types-config-toolbar">
    <a href="<?= Url::action('Node/types')?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="fa fa-arrow-left me-1"></i>返回模型列表
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="types-config-nav-card card">
            <div class="list-group list-group-flush nav nav-pills flex-column types-config-nav" id="types-nav" role="tablist">
                <?php foreach ($navList as $navIdx => $type):
                    $typeName = (string)$type['type_name']; ?>
                    <a href="#type-<?= (int)$type['type_id'] ?>" class="list-group-item list-group-item-action <?= $navIdx === 0 ? 'active' : '' ?>"
                       data-bs-toggle="pill" role="tab" aria-selected="<?= $navIdx === 0 ? 'true' : 'false' ?>">
                        <span class="text-truncate"><i class="fa fa-cube me-2 opacity-75"></i><?= e($type['title']) ?></span>
                        <code class="nav-code"><?= e($typeName) ?></code>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <form id="configForm" method="post" action="<?= Url::action('Node/typesConfigSave')?>">
            <div class="tab-content">
                <?php foreach ($navList as $tabIdx => $type):
                    $typeName = (string)$type['type_name'];
                    $cfg = $configs[$typeName] ?? $defaults;
                    $typeFields = $fields[$typeName] ?? [];
                    $listColumns = (array)($cfg['list_columns'] ?? []);
                ?>
                <div class="tab-pane fade <?= $tabIdx === 0 ? 'show active' : '' ?>" id="type-<?= (int)$type['type_id'] ?>" role="tabpanel">
                    <div class="types-config-card card">
                        <div class="card-header">
                            <div class="cfg-type-title">
                                <span><?= e($type['title']) ?></span>
                                <code class="nav-code text-muted fw-normal"><?= e($typeName) ?></code>
                                <?php if ((int)$type['status'] === 0): ?>
                                    <span class="badge text-bg-secondary rounded-pill fw-normal">已禁用</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($type['description'])): ?>
                                <div class="text-muted small mt-1 mb-0"><?= e($type['description']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="cfg-section-label"><i class="fa fa-sliders-h me-1 text-primary"></i>基本显示设置</div>
                            <div class="row g-3">
                                <?php foreach ($inputTypes as $key => $meta): ?>
                                <?php $value = $cfg[$key] ?? $defaults[$key]; ?>
                                <div class="col-md-6 col-lg-4">
                                    <label class="form-label d-flex justify-content-between">
                                        <span><?= $meta['label'] ?></span>
                                        <span class="text-muted fw-normal" style="font-size:.75rem;">默认 <?= (int)$defaults[$key] ?></span>
                                    </label>
                                    <input type="number" min="1" step="1"
                                           name="config[<?= e($typeName)?>][<?= $key?>]"
                                           value="<?= (int)$value?>" class="form-control">
                                    <div class="form-text" style="font-size:.74rem;"><?= $meta['hint']?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <hr class="my-4" style="border-color: var(--bs-border-color);">

                            <div class="cfg-section-label"><i class="fa fa-table-columns me-1 text-primary"></i>列表默认展示字段</div>
                            <p class="text-secondary small mb-3">
                                勾选后，后台内容列表中该模型将默认加载并展示这些自定义字段列。
                            </p>
                            <?php if (empty($typeFields)): ?>
                            <div class="alert alert-light border rounded-3 small mb-0 text-muted">
                                <i class="fa fa-info-circle me-1"></i>该模型暂无自定义字段，请先在「编辑模型」中添加字段后再配置列表展示。
                            </div>
                            <?php else: ?>
                            <div class="row g-2">
                                <?php foreach ($typeFields as $f): ?>
                                <?php
                                    $fName = (string)$f['field_name'];
                                    $checked = in_array($fName, $listColumns, true) ? 'checked' : '';
                                ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="types-cfg-check">
                                        <input class="form-check-input" type="checkbox"
                                               name="config[<?= e($typeName)?>][list_columns][]"
                                               value="<?= e($fName)?>" id="lc-<?= e($typeName)?>-<?= e($fName)?>" <?= $checked ?>>
                                        <label class="form-check-label" for="lc-<?= e($typeName)?>-<?= e($fName)?>">
                                            <span><?= e($f['field_label'] ?? $fName) ?></span>
                                            <code class="d-block small text-muted text-truncate"><?= e($fName) ?></code>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="types-config-card card types-config-save-bar">
                <div class="card-footer types-config-footer d-flex align-items-center gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4">
                        <i class="fa fa-save me-1"></i>保存全部配置
                    </button>
                    <a href="<?= Url::action('Node/types')?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">取消</a>
                    <span class="text-muted small ms-2">一次提交全部模型的显示配置</span>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
    $(document).off('submit.typesConfigForm').on('submit.typesConfigForm', '#configForm', function(e){
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('button[type="submit"]').prop('disabled', true);
        $.post($form.attr('action'), $form.serialize(), function(res){
            if(res && res.code === 0){
                ZapToast.alert('保存成功', {bgColor: bgSuccess});
            }else{
                ZapToast.alert((res && res.msg) ? res.msg : '保存失败', {bgColor: bgDanger});
            }
        }, 'json').fail(function(){
            ZapToast.alert('网络错误，请稍后重试', {bgColor: bgDanger});
        }).always(function(){
            $btn.prop('disabled', false);
        });
    });
})();
</script>
