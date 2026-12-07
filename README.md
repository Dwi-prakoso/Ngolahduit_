# NgolahDuit

NgolahDuit adalah antarmuka pengelolaan keuangan pribadi berbasis PHP, HTML, CSS, dan JavaScript.
Halaman aplikasi mencakup ringkasan keuangan, pemasukan, pengeluaran, transaksi,
cicilan PayLater, wishlist, serta pengaturan profil dan target keuangan.

Versi saat ini memiliki frontend interaktif dan API PHP/MySQL. Setup awal, profil,
pengaturan, transaksi, kebutuhan rutin, cicilan, dan wishlist sudah terhubung ke API.
Saat dibuka, aplikasi membaca seluruh data tampilan dari database.

Tambah, edit, dan hapus catatan dikirim ke endpoint backend. Tampilan diperbarui setelah
server mengonfirmasi penyimpanan; data tetap tersedia setelah reload. Kategori pilihan
dibaca dari tabel `categories`. Memilih kategori transaksi tidak membuat kategori baru.
Data keuangan tetap berasal dari database. sessionStorage hanya mengingat konfirmasi
peringatan pengeluaran selama sesi tab, bukan menyimpan catatan keuangan.

## Halaman aplikasi

| Halaman | File | Isi tampilan |
| --- | --- | --- |
| Dashboard | `app/pages/dashboard.php` | Saldo, target, ringkasan bulanan, transaksi terbaru, dan wishlist. |
| Setup awal | `app/pages/onboarding.php` | Tujuh bagian pengaturan awal keuangan dan profil. |
| Income | `app/pages/income.php` | Ringkasan bulanan, grafik sumber, dan transaksi pemasukan. |
| Spending | `app/pages/spending.php` | Ringkasan bulanan, grafik kategori, dan transaksi pengeluaran. |
| Transactions | `app/pages/transactions.php` | Pencarian, periode, tambah, edit, dan hapus transaksi. |
| PayLater | `app/pages/paylater.php` | Cicilan, pencatatan pembayaran, dan sisa periode. |
| Wishlist | `app/pages/wishlist.php` | Filter prioritas, detail, dampak pembelian, dan konfirmasi. |
| Settings | `app/pages/settings.php` | Profil, target, safety net, kebutuhan rutin, dan kontrol data. |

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
- Tambah/edit/hapus transaksi, wishlist, cicilan, dan kebutuhan rutin melalui API.
- Tab Income/Expense/PayLater serta peringatan pengeluaran dan konfirmasi pembelian.
- Saldo, target, safe money, dan available spending dihitung untuk simulasi UX.
- Pencarian transaksi, filter periode/prioritas, dan grafik kategori dari data tersimpan.
- Sidebar mobile, toast yang bisa ditutup, dan pengaturan profil/target tersimpan.
- Animasi tombol, halaman, modal, progress, grafik, dan angka; mendukung reduced motion.
- Setup awal, profil, dan pengaturan tersimpan melalui API PHP/MySQL.
- Reset data memakai endpoint backend setelah pengguna mengonfirmasi penghapusan.
- Pembayaran cicilan dan pembelian wishlist memakai endpoint khusus yang juga mencatat
  pengeluaran. Aplikasi hanya melakukan pencatatan; tidak ada transfer uang sungguhan.
- Impor/ekspor belum tersedia.

Perhitungan di JavaScript digunakan untuk tampilan. Validasi penyimpanan setup dan
pengaturan maupun catatan keuangan dilakukan kembali oleh backend. `public/assets/js/core/account.js`
memetakan respons API ke data tampilan dan menangani timeout serta kesalahan validasi.
Form tidak ditutup jika penyimpanan ditolak. Tombol dikunci selama request berlangsung.
Jika penyimpanan sukses tetapi pembacaan ulang gagal, aplikasi meminta pemuatan ulang
data tanpa mengirim operasi simpan yang sama lagi. Koneksi terputus saat menulis meminta
reload sebelum mencoba lagi karena status penyimpanan belum dapat dipastikan.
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
php -S 127.0.0.1:8080 -t public
```

Buka [Dashboard](http://127.0.0.1:8080) atau
[Setup awal](http://127.0.0.1:8080/index.php?page=onboarding) di browser.
Tekan `Ctrl+C` pada terminal untuk menghentikan server.

### Dengan XAMPP di Windows

Jika PHP belum tersedia melalui perintah `php`, jalankan dari PowerShell di folder proyek:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8080 -t public
```

Sesuaikan lokasi `php.exe` dengan instalasi XAMPP, lalu buka
[Dashboard](http://127.0.0.1:8080).

Untuk memakai Apache XAMPP, letakkan folder proyek di `htdocs`, aktifkan Apache,
pastikan MySQL juga aktif,
lalu buka [NgolahDuit](http://localhost/ngolahduit/public/).
Alamat tersebut mengasumsikan nama folder `ngolahduit` dan port HTTP bawaan.
Alamat lama `http://localhost/ngolahduit/` dialihkan oleh `index.php` di root.
Halaman memakai `index.php?page=income` dan nama halaman lain yang terdaftar di
`routes/web.php`, sehingga tidak memerlukan `.htaccess` atau URL rewrite.

Untuk virtual host atau hosting, arahkan DocumentRoot langsung ke folder `public/`
agar folder aplikasi, konfigurasi, dan database berada di luar root browser.
`api.php` di root dipertahankan untuk kompatibilitas; frontend memakai `public/api.php`.
Keduanya memanggil `routes/api.php` yang sama. Bookmark langsung ke halaman lama seperti
`income.php` perlu diganti menjadi `public/index.php?page=income`.

## Struktur proyek

```text
NgolahDuit/
├── public/                     Root browser dan aset publik
│   ├── index.php               Pintu masuk halaman
│   ├── api.php                 Pintu masuk API yang sudah tersedia
│   └── assets/
│       ├── css/                Style, responsive, dan animasi
│       ├── images/             Ilustrasi dan favicon
│       └── js/
│           ├── app.js          Inisialisasi dan render aplikasi
│           ├── core/           account.js, state.js, navigation.js
│           ├── components/     forms.js, modal.js, toast.js, charts.js, animations.js
│           └── pages/          onboarding.js
├── app/
│   ├── pages/                  Dashboard, onboarding, income, spending,
│   │                           transactions, paylater, wishlist, dan settings
│   └── includes/               Header, sidebar, footer, helper UI, dan template bersama
├── server/                     Backend yang sudah tersedia
│   ├── controllers/
│   ├── services/
│   ├── repositories/
│   └── helpers/
├── routes/
│   ├── web.php                 Daftar halaman yang boleh ditampilkan
│   └── api.php                 Routing API yang sudah tersedia
├── config/
│   └── database.php            Koneksi database
├── database/
│   ├── schema.sql              Struktur database yang sudah tersedia
│   └── seed.sql                Data awal yang sudah tersedia
├── index.php                   Pengalihan alamat XAMPP lama ke public/
├── api.php                     Kompatibilitas endpoint API lama
├── .env.example
├── .gitignore
└── README.md
```

## Tampilan

Tampilan menggunakan CSS biasa dengan layout responsif untuk desktop dan mobile.
Ikon SVG dihasilkan oleh helper PHP, sedangkan ilustrasi tersedia di folder aset lokal.
Font DM Sans dan Space Grotesk dimuat dari Google Fonts; browser memakai font pengganti
jika layanan tersebut tidak dapat diakses.
