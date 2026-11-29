# Security Test Plan Warung Komok

## Tujuan

Memverifikasi bahwa kontrol yang dirancang untuk Warung Komok diterapkan pada aplikasi, mengidentifikasi cacat sebelum demo, dan menyediakan bukti yang dapat ditelusuri ke UC, AC, SR, risiko, ancaman, serta attack surface. Dokumen ini adalah rencana; keberadaan kriteria bukan klaim bahwa kontrol sudah lulus.

## Cakupan

- Pengujian fungsional keamanan untuk seluruh [SR-01–SR-27](../security/security-requirements.md#persyaratan-terukur), termasuk autentikasi, otorisasi, validasi, sesi, file, checkout, pembayaran manual, audit, scheduler, konfigurasi, dependensi, limiter, dan seed owner.
- Minimal 27 test case pada [test-cases.md](test-cases.md), dibagi ke perspektif positif, negatif, skenario dunia nyata, dan kondisi batas.
- Pengujian manual berbantuan browser/HTTP client, pemeriksaan state database dan file uji, fuzzing sederhana pada minimal dua input, serta DAST OWASP ZAP pada aplikasi lokal.
- ZAP: baseline/spider dan active scan. Alert wajib ditinjau manual dan dicatat sebagai valid, false positive, atau perlu triase.
- Pemeriksaan keluaran CI yang relevan: PHPUnit, Composer audit, dan Semgrep. Hasil alat bukan pengganti uji alur bisnis/otorisasi.

## Di luar cakupan

- Pengujian terhadap sistem, domain, atau infrastruktur pihak lain tanpa izin; pengujian produksi; beban/DoS skala besar.
- Transaksi pembayaran atau pengiriman uang sungguhan. Bukti pembayaran seluruhnya data sintetis.
- Menganggap upload gambar, hasil ZAP, WAF, atau HTTPS sebagai bukti bahwa transaksi pembayaran benar-benar terjadi.
- Memutuskan sendiri detail yang masih menjadi gap spesifikasi, termasuk batas limiter upload/checkout, rincian upload non-QRIS, aturan race pada tenggat pembayaran, parameter biaya Argon2id, prosedur konfirmasi identitas untuk penyerahan link, dan residual transport staging.

## Lingkungan

1. Lingkungan utama: aplikasi lokal melalui Docker Compose, database dan file terisolasi, memakai konfigurasi uji serta data sintetis.
2. Reset database dan storage privat dilakukan sebelum rangkaian uji yang mengubah state. Catat revisi aplikasi, konfigurasi (tanpa nilai rahasia), versi runtime, dan URL lokal.
3. ZAP active scan hanya diarahkan ke origin lokal aplikasi yang diotorisasi, dengan data uji dan database yang dapat dipulihkan. Jangan arahkan scan ke domain publik atau staging tanpa persetujuan eksplisit dan jendela uji yang disetujui.
4. Pemeriksaan khusus Cloudflare/Nginx/HTTPS staging pada SR-19 memerlukan lingkungan staging dan otorisasi operator. Jika tidak tersedia, hasilnya `Belum diuji` atau `Terhalang`, bukan lulus dari pengujian lokal.

## Akun dan data uji

Buat akun khusus dan password acak untuk pengujian; jangan menuliskan kredensialnya dalam dokumen atau bukti. Siapkan:

- pengunjung tanpa sesi;
- dua pembeli (A dan B), untuk pengujian kepemilikan lintas akun;
- dua staf (A dan B), termasuk akun yang belum menyelesaikan setup bila alur tersedia;
- satu owner;
- produk dengan stok cukup, stok satu unit, dan produk yang dapat dihapus; pesanan pada status yang diperlukan; file JPEG/PNG sintetis; serta nilai pengaturan uji.

Gunakan akun/data terpisah untuk menguji lockout, sesi multi-perangkat, reset token, transaksi bersamaan, penghapusan, dan scheduler. Hindari data pengguna nyata.

## Jenis uji dan alat

| Jenis | Cara / alat |
| --- | --- |
| Positif dan alur sah | Browser, HTTP client (mis. curl/Postman), PHPUnit, pemeriksaan state hasil. |
| Negatif/otorisasi | Browser dan HTTP client; variasikan role, kepemilikan, CSRF, token, status, serta file target dengan data uji. |
| Dunia nyata / integrasi | Alur pembeli–staf–owner, beberapa sesi, checkout, status pesanan, scheduler, audit, dan konfigurasi. |
| Kondisi batas / fuzzing | Kasus panjang minimum/maksimum, batas ukuran/dimensi, angka negatif/desimal, tipe data salah, karakter khusus dan input sangat panjang. Fuzzing dibatasi pada dua input atau lebih di lingkungan lokal. |
| DAST | OWASP ZAP baseline/spider lalu active scan pada URL lokal. Simpan laporan dan versi konfigurasi; triase setiap alert secara manual. |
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
| 4 | Jalankan ZAP baseline/spider dan active scan lokal; verifikasi alert satu per satu. | Laporan ZAP dan triase. |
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