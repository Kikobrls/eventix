<?php
$errors = errors();
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="etx-card">
            <h3 class="font-weight-bold mb-1">Cek Pesanan</h3>
            <p class="text-muted">Masukkan kode pesanan dan email yang dipakai saat memesan. Kami akan mengirim tautan akses ke email tersebut.</p>

            <?php if ($errors !== []): ?>
                <div class="alert alert-danger small">
                    <?php foreach ($errors as $message): ?><div><?= e($message) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= url('/order-lookup') ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="small font-weight-bold">Kode Pesanan</label>
                    <input class="form-control" type="text" name="code" value="<?= e($code) ?>" placeholder="EVT-000000-XXXXXX" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Email Pemesan</label>
                    <input class="form-control" type="email" name="email" placeholder="nama@email.com" required>
                </div>
                <button class="btn etx-btn-primary btn-block py-2" type="submit">Kirim Tautan Akses</button>
            </form>
            <p class="small text-muted mt-3 mb-0">Tautan akses berlaku 30 menit dan hanya dikirim ke email terdaftar.</p>
        </div>
    </div>
</div>
