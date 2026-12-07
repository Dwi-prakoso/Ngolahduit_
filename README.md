# NgolahDuit

NgolahDuit adalah antarmuka pengelolaan keuangan pribadi berbasis PHP, HTML, CSS, dan JavaScript.
Halaman aplikasi mencakup ringkasan keuangan, pemasukan, pengeluaran, transaksi,
cicilan PayLater, wishlist, serta pengaturan profil dan target keuangan.

Versi saat ini memiliki frontend interaktif dan API PHP/MySQL. Setup awal, profil, dan
pengaturan sudah terhubung ke API. Saat dibuka, aplikasi membaca profil, status setup,
transaksi, kebutuhan rutin, cicilan, dan wishlist dari database.

Editor transaksi, wishlist, dan kewajiban di frontend masih menggunakan perubahan demo
di memori tab. Perubahan dari editor tersebut hilang saat reload dan belum dikirim ke API.
Tidak menggunakan localStorage atau sessionStorage untuk menggantikan database.

## Halaman aplikasi

| Halaman | File | Isi tampilan |
| --- | --- | --- |
| Dashboard | `index.php` | Saldo, target, ringkasan bulanan, transaksi terbaru, dan wishlist. |
| Setup awal | `onboarding.php` | Tujuh bagian pengaturan awal keuangan dan profil. |
| Income | `income.php` | Ringkasan bulanan, grafik sumber, dan transaksi pemasukan. |
| Spending | `spending.php` | Ringkasan bulanan, grafik kategori, dan transaksi pengeluaran. |
| Transactions | `transactions.php` | Pencarian, periode, tambah, edit, dan hapus transaksi demo. |
| PayLater | `paylater.php` | Cicilan, konfirmasi pembayaran demo, dan sisa periode. |
| Wishlist | `wishlist.php` | Filter prioritas, detail, dampak pembelian, dan konfirmasi. |
| Settings | `settings.php` | Profil, target, safety net, kebutuhan rutin, dan kontrol data. |

Setup awal berjalan dalam tujuh langkah dengan progress, Back/Continue, validasi input,
target mingguan otomatis, daftar kebutuhan/cicilan, safety net, dan ringkasan sebelum simpan.
Jika status setup di server belum selesai, aplikasi menampilkan onboarding. Tombol
**Lihat Dashboard** mengirim setup ke API dan baru membuka dashboard setelah server
mengonfirmasi penyimpanan. Jika gagal, input dipertahankan dan kesalahan ditampilkan.
Setelah setup tersimpan, reload atau membuka kembali aplikasi langsung menampilkan
dashboard. Profil dan target mengikuti nilai dari database, bukan nilai awal demo.
File JavaScript memakai versi berdasarkan isi file agar refresh memuat pembaruan modul
secara konsisten, termasuk logika pembacaan profil dan status setup.

Status ini masih memakai profil tunggal yang disediakan backend. Belum ada autentikasi
atau pemisahan akun pengguna pada frontend.

## Status fungsi

- Modal dengan fokus keyboard, tombol Escape, klik backdrop, dan pengembalian fokus.
- Tambah/edit/hapus transaksi, wishlist, cicilan, dan kebutuhan rutin di memori.
- Tab Income/Expense/PayLater serta peringatan pengeluaran dan konfirmasi pembelian.
- Saldo, target, safe money, dan available spending dihitung untuk simulasi UX.
- Pencarian transaksi, filter periode/prioritas, dan grafik kategori dari data demo.
- Sidebar mobile, toast yang bisa ditutup, dan pengaturan profil/target tersimpan.
- Animasi tombol, halaman, modal, progress, grafik, dan angka; mendukung reduced motion.
- Setup awal, profil, dan pengaturan tersimpan melalui API PHP/MySQL.
- Reset data memakai endpoint backend setelah pengguna mengonfirmasi penghapusan.
- Editor transaksi/wishlist/kewajiban masih berupa demo; tidak ada pembayaran sungguhan.
- Impor/ekspor tetap dinonaktifkan.

Perhitungan di JavaScript digunakan untuk tampilan. Validasi penyimpanan setup dan
pengaturan dilakukan kembali oleh backend. `assets/js/account.js` memetakan respons API
ke data tampilan dan menangani timeout, respons tidak valid, serta kesalahan validasi.
Jika data awal gagal dimuat, aplikasi menampilkan tombol **Coba lagi** dan tidak beralih
diam-diam ke data demo kosong.

## Menyiapkan koneksi database

Aktifkan MySQL di XAMPP. Untuk instalasi baru, impor `database/schema.sql`, kemudian
`database/seed.sql` melalui phpMyAdmin. Salin `.env.example` menjadi `.env` jika belum ada,
dan sesuaikan koneksi database lokal. File SQL dan backend menggunakan implementasi yang
sudah tersedia; integrasi frontend tidak mengubah struktur tabel.

Jika menjalankan lewat Apache, gunakan salinan proyek yang sama di `htdocs`. Jika memakai
PHP CLI dari folder proyek, MySQL tetap harus aktif. Alamat API mengikuti lokasi aplikasi,
termasuk ketika proyek berada di subfolder seperti `/ngolahduit/`.

## Menjalankan secara lokal

Gunakan PHP 7.4 atau lebih baru, ekstensi PDO MySQL, MySQL/MariaDB aktif, dan browser.
Aplikasi dapat dijalankan langsung tanpa
Composer, Node.js, instalasi paket, atau proses build.

### Dengan PHP CLI

Jalankan perintah berikut dari folder proyek:

```sh
php -S 127.0.0.1:8080
```

Buka [Dashboard](http://127.0.0.1:8080) atau
[Setup awal](http://127.0.0.1:8080/onboarding.php) di browser.
Tekan `Ctrl+C` pada terminal untuk menghentikan server.

### Dengan XAMPP di Windows

Jika PHP belum tersedia melalui perintah `php`, jalankan dari PowerShell di folder proyek:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8080
```

Sesuaikan lokasi `php.exe` dengan instalasi XAMPP, lalu buka
[Dashboard](http://127.0.0.1:8080).

Untuk memakai Apache XAMPP, letakkan folder proyek di `htdocs`, aktifkan Apache,
pastikan MySQL juga aktif,
lalu buka [NgolahDuit](http://localhost/NgolahDuit/).
Alamat tersebut mengasumsikan nama folder `NgolahDuit` dan port HTTP bawaan.

## Struktur proyek

```text
NgolahDuit/
├── index.php                  Dashboard
├── onboarding.php             Setup awal
├── income.php                 Halaman pemasukan
├── spending.php               Halaman pengeluaran
├── transactions.php           Halaman transaksi
├── paylater.php               Halaman cicilan
├── wishlist.php               Halaman wishlist
├── settings.php               Halaman pengaturan
├── includes/
│   ├── header.php             Metadata, font, stylesheet, dan pembuka layout
│   ├── sidebar.php            Navigasi desktop dan mobile
│   ├── footer.php             Footer dan penutup layout
│   ├── ui.php                 Helper escaping, ikon SVG, tombol, dan field
│   ├── transactions-page.php  Template bersama income, spending, dan transactions
│   ├── transaction-form.php   Template form transaksi
│   ├── modal.php              Dialog bersama
│   └── toast.php              Area notifikasi
├── assets/
│   ├── css/
│   │   ├── style.css          Gaya utama dan komponen
│   │   ├── responsive.css     Penyesuaian ukuran layar
│   │   └── animations.css     Motion dan reduced motion
│   ├── js/
│   │   ├── app.js             Inisialisasi, render, dan aksi halaman
│   │   ├── state.js           Data tampilan dan perubahan editor demo di memori
│   │   ├── account.js         Integrasi setup, profil, dan pengaturan dengan API
│   │   ├── forms.js           Editor dan validasi input
│   │   ├── onboarding.js      Alur setup tujuh langkah
│   │   ├── navigation.js      Navigasi halaman dan menu mobile
│   │   ├── animations.js      Transisi dan perubahan angka
│   │   ├── charts.js          Grafik kategori
│   │   ├── modal.js           Fokus, buka/tutup, dan konfirmasi
│   │   └── toast.js           Notifikasi
│   └── images/
│       ├── money-wallet.png   Ilustrasi dompet
│       └── favicon.ico        Favicon dari repo asli
├── .gitignore                 Pengecualian file lokal
└── README.md                  Panduan proyek
```

## Tampilan

Tampilan menggunakan CSS biasa dengan layout responsif untuk desktop dan mobile.
Ikon SVG dihasilkan oleh helper PHP, sedangkan ilustrasi tersedia di folder aset lokal.
Font DM Sans dan Space Grotesk dimuat dari Google Fonts; browser memakai font pengganti
jika layanan tersebut tidak dapat diakses.
