<?php
$page_title = $page_title ?? 'Sistem Pakar Identifikasi Masalah Kulit';
$base = $base ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<nav class="bg-white shadow sticky top-0 z-10">
  <div class="max-w-5xl mx-auto px-4 py-3 flex justify-between items-center">
    <div>
      <p class="text-lg font-bold text-gray-800 leading-tight">🧴 SPK Kulit</p>
      <p class="text-xs text-gray-500">Identifikasi Masalah Kulit</p>
    </div>
    <div class="flex items-center gap-4">
      <a href="<?= $base ?>index.php" class="text-sm font-medium text-gray-600 hover:text-rose-700">Beranda</a>
      <a href="<?= $base ?>diagnosis.php" class="text-sm font-medium text-gray-600 hover:text-rose-700">Diagnosis</a>
      <a href="<?= $base ?>riwayat.php" class="text-sm font-medium text-gray-600 hover:text-rose-700">Riwayat</a>
      <a href="<?= $base ?>admin/index.php" class="text-sm font-medium text-gray-600 hover:text-rose-700">Admin</a>
    </div>
  </div>
</nav>
<div class="max-w-5xl mx-auto px-4 py-8">