# dayflow-app

**Your Life, In Better Flow.**

Dayflow membantu Anda mengatur bagian penting dari kehidupan sehari-hari dalam satu tempat. Melalui satu halaman utama, Anda bisa melihat pekerjaan yang perlu diselesaikan, keuangan, catatan, proyek, dan tagihan berulang.

## Yang bisa Anda lakukan

- **Melihat ringkasan harian** seperti tugas yang jatuh tempo, proyek aktif, pengeluaran, dan tagihan yang akan datang.
- **Mencatat keuangan** dengan pemasukan, pengeluaran, kategori, dan batas anggaran bulanan.
- **Menyimpan catatan** berdasarkan kategori atau tanda, termasuk tautan yang ingin disimpan.
- **Mengatur proyek dan tugas** serta melihat perkembangannya dari belum dikerjakan sampai selesai.
- **Mencatat langganan** beserta biaya dan tanggal pembayaran berikutnya.

Dayflow dibuat untuk penggunaan pribadi dengan tampilan yang sederhana dan nyaman di berbagai ukuran layar. Nilai uang ditampilkan dalam rupiah dan waktu mengikuti zona Asia/Jakarta.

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
