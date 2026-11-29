# PRD: SIFORLock, Sistem Pintu RFID Ruang Dosen

Pegangan membangun. Disusun 29 November 2026. Dokumen ini menggantikan `docs/Spsifikasi-teknis.md`.

## 1. Executive Summary

**Problem Statement:** Mahasiswa masih dapat masuk ruang dosen tanpa izin, sehingga kerja, diskusi, dan kegiatan akademik dosen terganggu. Pengendalian akses masih bergantung pada dosen atau staf yang sedang berada di tempat.

**Proposed Solution:** EM lock 180 kg dipasang sebagai aksesoris pada pintu yang ada, dikendalikan ESP32 dan pembaca PN532. Hanya kartu yang terdaftar pada pintu itu yang membuka kunci, lalu pintu terkunci lagi setelah waktu yang ditentukan. ESP32 menyimpan salinan kartu sendiri supaya pintu tetap bekerja saat WiFi atau server mati. LED merah, LED hijau, dan buzzer aktif ditambahkan setelah kunci terbukti andal.

**Success Criteria:**

- Kartu sah membuka pintu dalam 1 detik setelah ditempel, lalu pintu terkunci lagi setelah `unlock_seconds`.
- 50 tempelan berturut-turut tanpa satu kegagalan. Satu kegagalan berarti perbaikan, lalu uji diulang dari awal.
- Listrik dicabut, atau ESP32 mati, dilepas, atau hang: pintu terbuka.
- Kartu yang diblokir berhenti berlaku setelah sinkron berikutnya, paling lama sekitar 24 jam.
- Pintu yang `last_sync_at`-nya lebih dari 48 jam ditandai bermasalah di dashboard.

Ukuran utama adalah kunci yang andal. Dashboard dan log lebih rendah prioritasnya. Proyek gagal jika kartu sah tidak membuka, pintu tidak terkunci padahal seharusnya terkunci, atau ada orang yang terkunci di dalam.

## 2. User Experience & Functionality

**User Personas:**

- **Dosen.** Pemakai sehari-hari. Masuk dengan kartu RFID. Keluar dengan tombol di dalam ruangan.
- **Faris dan dosen pengelola.** Dua akun admin yang sama haknya di dashboard. Bukan pemilik kartu. Tidak ada peran terpisah.

**User Stories:**

1. Sebagai dosen, saya ingin kartu terdaftar membuka pintu setiap ditempel supaya saya masuk tanpa kunci fisik.
2. Sebagai orang di dalam ruangan, saya ingin tombol keluar membuka pintu walau ESP32 mati supaya tidak ada yang terkunci.
3. Sebagai pengelola, saya ingin menambah, mengubah, memblokir, dan menghapus kartu, serta memilih pintu mana yang boleh dibuka kartu itu, supaya akses mengikuti data.
4. Sebagai pengelola, saya ingin melihat log tap terbaru per pintu dan peringatan pintu yang lama tidak sinkron supaya saya tahu kunci masih terhubung ke server.
5. Sebagai pengelola, saya ingin menambah pintu kedua lewat data saja supaya pemasangan berikutnya tidak mengubah struktur aplikasi atau firmware.
6. Sebagai dosen, saya ingin LED hijau dan bunyi singkat saat kartu diterima, serta LED merah dan bunyi singkat saat ditolak, supaya terlihat apakah pintu merespons.

**Acceptance Criteria:**

- UID ada di salinan lokal pintu itu: relay memutus arus EM lock selama `unlock_seconds`, lalu mengunci lagi. Tidak ada sensor posisi pintu. Sebelum sinkron pertama, firmware memakai 5 detik.
- UID tidak ada di salinan: pintu tetap terkunci.
- Kedua kejadian masuk antrean log. Tombol keluar tidak dicatat.
- WiFi diputus: kartu sah tetap membuka pintu dari salinan terakhir.
- Tombol keluar membuka pintu walau ESP32 dicabut.
- Dashboard memakai login sesi Laravel. Pendaftaran tidak punya rute. Dua akun admin dibuat lewat seeder.
- Kartu: tambah, ubah, blokir atau aktifkan, hapus. Nama pemilik boleh kosong. Saat simpan, pengelola memilih pintu yang boleh dibuka kartu itu (baris `door_access`). Kartu tanpa pintu tidak membuka pintu mana pun.
- Ringkasan menampilkan jumlah kartu aktif dan total.
- Log terbaru di atas, bisa disaring per pintu.
- Pintu: tambah dan ubah nama, lokasi, lama buka, serta status aktif. Slug diisi saat pintu dibuat dan tidak diubah.
- Pintu dengan `last_sync_at` kosong atau lebih dari 48 jam yang lalu tampil sebagai bermasalah.
- Indikator, diuji pada tahapnya sendiri, bukan pada uji 50 tap: kartu sah menyalakan LED hijau selama `unlock_seconds` dan buzzer aktif sekitar 0,2 detik. Kartu ditolak menyalakan LED merah selama 1 detik dan buzzer aktif sekitar 0,2 detik. Pintu tetap mengikuti aturan kunci di atas.

**Non-Goals:**

- Buka pintu lewat iPhone, BLE, atau aplikasi ponsel.
- Keamanan ketat. Kartu RFID murah yang mudah ditiru diterima. Daftar UID dan log API tidak dirahasiakan.
- Peran dashboard yang berbeda-beda.
- Memakai kunci bawaan pintu. Kunci bawaan dibiarkan tidak mengunci.
- Batas waktu akses. `door_access` hanya pasangan pintu dan kartu, tanpa kolom masa berlaku.
- Mencatat tombol keluar.
- Domain dan HTTPS. Belum ada domain. Versi pertama boleh HTTP.

## 3. AI System Requirements

Tidak berlaku. Sistem ini tidak memakai model AI.

## 4. Technical Specifications

**Architecture Overview:**

Satu ESP32 untuk satu pintu. Firmware Arduino/C++. Pembaca PN532. Relay 1 kanal, kontak NO, pada GPIO yang tidak aktif saat boot (bukan pin strap 0, 2, 12, atau 15), supaya relay tidak menyala sesaat saat ESP32 menyala. EM lock 180 kg hanya dapat arus saat ESP32 sengaja menyalakan relay. ESP32 mati, reset, atau watchdog berarti pintu terbuka.

Alur kartu: PN532 membaca UID, firmware mencocokkan salinan lokal. Cocok maka relay melepas EM lock selama `unlock_seconds`, lalu mengunci lagi tanpa menunggu daun pintu tertutup. Setiap tap masuk antrean di flash (LittleFS) dan dikirim segera jika WiFi ada.

LED hijau, LED merah, dan buzzer aktif dipasang pada GPIO yang juga tidak aktif saat boot. Keduanya tidak berada pada jalur arus EM lock. Saat tahap indikator: akses diterima menyalakan LED hijau selama `unlock_seconds` dan membunyikan buzzer sekitar 0,2 detik. Akses ditolak menyalakan LED merah selama 1 detik dan membunyikan buzzer sekitar 0,2 detik. Sebelum tahap itu, firmware tidak menunggu LED atau buzzer untuk membuka kunci.

Alur keluar: tombol normally closed dipasang seri pada arus EM lock, tidak lewat ESP32.

Salinan lokal hanya berisi UID kartu `is_active` yang punya baris `door_access` untuk pintu itu. Lama buka ikut dari server. Pintu `is_active = false` tetap disinkronkan, dengan `uids` kosong, supaya tidak ada kartu yang membuka.

Sinkron pukul 09.00 WIB dan sekali setiap ESP32 menyala. Gagal maka ulang tiap 30 menit. Selama gagal, salinan terakhir tetap dipakai. Jam perangkat disetel dari `server_time` setiap sinkron berhasil. Sebelum itu, jam diambil dari NTP saat online supaya jadwal 03.00 jalan. Jika jam belum pernah tersetel, log dikirim tanpa `at` dan server mengisi waktu penerimaan.

Antrean paling banyak 500 entri. Jika penuh, entri tertua dibuang. Satu permintaan log paling banyak 100 entri. Entri dihapus dari antrean hanya setelah jawaban 200. Timeout, 5xx, atau 422: entri tetap di antrean.

Perangkat keras lain: EM lock 180 kg dengan bracket, plat besi di daun pintu dan magnet di kusen, sejajar rapat. Adaptor 12V, arus minimal dua kali label EM lock, tahan menyala terus. Step-down 12V ke 5V untuk ESP32.

**Integration Points:**

Server Laravel 13, PHP 8.5, MySQL, di VPS Ubuntu yang sudah menjalankan proyek Laravel lain. Folder, `.env`, konfigurasi web server, dan database sendiri.

Pintu dikenali dari slug di alamat, bukan dari header. Tidak ada token.

`GET /api/v1/doors/pintu-1/sync`

```json
{
  "server_time": "2026-11-30T03:00:12+07:00",
  "unlock_seconds": 5,
  "uids": ["A1B2C3D4", "04A1B2C3D4E5F6"]
}
```

`POST /api/v1/doors/pintu-1/logs`

```json
{
  "logs": [
    {"uid": "A1B2C3D4", "granted": true, "reason": "ok", "at": "2026-11-29T10:15:03+07:00"}
  ]
}
```

Jawaban sukses `200` dengan `{"accepted": 1}`. Slug tidak dikenal: `404`, dan ESP32 tidak mengubah salinan atau antrean. Badan permintaan tidak valid atau lebih dari 100 entri: `422`, antrean tidak dihapus. Alasan dari ESP32 hanya `ok` (UID ada di salinan) atau `unknown_card`. Duplikat sesekali, karena jawaban 200 hilang di jalan, diterima. Sinkron yang berhasil mengisi `doors.last_sync_at`.

UID: hex huruf besar tanpa pemisah, 8 karakter (4 byte) atau 14 karakter (7 byte). Server menyimpan dan membandingkan dalam huruf besar.

| Tabel | Kolom |
| --- | --- |
| `doors` | id, name (100), slug (50, unik, tetap), location (150, boleh kosong), unlock_seconds (default 5), is_active, last_sync_at (boleh kosong), created_at |
| `cards` | id, uid (unik, hex huruf besar), holder_name (100, boleh kosong), is_active, created_at |
| `door_access` | door_id dan card_id (kunci gabungan) |
| `access_logs` | id (bigint), door_id, card_uid, granted, reason (30, boleh kosong), accessed_at |
| `users` | akun admin bawaan Laravel, bukan pemilik kartu |

Dokumen ini adalah sumber migrasi. File SQL terpisah tidak dipakai.

**Security & Privacy:**

API sinkron dan log bersifat terbuka bagi siapa pun yang tahu slug. Slug versi pertama berupa nama pendek yang bisa ditebak, misalnya `pintu-1`. Daftar UID yang bocor diterima, karena kartu memang mudah ditiru. Log palsu dari internet juga diterima: dashboard bisa tidak sesuai kenyataan, dan tabel log bisa ditumpuk.

Nama pemilik kartu opsional dan hanya tampil di dashboard admin. Tidak ada akun per dosen.

## 5. Risks & Roadmap

**Phased Rollout:**

Tahap berikutnya dimulai setelah tahap sebelumnya lulus ujinya.

1. **MVP, uji mekanis.** Pastikan lidah latch tidak menahan daun pintu. Pasang EM lock. Uji terkunci dan terbuka dengan adaptor langsung, tanpa ESP32.
2. **MVP, satu pintu.** ESP32, PN532, relay, dan tombol keluar, dengan UID tertanam di firmware. Lulus uji yang tidak memakai server: 50 tap, cabut listrik, matikan ESP32, putus WiFi, kartu asing tetap terkunci, tombol keluar saat ESP32 dicabut. LED dan buzzer belum menjadi syarat lulus.
3. **v1, server.** Migrasi, kedua endpoint, dua akun admin, di VPS.
4. **v1, sinkron firmware.** Ambil daftar, antrean log, jadwal 09.00 WIB, ulang 30 menit.
5. **v1, dashboard.** Kartu beserta pilihan pintunya, jumlah kartu, log, pintu, peringatan 48 jam.
6. **v1.1, indikator.** LED hijau, LED merah, dan buzzer aktif, dengan perilaku di bagian 2. Uji kunci di tahap 2 tetap berlaku.
7. **v1.1, pintu kedua.** Tambah baris `doors` dan `door_access`, pasang ESP32 kedua yang memanggil slug-nya sendiri. Tidak ada perubahan struktur.


**Technical Risks:**

- Latch bawaan masih belum diperiksa. Kalau latch menahan pintu, EM lock yang lepas tidak membuat pintu bisa dibuka.
- Magnet dan plat tidak sejajar: pintu mudah lepas atau macet.
- Adaptor kurang arus atau panas karena menyala terus.
- Kartu baru atau diblokir baru berlaku pada sinkron berikutnya, paling lama sekitar 24 jam.
- Jam belum tersinkron: waktu log memakai waktu penerimaan server, bukan waktu tempel.
- Antrean di atas 500 membuang tap tertua. Tap itu tidak masuk database.
- `POST` log tanpa rahasia bisa diisi dari luar.