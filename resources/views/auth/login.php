<?php
$errors = errors();
?>
<div class="login-userheading">
    <h3>Login Internal</h3>
    <h4>Masuk untuk mengelola event, pesanan, pembayaran, dan check-in.</h4>
</div>

<?php if (isset($errors['email']) || isset($errors['password'])): ?>
    <div class="alert alert-danger small">
        <?php foreach (['email', 'password'] as $field): ?>
            <?php if (isset($errors[$field])): ?><div><?= e($errors[$field]) ?></div><?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= url('/login') ?>">
    <?= csrf_field() ?>
    <div class="form-login">
        <label for="loginEmail">Email</label>
        <div class="form-addons">
            <input type="email" name="email" id="loginEmail" value="<?= e(old('email')) ?>" placeholder="nama@eventtix.test" required autofocus>
        </div>
    </div>
    <div class="form-login">
        <label for="loginPassword">Password</label>
        <div class="pass-field">
            <input type="password" name="password" id="loginPassword" placeholder="Masukkan password" required>
            <button type="button" class="pwd-toggle" data-target="loginPassword" aria-label="Tampilkan password" aria-pressed="false">
                <i class="fas fa-eye"></i>
            </button>
        </div>
    </div>
    <div class="form-login">
        <button type="submit" class="btn btn-login">Masuk</button>
    </div>
</form>

<div class="signinform text-center mt-3">
    <h4>Lupa password? <a href="<?= url('/forgot-password') ?>">Pulihkan akun</a></h4>
</div>

<?php $pageScripts = <<<'HTML'
<script>
document.querySelectorAll('.pwd-toggle').forEach(function (el) {
    el.addEventListener('click', function () {
        var input = document.getElementById(el.dataset.target);
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        el.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        el.setAttribute('aria-pressed', show ? 'true' : 'false');
        el.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
    });
});
</script>
HTML;
?>
