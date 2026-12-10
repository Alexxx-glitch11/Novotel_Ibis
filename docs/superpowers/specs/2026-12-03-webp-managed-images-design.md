# Gambar Hero, Kartu, dan Outlet dalam WebP

## Intent

Admin dan Manager mengelola gambar hero, kartu promosi/event, dan foto outlet dari backend. Gambar hasil unggahan disimpan sebagai WebP agar lebih ringan. Pengguna akan mengunggah foto baru secara manual setelah foto lama dihapus.

## Goals

- Hilangkan gambar hero dan kartu outlet yang dikunci di template/kode. Hero memakai slide aktif dari pengaturan Admin/Manager.
- Tampilkan gambar hero pertama yang aktif langsung saat halaman dimuat; slide berikutnya tetap dapat dimuat bertahap.
- Simpan gambar outlet pada data outlet agar kartu outlet pelanggan mengikuti foto yang diatur backend.
- Terima JPG/JPEG, PNG, dan WebP; konversikan hasilnya ke WebP menggunakan GD yang tersedia di server.
- Pertahankan video hero tanpa konversi.
- Admin dapat menambah/mengubah gambar outlet. Manager dapat menambah/mengubah gambar hanya untuk outlet dalam cakupan aksesnya.
- Hapus gambar lama dalam cakupan hero, kartu promosi/event, dan outlet serta kosongkan referensinya. Data konten dan reservasi tetap disimpan.
- Jika gambar baru belum diunggah, tampilkan placeholder berwarna brand yang rapi.

## Non-goals

- Mengubah gambar menu, logo, denah, avatar, atau bukti transfer.
- Menambahkan hak Manager untuk membuat atau menghapus outlet.
- Mengonversi video atau mengubah alur publikasi konten.

## Approaches

1. **Gambar lama dipertahankan dan hanya upload baru dikonversi.** Perubahan paling kecil, tetapi gambar lama masih tersaji dalam format lama dan hero masih butuh sumber awal.
2. **Hapus gambar lama pada cakupan yang diminta, lalu kelola semua gambar dari backend.** Ini yang dipilih pengguna. Setelah perubahan, Admin/Manager perlu mengunggah gambar baru; sementara itu situs memakai placeholder agar tidak tampak kosong.

## Design

- Gunakan layanan konversi gambar bersama untuk upload hero dan gambar outlet-content agar Admin dan Manager menghasilkan format/path yang sama.
- Tambahkan path gambar nullable pada outlet dan sambungkan form Admin serta form Manager yang dibatasi `OutletAccess`.
- Ubah kartu outlet di halaman pelanggan agar membaca data outlet beserta path gambar dari database.
- Hapus fallback hero FE1–IK3 dari runtime dan gunakan slide aktif yang tersimpan di pengaturan. Slide pertama dirender sebagai gambar prioritas tinggi; video tetap memakai jalur video.
- Kosongkan referensi gambar lama pada hero dan outlet-content lalu hapus file lama khusus cakupan tersebut. Jangan menghapus baris outlet-content, outlet, maupun reservasi.
- Uji konversi format input, perilaku upload/update Admin dan Manager, batas akses Manager, tampilan placeholder, dan hero pertama pada halaman pelanggan.

## Open implementation detail

Gambar lama mana yang dihapus ditentukan dari referensi hero dan outlet-content serta aset bawaan FE1–IK3 yang saat ini dipakai hero/kartu outlet. Aset dengan fungsi lain dibiarkan.
