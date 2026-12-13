<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Services\ActivityService;

class ActivityController extends Controller
{
    public function index(): void
    {
        $this->adminView('admin.activity', [
            'title' => 'Riwayat Aktivitas',
            'logs' => (new ActivityService())->recent(200),
        ]);
    }
}
