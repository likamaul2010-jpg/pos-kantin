<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'POS & Inventaris';
$userSession = $_SESSION['user'] ?? null;
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | POS Toko/Kantin</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="dashboard.php">POS <span>Inventaris</span></a>
  <?php if ($userSession): ?>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <?php if ($userSession['role'] === 'admin'): ?>
      <a href="products.php">Barang</a><a href="categories.php">Kategori</a><a href="reports.php">Laporan</a>
    <?php endif; ?>
    <a href="pos.php">Transaksi</a>
    <a href="logout.php">Keluar</a>
  </nav>
  <?php endif; ?>
</header>
<main class="container">
<?php if ($notice): ?><div class="alert <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
