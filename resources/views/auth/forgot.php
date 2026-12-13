<?php $errors = errors(); ?>
<div class="login-userheading">
    <h3>Pemulihan Password</h3>
    <h4>Masukkan email terdaftar. Sistem akan mengirim tautan untuk mengatur ulang password.</h4>
</div>

<?php if (isset($errors['email'])): ?>
    <div class="alert alert-danger small"><?= e($errors['email']) ?></div>
<?php endif; ?>

<form method="post" action="<?= url('/forgot-password') ?>">
    <?= csrf_field() ?>
    <div class="form-login">
        <label>Email</label>
        <div class="form-addons">
            <input type="email" name="email" value="<?= e(old('email')) ?>" placeholder="nama@eventtix.test" required autofocus>
        </div>
    </div>
    <div class="form-login">
        <button type="submit" class="btn btn-login">Kirim Tautan</button>
    </div>
</form>

<div class="signinform text-center mt-3">
    <h4>Ingat password? <a href="<?= url('/login') ?>">Kembali ke login</a></h4>
</div>
