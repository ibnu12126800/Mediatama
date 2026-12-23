<?php

namespace App\Models;

use CodeIgniter\Model;

class AccessRequestModel extends Model
{
    protected $table = 'mt_requests';
    protected $allowedFields = ['customer_id', 'video_id', 'requested_at', 'expires_at'];

    public function forAdmin(): array
    {
        return $this->db->query('
            SELECT r.*, u.name, u.email, v.title
            FROM mt_requests r
            JOIN mt_users u ON u.id = r.customer_id
            JOIN mt_videos v ON v.id = r.video_id
            ORDER BY r.expires_at IS NULL DESC, r.requested_at DESC
        ')->getResultArray();
    }

    public function requestAccess(int $customerId, int $videoId): void
    {
        // Hanya izin kedaluwarsa yang boleh kembali ke status menunggu.
        $now = time();
        $this->db->query('
            INSERT INTO mt_requests (customer_id, video_id, requested_at)
            SELECT ?, id, ? FROM mt_videos WHERE id = ?
            ON DUPLICATE KEY UPDATE
                requested_at = IF(expires_at <= ?, ?, requested_at),
                expires_at = IF(expires_at <= ?, NULL, expires_at)
        ', [$customerId, $now, $videoId, $now, $now, $now]);
    }

    public function approve(int $id, int $minutes): void
    {
        $this->where('expires_at', null)->update($id, ['expires_at' => time() + 60 * $minutes]);
    }
}
