<?php

namespace App\Controllers\admin;

use App\Auth;
use App\Controllers\BaseController;
use App\Models\Ticket;

/**
 * 后台工单管理
 */
class TicketController extends BaseController
{
    public function listing(): void
    {
        Auth::requireAdmin();
        $page   = max(1, (int)input('page', 1));
        $status = (string)input('status', '');
        $keyword = (string)input('keyword');

        $data = Ticket::paginateAdmin($page, 20, $status, $keyword);

        $this->adminView('admin/ticket_list', [
            'rows'    => $data['rows'],
            'total'   => $data['total'],
            'page'    => $data['page'],
            'perPage' => $data['per_page'],
            'status'  => $status,
            'keyword' => $keyword,
            'counts'  => Ticket::statusCounts(),
            'title'   => '工单管理',
        ]);
    }

    public function show(): void
    {
        Auth::requireAdmin();
        $id     = (int)input('id');
        $ticket = Ticket::find($id);
        if (!$ticket) {
            flash_set('danger', '工单不存在');
            redirect(url('admin/ticket/list'));
        }

        $this->adminView('admin/ticket_show', [
            'ticket'  => $ticket,
            'replies' => Ticket::replies($id),
            'user'    => \App\Models\User::find((int)$ticket['user_id']),
            'title'   => '工单 #' . $id,
        ]);
    }

    public function reply(): void
    {
        Auth::requireAdmin();
        $this->requirePost();

        $id     = (int)input('id');
        $ticket = Ticket::find($id);
        if (!$ticket) {
            flash_set('danger', '工单不存在');
            redirect(url('admin/ticket/list'));
        }

        $content = trim((string)($_POST['content'] ?? ''));
        if (mb_strlen($content) < 1 || mb_strlen($content) > 5000) {
            flash_set('danger', '回复内容需为 1 ~ 5000 个字符');
            redirect(url('admin/ticket/show', ['id' => $id]));
        }

        Ticket::reply($ticket, Auth::adminId(), true, $content);
        log_write('ticket_reply', '管理员回复工单 #' . $id, ['ticket_id' => $id]);
        flash_set('success', '回复已发送，工单状态变为「已回复」');
        redirect(url('admin/ticket/show', ['id' => $id]));
    }

    public function close(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int)input('id');
        Ticket::setStatus($id, Ticket::STATUS_CLOSED);
        flash_set('success', '工单已关闭');
        redirect(url('admin/ticket/show', ['id' => $id]));
    }

    public function reopen(): void
    {
        Auth::requireAdmin();
        $this->requirePost();
        $id = (int)input('id');
        Ticket::setStatus($id, Ticket::STATUS_REPLIED);
        flash_set('success', '工单已重新打开');
        redirect(url('admin/ticket/show', ['id' => $id]));
    }
}
