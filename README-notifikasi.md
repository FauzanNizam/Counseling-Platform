# Fitur Notifikasi Ngobrol.in

Dokumen ini menjelaskan cara menyiapkan, mencoba, dan mengirim perubahan fitur notifikasi.

## Fitur

- Notifikasi tersimpan di database dan tampil pada ikon lonceng serta halaman **Notifikasi**.
- Penerima dapat membuka tujuan notifikasi melalui tombol **Lihat**.
- Notifikasi berlabel **Belum dibaca** sampai tombol **Lihat** ditekan. Setelah dibuka, statusnya otomatis menjadi **Sudah dibaca**.
- Email dikirim melalui SMTP ke alamat penerima yang tersimpan di tabel `users`. Membaca email tidak mengubah status baca di website.
- Jika SMTP belum dikonfigurasi atau pengiriman email gagal, penyimpanan notifikasi website tetap berjalan.

## Aksi yang menghasilkan notifikasi

| Aksi | Penerima |
|---|---|
| Klien mengajukan booking | Psikolog yang dipilih |
| Klien membatalkan booking | Psikolog terkait |
| Psikolog mengubah status konsultasi | Klien terkait |
| Psikolog menyimpan atau memperbarui link meeting | Klien terkait |
| Klien mengunggah bukti pembayaran | Admin aktif |
| Admin menyetujui atau menolak pembayaran | Klien terkait |

## Persiapan database

Gunakan database aplikasi yang dipilih melalui `database.default.database` di file `.env`.

1. Buat cadangan database sebelum mengubah skema.
2. Periksa apakah tabel `notifications` sudah ada.
3. Jika belum ada, impor `database/notifications.sql` ke database aktif lewat phpMyAdmin. Jangan mengimpor ulang dump database lama hanya untuk menambahkan tabel ini.
4. Pastikan tabel `users` memiliki primary key `id_user` bertipe unsigned, karena tabel notifikasi merujuk kolom tersebut.

> `database/counseling_platform.sql` juga memuat skema tabel `notifications` untuk instalasi baru.

## Konfigurasi email SMTP

Salin pengaturan contoh dari `database/email-smtp.example.env` ke file `.env` di root proyek, lalu isi data akun pengirim. Contoh Gmail:

```ini
email.protocol = smtp
email.fromEmail = akunpengirim@gmail.com
email.fromName = Ngobrol.in
email.SMTPHost = smtp.gmail.com
email.SMTPUser = akunpengirim@gmail.com
email.SMTPPass = APP_PASSWORD_GMAIL
email.SMTPPort = 587
email.SMTPCrypto = tls
email.SMTPTimeout = 10
```

Untuk Gmail, gunakan App Password (bukan password Gmail biasa) dan aktifkan Verifikasi 2 Langkah terlebih dahulu. Jangan memasukkan kredensial asli ke file contoh, README, commit, atau pull request. File `.env` lokal berisi rahasia dan tidak boleh dikirim ke GitHub.

Setelah mengubah `.env`, hentikan dan jalankan ulang server CodeIgniter agar konfigurasi baru terbaca.

## Langkah uji manual

Gunakan akun uji untuk klien, psikolog, dan admin. Uji setiap notifikasi dengan login bergantian sebagai pengirim dan penerima.

1. Klien membuat booking. Login sebagai psikolog dan periksa notifikasi di ikon lonceng/halaman Notifikasi serta email psikolog.
2. Psikolog mengubah status booking. Login sebagai klien dan periksa notifikasi serta email klien.
3. Untuk booking online yang dikonfirmasi atau berlangsung, psikolog menyimpan link Google Meet/Zoom. Login sebagai klien; buka notifikasi lalu gunakan **Gabung Meeting** di panel konsultasi berikutnya pada dashboard.
4. Klien mengunggah bukti pembayaran. Login sebagai admin dan periksa notifikasi serta email admin.
5. Admin menyetujui atau menolak pembayaran. Login sebagai klien dan periksa notifikasi serta email.
6. Klien membatalkan booking yang memenuhi aturan pembatalan. Login sebagai psikolog dan periksa notifikasi.
7. Pastikan notifikasi baru berlabel **Belum dibaca**. Tekan **Lihat** dan pastikan status berubah menjadi **Sudah dibaca**.
8. Jika email tidak masuk, cek alamat penerima, konfigurasi SMTP, folder Spam, dan log aplikasi.

Hasil tiap langkah dapat dicatat sebagai **Berhasil/Gagal**. Pengujian email memerlukan SMTP yang valid; pengujian tampilan website tidak.

## Lokasi kode utama

- `app/Config/Routes.php` — rute daftar, buka, dan penandaan baca.
- `app/Modules/Shared/Controllers/Notifications.php` — halaman notifikasi dan alur membuka item.
- `app/Modules/Shared/Models/NotificationModel.php` — penyimpanan, status baca, serta pengiriman email.
- `app/Modules/Shared/Libraries/NotificationEmailService.php` — pengiriman email melalui konfigurasi CodeIgniter.
- `app/Modules/Shared/Views/notifications/index.php` — daftar notifikasi dan label status baca.
- `app/Modules/Shared/Views/partials/workspace/notification_bell.php` — ikon lonceng dan jumlah belum dibaca.
- `database/notifications.sql` — skema tambahan tabel notifikasi.

## Mengirim perubahan ke GitHub kelompok

Kerjakan pada branch fitur, bukan `main`. Dari status lokal proyek saat dokumentasi ini dibuat, branch aktif adalah `notifikasi`.

1. Buka Terminal Laragon atau terminal yang mengenali Git, lalu pindah ke folder proyek:

   ```powershell
   cd "D:\Kuliah\Semester 5\Rekayasa Perangkat Lunak\Counseling-Platform"
   git branch --show-current
   git status
   ```

2. Pastikan branch yang aktif `notifikasi`. Perubahan seeder demo `app/Database/Seeds/PsychologistSeeder.php` terlihat sebagai file untracked dan terpisah dari fitur ini; jangan ikut menambahkannya kecuali memang ingin mengirim seeder tersebut.

3. Stage file fitur secara eksplisit:

   ```powershell
   git add README-notifikasi.md app/Config/Routes.php app/Modules/Admin/Controllers/Consultations.php app/Modules/Client/Controllers/Jadwal.php app/Modules/Client/Controllers/Konsultasi.php app/Modules/Client/Controllers/Pembayaran.php app/Modules/Client/Views/dashboard.php app/Modules/Psychologist/Controllers/Consultations.php app/Modules/Shared/Controllers/Notifications.php app/Modules/Shared/Libraries/NotificationEmailService.php app/Modules/Shared/Models/NotificationModel.php app/Modules/Shared/Views/notifications/index.php app/Modules/Shared/Views/partials/workspace/notification_bell.php app/Modules/Shared/Views/layouts/client.php app/Modules/Shared/Views/partials/workspace/topbar.php database/counseling_platform.sql database/email-smtp.example.env database/notifications.sql
   ```

4. Tinjau file yang akan dikirim. Pastikan `.env` dan App Password tidak masuk staging:

   ```powershell
   git status
   git diff --cached --stat
   git diff --cached
   ```

5. Buat commit lalu push branch fitur:

   ```powershell
   git commit -m "feat: add in-app and email notifications"
   git push -u origin notifikasi
   ```

6. Di GitHub, buat Pull Request dari `notifikasi` ke branch tujuan kelompok (biasanya `main`, atau sesuai kesepakatan tim). Minta anggota kelompok meninjau PR sebelum perubahan digabungkan.

Jika `git push` ditolak karena remote lebih baru, jangan paksa dengan `--force`. Ambil pembaruan branch dengan arahan tim, selesaikan konflik bila ada, lalu push lagi.
