<?php

use App\Models\AccessRequestModel;
use App\Models\UserModel;
use App\Models\VideoModel;

if (PHP_SAPI !== 'cli') {
    exit;
}

define('FCPATH', __DIR__ . '/../public/');
define('ENVIRONMENT', 'production');
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$db = db_connect();
// Tabel sementara menutupi tabel asli hanya selama koneksi pengujian ini.
$schema = file_get_contents(APPPATH . 'Database/schema.sql');
$tables = [];
foreach (explode(';', $schema) as $statement) {
    $statement = trim($statement);
    if (! str_starts_with($statement, 'CREATE TABLE ')) {
        continue;
    }

    // MySQL tidak mendukung foreign key pada tabel sementara.
    $statement = preg_replace('/,\s*FOREIGN KEY [^,\n]+/', '', $statement);
    $sql = str_replace('CREATE TABLE ', 'CREATE TEMPORARY TABLE ', $statement);
    $tables[] = explode(' ', $statement)[2];
    check((bool) $db->query($sql), 'Temporary table');
}
check($tables === ['mt_roles', 'mt_users', 'mt_videos', 'mt_requests'], 'Temporary schema');
$db->query("INSERT INTO mt_roles VALUES (1, 'admin'), (2, 'customer')");

$users = model(UserModel::class);
$videos = model(VideoModel::class);
$requests = model(AccessRequestModel::class);
check(class_exists(App\Controllers\Home::class), 'Home');

$email = 'customer@example.test';
$users->saveCustomer(0, ['name' => 'Customer', 'email' => $email, 'password' => 'test']);
$id = $users->findByEmail($email)['id'];
check($users->findWithRole($id)['role'] === 'customer', 'Role');
check($users->emailTaken($email, 0) && ! $users->emailTaken($email, $id), 'Email');
$users->saveCustomer($id, ['name' => 'Updated']);
check($users->customers()[0]['name'] === 'Updated', 'Update customer');

$videos->saveVideo(0, ['title' => 'Test', 'filename' => 'sample', 'mime' => 'video/mp4']);
$videoId = $videos->catalogFor($id)[0]['id'];
$requests->requestAccess($id, $videoId);
$request = $requests->forAdmin()[0];
check($request['expires_at'] === null, 'Pending');
$requests->approve($request['id'], 5);
$requests->requestAccess($id, $videoId);
$videos->saveVideo($videoId, ['title' => 'Updated']);
check($videos->findWithAccess($videoId, $id)['expires_at'] > time(), 'Active');
check($videos->findWithAccess($videoId, $id + 1)['expires_at'] === null, 'Access isolation');
$requests->update($request['id'], ['expires_at' => time() - 1]);
$requests->requestAccess($id, $videoId);
check($requests->forAdmin()[0]['expires_at'] === null, 'Renewal');
$videos->saveVideo($videoId, ['filename' => 'replacement']);
check($requests->forAdmin() === [], 'Replacement');
$videos->delete($videoId);
$users->deleteCustomer($id);
check(! $users->find($id) && ! $videos->find($videoId), 'Delete');
echo "OK\n";
