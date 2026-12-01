#  NgolahDuit

**NgolahDuit** adalah aplikasi manajemen keuangan pribadi berbasis web yang membantu pengguna mengatur pemasukan, pengeluaran, transaksi, paylater, dan wishlist dengan lebih mudah.

##  Fitur

- 📊 Budgeting pemasukan dan pengeluaran
- 💸 Catatan transaksi keuangan
- 🧾 Pengelolaan paylater
- 🎯 Wishlist tabungan atau keinginan
- ⚙️ Pengaturan akun dan preferensi
- 📱 Tampilan responsif untuk berbagai perangkat

##  Teknologi

- PHP Native
- HTML
- CSS
- JavaScript
- JSON untuk data mock selama backend belum tersedia

## 📁 Struktur Folder

```text
NgolahDuit/
├── assets/          # File CSS, JavaScript, gambar, dan ikon
├── includes/        # Komponen dan fungsi pendukung
├── mocks/           # Data mock dalam format JSON
├── index.php        # Halaman utama
├── onboarding.php   # Halaman awal pengguna
├── income.php       # Pencatatan pemasukan
├── spending.php     # Pencatatan pengeluaran
├── transactions.php # Riwayat transaksi
├── paylater.php     # Pengelolaan paylater
├── wishlist.php     # Wishlist pengguna
└── settings.php     # Pengaturan aplikasi
```

##  Cara Menjalankan

### Persyaratan

- XAMPP atau web server dengan Apache dan PHP
- Browser modern

### Langkah instalasi

1. Clone repository ini:

   ```bash
   git clone https://github.com/Dwi-prakoso/Ngolahduit_.git
   ```

2. Pindahkan atau clone folder proyek ke direktori server lokal, misalnya:

   ```text
   C:/xampp/htdocs/NgolahDuit/
   ```

3. Jalankan **Apache** melalui XAMPP.

4. Buka aplikasi di browser:

   ```text
   http://localhost/NgolahDuit/
   ```

> Sesuaikan nama folder pada URL jika folder project Anda berbeda.

##  Pembagian Tugas Tim

### Frontend

| Anggota | Tanggung Jawab |
|---|---|
| Person 1 | Menyusun dan menjaga keseluruhan style UI, layout, warna, tipografi, komponen visual, responsive design, dan animasi. |
| Person 2 | Menerapkan style yang disiapkan Person 1 ke seluruh halaman dan menjaga konsistensi tampilan. |
| Person 3 | Menghubungkan interaksi frontend dengan backend PHP, termasuk form, request data, dan respons backend. |

### Backend

| Anggota | Tanggung Jawab |
|---|---|
| Person 4 | Menangani logika backend utama untuk pemasukan, pengeluaran, transaksi, paylater, wishlist, dan pengolahan data. |
| Person 5 | Menangani struktur database, validasi input, autentikasi/sesi, keamanan dasar, serta pengujian endpoint dan proses backend. |

**Koordinasi backend:** Person 4 dan Person 5 perlu menyepakati format data, struktur tabel/database, nama fungsi, dan kontrak komunikasi sebelum integrasi dengan Person 3.

## 🧭 Alur Pengembangan

1. Jangan melakukan perubahan langsung pada branch `main`.
2. Buat branch sesuai pekerjaan, contohnya:

   ```text
   frontend/style
   frontend/integration
   backend/transactions
   ```

3. Gunakan pesan commit yang jelas, misalnya:

   ```bash
   git commit -m "feat: add income form"
   git commit -m "fix: validate transaction amount"
   ```

4. Buat Pull Request ke branch `main` setelah pekerjaan selesai.
5. Minta minimal satu anggota tim untuk melakukan review.
6. Selesaikan konflik dan uji aplikasi sebelum melakukan merge.

##  Aturan Pengerjaan

- Kerjakan bagian sesuai tanggung jawab masing-masing.
- Jangan mengubah file milik anggota lain tanpa koordinasi.
- Person 1 menjadi acuan utama untuk keputusan visual dan style.
- Person 2 harus mengoordinasikan perubahan desain dengan Person 1.
- Person 3 harus berkoordinasi dengan Person 4 dan Person 5 mengenai format request serta response.
- Person 4 dan Person 5 wajib memberi tahu Person 3 jika ada perubahan struktur data atau proses backend.
- Gunakan nama file, variabel, fungsi, dan komponen yang jelas serta konsisten.
- Jangan mengunggah password, API key, file `.env`, atau data pribadi.
- Uji seluruh perubahan sebelum membuat Pull Request.

## 📄 Lisensi

Project ini dibuat untuk keperluan pembelajaran dan pengembangantugas akhir pemrograman web
