<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_cashier_or_admin();
$id=(int)($_GET['id']??0);
$s=$pdo->prepare('SELECT s.*,u.nama kasir FROM sales s JOIN users u ON u.id=s.user_id WHERE s.id=?');
$s->execute([$id]); $sale=$s->fetch();
if(!$sale) { http_response_code(404); exit('Transaksi tidak ditemukan.'); }
if($_SESSION['user']['role']!=='admin' && (int)$sale['user_id']!==(int)$_SESSION['user']['id']) { http_response_code(403); exit('Akses ditolak.'); }
$i=$pdo->prepare('SELECT * FROM sale_items WHERE sale_id=? ORDER BY id'); $i->execute([$id]); $items=$i->fetchAll();
$pageTitle='Struk'; require __DIR__.'/includes/header.php';
?>
<div class="receipt">
<div class="center"><h1>STRUK BELANJA</h1><p>Toko/Kantin Digital</p></div>
<hr><p>No: <strong><?= e($sale['kode_transaksi']) ?></strong><br>Tanggal: <?= e(date('d-m-Y H:i',strtotime($sale['created_at']))) ?><br>Kasir: <?= e($sale['kasir']) ?></p>
<table><thead><tr><th>Barang</th><th>Qty</th><th>Harga</th><th>Jumlah</th></tr></thead><tbody>
<?php foreach($items as $item): ?><tr><td><?= e($item['nama_produk']) ?></td><td><?= (int)$item['jumlah'] ?></td><td><?= rupiah($item['harga']) ?></td><td><?= rupiah($item['subtotal']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<div class="receipt-totals"><div><span>Subtotal</span><strong><?= rupiah($sale['subtotal']) ?></strong></div><div><span>Diskon</span><strong><?= rupiah($sale['diskon']) ?></strong></div><div><span>Total</span><strong><?= rupiah($sale['total']) ?></strong></div><div><span>Bayar</span><strong><?= rupiah($sale['uang_bayar']) ?></strong></div><div><span>Kembalian</span><strong><?= rupiah($sale['kembalian']) ?></strong></div></div>
<p class="center">Terima kasih sudah berbelanja!</p>
<div class="no-print quick-links"><button class="btn primary" onclick="window.print()">Cetak Struk</button><a class="btn" href="pos.php">Transaksi Baru</a><a class="btn" href="dashboard.php">Dashboard</a></div>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
