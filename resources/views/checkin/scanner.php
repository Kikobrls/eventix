<?php
/** @var array $events */
/** @var \App\Models\Event|null $selectedEvent */
/** @var array|null $stats */
/** @var array $recent */
?>
<div class="page-header">
    <div>
        <h3>Scanner QR Code</h3>
        <h6><?= $selectedEvent ? e($selectedEvent->title) : 'Pilih event lalu pindai QR tiket' ?></h6>
    </div>
    <div class="page-btn">
        <a class="btn btn-outline-secondary" href="<?= url('/checkin') ?>">Dashboard</a>
        <a class="btn btn-outline-secondary" href="<?= url('/checkin/history') ?>">Riwayat</a>
    </div>
</div>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="get" action="<?= url('/checkin/scanner') ?>" class="form-group">
                    <label class="small font-weight-bold">Event</label>
                    <div class="d-flex">
                        <select name="event_id" class="form-control mr-2">
                            <option value="">Semua event</option>
                            <?php foreach ($events as $event): ?>
                                <option value="<?= $event->id ?>" <?= $selectedEvent && $selectedEvent->id === $event->id ? 'selected' : '' ?>>
                                    <?= e($event->title) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline-primary" type="submit">Pilih</button>
                    </div>
                </form>
                <?php if ($stats !== null): ?>
                    <div class="row text-center mb-3">
                        <div class="col-4"><div class="small text-muted">Tiket Terbit</div><strong><?= (int) $stats['issued'] ?></strong></div>
                        <div class="col-4"><div class="small text-muted">Sudah Masuk</div><strong><?= (int) $stats['used'] ?></strong></div>
                        <div class="col-4"><div class="small text-muted">Belum Masuk</div><strong><?= (int) $stats['valid'] ?></strong></div>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <video id="scannerVideo" class="etx-scanner-video" playsinline muted></video>
                    <canvas id="scannerCanvas" style="display:none;"></canvas>
                </div>
                <div class="d-flex mb-3" style="gap:8px;">
                    <button class="btn btn-outline-primary" type="button" id="startCamera">Aktifkan Kamera</button>
                    <button class="btn btn-outline-secondary" type="button" id="stopCamera" disabled>Matikan Kamera</button>
                </div>

                <form id="scanForm" method="post" action="<?= url('/checkin/scan') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= $selectedEvent ? $selectedEvent->id : '' ?>">
                    <label class="small font-weight-bold">Input / tempel kode tiket</label>
                    <div class="d-flex">
                        <input class="form-control etx-mono mr-2" type="text" name="code" id="scanCode" placeholder="EVTIX:... atau TIX-..." autocomplete="off" required>
                        <button class="btn btn-primary" type="submit">Validasi</button>
                    </div>
                </form>

                <div id="scanResult" class="etx-scan-result mt-3 d-none">
                    <h4 id="scanTitle">-</h4>
                    <p class="mb-0" id="scanMessage">-</p>
                    <div class="small text-muted mt-2" id="scanMeta"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Check-in Terakhir</div>
            <div class="card-body p-0">
                <ul class="list-unstyled mb-0">
                    <?php if ($recent === []): ?>
                        <li class="px-3 py-4 text-center text-muted">Belum ada aktivitas.</li>
                    <?php endif; ?>
                    <?php foreach ($recent as $log): ?>
                        <li class="border-bottom px-3 py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="d-block small font-weight-bold"><?= e($log['attendee_name'] ?: '-') ?></span>
                                <span class="small text-muted"><?= e($log['ticket_code'] ?: '-') ?> &middot; <?= e(datetime_id($log['checked_at'])) ?></span>
                            </div>
                            <?= status_badge($log['result']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php $pageScripts = <<<'HTML'
<script>
(function () {
    var video = document.getElementById('scannerVideo');
    var canvas = document.getElementById('scannerCanvas');
    var startBtn = document.getElementById('startCamera');
    var stopBtn = document.getElementById('stopCamera');
    var form = document.getElementById('scanForm');
    var codeInput = document.getElementById('scanCode');
    var resultBox = document.getElementById('scanResult');
    var stream = null;
    var timer = null;
    var detector = ('BarcodeDetector' in window) ? new BarcodeDetector({ formats: ['qr_code'] }) : null;
    var lastCode = '';
    var lastAt = 0;

    function showResult(data) {
        resultBox.classList.remove('d-none', 'valid', 'duplicate', 'invalid', 'not_found');
        resultBox.classList.add(data.result || 'invalid');
        var titles = { valid: 'Check-in Berhasil', duplicate: 'Tiket Sudah Dipakai', invalid: 'Tiket Tidak Valid', not_found: 'Tiket Tidak Ditemukan' };
        document.getElementById('scanTitle').textContent = titles[data.result] || 'Hasil';
        document.getElementById('scanMessage').textContent = data.message || '';
        var meta = '';
        if (data.ticket) {
            meta = (data.ticket.code || '') + ' · ' + (data.ticket.attendee_name || '') + ' · ' + (data.ticket.type_name || '');
        }
        document.getElementById('scanMeta').textContent = meta;
    }

    function submitCode(code) {
        var body = new FormData(form);
        body.set('code', code);
        fetch(form.action, {
            method: 'POST',
            body: body,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (response) { return response.json(); })
          .then(showResult)
          .catch(function () {
              showResult({ result: 'invalid', message: 'Gagal menghubungi server.', ticket: null });
          });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var code = codeInput.value.trim();
        if (!code) return;
        submitCode(code);
        codeInput.value = '';
    });

    function tick() {
        if (!detector || !video.videoWidth) return;
        detector.detect(video).then(function (codes) {
            if (codes.length > 0) {
                var value = codes[0].rawValue || '';
                var now = Date.now();
                if (value && (value !== lastCode || now - lastAt > 4000)) {
                    lastCode = value;
                    lastAt = now;
                    submitCode(value);
                }
            }
        }).catch(function () {});
    }

    startBtn.addEventListener('click', function () {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Browser tidak mendukung akses kamera. Gunakan input manual.');
            return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (media) {
            stream = media;
            video.srcObject = media;
            video.play();
            startBtn.disabled = true;
            stopBtn.disabled = false;
            if (detector) {
                timer = setInterval(tick, 450);
            }
        }).catch(function () {
            alert('Kamera tidak dapat diakses. Gunakan input manual.');
        });
    });

    stopBtn.addEventListener('click', function () {
        if (timer) { clearInterval(timer); timer = null; }
        if (stream) { stream.getTracks().forEach(function (track) { track.stop(); }); stream = null; }
        video.srcObject = null;
        startBtn.disabled = false;
        stopBtn.disabled = true;
    });

    if (!detector) {
        startBtn.textContent = 'Kamera (pemindaian otomatis tidak didukung)';
    }
})();
</script>
HTML;
?>
