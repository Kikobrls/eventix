<div class="login-userheading">
    <h3>Atur Ulang Password</h3>
    <h4>Buat password baru minimal 8 karakter untuk akun Anda.</h4>
</div>

<?php if (($token ?? '') === ''): ?>
    <div class="alert alert-danger small">Token pemulihan tidak ditemukan. Silakan minta tautan baru.</div>
    <a class="btn btn-login btn-block" href="<?= url('/forgot-password') ?>">Minta Tautan Baru</a>
<?php else: ?>
    <form method="post" action="<?= url('/reset-password') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="form-login pass-group">
            <label>Password Baru</label>
            <input type="password" name="password" placeholder="Minimal 8 karakter" required minlength="8">
        </div>
        <div class="form-login">
            <label>Ulangi Password</label>
            <input type="password" name="password_confirmation" placeholder="Ulangi password baru" required minlength="8">
        </div>
        <div class="form-login">
            <button type="submit" class="btn btn-login">Simpan Password</button>
        </div>
    </form>
<?php endif; ?>

<div class="signinform text-center mt-3">
    <h4><a href="<?= url('/login') ?>">Kembali ke login</a></h4>
</div>
