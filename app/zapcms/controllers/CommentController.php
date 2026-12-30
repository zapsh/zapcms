<?php
/*
 * Copyright (c) 2023.  ZAP.CN  - ZAP CMS - All Rights Reserved
 * @author Allen
 * @email zapcms@zap.cn
 */

namespace zapcms\controllers;

use zap\DB;
use zap\facades\Url;
use zap\helpers\Pagination;
use zap\http\Request;
use zap\http\Response;
use zapcms\models\AdminLog;
use zapcms\models\Comment;

/**
 * 后台评论管理（多态关联）
 *
 * comments 表通过 (object_type, object_id) 关联任意模块：
 *   - node 内容模块：  object_type = 'node'
 *   - 其他模块：       object_type = 模块标识（product/video/...）
 */
class CommentController extends AdminController
{
    protected string $permKey = 'admin_menu_17';

    /**
     * 评论列表
     */
    public function index()
    {
        $this->requirePerm('view');
        $keyword    = trim((string)Request::get('keyword', ''));
        $status     = (string)Request::get('status', '');
        $objectType = (string)Request::get('object_type', '');
        $objectTypes = Comment::getObjectTypes();
        // 合并库中实际出现但未注册的 object_type，保证历史/插件评论也能按模块筛选
        $typeRows = DB::query("SELECT DISTINCT object_type FROM {comments}")->fetchAll(FETCH_ASSOC);
        foreach ($typeRows as $typeRow) {
            $t = (string)($typeRow['object_type'] ?? '');
            if ($t !== '' && !isset($objectTypes[$t])) {
                $objectTypes[$t] = $t;
            }
        }
        if (!in_array($status, ['', '0', '1', '2'], true)) {
            $status = '';
        }
        if ($objectType !== '' && !isset($objectTypes[$objectType])) {
            $objectType = '';
        }
        $perPage    = (int)Request::get('per_page', 20);
        if (!in_array($perPage, [20, 50, 100], true)) {
            $perPage = 20;
        }
        $page       = max(1, (int)Request::get('page', 1));

        $query = DB::table('comments');

        // 关键词：评论内容 / 作者 / 邮箱 / 标题
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('content', 'LIKE', "%{$keyword}%")
                    ->orWhere('author', 'LIKE', "%{$keyword}%")
                    ->orWhere('author_email', 'LIKE', "%{$keyword}%")
                    ->orWhere('title', 'LIKE', "%{$keyword}%");
            });
        }
        // 状态筛选（$status 已限定为 '' / '0' / '1' / '2'，直接转整型过滤）
        if ($status !== '') {
            $query->where('approved', (int)$status);
        }
        // 关联模块筛选
        if ($objectType !== '') {
            $query->where('object_type', $objectType);
        }

        $total = (int)$query->count();
        $pages = max(1, (int)ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }
        $query->orderBy('comment_id', 'DESC');
        $comments = $query->limit($perPage)->offset(($page - 1) * $perPage)->fetchAll(FETCH_ASSOC);

        // 统计（单条聚合查询一次取回，减少多次 COUNT 往返）
        $statRows = DB::query(
            "SELECT COUNT(*) AS total_all,
                SUM(CASE WHEN approved = 0 THEN 1 ELSE 0 END) AS pending_cnt,
                SUM(CASE WHEN approved = 1 THEN 1 ELSE 0 END) AS approved_cnt,
                SUM(CASE WHEN approved = 2 THEN 1 ELSE 0 END) AS spam_cnt
             FROM {comments}"
        )->fetchAll(FETCH_ASSOC);
        $stats       = $statRows[0] ?? [];
        $totalAll    = (int)($stats['total_all'] ?? 0);
        $pendingCnt  = (int)($stats['pending_cnt'] ?? 0);
        $approvedCnt = (int)($stats['approved_cnt'] ?? 0);
        $spamCnt     = (int)($stats['spam_cnt'] ?? 0);

        // 批量补充分页信息
        $queryParams = Request::get();
        unset($queryParams['page']);
        $pageHelper = new Pagination($page, $perPage, $queryParams);
        $pageHelper->setTotal($total);
        // 显式指定分页基准 URL，保留筛选参数，强制 ?page=N 形式，避免 path 为空时生成 "/N" 错误链接
        $pageHelper->withPath(Url::action('Comment@index') . '?' . ($queryParams ? http_build_query($queryParams) . '&' : '') . 'page={page}');

        // 关联对象信息：node 模块一次性批量查询，避免逐条 N+1
        $nodeIds = [];
        $otherKeys = [];
        foreach ($comments as $comment) {
            $key = $comment['object_type'] . ':' . $comment['object_id'];
            if ($comment['object_type'] === 'node') {
                $nodeIds[(int)$comment['object_id']] = (int)$comment['object_id'];
            } elseif (!isset($otherKeys[$key])) {
                $otherKeys[$key] = [$comment['object_type'], (int)$comment['object_id']];
            }
        }
        $nodeMap = [];
        if (!empty($nodeIds)) {
            $nodeRows = DB::table('node')->whereIn('id', array_values($nodeIds))->fetchAll(FETCH_ASSOC);
            foreach ($nodeRows as $row) {
                $nodeMap[(int)$row['id']] = $row;
            }
        }
        $objectInfos = [];
        foreach ($comments as $comment) {
            $key = $comment['object_type'] . ':' . $comment['object_id'];
            if (isset($objectInfos[$key])) {
                continue;
            }
            if ($comment['object_type'] === 'node') {
                $row = $nodeMap[(int)$comment['object_id']] ?? null;
                if ($row) {
                    $typeName = (string)($row['node_type'] ?? '');
                    $cid      = (int)($row['parent_id'] ?? 0);
                    $objectInfos[$key] = [
                        'type_title' => \zapcms\services\NodeType::getTitle($typeName) ?: '内容',
                        'title'      => $row['title'] ?? "(#{$row['id']})",
                        'url'        => $row['slug'] ?? '',
                        'preview_url'=> function_exists('smart_node_url') ? smart_node_url($row) : '',
                        'edit_url'   => Url::action('Node@' . ($typeName !== '' ? $typeName : 'article') . '/edit/' . (int)$row['id'], $cid > 0 ? ['cid' => $cid] : []),
                        'node_type'  => $typeName,
                        'exists'     => true,
                    ];
                } else {
                    $objectInfos[$key] = [
                        'type_title' => '内容',
                        'title'      => "(已删除 #{$comment['object_id']})",
                        'url'        => '',
                        'preview_url'=> '',
                        'edit_url'   => '',
                        'exists'     => false,
                    ];
                }
            } else {
                $info = Comment::getObjectInfo($comment['object_type'], (int)$comment['object_id']);
                $info['type_title'] = $objectTypes[$comment['object_type']] ?? ($info['type_title'] ?? $comment['object_type']);
                $info['preview_url'] = '';
                $info['edit_url'] = '';
                $objectInfos[$key] = $info;
            }
        }

        // 回复所对应的父评论摘要（单条批量查询）
        $parentIds = [];
        foreach ($comments as $comment) {
            $pid = (int)($comment['parent'] ?? 0);
            if ($pid > 0) {
                $parentIds[$pid] = $pid;
            }
        }
        $parentMap = [];
        if (!empty($parentIds)) {
            $parentRows = DB::table('comments')->whereIn('comment_id', array_values($parentIds))->fetchAll(FETCH_ASSOC);
            foreach ($parentRows as $prow) {
                $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($prow['content'] ?? ''))));
                $parentMap[(int)$prow['comment_id']] = [
                    'author' => (string)($prow['author'] ?: '游客'),
                    'excerpt' => mb_substr($plain, 0, 80, 'UTF-8'),
                    'full' => mb_substr($plain, 0, 500, 'UTF-8'),
                ];
            }
        }

        $rbac  = app()->rbac;
        $super = $rbac->isSuperAdmin();
        view('comment.index', [
            'page_title'  => '评论管理',
            'page_subtitle' => '审核、编辑与管理访客评论，支持批量处理',
            'breadcrumbs' => [
                ['title' => '控制台', 'url' => Url::action('Index')],
                ['title' => '评论管理'],
            ],
            'can_edit'    => $super || $rbac->check($this->permKey, 'edit'),
            'can_delete'  => $super || $rbac->check($this->permKey, 'delete'),
            'comments'    => $comments,
            'objectInfos' => $objectInfos,
            'parentMap'   => $parentMap,
            'pageHelper'  => $pageHelper,
            'total'       => $total,
            'totalAll'    => $totalAll,
            'pendingCnt'  => $pendingCnt,
            'approvedCnt' => $approvedCnt,
            'spamCnt'     => $spamCnt,
            'page'        => $page,
            'pages'       => $pages,
            'perPage'     => $perPage,
            'keyword'     => $keyword,
            'status'      => $status,
            'objectType'  => $objectType,
            'objectTypes' => $objectTypes,
            'statusOptions' => Comment::getStatusOptions(),
        ]);
    }

    /**
     * 评论编辑表单（Modal 内嵌）
     */
    public function form()
    {
        $this->requirePerm('edit');
        $id      = (int)Request::get('id', 0);
        $comment = $id > 0 ? DB::table('comments')->where('comment_id', $id)->fetch(FETCH_ASSOC) : null;
        if (!$comment) {
            echo '<div class="p-4 text-center text-muted"><i class="fa fa-circle-info me-1"></i>评论不存在或已被删除</div>';
            return;
        }

        // 关联对象信息 + 父评论
        $comment['object_info'] = Comment::getObjectInfo($comment['object_type'], (int)$comment['object_id']);
        $comment['parent_title'] = '';
        if ((int)$comment['parent'] > 0) {
            $parent = DB::table('comments')
                ->where('comment_id', (int)$comment['parent'])
                ->fetch(FETCH_ASSOC);
            $comment['parent_title'] = $parent ? mb_substr(strip_tags($parent['content'] ?? ''), 0, 50) : '(已删除)';
        }

        view('comment.form', [
            'comment'   => $comment,
            'page_title' => '编辑评论',
        ]);
    }

    /**
     * 保存评论（编辑内容 / 状态）
     */
    public function save()
    {
        $this->requirePerm('edit');
        $id = (int)Request::post('comment_id', 0);
        if ($id <= 0) {
            Response::json(['code' => 1, 'msg' => '参数错误']);
        }

        $comment = DB::table('comments')->where('comment_id', $id)->fetch(FETCH_ASSOC);
        if (!$comment) {
            Response::json(['code' => 1, 'msg' => '评论不存在']);
        }

        $content = trim((string)Request::post('content', ''));
        $author  = trim((string)Request::post('author', ''));
        if ($author === '') {
            $author = '游客';
        }
        $approved = (int)Request::post('approved', Comment::APPROVED_PENDING);
        if ($content === '') {
            Response::json(['code' => 1, 'msg' => '评论内容不能为空']);
        }
        if (!in_array($approved, [Comment::APPROVED_PENDING, Comment::APPROVED_YES, Comment::APPROVED_SPAM], true)) {
            $approved = Comment::APPROVED_PENDING;
        }

        $oldApproved = (int)$comment['approved'];
        DB::table('comments')->where('comment_id', $id)->update([
            'content'  => $content,
            'author'   => $author,
            'approved' => $approved,
        ]);

        AdminLog::log('编辑评论', "修改了评论 #{$id}：{$author}");

        // 审核状态变化时同步关联内容的评论计数
        if ($oldApproved !== $approved) {
            $this->syncObjectCount($comment['object_type'], (int)$comment['object_id']);
        }

        Response::json(['code' => 0, 'msg' => '保存成功']);
    }

    /**
     * 回复评论表单（Modal 内嵌）
     */
    public function replyForm()
    {
        $this->requirePerm('edit');
        $id     = (int)Request::get('id', 0);
        $parent = $id > 0 ? DB::table('comments')->where('comment_id', $id)->fetch(FETCH_ASSOC) : null;
        if (!$parent) {
            echo '<div class="p-4 text-center text-muted"><i class="fa fa-circle-info me-1"></i>评论不存在或已被删除</div>';
            return;
        }

        $objectInfo = Comment::getObjectInfo($parent['object_type'], (int)$parent['object_id']);
        $user       = (array)\zapcms\services\Auth::user();
        $adminName  = trim((string)($user['full_name'] ?? '')) !== '' ? (string)$user['full_name'] : (string)($user['username'] ?? '管理员');

        view('comment.reply', [
            'parent'      => $parent,
            'objectInfo'  => $objectInfo,
            'adminName'   => $adminName,
            'adminEmail'  => (string)($user['email'] ?? ''),
            'page_title'  => '回复评论',
        ]);
    }

    /**
     * 提交回复（回复者身份为当前管理员，可选同时通过原评论审核）
     */
    public function reply()
    {
        $this->requirePerm('edit');
        $parentId = (int)Request::post('parent_id', 0);
        $content  = trim((string)Request::post('content', ''));
        if ($parentId <= 0) {
            Response::json(['code' => 1, 'msg' => '参数错误']);
        }
        $parent = DB::table('comments')->where('comment_id', $parentId)->fetch(FETCH_ASSOC);
        if (!$parent) {
            Response::json(['code' => 1, 'msg' => '原评论不存在或已被删除']);
        }
        if ($content === '') {
            Response::json(['code' => 1, 'msg' => '回复内容不能为空']);
        }
        if (mb_strlen($content, 'UTF-8') > 2000) {
            Response::json(['code' => 1, 'msg' => '回复内容不能超过 2000 字']);
        }

        $user       = (array)\zapcms\services\Auth::user();
        $uid        = (int)($user['id'] ?? 0);
        $adminName  = trim((string)($user['full_name'] ?? '')) !== '' ? (string)$user['full_name'] : (string)($user['username'] ?? '管理员');
        $adminEmail = (string)($user['email'] ?? '');
        $approveParent = (int)Request::post('approve_parent', 1) === 1;

        DB::table('comments')->insert([
            'object_type'  => (string)($parent['object_type'] ?: 'node'),
            'object_id'    => (int)$parent['object_id'],
            'title'        => (string)($parent['title'] ?? ''),
            'author'       => $adminName !== '' ? $adminName : '管理员',
            'author_email' => $adminEmail !== '' ? $adminEmail : null,
            'author_ip'    => (string)Request::ip(),
            'author_id'    => $uid,
            'content'      => $content,
            'approved'     => Comment::APPROVED_YES,
            'agent'        => 'admin',
            'parent'       => $parentId,
            'created_at'   => time(),
        ]);

        // 勾选「同时通过该评论审核」时，将原评论转为已通过
        if ($approveParent && (int)$parent['approved'] !== Comment::APPROVED_YES) {
            DB::table('comments')->where('comment_id', $parentId)->update(['approved' => Comment::APPROVED_YES]);
        }

        $this->syncObjectCount((string)$parent['object_type'], (int)$parent['object_id']);
        AdminLog::info(AdminLog::CATEGORY_CONTENT, '回复评论', "回复了评论 #{$parentId}（管理员 {$adminName}）");

        Response::json(['code' => 0, 'msg' => '回复成功']);
    }

    /**
     * 批量设置评论状态
     */
    public function setStatus()
    {
        $this->requirePerm('edit');
        $ids    = Request::post('ids', []);
        $status = (int)Request::post('status', -1);
        if (empty($ids) || !is_array($ids)) {
            Response::json(['code' => 1, 'msg' => '请选择评论']);
        }
        if (!in_array($status, [Comment::APPROVED_PENDING, Comment::APPROVED_YES, Comment::APPROVED_SPAM], true)) {
            Response::json(['code' => 1, 'msg' => '状态无效']);
        }

        $ids = array_values(array_filter(array_map('intval', $ids), static function ($v) { return $v > 0; }));
        if (empty($ids)) {
            Response::json(['code' => 1, 'msg' => '参数错误']);
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        // 记录受影响的对象，用于同步计数
        $rows = DB::query(
            "SELECT object_type, object_id FROM {comments} WHERE comment_id IN ({$placeholders})",
            $ids
        )->fetchAll(FETCH_ASSOC);

        DB::table('comments')->whereIn('comment_id', $ids)->update(['approved' => $status]);

        AdminLog::log('评论审核', "批量设置 " . count($ids) . " 条评论状态为 " . Comment::getStatusTitle($status));

        foreach ($rows as $row) {
            $this->syncObjectCount($row['object_type'], (int)$row['object_id']);
        }

        Response::json(['code' => 0, 'msg' => '操作成功']);
    }

    /**
     * 删除评论（支持批量）
     */
    public function remove()
    {
        $this->requirePerm('delete');
        $ids = Request::post('ids', []);
        if (empty($ids) || !is_array($ids)) {
            Response::json(['code' => 1, 'msg' => '请选择评论']);
        }

        $ids = array_values(array_filter(array_map('intval', $ids), static function ($v) { return $v > 0; }));
        if (empty($ids)) {
            Response::json(['code' => 1, 'msg' => '参数错误']);
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $rows = DB::query(
            "SELECT object_type, object_id FROM {comments} WHERE comment_id IN ({$placeholders})",
            $ids
        )->fetchAll(FETCH_ASSOC);

        DB::query("DELETE FROM {comments} WHERE comment_id IN ({$placeholders})", $ids);

        AdminLog::log('删除评论', '删除了 ' . count($ids) . ' 条评论');

        foreach ($rows as $row) {
            $this->syncObjectCount($row['object_type'], (int)$row['object_id']);
        }

        Response::json(['code' => 0, 'msg' => '删除成功']);
    }

    /**
     * 同步关联内容的评论计数（目前仅 node 模块有 comment_count 字段）
     */
    private function syncObjectCount(string $objectType, int $objectId): void
    {
        if ($objectType !== 'node' || $objectId <= 0) {
            return;
        }
        $count = Comment::countByObject('node', $objectId, Comment::APPROVED_YES);
        DB::table('node')->where('id', $objectId)->update(['comment_count' => $count]);
    }
}
