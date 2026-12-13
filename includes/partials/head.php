<?php /** @var string $title */ ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= h(csrfToken()) ?>" />
  <meta name="stock-bajo" content="<?= (int)STOCK_BAJO ?>" />
  <title><?= h($title ?? 'MolinaPOS') ?></title>
  <!-- Estilos e íconos servidos localmente: el POS funciona aunque no haya internet. -->
  <link rel="stylesheet" href="<?= asset('assets/css/tailwind.css') ?>" />
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>" />
  <script src="<?= asset('assets/js/vendor/lucide.min.js') ?>"></script>
</head>
<body class="bg-slate-50">
