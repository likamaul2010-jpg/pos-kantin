<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_admin();
$start=$_GET['start'] ?? date('Y-m-01'); $end=$_GET['end'] ?? date('Y-m-d');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start)) $start=date('Y-m-01');
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$end)) $end=date('Y-m-d');
$stmt=$pdo->prepare('SELECT s.*,u.nama kasir FROM sales s JOIN users u ON u.id=s.user_id WHERE DATE(s.created_at) BETWEEN ? AND ? ORDER BY s.created_at DESC');
$stmt->execute([$start,$end]); $rows=$stmt->fetchAll();
$totalOmzet=array_sum(array_column($rows,'total')); $totalDiskon=array_sum(array_column($rows,'diskon'));
$daily=$pdo->prepare('SELECT DATE(created_at) tanggal, COUNT(*) transaksi, SUM(total) omzet FROM sales WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY tanggal');
$daily->execute([$start,$end]); $dailyRows=$daily->fetchAll();
$chartLabels=json_encode(array_column($dailyRows,'tanggal')); $chartValues=json_encode(array_map('floatval',array_column($dailyRows,'omzet')));
$pageTitle='Laporan Penjualan'; require __DIR__.'/includes/header.php';
?>
<h1>Laporan Penjualan</h1>
<form class="filter panel no-print" method="get"><label>Dari tanggal<input type="date" name="start" value="<?= e($start) ?>" required></label><label>Sampai tanggal<input type="date" name="end" value="<?= e($end) ?>" required></label><button class="btn primary">Tampilkan</button><button class="btn" type="button" onclick="window.print()">Cetak / Simpan PDF</button></form>
<div class="stats"><div class="stat"><span>Jumlah Transaksi</span><strong><?= count($rows) ?></strong></div><div class="stat"><span>Total Penjualan</span><strong><?= rupiah($totalOmzet) ?></strong></div><div class="stat"><span>Total Diskon</span><strong><?= rupiah($totalDiskon) ?></strong></div></div>
<section class="panel"><h2>Grafik omzet harian</h2><canvas id="salesChart" height="100" aria-label="Grafik omzet harian"></canvas></section>
<section class="panel"><h2>Rekap transaksi</h2><div class="table-wrap"><table><thead><tr><th>Kode</th><th>Tanggal</th><th>Kasir</th><th>Subtotal</th><th>Diskon</th><th>Total</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?= e($r['kode_transaksi']) ?></td><td><?= e(date('d-m-Y H:i',strtotime($r['created_at']))) ?></td><td><?= e($r['kasir']) ?></td><td><?= rupiah($r['subtotal']) ?></td><td><?= rupiah($r['diskon']) ?></td><td><?= rupiah($r['total']) ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="6">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
</tbody></table></div></section>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const labels=<?= $chartLabels ?: '[]' ?>, values=<?= $chartValues ?: '[]' ?>;
if(window.Chart) new Chart(document.getElementById('salesChart'),{type:'bar',data:{labels,datasets:[{label:'Omzet (Rp)',data:values}]},options:{responsive:true,scales:{y:{beginAtZero:true,ticks:{callback:v=>'Rp '+Number(v).toLocaleString('id-ID')}}}}});
</script>
<?php require __DIR__.'/includes/footer.php'; ?>
