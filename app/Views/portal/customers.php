<section id="customer">
    <div class="bar">
        <h2>Customer</h2>
        <button onclick="editCustomer()">+ Customer</button>
    </div>

    <?php if (! $customers): ?>
        <p>Tambahkan customer agar mereka bisa masuk.</p>
    <?php endif ?>

    <?php foreach ($customers as $customer): ?>
        <article>
            <div>
                <b><?= esc($customer['name']) ?></b>
                <p><?= esc($customer['email']) ?></p>
            </div>

            <form
                method="post"
                action="<?= site_url('hapus/customer/' . $customer['id']) ?>"
                onsubmit="return confirm('Hapus customer dan semua izinnya?')"
            >
                <?= csrf_field() ?>
                <button
                    class="light"
                    type="button"
                    data-name="<?= esc($customer['name'], 'attr') ?>"
                    data-email="<?= esc($customer['email'], 'attr') ?>"
                    onclick="editCustomer(this,<?= $customer['id'] ?>)"
                >Edit</button>
                <button class="danger">Hapus</button>
            </form>
        </article>
    <?php endforeach ?>
</section>

<dialog id="customerForm">
    <form method="post" action="<?= site_url('customer') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id">
        <h2>Customer</h2>

        <label>Nama
            <input name="name" maxlength="100" required>
        </label>

        <label>Email
            <input type="email" name="email" maxlength="190" required>
        </label>

        <label>Kata sandi
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password">
        </label>
        <p>Minimal 8 karakter. Saat mengedit, kosongkan untuk mempertahankan kata sandi.</p>

        <button>Simpan</button>
        <button type="button" class="light" onclick="this.closest('dialog').close()">Batal</button>
    </form>
</dialog>
