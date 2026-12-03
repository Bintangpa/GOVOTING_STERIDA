<?php
declare(strict_types=1);

/**
 * Header HTML standar dengan palet biru-putih (Midnight Navy, Royal Deep Blue,
 * Electric Blue, Skyline Blue, Ice Blue) dan aset lokal.
 * Variabel opsional sebelum include:
 * - string $pageTitle
 * - bool $useChartJs
 * - string $bodyClass
 */
$pageTitle = $pageTitle ?? (defined('APP_NAME') ? APP_NAME : 'E-Voting');
$useChartJs = $useChartJs ?? false;
$bodyClass = $bodyClass ?? 'bg-[#f8fbff] text-[#00041c] min-h-screen antialiased';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(defined('SCHOOL_NAME') ? SCHOOL_NAME : 'E-Voting') ?></title>
  <?php if (defined('APP_FAVICON')): ?>
    <link rel="icon" type="image/png" href="<?= e(base_url(APP_FAVICON)) ?>">
    <link rel="apple-touch-icon" href="<?= e(base_url(APP_FAVICON)) ?>">
  <?php endif; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    if (typeof tailwind !== 'undefined') {
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              midnight: '#00041c',
              royal: '#001b7f',
              electric: '#0045d5',
              skyline: '#349dff',
              ice: '#9dd5fa',
              brand: {
                50: '#eef7ff',
                100: '#d8ecff',
                200: '#9dd5fa',
                400: '#349dff',
                600: '#0045d5',
                800: '#001b7f',
                950: '#00041c'
              }
            }
          }
        }
      };
    }
  </script>
  <?php if ($useChartJs): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
