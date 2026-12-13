<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\SettingRepository;

class SettingController extends Controller
{
    private const ALLOWED = [
        'app_name', 'app_tagline', 'org_name', 'contact_email', 'contact_phone', 'logo',
        'bank_name', 'bank_account', 'bank_holder', 'service_fee', 'payment_window_minutes', 'gateway_enabled',
        'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'mail_from', 'invoice_prefix',
    ];

    public function index(): void
    {
        $this->adminView('admin.settings', [
            'title' => 'Pengaturan Sistem',
            'settings' => (new SettingRepository())->all(),
        ]);
    }

    public function update(): void
    {
        $repository = new SettingRepository();
        foreach (self::ALLOWED as $key) {
            if (!array_key_exists($key, $_POST)) {
                if ($key === 'gateway_enabled') {
                    $repository->set($key, '0', 'payment');
                }
                continue;
            }
            $value = trim((string) $_POST[$key]);
            $group = match (true) {
                str_starts_with($key, 'bank_'), $key === 'service_fee', $key === 'payment_window_minutes', $key === 'gateway_enabled' => 'payment',
                str_starts_with($key, 'smtp_'), $key === 'mail_from' => 'mail',
                in_array($key, ['app_name', 'app_tagline', 'org_name', 'contact_email', 'contact_phone', 'logo'], true) => 'identity',
                default => 'general',
            };
            $repository->set($key, $value, $group);
        }
        $this->logActivity('settings.updated', 'Pengaturan sistem diperbarui');
        flash('success', 'Pengaturan berhasil disimpan.');
        $this->redirect('/admin/settings');
    }
}
