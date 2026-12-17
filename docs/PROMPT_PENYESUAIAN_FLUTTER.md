# Prompt: Penyesuaian Aplikasi Flutter SKKW dengan Backend SKKW V2

> Salin seluruh isi di bawah garis ini ke AI coding agent (Claude Code, Cursor, dll.) yang dibuka di folder proyek Flutter.

---

## Peran dan tujuan

Kamu bekerja di proyek Flutter **Aplikasi Masyarakat SKKW** (Sistem Keamanan & Keselamatan Wilayah Kecamatan Ngemplak, Kabupaten Boyolali). Backend-nya sudah diperbarui menjadi **SKKW V2** (Laravel 11 + Sanctum). Tugasmu: sesuaikan aplikasi Flutter agar **sepenuhnya cocok dengan kontrak API SKKW V2** di bawah, pada tiga area:

1. **Pelaporan** (kirim laporan, foto, lokasi, lacak status)
2. **Tampilan peta** (batas desa, status risiko, darurat, kerawanan banjir, fasilitas)
3. **Fitur lain** (login/daftar, profil, kerawanan banjir, survei kepuasan) dan penghapusan fitur yang sudah tidak ada di backend

## Aturan kerja

1. **Pelajari dulu proyek Flutter-nya** sebelum mengubah apa pun: struktur folder, state management yang dipakai (Provider/Riverpod/Bloc/GetX), HTTP client (`http`/`dio`), paket peta (`flutter_map`/`google_maps_flutter`), dan model data yang sudah ada. Ikuti pola yang sudah ada. Jangan ganti state management atau library tanpa alasan kuat.
2. Buat **daftar ketidaksesuaian** (endpoint, field, tipe, alur) antara kode Flutter sekarang dan kontrak di bawah. Tunjukkan daftar itu dulu, baru kerjakan.
3. **Jangan mengarang endpoint.** Hanya endpoint di bagian "Kontrak API" yang ada. Kalau sebuah fitur butuh endpoint yang tidak ada, catat di bagian "Kebutuhan backend" pada laporan akhir. Jangan memalsukan data.
4. Base URL harus bisa dikonfigurasi di satu tempat (mis. `lib/core/config.dart` atau `--dart-define=API_BASE_URL=...`). Default emulator Android: `http://10.0.2.2:8000/api`.
5. Semua request kirim header `Accept: application/json`. Tangani error Laravel:
   - `422` → `{ "message": "...", "errors": { "field": ["pesan"] } }`. Tampilkan pesan per field di bawah input terkait.
   - `429` → rate limit. Tampilkan "Terlalu banyak permintaan, coba lagi sebentar."
   - `401` pada endpoint ber-token → hapus token, arahkan ke login.
   - `403`, `404`, `500`, timeout, dan tanpa koneksi → pesan yang jelas dalam bahasa Indonesia.
6. Parse angka koordinat/indeks sebagai `num` lalu `.toDouble()`. Jangan cast langsung ke `double`, karena backend bisa mengirim integer.
7. Semua teks UI dalam bahasa Indonesia.
8. Setelah selesai, jalankan `flutter analyze` dan tes yang ada. Laporkan hasilnya apa adanya.

---

## Kontrak API SKKW V2

Semua endpoint di bawah prefix `/api`.

### A. Endpoint publik (tanpa login), rate limit 30/menit

| Method | Path | Fungsi |
|---|---|---|
| GET | `/public/peta` | Data peta: desa, landmark, batas kecamatan, overlay banjir |
| GET | `/public/kerawanan-banjir` | Hasil analisis AHP kerawanan banjir lengkap |
| GET | `/public/laporan` | Feed 50 laporan terbaru (tanpa data sensitif) |
| POST | `/public/laporan` | Kirim laporan warga (rate limit 10/menit) |
| GET | `/public/laporan/lacak/{kode}` | Lacak status laporan dengan kode pelacakan |
| POST | `/public/survei` | Kirim survei kepuasan (rate limit 10/menit) |

### B. Endpoint akun masyarakat (token Sanctum)

| Method | Path | Auth | Fungsi |
|---|---|---|---|
| POST | `/v1/register` | – | Daftar akun warga, langsung dapat token (rate limit 5/menit) |
| POST | `/v1/login` | – | Login dengan nomor HP atau email (rate limit 10/menit) |
| GET | `/v1/me` | Bearer | Data user yang login |
| POST | `/v1/logout` | Bearer | Hapus token perangkat ini |

Header auth: `Authorization: Bearer <token>`. Simpan token dengan `flutter_secure_storage`, bukan `SharedPreferences`.

---

## 1. Login & Pendaftaran

**POST `/v1/register`** body JSON:

```json
{
  "name": "Budi Santoso",
  "phone": "081234567890",
  "email": "budi@mail.com",
  "region_id": 4,
  "password": "rahasia123",
  "password_confirmation": "rahasia123",
  "device_name": "skkw-mobile"
}
```

- `name` wajib, 3–100 karakter.
- `phone` wajib, format `08` + 8–11 digit. Backend menormalkan `+62`/`62` ke `08`, tapi validasi juga di sisi app.
- `email` **opsional**.
- `region_id` wajib: desa tempat tinggal. Ambil daftar desa dari `GET /public/peta` (`regions[].id` + `name`).
- `password` minimal 8 karakter, wajib `password_confirmation`.
- Respons `201`: `{ "token": "...", "user": {...} }`. User langsung login.

**POST `/v1/login`** body: `{ "login": "<no HP atau email>", "password": "...", "device_name": "..." }`

- Satu field `login` untuk HP **atau** email. Ubah form lama jika masih memisahkan keduanya.
- `422` `{ "message": "Nomor HP/email atau kata sandi salah." }`
- `403` bila akun admin: `"Akun ini bukan akun masyarakat. Gunakan panel admin di website."`

**Objek `user`** (dari register/login/me):

```json
{
  "id": 12,
  "name": "Budi Santoso",
  "email": null,
  "phone": "081234567890",
  "region": { "id": 4, "name": "Gagaksipat", "risk_score": 26, "risk_status": "aman" }
}
```

`email` dan `region` bisa `null`. Di halaman profil/beranda, tampilkan kartu status risiko desa user (lihat skala `risk_status` di bagian Peta).

---

## 2. Pelaporan

### 2.1 Alur form "Buat Laporan"

1. **Pertanyaan pertama:** "Apakah Anda berada di wilayah Ngemplak?" dengan pilihan **Ya** / **Tidak**. Kirim jawabannya sebagai `di_wilayah_ngemplak` (`true`/`false`, `1`/`0`, atau `ya`/`tidak`).
2. **Jika Ya:**
   - Ambil GPS (paket `geolocator`). Minta izin lokasi dengan penjelasan yang jelas.
   - `latitude` dan `longitude` **wajib**. Lokasi harus di dalam Kecamatan Ngemplak.
   - Cek dulu di sisi app dengan point-in-polygon terhadap `kecamatan.boundary` dari `/public/peta`. Kalau di luar, tampilkan pesan dan sarankan memilih "Tidak".
   - `region_id` boleh tidak dikirim. Backend menentukan desa dari GPS. Tetap tampilkan nama desa hasil deteksi lokal (point-in-polygon terhadap `regions[].boundary`) sebagai info.
   - `address` opsional. Boleh diisi otomatis dari reverse geocoding.
3. **Jika Tidak:**
   - Sembunyikan GPS. Wajib pilih **desa lokasi kejadian** (`region_id`, dropdown dari `/public/peta`).
   - Wajib isi **alamat lengkap lokasi kejadian** (`address`, minimal 10 karakter, maksimal 255). Placeholder: "Dukuh / RT / RW / patokan".
4. Field lain:
   - `title` wajib, maksimal 150 karakter.
   - `body` wajib, maksimal 2000 karakter.
   - `category` wajib. Pakai dropdown, bukan teks bebas. Kategori yang dipakai di V2: `Kriminalitas`, `Ketertiban`, `Kebakaran`, `Bencana`, `Infrastruktur`, `Kelistrikan`, `Keamanan`. Kategori `Kriminalitas`, `Bencana`, `Kelistrikan`, dan `Keamanan` diprioritaskan backend bila isi laporan bernada negatif.
   - `reporter_name` opsional, maksimal 100. Isi otomatis dari nama user bila login.
   - `photos[]` opsional: **maksimal 5 foto**, jpg/jpeg/png/webp, **masing-masing ≤ 4 MB**. Pakai `image_picker` (kamera + galeri). Kompres di sisi app sebelum kirim. Tampilkan pratinjau dengan tombol hapus per foto.
5. Kirim sebagai **`multipart/form-data`** bila ada foto (`photos[]` berulang). Kirim sebagai JSON bila tanpa foto. Boolean di multipart dikirim sebagai teks `"1"`/`"0"`.
6. Respons `201`:

   ```json
   { "message": "Laporan berhasil dikirim. Simpan kode pelacakan untuk cek status.", "tracking_code": "LP-261207-AB12" }
   ```

   Tampilkan layar sukses dengan kode pelacakan yang besar, tombol **Salin** dan **Bagikan**. **Simpan kode ini di penyimpanan lokal** (lihat 2.3).
7. Tampilkan error `422` per field. Pesan dari backend sudah dalam bahasa Indonesia, jadi tampilkan apa adanya.

Field yang **tidak lagi** dipakai backend dan harus dihapus dari form: `sentiment`, `priority`, `status`, `source`, `ai_confidence`. Semuanya ditentukan server.

### 2.2 Lacak Laporan

`GET /public/laporan/lacak/{kode}` → `200`:

```json
{ "data": { "title": "...", "status": "pending", "category": "Kriminalitas", "created_at": "2026-12-07T08:15:00.000000Z" } }
```

`404` → `{ "message": "Kode pelacakan tidak ditemukan." }`

Label status (nilai dari server → label UI):

| `status` | Label | Warna |
|---|---|---|
| `pending` | Diterima, menunggu verifikasi | abu-abu/biru |
| `assigned` | Diteruskan ke petugas (Polsek/Damkar) | oranye |
| `resolved` | Selesai ditangani | hijau |

Nilai lain → tampilkan apa adanya. Tampilkan sebagai stepper 3 langkah.

### 2.3 "Laporan Saya"

Backend V2 **belum** punya endpoint "laporan saya" dan `POST /public/laporan` belum menautkan laporan ke akun. Untuk sekarang:

- Simpan riwayat lokal setiap laporan yang berhasil dikirim: `tracking_code`, `title`, `category`, tanggal kirim. Pakai `shared_preferences`/`hive`/`sqflite`, ikuti yang sudah ada di proyek.
- Halaman "Laporan Saya" membaca daftar lokal itu. Status tiap item di-refresh lewat endpoint lacak, dengan pull-to-refresh.
- Catat di laporan akhir sebagai kebutuhan backend: endpoint `GET /api/v1/laporan` (ber-token) dan pengisian `user_id` saat kirim laporan.

### 2.4 Feed Laporan Publik

`GET /public/laporan` → `{ "data": [ { "id", "region_id", "title", "category", "status", "created_at", "region": { "id", "name" } } ] }`

Tampilkan sebagai daftar "Laporan Terkini di Ngemplak" dengan chip kategori, nama desa, label status, dan waktu relatif. Data ini tidak punya isi laporan, foto, atau koordinat. **Jangan** menampilkannya sebagai titik di peta.

---

## 3. Tampilan Peta

Sumber data tunggal: **`GET /public/peta`**. Gunakan **`flutter_map`** + tile OpenStreetMap. Kalau proyek sudah memakai paket lain, pertahankan, asalkan bisa menggambar poligon dan image overlay.

### 3.1 Struktur respons

```json
{
  "regions": [
    {
      "id": 4, "name": "Gagaksipat",
      "latitude": -7.519417, "longitude": 110.766081,
      "boundary": [[-7.512635, 110.777698], [-7.514904, 110.777112]],
      "risk_score": 26, "risk_status": "aman", "dominant_issue": "Kriminalitas",
      "darurat": { "kejadian": 1 },
      "flood": {
        "index": 3.9373, "class": "tinggi", "dominant_factor": "jarak",
        "scores": { "jarak": 3.8403, "elevasi": 4.1314 },
        "raw": { "jarak_sungai_m": 226.5, "elevasi_m": 116.35, "lereng_persen": 4.77 }
      }
    }
  ],
  "landmarks": [
    { "name": "Waduk Cengklik", "category": "waduk", "latitude": -7.499, "longitude": 110.7345, "description": "..." }
  ],
  "kecamatan": {
    "boundary": [ [[-7.5, 110.7], [-7.51, 110.71]] ],
    "bounds": [[-7.534485, 110.710721], [-7.481493, 110.815746]]
  },
  "flood_overlay": {
    "url": "http://<host>/storage/gis/kerawanan_banjir.png",
    "bounds": [[-7.543646, 110.701572], [-7.472331, 110.824923]],
    "faktor": ["jarak", "elevasi"],
    "bobot": [0.6667, 0.3333]
  }
}
```

Catatan penting:

- **Semua koordinat berformat `[lat, lng]`**, bukan `[lng, lat]` seperti GeoJSON. Map langsung ke `LatLng(p[0], p[1])`.
- `regions[].boundary` = satu ring poligon (batas administratif asli OSM, 12 desa).
- `kecamatan.boundary` = **daftar ring** (bisa lebih dari satu).
- `darurat`, `flood`, dan `flood_overlay` **bisa `null`**. Semua model harus nullable.
- `risk_score` dan `risk_status` = **Regional Safety Risk Index terkini (30 hari terakhir)**. Ini bukan prediksi. Hapus teks "prediksi"/"proyeksi 30 hari ke depan" dari UI.
- `flood_overlay.url` memakai host yang diakses server. Kalau host di URL tidak bisa dijangkau dari HP (mis. `localhost`), ganti host-nya dengan host dari base URL app.

### 3.2 Layer peta

Buat peta dengan **switcher mode/layer**:

1. **Batas Kecamatan**: garis tebal dari `kecamatan.boundary`. Kunci kamera dengan `CameraConstraint.contain(bounds)` dari `kecamatan.bounds`. Posisi awal = fit ke bounds itu.
2. **Mode "Status Keamanan"** (default): poligon tiap desa diwarnai sesuai `risk_status`:

   | `risk_status` | Skor | Warna |
   |---|---|---|
   | `aman` | < 40 | hijau |
   | `sedang` | 40–64 | kuning |
   | `tinggi` | 65–84 | oranye |
   | `kritis` | ≥ 85 | merah tua |

   Bandingkan dengan lowercase.
3. **Status DARURAT**: kalau `darurat != null`, desa itu punya kejadian keparahan tinggi yang belum selesai dalam **24 jam terakhir**. Beri poligon merah berkedip/berpendar dan badge "DARURAT · {kejadian} kejadian". Ini menimpa warna risk.
4. **Mode "Kerawanan Banjir"**:
   - Warnai poligon desa sesuai `flood.class`: `rendah` hijau, `sedang` kuning, `tinggi` merah. Desa dengan `flood == null` abu-abu.
   - Toggle **raster overlay** dari `flood_overlay` dengan `OverlayImageLayer` + `OverlayImage(bounds: LatLngBounds(LatLng(b[0][0], b[0][1]), LatLng(b[1][0], b[1][1])), imageProvider: NetworkImage(url), opacity: 0.6)`. Sembunyikan toggle bila `flood_overlay == null`.
   - Tampilkan legenda rendah/sedang/tinggi.
5. **Fasilitas (landmark)**: marker dengan ikon per `category`. Kategori utama di V2: `bandara`, `waduk`, `sungai`, `puskesmas`, `pos_polisi`, `pos_damkar`. Endpoint publik juga mengirim kategori lain (mis. `wisata`, `kantor_pemerintahan`). Beri ikon umum untuk kategori lain. Tambahkan filter chip per kategori. Tap marker → bottom sheet nama + deskripsi + tombol "Arahkan" (buka Google Maps).
6. **Lokasi saya**: titik biru dari GPS + tombol "pusatkan ke lokasi saya".

### 3.3 Interaksi desa

Tap poligon desa → bottom sheet berisi:

- Nama desa
- Status keamanan + skor (`risk_score`/100) + `dominant_issue` (isu dominan)
- Badge DARURAT bila ada
- Kerawanan banjir: kelas, indeks (2 desimal, skala 1–5), faktor dominan, nilai mentah (`raw.jarak_sungai_m` m, `raw.elevasi_m` mdpl, `raw.lereng_persen` %). Nilai `null` tampil sebagai "–".
- Tombol **"Laporkan kejadian di desa ini"** → buka form laporan dengan desa terisi.

Untuk deteksi tap pada poligon, pakai `PolygonLayer` dengan `hitNotifier` (flutter_map ≥ 7) atau point-in-polygon manual.

### 3.4 Data & cache

- Cache respons `/public/peta` di lokal. Tampilkan cache dulu, lalu refresh di background. Peta tetap tampil saat offline.
- Refresh otomatis tiap ±60 detik **hanya saat layar peta aktif**, plus pull-to-refresh/tombol refresh. Ingat rate limit 30/menit.
- Endpoint peta publik **tidak mengirim titik laporan warga atau kejadian**, hanya jumlah darurat per desa. Jangan menampilkan titik kejadian palsu.

---

## 4. Halaman Kerawanan Banjir

`GET /public/kerawanan-banjir`. Bila `available == false`, tampilkan "Analisis kerawanan banjir belum dihitung oleh admin."

Bila `true`, tampilkan:

- Header: metode (`method`), waktu hitung (`calculated_at`, format lokal Indonesia), sumber data "DEMNAS (BIG) & jaringan sungai OpenStreetMap".
- Ringkasan: jumlah desa per kelas dari `summary` (`rendah`/`sedang`/`tinggi`), sebagai 3 kartu atau bar.
- Daftar desa (`regions[]`, sudah urut indeks tertinggi): nama, kelas (chip warna), indeks, faktor dominan. Tap → lihat di peta (mode Kerawanan Banjir, zoom ke desa).
- Bagian lipat "Metode Perhitungan":
  - Tabel faktor: `name`, `unit`, `weight` (persen), kelas reklasifikasi (`classes[]`: `min`–`max` → `score`, `null` = tak terbatas), dan `note`.
  - Matriks perbandingan (`matrix`) dan matriks normalisasi (`normalized_matrix`).
  - Uji konsistensi: `lambda_max`, `ci`, `ri`, `cr`, `consistent` (ikon ✓/✗), `cr_note`.
  - Ambang kelas dari `class_thresholds`: rendah ≤ 2,33; sedang ≤ 3,66; tinggi > 3,66.
- Teks penjelas: kerawanan banjir adalah **analisis spasial dari data geografis**, bukan prediksi atau peringatan dini.

Kunci `scores`/`contributions` bisa bertambah (mis. `lereng`). Render secara dinamis dari `factors[]`, jangan hardcode `jarak`/`elevasi`.

---

## 5. Survei Kepuasan

`POST /public/survei` body JSON:

```json
{
  "region_id": 4,
  "respondent_name": "Budi",
  "score_keamanan": 80,
  "score_respon": 75,
  "score_petugas": 90,
  "score_transparansi": 70,
  "comment": "Petugas cepat tanggap"
}
```

- `region_id` dan `respondent_name` wajib. Isi otomatis dari user yang login.
- Keempat skor wajib, **integer 0–100**. Pakai slider 0–100 atau rating bintang 1–5 yang dikonversi ke 0/25/50/75/100. Label: Rasa Aman, Kecepatan Respon, Kinerja Petugas, Transparansi.
- `comment` opsional, maksimal 1000.
- Sukses `201`: `{ "message": "Terima kasih atas partisipasi Anda." }`

---

## 6. Fitur yang harus DIHAPUS / diubah (tidak ada lagi di V2)

Cari dan hapus kode, layar, model, dan pemanggilan API berikut bila masih ada di app:

- **Tombol/alur SOS** dan endpoint SOS apa pun. Tabel `sos_reports` sudah dihapus. Ganti tombol SOS dengan: (a) shortcut **"Lapor Cepat"** ke form laporan dengan kategori terpilih, dan (b) tombol telepon darurat (`tel:110` Polisi, `tel:113` Damkar, `tel:112`).
- **Prediksi risiko / early warning / peringatan dini**: endpoint dan tabel sudah dihapus.
- **Rekomendasi AI** dan semua penamaan "AI" (mis. "AI Confidence", "Analisis AI"): sudah dihapus dari backend.
- **Laporan program** (`program_reports`): sudah dihapus.
- Field laporan lama yang dikirim dari app: `ai_confidence`, `sentiment`, `priority`.
- Endpoint lama apa pun yang tidak tercantum di tabel "Kontrak API" di atas.

---

## 7. Struktur navigasi yang disarankan

Bottom navigation, sesuaikan dengan yang sudah ada:

1. **Beranda**: sapaan + kartu status desa user (`/v1/me`), banner DARURAT bila desa user darurat, tombol Lapor Cepat, ringkasan kerawanan banjir desa user, feed laporan terkini.
2. **Peta**: bagian 3.
3. **Lapor** (tombol tengah menonjol): bagian 2.1.
4. **Laporan Saya**: bagian 2.3, plus field cari kode pelacakan (2.2).
5. **Profil**: data user, desa, survei kepuasan, info kerawanan banjir, logout (`POST /v1/logout` lalu hapus token lokal).

Fitur publik (peta, lacak laporan, kerawanan banjir) tetap bisa dipakai tanpa login.

---

## 8. Kriteria selesai

- [ ] Login dengan HP **dan** email berhasil memakai akun demo: `081234560001` / `warga12345` (buat dengan `php artisan db:seed --class=MasyarakatDemoSeeder` di backend).
- [ ] Daftar akun baru dengan desa dan email kosong berhasil, lalu langsung masuk.
- [ ] Kirim laporan "Ya" + GPS + 2 foto → dapat `tracking_code` → kode tersimpan di "Laporan Saya" → status bisa dilacak.
- [ ] Kirim laporan "Tidak" + desa + alamat manual berhasil. Alamat < 10 karakter memunculkan error dari server di field alamat.
- [ ] Peta menampilkan 12 desa dengan warna risk, batas kecamatan, landmark berikon, badge DARURAT, dan mode Kerawanan Banjir + raster overlay. Tidak crash bila `flood`/`flood_overlay`/`darurat` bernilai `null`.
- [ ] Halaman Kerawanan Banjir tampil lengkap dan menangani `available: false`.
- [ ] Survei terkirim dengan skor 0–100.
- [ ] Tidak ada lagi sisa fitur SOS, prediksi, early warning, atau penamaan "AI".
- [ ] `flutter analyze` bersih (atau warning dijelaskan).

## 9. Laporan akhir yang harus kamu berikan

1. Daftar file yang diubah/dibuat/dihapus beserta alasannya.
2. Daftar ketidaksesuaian yang ditemukan dan cara memperbaikinya.
3. **Kebutuhan backend** yang belum ada. Minimal: endpoint "Laporan Saya" ber-token + pengisian `user_id`, dan URL foto/detail laporan di endpoint lacak.
4. Hasil `flutter analyze` dan tes, apa adanya.
5. Hal yang belum bisa diverifikasi (mis. butuh perangkat fisik di wilayah Ngemplak untuk tes GPS). Tips: di backend set `WILAYAH_VALIDASI_LOKASI=false` di `.env` **hanya** untuk pengujian dari luar wilayah.
