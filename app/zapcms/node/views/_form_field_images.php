<?php
/** 主图与附加图库 partial：依赖 $node、$galleryArr、$imagePlaceholder、$mainImageThumb；可选 $mainImageLabel、$galleryEnabled、$mainImageHint */
$mainImageLabel = $mainImageLabel ?? '主图';
$galleryEnabled = $galleryEnabled ?? true;
$mainImageHint = $mainImageHint ?? '用于列表封面与详情页展示';
?>
<div class="mb-2">
    <label class="form-label"><?= e($mainImageLabel) ?></label>
    <div class="zap-main-thumb-wrap">
        <img src="<?= e($mainImageThumb) ?>" class="zap-main-thumb img-thumbnail" id="node-image-thumb"
             data-empty-src="<?= e($imagePlaceholder) ?>" alt="主图缩略图">
        <div class="zap-main-thumb-actions">
            <button type="button" class="btn btn-outline-primary btn-sm"
                    data-zap-toggle="image" data-zap-target="#node-image|#node-image-thumb">
                <i class="fa fa-image me-1"></i>选择图片
            </button>
            <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none py-0 align-self-start"
                    onclick="removeImage()">移除</button>
        </div>
    </div>
    <input type="hidden" name="node[image]" id="node-image" value="<?= e($mainImageVal ?? (string)$node['image']) ?>">
    <div class="form-text" style="font-size:.72rem;"><?= e($mainImageHint) ?></div>
</div>
<?php if ($galleryEnabled): ?>
    <hr class="my-2">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <label class="form-label mb-0">附加图片</label>
        <button type="button" class="btn btn-outline-primary btn-sm py-0" onclick="addGalleryRow()">
            <i class="fa fa-plus me-1"></i>添加
        </button>
    </div>
    <div id="gallery-list" class="gallery-list">
        <?php foreach ($galleryArr as $gIdx => $gimg): ?>
            <?php $gThumb = \zapcms\helpers\ThumbHelper::thumb($gimg, 64, 64); ?>
            <div class="gallery-item">
                <span class="gallery-handle" title="拖拽排序" draggable="true"><i class="fa fa-grip-vertical"></i></span>
                <img src="<?= e($gThumb) ?>" class="gallery-thumb img-thumbnail" id="gallery-thumb-<?= $gIdx ?>"
                     data-empty-src="<?= e($imagePlaceholder) ?>" alt="">
                <div class="gallery-meta">
                    <div class="gallery-path" title="<?= e($gimg) ?>"><?= $gimg !== '' ? e(basename(parse_url($gimg, PHP_URL_PATH) ?: $gimg)) : '待选择图片' ?></div>
                    <div class="d-flex align-items-center justify-content-between mt-1">
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2"
                                style="font-size:.72rem;" data-zap-toggle="image"
                                data-zap-target="#gallery-input-<?= $gIdx ?>|#gallery-thumb-<?= $gIdx ?>">
                            <i class="fa fa-folder-open me-1"></i>选择
                        </button>
                        <button type="button" class="btn btn-link btn-sm text-danger p-0" title="移除该图片"
                                aria-label="移除图片" onclick="removeGalleryRow(this)">
                            <i class="fa fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
                <input type="hidden" class="gallery-input" id="gallery-input-<?= $gIdx ?>"
                       name="meta[gallery][]" value="<?= e($gimg) ?>">
            </div>
        <?php endforeach; ?>
    </div>
    <div class="form-text mt-1" style="font-size:.72rem;">可添加多张展示图片，拖拽手柄调整顺序</div>
<?php endif; ?>
