<?php

namespace App\Controllers;

use App\Models\AccessRequestModel;
use App\Models\UserModel;
use App\Models\VideoModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Home extends BaseController
{
    private const MAX_VIDEO_BYTES = 60 * 1024 * 1024;

    private function currentUser(): ?array
    {
        $id = session('uid');
        if (! $id) {
            return null;
        }

        $user = model(UserModel::class)->findWithRole($id);

        // Perubahan kata sandi membatalkan sesi lama.
        if (! $user || ! hash_equals(session('version') ?? '', hash('sha256', $user['password']))) {
            return null;
        }

        return $user;
    }

    private function requireRole(string $role): array
    {
        $user = $this->currentUser();
        if (! $user || $user['role'] !== $role) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $user;
    }

    private function back(string $message)
    {
        return redirect()->to(site_url())->with('message', $message);
    }

    public function login()
    {
        if (! service('throttler')->check('login-' . md5($this->request->getIPAddress()), 10, 60)) {
            return $this->back('Terlalu banyak percobaan. Coba lagi sebentar.');
        }

        $email = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');
        $user = model(UserModel::class)->findByEmail($email);

        if (! $user || ! password_verify($password, $user['password'])) {
            return $this->back('Email atau kata sandi salah.');
        }

        session()->regenerate(true);
        session()->set(['uid' => $user['id'], 'version' => hash('sha256', $user['password'])]);
        return redirect()->to(site_url());
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to(site_url());
    }

    public function index()
    {
        $this->response->noCache();
        $user = $this->currentUser();
        if (! $user) {
            return view('portal', ['user' => null]);
        }

        $admin = $user['role'] === 'admin';
        $customers = $admin ? model(UserModel::class)->customers() : [];
        $requests = $admin ? model(AccessRequestModel::class)->forAdmin() : [];
        $videos = model(VideoModel::class)->catalogFor($user['id']);

        return view('portal', compact('user', 'admin', 'customers', 'requests', 'videos'));
    }

    public function customer()
    {
        $this->requireRole('admin');
        $id = (int) $this->request->getPost('id');
        $data = [
            'name'  => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
        ];
        $password = (string) $this->request->getPost('password');

        $rules = [
            'name'  => 'required|max_length[100]',
            'email' => 'required|valid_email|max_length[190]',
        ];
        if (! $this->validateData($data, $rules)) {
            return $this->back('Periksa nama dan email customer.');
        }

        if (! $id || $password !== '') {
            if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                return $this->back('Kata sandi harus sepanjang 8–72 byte.');
            }
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $users = model(UserModel::class);
        if ($users->emailTaken($data['email'], $id)) {
            return $this->back('Email sudah terdaftar.');
        }

        $users->saveCustomer($id, $data);

        return $this->back('Data customer disimpan.');
    }

    public function video()
    {
        $this->requireRole('admin');
        $id = (int) $this->request->getPost('id');
        $videos = model(VideoModel::class);
        $existingVideo = $id ? $videos->find($id) : null;
        $data = ['title' => trim((string) $this->request->getPost('title'))];

        if (($id && ! $existingVideo) || ! $this->validateData($data, ['title' => 'required|max_length[150]'])) {
            return $this->back('Periksa judul dan data video.');
        }

        $file = $this->request->getFile('video');
        $hasUpload = $file && $file->getError() !== UPLOAD_ERR_NO_FILE;
        if (! $existingVideo || $hasUpload) {
            if (! $file || ! $file->isValid()
                || $file->getSize() > self::MAX_VIDEO_BYTES
                || ! in_array($file->getMimeType(), ['video/mp4', 'video/webm'], true)
            ) {
                return $this->back('Pilih file MP4 atau WebM maksimal 60 MB.');
            }
            $data['mime'] = $file->getMimeType();
            $data['filename'] = bin2hex(random_bytes(20));
            $file->move(WRITEPATH . 'uploads', $data['filename']);
        }

        try {
            $videos->saveVideo($id, $data);
        } catch (\Throwable $error) {
            if (isset($data['filename'])) {
                $this->deleteVideoFile($data['filename']);
            }
            throw $error;
        }

        if ($existingVideo && isset($data['filename'])) {
            $this->deleteVideoFile($existingVideo['filename']);
        }

        return $this->back('Video disimpan.');
    }

    private function deleteVideoFile(string $name): void
    {
        $path = WRITEPATH . 'uploads/' . $name;
        if (is_file($path) && ! unlink($path)) {
            log_message('error', 'Gagal menghapus file {path}', ['path' => $path]);
        }
    }

    public function remove(string $type, int $id)
    {
        $this->requireRole('admin');

        if ($type === 'customer') {
            model(UserModel::class)->deleteCustomer($id);
        } else {
            $videos = model(VideoModel::class);
            $video = $videos->find($id);
            if ($video && $videos->delete($id)) {
                $this->deleteVideoFile($video['filename']);
            }
        }

        return $this->back('Data dihapus.');
    }

    public function ask(int $id)
    {
        $user = $this->requireRole('customer');

        model(AccessRequestModel::class)->requestAccess($user['id'], $id);

        return $this->back('Status permintaan diperbarui.');
    }

    public function approve(int $id)
    {
        $this->requireRole('admin');
        $minutes = filter_var(
            $this->request->getPost('minutes'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 525600]]
        );
        if (! $minutes) {
            return $this->back('Masukkan durasi 1–525600 menit.');
        }

        model(AccessRequestModel::class)->approve($id, $minutes);

        return $this->back('Status akses diperbarui.');
    }

    public function stream(int $id)
    {
        $user = $this->currentUser();
        if (! $user) {
            return $this->response->setStatusCode(403);
        }

        $video = model(VideoModel::class)->findWithAccess($id, $user['id']);

        $expiresAt = $user['role'] === 'admin' ? PHP_INT_MAX : (int) ($video['expires_at'] ?? 0);
        if (! $video || $expiresAt <= time()) {
            return $this->response->setStatusCode(403);
        }

        session_write_close();
        $path = WRITEPATH . 'uploads/' . $video['filename'];
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $size = filesize($path);
        $range = $this->request->getHeaderLine('Range');
        $bounds = $this->byteRange($range, $size);
        if ($bounds === null) {
            return $this->response
                ->setHeader('Content-Range', "bytes */$size")
                ->setStatusCode(416);
        }

        [$start, $end] = $bounds;
        if ($range !== '') {
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }
        $remaining = $end - $start + 1;
        header('Content-Type: ' . $video['mime']);
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        header("Content-Length: $remaining");

        $this->sendVideo($path, $start, $remaining, $expiresAt);
    }

    /** @return array{int, int}|null Batas awal dan akhir inklusif, atau null jika tidak valid. */
    private function byteRange(string $range, int $size): ?array
    {
        $end = $size - 1;
        if ($range === '') {
            return [0, $end];
        }

        if (! preg_match('/^bytes=(\d*)-(\d*)$/D', $range, $matches)) {
            return null;
        }

        [, $first, $last] = $matches;
        if ($first === '') {
            // Contoh: bytes=-500 meminta 500 byte terakhir.
            $start = max(0, $size - (int) $last);
        } else {
            $start = (int) $first;
            if ($last !== '') {
                $end = min($end, (int) $last);
            }
        }

        return $start > $end ? null : [$start, $end];
    }

    private function sendVideo(string $path, int $start, int $remaining, int $expiresAt): never
    {
        $handle = fopen($path, 'rb');
        fseek($handle, $start);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        while ($remaining > 0 && time() < $expiresAt && ! connection_aborted()) {
            $chunk = fread($handle, min(64 * 1024, $remaining));
            if ($chunk === false || $chunk === '') {
                break;
            }
            echo $chunk;
            flush();
            $remaining -= strlen($chunk);
        }

        fclose($handle);
        exit;
    }
}
