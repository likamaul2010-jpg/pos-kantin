<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_admin();
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $kode = trim($_POST['kode'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $cat = (int)($_POST['category_id'] ?? 0) ?: null;
        $harga = (float)($_POST['harga'] ?? -1);
        $stok = (int)($_POST['stok'] ?? -1);
        $oldImage = '';
        if ($id) { $q=$pdo->prepare('SELECT gambar FROM products WHERE id=?'); $q->execute([$id]); $oldImage=(string)($q->fetchColumn() ?: ''); }
        $gambar = $oldImage;
        if ($kode === '' || $nama === '' || $harga < 0 || $stok < 0) {
            flash('Isi semua data dengan benar. Harga dan stok tidak boleh negatif.', 'error');
        } else {
            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file=$_FILES['gambar']; $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp']; $mime='';
                if ($file['error'] === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])) { $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file['tmp_name']); }
                if ($file['error'] !== UPLOAD_ERR_OK || !isset($allowed[$mime]) || $file['size'] > 3*1024*1024) {
                    flash('Gambar harus JPG, PNG, atau WEBP dan ukuran maksimal 3 MB.', 'error');
                    redirect('products.php'.($id ? '?edit='.$id : ''));
                }
                $newName=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
                if (move_uploaded_file($file['tmp_name'], $uploadDir.'/'.$newName)) {
                    $gambar=$newName;
                    if ($oldImage !== '' && is_file($uploadDir.'/'.basename($oldImage))) { @unlink($uploadDir.'/'.basename($oldImage)); }
                } else { flash('Gagal menyimpan gambar. Periksa folder uploads.', 'error'); redirect('products.php'.($id ? '?edit='.$id : '')); }
            }
            try {
                if ($id) { $q=$pdo->prepare('UPDATE products SET kode=?,nama=?,category_id=?,harga=?,stok=?,gambar=? WHERE id=?'); $q->execute([$kode,$nama,$cat,$harga,$stok,$gambar ?: null,$id]); }
                else { $q=$pdo->prepare('INSERT INTO products (kode,nama,category_id,harga,stok,gambar) VALUES (?,?,?,?,?,?)'); $q->execute([$kode,$nama,$cat,$harga,$stok,$gambar ?: null]); }
                flash('Data barang berhasil disimpan.');
            } catch (PDOException $e) { flash('Kode barang sudah dipakai atau data tidak valid.', 'error'); }
        }
    } elseif ($action === 'delete') {
        try { $q=$pdo->prepare('DELETE FROM products WHERE id=?'); $q->execute([(int)$_POST['id']]); flash('Barang dihapus.'); }
        catch (PDOException $e) { flash('Barang tidak dapat dihapus karena sudah tercatat pada transaksi.', 'error'); }
    }
    redirect('products.php');
}
$edit=null;
if (isset($_GET['edit'])) { $q=$pdo->prepare('SELECT * FROM products WHERE id=?'); $q->execute([(int)$_GET['edit']]); $edit=$q->fetch(); }
$cats=$pdo->query('SELECT id,nama FROM categories ORDER BY nama')->fetchAll();
$rows=$pdo->query('SELECT p.*,c.nama kategori FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.nama')->fetchAll();
$pageTitle='Barang'; require __DIR__.'/includes/header.php';
?>
<h1>Master Data Barang</h1><div class="grid-two">
<section class="panel"><h2><?= $edit?'Edit barang':'Tambah barang' ?></h2>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>">
<label>Kode barang<input name="kode" required maxlength="30" value="<?= e($edit['kode']??'') ?>"></label>
<label>Nama barang<input name="nama" required maxlength="150" value="<?= e($edit['nama']??'') ?>"></label>
<label>Kategori<select name="category_id"><option value="">-- Tanpa kategori --</option><?php foreach($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($edit['category_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['nama']) ?></option><?php endforeach; ?></select></label>
<label>Harga (Rp)<input type="number" name="harga" min="0" step="1" required value="<?= e($edit['harga']??'0') ?>"></label>
<label>Stok<input type="number" name="stok" min="0" step="1" required value="<?= e($edit['stok']??'0') ?>"></label>
<label>Foto barang (JPG, PNG, WEBP; maksimal 3 MB)<input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
<?php if (!empty($edit['gambar'])): ?><p>Foto saat ini:</p><img class="product-photo-preview" src="uploads/<?= e(basename($edit['gambar'])) ?>" alt="Foto barang"><?php endif; ?>
<button class="btn primary">Simpan barang</button> <?php if($edit): ?><a class="btn" href="products.php">Batal</a><?php endif; ?></form></section>
<section class="panel"><h2>Daftar barang & stok</h2><div class="table-wrap"><table><thead><tr><th>Foto</th><th>Kode</th><th>Barang</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?php if(!empty($r['gambar'])): ?><img class="product-photo-thumb" src="uploads/<?= e(basename($r['gambar'])) ?>" alt="Foto barang"><?php else: ?><span class="muted">Belum ada</span><?php endif; ?></td><td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['kategori']??'-') ?></td><td><?= rupiah($r['harga']) ?></td><td><span class="<?= $r['stok']<=5?'low-stock':'' ?>"><?= (int)$r['stok'] ?></span></td><td class="actions"><a href="?edit=<?= (int)$r['id'] ?>">Edit</a><form method="post" class="inline" onsubmit="return confirm('Hapus barang ini?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="link danger">Hapus</button></form></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="7">Belum ada barang.</td></tr><?php endif; ?></tbody></table></div></section></div>
<?php require __DIR__.'/includes/footer.php'; ?>
