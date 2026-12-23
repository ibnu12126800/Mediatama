<?php

namespace App\Models;

use CodeIgniter\Model;

class VideoModel extends Model
{
    protected $table = 'mt_videos';
    protected $allowedFields = ['title', 'filename', 'mime'];

    public function catalogFor(int $userId): array
    {
        return $this->db->query('
            SELECT v.id, v.title, r.expires_at, r.requested_at
            FROM mt_videos v
            LEFT JOIN mt_requests r ON r.video_id = v.id AND r.customer_id = ?
            ORDER BY v.id DESC
        ', [$userId])->getResultArray();
    }

    public function findWithAccess(int $videoId, int $userId): ?array
    {
        return $this->db->query('
            SELECT v.*, r.expires_at
            FROM mt_videos v
            LEFT JOIN mt_requests r ON r.video_id = v.id AND r.customer_id = ?
            WHERE v.id = ?
        ', [$userId, $videoId])->getRowArray();
    }

    public function saveVideo(int $id, array $data): void
    {
        $this->db->transException(true)->transStart();

        if ($id) {
            $this->update($id, $data);

            // Izin lama hanya berlaku untuk file sebelumnya.
            if (isset($data['filename'])) {
                $this->db->table('mt_requests')->where('video_id', $id)->delete();
            }
        } else {
            $this->insert($data);
        }

        if (! $this->db->transComplete()) {
            throw new \RuntimeException('Gagal menyimpan video.');
        }
    }
}
