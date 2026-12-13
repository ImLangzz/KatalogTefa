# Katalog TEFA

Katalog produk Teaching Factory berbasis Laravel. Pengunjung dapat mencari katalog, pedagang mengajukan lisensi sebelum menerbitkan produk, dan admin mengelola verifikasi serta laporan pengguna.

## Menjalankan aplikasi

1. Pastikan PHP, Composer, Node.js, dan npm tersedia.
2. Salin `.env.example` menjadi `.env`, lalu isi `APP_KEY` dengan `php artisan key:generate`. Isi `TEFA_ADMIN_NAME`, `TEFA_ADMIN_EMAIL`, dan `TEFA_ADMIN_PASSWORD` dengan kredensial admin yang Anda inginkan; kata sandi admin minimal 12 karakter.
3. Jalankan migrasi: `php artisan migrate`.
4. Sinkronkan akun admin dari `.env` dan siapkan data contoh: `php artisan db:seed`. Ulangi perintah ini setelah kredensial admin di `.env` berubah.
5. Buat tautan file publik: `php artisan storage:link`.
6. Pasang aset frontend: `npm install` lalu `npm run build`.
7. Jalankan aplikasi: `composer run dev` atau `php artisan serve`.

## Peran akun

- Pendaftaran publik selalu membuat akun **Pengunjung**.
- Pengunjung dapat mengajukan lisensi pedagang dari dashboard. Produk hanya dapat diterbitkan setelah admin menyetujui lisensi.
- Kredensial admin tersimpan di `.env`; jalankan `php artisan db:seed` agar perubahan kredensial diterapkan ke database.
- Admin dapat menyetujui atau menolak lisensi, mencabut lisensi, meninjau laporan katalog, menyembunyikan produk yang dilaporkan, dan memantau aktivitas.

Foto produk diunggah oleh pedagang dari formulir promosi produk. File gambar hanya menerima JPG, PNG, atau WEBP, maksimal 8 foto dengan ukuran 5 MB per foto.
