<?php
$message = session()->getFlashdata('message');
$now = time();
$formatWib = static fn ($timestamp) => gmdate('d/m/Y H:i:s', $timestamp + 7 * 3600) . ' WIB';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mediatama · Ruang Video</title>
    <link rel="stylesheet" href="<?= base_url('portal.css') ?>">
</head>
<body>
    <header>
        <div class="wrap bar">
            <strong class="brand"><i>▶</i> Mediatama</strong>

            <?php if ($user): ?>
                <span><?= esc($user['name']) ?> · <?= ucfirst($user['role']) ?></span>
                <form method="post" action="<?= site_url('logout') ?>">
                    <?= csrf_field() ?>
                    <button class="light">Keluar</button>
                </form>
            <?php endif ?>
        </div>
    </header>

    <main class="wrap">
        <?php if ($message): ?>
            <p class="notice" role="status"><?= esc($message) ?></p>
        <?php endif ?>

        <?php if (! $user): ?>
            <?php require __DIR__ . '/portal/login.php'; ?>
        <?php else: ?>
            <small><?= $admin ? 'PANEL ADMIN' : 'RUANG CUSTOMER' ?></small>
            <h1><?= $admin ? 'Kelola akses' : 'Koleksi video' ?></h1>

            <?php if ($admin): ?>
                <?php require __DIR__ . '/portal/requests.php'; ?>
                <?php require __DIR__ . '/portal/customers.php'; ?>
                <?php require __DIR__ . '/portal/video_form.php'; ?>
            <?php else: ?>
                <p>Pilih video dan minta akses. Durasi mulai dihitung saat admin menyetujui permintaan.</p>
            <?php endif ?>

            <?php require __DIR__ . '/portal/videos.php'; ?>
            <script src="<?= base_url('portal.js') ?>"></script>
        <?php endif ?>
    </main>
</body>
</html>
