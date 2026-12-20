<?php

namespace App\Controllers;

use App\Auth;
use App\Models\Setting;
use App\Models\Ticket;

/**
 * 前台工单
 */
class TicketController extends BaseController
{
    public function index(): void
    {
        Auth::requireUser();
        $page = max(1, (int)input('page', 1));
        $data = Ticket::paginateForUser(Auth::userId(), $page, 15);

        $this->view('user/tickets', [
            'title'      => '我的工单 - ' . Setting::get('site_name'),
            'tickets'    => $data['rows'],
            'ticketTotal' => $data['total'],
            'page'       => $data['page'],
            'perPage'    => $data['per_page'],
            'categories' => Ticket::categories(),
        ]);
    }

    public function create(): void
    {
        Auth::requireUser();

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->requirePost();
            $subject  = trim((string)input('subject'));
            $category = (string)input('category', 'other');
            $content  = trim((string)($_POST['content'] ?? ''));

            $error = '';
            if (mb_strlen($subject) < 3 || mb_strlen($subject) > 120) {
                $error = '标题长度需为 3 ~ 120 个字符';
            } elseif (!isset(Ticket::categories()[$category])) {
                $error = '请选择有效的问题分类';
            } elseif (mb_strlen($content) < 5 || mb_strlen($content) > 5000) {
                $error = '问题描述需为 5 ~ 5000 个字符';
            }
            if ($error !== '') {
                flash_set('danger', $error);
                redirect(url('ticket/create'));
            }

            $id = Ticket::create(Auth::userId(), $subject, $category, $content);
            log_write('ticket_create', '提交工单 #' . $id . '：' . $subject, ['ticket_id' => $id]);
            flash_set('success', '工单已提交，我们会尽快处理');
            redirect(url('ticket/show', ['id' => $id]));
        }

        $this->view('user/ticket_create', [
            'title'      => '提交工单 - ' . Setting::get('site_name'),
            'categories' => Ticket::categories(),
        ]);
    }

    public function show(): void
    {
        Auth::requireUser();
        $id     = (int)input('id');
        $ticket = Ticket::findForUser($id, Auth::userId());
        if (!$ticket) {
            flash_set('danger', '工单不存在');
            redirect(url('ticket/index'));
        }

        $this->view('user/ticket_show', [
            'title'   => '工单 #' . $id . ' - ' . Setting::get('site_name'),
            'ticket'  => $ticket,
            'replies' => Ticket::replies($id),
        ]);
    }

    public function reply(): void
    {
        Auth::requireUser();
        $this->requirePost();

        $id     = (int)input('id');
        $ticket = Ticket::findForUser($id, Auth::userId());
        if (!$ticket) {
            flash_set('danger', '工单不存在');
            redirect(url('ticket/index'));
        }
        if ((int)$ticket['status'] === Ticket::STATUS_CLOSED) {
            flash_set('warning', '工单已关闭，无法继续回复');
            redirect(url('ticket/show', ['id' => $id]));
        }

        $content = trim((string)($_POST['content'] ?? ''));
        if (mb_strlen($content) < 1 || mb_strlen($content) > 5000) {
            flash_set('danger', '回复内容需为 1 ~ 5000 个字符');
            redirect(url('ticket/show', ['id' => $id]));
        }

        Ticket::reply($ticket, Auth::userId(), false, $content);
        flash_set('success', '回复已提交');
        redirect(url('ticket/show', ['id' => $id]));
    }

    public function close(): void
    {
        Auth::requireUser();
        $this->requirePost();

        $id     = (int)input('id');
        $ticket = Ticket::findForUser($id, Auth::userId());
        if (!$ticket) {
            flash_set('danger', '工单不存在');
            redirect(url('ticket/index'));
        }

        Ticket::setStatus($id, Ticket::STATUS_CLOSED);
        flash_set('success', '工单已关闭');
        redirect(url('ticket/show', ['id' => $id]));
    }
}
