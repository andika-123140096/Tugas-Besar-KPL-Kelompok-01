# Abuse case Warung Komok

Tahap SDL: Requirements. Sumber fitur diambil dari [use case](use-cases.md) yang diturunkan dari [desain](../design/README.md). Setiap skenario di bawah menggambarkan **kemungkinan penyalahgunaan**, bukan kerentanan yang sudah ditemukan. Baris verifikasi berisi skenario dan hasil yang diharapkan, bukan laporan pengujian.

## Cara membaca

Use case menjelaskan alur sah, sedangkan abuse case menjelaskan cara pelaku menyalahgunakan alur tersebut. Satu AC bisa menyasar beberapa UC karena serangannya melewati alur yang sama—dijelaskan di baris “Hubungan ke use case”. Mitigasi merujuk ke ID `SR` di `security-requirements.md`. Saat menguji, respons HTTP sukses saja tidak cukup: cek juga state akun, status pesanan, stok, audit log, dan file di storage.

Contoh: UC-11 menghitung total pesanan yang sah. AC-14 mengancamnya lewat manipulasi harga/ongkir di request. SR-14 mewajibkan perhitungan di server; RISK-14 menilai dampaknya; TH-14 mengklasifikasikan ancamannya; dan AS-09 mencatat pintu masuk `/checkout`. Hubungan lengkapnya dirangkum di [matriks keterlacakan](README.md#matriks-keterlacakan).

<a id="ac-01"></a>

## AC-01 — Menaikkan role melalui registrasi

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-01](use-cases.md#uc-01). |
| Hubungan ke use case | Mengancam UC-01: hak akun saat pendaftaran. |
| Pelaku | Pengunjung. |
| Tujuan penyalahgunaan | Membuat akun staf atau owner tanpa kewenangan. |
| Prasyarat | Form registrasi publik dapat dikirim langsung tanpa antarmuka browser. |
| Langkah serangan | 1. Susun request registrasi dengan identitas valid. 2. Sisipkan role administratif atau field status akun. 3. Coba masuk ke area staf/owner memakai akun hasil registrasi. |
| Dampak | Hak administratif memungkinkan perubahan produk, akun, atau QRIS. |
| Mitigasi rancangan | [SR-01](security-requirements.md#sr-01) — Role ditetapkan server; [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target. |
| DFD, risiko, STRIDE, permukaan | E1, P1, D1, TB1/TB2; [RISK-01](risk-matrix.md#risk-01), [TH-01](stride.md#th-01); [AS-02](attack-surface.md#as-02). |
| Verifikasi AC-01 — belum dijalankan | Kirim variasi field role/status; akun yang berhasil dibuat tetap pembeli, field sensitif tidak dikendalikan client, dan area administratif menolak akses. |

<a id="ac-02"></a>

## AC-02 — Membanjiri registrasi dan kembali setelah diblokir

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-01](use-cases.md#uc-01). |
| Hubungan ke use case | Mengancam UC-01: hak akun saat pendaftaran. |
| Pelaku | Pengunjung berulang atau pembeli yang diblokir. |
| Tujuan penyalahgunaan | Membebani layanan atau menghindari blokir akun melalui akun baru. |
| Prasyarat | Registrasi tetap terbuka; nomor telepon tidak harus unik. |
| Langkah serangan | 1. Daftar berulang dari sumber yang sama. 2. Ganti username setelah akun diblokir. 3. Ulangi permintaan untuk membuat banyak akun. |
| Dampak | Pertumbuhan data dan beban layanan; blokir akun tidak membuktikan pemblokiran orang yang sama. |
| Mitigasi rancangan | [SR-02](security-requirements.md#sr-02) — Autentikasi, limiter login dan sumber IP; [SR-25](security-requirements.md#sr-25) — Limiter operasi sensitif. |
| DFD, risiko, STRIDE, permukaan | E1, P1, D1, TB1; [RISK-02](risk-matrix.md#risk-02), [TH-02](stride.md#th-02); [AS-01](attack-surface.md#as-01), [AS-02](attack-surface.md#as-02). |
| Verifikasi AC-02 — belum dijalankan | Lima permintaan registrasi per IP dalam 60 detik, termasuk input tidak valid, mencapai batas; permintaan keenam ditolak 429 tanpa akun tambahan. Uji IP berbeda dan berakhirnya jendela 60 detik. Catat bahwa akun baru dengan data valid masih mungkin dibuat; jangan mengklaim pencegahan identitas ganda. |

<a id="ac-03"></a>

## AC-03 — Menebak kredensial dan memalsukan sumber IP

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-02](use-cases.md#uc-02). |
| Hubungan ke use case | Mengancam UC-02: identitas saat masuk. |
| Pelaku | Pengunjung atau pemegang daftar kredensial bocor. |
| Tujuan penyalahgunaan | Mengambil alih akun dengan tebakan berulang dan menghindari limiter/audit. |
| Prasyarat | Login staging melalui Cloudflare dan Nginx; origin HTTP dibatasi peer/domain/header rahasia. |
| Langkah serangan | 1. Ulangi kredensial salah pada akun target. 2. Ubah header forwarded IP dan variasi username; coba origin langsung dengan `CF-Connecting-IP`/protokol palsu atau header origin salah. 3. Bandingkan respons akun salah/terkunci untuk mencari identitas sah. |
| Dampak | Pengambilalihan akun dan jejak sumber keliru; layanan login dapat terganggu. |
| Mitigasi rancangan | [SR-02](security-requirements.md#sr-02) — Autentikasi, limiter login dan sumber IP; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-19](security-requirements.md#sr-19) — Konfigurasi/platform aman. |
| DFD, risiko, STRIDE, permukaan | E1–E4, P1, D1/D4, TB1/TB3; [RISK-03](risk-matrix.md#risk-03), [TH-03](stride.md#th-03); [AS-01](attack-surface.md#as-01), [AS-03](attack-surface.md#as-03). |
| Verifikasi AC-03 — belum dijalankan | Uji lima percobaan per pasangan username + IP; percobaan keenam ditolak 429 dan dicatat. Variasi huruf besar-kecil, spasi tepi, atau alias collation akun yang sama tidak melewati batas; username/IP berbeda serta lewat 60 detik diuji terpisah. Pesan gagal seragam; header forwarding palsu tidak mengubah IP audit. Uji origin langsung dari peer asing ditolak walau header terlihat benar; peer Cloudflare sah dengan header origin hilang/salah ditolak; IP dari jalur sah dipertahankan pada limiter dan audit. |

<a id="ac-04"></a>

## AC-04 — Memakai ulang atau mempertahankan sesi lama

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-02](use-cases.md#uc-02), [UC-03](use-cases.md#uc-03), [UC-06](use-cases.md#uc-06), [UC-07](use-cases.md#uc-07). |
| Hubungan ke use case | Mengancam UC-02: identitas saat masuk; UC-03: pengakhiran akses; UC-06: pengakhiran semua sesi setelah perubahan password; UC-07: kerahasiaan dan pencabutan sesi sendiri. |
| Pelaku | Pemegang cookie sesi lama atau penyerang yang menyiapkan sesi pra-login. |
| Tujuan penyalahgunaan | Tetap mengakses akun setelah login ulang, logout, perubahan password, atau kedaluwarsa. |
| Prasyarat | Pelaku memiliki pengenal sesi uji sebelum login atau cookie sesi miliknya yang sudah diakhiri. |
| Langkah serangan | 1. Catat sesi pra-login dan beberapa sesi terautentikasi. 2. Lakukan login/logout, ganti password, atau majukan waktu uji melewati 120 menit. 3. Kirim cookie lama ke rute pribadi, termasuk sesi perangkat yang mengganti password. 4. Tahan request lama, ganti password, lalu selesaikan request lama dan uji cookie itu kembali. |
| Dampak | Pemalsuan identitas dan pembacaan data pribadi melalui sesi yang seharusnya tidak berlaku. |
| Mitigasi rancangan | [SR-03](security-requirements.md#sr-03) — Siklus hidup/cookie sesi; [SR-23](security-requirements.md#sr-23) — Sesi sendiri dan pencabutan efektif. |
| DFD, risiko, STRIDE, permukaan | E2–E4, P1, D1, TB1/TB2; [RISK-04](risk-matrix.md#risk-04), [TH-04](stride.md#th-04); [AS-03](attack-surface.md#as-03), [AS-05](attack-surface.md#as-05), [AS-06](attack-surface.md#as-06). |
| Verifikasi AC-04 — belum dijalankan | ID login harus berubah; cookie lama setelah logout/timeout/perubahan password tidak mengautentikasi. Uji ketiga role dengan beberapa perangkat; setelah perubahan password seluruh sesi termasuk perangkat saat ini ditolak dan pengguna login kembali. Request lama tidak memulihkan sesi. Daftar sesi tidak menampilkan sesi kedaluwarsa walau barisnya belum dibersihkan. |

<a id="ac-05"></a>

## AC-05 — Mengubah akun atau alamat pengguna lain

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-04](use-cases.md#uc-04), [UC-05](use-cases.md#uc-05), [UC-06](use-cases.md#uc-06). |
| Hubungan ke use case | Mengancam UC-04: integritas profil sendiri; UC-05: alamat sendiri dan cakupan layanan; UC-06: keamanan perubahan password. |
| Pelaku | Pengguna terautentikasi. |
| Tujuan penyalahgunaan | Mengubah nama, telepon, alamat, atau password akun lain. |
| Prasyarat | Ada dua akun uji dan rute pengaturan akun bersama. |
| Langkah serangan | 1. Kirim perubahan akun sendiri. 2. Sisipkan ID target lain atau field sensitif. 3. Sebagai staf/owner, coba akses pengaturan alamat pembeli. |
| Dampak | Pengambilalihan akun, perubahan tujuan pengiriman, atau kebocoran profil. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-06](security-requirements.md#sr-06) — Validasi input, profil/alamat dan keranjang; [SR-07](security-requirements.md#sr-07) — Validasi dan hash password. |
| DFD, risiko, STRIDE, permukaan | E2–E4, P1, D1, TB1/TB2; [RISK-05](risk-matrix.md#risk-05), [TH-05](stride.md#th-05); [AS-05](attack-surface.md#as-05). |
| Verifikasi AC-05 — belum dijalankan | Ulangi setiap aksi dengan target akun kedua dan setiap role. Target selalu berasal dari sesi/Policy; profil korban tidak berubah dan staf/owner ditolak pada pengelolaan alamat. |

<a id="ac-06"></a>

## AC-06 — Menyisipkan skrip pada teks yang ditampilkan

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-04](use-cases.md#uc-04), [UC-05](use-cases.md#uc-05), [UC-09](use-cases.md#uc-09), [UC-12](use-cases.md#uc-12), [UC-16](use-cases.md#uc-16), [UC-17](use-cases.md#uc-17), [UC-18](use-cases.md#uc-18), [UC-20](use-cases.md#uc-20). |
| Hubungan ke use case | Mengancam UC-04: integritas profil sendiri; UC-05: alamat sendiri dan cakupan layanan; UC-09: keamanan pembacaan katalog/foto; UC-12: kerahasiaan dan keutuhan riwayat; UC-16: integritas tampilan akun dan alasan blokir; UC-17: integritas tampilan akun staf; UC-18: integritas produk/stok dan riwayat; UC-20: keutuhan dan kerahasiaan audit. |
| Pelaku | Pembeli, staf berbahaya, atau pengunjung pengirim username gagal login. |
| Tujuan penyalahgunaan | Menjalankan skrip saat data dibuka pembeli, staf, atau owner. |
| Prasyarat | Teks bebas atau header user agent tersimpan/ditampilkan pada salah satu halaman. |
| Langkah serangan | 1. Isi nama, alamat, patokan, deskripsi, catatan, alasan, atau username uji dengan markup berbahaya. 2. Buka halaman profil/katalog/pesanan/audit yang menampilkannya. 3. Periksa apakah markup dieksekusi. |
| Dampak | Aksi menggunakan sesi korban dan kebocoran data yang dapat dibaca halaman. |
| Mitigasi rancangan | [SR-06](security-requirements.md#sr-06) — Validasi input, profil/alamat dan keranjang; [SR-10](security-requirements.md#sr-10) — Output escaping; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data. |
| DFD, risiko, STRIDE, permukaan | E2/E3, P1/P2/P4/P5/P6, D1–D4, TB1; [RISK-06](risk-matrix.md#risk-06), [TH-06](stride.md#th-06); [AS-05](attack-surface.md#as-05), [AS-07](attack-surface.md#as-07), [AS-10](attack-surface.md#as-10), [AS-15](attack-surface.md#as-15), [AS-16](attack-surface.md#as-16), [AS-13](attack-surface.md#as-13), [AS-14](attack-surface.md#as-14). |
| Verifikasi AC-06 — belum dijalankan | Seluruh titik tampil memperlakukan payload sebagai teks, termasuk log username gagal login dan ringkasan user agent. Cookie HttpOnly saja bukan bukti pencegahan XSS. |

<a id="ac-07"></a>

## AC-07 — Memicu perubahan melalui CSRF

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-03](use-cases.md#uc-03), [UC-04](use-cases.md#uc-04), [UC-06](use-cases.md#uc-06), [UC-10](use-cases.md#uc-10), [UC-16](use-cases.md#uc-16), [UC-17](use-cases.md#uc-17), [UC-21](use-cases.md#uc-21). |
| Hubungan ke use case | Mengancam UC-03: pengakhiran akses; UC-04: integritas profil sendiri; UC-06: keamanan perubahan password; UC-10: integritas keranjang sendiri; UC-16: keabsahan blokir/buka blokir; UC-17: keabsahan penghapusan staf; UC-21: integritas pengaturan pembayaran. |
| Pelaku | Pelaku dengan halaman eksternal yang dikunjungi pengguna login. |
| Tujuan penyalahgunaan | Membuat browser korban menjalankan perubahan tanpa niat korban. |
| Prasyarat | Korban memiliki sesi aktif pada aplikasi. |
| Langkah serangan | 1. Siapkan permintaan perubahan akun, keranjang, logout, atau pengaturan. 2. Hilangkan/ganti token CSRF. 3. Kirim melalui browser korban atau simulasi lintas origin. |
| Dampak | Perubahan akun/operasi warung menggunakan otoritas korban. |
| Mitigasi rancangan | [SR-09](security-requirements.md#sr-09) — CSRF; [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target. |
| DFD, risiko, STRIDE, permukaan | E2–E4, P1/P2/P5/P8, TB1; [RISK-07](risk-matrix.md#risk-07), [TH-07](stride.md#th-07); [AS-03](attack-surface.md#as-03), [AS-05](attack-surface.md#as-05), [AS-08](attack-surface.md#as-08), [AS-17](attack-surface.md#as-17), [AS-13](attack-surface.md#as-13), [AS-14](attack-surface.md#as-14). |
| Verifikasi AC-07 — belum dijalankan | Semua POST/PUT/PATCH/DELETE browser tanpa CSRF valid menghasilkan 419 tanpa perubahan. Tinjau pula seluruh rute perubahan lain; contoh UC di sini tidak membatasi cakupan middleware. |

<a id="ac-08"></a>

## AC-08 — Memalsukan cakupan atau isi alamat

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-05](use-cases.md#uc-05), [UC-11](use-cases.md#uc-11). |
| Hubungan ke use case | Mengancam UC-05: alamat sendiri dan cakupan layanan; UC-11: integritas pembuatan pesanan/stok. |
| Pelaku | Pembeli. |
| Tujuan penyalahgunaan | Meloloskan checkout ke wilayah di luar layanan atau memakai data wilayah palsu. |
| Prasyarat | Pembeli mempunyai profil dan keranjang. |
| Langkah serangan | 1. Kirim desa di luar daftar atau pasangan kecamatan/kabupaten palsu. 2. Coba alamat kosong/terlalu panjang. 3. Pilih wilayah sah tetapi tulis alamat fisik di luar cakupan. |
| Dampak | Pesanan tidak dapat diantar atau data tujuan tidak konsisten. |
| Mitigasi rancangan | [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-06](security-requirements.md#sr-06) — Validasi input, profil/alamat dan keranjang; [SR-14](security-requirements.md#sr-14) — Perhitungan/snapshot checkout. |
| DFD, risiko, STRIDE, permukaan | E2, P1/P3, D1/D3, TB1/TB2; [RISK-08](risk-matrix.md#risk-08), [TH-08](stride.md#th-08); [AS-05](attack-surface.md#as-05), [AS-09](attack-surface.md#as-09). |
| Verifikasi AC-08 — belum dijalankan | Pilihan di luar empat wilayah dan alamat tidak valid ditolak saat simpan maupun checkout. Wilayah turunan berasal dari server; alamat teks di luar lokasi fisik tetap menjadi keterbatasan operasional yang harus terlihat di laporan. |

<a id="ac-09"></a>

## AC-09 — Melemahkan password atau membocorkan kredensial

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-01](use-cases.md#uc-01), [UC-06](use-cases.md#uc-06), [UC-08](use-cases.md#uc-08). |
| Hubungan ke use case | Mengancam UC-01: keamanan password saat registrasi; UC-06: keabsahan dan keamanan perubahan password; UC-08: keabsahan reset/setup. |
| Pelaku | Pengguna berbahaya atau pihak yang memperoleh respons/log. |
| Tujuan penyalahgunaan | Memasang password di luar batas, mengganti password hanya bermodal sesi, atau membaca password/hash yang bocor. |
| Prasyarat | Rute registrasi/ubah/reset/setup password dapat dipanggil dengan input uji; ada sesi akun untuk uji perubahan biasa. |
| Langkah serangan | 1. Kirim password 9/10/128/129 karakter. 2. Pada perubahan sendiri, hilangkan atau salahkan password saat ini. 3. Periksa apakah password disimpan langsung atau dipotong. 4. Tinjau respons dan log untuk password atau hash. |
| Dampak | Password mudah ditebak atau kredensial tersingkap untuk pengambilalihan akun. |
| Mitigasi rancangan | [SR-07](security-requirements.md#sr-07) — Validasi dan hash password; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data. |
| DFD, risiko, STRIDE, permukaan | P1/P5, D1/D4, TB1/TB2; [RISK-09](risk-matrix.md#risk-09), [TH-09](stride.md#th-09); [AS-02](attack-surface.md#as-02), [AS-04](attack-surface.md#as-04), [AS-05](attack-surface.md#as-05), [AS-18](attack-surface.md#as-18). |
| Verifikasi AC-09 — belum dijalankan | Panjang 9 dan 129 ditolak, 10 dan 128 memenuhi aturan panjang bila input lain valid; tidak ada pemotongan. Password saat ini salah/tidak ada menolak perubahan tanpa mengubah hash/sesi. `password_get_info` pada hash menunjukkan `algoName` = `argon2id`, dan `Hash::check` menerima password uji benar serta menolak yang salah. Keluaran/log tidak mengandung password/hash. Parameter biaya Argon2id dan rincian batas byte tetap terbuka; pembatalan seluruh sesi setelah perubahan diuji lewat AC-04. |

<a id="ac-10"></a>

## AC-10 — Mengakhiri sesi asing atau menghidupkan sesi dicabut

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-07](use-cases.md#uc-07). |
| Hubungan ke use case | Mengancam UC-07: kerahasiaan dan pencabutan sesi sendiri. |
| Pelaku | Pengguna login atau pemegang sesi yang akan dicabut. |
| Tujuan penyalahgunaan | Melihat/mencabut sesi orang lain atau mempertahankan akses setelah revoke. |
| Prasyarat | Dua akun uji dengan beberapa sesi; satu request sesi target dapat ditahan selama revoke. |
| Langkah serangan | 1. Gunakan handle milik akun kedua. 2. Coba revoke tanpa password/CSRF. 3. Tahan request sesi sendiri di perangkat lain, revoke sesi itu, lalu biarkan request lama menyimpan sesi kembali. |
| Dampak | Kebocoran IP/perangkat, logout paksa lintas akun, atau akses yang tetap hidup setelah dicabut. |
| Mitigasi rancangan | [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-09](security-requirements.md#sr-09) — CSRF; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-23](security-requirements.md#sr-23) — Sesi sendiri dan pencabutan efektif. |
| DFD, risiko, STRIDE, permukaan | E2–E4, P1, D1/D4, TB1/TB2; [RISK-10](risk-matrix.md#risk-10), [TH-10](stride.md#th-10); [AS-06](attack-surface.md#as-06). |
| Verifikasi AC-10 — belum dijalankan | Handle asing dan password/CSRF salah ditolak; ID mentah tidak tampil. Uji satu/semua sesi lain untuk ketiga role. Setelah request lama selesai, sesi yang dicabut tetap ditolak dan sesi saat ini tetap aktif. |

<a id="ac-11"></a>

## AC-11 — Mencuri, memakai ulang, atau menyalahgunakan token reset

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-08](use-cases.md#uc-08), [UC-16](use-cases.md#uc-16), [UC-17](use-cases.md#uc-17). |
| Hubungan ke use case | Mengancam UC-08: keabsahan reset/setup; UC-16: batas administrasi pembeli; UC-17: batas administrasi dan riwayat staf. |
| Pelaku | Pemegang link bocor/lama, pembeli diblokir, pihak yang menyamar sebagai penerima WhatsApp, atau administrator melampaui target. |
| Tujuan penyalahgunaan | Mengganti password tanpa hak atau membuka blokir melalui reset. |
| Prasyarat | Ada token reset/setup uji; sebagian token sudah dipakai/kedaluwarsa atau targetnya diblokir. |
| Langkah serangan | 1. Minta/tangkap link dan coba membaca ulang dari halaman/log. 2. Pakai dua kali atau secara bersamaan. 3. Terbitkan link B, lalu coba link A yang lama; lombakan penerbitan ulang dengan konsumsi token. 4. Coba setelah 1 jam atau setelah target diblokir. 5. Mengaku sebagai pemilik dan meminta penyerahan lewat WhatsApp ke nomor yang tidak dapat dikonfirmasi. 6. Hapus staf pembuat token dan uji token target lain. |
| Dampak | Pengambilalihan akun dan pelangkahan kebijakan blokir. |
| Mitigasi rancangan | [SR-02](security-requirements.md#sr-02) — Autentikasi, limiter login dan sumber IP; [SR-08](security-requirements.md#sr-08) — Siklus hidup token reset/setup; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-19](security-requirements.md#sr-19) — Konfigurasi/platform aman; [SR-24](security-requirements.md#sr-24) — Penghapusan permanen dengan riwayat utuh; [SR-25](security-requirements.md#sr-25) — Limiter operasi sensitif. |
| DFD, risiko, STRIDE, permukaan | E1/E3/E4, P1/P5, D1/D4, TB1/TB2; [RISK-11](risk-matrix.md#risk-11), [TH-11](stride.md#th-11); [AS-04](attack-surface.md#as-04), [AS-13](attack-surface.md#as-13), [AS-14](attack-surface.md#as-14). |
| Verifikasi AC-11 — belum dijalankan | Token disimpan hash dan hanya ditampilkan sekali; konsumsi bersamaan paling banyak sekali berhasil; token expired/used/blocked/digantikan ditolak. Sesudah link B terbit, A tidak berlaku; penerbitan dan pembatalan atomik, termasuk saat gagal commit dan bersamaan konsumsi. Link diserahkan manual lewat WhatsApp pribadi hanya setelah identitas dan nomor pemilik dikonfirmasi; penerima yang tidak dapat dikonfirmasi ditolak. Perubahan password biasa membatalkan link yang belum dipakai; URL token tidak tersimpan dalam sesi database, log, atau referrer. Hapus pembuat tidak membatalkan token target lain di luar aturan desain. Kanal dan kebijakan penerbitan ulang sudah ditetapkan; rincian bukti identitas dan perlindungan URL masih mengikuti gap spesifikasi. |

<a id="ac-12"></a>

## AC-12 — Menyalahgunakan pencarian dan akses katalog

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-09](use-cases.md#uc-09). |
| Hubungan ke use case | Mengancam UC-09: keamanan pembacaan katalog/foto. |
| Pelaku | Pengunjung. |
| Tujuan penyalahgunaan | Membaca data melalui injeksi query atau membebani endpoint publik. |
| Prasyarat | Katalog, pencarian, dan foto dapat diminta tanpa login. |
| Langkah serangan | 1. Ubah pencarian/filter/sort dengan teks SQL. 2. Kirim pagination tidak valid dan request berulang. 3. Coba jalur foto yang menunjuk file selain produk. |
| Dampak | Kebocoran database/file dan gangguan layanan katalog. |
| Mitigasi rancangan | [SR-10](security-requirements.md#sr-10) — Output escaping; [SR-11](security-requirements.md#sr-11) — Query terparameter; [SR-19](security-requirements.md#sr-19) — Konfigurasi/platform aman; [SR-22](security-requirements.md#sr-22) — Paginasi/filter dan agregasi terbatas. |
| DFD, risiko, STRIDE, permukaan | E1/E2, P2, D2/D5, TB1/TB2; [RISK-12](risk-matrix.md#risk-12), [TH-12](stride.md#th-12); [AS-01](attack-surface.md#as-01), [AS-07](attack-surface.md#as-07), [AS-18](attack-surface.md#as-18). |
| Verifikasi AC-12 — belum dijalankan | Query tetap terparameter, pagination tervalidasi, file hanya menurut produk, dan pembatasan Nginx bekerja sesuai konfigurasi. Nilai batas halaman/rate umum belum ditentukan; jangan mengklaim tahan flood terdistribusi. |

<a id="ac-13"></a>

## AC-13 — Memanipulasi keranjang lintas akun atau jumlah

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-10](use-cases.md#uc-10). |
| Hubungan ke use case | Mengancam UC-10: integritas keranjang sendiri. |
| Pelaku | Pembeli. |
| Tujuan penyalahgunaan | Mengubah/membaca keranjang korban atau menyimpan jumlah tidak sah. |
| Prasyarat | Dua akun pembeli memiliki item keranjang. |
| Langkah serangan | 1. Ganti ID item atau user_id pada request. 2. Kirim jumlah nol, negatif, atau format tidak valid. 3. Sisipkan harga sebagai bagian item. |
| Dampak | Keranjang korban berubah dan perhitungan checkout dapat terganggu. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-06](security-requirements.md#sr-06) — Validasi input, profil/alamat dan keranjang; [SR-11](security-requirements.md#sr-11) — Query terparameter; [SR-14](security-requirements.md#sr-14) — Perhitungan/snapshot checkout. |
| DFD, risiko, STRIDE, permukaan | E2, P2, D2, TB1/TB2; [RISK-13](risk-matrix.md#risk-13), [TH-13](stride.md#th-13); [AS-08](attack-surface.md#as-08). |
| Verifikasi AC-13 — belum dijalankan | Item asing tidak terbaca/berubah; jumlah harus positif dan produk sah; harga browser tidak menjadi sumber harga. Stok tidak berkurang hanya karena perubahan keranjang. |

<a id="ac-14"></a>

## AC-14 — Mengubah harga, ongkir, atau pemilik saat checkout

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-11](use-cases.md#uc-11). |
| Hubungan ke use case | Mengancam UC-11: integritas pembuatan pesanan/stok. |
| Pelaku | Pembeli. |
| Tujuan penyalahgunaan | Mendapat pesanan lebih murah atau memakai data pembeli lain. |
| Prasyarat | Keranjang, profil valid, stok dan QRIS tersedia. |
| Langkah serangan | 1. Kirim harga/subtotal/total/ongkir palsu dan user_id lain. 2. Ubah parameter alamat turunan. 3. Setelah checkout, ubah profil atau harga sumber. |
| Dampak | Kerugian pembayaran dan riwayat pesanan yang tidak dapat dipercaya. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-06](security-requirements.md#sr-06) — Validasi input, profil/alamat dan keranjang; [SR-14](security-requirements.md#sr-14) — Perhitungan/snapshot checkout; [SR-17](security-requirements.md#sr-17) — Pengaturan ongkir/QRIS konsisten. |
| DFD, risiko, STRIDE, permukaan | E2, P3, D1/D2/D3/D6, TB1/TB2; [RISK-14](risk-matrix.md#risk-14), [TH-14](stride.md#th-14); [AS-09](attack-surface.md#as-09). |
| Verifikasi AC-14 — belum dijalankan | Harga dan ongkir dari server, pemilik dari sesi, total integer dihitung ulang. Salinan profil/item/pengaturan tersimpan utuh dan tidak berubah saat sumber diperbarui. QRIS belum diatur menolak checkout tanpa mengurangi stok. |

<a id="ac-15"></a>

## AC-15 — Merebut stok terakhir dengan request bersamaan

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-11](use-cases.md#uc-11). |
| Hubungan ke use case | Mengancam UC-11: integritas pembuatan pesanan/stok. |
| Pelaku | Pembeli dengan request paralel. |
| Tujuan penyalahgunaan | Membeli melebihi stok atau meninggalkan pesanan/stok sebagian. |
| Prasyarat | Dua pembeli memiliki produk yang sama dengan stok terbatas; penghapusan produk dapat dijalankan bersamaan. |
| Langkah serangan | 1. Kirim dua checkout pada stok terakhir. 2. Sisipkan kegagalan pembuatan item/audit. 3. Ulangi ketika staf menghapus produk. |
| Dampak | Stok negatif, overselling, atau pesanan yang tidak sesuai stok/riwayat. |
| Mitigasi rancangan | [SR-14](security-requirements.md#sr-14) — Perhitungan/snapshot checkout; [SR-15](security-requirements.md#sr-15) — Transaksi dan stok; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-24](security-requirements.md#sr-24) — Penghapusan permanen dengan riwayat utuh. |
| DFD, risiko, STRIDE, permukaan | E2, P3/P6, D2/D3/D4, TB2; [RISK-15](risk-matrix.md#risk-15), [TH-15](stride.md#th-15); [AS-09](attack-surface.md#as-09), [AS-18](attack-surface.md#as-18). |
| Verifikasi AC-15 — belum dijalankan | Paling banyak satu checkout memperoleh stok terakhir; operasi kalah tidak meninggalkan pesanan/stock/audit sebagian. Constraint dan urutan lock konsisten; penghapusan tidak menghilangkan snapshot pesanan yang sudah commit. |

<a id="ac-16"></a>

## AC-16 — Menahan stok melalui checkout tanpa membayar

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-11](use-cases.md#uc-11), [UC-22](use-cases.md#uc-22). |
| Hubungan ke use case | Mengancam UC-11: integritas pembuatan pesanan/stok; UC-22: konsistensi kedaluwarsa/pembersihan. |
| Pelaku | Pembeli dengan satu atau beberapa akun. |
| Tujuan penyalahgunaan | Membuat stok tidak tersedia bagi pembeli sah. |
| Prasyarat | Checkout mengurangi stok dan pesanan menunggu pembayaran memiliki batas 1 jam. |
| Langkah serangan | 1. Buat pesanan berulang tanpa bayar. 2. Ulangi dengan akun baru atau sumber berbeda. 3. Amati apakah pesanan kedaluwarsa mengembalikan stok dan scheduler tetap berjalan. |
| Dampak | Stok tertahan sementara dan peluang penjualan berkurang. |
| Mitigasi rancangan | [SR-02](security-requirements.md#sr-02) — Autentikasi, limiter login dan sumber IP; [SR-15](security-requirements.md#sr-15) — Transaksi dan stok; [SR-16](security-requirements.md#sr-16) — Status dan tenggat pesanan; [SR-21](security-requirements.md#sr-21) — Scheduler dan pembersihan; [SR-25](security-requirements.md#sr-25) — Limiter operasi sensitif. |
| DFD, risiko, STRIDE, permukaan | E2, P3/P7, D2/D3, TB1/TB2; [RISK-16](risk-matrix.md#risk-16), [TH-16](stride.md#th-16); [AS-01](attack-surface.md#as-01), [AS-09](attack-surface.md#as-09), [AS-20](attack-surface.md#as-20). |
| Verifikasi AC-16 — belum dijalankan | Limiter checkout membatasi 5 request per 60 detik per pengguna terautentikasi; request keenam mendapat 429. Pesanan menunggu pembayaran kedaluwarsa dibatalkan dan stok kembali sekali. Jangan menambah batas jumlah pesanan aktif yang belum disepakati. |

<a id="ac-17"></a>

## AC-17 — Membaca pesanan, bukti bayar, atau QRIS tanpa hak

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-12](use-cases.md#uc-12), [UC-13](use-cases.md#uc-13). |
| Hubungan ke use case | Mengancam UC-12: kerahasiaan dan keutuhan riwayat; UC-13: keamanan QRIS dan pengajuan bukti. |
| Pelaku | Pengunjung, pembeli lain, atau role yang tidak berwenang pada konteks file. |
| Tujuan penyalahgunaan | Memperoleh alamat, telepon, bukti bayar, atau QRIS privat. |
| Prasyarat | Pelaku mengetahui ID pesanan/nama file uji atau menebak jalur file. |
| Langkah serangan | 1. Ganti ID pesanan/file dengan milik akun lain. 2. Akses storage langsung atau path traversal. 3. Sebagai owner, coba bukti bayar/QRIS melalui pesanan; sebagai staf, coba pratinjau pengaturan. |
| Dampak | Kebocoran data pribadi dan dokumen pembayaran. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-13](security-requirements.md#sr-13) — Otorisasi dan penyajian file; [SR-19](security-requirements.md#sr-19) — Konfigurasi/platform aman. |
| DFD, risiko, STRIDE, permukaan | E1–E4, P4/P8, D3/D5, TB1/TB2; [RISK-17](risk-matrix.md#risk-17), [TH-17](stride.md#th-17); [AS-10](attack-surface.md#as-10), [AS-19](attack-surface.md#as-19). |
| Verifikasi AC-17 — belum dijalankan | Pemilik dan staf dapat membaca bukti/QRIS pesanan; pembeli lain, pengunjung, dan owner ditolak pada konteks tersebut. Pratinjau pengaturan QRIS hanya owner. Tidak ada bypass melalui storage/path; foto produk tetap publik. |

<a id="ac-18"></a>

## AC-18 — Mengunggah file tersamar atau gambar yang menghabiskan sumber daya

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-13](use-cases.md#uc-13), [UC-18](use-cases.md#uc-18), [UC-21](use-cases.md#uc-21). |
| Hubungan ke use case | Mengancam UC-13: keamanan QRIS dan pengajuan bukti; UC-18: integritas produk/stok dan riwayat; UC-21: integritas pengaturan pembayaran. |
| Pelaku | Pembeli, staf, atau owner dengan akses upload. |
| Tujuan penyalahgunaan | Menyimpan konten aktif, mengganti file lain, atau menghabiskan memori/disk. |
| Prasyarat | Salah satu rute bukti bayar, foto produk, atau QRIS dapat diakses sesuai role. |
| Langkah serangan | 1. Unggah file bukan gambar dengan ekstensi JPEG/PNG, file rusak, ukuran berlebih atau dimensi ekstrem. 2. Pakai nama berisi jalur atau konten campuran. 3. Ulangi upload dan simulasi kegagalan penyimpanan DB. |
| Dampak | Eksekusi konten berbahaya jika file dilayani salah, kebocoran file, atau gangguan layanan. |
| Mitigasi rancangan | [SR-12](security-requirements.md#sr-12) — Validasi/re-encode upload; [SR-13](security-requirements.md#sr-13) — Otorisasi dan penyajian file; [SR-17](security-requirements.md#sr-17) — Pengaturan ongkir/QRIS konsisten; [SR-19](security-requirements.md#sr-19) — Konfigurasi/platform aman; [SR-25](security-requirements.md#sr-25) — Limiter operasi sensitif. |
| DFD, risiko, STRIDE, permukaan | E2/E3/E4, P4/P6/P8, D5, TB1/TB2; [RISK-18](risk-matrix.md#risk-18), [TH-18](stride.md#th-18); [AS-11](attack-surface.md#as-11), [AS-15](attack-surface.md#as-15), [AS-17](attack-surface.md#as-17), [AS-19](attack-surface.md#as-19). |
| Verifikasi AC-18 — belum dijalankan | Service yang sama menolak file tidak sah, re-encode gambar sah, menamai acak dan menyimpan privat. File tidak dieksekusi; Content-Type tetap/nosniff. Untuk rute bukti pembayaran, limiter 5 request per 60 detik per pengguna menolak request keenam; batas ini tidak menyatakan limiter untuk upload foto produk atau QRIS. Bukti pembayaran dan foto produk maksimal 2.097.152 byte tanpa batas dimensi aplikasi; verifikasi bahwa gambar di atas 2048 piksel per sisi tetap diterima bila dapat didekode runtime, tanpa uji resource exhaustion. QRIS tetap memiliki batas sisi 2048 piksel; uji QRIS tepat 2.097.152 byte dan satu byte di atasnya. Pada form upload QRIS dan bukti, verifikasi pratinjau gambar lokal tidak ditolak CSP; `blob:` hanya ada pada `img-src` di semua respons Nginx yang menetapkan CSP. File baru tak dirujuk dibersihkan sesuai alur. |

<a id="ac-19"></a>

## AC-19 — Memakai bukti pembayaran palsu atau digunakan ulang

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-13](use-cases.md#uc-13), [UC-14](use-cases.md#uc-14). |
| Hubungan ke use case | Mengancam UC-13: keamanan QRIS dan pengajuan bukti; UC-14: keabsahan keputusan pembayaran. |
| Pelaku | Pembeli curang; staf yang lalai atau berkolusi. |
| Tujuan penyalahgunaan | Mendapat pesanan dibayar tanpa transaksi sah. |
| Prasyarat | Gambar bukti dapat dibuat/diubah di luar aplikasi dan verifikasi dilakukan manual. |
| Langkah serangan | 1. Unggah gambar pembayaran palsu atau bukti transaksi lain. 2. Ajukan pada pesanan baru. 3. Coba memicu status dibayar langsung atau mengandalkan staf yang hanya melihat gambar. |
| Dampak | Barang dikirim tanpa penerimaan dana dan keputusan pembayaran dapat disengketakan. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-16](security-requirements.md#sr-16) — Status dan tenggat pesanan; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-26](security-requirements.md#sr-26) — Verifikasi pembayaran manual. |
| DFD, risiko, STRIDE, permukaan | E2/E3, P4, D3/D4/D5, TB1; [RISK-19](risk-matrix.md#risk-19), [TH-19](stride.md#th-19); [AS-11](attack-surface.md#as-11), [AS-12](attack-surface.md#as-12). |
| Verifikasi AC-19 — belum dijalankan | Upload hanya menjadi pengajuan verifikasi, tidak otomatis dibayar; aksi langsung pembeli ditolak. Staf dan keputusan tercatat. Latihan bukti palsu perlu prosedur pencocokan transaksi manual yang belum tertulis; tidak mengklaim aplikasi dapat membuktikan keaslian gambar. |

<a id="ac-20"></a>

## AC-20 — Melewati tenggat bayar atau berlomba dengan pembatalan

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-13](use-cases.md#uc-13), [UC-14](use-cases.md#uc-14), [UC-22](use-cases.md#uc-22). |
| Hubungan ke use case | Mengancam UC-13: keamanan QRIS dan pengajuan bukti; UC-14: keabsahan keputusan pembayaran; UC-22: konsistensi kedaluwarsa/pembersihan. |
| Pelaku | Pembeli pengirim bukti terlambat atau pemicu request paralel. |
| Tujuan penyalahgunaan | Menghidupkan pesanan dibatalkan atau membuat status/stok tidak konsisten. |
| Prasyarat | Pesanan berada dekat batas 1 jam dan scheduler/aksi staf dapat berjalan bersamaan. |
| Langkah serangan | 1. Kirim bukti sebelum, tepat pada, dan setelah tenggat dengan jam uji terkontrol. 2. Jalankan scheduler bersamaan. 3. Coba verifikasi pada pesanan yang sudah final dibatalkan. |
| Dampak | Pesanan menerima pembayaran di status salah atau stok kembali padahal pesanan diproses. |
| Mitigasi rancangan | [SR-15](security-requirements.md#sr-15) — Transaksi dan stok; [SR-16](security-requirements.md#sr-16) — Status dan tenggat pesanan; [SR-21](security-requirements.md#sr-21) — Scheduler dan pembersihan; [SR-26](security-requirements.md#sr-26) — Verifikasi pembayaran manual. |
| DFD, risiko, STRIDE, permukaan | E2/E3, P4/P7, D2/D3/D4, TB2; [RISK-20](risk-matrix.md#risk-20), [TH-20](stride.md#th-20); [AS-11](attack-surface.md#as-11), [AS-12](attack-surface.md#as-12), [AS-20](attack-surface.md#as-20). |
| Verifikasi AC-20 — belum dijalankan | Dengan waktu terkontrol, upload hanya diterima sebelum `expires_at`; pada atau setelah tenggat expiry menang, termasuk upload yang menunggu row lock. Scheduler hanya membatalkan status menunggu pembayaran dan transisi upload/expiry yang telah final tidak dapat membatalkan satu sama lain. Rollback tidak meninggalkan file/DB sebagian. |

<a id="ac-21"></a>

## AC-21 — Mengubah status pesanan dengan role atau transisi salah

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-14](use-cases.md#uc-14), [UC-15](use-cases.md#uc-15). |
| Hubungan ke use case | Mengancam UC-14: keabsahan keputusan pembayaran; UC-15: keutuhan status pengiriman/selesai. |
| Pelaku | Pembeli, owner, atau staf pengirim transisi tidak sah. |
| Tujuan penyalahgunaan | Memverifikasi sendiri atau melompati tahapan pemrosesan. |
| Prasyarat | ID pesanan uji diketahui; rute staf dapat dipanggil langsung. |
| Langkah serangan | 1. Panggil konfirmasi/tolak/kirim/selesai memakai pembeli atau owner. 2. Sebagai staf, lompat dari menunggu pembayaran ke selesai atau tolak tanpa alasan. 3. Ulangi request pada status final. |
| Dampak | Barang keluar tanpa pembayaran, perubahan omzet, dan hilangnya integritas status. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-15](security-requirements.md#sr-15) — Transaksi dan stok; [SR-16](security-requirements.md#sr-16) — Status dan tenggat pesanan; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-26](security-requirements.md#sr-26) — Verifikasi pembayaran manual. |
| DFD, risiko, STRIDE, permukaan | E2/E3/E4, P4, D2/D3/D4, TB1/TB2; [RISK-21](risk-matrix.md#risk-21), [TH-21](stride.md#th-21); [AS-12](attack-surface.md#as-12). |
| Verifikasi AC-21 — belum dijalankan | Role pembeli/owner ditolak 403; staf hanya dapat transisi sah, penolakan butuh alasan maksimal 200 karakter, status final tidak berubah. Audit dan perubahan berada dalam transaksi sama. |

<a id="ac-22"></a>

## AC-22 — Menggandakan pengembalian stok atau mengubah riwayat final

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-12](use-cases.md#uc-12), [UC-14](use-cases.md#uc-14), [UC-15](use-cases.md#uc-15), [UC-19](use-cases.md#uc-19), [UC-22](use-cases.md#uc-22). |
| Hubungan ke use case | Mengancam UC-12: kerahasiaan dan keutuhan riwayat; UC-14: keabsahan keputusan pembayaran; UC-15: keutuhan status pengiriman/selesai; UC-19: kerahasiaan/kebenaran agregat; UC-22: konsistensi kedaluwarsa/pembersihan. |
| Pelaku | Pengguna pemicu aksi ulang atau proses internal yang bersamaan. |
| Tujuan penyalahgunaan | Menggandakan stok/omzet atau mengubah salinan riwayat. |
| Prasyarat | Pesanan ditolak/kedaluwarsa/selesai; produk atau staf sumber bisa dihapus. |
| Langkah serangan | 1. Jalankan tolak/expire dua kali atau bersamaan. 2. Ubah sumber data lalu baca pesanan lama. 3. Ulangi selesai dan hapus produk/staf yang terhubung. |
| Dampak | Stok fiktif, omzet berubah, dan bukti riwayat rusak. |
| Mitigasi rancangan | [SR-14](security-requirements.md#sr-14) — Perhitungan/snapshot checkout; [SR-15](security-requirements.md#sr-15) — Transaksi dan stok; [SR-16](security-requirements.md#sr-16) — Status dan tenggat pesanan; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-21](security-requirements.md#sr-21) — Scheduler dan pembersihan; [SR-24](security-requirements.md#sr-24) — Penghapusan permanen dengan riwayat utuh. |
| DFD, risiko, STRIDE, permukaan | P3/P4/P6/P7, D2/D3/D4, TB2; [RISK-22](risk-matrix.md#risk-22), [TH-22](stride.md#th-22); [AS-10](attack-surface.md#as-10), [AS-12](attack-surface.md#as-12), [AS-16](attack-surface.md#as-16), [AS-20](attack-surface.md#as-20). |
| Verifikasi AC-22 — belum dijalankan | Stok kembali sekali hanya ke produk yang masih ada; produk baru bernama sama tidak ikut bertambah. Snapshot tetap, selesai final, completed_at tidak bergeser, dan omzet tidak berubah karena penghapusan referensi staf/produk. |

<a id="ac-23"></a>

## AC-23 — Melampaui kewenangan administrasi pembeli

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-16](use-cases.md#uc-16). |
| Hubungan ke use case | Mengancam UC-16: batas administrasi pembeli. |
| Pelaku | Staf atau pembeli yang memanggil rute staf. |
| Tujuan penyalahgunaan | Mereset/memblokir staf atau owner, atau melepas blokir tanpa kewenangan. |
| Prasyarat | Rute administrasi pembeli tersedia; ID target lintas role diketahui pada data uji. |
| Langkah serangan | 1. Ganti target pembeli dengan staf/owner. 2. Coba reset target yang diblokir. 3. Coba memakai sesi lama setelah blokir/reset. 4. Coba akses daftar sesi milik target. |
| Dampak | Pengambilalihan akun administratif dan kelanjutan akses akun terkunci. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-08](security-requirements.md#sr-08) — Siklus hidup token reset/setup; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-23](security-requirements.md#sr-23) — Sesi sendiri dan pencabutan efektif. |
| DFD, risiko, STRIDE, permukaan | E3, P5, D1/D4, TB1/TB2; [RISK-23](risk-matrix.md#risk-23), [TH-23](stride.md#th-23); [AS-13](attack-surface.md#as-13). |
| Verifikasi AC-23 — belum dijalankan | Hanya staf terhadap pembeli diizinkan; reset akun diblokir ditolak, buka blokir eksplisit langsung mengaktifkan password yang ada. Alasan blokir 1–255 karakter tersimpan pada akun dan audit; alasan aktif dikosongkan saat buka blokir. Sesi/link lama tetap ditolak setelah buka blokir, termasuk request lama yang selesai belakangan. Tidak ada halaman kelola sesi pengguna lain; pesanan menunggu bayar tidak otomatis dibatalkan karena blokir. |

<a id="ac-24"></a>

## AC-24 — Menyalahgunakan pembuatan atau penghapusan staf

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-17](use-cases.md#uc-17). |
| Hubungan ke use case | Mengancam UC-17: batas administrasi dan riwayat staf. |
| Pelaku | Staf pemanggil rute owner atau owner melampaui jenis target. |
| Tujuan penyalahgunaan | Membuat akun aktif tanpa setup, menghapus pembeli/owner, atau menghapus jejak staf. |
| Prasyarat | Ada akun staf, pembeli, owner dan riwayat yang terhubung. |
| Langkah serangan | 1. Panggil aksi staf dengan role salah. 2. Ganti target menjadi pembeli/owner. 3. Buat staf dan coba login sebelum setup. 4. Hapus staf dengan sesi aktif, audit, dan token target lain. |
| Dampak | Akun administratif tak sah, hilangnya data/jejak dan akses staf terhapus yang bertahan. |
| Mitigasi rancangan | [SR-01](security-requirements.md#sr-01) — Role ditetapkan server; [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-05](security-requirements.md#sr-05) — Kepemilikan objek dan batas target; [SR-08](security-requirements.md#sr-08) — Siklus hidup token reset/setup; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-23](security-requirements.md#sr-23) — Sesi sendiri dan pencabutan efektif; [SR-24](security-requirements.md#sr-24) — Penghapusan permanen dengan riwayat utuh. |
| DFD, risiko, STRIDE, permukaan | E4, P5, D1/D3/D4, TB1/TB2; [RISK-24](risk-matrix.md#risk-24), [TH-24](stride.md#th-24); [AS-14](attack-surface.md#as-14), [AS-18](attack-surface.md#as-18). |
| Verifikasi AC-24 — belum dijalankan | Hanya owner untuk target staf; staf baru nonaktif; username konfirmasi salah menolak penghapusan. Hapus staf menghapus sesi/token miliknya dan menulis audit atomik. Snapshot aktor tetap, actor_id/verified_by menjadi NULL; token target lain tetap sesuai expiry dengan created_by NULL. |

<a id="ac-25"></a>

## AC-25 — Mengubah atau menghapus produk saat transaksi berlangsung

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-18](use-cases.md#uc-18). |
| Hubungan ke use case | Mengancam UC-18: integritas produk/stok dan riwayat. |
| Pelaku | Pembeli/owner pemanggil rute staf atau staf pemicu konflik produk. |
| Tujuan penyalahgunaan | Mengubah stok tanpa hak atau merusak pesanan dengan menghapus sumber data. |
| Prasyarat | Produk memiliki item keranjang dan pesanan aktif. |
| Langkah serangan | 1. Coba ubah/hapus produk sebagai pembeli/owner. 2. Kirim stok/harga negatif. 3. Sebagai staf, hapus produk saat checkout/pengembalian stok berjalan. 4. Uji kegagalan commit. |
| Dampak | Stok tidak sah, pesanan kehilangan detail, atau database/file tidak konsisten. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-11](security-requirements.md#sr-11) — Query terparameter; [SR-12](security-requirements.md#sr-12) — Validasi/re-encode upload; [SR-15](security-requirements.md#sr-15) — Transaksi dan stok; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-24](security-requirements.md#sr-24) — Penghapusan permanen dengan riwayat utuh. |
| DFD, risiko, STRIDE, permukaan | E3, P6/P3/P4/P7, D2/D3/D4/D5, TB1/TB2; [RISK-25](risk-matrix.md#risk-25), [TH-25](stride.md#th-25); [AS-15](attack-surface.md#as-15), [AS-18](attack-surface.md#as-18), [AS-19](attack-surface.md#as-19). |
| Verifikasi AC-25 — belum dijalankan | Role salah ditolak; stok/harga nonnegatif. Hapus produk tetap boleh, cart terkait hilang dan product_id pesanan NULL, snapshot utuh. Pengembalian stok melewati produk terhapus; foto dibersihkan setelah commit dan audit penghapusan tersimpan. |

<a id="ac-26"></a>

## AC-26 — Membaca statistik tanpa hak atau memperluas query agregasi

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-19](use-cases.md#uc-19). |
| Hubungan ke use case | Mengancam UC-19: kerahasiaan/kebenaran agregat. |
| Pelaku | Pembeli/staf atau pengguna pengubah parameter statistik. |
| Tujuan penyalahgunaan | Melihat omzet tanpa hak atau menghabiskan sumber daya dengan periode/query bebas. |
| Prasyarat | Rute owner/statistik dapat diminta langsung. |
| Langkah serangan | 1. Akses dengan pembeli/staf. 2. Kirim periode selain 7/30 dan parameter SQL/sort tidak valid. 3. Bandingkan agregat pada pergantian hari dan sesudah aksi selesai diulang. |
| Dampak | Kebocoran informasi usaha, beban query, atau statistik menyesatkan. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-11](security-requirements.md#sr-11) — Query terparameter; [SR-16](security-requirements.md#sr-16) — Status dan tenggat pesanan; [SR-22](security-requirements.md#sr-22) — Paginasi/filter dan agregasi terbatas. |
| DFD, risiko, STRIDE, permukaan | E2/E3, P6, D3, TB1/TB2; [RISK-26](risk-matrix.md#risk-26), [TH-26](stride.md#th-26); [AS-16](attack-surface.md#as-16), [AS-18](attack-surface.md#as-18). |
| Verifikasi AC-26 — belum dijalankan | Role salah ditolak; periode dibatasi 7/30. Perhitungan kalender UTC+7 termasuk hari ini, hari kosong nol, jumlah dari created_at dan omzet selesai dari completed_at tanpa ongkir. Query tidak menerima SQL mentah. |

<a id="ac-27"></a>

## AC-27 — Menghapus jejak, memalsukan audit, atau membocorkan rahasia melalui log

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-16](use-cases.md#uc-16), [UC-17](use-cases.md#uc-17), [UC-20](use-cases.md#uc-20). |
| Hubungan ke use case | Mengancam UC-16: batas administrasi pembeli; UC-17: batas administrasi dan riwayat staf; UC-20: keutuhan dan kerahasiaan audit. |
| Pelaku | Pengguna berbahaya, staf, atau pihak dengan akses penyimpanan di luar aplikasi. |
| Tujuan penyalahgunaan | Menyangkal aksi, mengubah riwayat, atau membaca token/kredensial dari log. |
| Prasyarat | Aksi bisnis wajib diaudit; owner dapat membaca audit dan FK aktor bisa menjadi NULL setelah hapus staf. |
| Langkah serangan | 1. Coba edit/hapus audit melalui HTTP. 2. Sisipkan metadata/aktor palsu dan teks aktif. 3. Simulasikan kegagalan audit saat perubahan bisnis. 4. Periksa log dan hapus staf aktor. |
| Dampak | Akuntabilitas hilang dan data rahasia dapat digunakan mengambil alih akun. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-10](security-requirements.md#sr-10) — Output escaping; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-19](security-requirements.md#sr-19) — Konfigurasi/platform aman; [SR-22](security-requirements.md#sr-22) — Paginasi/filter dan agregasi terbatas; [SR-24](security-requirements.md#sr-24) — Penghapusan permanen dengan riwayat utuh. |
| DFD, risiko, STRIDE, permukaan | E3/E4, P1/P3/P4/P5/P6/P7/P8, D4, TB1/TB2; [RISK-27](risk-matrix.md#risk-27), [TH-27](stride.md#th-27); [AS-13](attack-surface.md#as-13), [AS-14](attack-surface.md#as-14), [AS-16](attack-surface.md#as-16), [AS-18](attack-surface.md#as-18). |
| Verifikasi AC-27 — belum dijalankan | Audit hanya tambah; daftar/detail dibaca owner dengan 20 peristiwa per halaman, filter tervalidasi dan batas hari WIB yang inklusif. Aktor dari server, metadata tampilan whitelist per aksi dan escaping; rollback bila audit wajib gagal. Tidak ada rahasia/pengenal sesi. FK NULL tidak menghapus snapshot. Catat bahwa akses DB langsung tidak dijamin tahan ubah oleh desain ini. |

<a id="ac-28"></a>

## AC-28 — Mengalihkan QRIS atau mencampur versi pengaturan

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-11](use-cases.md#uc-11), [UC-21](use-cases.md#uc-21). |
| Hubungan ke use case | Mengancam UC-11: integritas pembuatan pesanan/stok; UC-21: integritas pengaturan pembayaran. |
| Pelaku | Staf/pembeli tanpa kewenangan, atau pemicu request paralel pada akun owner. |
| Tujuan penyalahgunaan | Mengganti tujuan pembayaran atau mengubah instruksi pesanan lama. |
| Prasyarat | Pengaturan ongkir/QRIS dapat diganti owner; checkout dapat berjalan bersamaan. |
| Langkah serangan | 1. Coba PATCH pengaturan dan pratinjau dengan role salah. 2. Kirim tarif tak valid atau QRIS baru saat checkout berjalan. 3. Hapus/timpa file QRIS lama atau simulasi gagal commit. |
| Dampak | Dana diarahkan keliru, total berbeda, atau QRIS pesanan lama hilang. |
| Mitigasi rancangan | [SR-04](security-requirements.md#sr-04) — Otorisasi role; [SR-09](security-requirements.md#sr-09) — CSRF; [SR-12](security-requirements.md#sr-12) — Validasi/re-encode upload; [SR-14](security-requirements.md#sr-14) — Perhitungan/snapshot checkout; [SR-17](security-requirements.md#sr-17) — Pengaturan ongkir/QRIS konsisten; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-24](security-requirements.md#sr-24) — Penghapusan permanen dengan riwayat utuh. |
| DFD, risiko, STRIDE, permukaan | E3/E4, P3/P8, D3/D4/D5/D6, TB1/TB2; [RISK-28](risk-matrix.md#risk-28), [TH-28](stride.md#th-28); [AS-09](attack-surface.md#as-09), [AS-17](attack-surface.md#as-17), [AS-19](attack-surface.md#as-19). |
| Verifikasi AC-28 — belum dijalankan | Hanya owner mengubah dan melihat pratinjau pengaturan; ongkir rupiah bulat Rp0–Rp1.000.000 (termasuk uji Rp1.000.001 ditolak) dan upload valid. Checkout memperoleh satu versi konsisten. Referensi/file QRIS lama tetap untuk pesanan lama; settings.updated atomik dan unggahan baru tak dirujuk dibersihkan saat rollback. Simulasi hasil commit tidak pasti tidak menghapus file yang mungkin sudah dirujuk. |

<a id="ac-29"></a>

## AC-29 — Menghentikan atau mengulang scheduler dan salah membersihkan data

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-22](use-cases.md#uc-22). |
| Hubungan ke use case | Mengancam UC-22: konsistensi kedaluwarsa/pembersihan. |
| Pelaku | Pihak dengan akses runtime atau pemicu beban; kegagalan proses adalah kondisi pendukung. |
| Tujuan penyalahgunaan | Mempertahankan stok tertahan, menggandakan pembatalan, atau menghapus sesi/data yang masih diperlukan. |
| Prasyarat | P7 berjalan sebagai proses kedua dalam container app; tugas menyentuh data status/waktu. |
| Langkah serangan | 1. Hentikan proses pada lingkungan uji. 2. Jalankan tugas yang sama berulang/bersamaan. 3. Uji sesi dekat batas aktif dan token dekat expiry. 4. Amati audit dan stok. |
| Dampak | Pesanan tidak kedaluwarsa, stok ganda, sesi aktif hilang, atau bukti operasi hilang. |
| Mitigasi rancangan | [SR-15](security-requirements.md#sr-15) — Transaksi dan stok; [SR-16](security-requirements.md#sr-16) — Status dan tenggat pesanan; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data; [SR-19](security-requirements.md#sr-19) — Konfigurasi/platform aman; [SR-21](security-requirements.md#sr-21) — Scheduler dan pembersihan; [SR-24](security-requirements.md#sr-24) — Penghapusan permanen dengan riwayat utuh. |
| DFD, risiko, STRIDE, permukaan | P7, D1/D2/D3/D4, TB2; [RISK-29](risk-matrix.md#risk-29), [TH-29](stride.md#th-29); [AS-18](attack-surface.md#as-18), [AS-20](attack-surface.md#as-20), [AS-21](attack-surface.md#as-21). |
| Verifikasi AC-29 — belum dijalankan | Supervisord memulai ulang proses; pengulangan tidak menggandakan efek; hanya pesanan sesuai status/tenggat yang dibatalkan. Pembersihan sesi tidak aktif 30 hari berbeda dari timeout 120 menit; token expired ditarget tanpa menghapus riwayat bisnis. |

<a id="ac-30"></a>

## AC-30 — Mengekspos konfigurasi, antarmuka internal, atau dependensi rentan

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-02](use-cases.md#uc-02), [UC-11](use-cases.md#uc-11), [UC-21](use-cases.md#uc-21). |
| Hubungan ke use case | Mengancam UC-02: identitas saat masuk; UC-11: integritas pembuatan pesanan/stok; UC-21: integritas pengaturan pembayaran. |
| Pelaku | Pengunjung, pihak yang mendapat artefak konfigurasi, atau pihak yang menguasai jalur HTTP edge–origin. |
| Tujuan penyalahgunaan | Mengambil rahasia, mengakses penyimpanan langsung, atau mengeksploitasi komponen platform. |
| Prasyarat | Aplikasi berjalan pada Docker Compose dengan Nginx, app, MySQL, volume, dan dependensi PHP. |
| Langkah serangan | 1. Periksa respons galat, jalur konfigurasi, dan artefak yang dibagikan menggunakan nilai uji. 2. Tinjau keterjangkauan MySQL/volume dari luar boundary. 3. Tinjau hasil audit dependensi pada revisi yang dinilai. 4. Coba memicu deployment dari commit atau pull request tanpa mempublikasikan GitHub Release, gunakan host SSH dengan key berbeda, image yang tidak sesuai digest, atau kredensial deploy yang bocor; kendali Docker berarti kendali host. 5. Coba bypass WAF melalui IP origin, hostname lain, atau header origin palsu; tinjau paparan password/cookie/token pada HTTP edge–origin. |
| Dampak | Kebocoran rahasia, akses seluruh data, eksekusi kode, atau layanan berhenti. |
| Mitigasi rancangan | [SR-19](security-requirements.md#sr-19) — Konfigurasi/platform aman; [SR-20](security-requirements.md#sr-20) — Audit dependensi; [SR-11](security-requirements.md#sr-11) — Query terparameter; [SR-18](security-requirements.md#sr-18) — Audit atomik dan minimisasi data. |
| DFD, risiko, STRIDE, permukaan | E6, P1–P8, D1–D6, TB1/TB2/TB3; [RISK-30](risk-matrix.md#risk-30), [TH-30](stride.md#th-30); [AS-01](attack-surface.md#as-01), [AS-18](attack-surface.md#as-18), [AS-19](attack-surface.md#as-19), [AS-21](attack-surface.md#as-21). |
| Verifikasi AC-30 — belum dijalankan | Konfigurasi staging memakai HTTPS browser–Cloudflare dan HTTP origin/debug mati; rahasia tidak terdistribusi/tercatat; penyimpanan hanya melalui jalur internal. Pastikan commit dan pull request tanpa GitHub Release tidak memicu workflow, dan publikasi GitHub Release memicu pemeriksaan serta deployment hanya bila ketiganya sukses. Periksa kegagalan SSH saat host key berbeda, digest image yang dipakai, image tanpa environment/upload, serta penghapusan token registry sementara. Tinjau hasil job Semgrep dan audit Composer pada workflow GitHub Actions untuk revisi terkait, lalu triase temuan dengan bug bar. Pastikan app staging berjalan sebagai `www-data`, volume storage/cache dapat ditulis setelah pergantian image, dan npm 11.10 atau lebih baru memakai `min-release-age=7`. Pastikan kegagalan job test, Semgrep, atau audit mencegah job deployment berjalan, dan hasil pemeriksaan tersedia sebagai artifact tanpa commit otomatis ke repository. Uji peer/host/header origin salah, pemulihan IP/protokol serta bypass cache data pribadi. Periksa log Cloudflare untuk URL reset/payload sensitif. HTTP edge–origin tetap risiko yang belum ditutup; pemindaian statis dan pengujian lokal tidak membuktikan WAF/konfigurasi VPS memenuhi rancangan. |

<a id="ac-31"></a>

## AC-31 — Menyalahgunakan seed owner atau kredensial setup

| Bagian | Skenario |
| --- | --- |
| Use case sasaran | [UC-23](use-cases.md#uc-23). |
| Hubungan ke use case | Mengancam UC-23: kewenangan inisialisasi owner, kerahasiaan kredensial awal, dan pemeliharaan akun saat seed dijalankan ulang. |
| Pelaku | Pengunjung pencari endpoint setup, pemegang konfigurasi bocor, atau operator runtime yang menyalahgunakan seeder. |
| Tujuan penyalahgunaan | Membuat owner tanpa hak, memakai kredensial bawaan/bocor, mereset owner melalui seed ulang, atau mempromosikan akun lain lewat benturan username. |
| Prasyarat | Seeder owner tersedia pada runtime; environment dan database uji dapat divariasikan oleh penguji yang berwenang. |
| Langkah serangan | 1. Coba memicu seed melalui HTTP dengan semua role. 2. Jalankan seed dengan environment kosong, password 9/129 karakter, atau username akun pembeli/staf yang sudah ada. 3. Seed ulang dengan kredensial berbeda ketika owner sudah ada. 4. Jalankan dua seed bersamaan. 5. Periksa kode, stdout/stderr, log dan audit untuk kredensial; simulasikan kegagalan audit. |
| Dampak | Eskalasi menjadi owner, pengambilalihan akun, perubahan QRIS/administrasi staf, atau kebocoran kredensial awal. |
| Mitigasi rancangan | [SR-27](security-requirements.md#sr-27) — Seeder internal, validasi, inisialisasi satu kali dan audit atomik; [SR-07](security-requirements.md#sr-07) — Batas password dan Argon2id; [SR-11](security-requirements.md#sr-11) — Query terparameter; [SR-18](security-requirements.md#sr-18) — Audit tanpa rahasia; [SR-19](security-requirements.md#sr-19) — Pembatasan runtime dan rahasia environment. |
| DFD, risiko, STRIDE, permukaan | E5, P5, D1/D4/D6, TB2; jalur runtime di dalam TB1; [RISK-31](risk-matrix.md#risk-31), [TH-31](stride.md#th-31); [AS-21](attack-surface.md#as-21), [AS-22](attack-surface.md#as-22). |
| Verifikasi AC-31 | Tidak ada endpoint HTTP seed. Environment tidak lengkap/input tidak valid tidak membuat akun parsial; password 10/128 memenuhi aturan panjang bila input lain valid dan tersimpan sebagai Argon2id. Seed ulang mempertahankan owner; benturan username tidak mengubah role/password akun lain. Seed bersamaan paling banyak membuat satu owner awal. Akun dan `owner.seeded` atomik; tidak ada rahasia pada keluaran/log/kode. Audit sistem tidak membuktikan identitas orang pemegang akses runtime dan tidak melindungi dari perubahan DB langsung. |

## Diagram hubungan use case–abuse case

Diagram di bawah memetakan hubungan utama per kelompok agar mudah dibaca (bukan diagram UML formal). Panah **mengancam** menunjuk ke use case yang disalahgunakan, sedangkan panah **memitigasi** menunjuk ke abuse case yang ditangani oleh SR terkait. Daftar lengkapnya ada di matriks keterlacakan di README.

### Akun dan sesi

```mermaid
flowchart LR
    A1["AC-01: manipulasi role"] -->|mengancam| U1["UC-01: registrasi"]
    A3["AC-03: tebakan kredensial"] -->|mengancam| U2["UC-02: login"]
    A10["AC-10: sesi asing atau hidup kembali"] -->|mengancam| U7["UC-07: kelola sesi sendiri"]
    A11["AC-11: penyalahgunaan token"] -->|mengancam| U8["UC-08: reset atau setup"]
    A31["AC-31: penyalahgunaan seed owner"] -->|mengancam| U23["UC-23: seed owner pertama"]
    S1["SR-01: role dari server"] -->|memitigasi| A1
    S2["SR-02: kontrol login"] -->|memitigasi| A3
    S23["SR-23: pencabutan sesi efektif"] -->|memitigasi| A10
    S8["SR-08: token sekali pakai"] -->|memitigasi| A11
    S27["SR-27: seeder internal tanpa penimpaan"] -->|memitigasi| A31
```

### Pembelian dan pembayaran

```mermaid
flowchart LR
    A13["AC-13: keranjang lintas akun"] -->|mengancam| U10["UC-10: keranjang sendiri"]
    A14["AC-14: harga atau ongkir palsu"] -->|mengancam| U11["UC-11: checkout"]
    A15["AC-15: race stok"] -->|mengancam| U11
    A17["AC-17: akses pesanan asing"] -->|mengancam| U12["UC-12: riwayat sendiri"]
    A19["AC-19: bukti bayar palsu"] -->|mengancam| U13["UC-13: unggah bukti"]
    A19 -->|mengancam| U14["UC-14: verifikasi staf"]
    S5["SR-05: pemeriksaan pemilik"] -->|memitigasi| A13
    S14["SR-14: hitung ulang server"] -->|memitigasi| A14
    S15["SR-15: transaksi stok"] -->|memitigasi| A15
    S13["SR-13: otorisasi file"] -->|memitigasi| A17
    S26["SR-26: verifikasi manual"] -->|memitigasi sebagian| A19
```

### Administrasi, pengaturan, dan proses internal

```mermaid
flowchart LR
    A23["AC-23: target administrasi salah"] -->|mengancam| U16["UC-16: administrasi pembeli"]
    A24["AC-24: penyalahgunaan akun staf"] -->|mengancam| U17["UC-17: administrasi staf"]
    A25["AC-25: penghapusan merusak transaksi"] -->|mengancam| U18["UC-18: produk dan stok"]
    A27["AC-27: hapus atau bocorkan audit"] -->|mengancam| U20["UC-20: baca audit"]
    A28["AC-28: ubah QRIS tanpa hak"] -->|mengancam| U21["UC-21: pengaturan warung"]
    A29["AC-29: scheduler gagal atau berulang"] -->|mengancam| U22["UC-22: kedaluwarsa otomatis"]
    S5["SR-05: batas target"] -->|memitigasi| A23
    S5 -->|memitigasi| A24
    S24["SR-24: riwayat saat penghapusan"] -->|memitigasi| A25
    S18["SR-18: audit atomik"] -->|memitigasi| A27
    S17["SR-17: pengaturan konsisten"] -->|memitigasi| A28
    S21["SR-21: scheduler terawasi"] -->|memitigasi| A29
```
