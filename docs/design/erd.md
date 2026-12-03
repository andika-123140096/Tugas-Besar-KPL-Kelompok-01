# ERD dan Skema Database Warung Komok

Tahap SDL: Design (Minggu 2). Sembilan tabel. Tipe kolom, panjang, dan constraint di bawah adalah usulan desain dan boleh disesuaikan saat migrasi ditulis, selama aturan keamanannya tetap sama.

## Diagram ERD

```mermaid
erDiagram
    users ||--o{ cart_items : "punya"
    users ||--o{ orders : "membuat"
    users |o--o{ orders : "verified_by"
    users ||--o{ password_reset_tokens : "pemilik"
    users |o--o{ password_reset_tokens : "created_by"
    users |o--o{ sessions : "punya"
    users |o--o{ audit_logs : "actor_id"
    products ||--o{ cart_items : "ada di"
    products |o--o{ order_items : "product_id"
    orders ||--|{ order_items : "berisi"

    users {
        BIGINT id PK
        VARCHAR(100) full_name
        VARCHAR(30) username UK
        VARCHAR(255) password "hash Argon2id"
        ENUM role "pembeli, staf, owner"
        VARCHAR(255) address "nullable untuk staf dan owner"
        VARCHAR(255) delivery_landmark "nullable, patokan"
        VARCHAR(100) village "nullable untuk staf dan owner"
        VARCHAR(100) district "nullable, hasil pemetaan"
        VARCHAR(100) regency "nullable, hasil pemetaan"
        VARCHAR(100) province "nullable, Lampung"
        VARCHAR(20) phone
        DATETIME locked_at "nullable"
        ENUM lock_reason "nullable: reset atau blocked"
        VARCHAR(255) blocked_reason "nullable, alasan blokir aktif"
        BIGINT session_version "default 0, versi pencabutan sesi"
    }
    sessions {
        VARCHAR(255) id PK
        BIGINT user_id FK "nullable"
        VARCHAR(45) ip_address
        TEXT user_agent
        LONGTEXT payload
        INT last_activity
    }
    password_reset_tokens {
        BIGINT id PK
        BIGINT user_id FK
        CHAR(64) token_hash
        DATETIME expires_at
        DATETIME used_at "nullable"
        BIGINT created_by FK "nullable"
    }
    products {
        CHAR(26) id PK "ULID"
        VARCHAR(150) name
        TEXT description
        INT price "rupiah"
        INT stock
        VARCHAR(100) photo_path "nama acak"
    }
    cart_items {
        BIGINT id PK
        BIGINT user_id FK
        CHAR(26) product_id FK
        INT quantity
    }
    orders {
        CHAR(26) id PK "ULID"
        BIGINT user_id FK
        VARCHAR(20) status
        VARCHAR(100) recipient_name
        VARCHAR(20) recipient_phone
        VARCHAR(255) shipping_address
        VARCHAR(255) shipping_landmark "nullable, salinan patokan"
        VARCHAR(100) shipping_village
        VARCHAR(100) shipping_district
        VARCHAR(100) shipping_regency
        VARCHAR(100) shipping_province
        VARCHAR(255) note "nullable"
        INT shipping_fee
        BIGINT total
        DATETIME expires_at
        VARCHAR(100) payment_proof_path "nullable"
        VARCHAR(100) qris_image_path "salinan referensi file"
        VARCHAR(200) rejection_reason "nullable"
        BIGINT verified_by FK "nullable"
        DATETIME created_at
        DATETIME updated_at
        DATETIME completed_at "nullable"
    }
    order_items {
        BIGINT id PK
        CHAR(26) order_id FK
        CHAR(26) product_id FK "nullable"
        VARCHAR(150) product_name "salinan"
        INT unit_price "salinan"
        INT quantity
        BIGINT subtotal
    }
    audit_logs {
        BIGINT id PK
        BIGINT actor_id FK "nullable"
        VARCHAR(30) actor_username "salinan"
        VARCHAR(10) actor_role "salinan"
        VARCHAR(50) action
        VARCHAR(50) target_type
        VARCHAR(30) target_id
        VARCHAR(100) target_label "salinan"
        JSON metadata
        VARCHAR(45) ip_address
        DATETIME created_at
    }
    store_settings {
        TINYINT id PK "selalu 1"
        INT shipping_fee "rupiah"
        VARCHAR(100) qris_image_path "nullable sampai diatur owner"
        DATETIME updated_at
    }
```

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

Alamat pengiriman hanya digunakan pembeli. Kolom `address`, `delivery_landmark`, `village`, `district`, `regency`, dan `province` boleh NULL di skema karena satu tabel juga menampung staf dan owner; staf/owner tidak mengisi alamat pengiriman. Form alamat pembeli mewajibkan alamat lengkap dan desa/kelurahan yang valid, lalu server menyimpan seluruh wilayah turunannya bersama. Checkout menolak profil yang alamatnya belum lengkap atau wilayahnya tidak termasuk daftar layanan. Pemetaan mengikuti [tabel wilayah layanan](README.md#wilayah-layanan-dan-alamat-pengiriman); nilai wilayah administratif kiriman browser tidak dipakai sebagai sumber kebenaran.

Perubahan password melalui pengaturan akun memerlukan password saat ini dan mengakhiri seluruh sesi milik akun, termasuk sesi saat ini. Batas 10–128 karakter adalah batas input password, terpisah dari kapasitas kolom hash 255 karakter. Input tidak dipotong agar sesuai batas. Perubahan password biasa juga membatalkan semua token reset/setup yang belum dipakai dalam transaksi yang sama.

Owner pertama dibuat melalui seeder khusus setup dengan `full_name`, `username`, `phone`, dan password dari environment; `role` ditetapkan menjadi `owner` oleh server dan akun awal aktif. Tidak ada kredensial bawaan dalam kode. Jika owner sudah ada, seeder tidak mengubahnya. Jika username berbenturan dengan akun lain, operasi ditolak tanpa promosi role atau penimpaan password. Pemeriksaan dan pembuatan diserialisasi dengan mengunci baris `store_settings.id=1`; pembuatan beserta audit `owner.seeded` memakai satu transaksi. Baris pengaturan tidak diubah oleh seed owner. Tidak menambahkan tabel atau kolom khusus owner.

### sessions

Tabel driver sesi database Laravel, dengan foreign key sesuai desain ini. `user_id` dipakai untuk mencari dan menghapus sesi per pengguna. Halaman Sesi aktif memakai handle turunan (HMAC dari ID sesi memakai kunci aplikasi), tidak pernah ID mentah. Pencarian target selalu dibatasi ke `user_id` pengguna yang login; handle bukan pengganti pemeriksaan kepemilikan.

Hanya sesi dengan `last_activity` dalam masa `SESSION_LIFETIME=120` menit yang ditampilkan. Baris kedaluwarsa yang belum dibersihkan bukan sesi aktif. Tampilkan IP, ringkasan user agent, aktivitas terakhir, dan penanda sesi saat ini. Pengguna dapat mengakhiri satu sesi lain atau semua sesi lain setelah konfirmasi password saat ini; sesi saat ini memakai logout biasa. Catat `session.revoked` atau `session.others_revoked` dengan target akun, tanpa ID sesi, handle, cookie, atau payload dalam audit. Aksi berlaku untuk semua role terhadap sesi miliknya sendiri.

Perubahan password melalui pengaturan mengakhiri semua sesi akun, termasuk sesi perangkat yang melakukan perubahan. Ini berbeda dari aksi "akhiri semua sesi lain" pada halaman sesi. Request lama yang masih berjalan tidak boleh memulihkan akses setelah salah satu pembatalan tersebut; mekanisme implementasinya harus dibuktikan lewat uji concurrency.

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

Hanya token reset/setup terbaru yang belum dipakai untuk akun target yang sama dapat berlaku. Penerbitan token baru dan pembatalan token lama dilakukan dalam satu transaksi yang diserialisasi per akun; token lama yang belum dipakai dapat dihapus sebagai mekanisme pembatalan tanpa menambah kolom. Konsumsi harus memeriksa token terbaru, expiry, status penggunaan, dan status akun secara konsisten dengan penerbitan ulang. Tidak membatalkan token target lain hanya karena staf pembuatnya dihapus. Link asli ditampilkan sekali dan diserahkan manual lewat WhatsApp pribadi ke nomor pemilik yang telah dikonfirmasi, tanpa menyimpan link/password dalam audit.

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

Pemetaan wilayah mengikuti [tabel wilayah layanan](README.md#wilayah-layanan-dan-alamat-pengiriman). Saat checkout, server memvalidasi ulang desa/kelurahan profil, menyusun kecamatan dan kabupaten/kota dari konfigurasi, lalu menyimpan salinannya bersama alamat lengkap dan patokan. Negara selalu Indonesia dan tidak memerlukan kolom tersendiri. Perubahan profil tidak mengubah alamat atau patokan pesanan lama. Kolom wilayah dipertahankan sebagai salinan alamat agar riwayat lengkap; tidak ada tabel wilayah tambahan. `note` tetap untuk catatan pesanan, terpisah dari patokan pengiriman. Pesanan selesai bersifat final agar `completed_at` dan omzet tetap konsisten.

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

Seed owner mencatat `owner.seeded`: aktor `sistem` (`actor_id` NULL, `actor_role` `sistem`), target akun owner, `ip_address` NULL karena bukan HTTP, dan tanpa metadata kredensial. Eksekusi ulang yang tidak membuat owner tidak menulis peristiwa pembuatan baru. Identitas operator runtime tidak diautentikasi sebagai role aplikasi; audit ini tidak membuktikan siapa pemegang akses host yang menjalankan seeder.

### store_settings

Satu baris untuk satu warung, bukan tabel key-value umum. Dibuat saat inisialisasi aplikasi dengan `id=1`, ongkir awal 0, dan QRIS kosong sampai owner menyimpannya. Tidak ada rute membuat baris tambahan atau menghapus pengaturan.

| Kolom | Tipe | Constraint | Keterangan |
| --- | --- | --- | --- |
| id | TINYINT UNSIGNED | PK, CHECK (id = 1) | Membatasi tabel ke satu baris |
| shipping_fee | INT UNSIGNED | NOT NULL, CHECK (shipping_fee >= 0) | Satu ongkir tetap Rp0–Rp1.000.000 dalam rupiah bulat untuk keempat desa/kelurahan layanan; batas maksimum divalidasi aplikasi |
| qris_image_path | VARCHAR(100) | NULL | Nama file gambar QRIS acak; wajib tersedia sebelum menerima checkout |
| updated_at | DATETIME | NOT NULL | Waktu perubahan terakhir |

Hanya owner yang dapat memperbarui nilai; wilayah layanan tidak diedit melalui pengaturan. Simpan pengaturan dan audit `settings.updated` dalam satu transaksi. Checkout membaca ongkir dan QRIS dari baris yang sama secara konsisten lalu menyalinnya ke `orders`. File QRIS lama tidak ditimpa atau dihapus selama dirujuk `orders.qris_image_path`. Pengaturan tidak memuat password, rahasia aplikasi, atau parameter kontrol keamanan.

## Indeks yang disarankan

- `orders (status, expires_at)` untuk query scheduler yang membatalkan pesanan kedaluwarsa.
- `orders (user_id, created_at)` untuk riwayat pesanan pembeli.
- `orders (created_at)` untuk chart jumlah pesanan dan `orders (status, completed_at)` untuk chart omzet pesanan selesai.
- `audit_logs (created_at)`, `audit_logs (action)`, dan `audit_logs (actor_id)` untuk filter halaman owner.
- `sessions (user_id)` dan `sessions (last_activity)` untuk menghapus sesi per pengguna dan membersihkan sesi lama.

## Catatan desain

- **Salinan data untuk riwayat.** Nama produk dan harga disalin ke `order_items`. Nama, alamat lengkap, patokan, wilayah, telepon, ongkir, dan referensi file QRIS disalin ke `orders`. Aktor audit disalin ke `audit_logs`. Perubahan atau penghapusan data sumber tidak merusak catatan lama.
- **Hapus permanen produk.** Staf dapat menghapus produk, termasuk yang masih tercantum pada pesanan aktif. Item keranjang ikut dihapus, sedangkan detail pesanan tetap tersimpan dan `product_id` menjadi NULL. Pesanan aktif tetap harus diproses berdasarkan salinan item; penghapusan produk tidak membatalkannya. Jika pesanan kemudian ditolak atau kedaluwarsa, pengembalian stok hanya untuk produk yang masih ada; produk yang dihapus dilewati tanpa membuat ulang produk. Produk baru bernama sama tetap merupakan produk berbeda. Checkout, penghapusan, dan pengembalian stok harus dikoordinasikan dalam transaksi dengan penguncian baris yang konsisten agar operasi bersamaan tidak meninggalkan perubahan sebagian. Foto produk dibersihkan setelah penghapusan database berhasil. Penghapusan dicatat sebagai `product.deleted` dengan salinan nama dan stok terakhir, tanpa mencatat penghapusan sebagai penjualan.
- **Hapus permanen akun staf.** Owner tetap dapat menghapus staf. Sesi dan token milik staf dihapus (`sessions.user_id` memakai ON DELETE CASCADE), sedangkan token pengguna lain yang dibuat staf itu tetap mengikuti masa berlaku dengan `created_by` menjadi NULL. `actor_id` dan `verified_by` menjadi NULL melalui ON DELETE SET NULL; salinan aktor audit tetap terbaca. Tulis audit `staff.deleted` dalam transaksi penghapusan. Tidak ada perluasan hak untuk menghapus pembeli atau owner.
- **Harga dan total integer.** Rupiah disimpan sebagai integer, `total` BIGINT, tanpa desimal.
- **Stok.** Pengurangan dengan update bersyarat `where stock >= ?`, constraint CHECK menjadi lapis kedua agar stok tidak pernah negatif.
- **Kolom password tidak pernah dikirim ke tampilan atau log.**
- **Nilai `phone`, `address`, `delivery_landmark`, salinannya pada pesanan, dan alasan** adalah data pengguna: validasi di server dan escape saat tampil.
