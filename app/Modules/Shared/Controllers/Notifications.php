<?php

namespace Modules\Shared\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Shared\Models\NotificationModel;

class Notifications extends BaseController
{
    private function userId(): int
    {
        return session()->get('isLoggedIn') === true
            ? (int) session()->get('user_id')
            : 0;
    }

    public function index()
    {
        $userId = $this->userId();
        if ($userId < 1) {
            return redirect()->to(site_url('login'));
        }

        $model = new NotificationModel();
        return view('Modules\Shared\Views\notifications\index', [
            'title' => 'Notifikasi',
            'notifications' => $model->forUser($userId),
            'unreadCount' => $model->unreadCount($userId),
        ]);
    }

    public function open($id = null)
    {
        $userId = $this->userId();
        if ($userId < 1) {
            return redirect()->to(site_url('login'));
        }
        if (!ctype_digit((string) $id) || (int) $id < 1) {
            throw PageNotFoundException::forPageNotFound();
        }

        $model = new NotificationModel();
        $notification = $model->findForUser((int) $id, $userId);
        if ($notification === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $model->markRead((int) $id, $userId);
        $target = ltrim(trim((string) ($notification['url'] ?? '')), '/');

        return redirect()->to(
            $target !== '' ? site_url($target) : site_url('notifications')
        );
    }

    public function read($id = null)
    {
        $userId = $this->userId();
        if ($userId < 1) {
            return redirect()->to(site_url('login'));
        }
        if (!ctype_digit((string) $id) || (int) $id < 1 || !$this->request->is('post')) {
            throw PageNotFoundException::forPageNotFound();
        }

        (new NotificationModel())->markRead((int) $id, $userId);
        return redirect()->to(site_url('notifications'));
    }

    public function readAll()
    {
        $userId = $this->userId();
        if ($userId < 1) {
            return redirect()->to(site_url('login'));
        }
        if (!$this->request->is('post')) {
            throw PageNotFoundException::forPageNotFound();
        }

        (new NotificationModel())->markAllRead($userId);
        return redirect()->to(site_url('notifications'))
            ->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
