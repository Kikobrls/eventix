<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Repositories\CategoryRepository;
use App\Repositories\EventRepository;
use App\Repositories\ReportRepository;
use App\Repositories\SettingRepository;

class HomeController extends Controller
{
    public function index(): void
    {
        $events = new EventRepository();
        $categories = new CategoryRepository();
        $settings = new SettingRepository();
        $reports = new ReportRepository();

        $this->view('public.home', [
            'title' => $settings->get('app_name', 'EventTix') . ' - ' . $settings->get('app_tagline', 'Tiket Event'),
            'featured' => $events->featured(3),
            'upcoming' => array_slice($events->published(), 0, 6),
            'categories' => $categories->all(),
            'stats' => $reports->summary(),
            'settings' => $settings,
        ]);
    }
}
