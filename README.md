# NgolahDuit

NgolahDuit adalah antarmuka pengelolaan keuangan pribadi berbasis PHP, HTML, CSS, dan JavaScript.
Halaman aplikasi mencakup ringkasan keuangan, pemasukan, pengeluaran, transaksi,
cicilan PayLater, wishlist, serta pengaturan profil dan target keuangan.

Versi saat ini berupa **demo frontend interaktif**, mengikuti tampilan dan alur UX repo
[NgolahDuit asli](https://github.com/Dwi-prakoso/NgolahDuit). Data belum terhubung ke backend.
Perubahan hanya berada di memori tab browser dan hilang saat reload, tab ditutup, atau
halaman dibuka langsung di tab lain. Tidak memakai localStorage, sessionStorage, cookie,
session PHP, atau database. Navigasi internal tanpa reload mempertahankan data demo.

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
target mingguan otomatis, daftar kebutuhan/cicilan, safety net, dan ringkasan demo.
Saat aplikasi dibuka, halaman onboarding tampil otomatis sebelum dashboard, termasuk
jika pengguna membuka URL halaman lain langsung. Setelah setup selesai, navigasi aplikasi
terbuka. Reload atau reset mengembalikan pengguna ke onboarding karena data belum disimpan.

## Status fungsi

- Modal dengan fokus keyboard, tombol Escape, klik backdrop, dan pengembalian fokus.
- Tambah/edit/hapus transaksi, wishlist, cicilan, dan kebutuhan rutin di memori.
- Tab Income/Expense/PayLater serta peringatan pengeluaran dan konfirmasi pembelian.
- Saldo, target, safe money, dan available spending dihitung untuk simulasi UX.
- Pencarian transaksi, filter periode/prioritas, dan grafik kategori dari data demo.
- Sidebar mobile, toast yang bisa ditutup, dan pengaturan profil/target demo.
- Animasi tombol, halaman, modal, progress, grafik, dan angka; mendukung reduced motion.
- Reload memulai demo kosong. Tidak ada penyimpanan permanen atau pembayaran sungguhan.
- Impor/ekspor tetap dinonaktifkan; backend dan integrasi API belum dibuat.

Perhitungan dan validasi di JavaScript hanya untuk demo. Backend nantinya harus menghitung
ulang dan memvalidasi data sebelum menyimpan. `fetch()` pada navigasi hanya membaca halaman
PHP untuk transisi tanpa reload; tidak mengirim form atau memanggil endpoint API.

## Menjalankan secara lokal

Gunakan PHP 7.4 atau lebih baru dan browser. Aplikasi dapat dijalankan langsung tanpa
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
│   │   ├── state.js           Data demo sementara di memori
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
