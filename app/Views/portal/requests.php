<?php
$pendingCount = count(array_filter(
    $requests,
    static fn ($request) => ! $request['expires_at']
));
?>
<nav>
    <a href="#akses">Permintaan (<?= $pendingCount ?>)</a>
    <a href="#video">Video (<?= count($videos) ?>)</a>
    <a href="#customer">Customer (<?= count($customers) ?>)</a>
</nav>

<section id="akses">
    <h2>Permintaan akses</h2>

    <?php if (! $requests): ?>
        <p>Belum ada permintaan dari customer.</p>
    <?php endif ?>

    <?php foreach ($requests as $request): ?>
        <article>
            <div>
                <b><?= esc($request['title']) ?></b>
                <p><?= esc($request['name']) ?> · <?= esc($request['email']) ?></p>
                Diminta <?= $formatWib($request['requested_at']) ?>
            </div>

            <?php if (! $request['expires_at']): ?>
                <form class="row" method="post" action="<?= site_url('setujui/' . $request['id']) ?>">
                    <?= csrf_field() ?>

                    <label>Durasi (menit)
                        <input type="number" name="minutes" min="1" max="525600" value="60" required>
                    </label>
                    <button>Setujui</button>
                </form>
            <?php else: ?>
                <span>
                    <?= $request['expires_at'] > $now ? 'Aktif sampai' : 'Berakhir' ?>
                    <?= $formatWib($request['expires_at']) ?>
                </span>
            <?php endif ?>
        </article>
    <?php endforeach ?>
</section>
