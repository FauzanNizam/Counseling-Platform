<?php

namespace Modules\Shared\Models;

use CodeIgniter\Model;
use Modules\Shared\Libraries\NotificationEmailService;

class NotificationModel extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'id_notification';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_user',
        'title',
        'message',
        'url',
        'read_at',
        'created_at',
    ];
    protected $useTimestamps = false;

    public function notify(int $userId, string $title, string $message, string $url): bool
    {
        if ($userId < 1 || ! db_connect()->tableExists($this->table)) {
            return false;
        }

        $inserted = $this->insert([
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'url' => $url,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if ($inserted === false) {
            return false;
        }

        $user = db_connect()->table('users')
            ->select('nama_lengkap, email')
            ->where('id_user', $userId)
            ->get()
            ->getRowArray();

        if ($user && !empty($user['email'])) {
            (new NotificationEmailService())->send(
                (string) $user['email'],
                (string) $user['nama_lengkap'],
                $title,
                $message,
                $url
            );
        }

        return true;
    }

    public function notifyRole(string $databaseRole, string $title, string $message, string $url): void
    {
        $users = db_connect()->table('users')
            ->select('id_user')
            ->where('role', $databaseRole)
            ->where('status_akun', 'aktif')
            ->get()
            ->getResultArray();

        foreach ($users as $user) {
            $this->notify((int) $user['id_user'], $title, $message, $url);
        }
    }

    public function unreadCount(int $userId): int
    {
        if ($userId < 1 || ! db_connect()->tableExists($this->table)) {
            return 0;
        }

        return $this->where('id_user', $userId)
            ->where('read_at', null)
            ->countAllResults();
    }

    public function forUser(int $userId, int $limit = 50): array
    {
        if ($userId < 1 || ! db_connect()->tableExists($this->table)) {
            return [];
        }

        return $this->where('id_user', $userId)
            ->orderBy('created_at', 'DESC')
            ->findAll($limit);
    }

    public function findForUser(int $notificationId, int $userId): ?array
    {
        if ($notificationId < 1 || $userId < 1 || ! db_connect()->tableExists($this->table)) {
            return null;
        }

        $notification = $this->where('id_notification', $notificationId)
            ->where('id_user', $userId)
            ->first();

        return is_array($notification) ? $notification : null;
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        if ($notificationId < 1 || $userId < 1 || ! db_connect()->tableExists($this->table)) {
            return false;
        }

        return db_connect()->table($this->table)
            ->where('id_notification', $notificationId)
            ->where('id_user', $userId)
            ->where('read_at', null)
            ->update(['read_at' => date('Y-m-d H:i:s')]);
    }

    public function markAllRead(int $userId): void
    {
        if ($userId < 1 || ! db_connect()->tableExists($this->table)) {
            return;
        }

        db_connect()->table($this->table)
            ->where('id_user', $userId)
            ->where('read_at', null)
            ->update(['read_at' => date('Y-m-d H:i:s')]);
    }
}
