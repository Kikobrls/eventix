<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\SettingRepository;

class HomeController extends Controller
{
    public function index(): void
    {
        $events = new EventRepository();
        $settings = new SettingRepository();

        $published = $events->published();
        usort($published, static function ($a, $b) {
            if ($a->isFeatured !== $b->isFeatured) {
                return $a->isFeatured ? -1 : 1;
            }
            return strcmp($a->startDate, $b->startDate);
        });

        $this->view('public.home', [
            'title' => $settings->get('app_name', 'EventTix') . ' - ' . $settings->get('app_tagline', 'Tiket Event'),
            'events' => $published,
            'settings' => $settings,
        ]);
    }
}
