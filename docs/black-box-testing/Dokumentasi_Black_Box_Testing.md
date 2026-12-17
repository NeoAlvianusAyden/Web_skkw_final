# Dokumentasi Black Box Testing — Website SKKW

Dokumen ini berisi hasil pengujian black box pada website admin SKKW. Setiap fitur diuji dengan menjalankan aplikasi secara langsung di browser, tanpa melihat atau mengubah kode program. Screenshot diambil dari aplikasi yang sedang berjalan saat pengujian.

Pengujian aplikasi mobile (Flutter) dibuat di dokumen terpisah.

| Komponen | Keterangan |
|---|---|
| Tanggal pengujian | 8 Desember 2026 |
| Aplikasi | Website admin SKKW V2 (Laravel 11) |
| Alamat | http://127.0.0.1:8000 (php artisan serve) |
| Browser | Google Chrome 158, resolusi 1440 x 900 |
| Database | MariaDB 10.4 (XAMPP), database uji terpisah skkw_v2_blackbox, diisi dengan php artisan migrate:fresh --seed |
| Akun uji | kecamatan@skkw-ngemplak.go.id, polsek@skkw-ngemplak.go.id, damkar@skkw-ngemplak.go.id (password: password); akun warga rina@warga.skkw.id (warga12345) |

**Ringkasan hasil:** 24 kasus uji — 23 Berhasil, 1 Gagal, 0 Belum Diuji.

## A. Black Box Testing Website

### W-01. Halaman Login dan Proteksi Halaman Admin

**Screenshot:**

![Halaman login yang muncul saat membuka /dashboard tanpa login](screenshots/website_login.png)

*Halaman login yang muncul saat membuka /dashboard tanpa login*

**Tujuan Pengujian:** Memastikan halaman admin tidak bisa dibuka tanpa login dan pengguna diarahkan ke halaman login.

**Langkah Pengujian:**

1. Buka browser tanpa sesi login.
2. Akses alamat http://127.0.0.1:8000/dashboard.

**Hasil yang Diharapkan:** Sistem mengarahkan pengguna ke halaman Login.

**Hasil Pengujian:** Browser diarahkan ke http://127.0.0.1:8000/login dan halaman Login tampil dengan field Email, Password, dan tombol Masuk.

**Status:** Berhasil

---

### W-02. Login dengan Field Kosong

**Screenshot:**

![Validasi browser saat field Email kosong](screenshots/website_login_kosong.png)

*Validasi browser saat field Email kosong*

**Tujuan Pengujian:** Memastikan form login tidak terkirim bila Email dan Password belum diisi.

**Langkah Pengujian:**

1. Buka halaman Login.
2. Biarkan Email dan Password kosong.
3. Klik tombol Masuk.

**Hasil yang Diharapkan:** Form tidak terkirim dan muncul peringatan agar field diisi.

**Hasil Pengujian:** Form tidak terkirim. Browser menampilkan peringatan "Please fill out this field." pada field Email.

**Status:** Berhasil

---

### W-03. Login dengan Password Salah

**Screenshot:**

![Pesan kesalahan saat password salah](screenshots/website_login_gagal.png)

*Pesan kesalahan saat password salah*

**Tujuan Pengujian:** Memastikan sistem menolak login dengan password yang salah.

**Langkah Pengujian:**

1. Buka halaman Login.
2. Isi Email kecamatan@skkw-ngemplak.go.id dan Password salahpassword.
3. Klik Masuk.

**Hasil yang Diharapkan:** Login ditolak dan muncul pesan kesalahan.

**Hasil Pengujian:** Login ditolak, pengguna tetap di halaman Login dengan pesan "These credentials do not match our records."

**Status:** Berhasil

---

### W-04. Login Akun Masyarakat ke Panel Admin

**Screenshot:**

![Akun warga ditolak masuk panel admin](screenshots/website_login_masyarakat_ditolak.png)

*Akun warga ditolak masuk panel admin*

**Tujuan Pengujian:** Memastikan akun warga (role masyarakat) tidak bisa masuk ke panel web admin.

**Langkah Pengujian:**

1. Buka halaman Login.
2. Isi Email rina@warga.skkw.id dan Password warga12345 (akun warga demo).
3. Klik Masuk.

**Hasil yang Diharapkan:** Login ditolak karena akun bukan admin.

**Hasil Pengujian:** Login ditolak dengan pesan "Akun ini tidak memiliki akses ke panel admin." Pengguna tetap di halaman Login.

**Status:** Berhasil

---

### W-05. Halaman Registrasi Web Dinonaktifkan

**Screenshot:**

![Akses /register menghasilkan 404](screenshots/website_register_nonaktif.png)

*Akses /register menghasilkan 404*

**Tujuan Pengujian:** Memastikan pendaftaran akun lewat website tidak tersedia (akun admin dibuat oleh sistem).

**Langkah Pengujian:**

1. Akses http://127.0.0.1:8000/register tanpa login.

**Hasil yang Diharapkan:** Halaman pendaftaran tidak tersedia.

**Hasil Pengujian:** Server mengembalikan halaman 404 Not Found.

**Status:** Berhasil

---

### W-06. Lupa Password

**Screenshot:**

![Pesan setelah meminta tautan reset password](screenshots/website_lupa_password.png)

*Pesan setelah meminta tautan reset password*

**Tujuan Pengujian:** Memastikan admin dapat meminta tautan reset password.

**Langkah Pengujian:**

1. Akses http://127.0.0.1:8000/forgot-password.
2. Isi Email kecamatan@skkw-ngemplak.go.id.
3. Klik Email Password Reset Link.

**Hasil yang Diharapkan:** Sistem menampilkan konfirmasi bahwa tautan reset telah dikirim.

**Hasil Pengujian:** Muncul pesan "We have emailed your password reset link." Pada lingkungan uji, email tidak dikirim sungguhan karena pengaturan MAIL belum diisi di .env (Laravel memakai mailer log). Halaman ini masih tampilan bawaan Laravel Breeze berbahasa Inggris.

**Status:** Berhasil

---

### W-07. Login Berhasil dan Dashboard

**Screenshot:**

![Dashboard setelah login sebagai Admin Kecamatan](screenshots/website_dashboard.png)

*Dashboard setelah login sebagai Admin Kecamatan*

**Tujuan Pengujian:** Memastikan admin dapat login dan melihat Dashboard berisi Risk Index, ringkasan kerawanan banjir, dan grafik.

**Langkah Pengujian:**

1. Buka halaman Login.
2. Isi Email kecamatan@skkw-ngemplak.go.id dan Password password.
3. Klik Masuk.

**Hasil yang Diharapkan:** Admin masuk ke Dashboard dengan menu samping dan data analitik.

**Hasil Pengujian:** Admin diarahkan ke /dashboard. Tampil Regional Safety Risk Index 22 (AMAN), kartu Kerawanan Banjir (2 Tinggi, 7 Sedang, 3 Rendah), grafik Tren Kejadian 14 Hari, dan grafik per kategori serta per desa.

**Status:** Berhasil

---

### W-08. Peta Wilayah (GIS)

**Screenshot:**

![Peta Wilayah dengan batas desa dan fasilitas umum](screenshots/website_peta_wilayah.png)

*Peta Wilayah dengan batas desa dan fasilitas umum*

**Tujuan Pengujian:** Memastikan peta menampilkan batas 12 desa, fasilitas umum, laporan warga, dan status live.

**Langkah Pengujian:**

1. Login sebagai Admin Kecamatan.
2. Klik menu Peta Wilayah.
3. Tunggu peta selesai dimuat.

**Hasil yang Diharapkan:** Peta Kecamatan Ngemplak tampil dengan poligon desa, ikon fasilitas, dan legenda.

**Hasil Pengujian:** Peta tampil dengan poligon batas desa, 15 penanda (fasilitas dan laporan), legenda Tingkat Risiko dan Fasilitas Umum, serta status "Terhubung — update tiap 20 detik".

**Status:** Berhasil

---

### W-09. Filter Jenis Kejadian di Peta

**Screenshot:**

![Peta setelah filter Bencana diterapkan](screenshots/website_peta_filter.png)

*Peta setelah filter Bencana diterapkan*

**Tujuan Pengujian:** Memastikan filter jenis kejadian bekerja.

**Langkah Pengujian:**

1. Buka Peta Wilayah.
2. Pilih Jenis Kejadian "Bencana".
3. Klik Terapkan Filter.

**Hasil yang Diharapkan:** Halaman dimuat ulang dengan filter Bencana aktif.

**Hasil Pengujian:** Halaman dimuat ulang ke /peta-wilayah?jenis=Bencana dan pilihan Bencana tetap terpilih pada filter.

**Status:** Berhasil

---

### W-10. Info Desa dan Alamat pada Peta

**Screenshot:**

![Popup info desa dan panel Lokasi Terpilih](screenshots/website_peta_klik_desa.png)

*Popup info desa dan panel Lokasi Terpilih*

**Tujuan Pengujian:** Memastikan klik desa menampilkan informasi desa dan alamat (reverse geocoding).

**Langkah Pengujian:**

1. Buka Peta Wilayah.
2. Klik poligon desa Ngargorejo.
3. Klik "Lihat alamat wilayah ini".

**Hasil yang Diharapkan:** Muncul popup info desa dan panel alamat lokasi.

**Hasil Pengujian:** Popup menampilkan Ngargorejo, kasus aktif 1, Risk Index AMAN (skor 20), isu dominan Bencana, penduduk 3.894 jiwa. Panel Lokasi Terpilih menampilkan alamat "RT 05, RW 02, Ngargorejo, ... Boyolali, Jawa Tengah, 57179".

**Status:** Berhasil

---

### W-11. Daftar Data Kejadian

**Screenshot:**

![Halaman Data Kejadian Keamanan](screenshots/website_data_kejadian.png)

*Halaman Data Kejadian Keamanan*

**Tujuan Pengujian:** Memastikan daftar kejadian dan statistik tampil.

**Langkah Pengujian:**

1. Login sebagai Admin Kecamatan.
2. Klik menu Data Kejadian.

**Hasil yang Diharapkan:** Tampil statistik dan tabel kejadian dengan tombol Detail dan Tandai Selesai.

**Hasil Pengujian:** Tampil Total Kejadian 155, Kasus Aktif 81, Tingkat Penyelesaian 48%, dan tabel kejadian berhalaman (8 baris per halaman) dengan label "Laporan Warga" untuk kejadian dari aplikasi.

**Status:** Berhasil

---

### W-12. Detail Kejadian

**Screenshot:**

![Detail kejadian #INC-2026-144](screenshots/website_kejadian_detail.png)

*Detail kejadian #INC-2026-144*

**Tujuan Pengujian:** Memastikan detail satu kejadian dapat dibuka.

**Langkah Pengujian:**

1. Buka Data Kejadian.
2. Klik Detail pada kejadian berstatus Proses (#INC-2026-144).

**Hasil yang Diharapkan:** Tampil detail kejadian (kode, kategori, desa, sumber, status).

**Hasil Pengujian:** Tampil detail #INC-2026-144: Bencana — Ngargorejo, status PROSES, sumber Input Admin, dan tombol Tandai Selesai.

**Status:** Berhasil

---

### W-13. Tandai Kejadian Selesai

**Screenshot:**

![Status kejadian berubah menjadi SELESAI](screenshots/website_kejadian_tandai_selesai.png)

*Status kejadian berubah menjadi SELESAI*

**Tujuan Pengujian:** Memastikan admin dapat menutup kejadian.

**Langkah Pengujian:**

1. Buka detail kejadian #INC-2026-144.
2. Klik Tandai Selesai.
3. Setujui dialog konfirmasi.

**Hasil yang Diharapkan:** Status berubah menjadi Selesai dan muncul pesan berhasil.

**Hasil Pengujian:** Muncul pesan "Status kejadian diperbarui." dan label status berubah dari PROSES menjadi SELESAI.

**Status:** Berhasil

---

### W-14. Waktu Kejadian Tetap Setelah Status Diubah

**Screenshot:**

![Sebelum: waktu kejadian 08 Des 2026, 15:30](screenshots/website_kejadian_detail.png)

*Sebelum: waktu kejadian 08 Des 2026, 15:30*

![Sesudah: waktu kejadian berubah menjadi 13:38](screenshots/website_kejadian_tandai_selesai.png)

*Sesudah: waktu kejadian berubah menjadi 13:38*

**Tujuan Pengujian:** Memastikan mengubah status kejadian tidak mengubah waktu kejadian.

**Langkah Pengujian:**

1. Catat waktu kejadian pada detail #INC-2026-144.
2. Klik Tandai Selesai.
3. Bandingkan waktu kejadian setelah halaman dimuat ulang.

**Hasil yang Diharapkan:** Waktu kejadian tetap 08 Des 2026, 15:30.

**Hasil Pengujian:** Waktu kejadian berubah menjadi 08 Des 2026, 13:38 (saat tombol diklik). Pada database MariaDB, kolom incidents.occurred_at terbentuk dengan atribut ON UPDATE current_timestamp(), sehingga ikut berubah setiap kali baris diperbarui.

**Status:** Gagal

---

### W-15. Daftar Laporan Masyarakat

**Screenshot:**

![Halaman Moderasi Laporan Masuk](screenshots/website_laporan_masyarakat.png)

*Halaman Moderasi Laporan Masuk*

**Tujuan Pengujian:** Memastikan laporan warga yang belum selesai tampil untuk dimoderasi.

**Langkah Pengujian:**

1. Klik menu Laporan Masyarakat.

**Hasil yang Diharapkan:** Tampil jumlah laporan diproses/selesai dan daftar laporan beserta prioritas.

**Hasil Pengujian:** Tampil DIPROSES 11 laporan, SELESAI 0 laporan, dan daftar laporan dengan judul, desa, pelapor, waktu, isi, dan label prioritas.

**Status:** Berhasil

---

### W-16. Detail Laporan Masyarakat

**Screenshot:**

![Detail laporan LP-261208-JAQ8](screenshots/website_laporan_detail.png)

*Detail laporan LP-261208-JAQ8*

**Tujuan Pengujian:** Memastikan detail laporan dapat dibuka beserta kode lacak, lokasi, dan foto.

**Langkah Pengujian:**

1. Buka Laporan Masyarakat.
2. Klik judul laporan "Lampu Jalan Mati Dekat Kali Pepe Land".

**Hasil yang Diharapkan:** Tampil detail laporan, informasi pelapor, lokasi, dan panel Tindak Lanjut.

**Hasil Pengujian:** Tampil detail LP-261208-JAQ8 berstatus "Belum Diproses", pelapor Andi Wijaya, kategori Infrastruktur, koordinat lokasi, tautan Google Maps, dan panel Tindak Lanjut.

**Status:** Berhasil

---

### W-17. Teruskan Laporan ke Instansi

**Screenshot:**

![Laporan diteruskan ke Polsek](screenshots/website_laporan_teruskan.png)

*Laporan diteruskan ke Polsek*

**Tujuan Pengujian:** Memastikan admin dapat meneruskan laporan ke Polsek atau Damkar.

**Langkah Pengujian:**

1. Buka detail laporan LP-261208-JAQ8.
2. Pilih "Polsek" pada Tindak Lanjut.
3. Klik Teruskan.

**Hasil yang Diharapkan:** Status laporan menjadi Diteruskan dan tujuan tercatat.

**Hasil Pengujian:** Muncul pesan "Laporan diteruskan ke Polsek.", status berubah menjadi Diteruskan, dan informasi "Diteruskan ke: Polsek" tampil.

**Status:** Berhasil

---

### W-18. Tandai Laporan Selesai

**Screenshot:**

![Laporan ditandai selesai](screenshots/website_laporan_tandai_selesai.png)

*Laporan ditandai selesai*

**Tujuan Pengujian:** Memastikan admin dapat menyelesaikan laporan.

**Langkah Pengujian:**

1. Pada detail laporan LP-261208-JAQ8, klik Tandai Selesai.
2. Setujui dialog konfirmasi.

**Hasil yang Diharapkan:** Status laporan berubah menjadi Selesai.

**Hasil Pengujian:** Muncul pesan "Laporan ditandai selesai." dan status laporan berubah menjadi Selesai.

**Status:** Berhasil

---

### W-19. Survei Kepuasan (IKM)

**Screenshot:**

![Halaman Indeks Kepuasan Masyarakat](screenshots/website_survei_kepuasan.png)

*Halaman Indeks Kepuasan Masyarakat*

**Tujuan Pengujian:** Memastikan hasil survei kepuasan warga tampil dalam bentuk skor dan distribusi.

**Langkah Pengujian:**

1. Klik menu Survei Kepuasan.

**Hasil yang Diharapkan:** Tampil skor kumulatif, distribusi sentimen, distribusi responden, kinerja per aspek, dan ulasan terbaru.

**Hasil Pengujian:** Tampil Skor Kumulatif 79.5/100 (Baik), sentimen Positif 18 / Netral 13 / Negatif 9, responden Kiosk 13 / Mobile 18 / Phone 9 (total 40), dan nilai per aspek (Keamanan Wilayah 83.4, Kecepatan Respon 72.9, dst.).

**Status:** Berhasil

---

### W-20. Peta Rawan Banjir

**Screenshot:**

![Halaman Peta Kerawanan Banjir](screenshots/website_kerawanan_banjir.png)

*Halaman Peta Kerawanan Banjir*

**Tujuan Pengujian:** Memastikan hasil analisis AHP kerawanan banjir per desa tampil.

**Langkah Pengujian:**

1. Klik menu Peta Rawan Banjir.

**Hasil yang Diharapkan:** Tampil ringkasan jumlah desa per kelas dan peta kerawanan.

**Hasil Pengujian:** Tampil Kerawanan Tinggi 2 desa, Sedang 7 desa, Rendah 3 desa, peta desa berwarna sesuai kelas, dan daftar desa per tingkat.

**Status:** Berhasil

---

### W-21. Detail Desa dan Raster Kerawanan Banjir

**Screenshot:**

![Popup desa Sobokerto dan raster sebaran detail](screenshots/website_kerawanan_klik_desa_raster.png)

*Popup desa Sobokerto dan raster sebaran detail*

**Tujuan Pengujian:** Memastikan klik desa menampilkan penjelasan, dan raster sebaran detail bisa ditampilkan.

**Langkah Pengujian:**

1. Buka Peta Rawan Banjir.
2. Klik poligon desa Sobokerto.
3. Centang "Tampilkan sebaran detail".

**Hasil yang Diharapkan:** Muncul popup informasi desa dan lapisan raster tampil di peta.

**Hasil Pengujian:** Popup menampilkan Sobokerto, Kerawanan Rendah, jarak rata-rata ke sungai ± 1.994 m, ketinggian ± 146 m, faktor paling berpengaruh Jarak ke sungai. Raster merah/kuning/hijau tampil di atas peta.

**Status:** Berhasil

---

### W-22. Hak Akses Role Admin Polsek

**Screenshot:**

![Data Kejadian saat login sebagai Admin Polsek](screenshots/website_role_polsek_kejadian.png)

*Data Kejadian saat login sebagai Admin Polsek*

**Tujuan Pengujian:** Memastikan Admin Polsek hanya melihat kejadian kategori Kriminalitas dan Ketertiban.

**Langkah Pengujian:**

1. Login dengan polsek@skkw-ngemplak.go.id / password.
2. Buka menu Data Kejadian.

**Hasil yang Diharapkan:** Hanya kategori Kriminalitas dan Ketertiban yang tampil.

**Hasil Pengujian:** Label "Login sebagai Admin Polsek" tampil. Total Kejadian 55 dan kategori yang muncul pada tabel hanya Kriminalitas dan Ketertiban.

**Status:** Berhasil

---

### W-23. Hak Akses Role Admin Damkar

**Screenshot:**

![Data Kejadian saat login sebagai Admin Damkar](screenshots/website_role_damkar_kejadian.png)

*Data Kejadian saat login sebagai Admin Damkar*

**Tujuan Pengujian:** Memastikan Admin Damkar hanya melihat kejadian kategori Kebakaran dan Bencana.

**Langkah Pengujian:**

1. Login dengan damkar@skkw-ngemplak.go.id / password.
2. Buka menu Data Kejadian.

**Hasil yang Diharapkan:** Hanya kategori Kebakaran dan Bencana yang tampil.

**Hasil Pengujian:** Kategori yang muncul pada tabel hanya Bencana dan Kebakaran.

**Status:** Berhasil

---

### W-24. Logout

**Screenshot:**

![Halaman Login setelah logout](screenshots/website_logout.png)

*Halaman Login setelah logout*

**Tujuan Pengujian:** Memastikan admin dapat keluar dari sistem.

**Langkah Pengujian:**

1. Klik tombol Logout di menu samping.

**Hasil yang Diharapkan:** Sesi berakhir dan pengguna kembali ke halaman Login.

**Hasil Pengujian:** Pengguna diarahkan ke http://127.0.0.1:8000/login.

**Status:** Berhasil

---

## Catatan Temuan

1. W-14 (Gagal): kolom incidents.occurred_at pada MariaDB terbentuk dengan atribut ON UPDATE current_timestamp(). Akibatnya, waktu kejadian ikut berubah setiap kali status kejadian diperbarui (contoh: #INC-2026-144 berubah dari 15:30 menjadi 13:38). Perbaikan disarankan pada migration, misalnya membuat kolom dengan ->useCurrent() tanpa auto-update atau memakai tipe dateTime.
2. Halaman Lupa Password masih memakai tampilan bawaan Laravel Breeze berbahasa Inggris dan berbeda gaya dengan halaman Login. Pengiriman email tidak diuji sungguhan karena pengaturan MAIL belum diisi di .env.
3. Pesan kesalahan login (These credentials do not match our records.) masih berbahasa Inggris.
4. Route /kerawanan-banjir/hitung, /kerawanan-banjir/faktor, dan /kerawanan-banjir/export masih terdaftar, tetapi tidak ada tombolnya di halaman Peta Rawan Banjir. Karena itu fitur tersebut tidak diuji sebagai fitur antarmuka.

