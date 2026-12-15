<?php
/** @var array $values */
/** @var string $folder */
/** @var bool $production */
/** @var bool $debug */
/** @var bool $writable */
$midtransReady = $values['midtrans_server_key'] !== '' && $values['midtrans_client_key'] !== '';
$cloudinaryReady = $values['cloudinary_cloud_name'] !== ''
    && $values['cloudinary_api_key'] !== ''
    && $values['cloudinary_api_secret'] !== '';
?>
<div class="page-header">
    <div>
        <h3>Integrasi</h3>
        <h6>Kredensial gateway pembayaran dan penyimpanan media</h6>
    </div>
</div>

<?php if (!$writable): ?>
    <div class="alert alert-warning">
        Berkas <code>.env</code> tidak dapat ditulis. Periksa izin berkas di hosting (biasanya <code>644</code>).
    </div>
<?php endif; ?>

<form method="post" action="<?= url('/admin/integrations') ?>">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Midtrans</span>
                    <span class="badge <?= $midtransReady ? 'badge-success' : 'badge-secondary' ?>">
                        <?= $midtransReady ? 'Terpasang' : 'Belum diisi' ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Server Key</label>
                        <input type="text" name="midtrans_server_key" class="form-control"
                               value="<?= e($values['midtrans_server_key']) ?>"
                               placeholder="SB-Mid-server-...">
                        <small class="text-muted">Kosongkan bila tidak ingin mengubah nilai tersimpan.</small>
                    </div>
                    <div class="form-group">
                        <label>Client Key</label>
                        <input type="text" name="midtrans_client_key" class="form-control"
                               value="<?= e($values['midtrans_client_key']) ?>"
                               placeholder="SB-Mid-client-...">
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="midtrans_production" id="midtransProduction" value="1"
                            <?= $production ? 'checked' : '' ?>>
                        <label class="form-check-label" for="midtransProduction">Mode produksi</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="clear_midtrans" id="clearMidtrans" value="1">
                        <label class="form-check-label text-danger" for="clearMidtrans">Hapus kredensial Midtrans</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Cloudinary</span>
                    <span class="badge <?= $cloudinaryReady ? 'badge-success' : 'badge-secondary' ?>">
                        <?= $cloudinaryReady ? 'Terpasang' : 'Belum diisi' ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Cloud Name</label>
                        <input type="text" name="cloudinary_cloud_name" class="form-control"
                               value="<?= e($values['cloudinary_cloud_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label>API Key</label>
                        <input type="text" name="cloudinary_api_key" class="form-control"
                               value="<?= e($values['cloudinary_api_key']) ?>">
                    </div>
                    <div class="form-group">
                        <label>API Secret</label>
                        <input type="password" name="cloudinary_api_secret" class="form-control"
                               value="<?= e($values['cloudinary_api_secret']) ?>" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>Folder</label>
                        <input type="text" name="cloudinary_folder" class="form-control" value="<?= e($folder) ?>">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="clear_cloudinary" id="clearCloudinary" value="1">
                        <label class="form-check-label text-danger" for="clearCloudinary">Hapus kredensial Cloudinary</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Diagnosa</div>
        <div class="card-body">
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="debug" id="debug" value="1" <?= $debug ? 'checked' : '' ?>>
                <label class="form-check-label" for="debug">
                    Tampilkan detail kesalahan database pada halaman publik
                </label>
                <div><small class="text-muted">Aktifkan hanya saat menelusuri masalah koneksi, lalu matikan lagi.</small></div>
            </div>
            <button class="btn btn-primary" type="submit">Simpan Integrasi</button>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header">Catatan</div>
    <div class="card-body">
        <ul class="mb-0 pl-3 small text-muted">
            <li>Nilai disimpan di berkas <code>.env</code>, bukan di database, dan langsung berlaku pada permintaan berikutnya.</li>
            <li>Midtrans: daftarkan URL notifikasi <code><?= e(base_url('/webhook/midtrans')) ?></code> di dashboard Midtrans.</li>
            <li>Cloudinary: kredensial diambil dari Dashboard &gt; Product Environment &gt; API Keys.</li>
            <li>Pengaturan rekening, biaya layanan, dan batas waktu bayar tetap di <a href="<?= url('/admin/settings') ?>">Pengaturan Sistem</a>.</li>
        </ul>
    </div>
</div>
