# DFD Warung Komok

Tahap SDL: Design (Minggu 2). DFD dipakai sebagai dasar threat modeling STRIDE (`docs/security/`). Setiap elemen di bawah (entitas, proses, penyimpanan, aliran data, trust boundary) ditelusuri satu per satu saat menyusun tabel STRIDE.

## Trust boundary

| ID | Batas | Alasan |
| --- | --- | --- |
| TB1 | Internet / browser dan server aplikasi (Nginx dan app) | Semua input dari browser tidak dipercaya, termasuk form, parameter, header, cookie, dan file upload. Jalur deployment SSH terpisah dari HTTP dan hanya untuk operator runtime; image GHCR memerlukan autentikasi serta digest rilis. |
| TB2 | Proses aplikasi dan penyimpanan (MySQL, volume file privat) | Jalur bisnis hanya melalui aplikasi: query terparameter dan file melalui service upload. Backup operasional memakai akses runtime terprivilegi di server, disimpan privat dan tidak dilayani HTTP. |
| TB3 | Cloudflare WAF/TLS dan Nginx origin staging | HTTPS berhenti di Cloudflare; koneksi ke port 80 origin berupa HTTP. Nginx memeriksa sumber IP Cloudflare, domain dan header rahasia sebelum menerima metadata pengunjung. Password, cookie dan token tetap dapat terpapar pada pihak yang menguasai jalur edge–origin. |

Pada staging, semua aliran HTTP browser melewati Cloudflare WAF/TLS: HTTPS di sisi browser dan HTTP ke origin melalui TB3. DFD level 1 merinci aliran bisnis logis; konektor browser pada level itu juga melewati jalur ini. WAF tidak menggantikan autentikasi/otorisasi aplikasi atau mengenkripsi koneksi edge–origin.

## DFD level 0 (konteks)

```mermaid
flowchart LR
    V["Pengunjung"]
    PB["Pembeli"]
    ST["Staf"]
    OW["Owner"]

    CF["E6 Cloudflare WAF/TLS"]

    subgraph TB1["TB1: server aplikasi"]
        OP["E5 Operator setup<br/>akses runtime internal"]
        P0("P0<br/>Aplikasi web<br/>Warung Komok")

        subgraph TB2["TB2: penyimpanan"]
            DB[("Database MySQL")]
            FS[("File privat<br/>bukti bayar, foto produk, QRIS")]
        end
    end

    V -- "registrasi, kredensial, lihat produk" --> CF
    PB -- "kredensial, profil, desa/kelurahan,<br/>alamat lengkap/patokan, sesi sendiri, keranjang,<br/>checkout, bukti bayar" --> CF
    ST -- "profil/keamanan sendiri, kelola produk, proses pesanan,<br/>sesi sendiri, reset dan blokir pembeli" --> CF
    OW -- "profil/keamanan sendiri, kelola staf, sesi sendiri,<br/>pengaturan ongkir/QRIS, lihat statistik dan audit log" --> CF

    CF -- "halaman publik, status, formulir reset" --> V
    CF -- "halaman, status pesanan, QRIS, sesi sendiri" --> PB
    CF -- "daftar, detail pesanan, link reset, sesi sendiri" --> ST
    CF -- "chart sederhana, audit log,<br/>pengaturan, link setup, sesi sendiri" --> OW
    CF <-->|"HTTP origin: request/respons,<br/>TB3, metadata dan header rahasia"| P0
    OP -- "jalankan seed owner,<br/>kredensial environment" --> P0
    P0 -- "hasil setup tanpa kredensial" --> OP

    P0 <-->|"SQL terparameter"| DB
    P0 <-->|"file hasil re-encode"| FS
```

## DFD level 1

```mermaid
flowchart LR
    V["Pengunjung"]
    PB["Pembeli"]
    ST["Staf"]
    OW["Owner"]

    subgraph TB1["TB1: server aplikasi"]
        OP["E5 Operator setup<br/>akses runtime internal"]
        P1("P1<br/>Autentikasi, akun,<br/>sesi sendiri")
        P2("P2<br/>Katalog dan keranjang")
        P3("P3<br/>Checkout")
        P4("P4<br/>Pembayaran dan<br/>verifikasi pesanan")
        P5("P5<br/>Administrasi akun")
        P6("P6<br/>Produk, statistik,<br/>audit log")
        P7("P7<br/>Scheduler")
        P8("P8<br/>Pengaturan warung")

        subgraph TB2["TB2: penyimpanan"]
            D1[("D1 users, sessions,<br/>password_reset_tokens")]
            D2[("D2 products,<br/>cart_items")]
            D3[("D3 orders,<br/>order_items")]
            D4[("D4 audit_logs")]
            D5[("D5 file privat")]
            D6[("D6 store_settings")]
        end
    end

    V -- "registrasi, kredensial" --> P1
    PB -- "kredensial, profil, desa/kelurahan,<br/>alamat lengkap/patokan, password lama/baru,<br/>lihat/akhiri sesi sendiri" --> P1
    ST -- "kredensial, profil, password lama/baru,<br/>lihat/akhiri sesi sendiri" --> P1
    OW -- "kredensial, profil, password lama/baru,<br/>lihat/akhiri sesi sendiri" --> P1
    P1 <--> D1
    P1 -- "login.failed, password.changed, password.reset,<br/>session.revoked, session.others_revoked" --> D4
    P1 -- "hasil akun, daftar sesi sendiri" --> PB
    P1 -- "hasil akun, daftar sesi sendiri" --> ST
    P1 -- "hasil akun, daftar sesi sendiri" --> OW
    P1 -- "empat pilihan desa/kelurahan,<br/>wilayah otomatis, hasil simpan alamat" --> PB

    V -- "lihat produk" --> P2
    PB -- "cari produk, item keranjang" --> P2
    P2 <--> D2

    PB -- "data checkout" --> P3
    D1 -- "profil dan alamat/patokan pembeli" --> P3
    P3 <--> D2
    D6 -- "ongkir dan referensi QRIS saat checkout" --> P3
    P3 -- "pesanan, item, salinan alamat/patokan,<br/>wilayah hasil pemetaan server" --> D3
    P3 -- "ringkasan pesanan atau hasil validasi alamat" --> PB
    P3 -- "order.created" --> D4

    PB -- "gambar bukti bayar" --> P4
    ST -- "konfirmasi, tolak + alasan,<br/>kirim, selesai" --> P4
    P4 <--> D3
    P4 -- "kembalikan stok produk yang masih ada saat ditolak" --> D2
    P4 -- "bukti bayar" --> D5
    D5 -- "bukti bayar, QRIS sesuai referensi pesanan" --> P4
    P4 -- "detail/status pesanan, QRIS, bukti bayar" --> PB
    P4 -- "detail/status pesanan, bukti bayar" --> ST
    P4 -- "payment_proof.uploaded,<br/>order.status_changed" --> D4

    ST -- "reset, blokir, buka blokir pembeli" --> P5
    OW -- "buat, reset, hapus staf" --> P5
    OP -- "jalankan seed owner,<br/>kredensial environment" --> P5
    P5 -- "hasil setup tanpa kredensial" --> OP
    P5 <--> D1
    P5 -- "audit aksi akun" --> D4
    P5 -- "kunci id=1 untuk serialisasi seed owner" --> D6
    P5 -- "link reset atau setup (sekali)" --> ST
    P5 -- "link setup (sekali)" --> OW

    ST -- "tambah, ubah, hapus produk, stok" --> P6
    OW -- "minta statistik, audit log" --> P6
    P6 <--> D2
    P6 -- "foto produk" --> D5
    D3 -- "agregat jumlah pesanan dan omzet produk" --> P6
    P6 -- "putus referensi produk saat hapus permanen" --> D3
    P6 -- "stock_changed, product.deleted" --> D4
    D4 -- "audit log" --> P6
    P6 -- "chart 7/30 hari, audit log" --> OW

    P7 -- "batalkan kedaluwarsa,<br/>kembalikan stok" --> D3
    P7 -- "kembalikan stok produk yang masih ada" --> D2
    P7 -- "hapus token kedaluwarsa,<br/>sesi tidak aktif 30 hari" --> D1
    P7 -- "order.expired" --> D4

    OW -- "lihat/ubah ongkir, unggah QRIS" --> P8
    P8 <--> D6
    P8 -- "gambar QRIS baru" --> D5
    D5 -- "gambar QRIS pengaturan" --> P8
    P8 -- "settings.updated" --> D4
    P8 -- "pengaturan dan pratinjau QRIS" --> OW
```

## Daftar elemen

### Entitas eksternal

| ID | Entitas | Dipercaya? | Keterangan |
| --- | --- | --- | --- |
| E1 | Pengunjung | Tidak | Belum login, hanya melihat produk, registrasi, login, dan memakai link reset atau setup |
| E2 | Pembeli | Tidak | Hanya data dan sesi miliknya |
| E3 | Staf | Sebagian | Akun pembeli, pesanan, produk, serta sesi sendiri |
| E4 | Owner | Sebagian | Akun staf, chart sederhana, audit log, pengaturan warung, serta sesi sendiri |
| E5 | Operator setup | Akses runtime terprivilegi | Menjalankan seeder owner awal di dalam boundary server; bukan role aplikasi atau pengguna endpoint HTTP. Pada staging, akses operasional melalui user host `deploy` dan workflow `main` yang dipercaya; grup Docker memberikan hak setara root. |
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

- **Password dan pemulihan.** P1 memvalidasi password 10–128 karakter. Perubahan melalui pengaturan mewajibkan password saat ini dan mengakhiri semua sesi akun termasuk perangkat saat ini, membatalkan token reset/setup yang belum dipakai secara atomik, dan tidak dapat dipulihkan request lama. P1/P5 menyerialisasi penerbitan ulang dan konsumsi token per akun agar link lama tidak dipakai sesudah digantikan; pembatalan dan penerbitan baru atomik. Kanal WhatsApp bersifat manual di luar aplikasi, tanpa API/integrasi atau data store baru; kerahasiaan dan kebenaran penerima tetap perlu prosedur operasional.
- **Owner awal.** P5 menerima jalur seed internal dari E5, membuat owner pertama dengan kredensial environment dan hash Argon2id, mengunci baris D6 `id=1` untuk serialisasi, serta mencatat `owner.seeded` ke D4 dalam transaksi yang sama. E5 berada di dalam boundary server karena memerlukan akses runtime; tidak menambah trust boundary atau role aplikasi. Seed ulang tidak mengubah owner/akun lain dan seed bersamaan tidak membuat owner awal ganda. Jalur ini tidak menyediakan reset owner.
- **Hapus permanen.** P6 menghapus produk, item keranjang terkait ikut terhapus dan referensi `order_items.product_id` menjadi NULL. P4 dan P7 hanya mengembalikan stok produk yang masih ada; pesanan lama tetap memakai salinan item. P5 menghapus akun staf beserta sesi dan token miliknya, sementara referensi staf pada pesanan dan audit menjadi NULL. Kewenangan tetap staf untuk produk dan owner untuk akun staf.
- **Blokir pelanggan.** P5 menyimpan alasan wajib 1–255 karakter pada D1 dan salinannya pada D4 dalam transaksi perubahan. Blokir/buka blokir menaikkan versi sesi serta mencabut sesi dan token yang belum dipakai. Buka blokir langsung mengaktifkan password yang ada; sesi/link lama tidak pulih dan pesanan tidak dibatalkan.
- **Sesi sendiri.** P1 melayani ketiga role untuk sesi masing-masing. Pengakhiran sesi sendiri tidak memberi staf/owner hak mengelola sesi akun lain. Baris sesi kedaluwarsa yang tersisa sampai pembersihan P7 tidak muncul sebagai sesi aktif.
- **Empat wilayah layanan.** P1 dan P3 memakai pemetaan tetap sesuai [tabel wilayah layanan](README.md#wilayah-layanan-dan-alamat-pengiriman): Way Huwi → Jati Agung/Lampung Selatan; Perumnas Way Kandis, Pematang Wangi, dan Way Kandis → Tanjung Senang/Bandar Lampung. Provinsi Lampung dan negara Indonesia tetap. Server menolak pilihan di luar daftar dan menyusun kecamatan/kabupaten dari pemetaan, tanpa mempercayai nilai wilayah administratif kiriman browser. Daftar berada di konfigurasi aplikasi, bukan penyimpanan database atau proses pengelolaan wilayah tambahan.
- **Alamat dan patokan.** P1 menyimpan alamat lengkap teks bebas wajib (setelah trim tidak kosong, maksimal 255 karakter), patokan opsional (maksimal 255 karakter), dan wilayah pembeli ke D1. P3 membaca profil dari D1, memvalidasi ulang kelengkapan dan wilayah, lalu menyalin alamat, patokan, serta wilayah hasil pemetaan ke D3. Perubahan profil berikutnya tidak mengubah salinan pesanan. Form mengingatkan pembeli agar alamat sesuai desa/kelurahan yang dipilih; tidak ada verifikasi lokasi fisik otomatis dari teks alamat.
- **Pengaturan semua role.** P1 menangani profil, password, dan sesi sendiri untuk pembeli, staf, dan owner. Pengelolaan alamat pengiriman di P1 hanya untuk pembeli; P8 menangani ongkir dan QRIS khusus owner. Pembatasan berlaku pada tampilan dan otorisasi server.
- **Pengaturan dan statistik.** P8 hanya mengubah ongkir tetap dan gambar QRIS. P3 menyalin nilai pengaturan ke pesanan. P4 menyajikan QRIS yang dirujuk pesanan tersebut, sehingga penggantian oleh owner tidak mengubah instruksi pembayaran pesanan lama. P6 menghitung chart jumlah pesanan dibuat dari `created_at` dan omzet produk pesanan selesai dari `completed_at`, mengikuti definisi di `architecture.md`.
