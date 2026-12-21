# SIFORLock

Dashboard dan API untuk kunci pintu ruang dosen. Pintu dibuka kartu RFID lewat ESP32 dan pembaca PN532, lalu terkunci lagi menurut waktu. Repositori ini adalah sisi server (Laravel 13, PHP 8.5). Firmware ESP32 tidak ada di sini.

Spesifikasi lengkap ada di [docs/PRD.md](docs/PRD.md). Cara memasang di VPS yang sudah berisi proyek Laravel lain ada di [docs/hosting-vps.md](docs/hosting-vps.md).

## Menjalankan

```powershell
composer run setup
php artisan db:seed
php artisan serve
```

`composer run setup` memasang dependensi, menyalin `.env`, membuat kunci aplikasi, migrasi, dan membangun aset tampilan. Buka `http://127.0.0.1:8000`.

Akun lokal dari seeder, kata sandi keduanya `password`:

- `faris@siforlock.test`
- `dosen@siforlock.test`

Ganti kata sandi itu sebelum server bisa dijangkau dari luar mesin ini.

## Dashboard

Login sesi. Tidak ada halaman pendaftaran.

- Ringkasan: tombol buka pintu per pintu, dan jumlah kartu aktif dan total. Tombol hanya aktif jika pintunya aktif dan ESP32-nya online. Setiap perintah dicatat di tabel `remote_unlocks` beserta akun yang menekannya.
- Pintu: nama, lokasi, lama terbuka, dan status aktif. Slug diisi sekali dan tidak berubah. Pintu yang belum pernah sinkron, atau sinkronnya lebih dari 48 jam, ditandai bermasalah.
- Kartu: UID, nama pemilik, blokir, dan pintu mana yang boleh dibuka.
- Perangkat: status ESP32 tiap pintu dan tombol untuk memintanya sinkron sekarang.
- Log tap, terbaru di atas, bisa disaring per pintu.

UID boleh diketik dengan titik dua, misalnya `04:18:C5:82:5F:2B:80`. Yang tersimpan `0418C5825F2B80`.

## API untuk ESP32

Tidak ada token. Pintu dikenali dari slug.

`GET /api/v1/doors/pintu-1/sync`

```json
{
  "server_time": "2026-11-30T03:00:12+07:00",
  "unlock_seconds": 5,
  "uids": ["A1B2C3D4", "0418C5825F2B80"]
}
```

Pintu nonaktif tetap menjawab 200 dengan `uids` kosong. Slug yang tidak ada dijawab 404.

Respons menyertakan header `ETag` dan `X-Server-Time`. Jika ESP32 mengirim `If-None-Match` yang cocok dengan `ETag` terkini, server menjawab `304 Not Modified` tanpa body sambil tetap memperbarui `last_sync_at`.

`POST /api/v1/doors/pintu-1/heartbeat`

```json
{"etag": "\"...\"", "ip": "192.168.1.12", "rssi": -58, "uptime_seconds": 3720, "reader_ok": true, "card_count": 3, "pending_logs": 0, "lock_disabled": false}
```

Dikirim ESP32 setiap 3 detik. Semua kolom opsional, `etag` diambil dari `/sync` terakhir. Jawabannya `{"enrolling": false, "sync_required": false, "open_door": false, "lock_command": null}`. `sync_required` bernilai `true` jika `etag` tidak cocok dengan data terkini atau tombol sinkron di halaman Perangkat ditekan, lalu ESP32 memanggil `/sync`.

`open_door` bernilai `true` satu kali setelah tombol "Buka pintu" di Ringkasan ditekan, lalu ESP32 membuka kunci selama `unlock_seconds` seperti saat kartu valid ditempel. Perintah berlaku 12 detik dan hanya diserahkan sekali, jadi heartbeat berikutnya kembali `false`. ESP32 yang baru terhubung lagi tidak menjalankan perintah lama. Server tidak menerima konfirmasi bahwa pintu benar-benar terbuka, hanya bahwa perintah sudah diserahkan.

`lock_command` berisi `"disable"` atau `"enable"` satu kali setelah tombol "Matikan kunci" atau "Hidupkan kunci" di Ringkasan ditekan, selain itu `null`. Saat menerima `"disable"`, ESP32 membiarkan relay menyala (pintu terbuka terus) dan menyimpan status ini di NVS, sehingga tetap berlaku setelah listrik padam. Kunci aktif lagi saat ESP32 menerima `"enable"` atau tombol reset ESP32 ditekan. Perintah berlaku 12 detik dan hanya diserahkan sekali, dan perintah `"disable"` untuk pintu nonaktif dibuang. ESP32 melaporkan status kunci yang sebenarnya lewat `lock_disabled` di setiap heartbeat, dan dashboard menampilkan status dari laporan itu, termasuk saat kunci dihidupkan lewat tombol fisik.

`POST /api/v1/doors/pintu-1/logs`

```json
{
  "logs": [
    {"uid": "A1B2C3D4", "granted": true, "reason": "ok", "at": "2026-11-29T10:15:03+07:00"}
  ]
}
```

Jawaban sukses `{"accepted": 1}`. Paling banyak 100 entri. Alasan hanya `ok` atau `unknown_card`. Tanpa `at`, server memakai waktu penerimaan. Lebih dari 100 entri, atau alasan lain, dijawab 422 dan tidak ada baris yang ditulis.

## Uji

```powershell
php artisan test
```
