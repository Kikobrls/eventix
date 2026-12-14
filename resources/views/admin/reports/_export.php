<?php
/** @var string $exportType */
/** @var string $from */
/** @var string $to */
$exportBase = ['type' => $exportType, 'from' => $from, 'to' => $to];
?>
<div class="page-btn">
    <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/export?' . http_build_query($exportBase + ['format' => 'xlsx'])) ?>">Excel</a>
    <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/export?' . http_build_query($exportBase + ['format' => 'pdf'])) ?>">PDF</a>
    <a class="btn btn-outline-secondary" href="<?= url('/admin/reports/export?' . http_build_query($exportBase + ['format' => 'csv'])) ?>">CSV</a>
</div>
