<?php

namespace zapcms\controllers;

use zapcms\controllers\AdminController;
use zapcms\auth\RBAC;
use zapcms\models\AdminLog;
use zapcms\services\AdminMenu;
use zap\DB;
use zap\facades\Url;
use zap\http\Request;
use zap\http\Response;
use zap\view\View;

/*
 * 栏目
 */
class AdminMenuController extends AdminController
{
    /** 后台菜单直接决定 RBAC 路由映射，写操作仅允许超管 */
    protected string $permKey = 'admin_menu_5';

    function index(){
        $data = [];
        $data['menu'] = AdminMenu::instance();
        $data['is_super_admin'] = app()->rbac->isSuperAdmin();
        $data['page_title'] = '系统菜单设置';
        $data['page_subtitle'] = '维护后台左侧菜单结构、图标、链接与权限匹配规则';
        $data['breadcrumbs'] = [
            ['title' => '控制台', 'url' => Url::action('Index')],
            ['title' => '系统菜单设置'],
        ];
        View::render("admin_menu.index",$data);
    }

    public function save()
    {
        $this->requireSuperAdmin();
        $rows = Request::post('admin_menu', []);
        if (!is_array($rows) || $rows === []) {
            Response::json(['code' => 1, 'msg' => '没有需要保存的修改']);
            return;
        }

        $service = AdminMenu::instance();
        $updates = [];
        // 行内批量保存仅开放名称、图标、排序，链接与权限匹配规则统一走弹窗校验
        foreach ($rows as $id => $row) {
            $id = (int) $id;
            if ($id <= 0 || !is_array($row)) {
                continue;
            }
            $menu = $service->get($id);
            if (empty($menu)) {
                Response::json(['code' => 1, 'msg' => '菜单 #' . $id . ' 不存在或已被删除，请刷新后重试']);
                return;
            }
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '' || mb_strlen($title) > 60) {
                Response::json(['code' => 1, 'msg' => '菜单 #' . $id . ' 的名称不能为空且不能超过 60 字']);
                return;
            }
            $sortRaw = trim((string) ($row['sort_order'] ?? '0'));
            if (preg_match('/^-?\d{1,7}$/', $sortRaw) !== 1) {
                Response::json(['code' => 1, 'msg' => '菜单「' . $title . '」的排序值须为整数']);
                return;
            }
            $icon = trim((string) ($row['icon'] ?? ''));
            if (mb_strlen($icon) > 80) {
                Response::json(['code' => 1, 'msg' => '菜单「' . $title . '」的图标类名不能超过 80 字符']);
                return;
            }
            $updates[$id] = [
                'pid'        => (int) ($menu['pid'] ?? 0),
                'title'      => $title,
                'icon'       => $icon !== '' ? $icon : (string) ($menu['icon'] ?? 'fa fa-circle-notch'),
                'sort_order' => (int) $sortRaw,
            ];
        }

        if (empty($updates)) {
            Response::json(['code' => 1, 'msg' => '没有可保存的有效菜单项']);
            return;
        }

        DB::beginTransaction();
        try {
            foreach ($updates as $id => $data) {
                $service->update($data, $id);
            }
            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '批量保存后台菜单', '共更新 ' . count($updates) . ' 个菜单（名称/图标/排序）');
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Response::json(['code' => 1, 'msg' => '保存失败，请稍后重试']);
            return;
        }

        RBAC::invalidateMenuRules();
        Response::json(['code' => 0, 'msg' => '已保存 ' . count($updates) . ' 项菜单修改']);
    }

    public function saveAdminMenu(){
        if(Request::isPost()){
            $this->requireSuperAdmin();
            $rawData = Request::post('zap_data', []);
            $rawData = is_array($rawData) ? $rawData : [];
            $menuId = (int) Request::post('menu_id');
            $service = AdminMenu::instance();

            $existing = $menuId > 0 ? $service->get($menuId) : null;
            if ($menuId > 0 && empty($existing)) {
                Response::json(['code' => 1, 'msg' => '该菜单不存在或已被删除，请刷新页面后重试']);
                return;
            }

            // 显式白名单字段，避免外部提交 path/level 等结构字段
            $allowedFields = ['title', 'pid', 'icon', 'link_to', 'link_target', 'link_type', 'sort_order', 'active_rule', 'i18n_key'];
            $data = [];
            foreach ($allowedFields as $field) {
                if (array_key_exists($field, $rawData) && is_scalar($rawData[$field])) {
                    $data[$field] = (string) $rawData[$field];
                }
            }

            $data['title'] = trim((string) ($data['title'] ?? ''));
            if ($data['title'] === '' || mb_strlen($data['title']) > 60) {
                Response::json(['code' => 1, 'msg' => '菜单名称不能为空且不能超过 60 字']);
                return;
            }

            $data['link_type'] = (string) ($data['link_type'] ?? ($existing['link_type'] ?? 'action'));
            if (!in_array($data['link_type'], ['action', 'route', 'link'], true)) {
                $data['link_type'] = 'action';
            }
            $data['link_target'] = (string) ($data['link_target'] ?? ($existing['link_target'] ?? '_self'));
            if (!in_array($data['link_target'], ['_self', '_blank', '_top'], true)) {
                $data['link_target'] = '_self';
            }
            $sortRaw = trim((string) ($data['sort_order'] ?? '0'));
            if (preg_match('/^-?\d{1,7}$/', $sortRaw) !== 1) {
                Response::json(['code' => 1, 'msg' => '排序值须为整数']);
                return;
            }
            $data['sort_order'] = (int) $sortRaw;
            $data['icon'] = trim((string) ($data['icon'] ?? '')) ?: ($menuId ? (string) ($existing['icon'] ?? 'fa fa-circle-notch') : 'fa fa-circle-notch');
            if (mb_strlen($data['icon']) > 80) {
                Response::json(['code' => 1, 'msg' => '图标类名长度不能超过 80 字符']);
                return;
            }
            $data['link_to'] = trim((string) ($data['link_to'] ?? ''));
            $data['active_rule'] = trim((string) ($data['active_rule'] ?? ''));
            $data['i18n_key'] = trim((string) ($data['i18n_key'] ?? ''));
            if (mb_strlen($data['link_to']) > 255 || mb_strlen($data['active_rule']) > 255) {
                Response::json(['code' => 1, 'msg' => '链接地址或选中规则长度不能超过 255 字符']);
                return;
            }
            if ($data['active_rule'] !== '') {
                // 与 RBAC::guard() / Url::active() 完全一致的包装（# 分隔、首尾 ^$、忽略大小写）
                if (@preg_match('#^' . $data['active_rule'] . '$#i', 'catalog') === false) {
                    Response::json(['code' => 1, 'msg' => '选中规则正则语法有误：请检查括号是否闭合、量词写法是否正确，且不要包含未转义的 # 分隔符']);
                    return;
                }
            }
            if (preg_match('/^[A-Za-z0-9_]{0,64}$/', $data['i18n_key']) !== 1) {
                Response::json(['code' => 1, 'msg' => '翻译 Key 仅支持字母、数字与下划线，长度不超过 64 位']);
                return;
            }

            // 显示位置：勾选值限制在 1/2/3；表单带提交标记时按勾选结果保存（全不勾为空串）；未提交的局部调用保留原值
            $posSubmitted = !empty($rawData['show_position_submitted']) || isset($rawData['show_position']);
            if ($posSubmitted) {
                $posInput = isset($rawData['show_position']) && is_array($rawData['show_position']) ? $rawData['show_position'] : [];
                $pos = array_values(array_unique(array_filter(array_map('strval', $posInput), static fn($v) => in_array($v, ['1', '2', '3'], true))));
                $data['show_position'] = implode(',', $pos);
            } else {
                $data['show_position'] = $menuId ? (string) ($existing['show_position'] ?? '1,2') : '1,2';
            }

            // 校验：上级菜单合法性
            $pid = (int) ($data['pid'] ?? 0);
            if ($pid > 0) {
                if ($menuId && $pid === $menuId) {
                    Response::json(['code' => 1, 'msg' => '上级菜单不能选择自身']);
                    return;
                }
                $parent = $service->get($pid);
                if (empty($parent)) {
                    Response::json(['code' => 1, 'msg' => '所选上级菜单不存在']);
                    return;
                }
                if ($menuId && $existing && \zap\util\Str::startsWith($parent['path'], (string) $existing['path'])) {
                    Response::json(['code' => 1, 'msg' => '上级菜单不能是自身的子菜单']);
                    return;
                }
            }

            try {
                if ($menuId) {
                    $service->update($data, $menuId);
                } else {
                    // add() 只接收 $data，父级 id 由 $data['pid'] 提供
                    $service->add($data);
                }
            } catch (\Throwable $e) {
                Response::json(['code' => 1, 'msg' => '保存失败，请稍后重试']);
                return;
            }

            AdminLog::info(
                AdminLog::CATEGORY_SYSTEM,
                $menuId ? '编辑后台菜单' : '新增后台菜单',
                '菜单：' . $data['title'] . ($menuId ? ' #' . $menuId : '')
            );

            // 菜单变动 → 失效 active_rule 映射缓存（guard 路由鉴权依赖）
            RBAC::invalidateMenuRules();
            Response::json(['code' => 0, 'msg' => '保存成功']);
        }
    }

    public function remove()
    {
        $this->requireSuperAdmin();
        $rows = Request::post('admin_menu', []);
        $ids = [];
        foreach ((is_array($rows) ? $rows : []) as $k => $row) {
            $id = (int) (is_array($row) ? ($row['id'] ?? 0) : $k);
            if ($id <= 0) {
                $id = (int) $k;
            }
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if (empty($ids)) {
            Response::json(['code' => 1, 'msg' => '请选择需要删除的菜单']);
            return;
        }

        $service = AdminMenu::instance();
        $removed = 0;
        DB::beginTransaction();
        try {
            foreach ($ids as $id) {
                if ($service->remove($id) !== false) {
                    $removed++;
                }
            }
            AdminLog::info(AdminLog::CATEGORY_SYSTEM, '删除后台菜单', '共删除 ' . $removed . ' 个顶级/选中菜单节点（含其子菜单）');
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Response::json(['code' => 1, 'msg' => '删除失败，请稍后重试']);
            return;
        }

        // 菜单变动 → 失效 active_rule 映射缓存（guard 路由鉴权依赖）
        RBAC::invalidateMenuRules();
        Response::json(['code' => 0, 'msg' => '系统菜单删除成功']);
    }

    public function form()
    {
        $this->requireSuperAdmin();

        $data['pid'] = intval(Request::get('pid',0));
        $data['id'] = intval(Request::get('id',0));
        if($data['pid']){
            $data['parent'] = AdminMenu::instance()->get($data['pid']);
        }
        if($data['id']){
            $data['menu'] = AdminMenu::instance()->get($data['id']);
        }

        $data['menu'] = $data['menu'] ?? [];
        View::render('admin_menu.form',$data);
    }

}