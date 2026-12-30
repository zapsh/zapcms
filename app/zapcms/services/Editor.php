<?php
/*
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS
 */

namespace zapcms\services;

use zap\traits\SingletonTrait;

class Editor
{
    use SingletonTrait;

    protected $options = [
        'height'=>400,
        'lang'=>'zh-CN',
        'upload_url'=>'ZAP_UPLOAD_URL',
        'image_upload'=>'function(files){}',
        'on_change'=>'function(){}',
    ];

    protected function init()
    {
        \zapcms\support\Asset::library('summernote');
        register_scripts(base_url('/assets/plugins/zapuploader.js'));
    }

    public function setOptions($options = []){
        $this->options = array_merge($this->options,$options);
        $this->register();
        return $this;
    }
    
    public function create(string $name,$options = []){
        $this->setOptions($options);
        register_scripts(<<<EOF
$('{$name}').not('.zap-editor-ready').each(function(){
    var \$el = $(this);
    \$el.addClass('zap-editor-ready');
    \$el.summernote({
    tooltip: false,
    imageAttributes: {
        icon: '<i class="note-icon-pencil"/>',
        figureClass: 'figureClass',
        figcaptionClass: 'captionClass',
        captionText: '',
        manageAspectRatio: true
    },
    popover: {
        image: [
            ['imagesize', ['imageSize100', 'imageSize50', 'imageSize25']],
            ['float', ['floatLeft', 'floatRight', 'floatNone']],
            ['remove', ['removeMedia']],
            ['custom', ['imageAttributes']],
        ],
    },
    height: {$this->options['height']},
    lang:'{$this->options['lang']}',
    toolbar: [
    ['font', ['bold', 'italic', 'underline', 'clear']],
    ['color', ['color']],
    ['para', ['ul', 'ol', 'paragraph']],
    ['insert', ['link', 'table', 'hr']],
    ['media', ['snfinder']],
    ['view', ['fullscreen', 'codeview']]
  ],
    callbacks:{
        onImageUpload: {$this->options['image_upload']},
        onChange: {$this->options['on_change']}
    }
    });
});
EOF,ASSETS_BODY_TEXT
);
    }

    protected function register(){
        register_scripts(<<<EOF
function zapSendFiles(files) {
    var \$this = $(this);
    for (const i in files) {
         zapUploadFile(files[i],function(url){
            \$this.summernote("insertImage", url);    
        });   
    }
    
}
function zapSendFile(files) {
    var \$editorEl = $(this);
    if (!files || !files.length) { return; }
    for (var i = 0; i < files.length; i++) {
        (function(fileItem){
            zapUploadFile(fileItem, function(url){
                \$editorEl.summernote("insertImage", url);
            });
        })(files[i]);
    }
}
function zapUploadFile(file,callback) {
  var uploadData = new FormData();
  uploadData.append("file", file);
  $.ajax({
      data: uploadData,
      type: "POST",
      url: "{$this->options['upload_url']}",
      cache: false,
      contentType: false,
      processData: false,
      dataType:'json',
      success: function(res) {
        if(res && res.code == 0){
            callback(res.url);
        }else{
            ZapToast.error((res && res.msg) ? res.msg : '图片上传失败');
        }
      },
      error: function(xhr) {
        ZapToast.error('图片上传失败：' + xhr.status);
      }
  });
}
EOF,ASSETS_BODY_TEXT
        );
    }




}