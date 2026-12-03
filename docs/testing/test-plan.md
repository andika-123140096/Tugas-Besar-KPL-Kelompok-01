# Security Test Plan Warung Komok

## Tujuan

Memverifikasi bahwa kontrol yang dirancang untuk Warung Komok diterapkan pada aplikasi, mengidentifikasi cacat sebelum demo, dan menyediakan bukti yang dapat ditelusuri ke UC, AC, SR, risiko, ancaman, serta attack surface. Dokumen ini adalah rencana; keberadaan kriteria bukan klaim bahwa kontrol sudah lulus.

## Cakupan

- Pengujian fungsional keamanan untuk seluruh [SR-01–SR-27](../security/security-requirements.md#persyaratan-terukur), termasuk autentikasi, otorisasi, validasi, sesi, file, checkout, pembayaran manual, audit, scheduler, konfigurasi, dependensi, limiter, dan seed owner.
- Minimal 27 test case pada [test-cases.md](test-cases.md), dibagi ke perspektif positif, negatif, skenario dunia nyata, dan kondisi batas.
- Pengujian manual berbantuan browser/HTTP client, pemeriksaan state database dan file uji, fuzzing sederhana pada minimal dua input, serta DAST OWASP ZAP pada aplikasi lokal dan staging yang disetujui.
- ZAP: baseline/spider dan active scan pada lingkungan lokal serta origin staging yang ditetapkan. Active scan staging wajib mengikuti batas cakupan, jendela uji, dan kontrol pemulihan pada bagian Lingkungan. Alert wajib ditinjau manual dan dicatat sebagai valid, false positive, atau perlu triase.
- Pemeriksaan keluaran CI yang relevan: PHPUnit, Composer audit, dan Semgrep. Hasil alat bukan pengganti uji alur bisnis/otorisasi.

## Di luar cakupan

- Pengujian terhadap sistem, domain, atau infrastruktur pihak lain tanpa izin; pengujian produksi; beban/DoS skala besar.
- Transaksi pembayaran atau pengiriman uang sungguhan. Bukti pembayaran seluruhnya data sintetis.
- Menganggap upload gambar, hasil ZAP, WAF, atau HTTPS sebagai bukti bahwa transaksi pembayaran benar-benar terjadi.
- Memutuskan sendiri detail yang masih menjadi gap spesifikasi, termasuk batas limiter upload/checkout, rincian upload non-QRIS, aturan race pada tenggat pembayaran, parameter biaya Argon2id, prosedur konfirmasi identitas untuk penyerahan link, dan residual transport staging.

## Lingkungan

1. Lingkungan utama: aplikasi lokal melalui Docker Compose, database dan file terisolasi, memakai konfigurasi uji serta data sintetis.
2. Reset database dan storage privat dilakukan sebelum rangkaian uji yang mengubah state. Catat revisi aplikasi, konfigurasi (tanpa nilai rahasia), versi runtime, dan URL lokal.
3. Target active scan staging dibatasi pada origin `https://warung-komok-staging.hengker.tech`. Jangan mengikuti redirect atau memindai host lain, production, maupun layanan pihak ketiga.
4. Active scan staging wajib dijadwalkan pada jendela uji yang disetujui pemilik/operator dan dikoordinasikan dengan pihak yang memantau layanan. Sebelum mulai, pastikan data uji sintetis, akun uji khusus, pemulihan database/storage tersedia, serta konfigurasi cakupan, kekuatan, laju, konkurensi, dan batas durasi dicatat. Nilai konfigurasi spesifik ditetapkan sebelum setiap run; dokumen ini tidak menetapkan angka yang belum disepakati.
5. Kecualikan aksi bisnis yang mengubah state, termasuk mutasi akun, pesanan, stok, pembayaran, perubahan password, logout, dan upload. Hentikan scan bila terjadi perubahan state tak terduga, lockout akun uji, lonjakan error/latensi, atau dampak layanan. Jangan menyimpan kredensial, cookie, token, atau data pribadi dalam plan maupun laporan; sanitasi bukti sebelum disimpan.
6. Pemeriksaan khusus Cloudflare/Nginx/HTTPS staging pada SR-19 memerlukan lingkungan staging dan otorisasi operator. Jika tidak tersedia, hasilnya `Belum diuji` atau `Terhalang`, bukan lulus dari pengujian lokal.

## Akun dan data uji

Buat akun khusus dengan password acak untuk pengujian; jangan menuliskan password, token aktif, atau kredensial lain dalam dokumen maupun bukti. Fixture berikut adalah identitas dan data sintetis untuk membedakan pelaku, bukan kredensial login:

| Alias | Role / identitas fixture | Data akun sintetis |
| --- | --- | --- |
| V | Pengunjung tanpa sesi | Tidak ada akun atau cookie autentikasi. |
| PB-A | Pembeli A | `uji.pembeli.a`, Pembeli Uji A, `081234560101` |
| PB-B | Pembeli B | `uji.pembeli.b`, Pembeli Uji B, `081234560102` |
| ST-A | Staf A | `uji.staf.a`, Staf Uji A, `081234560201` |
| ST-B | Staf B | `uji.staf.b`, Staf Uji B, `081234560202` |
| OW | Owner | `uji.owner`, Owner Uji, `081234560301` |
| OP | Operator setup | Identitas operator runtime uji; bukan role aplikasi dan tidak memiliki akun endpoint HTTP. |

Siapkan data bisnis sintetis berikut dan reset state sebelum rangkaian yang mengubahnya:

| Alias | Data uji |
| --- | --- |
| PR-01 | Kopi Uji, Rp10.000, stok 5. |
| PR-02 | Roti Uji, Rp15.000, stok 1 untuk uji persaingan checkout. |
| PR-03 | Produk Hapus Uji, Rp7.000, stok 3 untuk uji penghapusan dan riwayat. |
| ADR-A | Way Huwi; `Jl. Pulau Damar, Gg. Melati No. 12, RT 003/RW 002`; patokan `Pagar hijau`; pemetaan yang diharapkan: Jati Agung, Lampung Selatan, Lampung, Indonesia. |
| ADR-TIDAK-LAYAN | Jatimulyo, hanya untuk memastikan wilayah di luar daftar layanan ditolak. |
| ORD-A | Pesanan PB-A dengan PR-01, satu unit; ongkir uji Rp5.000; status/tenggat diatur sesuai skenario. |
| ORD-B | Pesanan PB-B dengan PR-01, satu unit; digunakan untuk uji batas kepemilikan lintas akun. |
| FILE-OK | PNG dan JPEG sintetis yang dapat didekode, masing-masing di bawah 2 MiB; QRIS uji maksimum 2048 × 2048 piksel. |
| FILE-BATAS / FILE-LEBIH | Gambar sintetis tepat 2 MiB dan lebih dari 2 MiB untuk menguji batas upload. |
| FILE-INVALID | File sintetis rusak atau isi yang tidak cocok dengan ekstensi/MIME, tanpa payload aktif. |
| INPUT-ESCAPE | Teks literal `<b>uji-escape</b>` untuk memeriksa escaping sebagai teks. |
| INPUT-QUERY | Nilai pencarian literal `kopi%_uji` dan parameter halaman `abc` untuk memeriksa perlakuan sebagai data/validasi. |

Untuk menguji data turunan alamat, kirim nilai kecamatan/kabupaten palsu `Tanjung Senang/Bandar Lampung` bersama pilihan Way Huwi; hasil yang diharapkan tetap mengikuti pemetaan ADR-A.

Untuk uji password, token, cookie, dan CSRF, buat nilai acak/sekali pakai saat eksekusi dan jangan menyimpannya pada dokumen atau artefak. Gunakan password dengan panjang 9, 10, 128, dan 129 karakter untuk batas yang ditentukan; rujuk akun dengan alias di atas. Atur fixture pesanan ke status dan waktu sebelum, tepat pada, atau setelah `expires_at` sesuai TC. Gunakan akun/data terpisah untuk lockout, sesi multi-perangkat, token reset, transaksi bersamaan, penghapusan, dan scheduler. Seluruh identitas, alamat, berkas, dan transaksi harus sintetis; jangan gunakan data pengguna nyata.

## Jenis uji dan alat

| Jenis | Cara / alat |
| --- | --- |
| Positif dan alur sah | Browser, HTTP client (mis. curl/Postman), PHPUnit, pemeriksaan state hasil. |
| Negatif/otorisasi | Browser dan HTTP client; variasikan role, kepemilikan, CSRF, token, status, serta file target dengan data uji. |
| Dunia nyata / integrasi | Alur pembeli–staf–owner, beberapa sesi, checkout, status pesanan, scheduler, audit, dan konfigurasi. |
| Kondisi batas / fuzzing | Kasus panjang minimum/maksimum, batas ukuran/dimensi, angka negatif/desimal, tipe data salah, karakter khusus dan input sangat panjang. Fuzzing dibatasi pada dua input atau lebih di lingkungan lokal. |
| DAST | OWASP ZAP baseline/spider lalu active scan lokal dan staging. Active scan staging hanya pada origin yang ditetapkan, dalam jendela uji yang disetujui, dengan akun/data sintetis, aksi mutasi dikecualikan, serta batas run dan prosedur stop/pemulihan yang dicatat. Simpan laporan tersanitasi dan versi konfigurasi; triase setiap alert secara manual. |
| Otomatis / supply chain | PHPUnit pada workflow; `composer audit --locked`; Semgrep; verifikasi metadata run dan revisi. NPM policy diverifikasi terpisah sesuai SR-20. |

## Kriteria lulus

- Hasil aktual memenuhi expected result pada masing-masing test case dan tidak ada perubahan data/file yang tidak diizinkan.
- Setiap SR memiliki setidaknya satu test case yang dieksekusi dan bukti yang dapat ditelusuri sebelum SR dinyatakan terverifikasi. Status `Belum diuji` dan `Terhalang` bukan lulus.
- Fuzzing tidak menimbulkan perubahan tidak sah, kebocoran rahasia/data lintas akun, atau error yang mengekspos detail sensitif. Catat respons dan state; jangan simpulkan aman hanya dari HTTP 4xx.
- Alert ZAP ditinjau manual; temuan valid dicatat sesuai [bug bar](../security/bug-bar.md), lengkap dengan reproduksi aman, dampak, severity, status, dan uji ulang.
- Sebelum demo/rilis: tidak ada temuan Critical/High terbuka atau belum ditriase; penundaan Medium/Low memiliki alasan, penanggung jawab bernama, target, penerimaan risiko, dan peninjauan sesuai bug bar. Semua gap yang memengaruhi hasil akhir tetap dinyatakan terbuka sampai diputuskan.

## Jadwal pelaksanaan

Urutan kerja dalam Minggu 4; tanggal aktual diisi oleh kelompok saat eksekusi.

| Tahap | Aktivitas | Keluaran |
| --- | --- | --- |
| 1 | Bekukan fitur; siapkan aplikasi lokal, data sintetis, akun uji, dan reset state. | Revisi/build dan konfigurasi uji tercatat. |
| 2 | Jalankan PHPUnit/CI dan uji positif serta validasi input. | Hasil otomatis dan test log. |
| 3 | Jalankan uji negatif, otorisasi, sesi, audit, serta dua atau lebih fuzz input. | Request/response, state, screenshot/log yang disanitasi. |
| 4 | Jalankan ZAP baseline/spider dan active scan lokal serta staging sesuai batas lingkungan; verifikasi alert satu per satu. | Laporan ZAP tersanitasi dan triase. |
| 5 | Uji ulang perbaikan, hitung metrik, periksa bug bar, siapkan demo. | Test log final dan ringkasan status. |

## Pembagian penguji

Nama tidak ditentukan dalam baseline ini. Kelompok menetapkan dan mengisi nama sebelum eksekusi; pelaksana sebaiknya berbeda dari peninjau temuan berisiko tinggi.

| Tanggung jawab | Penanggung jawab |
| --- | --- |
| Menjalankan test case aplikasi dan merekam bukti | Belum ditetapkan kelompok |
| Menjalankan ZAP dan melakukan verifikasi manual alert | Belum ditetapkan kelompok |
| Meninjau temuan, severity, dan bug bar | Belum ditetapkan kelompok |
| Memperbaiki cacat serta menyiapkan uji ulang | Belum ditetapkan kelompok |

## Pelaporan

Isi [test-log.md](test-log.md) untuk setiap eksekusi: tanggal/waktu, penguji, revisi, lingkungan, input sintetis, hasil harapan/aktual, status, bukti, serta temuan terkait. Simpan artefak di `docs/evidence/` dan sanitasi cookie, token, password, alamat, serta data pribadi sebelum commit.