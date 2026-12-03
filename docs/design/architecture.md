# Arsitektur Warung Komok

Tahap SDL: Design (Minggu 2). Dokumen ini menunjukkan komponen, konektor, dan posisi kontrol keamanan. Sumber diagram adalah blok Mermaid di bawah, yang tampil otomatis di GitHub dan GitLab.

## Diagram komponen dan konektor

Aplikasi berjalan dalam 3 container: Nginx, app (PHP-FPM dan scheduler), dan MySQL. Image staging menjalankan PHP-FPM dan Supervisor sebagai `www-data`; direktori storage dan cache diberi kepemilikan saat image dibangun, bukan dengan `chown` rekursif saat startup. Container pengembangan memakai UID/GID host untuk bind mount. Scheduler memeriksa pesanan menunggu pembayaran yang melewati tenggat setiap menit; `schedule:work` dijalankan sebagai proses terpisah di container app.

Satu workflow GitHub Actions menjalankan job terpisah untuk test case, audit dependensi Composer, analisis statis Semgrep, commit evidence, dan deployment. Tiga job pemeriksaan berjalan pada pull request dan push ke `main`; hasil run `main` memperbarui file tetap langsung di `docs/evidence/`, sedangkan hasil pull request hanya diunggah sebagai artifact. Job deployment hanya berjalan pada `main` setelah ketiga pemeriksaan sukses. Runner kemudian membangun image rilis, menerbitkannya ke GHCR, lalu mengirim konfigurasi rilis melalui SSH sebagai user host `deploy`. Server menarik image berdasarkan digest, mencadangkan database dan file privat, menjalankan migrasi, serta memeriksa kesehatan aplikasi melalui HTTP internal sebelum menandai rilis aktif. Verifikasi domain publik melalui Cloudflare dilakukan terpisah. User ini terprivilegi melalui grup Docker dan bukan role aplikasi. Token registry sementara dihapus setelah deployment; rahasia aplikasi tetap di server. Konfigurasi staging menyediakan jalur ini, sedangkan keberhasilan pada VPS dan kapasitas RAM tetap memerlukan verifikasi target.

Staging memakai HTTPS browser → Cloudflare WAF/TLS dan HTTP Cloudflare → Nginx (mode Flexible), tanpa sertifikat origin. Nginx menerima domain staging hanya dari rentang IP Cloudflare yang terdaftar dengan header rahasia `X-Origin-Verify`; IP pengunjung dipulihkan dari `CF-Connecting-IP`, sedangkan protokol dari `X-Forwarded-Proto` hanya dipercaya pada jalur tersebut. Cookie tetap Secure. Koneksi edge–origin tidak terenkripsi; WAF dan header rahasia tidak menggantikan kerahasiaan transport.

```mermaid
flowchart LR
    B["Browser<br/>Pengunjung, Pembeli, Staf, Owner"]

    subgraph HOST["Docker Compose: 3 container"]
        N["Container 1: Nginx<br/>HTTP origin, batas body 3 MB,<br/>nosniff untuk file"]

        subgraph APP["Container 2: App (PHP-FPM + scheduler lewat supervisord)"]
            M1["Middleware 1<br/>TrustProxies, throttle,<br/>session, CSRF"]
            M2["Middleware 2<br/>autentikasi + cek locked_at"]
            M3["Middleware 3<br/>role: pembeli, staf, owner"]
            C["Controller + FormRequest<br/>validasi di server"]
            P["Policy<br/>kepemilikan data,<br/>batas target akun"]
            S["Service<br/>transisi status, stok,<br/>upload file, audit log, pengaturan"]
            O["Eloquent ORM<br/>parameter binding"]
            SCH["Scheduler (schedule:work)<br/>batal otomatis, pembersihan"]
            SEED["Seeder owner pertama<br/>akses runtime, kredensial environment"]
            M1 --> M2 --> M3 --> C --> P --> S --> O
            SEED --> S
        end

        DB[("Container 3: MySQL<br/>users, orders, products,<br/>audit_logs, dst.")]
        FS[("Volume Docker<br/>storage/app/private<br/>bukti bayar, foto produk, QRIS")]
    end

    CF["Cloudflare<br/>WAF, TLS publik"]
    B -- "HTTPS" --> CF
    CF -- "HTTP, IP/protokol tepercaya,<br/>header origin rahasia" --> N
    N -- "FastCGI" --> M1
    O -- "SQL terparameter" --> DB
    S -- "file hasil re-encode GD" --> FS
    SCH --> S
```

Cara membaca: diagram menunjukkan jalur operasi bisnis yang dilindungi. Semua request melewati Nginx; middleware autentikasi dan role berlaku sesuai kebutuhan rute. Katalog, registrasi, login, dan formulir reset merupakan rute publik dengan kontrol yang sesuai. Rute `/akun/*`, termasuk sesi sendiri, dapat diakses ketiga role setelah autentikasi. Policy memeriksa kepemilikan atau target sebelum data dilihat atau diubah; pembacaan model untuk pemeriksaan itu dapat dilakukan sebelumnya. Service menangani proses bisnis yang memerlukan transaksi atau beberapa perubahan terkait.

Seeder owner adalah jalur inisialisasi internal melalui akses runtime, bukan request HTTP atau role aplikasi tambahan. Kredensial berasal dari environment; seeder tidak melewati middleware browser dan tidak menyediakan endpoint publik. Validasi, hashing, pemeriksaan owner awal, transaksi, dan audit tetap dijalankan pada jalur ini.

## Posisi kontrol keamanan

| Kontrol | Lokasi | SR / KM terkait | Catatan |
| --- | --- | --- | --- |
| Rate limit login, registrasi, upload bukti, link reset, checkout | Middleware 1 (`throttle:nama`, limiter didefinisikan di satu tempat) dan Nginx | KM-02, SR-25 | Login 5 percobaan per 60 detik per pasangan username + IP; registrasi 5 permintaan per 60 detik per IP, termasuk input tidak valid. Jendela dimulai pada percobaan pertama; login berhasil tidak mengosongkan hitungan. Penerbitan reset/setup 5 per 60 detik per petugas, POST password melalui link 5 per 60 detik per IP. Checkout dan upload bukti pembayaran masing-masing 5 request per 60 detik per pengguna terautentikasi. Kelebihan menghasilkan 429; login yang ditolak tercatat |
| Sumber IP melalui Nginx | Real IP Cloudflare pada staging; FastCGI `REMOTE_ADDR` | KM-02, KM-08 | Nginx hanya mempercayai `CF-Connecting-IP` dari rentang IP Cloudflare resmi; domain dan header origin rahasia wajib cocok. Header forwarding client lain dibuang; Laravel tidak mempercayai proxy HTTP tambahan. |
| Sesi: regenerasi saat login, invalidasi saat logout, cookie HttpOnly, Secure, SameSite=Lax, `SESSION_LIFETIME=120` | Middleware 1, driver sesi database | KM-03 | Sesi disimpan di tabel `sessions` |
| Pengelolaan sesi sendiri | `/akun/sesi`, autentikasi dan Policy kepemilikan sesi | KM-03, KM-04 | Daftar sesi yang belum kedaluwarsa, akhiri satu sesi lain atau semua sesi lain; ID sesi mentah tidak dikirim ke browser |
| CSRF | Middleware 1 | KM-06 | Semua POST, PUT, PATCH, DELETE memerlukan token yang cocok, termasuk request same-origin; hasil 419 bila token tidak valid |
| Autentikasi dan penolakan akun terkunci | Middleware 2, dan saat login (kredensial `locked_at` harus null) | KM-02 | Pesan galat seragam untuk username salah, password salah, atau akun terkunci |
| Hash password Argon2id | `Hash::make` dengan `HASH_DRIVER=argon2id`, verifikasi melalui `Hash::check` | [SR-07](../security/security-requirements.md#sr-07), KM-05 | Berlaku pada registrasi, perubahan, reset, dan setup password; runtime PHP harus mendukung Argon2id. Parameter `memory`, `time`, dan `threads` masih perlu ditetapkan pada [gap spesifikasi](../security/README.md#gap-spesifikasi-dan-tindak-lanjut) |
| Panjang dan perubahan password | FormRequest/service akun; pemeriksaan password saat ini, transaksi perubahan/audit dan pembatalan sesi | [SR-03](../security/security-requirements.md#sr-03), [SR-07](../security/security-requirements.md#sr-07), [SR-23](../security/security-requirements.md#sr-23) | Password 10–128 karakter pada semua alur penetapan, termasuk seed owner. Perubahan melalui pengaturan mengakhiri seluruh sesi, termasuk sesi saat ini; request lama tidak boleh memulihkannya. |
| Link reset/setup terbaru dan penyerahan manual | Service token P1/P5, transaksi per akun target; petugas staf/owner | [SR-08](../security/security-requirements.md#sr-08) | Penerbitan baru membatalkan token lama yang belum dipakai. Link diserahkan manual lewat WhatsApp pribadi ke nomor pemilik yang telah dikonfirmasi; tidak ada integrasi WhatsApp otomatis. |
| Seed owner pertama | Seeder khusus setup pada container app dengan akses runtime; validasi/hash/audit dan lock baris `store_settings.id=1` | [SR-27](../security/security-requirements.md#sr-27), [SR-07](../security/security-requirements.md#sr-07), [SR-19](../security/security-requirements.md#sr-19) | Kredensial environment tanpa nilai bawaan, hanya ketika belum ada owner, eksekusi ulang tidak mengubah akun yang sudah ada; tidak menjadi fitur reset owner. |
| Otorisasi lapis 1: area per role | Middleware 3 pada grup rute (`/staf/*`, `/owner/*`, rute pembeli) | KM-04 | Pelanggaran role hasilnya 403, deny by default |
| Otorisasi lapis 2: kepemilikan dan target | Policy | KM-04 | Data pribadi dan sesi hanya milik sendiri; administrasi akun membatasi staf ke target pembeli dan owner ke target staf |
| Validasi input | FormRequest di controller | KM-05 | Alasan blokir wajib 1–255 karakter, disimpan pada akun dan audit.  Desa/kelurahan wajib dari empat wilayah layanan; kecamatan dan kabupaten/kota diturunkan dari pilihan, provinsi Lampung dan negara Indonesia tetap. Alamat lengkap bebas wajib maksimal 255 karakter setelah trim, patokan opsional maksimal 255 karakter |
| Query aman | Eloquent ORM atau query builder | KM-05 | Tanpa raw query dari input |
| Output escaping | Blade (`{{ }}`) | KM-06 | Teks bebas (alamat lengkap, patokan, deskripsi, alasan blokir, alasan penolakan, username gagal login) di-escape saat tampil |
| Upload file | Service upload tunggal | KM-05 | JPEG atau PNG, tipe dari isi file, re-encode GD, nama acak, storage privat; bukti pembayaran dan foto produk maksimal 2 MiB tanpa batas dimensi aplikasi, sedangkan QRIS maksimal 2 MiB dan 2048 × 2048 piksel |
| Penyajian file | Route Laravel | KM-04 | `X-Content-Type-Options: nosniff` dan Content-Type tetap; bukti bayar hanya untuk pemilik dan staf, QRIS pesanan hanya untuk pemilik dan staf, pratinjau QRIS pengaturan hanya owner |
| Transisi status dan stok | Service dengan update bersyarat dalam transaksi | KM-04, SR-16 | Upload bukti hanya saat status `menunggu_pembayaran` dan waktu server `< expires_at`; pada `now >= expires_at`, kedaluwarsa menang. Pembatalan/upload terserialisasi pada row pesanan; bukti yang diterima sebelum tenggat tetap dapat diverifikasi staf. |
| Audit log | Service, ditulis dalam transaksi yang sama dengan perubahan | KM-08 | Tanpa password, token, atau link reset; hanya owner membaca daftar/detail. Daftar 20 peristiwa per halaman, filter aksi, username salinan pelaku, dan tanggal WIB |
| Pengaturan warung | `/owner/pengaturan`, middleware owner dan otorisasi aksi | KM-04, KM-05, KM-08 | Hanya ongkir tetap Rp0–Rp1.000.000 dan gambar QRIS; perubahan dicatat sebagai `settings.updated`, nilai lama pesanan tetap |
| Konfigurasi dan rahasia | Environment privat di luar repositori; image tanpa file environment atau upload | KM-07 | Debug mati saat demo/rilis. Staging menyuntikkan environment lewat Compose, memakai HTTPS publik Cloudflare dan HTTP pada origin staging, dan membatasi akses deploy dengan key SSH serta pemeriksaan host key. Kredensial seed hanya masuk proses setup. |
| Dependensi dan analisis statis | Job audit dependensi Composer, Semgrep, dan instalasi frontend dengan npm dalam workflow GitHub Actions | KM-09 | npm minimal versi 11.10 memakai `min-release-age=7`; hasil audit Composer disimpan di `docs/evidence/`, temuan Semgrep ditinjau dengan bug bar |

## Design requirements

| Prinsip | Penerapan di Warung Komok |
| --- | --- |
| Least privilege | Tiga role dengan area terpisah. Staf hanya menyentuh akun pembeli, owner hanya akun staf. Owner tidak bisa mengubah pesanan. |
| Deny by default | Rute publik dinyatakan eksplisit. Rute pribadi memakai autentikasi, area staf/owner/pembeli dibatasi role, dan rute akun bersama memeriksa kepemilikan. Otorisasi menolak bila tidak ada aturan yang mengizinkan. |
| Complete mediation | Autentikasi dan otorisasi diperiksa pada setiap request yang dilindungi. Akses data milik orang lain dicek di server, tidak hanya disembunyikan di tampilan. |
| Fail-safe defaults | Registrasi selalu menetapkan role pembeli di server. `role` tidak masuk `$fillable`. Akun staf baru dibuat nonaktif. |
| Economy of mechanism | Satu tabel `users` untuk semua role, satu service upload, satu service transisi status, satu enum aksi audit. |
| Separation of privilege | Pembeli hanya memicu upload bukti. Verifikasi, pengiriman, dan penyelesaian hanya oleh staf. Pembuatan akun staf hanya oleh owner. |

## Catatan desain penting

- **Hak akses dua lapis.** Pada area khusus role, middleware role menjawab "boleh masuk area ini?", Policy menjawab "boleh menyentuh data ini?". Rute akun bersama memakai autentikasi dan pemeriksaan kepemilikan. Middleware role saja tidak mencegah IDOR.
- **Perubahan password sendiri.** Password saat ini wajib diverifikasi. Password baru harus 10–128 karakter dan disimpan sebagai Argon2id; setelah commit, seluruh sesi akun termasuk perangkat saat ini berakhir, link reset/setup yang belum dipakai dibatalkan, dan pengguna login kembali. Audit `password.changed` berada dalam transaksi perubahan, tanpa password/hash/pengenal sesi. Uji request lama yang selesai setelah perubahan agar tidak menghidupkan kembali sesi.
- **Reset/setup dan owner awal.** Link baru menggantikan token lama untuk akun target yang sama secara atomik. Penyerahan manual melalui WhatsApp pribadi membutuhkan konfirmasi identitas dan nomor penerima; prosedur pembuktiannya masih perlu dirinci. Owner pertama dibuat oleh seeder dengan kredensial environment, tanpa default atau keluaran rahasia; benturan username tidak boleh menaikkan role akun yang ada, dan seed berulang/bersamaan harus mempertahankan satu hasil inisialisasi. Pembuatan owner dan audit `owner.seeded` berada dalam satu transaksi; aktor audit adalah `sistem` dengan `actor_id` NULL, target akun owner, dan tanpa metadata kredensial.
- **Sesi aktif milik sendiri.** Semua role dapat melihat perangkat/browser (perkiraan dari user agent), IP, aktivitas terakhir dalam UTC+7, dan penanda sesi saat ini. Tersedia aksi akhiri satu sesi lain dan akhiri semua sesi lain setelah konfirmasi password saat ini. Sesi saat ini diakhiri lewat logout biasa. Pengguna tidak dapat melihat atau mengakhiri sesi orang lain; staf dan owner hanya memaksa logout akun target lewat reset, blokir, atau penghapusan akun staf sesuai kewenangannya. Sesi yang diakhiri harus ditolak pada request berikutnya, termasuk bila ada request lama yang masih berjalan. Blokir menaikkan versi sesi dan membatalkan link yang belum dipakai; buka blokir langsung mengaktifkan password yang ada tanpa memulihkan sesi/link lama.
- **Empat wilayah layanan.** Pembeli memilih Way Huwi, Perumnas Way Kandis, Pematang Wangi, atau Way Kandis dari satu daftar tetap di konfigurasi aplikasi. Pemetaan lengkap mengikuti [README desain](README.md#wilayah-layanan-dan-alamat-pengiriman): Way Huwi berada di Jati Agung/Lampung Selatan, tiga lainnya di Tanjung Senang/Bandar Lampung; provinsi Lampung dan negara Indonesia tetap. Server menyusun wilayah berdasarkan pilihan yang valid, tanpa mempercayai kecamatan/kabupaten dari browser. Ongkir tetap sama untuk keempat wilayah. Tidak perlu API wilayah, pencarian jalan, tabel hierarki wilayah, atau perhitungan radius otomatis.
- **Alamat lengkap bebas.** Form alamat pembeli berisi satu pilihan desa/kelurahan, satu kolom alamat lengkap wajib (jalan, gang, nomor rumah, RT/RW, dusun/perumahan, maksimal 255 karakter), dan patokan opsional terpisah (maksimal 255 karakter). Teks di-trim, alamat tidak boleh kosong, dan seluruh teks di-escape saat ditampilkan. Tampilkan keterangan "Pastikan alamat berada di desa/kelurahan yang dipilih." Checkout memvalidasi ulang profil dan menyalin alamat, patokan, serta wilayah hasil pemetaan ke pesanan. Daftar wilayah memvalidasi cakupan administratif; kesesuaian lokasi fisik dengan teks alamat tetap diperiksa secara operasional.
- **Pengaturan semua role.** `/akun/*` memuat profil (nama dan nomor telepon), ubah password, dan sesi sendiri untuk pembeli, staf, serta owner. Bagian alamat di `/akun/alamat` hanya untuk pembeli dan dilindungi di server. Owner mendapat bagian warung melalui `/owner/pengaturan`. Staf dan owner tidak diwajibkan mengisi alamat pengiriman untuk memiliki akun.
- **Pengaturan owner.** Satu baris `store_settings` menyimpan ongkir rupiah bulat Rp0–Rp1.000.000 dan path gambar QRIS. Owner dapat mengubah keduanya, memakai validasi upload yang sama, serta melihat pratinjau sebelum menyimpan. Checkout ditolak dengan pesan yang jelas jika QRIS belum diatur. Ongkir dan referensi file QRIS dibaca konsisten lalu disalin ke pesanan saat checkout. File QRIS memakai nama baru setiap penggantian; file lama dipertahankan selama masih dirujuk pesanan. File unggahan baru dibersihkan bila transaksi pengaturan dibatalkan; jika hasil commit tidak dapat dipastikan, file dipertahankan agar referensi yang mungkin sudah tersimpan tidak rusak.
- **Chart sederhana.** Halaman `/owner/statistik` menampilkan chart batang jumlah pesanan dibuat per hari (semua status, berdasarkan `created_at`) dan chart garis omzet produk per hari (hanya pesanan selesai, berdasarkan `completed_at`, sebesar `total - shipping_fee`). Pilihan periode 7 atau 30 hari kalender dalam UTC+7, termasuk hari ini; hari tanpa transaksi bernilai nol. Agregasi langsung dari `orders`, tanpa tabel statistik, ekspor, atau proses latar tambahan. Chart memakai satuan terpisah antara jumlah dan rupiah.
- **Scheduler adalah komponen keamanan.** Pemeriksaan kedaluwarsa pesanan dijalankan setiap menit dan membatalkan pesanan menunggu pembayaran saat `now >= expires_at`; token reset password yang sudah kedaluwarsa juga dibersihkan setiap menit. Upload bukti hanya diterima sebelum tenggat (`now < expires_at`), setelah status dan waktu diperiksa ulang ketika row pesanan terkunci. Jika proses scheduler mati, pesanan tidak kedaluwarsa dan stok tidak kembali; proses perlu dipantau (supervisord memulai ulang bila mati). Pengembalian stok dan audit dilakukan atomik serta hanya untuk pesanan yang masih menunggu pembayaran.
- **Batasan yang diterima.** Pelaku yang diblokir masih bisa mendaftar akun baru. Pertahanan utamanya throttle registrasi dan rate limit Nginx. Audit log hanya baca ditegakkan di layer aplikasi, bukan di level database.

## Referensi mekanisme framework

- [Laravel 13: Hashing](https://laravel.com/framework/docs/13.x/hashing) untuk driver `argon2id`, `Hash::make`, `Hash::check`, dan parameter biaya Argon2. [PHP: password_hash](https://www.php.net/manual/en/function.password-hash.php) menjelaskan kebutuhan dukungan Argon2id pada runtime PHP.
- [Laravel 13: HTTP Session](https://laravel.com/framework/docs/13.x/session) untuk driver sesi database dan siklus hidup sesi. Halaman pengelolaan sesi sendiri merupakan fitur aplikasi yang perlu diimplementasikan.
- [Laravel 13: Database Transactions](https://laravel.com/framework/docs/13.x/database#database-transactions) untuk operasi database yang harus berhasil atau dibatalkan bersama. Transaksi database tidak mencakup file; penanganan file gagal/tersisa perlu dilakukan terpisah.
