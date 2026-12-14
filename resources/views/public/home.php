<?php
/** @var array $events */
?>
<section class="etx-home-head mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end" style="gap:16px;">
        <div>
            <h1 class="etx-section-title mb-1">Event yang Tersedia</h1>
            <p class="etx-section-sub mb-0">Geser untuk melihat event yang sedang membuka penjualan tiket.</p>
        </div>
        <div class="d-flex align-items-center" style="gap:10px;">
            <form class="etx-home-search" method="get" action="<?= url('/events') ?>">
                <input class="form-control" type="search" name="q" placeholder="Cari event..." aria-label="Cari event">
                <button class="btn etx-btn-primary" type="submit">Cari</button>
            </form>
            <a href="<?= url('/events') ?>" class="btn etx-btn-outline d-none d-sm-inline-block">Semua Event</a>
        </div>
    </div>
</section>

<?php if ($events === []): ?>
    <div class="etx-card text-center py-5">
        <h5 class="mb-2">Belum ada event</h5>
        <p class="text-muted mb-0">Event yang dipublikasikan akan tampil di sini.</p>
    </div>
<?php else: ?>
    <section class="etx-slider" data-etx-slider>
        <div class="etx-slider-viewport">
            <div class="etx-slider-track">
                <?php foreach ($events as $event): ?>
                    <?php
                    $description = trim(strip_tags((string) $event->description));
                    if ($description === '') {
                        $description = 'Detail lengkap event ini bisa kamu lihat di halaman event.';
                    }
                    ?>
                    <div class="etx-slide">
                        <div class="etx-event-hero" style="background-image:url('<?= e($event->posterUrl()) ?>');">
                            <div class="etx-event-hero-body">
                                <span class="etx-badge mb-2"><?= e($event->categoryName ?? 'Event') ?></span>
                                <h2 class="etx-event-hero-title">
                                    <a href="<?= url('/events/' . $event->slug) ?>"><?= e($event->title) ?></a>
                                </h2>
                                <div class="etx-meta mb-3">
                                    <img src="<?= asset('img/icons/datepicker.svg') ?>" alt="">
                                    <?= e($event->dateRangeLabel()) ?>
                                </div>
                                <p class="etx-event-hero-desc"><?= e(mb_strimwidth($description, 0, 320, '…')) ?></p>
                                <a class="btn etx-btn-primary px-4" href="<?= url('/events/' . $event->slug) ?>">Lihat Detail</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <button class="etx-slider-nav etx-slider-prev" type="button" aria-label="Event sebelumnya" data-etx-prev>
            <span aria-hidden="true">&#8249;</span>
        </button>
        <button class="etx-slider-nav etx-slider-next" type="button" aria-label="Event berikutnya" data-etx-next>
            <span aria-hidden="true">&#8250;</span>
        </button>
        <div class="etx-slider-dots" data-etx-dots></div>
    </section>
<?php endif; ?>

<script>
(function () {
    var slider = document.querySelector('[data-etx-slider]');
    if (!slider) {
        return;
    }
    var track = slider.querySelector('.etx-slider-track');
    var slides = Array.prototype.slice.call(track.children);
    var prev = slider.querySelector('[data-etx-prev]');
    var next = slider.querySelector('[data-etx-next]');
    var dotsWrap = slider.querySelector('[data-etx-dots]');
    var index = 0;
    var timer = null;

    function maxIndex() {
        return Math.max(0, slides.length - 1);
    }

    function step() {
        if (slides.length < 2) {
            return 0;
        }
        return slides[1].getBoundingClientRect().left - slides[0].getBoundingClientRect().left;
    }

    function buildDots() {
        dotsWrap.innerHTML = '';
        for (var i = 0; i <= maxIndex(); i++) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'etx-slider-dot';
            dot.setAttribute('aria-label', 'Ke slide ' + (i + 1));
            dot.addEventListener('click', (function (target) {
                return function () {
                    go(target);
                    restart();
                };
            })(i));
            dotsWrap.appendChild(dot);
        }
    }

    function render() {
        var limit = maxIndex();
        if (index > limit) {
            index = limit;
        }
        if (index < 0) {
            index = 0;
        }
        track.style.transform = 'translate3d(' + (-index * step()) + 'px, 0, 0)';
        var dots = dotsWrap.children;
        for (var i = 0; i < dots.length; i++) {
            dots[i].classList.toggle('active', i === index);
        }
        var single = limit === 0;
        prev.style.display = single ? 'none' : '';
        next.style.display = single ? 'none' : '';
        dotsWrap.style.display = single ? 'none' : '';
    }

    function go(target) {
        index = target > maxIndex() ? 0 : (target < 0 ? maxIndex() : target);
        render();
    }

    function advance() {
        go(index >= maxIndex() ? 0 : index + 1);
    }

    function start() {
        if (timer || maxIndex() === 0) {
            return;
        }
        timer = window.setInterval(advance, 6000);
    }

    function stop() {
        window.clearInterval(timer);
        timer = null;
    }

    function restart() {
        stop();
        start();
    }

    prev.addEventListener('click', function () {
        go(index - 1);
        restart();
    });
    next.addEventListener('click', function () {
        go(index + 1);
        restart();
    });
    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    slider.addEventListener('focusin', stop);
    slider.addEventListener('focusout', start);

    var startX = null;
    slider.addEventListener('pointerdown', function (event) {
        startX = event.clientX;
    });
    slider.addEventListener('pointerup', function (event) {
        if (startX === null) {
            return;
        }
        var delta = event.clientX - startX;
        startX = null;
        if (Math.abs(delta) < 40) {
            return;
        }
        go(delta < 0 ? index + 1 : index - 1);
        restart();
    });
    slider.addEventListener('pointercancel', function () {
        startX = null;
    });

    window.addEventListener('resize', render);

    buildDots();
    render();
    start();
})();
</script>
