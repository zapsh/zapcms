<?php

namespace zapcms\controllers;

use zapcms\controllers\AdminController;
use zapcms\models\AdminLog;
use zapcms\services\NodeType;
use zap\DB;
use zap\http\Response;
use zap\http\Router;
use zapcms\node\AbstractNodeType;
use zap\view\View;
use zapcms\services\BreadCrumb;

class NodeController extends AdminController
{

    public function _invoke(string $method, array $params = [])
    {
        View::paths(base_path("app/zapcms/node/views"));
        if($method == 'index'){$method = 'default';}
        if(in_array($method , ['types','typesForm','typesConfig','typesConfigSave','metaFields'])){
            $this->$method();
        }else{
            $action = array_shift($params) ?? 'index';
            $controller = Router::convertToName($method);
            $action = Router::convertToName($action);
            $typeName = strtolower($method);

            // 处理类调度优先级：显式配置（node_types.node_type）> 目录约定
            // （node\controllers\{Name}Controller）> AbstractNodeType 基类。
            // 显式配置的类已由 NodeType::getClass 校验存在且继承基类。
            $configured = NodeType::getClass($typeName);
            if ($configured !== AbstractNodeType::class) {
                $class = $configured;
            } else {
                $class = "\\zapcms\\node\\controllers\\{$controller}Controller";
                if(!class_exists($class)){
                    $class = AbstractNodeType::class;
                }
            }
            if(!method_exists($class,$action)){
//                trigger_error("{$class}::{$action} - Method does not exist!!",E_USER_ERROR);
                $respondData = ['controller'=>$controller,'method'=>$action];
                $respondData['code'] = -1;
                $respondData['error'] = "{$class}::{$action} - Method does not exist!!";
                IS_AJAX ? Response::json($respondData) : View::render('node.notfound',$respondData);
                return false;
            }
            $zapController = new $class();
            $zapController->controller = $controller;
            $zapController->action = $action;
//            $nodeTypeId =  NodeType::getID($controller);
//            is_null($nodeTypeId) or $zapController->setNodeType($nodeTypeId);
            $zapController->setTitle(NodeType::getTitle($typeName));
            $zapController->setNodeType($typeName);
            $zapController->setCatalogId(req()->get('cid',0));
            $zapController->__init();
            $zapController->$action(...$params);

//            call_user_func_array(array($zapController, $action), $params);
        }
    }

    private const TYPE_PERM_KEY = 'admin_menu_27';

    private function canTypePerm(string $extra): bool
    {
        $rbac = app()->rbac;
        return $rbac->isSuperAdmin() || $rbac->check(self::TYPE_PERM_KEY, $extra);
    }

    private function requireTypePerm(string $extra, string $title = ''): void
    {
        if ($this->canTypePerm($extra)) {
            return;
        }
        AdminLog::warning(
            AdminLog::CATEGORY_SECURITY,
            '越权操作被拦截',
            sprintf('用户尝试%s内容模型（缺少子权限 %s）', $title !== '' ? $title : '操作', $extra)
        );
        \zapcms\auth\RBAC::denyResponse();
    }

    function types(){
        $this->requireTypePerm('view', '查看');
        $search  = trim((string)req()->get('search', ''));
        $status  = (string)req()->get('status', '');
        if (!in_array($status, ['', '1', '0'], true)) {
            $status = '';
        }
        BreadCrumb::instance()->add('内容管理',url_action('Node'));
        BreadCrumb::instance()->add('内容模型');
        $query = DB::table('node_types')->whereNotIn('type_name', NodeType::VIRTUAL_TYPES);
        if ($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('type_name', 'LIKE', "%{$search}%")
                  ->orWhere('title', 'LIKE', "%{$search}%");
            });
        }
        if ($status !== '') {
            $query->where('status', (int)$status);
        }
        $query->orderBy('sort_order', 'ASC')->orderBy('type_id', 'DESC');

        $data = $query->fetchAll() ?: [];

        $fieldCount = [];
        $typeIds = array_column($data, 'type_id');
        if ($typeIds) {
            $fields = DB::table('node_type_field')->whereIn('node_type_id', $typeIds)->fetchAll() ?: [];
            foreach ($fields as $f) {
                $fieldCount[(int)$f['node_type_id']] = ($fieldCount[(int)$f['node_type_id']] ?? 0) + 1;
            }
        }

        $statusCounts = ['all' => 0, '1' => 0, '0' => 0];
        $allTypes = DB::table('node_types')->whereNotIn('type_name', NodeType::VIRTUAL_TYPES)->select('status')->fetchAll() ?: [];
        foreach ($allTypes as $t) {
            $sKey = ((int)($t['status'] ?? 0)) === 1 ? '1' : '0';
            $statusCounts[$sKey]++;
            $statusCounts['all']++;
        }

        $nodeCounts = [];
        foreach ($data as $row) {
            $tName = (string)($row['type_name'] ?? '');
            if ($tName !== '') {
                $nodeCounts[(int)$row['type_id']] = DB::table('node')->where('node_type', $tName)->count();
            }
        }

        View::render("node.types", [
            'data'        => $data,
            'fieldCount'  => $fieldCount,
            'nodeCounts'  => $nodeCounts,
            'statusCounts'=> $statusCounts,
            'can_add'     => $this->canTypePerm('add'),
            'can_edit'    => $this->canTypePerm('edit'),
            'can_delete'  => $this->canTypePerm('delete'),
            'search'      => $search,
            'status'      => $status,
            'title'       => '内容模型管理',
            'page_title'  => '内容模型',
            'page_subtitle' => '定义内容类型、自定义字段与各模型的列表显示参数',
            'breadcrumbs' => BreadCrumb::instance()->toArray(),
        ]);
    }

    function typesForm(){
        $id  = (int)req()->get('id', 0);
        $this->requireTypePerm($id > 0 ? 'edit' : 'add', $id > 0 ? '编辑' : '添加');
        $row = [];
        $fields = [];
        $groups = [];
        if ($id > 0) {
            $row = DB::table('node_types')->where('type_id', (int)$id)->first();
            if (!$row) {
                throw new \RuntimeException('模型不存在');
            }
            $fields = DB::table('node_type_field')->where('node_type_id', (int)$id)
                ->orderBy('sort_order', 'ASC')->orderBy('field_id', 'ASC')->fetchAll();
            $groups = NodeType::getFieldGroups((string)$row['type_name']);
        }
        BreadCrumb::instance()->add('内容管理', url_action('Node'));
        BreadCrumb::instance()->add('内容模型', url_action('Node@types'));
        BreadCrumb::instance()->add($id > 0 ? '编辑模型' : '添加模型');
        View::render("node.types_form", [
            'row'         => $row,
            'fields'      => $fields,
            'groups'      => $groups,
            'id'          => (int)$id,
            'page_title'  => $id > 0 ? '编辑模型' : '添加模型',
            'breadcrumbs' => BreadCrumb::instance()->toArray(),
        ]);
    }

    /** 与框架内部/路由语义冲突的模型标识 */
    private const RESERVED_TYPE_NAMES = ['category', 'tag', 'node', 'link-url', 'default', 'system', 'admin', 'api', 'index'];

    /**
     * 通用发布表单：按内容模型渲染自定义字段 HTML（AJAX）
     *
     * GET: type 内容模型标识（须为已存在且非虚拟的模型）
     */
    function metaFields()
    {
        $type = trim((string) req()->get('type', ''));
        if ($type === '' || NodeType::isVirtual($type) || !NodeType::getID($type)) {
            Response::json(['code' => 1, 'msg' => '无效的内容模型']);
            return;
        }

        $node    = new \zapcms\models\Node();
        $groups  = NodeType::getFieldsGrouped($type);

        ob_start();
        try {
            foreach ($groups as $gname => $fields) {
                if ($gname !== '') {
                    echo '<hr><h6 class="text-muted small mb-2"><i class="fa fa-tags me-1"></i>'
                        . htmlspecialchars($gname, ENT_QUOTES, 'UTF-8') . '</h6>';
                }
                $node_fields = $fields;
                $meta_section_title = '自定义字段';
                $meta_show_header = ($gname === '');
                include base_path('app/zapcms/node/views/_meta_fields.php');
                unset($node_fields, $meta_section_title, $meta_show_header);
            }
        } finally {
            $html = ob_get_clean();
        }

        Response::json(['code' => 0, 'html' => $html]);
    }

    function typesSave(){
        $id   = (int)req()->post('type_id', 0);
        $this->requireTypePerm($id > 0 ? 'edit' : 'add', $id > 0 ? '编辑' : '添加');

        // 处理类归一化：去首尾空白、折叠多余反斜杠、去前导反斜杠；空串 = 使用基类
        $handler = trim((string)req()->post('node_type', ''));
        $handler = str_replace('\\\\', '\\', $handler);
        $handler = ltrim($handler, '\\');
        // 白名单校验：非空时必须存在且继承 AbstractNodeType，杜绝无效类名入库
        if ($handler !== ''
            && (!class_exists($handler) || !is_subclass_of($handler, AbstractNodeType::class))) {
            Response::json(['code' => 1, 'msg' => '处理类无效：类不存在或未继承 AbstractNodeType']);
            return;
        }

        $data = [
            'type_name'   => trim((string)req()->post('type_name', '')),
            'title'       => trim((string)req()->post('title', '')),
            'description' => trim((string)req()->post('description', '')),
            'node_type'   => $handler,
            'version'     => trim((string)req()->post('version', '0.0.0')),
            'sort_order'  => (int)req()->post('sort_order', 0),
            'status'      => (int)req()->post('status', 1) === 0 ? 0 : 1,
        ];

        // 编辑时 type_name 只读：忽略前端提交，沿用数据库原值，避免产生孤儿配置
        $original = $id > 0 ? DB::table('node_types')->where('type_id', $id)->first() : null;
        if ($id > 0 && !$original) {
            Response::json(['code' => 1, 'msg' => '内容模型不存在']);
            return;
        }
        if ($original) {
            $data['type_name'] = (string)$original['type_name'];
        }

        if (empty($data['type_name']) || empty($data['title'])) {
            Response::json(['code' => 1, 'msg' => '类型标识和标题不能为空']);
            return;
        }
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $data['type_name'])) {
            Response::json(['code' => 1, 'msg' => '类型标识只能由小写字母开头，含小写字母/数字/下划线']);
            return;
        }
        if (in_array($data['type_name'], self::RESERVED_TYPE_NAMES, true)) {
            Response::json(['code' => 1, 'msg' => '该类型标识为系统保留字']);
            return;
        }

        $existQuery = DB::table('node_types')->where('type_name', $data['type_name']);
        if ($id > 0) {
            $existQuery->where('type_id', '!=', $id);
        }
        if ($existQuery->exists()) {
            Response::json(['code' => 1, 'msg' => '类型标识已存在']);
            return;
        }

        $now    = time();
        $groups = req()->post('field_group', []);

        // 多步写（模型 → 全量替换字段 → 分组 → 日志）放在事务里，避免中途失败留下半配置
        DB::beginTransaction();
        try {
            if ($id > 0) {
                $data['updated_at'] = $now;
                DB::table('node_types')->where('type_id', $id)->update($data);
                $typeId = $id;
            } else {
                $data['created_at'] = $now;
                $data['updated_at'] = $now;
                $typeId = (int)DB::table('node_types')->insert($data);
            }

            $this->saveTypeFields($typeId);
            NodeType::saveFieldGroups($data['type_name'], is_array($groups) ? $groups : []);

            AdminLog::info(
                AdminLog::CATEGORY_CONTENT,
                $id > 0 ? '编辑内容模型' : '新增内容模型',
                '模型：' . $data['title'] . '（' . $data['type_name'] . '）'
            );
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Response::json(['code' => 1, 'msg' => '保存失败：' . $e->getMessage()]);
            return;
        }

        NodeType::flush();
        Response::json(['code' => 0, 'msg' => '保存成功']);
    }

    /**
     * 字段类型白名单
     */
    private const FIELD_TYPES = [
        'text', 'textarea', 'number', 'date', 'datetime',
        'select', 'radio', 'checkbox', 'switch', 'image', 'file',
    ];

    /**
     * 保存模型自定义字段（全量替换 node_type_field）
     */
    private function saveTypeFields(int $typeId): void
    {
        DB::table('node_type_field')->where('node_type_id', $typeId)->delete();

        $fields = req()->post('field', []);
        if (!is_array($fields)) {
            return;
        }

        $sort = 0;
        $seen = [];
        foreach ($fields as $field) {
            $name = trim((string)($field['field_name'] ?? ''));
            if ($name === '' || !preg_match('/^[a-z][a-z0-9_]*$/', $name)) {
                continue;
            }
            // 服务端去重：前端 JS 校验可被绕过，重复字段名会让 node_meta 键互相覆盖
            if (isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;
            $type = trim((string)($field['type'] ?? 'text'));
            if (!in_array($type, self::FIELD_TYPES, true)) {
                $type = 'text';
            }
            $sortOrder = isset($field['sort_order']) && $field['sort_order'] !== ''
                ? (int)$field['sort_order']
                : $sort;
            DB::table('node_type_field')->insert([
                'node_type_id' => $typeId,
                'field_name'   => $name,
                'field_label'  => trim((string)($field['field_label'] ?? $name)),
                'field_value'  => (string)($field['field_value'] ?? ''),
                'sort_order'   => $sortOrder,
                'type'         => $type,
                'placeholder'  => (string)($field['placeholder'] ?? ''),
                'required'     => !empty($field['required']) ? 1 : 0,
                'help'         => (string)($field['help'] ?? ''),
                'group_name'   => trim((string)($field['group_name'] ?? '')),
            ]);
            $sort = max($sort, $sortOrder + 1);
        }
    }

    /**
     * 内容模型显示配置页（动态列出所有 node_types，含禁用模型）
     */
    function typesConfig(){
        $this->requireTypePerm('edit', '配置');
        BreadCrumb::instance()->add('内容管理',url_action('Node'));
        BreadCrumb::instance()->add('内容模型',url_action('Node@types'));
        BreadCrumb::instance()->add('显示配置');

        $types = DB::table('node_types')->whereNotIn('type_name', NodeType::VIRTUAL_TYPES)
            ->orderBy('sort_order', 'ASC')->orderBy('type_id', 'DESC')->fetchAll();
        $configs = [];
        $fields  = [];
        foreach ($types as $type) {
            $typeName = (string)$type['type_name'];
            $configs[$typeName] = NodeType::getConfig($typeName);
            $fields[$typeName]  = NodeType::getFields($typeName);
        }

        View::render("node.types_config", [
            'types'       => $types,
            'configs'     => $configs,
            'fields'      => $fields,
            'title'       => '内容模型显示配置',
            'page_title'  => '显示配置',
            'page_subtitle' => '配置列表分页数量、图片尺寸与列表默认展示字段（按内容模型区分）',
            'breadcrumbs' => BreadCrumb::instance()->toArray(),
        ]);
    }

    /**
     * 保存内容模型显示配置
     */
    function typesConfigSave(){
        $this->requireTypePerm('edit', '配置');
        $configs = req()->post('config', []);
        if (!is_array($configs)) {
            Response::json(['code' => 1, 'msg' => '参数错误']);
            return;
        }
        DB::beginTransaction();
        try {
            foreach ($configs as $typeName => $cfg) {
                $typeName = trim((string)$typeName);
                if ($typeName === '' || !is_array($cfg)) {
                    continue;
                }
                $clean = [];
                foreach (['list_per_page','list_image_width','list_image_height','detail_image_width','detail_image_height'] as $k) {
                    if (isset($cfg[$k]) && $cfg[$k] !== '' && $cfg[$k] !== null) {
                        $clean[$k] = max(1, (int)$cfg[$k]);
                    }
                }
                // 列表默认展示的自定义字段（node_meta 键），仅保留该模型真实存在的字段名
                $validNames = NodeType::getFieldNames($typeName);
                $columns = isset($cfg['list_columns']) && is_array($cfg['list_columns']) ? $cfg['list_columns'] : [];
                $clean['list_columns'] = array_values(array_intersect(
                    array_map('trim', array_map('strval', $columns)),
                    $validNames
                ));
                if ($clean) {
                    NodeType::saveConfig($typeName, $clean);
                }
            }
            AdminLog::info(AdminLog::CATEGORY_CONTENT, '保存内容模型显示配置', '共 ' . count($configs) . ' 个模型');
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            NodeType::flush();
            Response::json(['code' => 1, 'msg' => '保存失败：' . $e->getMessage()]);
            return;
        }
        NodeType::flush();
        Response::json(['code' => 0, 'msg' => '保存成功']);
    }

    /**
     * 快速切换模型启用状态
     */
    function typesStatus(){
        $this->requireTypePerm('edit', '切换状态');
        $id     = (int)req()->post('id', 0);
        $status = (int)req()->post('status', 0);
        if ($id <= 0) {
            Response::json(['code' => 1, 'msg' => '参数错误']);
            return;
        }
        DB::table('node_types')->where('type_id', $id)->update([
            'status'     => $status ? 1 : 0,
            'updated_at' => time(),
        ]);
        NodeType::flush();
        AdminLog::info(
            AdminLog::CATEGORY_CONTENT,
            $status ? '启用内容模型' : '禁用内容模型',
            '模型 #' . $id
        );
        Response::json(['code' => 0, 'msg' => $status ? '已启用' : '已禁用']);
    }

    function typesDelete(){
        $this->requireTypePerm('delete', '删除');
        $id = (int)req()->post('id', 0);
        if ($id <= 0) {
            Response::json(['code' => 1, 'msg' => '参数错误']);
            return;
        }
        $row = DB::table('node_types')->where('type_id', $id)->first();
        if (!$row) {
            Response::json(['code' => 1, 'msg' => '内容模型不存在']);
            return;
        }

        // 已被内容/栏目引用的模型不允许删除，避免留下孤儿数据与失效的字段配置
        $typeName = (string)$row['type_name'];
        $used = \zapcms\models\Node::where('node_type', $typeName)->count()
            + \zapcms\models\Node::where('mime_type', $typeName)->count();
        if ($used > 0) {
            Response::json(['code' => 1, 'msg' => "模型「{$typeName}」下还有 {$used} 条内容/栏目，请先迁移或删除"]);
            return;
        }

        DB::beginTransaction();
        try {
            DB::table('node_type_field')->where('node_type_id', $id)->delete();
            NodeType::removeFieldGroups($typeName);
            NodeType::removeConfig($typeName);
            DB::table('node_types')->where('type_id', $id)->delete();
            AdminLog::info(AdminLog::CATEGORY_CONTENT, '删除内容模型', '模型：' . $typeName);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Response::json(['code' => 1, 'msg' => '删除失败：' . $e->getMessage()]);
            return;
        }
        NodeType::flush();
        Response::json(['code' => 0, 'msg' => '删除成功']);
    }

}