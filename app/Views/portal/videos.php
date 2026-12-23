<section id="video">
    <div class="bar">
        <h2>Video (<?= count($videos) ?>)</h2>

        <?php if ($admin): ?>
            <button onclick="editVideo()">+ Unggah video</button>
        <?php endif ?>
    </div>

    <?php if (! $videos): ?>
        <p>Belum ada video.</p>
    <?php endif ?>

    <div class="grid">
        <?php foreach ($videos as $video): ?>
            <?php
            $id = $video['id'];
            $expiresAt = $video['expires_at'];
            $hasAccess = $expiresAt > $now;
            ?>
            <div class="card">
                <?php if ($admin || $hasAccess): ?>
                    <video controls playsinline preload="none"
                        aria-label="<?= esc($video['title'], 'attr') ?>"
                        src="<?= site_url('tonton/' . $id) ?>"
                    ></video>
                <?php else: ?>
                    <div class="locked">▶</div>
                <?php endif ?>
                <h3><?= esc($video['title']) ?></h3>

                <?php if ($admin): ?>
                    <form
                        method="post"
                        action="<?= site_url('hapus/video/' . $id) ?>"
                        onsubmit="return confirm('Hapus video, file, dan semua izinnya?')"
                    >
                        <?= csrf_field() ?>
                        <button
                            type="button"
                            class="light"
                            data-title="<?= esc($video['title'], 'attr') ?>"
                            onclick="editVideo(this,<?= $id ?>)"
                        >Edit</button>
                        <button class="danger">Hapus</button>
                    </form>
                <?php elseif ($hasAccess): ?>
                    <p>Aktif sampai <?= $formatWib($expiresAt) ?></p>
                    <strong data-seconds="<?= $expiresAt - $now ?>"></strong>
                <?php elseif ($video['requested_at'] && ! $expiresAt): ?>
                    <p>Menunggu persetujuan admin</p>
                <?php else: ?>
                    <form method="post" action="<?= site_url('minta/' . $id) ?>">
                        <?= csrf_field() ?>
                        <button><?= $expiresAt ? 'Minta akses ulang' : 'Minta akses' ?></button>
                    </form>
                <?php endif ?>
            </div>
        <?php endforeach ?>
    </div>
</section>
