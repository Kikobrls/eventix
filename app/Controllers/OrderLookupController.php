<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\SettingRepository;
use App\Services\ActivityService;
use App\Services\OrderAccessService;
use RuntimeException;

class OrderLookupController extends Controller
{
    public function index(): void
    {
        $this->view('public.order-lookup', [
            'title' => 'Cek Pesanan',
            'code' => (string) input('code', ''),
            'settings' => new SettingRepository(),
        ]);
    }

    public function requestAccess(): void
    {
        $code = (string) input('code', '');
        $email = (string) input('email', '');
        if ($code === '' || $email === '') {
            flash('error', 'Kode pesanan dan email wajib diisi.');
            flash_errors(['code' => 'Lengkapi kode pesanan dan email.'], ['code' => $code, 'email' => $email]);
            $this->redirect('/order-lookup?code=' . urlencode($code));
        }

        try {
            $result = (new OrderAccessService())->requestAccess($code, $email);
            (new ActivityService())->record(null, 'order.access_requested', 'Permintaan akses pesanan ' . $result['order']->code);
            $this->view('public.order-access-sent', [
                'title' => 'Tautan Akses Dikirim',
                'order' => $result['order'],
                'settings' => new SettingRepository(),
            ]);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            $this->redirect('/order-lookup?code=' . urlencode($code));
        }
    }
}
