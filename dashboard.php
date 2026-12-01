<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$today = $pdo->query("SELECT COUNT(*) jumlah, COALESCE(SUM(total),0) omzet FROM sales WHERE DATE(created_at)=CURDATE()")->fetch();
$stock = $pdo->query("SELECT COUNT(*) jumlah FROM products")->fetchColumn();
$lowStock = $pdo->query("SELECT COUNT(*) FROM products WHERE stok <= 5")->fetchColumn();
$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<h1>Dashboard</h1>
<p>Halo, <strong><?= e($_SESSION['user']['nama']) ?></strong>. Role: <span class="tag"><?= e(strtoupper($_SESSION['user']['role'])) ?></span></p>
<div class="stats">
  <div class="stat"><span>Transaksi Hari Ini</span><strong><?= (int)$today['jumlah'] ?></strong></div>
  <div class="stat"><span>Omzet Hari Ini</span><strong><?= rupiah($today['omzet']) ?></strong></div>
  <div class="stat"><span>Jumlah Barang</span><strong><?= (int)$stock ?></strong></div>
  <div class="stat"><span>Stok Menipis (≤ 5)</span><strong><?= (int)$lowStock ?></strong></div>
</div>
<section class="panel">
<h2>Menu cepat</h2>
<div class="quick-links">
<a class="btn primary" href="pos.php">Buka Transaksi POS</a>
<?php if ($_SESSION['user']['role'] === 'admin'): ?>
<a class="btn" href="products.php">Kelola Barang</a>
<a class="btn" href="categories.php">Kelola Kategori</a>
<a class="btn" href="reports.php">Lihat Laporan</a>
<?php endif; ?>
</div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
