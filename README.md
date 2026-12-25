# dayflow-app

**Your Life, In Better Flow.**

Dayflow membantu Anda mengatur bagian penting dari kehidupan sehari-hari dalam satu tempat. Melalui satu halaman utama, Anda bisa melihat pekerjaan yang perlu diselesaikan, keuangan, catatan, proyek, dan tagihan berulang.

## Yang bisa Anda lakukan

- **Melihat ringkasan harian** seperti tugas yang jatuh tempo, proyek aktif, pengeluaran, dan tagihan yang akan datang.
- **Mencatat keuangan** dengan pemasukan, pengeluaran, kategori, dan batas anggaran bulanan.
- **Menyimpan catatan** berdasarkan kategori atau tanda, termasuk tautan yang ingin disimpan.
- **Mengatur proyek dan tugas** serta melihat perkembangannya dari belum dikerjakan sampai selesai.
- **Mencatat langganan** beserta biaya dan tanggal pembayaran berikutnya.
- **Menerima pengingat di ponsel** untuk tugas, perpanjangan langganan, tenggat proyek, dan anggaran yang perlu perhatian, lewat lonceng notifikasi di aplikasi maupun notifikasi push saat aplikasi ditutup.
- **Mengikuti tur singkat** saat pertama kali memakai akun baru: panduan bertahap menyorot menu utama dan tombol Create di dashboard.
- **Menyesuaikan tampilan** dengan mode terang/gelap, pilihan bahasa English/Bahasa Indonesia, serta animasi yang nyaman di desktop maupun ponsel.

## Bantuan kata sandi

- User ID admin diatur lewat environment variable `DAYFLOW_PASSWORD_RESET_ADMIN_IDS` (pisahkan dengan koma jika lebih dari satu); jangan menjadikan akses admin bergantung pada nilai yang dikirim dari browser.
- Admin dapat membuka **Settings → Password assistance**, memasukkan email akun yang meminta bantuan, lalu membuat password sementara acak yang hanya ditampilkan satu kali.
- User masuk dengan password sementara dan langsung diarahkan ke **Settings → kartu Ubah kata sandi**. Password sementara diisi sebagai kata sandi saat ini, lalu user membuat dan mengonfirmasi kata sandi baru. Setelah disimpan, user dapat login memakai kata sandi barunya. Bagikan password sementara lewat kanal pribadi.

Dayflow dibuat untuk penggunaan pribadi dengan tampilan yang sederhana dan nyaman di berbagai ukuran layar. Aplikasi juga bisa dipasang ke layar utama ponsel sebagai PWA. Nilai uang ditampilkan dalam rupiah dan waktu mengikuti zona Asia/Jakarta.

## Pengingat & notifikasi ponsel

- Daftar pengingat muncul di ikon **lonceng** pada bilah atas; pengaturan perangkat dan kategori pengingat ada di **Settings → Reminders & notifications** (`/settings#notifications`).
- Sumber pengingat dihitung otomatis dari data yang sudah ada: tugas (terlambat, hari ini, atau dalam 3 hari ke depan), langganan aktif yang jatuh tempo, tenggat proyek aktif, serta anggaran bulan berjalan yang mencapai 80% atau melebihi batas.
- Satu kali pengiriman mengirim maksimal 5 notifikasi push per pengguna (bisa diatur lewat `REMINDER_MAX_PUSHES_PER_RUN`); sisanya dikirim pada putaran berikutnya agar ponsel tidak dibanjiri notifikasi sekaligus.
- Pengiriman push memakai Web Push (VAPID) dengan paket `minishlink/web-push`. Kunci dibuat dengan `php artisan webpush:keys` lalu disimpan sebagai `WEBPUSH_VAPID_PUBLIC_KEY`, `WEBPUSH_VAPID_PRIVATE_KEY`, dan `WEBPUSH_VAPID_SUBJECT` di `.env` (jangan di-commit).
- Secara lokal, `composer run dev` menjalankan scheduler yang memicu `php artisan reminders:dispatch` setiap 15 menit. Perintah manual: `php artisan reminders:dispatch --dry-run` atau `--user=ID`.
- Push di ponsel membutuhkan HTTPS (kecuali `localhost`). Untuk menguji dari ponsel di jaringan lokal, gunakan tunnel HTTPS atau URL production.
- **Production sudah aktif** di <https://dayflow-app-alpha.vercel.app>: migration production sudah dijalankan, environment variable `WEBPUSH_VAPID_*`, `REMINDER_UPCOMING_DAYS`, `CRON_SECRET`, dan `DAYFLOW_PASSWORD_RESET_ADMIN_IDS` sudah diset di Vercel, serta `vercel.json` menjadwalkan Vercel Schedule `dispatch-reminders` setiap 15 menit ke `POST /cron/reminders` (dilindungi header `Authorization: Bearer <CRON_SECRET>`).

## Deploy production

Production berjalan di Vercel Hobby dengan database TiDB Cloud Starter (MySQL-compatible):

- URL: <https://dayflow-app-alpha.vercel.app>
- Health check: <https://dayflow-app-alpha.vercel.app/up>

Setelah update kode di lokal:

1. Jalankan pengecekan lokal, misalnya `php artisan test` dan `vendor\bin\pint --test`.
2. Commit dan push ke GitHub:

   ```powershell
   git add .
   git commit -m "Update ..."
   git push origin main
   ```

3. Jika ada migration baru, jalankan migrasi ke database production secara manual dengan environment production yang sudah dimuat di terminal. Jangan gunakan `migrate:fresh`, `migrate:reset`, atau `db:wipe`.
4. Deploy production dari terminal VS Code:

   ```powershell
   npx --yes vercel@latest deploy --prod --yes
   ```

5. Cek <https://dayflow-app-alpha.vercel.app/up> dan lakukan login untuk verifikasi.

Catatan:

- Integrasi GitHub Vercel belum terhubung, sehingga saat ini `git push` **belum** otomatis men-deploy. Deploy dilakukan dengan perintah `vercel deploy --prod` di atas.
- Untuk mengaktifkan push-to-deploy, pasang GitHub App Vercel di <https://github.com/apps/vercel>, hubungkan repository `Hilmi85/dayflow-app` ke project Vercel `dayflow-app`, lalu push ke branch `main`.
- `npx vercel deploy` tanpa `--prod` hanya membuat preview deployment.
- Perubahan Environment Variables di Vercel memerlukan deploy ulang agar berlaku.
- Migrasi database tidak berjalan otomatis saat deploy. File `.env`, `.env.vercel.local`, `.env.local`, dan `.vercel` tidak boleh di-commit.
