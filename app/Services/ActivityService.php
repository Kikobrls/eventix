<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ActivityRepository;

class ActivityService
{
    private ActivityRepository $activities;

    public function __construct()
    {
        $this->activities = new ActivityRepository();
    }

    public function record(?int $userId, string $action, string $description): void
    {
        $this->activities->record($userId, $action, $description, $_SERVER['REMOTE_ADDR'] ?? null);
    }

    public function recent(int $limit = 50): array
    {
        return $this->activities->recent($limit);
    }
}
