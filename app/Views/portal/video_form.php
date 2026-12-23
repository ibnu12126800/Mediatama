<dialog id="videoForm">
    <form method="post" enctype="multipart/form-data" action="<?= site_url('video') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id">
        <h2>Video</h2>

        <label>Judul
            <input name="title" maxlength="150" required>
        </label>

        <label>File MP4 atau WebM · Maks. 60 MB
            <input type="file" name="video" accept="video/mp4,video/webm">
        </label>
        <p>Mengganti file menghapus semua izin dan permintaan video ini. Kosongkan jika hanya mengubah judul.</p>

        <button>Simpan</button>
        <button type="button" class="light" onclick="this.closest('dialog').close()">Batal</button>
    </form>
</dialog>
