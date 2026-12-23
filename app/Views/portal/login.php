<section class="login">
    <div class="cover">
        <div class="film">▶</div>
        <small>MEDIATAMA &nbsp; / &nbsp; RUANG VIDEO</small>
        <h1>Koleksi video<br>Anda.</h1>
    </div>

    <form method="post" action="<?= site_url('login') ?>">
        <?= csrf_field() ?>
        <h2>Masuk</h2>
        <p>Gunakan akun yang diberikan admin.</p>

        <label>Email
            <input name="email" type="email" required autocomplete="username" placeholder="nama@email.com">
        </label>

        <label>Kata sandi
            <input name="password" type="password" required autocomplete="current-password">
        </label>
        <button>Masuk</button>
    </form>
</section>
