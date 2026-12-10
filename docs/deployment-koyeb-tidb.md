# Deployment demo DINEA: Koyeb + TiDB Cloud

Panduan ini menyiapkan aplikasi Laravel sebagai web service berbasis Docker. Koyeb masih menyediakan satu web service gratis per organisasi, dengan batas 512 MB RAM, 0,1 vCPU, dan SSD 2 GB. Instance gratis dapat tidur setelah tidak aktif dan tidak menyediakan volume persisten. Ini cocok untuk demo ringan, bukan jaminan untuk beban produksi.

## Status saat ini

- Aplikasi memakai Dockerfile PHP 8.4 Apache; Koyeb dapat membangun dan menjalankannya sebagai Docker service.
- Container tidak menjalankan seeder; migrasi juga dilewati kecuali variabel opt-in disetel `true`.
- Dashboard backend tetap mengecek data baru melalui polling HTTP; service Reverb/WebSocket belum dijalankan oleh Docker ini.
- Dump yang disiapkan adalah untuk diimpor manual ke database baru `dinea_v2`. Tidak ada perintah di panduan ini yang mengarah ke database `dinea`.
- Email SMTP dan Google OAuth membutuhkan nilai yang dibuat pemilik akun di Google. Jangan simpan nilai tersebut di Git atau kirim melalui chat.
- Koyeb tidak memiliki disk persisten pada paket gratis. Upload lokal, termasuk bukti transfer, dapat hilang saat service dibangun ulang atau filesystem instance diganti. Untuk demo singkat, hindari redeploy selama transaksi aktif; untuk penyimpanan permanen, siapkan object storage S3-compatible dan integrasikan semua disk upload aplikasi sebelum demo panjang.
- Scheduler berjalan sebagai proses latar di container saat instance aktif. Saat Koyeb menidurkan service gratis, tugas berkala seperti pelepasan reservasi kedaluwarsa ikut tertunda sampai service aktif lagi.

## 1. Siapkan repository dan SQL

1. Pastikan perubahan yang ingin dibawa memang sudah direview. Workspace saat ini memiliki banyak perubahan lokal yang belum dikomit; jangan mengirim seluruhnya ke GitHub tanpa memeriksa `git status` dan isi diff.
2. Push kode ke repository GitHub yang dapat diakses Koyeb. Jangan sertakan `.env`, dump database, credential, atau file upload lokal. `database_backup_staging.sql` kini diabaikan oleh Git dan Docker.
3. File SQL siap impor berada di Downloads dengan nama `rrms_novobis_dinea_v2_tidb_ready.sql`. Import dilakukan manual dengan memilih `dinea_v2` sebagai database aktif/target. Jangan menjalankan file ini terhadap `dinea`.
4. Pastikan `dinea_v2` benar-benar database kosong/khusus migrasi sebelum impor. Saya belum mengimpor file atau terhubung ke database mana pun.
5. Setelah impor, migrasi tidak dijalankan otomatis. Audit statis menemukan 35 record migrasi di dump dan semuanya cocok dengan 35 file migrasi project saat ini. Tetap periksa status skema target secara read-only sebelum menyetujui migrasi apa pun.

Jika memakai TiDB Cloud Dedicated, unduh CA khusus cluster dari dialog **Connect**. Untuk Starter/Essential, ikuti nilai TLS yang ditampilkan pada dialog koneksi cluster. CA adalah sertifikat publik, bukan password; gunakan CA resmi cluster dan jangan menggantinya dengan sertifikat acak.

## 2. Buat service Koyeb

1. Buat Web Service dari repository GitHub, pilih **Dockerfile** sebagai builder dan root directory project.
2. Gunakan nama yang tersedia seperti `dinea-novotel-ibis`; nama `dinea` bisa jadi sudah dipakai pengguna lain. Koyeb akan menyediakan subdomain `*.koyeb.app`; periksa ketersediaannya saat membuat service.
3. Set port service ke `8080` (Dockerfile menyesuaikan Apache dengan variabel `PORT`).
4. Tambahkan variabel berikut pada tab **Environment variables**. Tandai semua nilai rahasia sebagai secret. Isikan host, user, dan endpoint hanya dari panel TiDB/Google/Gmail milik Anda.

```dotenv
APP_NAME="DINEA – Dining Experience"
APP_ENV=production
APP_DEBUG=false
APP_KEY=<buat sendiri dengan php artisan key:generate --show; masukkan langsung sebagai secret>
APP_URL=https://<subdomain-koyeb-anda>
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=<endpoint TiDB Cloud>
DB_PORT=<port dari dialog Connect>
DB_DATABASE=dinea_v2
DB_USERNAME=<user khusus aplikasi dengan akses hanya ke dinea_v2>
DB_PASSWORD=<secret TiDB>
DB_SSL_REQUIRED=true
MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true
MYSQL_ATTR_SSL_CA=<path CA resmi yang tersedia di container>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
DEPLOY_RUN_MIGRATIONS=false

MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=<akun Gmail pengirim yang Anda siapkan>
MAIL_PASSWORD=<Google App Password sebagai secret>
MAIL_FROM_ADDRESS=<akun Gmail yang sama>
MAIL_FROM_NAME="DINEA – Dining Experience"
MAIL_DEMO_MODE=false
MAIL_DEMO_RECIPIENT=

GOOGLE_CLIENT_ID=<OAuth client ID>
GOOGLE_CLIENT_SECRET=<OAuth client secret sebagai secret>
GOOGLE_REDIRECT_URI=https://<subdomain-koyeb-anda>/auth/google/callback
```

`MYSQL_ATTR_SSL_CA` harus berupa path file di dalam container. Sertifikat CA Dedicated perlu ditambahkan ke image/repository pada path yang Anda pilih (sertifikat publik boleh dibagikan, private key/password tidak). Untuk Starter/Essential gunakan metode dan CA yang didokumentasikan oleh TiDB Cloud untuk cluster Anda. Jangan menebak host, port, CA, atau kredensial.

Untuk `APP_KEY`, jalankan `php artisan key:generate --show` secara lokal dan tempel hasilnya langsung pada field secret Koyeb. Jangan kirim nilainya di chat dan jangan commit ke file contoh.

## 3. Siapkan SMTP Gmail

1. Aktifkan 2-Step Verification pada akun pengirim.
2. Buat App Password dari pengaturan Google Account. Jika menu App Passwords tidak tersedia, akun/organisasi tersebut tidak mengizinkannya; gunakan SMTP relay/provider resmi yang disetujui pemilik email.
3. Masukkan App Password langsung ke `MAIL_PASSWORD` sebagai secret di Koyeb. Jangan gunakan password login Gmail.
4. Gunakan `MAIL_DEMO_MODE=false` agar pesan dikirim ke email pelanggan sebenarnya, bukan dipaksa ke satu penerima demo.

## 4. Siapkan Google OAuth

Pada Google Cloud Console, buat OAuth Client ID bertipe **Web application**. Tambahkan domain demo sebagai Authorized JavaScript origin dan URL berikut sebagai Authorized redirect URI:

```text
https://<subdomain-koyeb-anda>/auth/google/callback
```

Salin Client ID dan Secret langsung ke variabel Koyeb. Redirect URI harus cocok persis dengan URL aktual, termasuk HTTPS, path, dan slash.

## 5. Setelah deploy

1. Tunggu deployment sukses, lalu buka URL Koyeb dari halaman service.
2. Periksa log startup. Baris startup seharusnya menunjukkan migrasi dan seeder dilewati.
3. Periksa halaman publik, login Google, alur reservasi, email pelanggan, dan verifikasi Finance memakai data demo yang aman.
4. Jangan memverifikasi upload bukti transfer sebagai tahan redeploy: file saat ini disimpan pada disk lokal dan paket Koyeb gratis tidak memiliki volume persisten.
5. Bila aplikasi gagal karena kolom/tabel belum ada, hentikan pengujian dan periksa `php artisan migrate:status` terhadap `dinea_v2`. Jangan menyalakan `DEPLOY_RUN_MIGRATIONS` sebelum daftar migrasi dan dampaknya ditinjau serta mendapat persetujuan.

## Batas akses dan keamanan demo

- TiDB Cloud hanya boleh berisi data demo; gunakan user database khusus dengan hak hanya ke `dinea_v2`.
- Untuk koneksi publik TiDB, atur allowlist sesuai pilihan provider. Jangan membuka akses lebih luas dari yang diperlukan; paket hosting gratis dapat tidak menyediakan alamat egress statis.
- Koyeb Free dibatasi sumber daya dan dapat mengalami cold start. Pastikan akun dan biaya/limit provider tetap terpantau.
- Sebelum memakai transaksi sungguhan, ganti demo dengan domain, penyimpanan file persisten, SMTP yang diizinkan, backup terjadwal, dan aturan jaringan produksi.
