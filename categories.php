<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $nama = trim($_POST['nama'] ?? '');
    if ($action === 'save' && $nama !== '') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            if ($id) {
                $s=$pdo->prepare('UPDATE categories SET nama=? WHERE id=?'); $s->execute([$nama,$id]);
            } else {
                $s=$pdo->prepare('INSERT INTO categories (nama) VALUES (?)'); $s->execute([$nama]);
            }
            flash('Kategori berhasil disimpan.');
        } catch (PDOException $e) { flash('Nama kategori sudah digunakan atau data tidak valid.','error'); }
    } elseif ($action === 'delete') {
        $s=$pdo->prepare('DELETE FROM categories WHERE id=?'); $s->execute([(int)$_POST['id']]);
        flash('Kategori dihapus. Barang terkait tetap tersimpan tanpa kategori.');
    }
    redirect('categories.php');
}
$edit = null;
if (isset($_GET['edit'])) { $s=$pdo->prepare('SELECT * FROM categories WHERE id=?'); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch(); }
$rows = $pdo->query('SELECT c.*, COUNT(p.id) jumlah_barang FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id ORDER BY c.nama')->fetchAll();
$pageTitle='Kategori'; require __DIR__.'/includes/header.php';
?>
<h1>Kelola Kategori</h1>
<div class="grid-two">
<section class="panel"><h2><?= $edit ? 'Edit kategori' : 'Tambah kategori' ?></h2>
<form method="post">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save">
<input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<label>Nama kategori<input name="nama" value="<?= e($edit['nama'] ?? '') ?>" required maxlength="100"></label>
<button class="btn primary">Simpan</button> <?php if($edit): ?><a class="btn" href="categories.php">Batal</a><?php endif; ?>
</form></section>
<section class="panel"><h2>Daftar kategori</h2>
<div class="table-wrap"><table><thead><tr><th>Nama</th><th>Jumlah barang</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?= e($r['nama']) ?></td><td><?= (int)$r['jumlah_barang'] ?></td><td class="actions"><a href="?edit=<?= (int)$r['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Hapus kategori ini?')" class="inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="link danger">Hapus</button></form></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="3">Belum ada kategori.</td></tr><?php endif; ?>
</tbody></table></div></section></div>
<?php require __DIR__.'/includes/footer.php'; ?>
