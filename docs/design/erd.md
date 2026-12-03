# ERD dan Skema Database Warung Komok

Tahap SDL: Design (Minggu 2). Sembilan tabel. Tipe kolom, panjang, dan constraint di bawah adalah usulan desain dan boleh disesuaikan saat migrasi ditulis, selama aturan keamanannya tetap sama.

## Diagram ERD

Diagram ERD dipecah menjadi dua bagian dengan menampilkan kolom utama agar lebih mudah dibaca (detail kolom lengkap ada pada tabel di bawahnya).

### ERD transaksi dan pengaturan warung

![ERD transaksi dan pengaturan warung](diagram/erd-transaksi-pengaturan.jpg)

### ERD akun, sesi, dan audit log

![ERD akun, sesi, dan audit log](diagram/erd-akun-sesi-audit.jpg)

## Detail kolom dan constraint

`users`, `products`, `cart_items`, `orders`, dan `order_items` juga memiliki `created_at` dan `updated_at` bertipe DATETIME NOT NULL. Diagram hanya menampilkan timestamp `orders` yang dipakai untuk statistik. Penyimpanan dan query batas waktu harus memakai konvensi zona waktu yang konsisten; chart dan tampilan menggunakan UTC+7.

### users

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK, auto increment | |
| full_name | VARCHAR(100) | NOT NULL | |
| username | VARCHAR(30) | NOT NULL, UNIQUE | Collation case-insensitive (misalnya `utf8mb4_unicode_ci`) supaya unik tanpa peka huruf besar-kecil. Pendaftaran baru: 3–30 karakter ASCII berupa huruf Latin, angka, titik, underscore, atau tanda minus. |
| password | VARCHAR(255) | NOT NULL | Hash Argon2id (`Hash::make` dengan driver `argon2id`), tidak pernah plaintext; password masukan 10–128 karakter pada registrasi/perubahan/reset/setup/seed owner |
| role | ENUM('pembeli','staf','owner') | NOT NULL, DEFAULT 'pembeli' | Tidak masuk `$fillable`, registrasi menetapkan `pembeli` di server |
| address | VARCHAR(255) | NULL di database; wajib pada form alamat pembeli | Satu teks bebas untuk jalan, gang, nomor rumah, RT/RW, dusun atau perumahan; setelah trim tidak kosong, maksimal 255 karakter |
| delivery_landmark | VARCHAR(255) | NULL | Patokan opsional terpisah dari alamat lengkap, maksimal 255 karakter; teks kosong disimpan sebagai NULL |
| village | VARCHAR(100) | NULL di database; wajib pada form alamat pembeli | Nama kanonis dari empat desa/kelurahan layanan di konfigurasi aplikasi |
| district | VARCHAR(100) | NULL di database; diisi server untuk alamat pembeli | `Jati Agung` untuk Way Huwi; `Tanjung Senang` untuk tiga kelurahan lainnya |
| regency | VARCHAR(100) | NULL di database; diisi server untuk alamat pembeli | `Lampung Selatan` untuk Way Huwi; `Bandar Lampung` untuk tiga kelurahan lainnya; mencakup kabupaten atau kota |
| province | VARCHAR(100) | NULL di database; diisi server untuk alamat pembeli | Selalu `Lampung` bila alamat tersimpan |
| phone | VARCHAR(20) | NOT NULL | Angka dengan plus opsional di awal, tidak harus unik |
| locked_at | DATETIME | NULL | Terisi berarti akun nonaktif |
| lock_reason | ENUM('reset','blocked') | NULL | `reset` untuk reset atau setup akun, `blocked` untuk blokir |
| blocked_reason | VARCHAR(255) | NULL | Alasan blokir baru wajib 1–255 karakter setelah trim; di luar field profil yang dapat diisi pengguna. Dikosongkan saat buka blokir, salinan alasan tetap di audit |
| session_version | BIGINT UNSIGNED | NOT NULL, DEFAULT 0 | Naik saat blokir/buka blokir dan dibandingkan dengan versi pada sesi login; sesi lama tetap ditolak setelah akun aktif lagi |

Alamat pengiriman hanya dipakai pembeli. Kolom `address`, `delivery_landmark`, `village`, `district`, `regency`, dan `province` dibiarkan nullable di database karena tabel `users` juga dipakai staf dan owner yang tidak perlu mengisi alamat. Di form alamat pembeli, alamat lengkap dan desa/kelurahan wajib diisi, lalu server otomatis melengkapi wilayah turunannya. Saat checkout, pesanan ditolak jika alamat profil belum lengkap atau wilayahnya di luar daftar layanan ([tabel wilayah layanan](README.md#wilayah-layanan-dan-alamat-pengiriman)); nilai wilayah dari browser tidak dipakai.

Ganti password lewat pengaturan akun wajib memasukkan password saat ini dan langsung mengakhiri semua sesi milik akun tersebut, termasuk sesi di perangkat yang sedang dipakai. Batas 10–128 karakter adalah batas panjang input password sebelum di-hash (bukan panjang kolom hash 255 karakter), dan input yang kepanjangan langsung ditolak tanpa dipotong. Ganti password juga membatalkan semua token reset/setup yang belum terpakai dalam transaksi yang sama.

Akun owner pertama dibuat lewat seeder khusus setup menggunakan `full_name`, `username`, `phone`, dan password dari environment, dengan `role` ditetapkan `owner` di server dan langsung aktif—tanpa kredensial bawaan di dalam kode. Kalau owner sudah ada, seeder tidak mengubah apa pun; kalau username bentrok dengan akun lain, proses ditolak tanpa mengubah role atau password akun tersebut. Pengecekan dan pembuatan diserialisasi dengan mengunci baris `store_settings.id=1`, lalu pembuatan owner dan audit `owner.seeded` dijalankan dalam satu transaksi (baris `store_settings` tidak diubah). Tidak ada tabel atau kolom tambahan khusus owner.

### sessions

Tabel bawaan driver sesi database Laravel dengan tambahan foreign key sesuai desain ini. `user_id` dipakai untuk mencari dan menghapus sesi per pengguna. Halaman Sesi aktif memakai handle turunan (HMAC dari ID sesi memakai APP_KEY), bukan ID sesi mentah, dan query target selalu dibatasi ke `user_id` pengguna yang login.

Hanya sesi dengan `last_activity` masih dalam rentang `SESSION_LIFETIME=120` menit yang ditampilkan; baris kedaluwarsa yang belum sempat dibersihkan tidak dihitung sebagai sesi aktif. Informasi yang ditampilkan meliputi IP, ringkasan user agent, waktu aktivitas terakhir, dan penanda sesi saat ini. Pengguna dari semua role bisa mengakhiri satu sesi lain atau semua sesi lain setelah konfirmasi password saat ini (sesi saat ini ditutup lewat logout biasa). Aksi dicatat sebagai `session.revoked` atau `session.others_revoked` dengan target akun, tanpa mencatat ID sesi, handle, cookie, atau payload.

Berbeda dengan tombol "akhiri semua sesi lain", ganti password lewat pengaturan memutus *seluruh* sesi termasuk perangkat yang dipakai mengganti password. Setelah salah satu pembatalan ini terjadi, request lama yang kebetulan masih berjalan tidak boleh memulihkan akses—hal ini harus dibuktikan lewat uji concurrency.

| Kolom | Tipe | Constraint |
| --- | --- | --- |
| id | VARCHAR(255) | PK |
| user_id | BIGINT UNSIGNED | NULL, indeks, FK users.id ON DELETE CASCADE |
| ip_address | VARCHAR(45) | NULL |
| user_agent | TEXT | NULL |
| payload | LONGTEXT | NOT NULL |
| last_activity | INT | NOT NULL, indeks |

### password_reset_tokens

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK, auto increment | |
| user_id | BIGINT UNSIGNED | NOT NULL, FK users.id ON DELETE CASCADE | |
| token_hash | CHAR(64) | NOT NULL, UNIQUE | SHA-256 dari token CSPRNG 32 byte (256 bit) yang dikodekan hex; token asli tidak disimpan |
| expires_at | DATETIME | NOT NULL | Waktu dibuat ditambah 1 jam |
| used_at | DATETIME | NULL | |
| created_by | BIGINT UNSIGNED | NULL, FK users.id ON DELETE SET NULL | Staf atau owner yang membuat link |

Hanya token reset/setup terbaru yang belum dipakai untuk akun target yang sama yang berlaku. Pembuatan token baru dan pembatalan token lama dijalankan dalam satu transaksi yang diserialisasi per akun (token lama yang belum terpakai bisa langsung dihapus). Saat token dipakai, server mengecek ulang apakah token masih yang terbaru, belum kedaluwarsa, belum terpakai, dan status akun masih sesuai. Kalau staf pembuat token dihapus, token milik target lain yang dibuat staf tersebut tidak ikut batal. Link asli hanya ditampilkan sekali untuk diserahkan manual lewat WhatsApp pribadi ke nomor pemilik yang sudah dikonfirmasi, tanpa menyimpan link atau password di audit log.

### products

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | CHAR(26) | PK | ULID |
| name | VARCHAR(150) | NOT NULL | |
| description | TEXT | NOT NULL | Teks biasa, di-escape saat tampil |
| price | INT UNSIGNED | NOT NULL, CHECK (price >= 0) | Rupiah |
| stock | INT | NOT NULL, CHECK (stock >= 0) | Tidak boleh negatif |
| photo_path | VARCHAR(100) | NULL | Nama file acak di storage privat |

### cart_items

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK, auto increment | |
| user_id | BIGINT UNSIGNED | NOT NULL, FK users.id ON DELETE CASCADE | |
| product_id | CHAR(26) | NOT NULL, FK products.id ON DELETE CASCADE | Produk dihapus, item cart ikut hilang |
| quantity | INT UNSIGNED | NOT NULL, CHECK (quantity > 0) | |

UNIQUE (user_id, product_id). Cart tidak menyimpan harga, harga dibaca dari `products` saat checkout.

### orders

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | CHAR(26) | PK | ULID |
| user_id | BIGINT UNSIGNED | NOT NULL, FK users.id ON DELETE RESTRICT | |
| status | VARCHAR(20) | NOT NULL, CHECK IN (7 nilai di bawah) | Berasal dari satu enum di kode |
| recipient_name | VARCHAR(100) | NOT NULL | Salinan dari profil saat checkout |
| recipient_phone | VARCHAR(20) | NOT NULL | Salinan |
| shipping_address | VARCHAR(255) | NOT NULL | Salinan alamat lengkap teks bebas dari profil setelah trim dan validasi; maksimal 255 karakter |
| shipping_landmark | VARCHAR(255) | NULL | Salinan `users.delivery_landmark` saat checkout, patokan opsional maksimal 255 karakter |
| shipping_village | VARCHAR(100) | NOT NULL | Nama kanonis dari empat desa/kelurahan layanan yang divalidasi saat checkout |
| shipping_district | VARCHAR(100) | NOT NULL | Server mengisi `Jati Agung` atau `Tanjung Senang` dari pemetaan desa/kelurahan saat checkout |
| shipping_regency | VARCHAR(100) | NOT NULL | Server mengisi `Lampung Selatan` atau `Bandar Lampung` dari pemetaan desa/kelurahan saat checkout |
| shipping_province | VARCHAR(100) | NOT NULL | Server mengisi `Lampung` saat checkout |
| note | VARCHAR(255) | NULL | Catatan dari pembeli, di-escape saat tampil |
| shipping_fee | INT UNSIGNED | NOT NULL | Salinan tarif tetap dari `store_settings` saat checkout |
| total | BIGINT UNSIGNED | NOT NULL | Subtotal item ditambah shipping_fee, dihitung ulang di server |
| expires_at | DATETIME | NOT NULL | Waktu checkout ditambah 1 jam; batasnya eksklusif untuk upload bukti (`now < expires_at`), sementara scheduler membatalkan saat `now >= expires_at` |
| payment_proof_path | VARCHAR(100) | NULL | Nama file acak |
| qris_image_path | VARCHAR(100) | NOT NULL | Salinan referensi file QRIS dari `store_settings` saat checkout; penggantian QRIS tidak mengubah pesanan lama |
| rejection_reason | VARCHAR(200) | NULL | Wajib diisi saat status menjadi Ditolak |
| verified_by | BIGINT UNSIGNED | NULL, FK users.id ON DELETE SET NULL | Staf yang memverifikasi |
| completed_at | DATETIME | NULL | Diisi dalam transaksi saat pertama menjadi `selesai`, wajib untuk status tersebut; dasar tanggal omzet |

Nilai status: `menunggu_pembayaran`, `menunggu_verifikasi`, `dibayar`, `dikirim`, `selesai`, `dibatalkan`, `ditolak`.

Pemetaan wilayah mengikuti [tabel wilayah layanan](README.md#wilayah-layanan-dan-alamat-pengiriman). Saat checkout, server mengecek ulang desa/kelurahan profil, mengisi kecamatan dan kabupaten/kota dari konfigurasi, lalu menyalinnya bersama alamat lengkap dan patokan ke tabel pesanan. Negara selalu Indonesia sehingga tidak butuh kolom sendiri. Perubahan profil di kemudian hari tidak mengubah alamat pesanan lama, dan kolom wilayah tetap disalin per pesanan agar riwayatnya lengkap tanpa tabel wilayah terpisah. Kolom `note` tetap khusus untuk catatan pesanan (terpisah dari patokan pengiriman), dan pesanan berstatus `selesai` bersifat final agar `completed_at` serta hitungan omzet konsisten.

### order_items

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK, auto increment | |
| order_id | CHAR(26) | NOT NULL, FK orders.id ON DELETE CASCADE | |
| product_id | CHAR(26) | NULL, FK products.id ON DELETE SET NULL | Produk bisa dihapus tanpa merusak pesanan lama |
| product_name | VARCHAR(150) | NOT NULL | Salinan saat checkout |
| unit_price | INT UNSIGNED | NOT NULL | Salinan saat checkout |
| quantity | INT UNSIGNED | NOT NULL, CHECK (quantity > 0) | |
| subtotal | BIGINT UNSIGNED | NOT NULL | unit_price dikali quantity |

### audit_logs

Tabel hanya tambah melalui aplikasi, tanpa rute atau method edit/hapus audit. Hanya owner yang boleh membaca. Pengecualian perubahan referensi: penghapusan akun staf membuat foreign key `actor_id` menjadi NULL melalui ON DELETE SET NULL; salinan identitas dan isi peristiwa tetap tersimpan.

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | PK, auto increment | |
| actor_id | BIGINT UNSIGNED | NULL, FK users.id ON DELETE SET NULL | Kosong untuk aksi sistem (`order.expired`, `owner.seeded`) |
| actor_username | VARCHAR(30) | NOT NULL | Salinan, `sistem` untuk aksi otomatis atau seeder |
| actor_role | VARCHAR(10) | NOT NULL | Salinan |
| action | VARCHAR(50) | NOT NULL | String, nilainya dari enum `AuditAction` di kode |
| target_type | VARCHAR(50) | NULL | |
| target_id | VARCHAR(30) | NULL | |
| target_label | VARCHAR(100) | NULL | Salinan supaya tetap terbaca setelah target dihapus |
| metadata | JSON | NULL | Hanya field terpilih (status asal dan tujuan, alasan), tidak pernah seluruh request |
| ip_address | VARCHAR(45) | NULL | |
| created_at | DATETIME | NOT NULL, indeks | |

Seeder owner mencatat event `owner.seeded` dengan aktor `sistem` (`actor_id` NULL, `actor_role` `sistem`), target akun owner, `ip_address` NULL (karena bukan request HTTP), dan tanpa metadata kredensial. Jika seeder dijalankan ulang dan tidak membuat owner baru, tidak ada log pembuatan baru yang ditulis. Karena operator runtime tidak login sebagai role aplikasi, log ini tidak membuktikan siapa user host yang menjalankan seeder.

### store_settings

Tabel ini hanya punya satu baris untuk satu warung (bukan tabel key-value umum), dibuat saat inisialisasi dengan `id=1`, ongkir awal 0, dan QRIS kosong sampai diatur oleh owner. Tidak ada rute untuk menambah atau menghapus baris pengaturan.

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | TINYINT UNSIGNED | PK, CHECK (id = 1) | Membatasi tabel ke satu baris |
| shipping_fee | INT UNSIGNED | NOT NULL, CHECK (shipping_fee >= 0) | Satu ongkir tetap Rp0–Rp1.000.000 dalam rupiah bulat untuk keempat desa/kelurahan layanan; batas maksimum divalidasi aplikasi |
| qris_image_path | VARCHAR(100) | NULL | Nama file gambar QRIS acak; wajib tersedia sebelum menerima checkout |
| updated_at | DATETIME | NOT NULL | Waktu perubahan terakhir |

Hanya owner yang boleh mengubah nilai pengaturan ini (wilayah layanan tidak diedit di sini). Perubahan pengaturan dan audit `settings.updated` disimpan dalam satu transaksi. Saat checkout, ongkir dan QRIS dibaca dari baris yang sama lalu disalin ke `orders`. File QRIS lama tidak ditimpa atau dihapus selama masih dipakai di `orders.qris_image_path`. Tabel ini tidak menyimpan password, secret aplikasi, atau pengaturan keamanan.

## Indeks yang disarankan

- `orders (status, expires_at)` untuk query scheduler yang membatalkan pesanan kedaluwarsa.
- `orders (user_id, created_at)` untuk riwayat pesanan pembeli.
- `orders (created_at)` untuk chart jumlah pesanan dan `orders (status, completed_at)` untuk chart omzet pesanan selesai.
- `audit_logs (created_at)`, `audit_logs (action)`, dan `audit_logs (actor_id)` untuk filter halaman owner.
- `sessions (user_id)` dan `sessions (last_activity)` untuk menghapus sesi per pengguna dan membersihkan sesi lama.

## Catatan desain

- **Salinan data untuk riwayat.** Nama produk dan harga disalin ke `order_items`. Nama, alamat lengkap, patokan, wilayah, telepon, ongkir, dan referensi file QRIS disalin ke `orders`. Data aktor disalin ke `audit_logs`. Jadi kalau data sumber diubah atau dihapus, catatan lama tetap utuh.
- **Hapus permanen produk.** Staf bisa menghapus produk meski masih ada di pesanan aktif. Item di keranjang ikut terhapus, sementara detail pesanan tetap ada dengan `product_id` menjadi NULL. Pesanan aktif tetap diproses berdasarkan salinan item dan tidak ikut batal. Jika pesanan itu ditolak atau kedaluwarsa, stok hanya dikembalikan untuk produk yang masih ada (produk yang sudah dihapus dilewati). Produk baru dengan nama sama tetap dihitung entitas berbeda. Proses checkout, hapus produk, dan pengembalian stok memakai transaksi dengan lock baris yang konsisten agar tidak terjadi perubahan setengah jalan saat berjalan bersamaan. Foto produk baru dihapus setelah penghapusan DB berhasil, dan aksi dicatat sebagai `product.deleted` beserta salinan nama serta stok terakhir (tanpa dicatat sebagai penjualan).
- **Hapus permanen akun staf.** Owner tetap bisa menghapus akun staf. Sesi dan token milik staf ikut terhapus (`sessions.user_id` pakai ON DELETE CASCADE), sedangkan token pengguna lain yang pernah dibuat staf tersebut tetap berlaku sampai habis waktunya dengan `created_by` menjadi NULL. Kolom `actor_id` dan `verified_by` juga berubah jadi NULL lewat ON DELETE SET NULL, sementara salinan nama aktor di audit tetap terbaca. Audit `staff.deleted` dicatat dalam transaksi penghapusan. Hak hapus ini khusus akun staf, tidak berlaku untuk pembeli atau owner.
- **Harga dan total integer.** Rupiah disimpan sebagai integer, `total` BIGINT, tanpa desimal.
- **Stok.** Pengurangan dengan update bersyarat `where stock >= ?`, constraint CHECK menjadi lapis kedua agar stok tidak pernah negatif.
- **Kolom password tidak pernah dikirim ke tampilan atau log.**
- **Nilai `phone`, `address`, `delivery_landmark`, salinannya pada pesanan, dan alasan** adalah data pengguna: validasi di server dan escape saat tampil.
