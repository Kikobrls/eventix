<?php
/** @var int $code */
/** @var string $message */
?>
<div class="text-center py-5">
    <div class="display-1 font-weight-bold" style="color:#ff9f43;"><?= (int) ($code ?? 500) ?></div>
    <h3 class="font-weight-bold mb-2">Terjadi Kesalahan</h3>
    <p class="text-muted mb-4"><?= e($message ?: 'Permintaan tidak dapat diproses saat ini.') ?></p>
    <a class="btn etx-btn-primary" href="<?= url('/') ?>">Kembali ke Beranda</a>
</div>
