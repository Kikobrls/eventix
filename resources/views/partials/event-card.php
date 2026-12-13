<?php
/** @var \App\Models\Event $event */
?>
<div class="etx-event-card">
    <a href="<?= url('/events/' . $event->slug) ?>">
        <img class="etx-event-poster" src="<?= e($event->posterUrl()) ?>" alt="<?= e($event->title) ?>">
    </a>
    <div class="etx-event-body">
        <span class="etx-badge mb-2"><?= e($event->categoryName ?? 'Event') ?></span>
        <div class="d-flex justify-content-between align-items-start">
            <a class="etx-event-title" href="<?= url('/events/' . $event->slug) ?>"><?= e($event->title) ?></a>
        </div>
        <div class="etx-meta"><img src="<?= asset('img/icons/datepicker.svg') ?>" alt=""><?= e($event->dateRangeLabel()) ?></div>
        <div class="etx-meta"><img src="<?= asset('img/icons/places.svg') ?>" alt=""><?= e($event->venueName ?: '-') ?><?= $event->city ? ', ' . e($event->city) : '' ?></div>
        <div class="d-flex justify-content-between align-items-center mt-3 etx-card-foot">
            <a class="btn btn-sm etx-btn-primary px-3" href="<?= url('/events/' . $event->slug) ?>">Lihat Detail</a>
            <span class="etx-price" title="<?= e($event->city ?: 'Online') ?>"><?= e($event->city ?: 'Online') ?></span>
        </div>
    </div>
</div>
