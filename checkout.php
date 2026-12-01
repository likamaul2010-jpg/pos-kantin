<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_cashier_or_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pos.php');
verify_csrf();
$itemsInput=$_POST['items'] ?? [];
$diskon=(float)($_POST['diskon'] ?? 0);
$uangBayar=(float)($_POST['uang_bayar'] ?? 0);
$items=[];
if (is_array($itemsInput)) {
    foreach($itemsInput as $id=>$qty) {
        $id=(int)$id; $qty=(int)$qty;
        if($id>0 && $qty>0) $items[$id]=$qty;
    }
}
if(!$items) { flash('Pilih minimal satu barang.','error'); redirect('pos.php'); }
if($diskon<0 || $uangBayar<0) { flash('Diskon dan uang bayar tidak boleh negatif.','error'); redirect('pos.php'); }

try {
    $pdo->beginTransaction();
    $subtotal=0; $detail=[];
    $ids=array_keys($items);
    sort($ids);
    $find=$pdo->prepare('SELECT id,kode,nama,harga,stok FROM products WHERE id=? FOR UPDATE');
    foreach($ids as $id) {
        $find->execute([$id]); $p=$find->fetch();
        if(!$p) throw new RuntimeException('Barang tidak ditemukan.');
        $qty=$items[$id];
        if($qty>(int)$p['stok']) throw new RuntimeException('Stok barang '.$p['nama'].' tidak mencukupi.');
        $line=(float)$p['harga']*$qty; $subtotal+=$line;
        $detail[]=['id'=>$id,'nama'=>$p['nama'],'harga'=>(float)$p['harga'],'jumlah'=>$qty,'subtotal'=>$line];
    }
    if($diskon>$subtotal) throw new RuntimeException('Diskon tidak boleh melebihi subtotal.');
    $total=$subtotal-$diskon;
    if($uangBayar<$total) throw new RuntimeException('Uang bayar kurang dari total belanja.');
    $kembalian=$uangBayar-$total;
    $kode='TRX'.date('YmdHis').random_int(100,999);
    $s=$pdo->prepare('INSERT INTO sales (kode_transaksi,user_id,subtotal,diskon,total,uang_bayar,kembalian) VALUES (?,?,?,?,?,?,?)');
    $s->execute([$kode,$_SESSION['user']['id'],$subtotal,$diskon,$total,$uangBayar,$kembalian]);
    $saleId=(int)$pdo->lastInsertId();
    $ins=$pdo->prepare('INSERT INTO sale_items (sale_id,product_id,nama_produk,harga,jumlah,subtotal) VALUES (?,?,?,?,?,?)');
    $upd=$pdo->prepare('UPDATE products SET stok=stok-? WHERE id=? AND stok>=?');
    foreach($detail as $d) {
        $ins->execute([$saleId,$d['id'],$d['nama'],$d['harga'],$d['jumlah'],$d['subtotal']]);
        $upd->execute([$d['jumlah'],$d['id'],$d['jumlah']]);
        if($upd->rowCount()!==1) throw new RuntimeException('Stok berubah saat transaksi diproses. Silakan ulangi.');
    }
    $pdo->commit();
    redirect('receipt.php?id='.$saleId);
} catch(Throwable $e) {
    if($pdo->inTransaction()) $pdo->rollBack();
    flash($e instanceof RuntimeException ? $e->getMessage() : 'Transaksi gagal disimpan. Periksa data lalu coba lagi.','error');
    redirect('pos.php');
}
