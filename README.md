# NgolahDuit

NgolahDuit adalah antarmuka pengelolaan keuangan pribadi berbasis PHP, HTML, dan CSS.
Halaman aplikasi mencakup ringkasan keuangan, pemasukan, pengeluaran, transaksi,
cicilan PayLater, wishlist, serta pengaturan profil dan target keuangan.

Versi saat ini berupa **preview frontend**. Navigasi antarhalaman sudah dapat digunakan,
tetapi data belum terhubung ke backend. Angka `Rp0`, ringkasan, dan kondisi kosong
merupakan contoh tampilan, bukan hasil perhitungan dari input pengguna.

## Halaman aplikasi

| Halaman | File | Isi tampilan |
| --- | --- | --- |
| Dashboard | `index.php` | Saldo, target, ringkasan bulanan, transaksi terbaru, dan wishlist. |
| Setup awal | `onboarding.php` | Tujuh bagian pengaturan awal keuangan dan profil. |
| Income | `income.php` | Ringkasan bulanan dan kondisi daftar pemasukan kosong. |
| Spending | `spending.php` | Ringkasan bulanan dan kondisi daftar pengeluaran kosong. |
| Transactions | `transactions.php` | Kondisi daftar transaksi kosong dan contoh form transaksi. |
| PayLater | `paylater.php` | Ringkasan cicilan belum dibayar dan kondisi daftar cicilan kosong. |
| Wishlist | `wishlist.php` | Kondisi wishlist kosong dan tampilan pilihan prioritas. |
| Settings | `settings.php` | Profil, target, safety net, kebutuhan rutin, dan kontrol data. |

Setup awal menampilkan tujuh bagian dalam satu halaman. Tautan langkah, Back, dan Continue
berpindah ke bagian terkait; belum ada proses setup yang menyimpan atau menghitung data.

## Status fungsi

- Navigasi desktop dan mobile, tautan antarhalaman, serta tautan bagian setup dapat digunakan.
- Input profil, nominal, tanggal, dan catatan dapat diisi untuk meninjau tampilan form.
- Input tidak disimpan dan tidak memperbarui angka pada dashboard atau halaman lainnya.
- Tombol tambah, simpan, ekspor, impor, reset data, dan filter prioritas dinonaktifkan.
- Pencarian transaksi dan pilihan periode dinonaktifkan.
- Belum ada login, database, API, penyimpanan browser, atau interaksi JavaScript.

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
│   └── transaction-form.php   Contoh form transaksi
├── assets/
│   ├── css/
│   │   ├── style.css          Gaya utama dan komponen
│   │   └── responsive.css     Penyesuaian ukuran layar
│   └── images/
│       └── money-wallet.png   Ilustrasi dompet dan favicon
├── .gitignore                 Pengecualian file lokal
└── README.md                  Panduan proyek
```

## Tampilan

Tampilan menggunakan CSS biasa dengan layout responsif untuk desktop dan mobile.
Ikon SVG dihasilkan oleh helper PHP, sedangkan ilustrasi tersedia di folder aset lokal.
Font DM Sans dan Space Grotesk dimuat dari Google Fonts; browser memakai font pengganti
jika layanan tersebut tidak dapat diakses.
