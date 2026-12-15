<?php
// Início das páginas do admin

$flash     = $_SESSION['flash'] ?? '';
$flashErro = $_SESSION['flash_erro'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_erro']);
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($titulo) ?> · Sabores da Guiné Admin</title>
  <link rel="stylesheet" href="<?= ADMIN_URL ?>css/output.css">
</head>
<body class="bg-fundo text-texto font-texto antialiased min-h-screen grid grid-cols-1 md:grid-cols-[15rem_1fr] md:items-start">

  <?php require __DIR__ . '/menu.php'; ?>

  <main class="px-4 py-6 md:px-10 md:py-10 min-w-0">
    <div class="max-w-6xl">

      <?php if ($flash !== ''): ?>
        <p class="mb-6 rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status"><?= e($flash) ?></p>
      <?php endif; ?>
      <?php if ($flashErro !== ''): ?>
        <p class="mb-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= e($flashErro) ?></p>
      <?php endif; ?>
