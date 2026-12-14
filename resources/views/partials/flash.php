<?php
$flashes = flashes();
if ($flashes === []) {
    return;
}
$map = [
    'success' => ['alert-success', 'fa-check-circle'],
    'error' => ['alert-danger', 'fa-times-circle'],
    'info' => ['alert-info', 'fa-info-circle'],
];
foreach ($flashes as $type => $messages) {
    [$class] = $map[$type] ?? ['alert-secondary'];
    foreach ($messages as $message):
?>
<div class="alert <?= $class ?> alert-dismissible fade show" role="alert">
    <?= e($message) ?>
    <button type="button" class="close" data-bs-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
</div>
<?php endforeach;
}
