<?php
/**
 * A booklet on the screen and on paper: always light.
 * @var string $content
 * @var string $title
 * @var string $appName
 * @var string $back
 * @var string|null $pdf address of the same booklet as a PDF
 * @var callable $asset
 */
?>
<!doctype html>
<html lang="en" data-theme="light" data-theme-fixed>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title) ?> · <?= e($appName) ?></title>
    <link rel="icon" href="<?= e($asset('brand/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e($asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e($asset('css/booklet.css')) ?>">
</head>
<body class="bk-body">
<div class="bk-toolbar no-print">
    <a class="btn btn--small btn--ghost" href="<?= e($back) ?>">Back</a>
    <?php if ($pdf !== null): ?><a class="btn btn--small btn--ghost" href="<?= e($pdf) ?>">Download PDF</a><?php endif; ?>
    <button type="button" class="btn btn--small" id="print-btn">Print</button>
    <p class="bk-toolbar__tip">To save paper, choose “2 pages per sheet” and “both sides” when you print. Black and white is fine.</p>
</div>
<?= $content ?>
<script src="<?= e($asset('js/print.js')) ?>" defer></script>
</body>
</html>
