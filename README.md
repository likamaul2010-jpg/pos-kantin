# Sistem POS & Inventaris Toko/Kantin Digital

**Pengembang:** Maulika Dama Yanti (XI PPLG 2)  
**Tanggal:** 06 Oktober 2026  
**Stack:** PHP 8+, MySQL/MariaDB, HTML, CSS, JavaScript.

## Fitur
- Login multi-role Owner/Admin dan Kasir.
- Pembatasan halaman melalui pemeriksaan role di sisi server.
- CRUD kategori dan barang, termasuk harga dan stok.
- POS dengan keranjang, kalkulasi subtotal, diskon nominal, total, uang bayar, dan kembalian.
- Transaksi tersimpan dengan detail item dan pemotongan stok otomatis dalam database transaction.
- Struk belanja yang bisa dicetak.
- Laporan berdasarkan rentang tanggal, ringkasan omzet/diskon, grafik omzet harian, dan cetak / Save as PDF.
- Tampilan responsif untuk HP dan desktop.

## Cara menjalankan (XAMPP)
1. Salin folder `pos_inventaris_toko` ke `C:\\xampp\\htdocs\\`.
2. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
3. Buka phpMyAdmin, impor file `database.sql`.
4. Sesuaikan `config/database.php` jika username/password database berbeda.
5. Buka `http://localhost/pos_inventaris_toko/setup_users.php` satu kali untuk membuat akun awal.
6. Setelah muncul pesan berhasil, hapus `setup_users.php` dari folder proyek.
7. Buka `http://localhost/pos_inventaris_toko/login.php`.

## Akun awal
- Owner/Admin: `admin` / `admin123`
- Kasir: `kasir` / `kasir123`

Ganti password contoh tersebut sebelum digunakan sungguhan. Akun awal hanya untuk pengujian.

## Struktur
- `config/database.php` — koneksi PDO.
- `includes/functions.php` — autentikasi, role, CSRF, helper.
- `includes/header.php`, `includes/footer.php` — layout bersama.
- `login.php`, `logout.php` — autentikasi.
- `dashboard.php` — ringkasan.
- `categories.php` — CRUD kategori (Admin).
- `products.php` — CRUD barang dan stok (Admin).
- `pos.php` — katalog dan kalkulasi keranjang.
- `checkout.php` — validasi server, penyimpanan transaksi, pengurangan stok atomik.
- `receipt.php` — detail dan cetak struk.
- `reports.php` — laporan, grafik, cetak / PDF.
- `assets/style.css` — tampilan responsif.
- `database.sql` — skema database.

## Catatan
- Diskon pada versi ini diinput kasir dalam bentuk nominal rupiah, karena requirement tidak menetapkan rumus/persentase diskon.
- Grafik memakai Chart.js dari CDN, jadi perlu internet untuk memuat library grafik. Fitur cetak laporan tetap bisa dipakai tanpa grafik.
- Untuk deployment publik, aktifkan HTTPS, ubah kredensial database, buat kebijakan password yang lebih kuat, dan hapus file setup setelah digunakan.


## Fitur foto barang
- Tambahkan foto saat membuat atau mengedit barang sebagai admin.
- Format yang diterima JPG, PNG, atau WEBP, maksimal 3 MB.
- Foto ditampilkan pada daftar barang dan katalog POS.
- Karena database kamu sudah dibuat, jalankan isi `upgrade_gambar.sql` satu kali melalui phpMyAdmin > database `pos_inventaris` > tab SQL. Jangan jalankan ulang setelah berhasil.
