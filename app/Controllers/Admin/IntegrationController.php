<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Services\EnvWriter;

/**
 * Mengelola kredensial gateway dan penyimpanan media dari panel admin.
 * Nilai ditulis ke .env supaya tidak perlu mengedit berkas secara manual.
 */
class IntegrationController extends Controller
{
    private const SECRETS = [
        'MIDTRANS_SERVER_KEY' => 'midtrans_server_key',
        'MIDTRANS_CLIENT_KEY' => 'midtrans_client_key',
        'CLOUDINARY_CLOUD_NAME' => 'cloudinary_cloud_name',
        'CLOUDINARY_API_KEY' => 'cloudinary_api_key',
        'CLOUDINARY_API_SECRET' => 'cloudinary_api_secret',
    ];

    public function index(): void
    {
        $values = [];
        foreach (self::SECRETS as $envKey => $field) {
            $values[$field] = EnvWriter::current($envKey);
        }

        $this->adminView('admin.integrations', [
            'title' => 'Integrasi',
            'values' => $values,
            'folder' => EnvWriter::current('CLOUDINARY_FOLDER') ?: 'eventtix',
            'production' => filter_var(EnvWriter::current('MIDTRANS_IS_PRODUCTION'), FILTER_VALIDATE_BOOL),
            'debug' => filter_var(EnvWriter::current('APP_DEBUG'), FILTER_VALIDATE_BOOL),
            'writable' => is_writable(BASE_PATH . '/.env') || (!is_file(BASE_PATH . '/.env') && is_writable(BASE_PATH)),
        ]);
    }

    public function update(): void
    {
        $this->requirePost();

        if (!is_writable(BASE_PATH . '/.env')) {
            flash('error', 'Berkas .env tidak dapat ditulis. Periksa izin berkas di hosting.');
            $this->redirect('/admin/integrations');
        }

        $values = [
            'MIDTRANS_IS_PRODUCTION' => !empty($_POST['midtrans_production']) ? 'true' : 'false',
            'CLOUDINARY_FOLDER' => trim((string) input('cloudinary_folder', 'eventtix')) ?: 'eventtix',
            'APP_DEBUG' => !empty($_POST['debug']) ? 'true' : 'false',
        ];

        foreach (self::SECRETS as $envKey => $field) {
            $posted = trim((string) input($field, ''));
            if ($posted !== '') {
                $values[$envKey] = $posted;
            }
        }

        if (!empty($_POST['clear_midtrans'])) {
            $values['MIDTRANS_SERVER_KEY'] = '';
            $values['MIDTRANS_CLIENT_KEY'] = '';
        }
        if (!empty($_POST['clear_cloudinary'])) {
            $values['CLOUDINARY_CLOUD_NAME'] = '';
            $values['CLOUDINARY_API_KEY'] = '';
            $values['CLOUDINARY_API_SECRET'] = '';
        }

        EnvWriter::write(BASE_PATH . '/.env', $values);
        $this->logActivity('integrations.updated', 'Kredensial integrasi diperbarui');
        flash('success', 'Integrasi disimpan. Perubahan langsung dipakai pada permintaan berikutnya.');
        $this->redirect('/admin/integrations');
    }
}
