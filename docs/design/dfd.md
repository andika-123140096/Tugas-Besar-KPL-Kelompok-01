# DFD Warung Komok

Tahap SDL: Design (Minggu 2). DFD ini dipakai sebagai dasar threat modeling STRIDE di `docs/security/`. Semua elemen di bawah (entitas, proses, penyimpanan, aliran data, dan trust boundary) ditelusuri satu per satu saat menyusun tabel STRIDE.

## Trust boundary

| ID | Batas | Alasan |
| --- | --- | --- |
| TB1 | Internet / browser dan server aplikasi (Nginx dan app) | Semua input dari browser dianggap tidak tepercaya (form, parameter, header, cookie, dan file upload). Jalur deploy SSH terpisah dari HTTP dan hanya untuk operator runtime; image GHCR memakai autentikasi dan digest rilis. |
| TB2 | Proses aplikasi dan penyimpanan (MySQL, volume file privat) | Akses bisnis hanya lewat aplikasi: query terparameter dan upload lewat service. Backup operasional memakai akses runtime di server, disimpan privat dan tidak diekspos lewat HTTP. |
| TB3 | Cloudflare WAF/TLS dan Nginx origin staging | HTTPS berhenti di Cloudflare; koneksi ke port 80 origin memakai HTTP biasa. Nginx mengecek IP Cloudflare, domain, dan header rahasia sebelum mempercayai metadata pengunjung. Password, cookie, dan token tetap rawan disadap jika ada yang menguasai jalur edge–origin. |

Di staging, semua traffic HTTP browser lewat Cloudflare WAF/TLS terlebih dahulu (HTTPS ke Cloudflare, lalu HTTP ke origin lewat TB3). DFD level 1 merinci aliran bisnis logisnya, yang juga melewati jalur ini. WAF tidak menggantikan autentikasi/otorisasi aplikasi dan tidak mengenkripsi koneksi edge–origin.

## DFD level 0 (konteks)

![DFD level 0](diagram/dfd-level-0.jpg)

## DFD level 1

Untuk keterbacaan, DFD level 1 dipecah per proses (`P1` sampai `P8`).

### P1 — Autentikasi, akun, dan sesi sendiri

![DFD level 1: P1 — autentikasi dan akun](diagram/dfd-level-1-p1.jpg)

### P2 — Katalog dan keranjang

![DFD level 1: P2 — katalog dan keranjang](diagram/dfd-level-1-p2.jpg)

### P3 — Checkout

![DFD level 1: P3 — checkout](diagram/dfd-level-1-p3.jpg)

### P4 — Pembayaran dan verifikasi pesanan

![DFD level 1: P4 — pembayaran dan pesanan](diagram/dfd-level-1-p4.jpg)

### P5 — Administrasi akun

![DFD level 1: P5 — administrasi akun](diagram/dfd-level-1-p5.jpg)

### P6 — Produk, statistik, dan audit log

![DFD level 1: P6 — produk, statistik, dan audit log](diagram/dfd-level-1-p6.jpg)

### P7 — Scheduler

![DFD level 1: P7 — scheduler](diagram/dfd-level-1-p7.jpg)

### P8 — Pengaturan warung

![DFD level 1: P8 — pengaturan warung](diagram/dfd-level-1-p8.jpg)

## Daftar elemen

### Entitas eksternal

| ID | Entitas | Dipercaya? | Keterangan |
| --- | --- | --- | --- |
| E1 | Pengunjung | Tidak | Belum login, hanya melihat produk, registrasi, login, dan memakai link reset atau setup |
| E2 | Pembeli | Tidak | Hanya data dan sesi miliknya |
| E3 | Staf | Sebagian | Akun pembeli, pesanan, produk, serta sesi sendiri |
| E4 | Owner | Sebagian | Akun staf, chart sederhana, audit log, pengaturan warung, serta sesi sendiri |
| E5 | Operator setup | Akses runtime terprivilegi | Menjalankan seeder owner awal di dalam boundary server; bukan role aplikasi atau pengguna endpoint HTTP. Pada staging, akses operasional melalui user host `deploy` dan workflow GitHub Actions yang dipicu saat GitHub Release dipublikasikan; grup Docker memberikan hak setara root. |
| E6 | Cloudflare WAF/TLS | Metadata dipercaya terbatas pada peer/domain/header origin yang diverifikasi | Mengakhiri HTTPS browser, menerapkan WAF, dan meneruskan request/respons ke origin HTTP staging; bukan role aplikasi. Memiliki akses ke isi HTTP. |

### Proses

| ID | Proses | Rute utama |
| --- | --- | --- |
| P1 | Autentikasi, pengaturan akun, sesi sendiri | `/register`, `/login`, `/logout`, `/reset/{token}`, `/akun/*`; alamat hanya pembeli: `GET /akun/alamat`, `PATCH /akun/alamat`; sesi semua role: `GET /akun/sesi`, `DELETE /akun/sesi/lainnya`, `DELETE /akun/sesi/{handle}` |
| P2 | Katalog dan keranjang | `/`, `/produk/{product}/foto`, `/keranjang*` |
| P3 | Checkout | `/checkout` |
| P4 | Pembayaran dan verifikasi pesanan | `/pesanan/*`, `/staf/pesanan/*` |
| P5 | Administrasi akun | `/staf/pembeli/*`, `/owner/staf*`; seeder owner awal melalui akses runtime, tanpa rute HTTP |
| P6 | Produk, statistik, audit log | `/staf/produk*`, `/owner/statistik`, `/owner/audit-log*` |
| P7 | Scheduler | Tidak ada rute, berjalan di dalam container app |
| P8 | Pengaturan warung | `GET /owner/pengaturan`, `PATCH /owner/pengaturan`, `GET /owner/pengaturan/qris` |

### Penyimpanan data

| ID | Penyimpanan | Data sensitif |
| --- | --- | --- |
| D1 | users, sessions, password_reset_tokens | Hash password, nomor telepon, alamat lengkap, patokan dan wilayah pembeli, hash token reset, payload sesi |
| D2 | products, cart_items | Stok dan harga (integritas) |
| D3 | orders, order_items | Nama, alamat lengkap, patokan, wilayah dan nomor telepon salinan, ongkir, total, referensi QRIS, alasan penolakan, waktu selesai |
| D4 | audit_logs | IP, username yang diketik pelaku, metadata. Tidak boleh memuat password atau token |
| D5 | Volume file privat | Bukti bayar (pemilik dan staf), foto produk (publik), QRIS (pemilik pesanan dan staf melalui pesanan, owner melalui pengaturan) |
| D6 | store_settings | Integritas ongkir dan gambar QRIS; hanya owner dapat mengubah |

### Aliran data yang melintasi trust boundary

| Aliran | Melintasi | Pengendalian |
| --- | --- | --- |
| Semua request dari browser ke P1 sampai P6 serta P8 | TB1 dan TB3 pada staging | HTTPS publik Cloudflare, HTTP origin dengan verifikasi peer/header; rate limit, validasi server; CSRF untuk perubahan data; autentikasi dan otorisasi sesuai rute, dengan pengecualian rute publik |
| Upload gambar ke P4, P6, dan P8 | TB1 lalu TB2 | JPEG atau PNG, maksimal 2 MiB, tipe dari isi file, re-encode GD, nama acak, penyimpanan di luar folder publik; bukti pembayaran (P4) dan foto produk (P6) tanpa batas dimensi aplikasi, QRIS (P8) maksimal 2048 × 2048 piksel |
| Link reset atau setup ke staf atau owner | TB1 | Token acak panjang disimpan sebagai hash, berlaku 1 jam, sekali pakai, ditampilkan sekali; hanya link terbaru akun target yang berlaku. Petugas menyerahkan manual lewat WhatsApp pribadi ke nomor pemilik yang telah dikonfirmasi |
| E5 → P5 → D1/D4: seed owner awal | Jalur runtime di dalam TB1, lalu TB2 saat penyimpanan | Kredensial environment, validasi 10–128 karakter dan Argon2id, role server, inisialisasi hanya jika owner belum ada, transaksi/audit, tanpa keluaran rahasia. Akses runtime tidak diberikan kepada role aplikasi |
| Query dari proses ke D1 sampai D4 dan D6 | TB2 | ORM atau parameter binding, tanpa raw query dari input |
| Penyajian file dari D5 ke browser | TB2 lalu TB1 | Route Laravel, otorisasi bukti bayar dan QRIS sesuai konteks akses, `nosniff`, Content-Type tetap |
| Daftar dan pengakhiran sesi sendiri melalui P1 | TB1 lalu TB2 | Filter pemilik di server, handle HMAC, batas umur sesi, CSRF dan konfirmasi password untuk pengakhiran, tanpa ID sesi mentah |
| Ongkir dan QRIS dari owner melalui P8 | TB1 lalu TB2 | Hanya owner, validasi ongkir rupiah bulat Rp0–Rp1.000.000 dan upload, transaksi pengaturan/audit; nilai disalin saat checkout |
| Alamat pembeli melalui P1 dan checkout P3 | TB1 lalu TB2 | Hanya alamat sendiri; desa/kelurahan dari empat pilihan, wilayah administratif diturunkan server, alamat lengkap bebas wajib dan patokan opsional masing-masing maksimal 255 karakter; escape saat ditampilkan |

## Aturan lintas proses

- **Password dan pemulihan.** P1 memvalidasi panjang password 10–128 karakter. Ganti password lewat pengaturan wajib memakai password saat ini, lalu langsung mengakhiri semua sesi akun (termasuk perangkat yang sedang dipakai) dan membatalkan token reset/setup yang belum terpakai dalam transaksi yang sama—request lama tidak boleh menghidupkan sesi lagi. P1/P5 menyerialisasi penerbitan ulang dan pemakaian token per akun agar link lama otomatis batal saat link baru dibuat. Pengiriman lewat WhatsApp dilakukan manual di luar aplikasi (tanpa API/integrasi), jadi verifikasi penerima tetap mengandalkan prosedur petugas.
- **Owner awal.** P5 menerima perintah seed internal dari E5, membuat owner pertama memakai kredensial environment dan hash Argon2id, mengunci baris D6 `id=1` untuk serialisasi, dan mencatat `owner.seeded` ke D4 dalam satu transaksi. E5 berada di dalam boundary server lewat akses runtime, jadi tidak menambah trust boundary atau role baru. Seed ulang tidak mengubah owner/akun lain, seed bersamaan tidak membuat owner ganda, dan jalur ini tidak dipakai untuk reset owner.
- **Hapus permanen.** Saat P6 menghapus produk, item keranjang terkait ikut hilang dan `order_items.product_id` menjadi NULL. P4 dan P7 hanya mengembalikan stok untuk produk yang masih ada, sedangkan riwayat pesanan lama tetap aman karena memakai salinan item. Saat P5 menghapus akun staf, sesi dan token milik staf tersebut ikut terhapus, sementara referensi staf di pesanan dan audit berubah jadi NULL. Hak hapus produk tetap di staf, dan hapus akun staf di owner.
- **Blokir pelanggan.** P5 menyimpan alasan blokir (1–255 karakter) di D1 dan salinannya di D4 dalam satu transaksi. Aksi blokir/buka blokir menaikkan `session_version` serta membatalkan sesi dan token yang belum dipakai. Saat blokir dibuka, password lama langsung aktif kembali tanpa menghidupkan sesi atau link lama, dan pesanan yang ada tidak dibatalkan.
- **Sesi sendiri.** P1 melayani ketiga role untuk melihat dan mengakhiri sesi miliknya sendiri, tanpa memberi akses ke sesi pengguna lain. Baris sesi kedaluwarsa yang belum sempat dibersihkan P7 tidak ditampilkan sebagai sesi aktif.
- **Empat wilayah layanan.** P1 dan P3 memakai pemetaan tetap dari [tabel wilayah layanan](README.md#wilayah-layanan-dan-alamat-pengiriman): Way Huwi → Jati Agung/Lampung Selatan; Perumnas Way Kandis, Pematang Wangi, dan Way Kandis → Tanjung Senang/Bandar Lampung, dengan provinsi Lampung dan negara Indonesia. Server menolak pilihan di luar daftar dan mengisi kecamatan/kabupaten dari konfigurasi aplikasi, bukan dari input browser dan tanpa tabel wilayah tambahan.
- **Alamat dan patokan.** P1 menyimpan alamat lengkap wajib (maks 255 karakter setelah trim), patokan opsional (maks 255 karakter), dan wilayah pembeli ke D1. P3 mengecek ulang profil dari D1 saat checkout lalu menyalinnya ke D3, sehingga perubahan profil di kemudian hari tidak mengubah pesanan lama. Form mengingatkan pembeli agar alamat sesuai dengan desa/kelurahan yang dipilih (tanpa verifikasi lokasi fisik otomatis).
- **Pengaturan semua role.** P1 menangani profil, password, dan sesi sendiri untuk pembeli, staf, dan owner, sementara alamat pengiriman di P1 khusus untuk pembeli dan P8 khusus untuk owner (ongkir dan QRIS). Pembatasan ini dijaga di tampilan maupun otorisasi server.
- **Pengaturan dan statistik.** P8 hanya mengatur ongkir tetap dan gambar QRIS. P3 menyalin nilainya ke pesanan saat checkout, dan P4 menampilkan QRIS berdasarkan salinan pesanan tersebut sehingga perubahan QRIS oleh owner tidak memengaruhi pesanan lama. P6 menghitung chart jumlah pesanan dari `created_at` dan omzet produk pesanan selesai dari `completed_at`, sesuai definisi di `architecture.md`.
