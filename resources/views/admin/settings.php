<?php
/** @var array $settings */
$get = static fn (string $key, string $default = ''): string => (string) ($settings[$key] ?? $default);
?>
<div class="page-header">
    <div>
        <h3>Pengaturan Sistem</h3>
        <h6>Identitas penyelenggara, rekening, biaya layanan, dan email</h6>
    </div>
</div>

<form method="post" action="<?= url('/admin/settings') ?>">
    <?= csrf_field() ?>
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">Identitas Aplikasi</div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Nama Aplikasi</label>
                        <input class="form-control" type="text" name="app_name" value="<?= e($get('app_name', 'EventTix')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Tagline</label>
                        <input class="form-control" type="text" name="app_tagline" value="<?= e($get('app_tagline')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Nama Penyelenggara</label>
                        <input class="form-control" type="text" name="org_name" value="<?= e($get('org_name')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Kontak</label>
                        <input class="form-control" type="email" name="contact_email" value="<?= e($get('contact_email')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Telepon Kontak</label>
                        <input class="form-control" type="text" name="contact_phone" value="<?= e($get('contact_phone')) ?>">
                    </div>
                    <div class="form-group mb-0">
                        <label>Path Logo</label>
                        <input class="form-control" type="text" name="logo" value="<?= e($get('logo', 'assets/img/eventtix-logo.svg')) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">Pembayaran</div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Nama Bank</label>
                        <input class="form-control" type="text" name="bank_name" value="<?= e($get('bank_name')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Nomor Rekening</label>
                        <input class="form-control" type="text" name="bank_account" value="<?= e($get('bank_account')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Atas Nama</label>
                        <input class="form-control" type="text" name="bank_holder" value="<?= e($get('bank_holder')) ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Biaya Layanan (Rp)</label>
                                <input class="form-control" type="number" min="0" step="500" name="service_fee" value="<?= e($get('service_fee', '0')) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Batas Bayar (menit)</label>
                                <input class="form-control" type="number" min="5" name="payment_window_minutes" value="<?= e($get('payment_window_minutes', '60')) ?>">
                            </div>
                        </div>
                    </div>
                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input" id="gatewayEnabled" name="gateway_enabled" value="1"
                            <?= $get('gateway_enabled', '0') === '1' ? 'checked' : '' ?>>
                        <label class="custom-control-label" for="gatewayEnabled">Aktifkan payment gateway pada checkout</label>
                    </div>
                    <div class="form-group mb-0">
                        <label>Prefix Invoice</label>
                        <input class="form-control" type="text" name="invoice_prefix" value="<?= e($get('invoice_prefix', 'INV')) ?>" maxlength="10">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Email / SMTP</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>SMTP Host</label>
                                <input class="form-control" type="text" name="smtp_host" value="<?= e($get('smtp_host')) ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Port</label>
                                <input class="form-control" type="text" name="smtp_port" value="<?= e($get('smtp_port', '587')) ?>">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Username SMTP</label>
                        <input class="form-control" type="text" name="smtp_username" value="<?= e($get('smtp_username')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Password SMTP</label>
                        <input class="form-control" type="password" name="smtp_password" value="<?= e($get('smtp_password')) ?>">
                    </div>
                    <div class="form-group mb-0">
                        <label>Email Pengirim</label>
                        <input class="form-control" type="email" name="mail_from" value="<?= e($get('mail_from')) ?>">
                        <small class="text-muted">Jika SMTP kosong, email dicatat ke log dan tabel email_logs.</small>
                    </div>
                </div>
            </div>

            <button class="btn btn-primary btn-block" type="submit">Simpan Pengaturan</button>
        </div>
    </div>
</form>
