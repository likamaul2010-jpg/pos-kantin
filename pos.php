<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_cashier_or_admin();
$products=$pdo->query('SELECT id,kode,nama,harga,stok,gambar FROM products WHERE stok>0 ORDER BY nama')->fetchAll();
$pageTitle='Transaksi POS'; require __DIR__.'/includes/header.php';
?>
<h1>Transaksi POS</h1>
<?php if(!$products): ?><div class="alert error">Belum ada barang dengan stok tersedia. Minta Admin menambahkan barang atau stok.</div><?php else: ?>
<form action="checkout.php" method="post" id="posForm">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<div class="pos-layout"><section class="panel"><h2>Katalog barang</h2><div class="product-grid">
<?php foreach($products as $p): ?><article class="product-card">
<?php if (!empty($p['gambar'])): ?><img class="pos-product-photo" src="uploads/<?= e(basename($p['gambar'])) ?>" alt="Foto barang"><?php else: ?><div class="pos-product-placeholder">Belum ada foto</div><?php endif; ?>
<div class="product-name"><?= e($p['nama']) ?></div><div class="muted"><?= e($p['kode']) ?> · Stok <?= (int)$p['stok'] ?></div>
<strong><?= rupiah($p['harga']) ?></strong>
<label>Jumlah<input class="qty" type="number" min="0" max="<?= (int)$p['stok'] ?>" value="0" name="items[<?= (int)$p['id'] ?>]" data-price="<?= e($p['harga']) ?>" data-stock="<?= (int)$p['stok'] ?>"></label>
</article><?php endforeach; ?>
</div></section>
<aside class="panel summary"><h2>Pembayaran</h2>
<label>Diskon (Rp)<input type="number" id="diskon" name="diskon" min="0" step="1" value="0"></label>
<div class="summary-line"><span>Subtotal</span><strong id="subtotalText">Rp 0</strong></div>
<div class="summary-line"><span>Total</span><strong id="totalText">Rp 0</strong></div>
<label>Uang bayar (Rp)<input type="number" id="uang_bayar" name="uang_bayar" min="0" step="1" required value="0"></label>
<div class="summary-line"><span>Kembalian</span><strong id="kembalianText">Rp 0</strong></div>
<p class="muted small">Diskon diisi manual oleh kasir dalam rupiah. Nilainya tidak boleh melebihi subtotal.</p>
<button class="btn primary full" type="submit">Bayar & Simpan Transaksi</button>
</aside></div></form>
<script>
const qtyInputs=[...document.querySelectorAll('.qty')], diskon=document.querySelector('#diskon'), bayar=document.querySelector('#uang_bayar');
const fmt=n=>'Rp '+Math.round(n).toLocaleString('id-ID');
function calc(){
 let subtotal=0; qtyInputs.forEach(i=>{let q=Math.max(0,Math.min(parseInt(i.value||0),parseInt(i.dataset.stock))); i.value=q; subtotal+=q*Number(i.dataset.price);});
 let d=Math.max(0,Math.min(Number(diskon.value||0),subtotal)); let total=subtotal-d; let kembalian=Math.max(0,Number(bayar.value||0)-total);
 document.querySelector('#subtotalText').textContent=fmt(subtotal);
 document.querySelector('#totalText').textContent=fmt(total);
 document.querySelector('#kembalianText').textContent=fmt(kembalian);
}
qtyInputs.forEach(i=>i.addEventListener('input',calc)); diskon.addEventListener('input',calc); bayar.addEventListener('input',calc);
document.querySelector('#posForm').addEventListener('submit',e=>{
 const count=qtyInputs.reduce((n,i)=>n+Number(i.value||0),0);
 if(!count){e.preventDefault();alert('Pilih minimal satu barang.');return;}
 let subtotal=qtyInputs.reduce((n,i)=>n+Number(i.value||0)*Number(i.dataset.price),0);
 if(Number(diskon.value||0)>subtotal){e.preventDefault();alert('Diskon tidak boleh melebihi subtotal.');return;}
 if(Number(bayar.value||0)<subtotal-Number(diskon.value||0)){e.preventDefault();alert('Uang bayar kurang.');}
}); calc();
</script>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
