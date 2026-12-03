# Security Test Plan Warung Komok

## Tujuan

Memastikan semua kontrol keamanan yang dirancang di Warung Komok benar-benar berjalan di aplikasi, mencari bug sebelum demo, dan menyiapkan bukti uji yang nyambung ke UC, AC, SR, risiko, ancaman STRIDE, serta attack surface. Dokumen ini adalah rencana pengujian, bukan pernyataan bahwa semua kontrol sudah lulus.

## Cakupan

- Pengujian fungsional keamanan untuk seluruh [SR-01–SR-27](../security/security-requirements.md#persyaratan-terukur): autentikasi, otorisasi, validasi input, sesi, upload/penyajian file, checkout, verifikasi bayar manual, audit log, scheduler, konfigurasi, dependensi, rate limiter, dan seed owner.
- Minimal 27 test case di [test-cases.md](test-cases.md) yang mencakup skenario positif, negatif, dunia nyata, dan kondisi batas.
- Pengujian manual lewat browser atau HTTP client, pengecekan langsung isi database dan file di storage, fuzzing sederhana minimal pada dua input, serta DAST OWASP ZAP di lingkungan lokal dan staging yang diizinkan.
- Untuk ZAP: jalankan active scan (dengan spider/baseline internal ZAP) di lokal maupun origin staging yang ditentukan. Active scan di staging harus mengikuti batasan cakupan, jadwal uji, dan prosedur pemulihan di bagian Lingkungan. Setiap alert ZAP wajib dicek manual dan ditandai apakah `VALID`, `FALSE POSITIVE`, atau `PENDING` (perlu triase).
- Pengecekan hasil CI: PHPUnit, `composer audit`, dan Semgrep. Meski begitu, hasil tool otomatis tidak menggantikan uji manual alur bisnis dan otorisasi.

## Di luar cakupan

- Menguji domain, sistem, atau infrastruktur pihak lain tanpa izin; menguji langsung di production; atau uji beban/DoS skala besar.
- Transaksi pembayaran atau transfer uang sungguhan (semua bukti bayar memakai gambar dummy).
- Menganggap file gambar yang valid, hasil ZAP bersih, WAF, atau HTTPS sebagai bukti transaksi pembayaran sah.
- Menentukan sendiri angka/aturan yang masih berstatus gap di spesifikasi (seperti batas limiter upload/checkout, detail upload non-QRIS, aturan race tenggat bayar, cost Argon2id, SOP konfirmasi identitas untuk link WhatsApp, dan risiko transport staging).

## Lingkungan

1. Lingkungan utama: aplikasi lokal via Docker Compose dengan database dan storage terisolasi, memakai konfigurasi uji dan data dummy.
2. Sebelum menjalankan rangkaian uji yang mengubah data, reset database dan storage privat terlebih dahulu. Catat revisi commit, konfigurasi uji (tanpa secret), versi runtime, dan URL lokal yang dipakai.
3. Target active scan staging hanya di origin `https://warung-komok-staging.hengker.tech`. Jangan mengikuti redirect keluar atau memindai host lain, production, maupun layanan pihak ketiga.
4. Active scan di staging harus dijalankan pada jadwal yang disetujui pemilik/operator dan dikoordinasikan terlebih dulu. Sebelum mulai, pastikan data dummy, akun uji khusus, dan backup untuk restore database/storage sudah siap, lalu catat konfigurasi cakupan, kekuatan scan, rate, konkurensi, dan batas durasinya.
5. Kecualikan rute aksi yang mengubah state penting (seperti mutasi akun, pesanan, stok, pembayaran, ganti password, logout, dan upload). Hentikan scan kalau muncul perubahan data tak terduga, akun uji terkunci, lonjakan error/latensi, atau gangguan layanan. Jangan menyimpan password, cookie, token, atau data pribadi asli di plan maupun laporan; sanitasi semua bukti sebelum disimpan.
6. Pengecekan khusus Cloudflare/Nginx/HTTPS staging pada SR-19 butuh akses lingkungan staging dan izin operator. Kalau tidak tersedia, catat statusnya sebagai `Belum diuji` atau `Terhalang`, bukan dianggap lulus dari tes lokal.

## Akun dan data uji

Buat akun uji khusus dengan password acak; jangan menulis password, token aktif, atau kredensial apa pun di dokumen maupun bukti. Alias di bawah hanya penanda peran dan data dummy selama pengujian:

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
| DAST | OWASP ZAP active scan (termasuk spider) lokal dan staging. Active scan staging hanya pada origin yang ditetapkan, dalam jendela uji yang disetujui, dengan akun/data sintetis, aksi mutasi dikecualikan, serta batas run dan prosedur stop/pemulihan yang dicatat. Simpan laporan tersanitasi dan versi konfigurasi; triase setiap alert secara manual. |
| Otomatis / supply chain | PHPUnit pada workflow; `composer audit --locked`; Semgrep; verifikasi metadata run dan revisi. NPM policy diverifikasi terpisah sesuai SR-20. |

## Kriteria lulus

- Hasil aktual sesuai dengan expected result di tiap test case, tanpa ada perubahan data atau file yang tidak diizinkan.
- Setiap SR punya minimal satu test case yang sudah dijalankan dan ada buktinya sebelum dinyatakan terverifikasi. Status `Belum diuji` dan `Terhalang` tidak dihitung lulus.
- Fuzzing tidak memicu perubahan data tak sah, kebocoran data lintas akun, atau pesan error yang membocorkan detail sensitif (cek juga state DB/file, jangan cuma lihat status HTTP 4xx).
- Semua alert ZAP dicek manual; temuan yang valid dicatat sesuai [bug bar](../security/bug-bar.md) lengkap dengan cara reproduksi aman, dampak, severity, status, dan hasil uji ulang.
- Syarat sebelum demo/rilis: tidak ada temuan Critical/High yang masih terbuka atau belum ditriase; penundaan Medium/Low punya alasan, penanggung jawab bernama, target waktu, persetujuan risiko, dan jadwal tinjau ulang. Gap yang memengaruhi hasil akhir tetap dicatat terbuka sampai ada keputusan.

## Jadwal pelaksanaan

Urutan kerja di Minggu 4 berdasarkan catatan eksekusi yang tersedia:

| Tahap | Aktivitas | Keluaran | Tanggal aktual |
| --- | --- | --- | --- |
| 1 | Bekukan fitur; siapkan aplikasi lokal, data dummy, akun uji, dan reset state. | Revisi/build dan konfigurasi uji tercatat. | 2026-11-30 |
| 2 | Jalankan PHPUnit/CI, uji positif, dan validasi input. | Hasil otomatis dan test log. | 2026-11-30 |
| 3 | Jalankan uji negatif, otorisasi, sesi, audit, serta minimal dua fuzz input. | Request/response, state, screenshot/log yang sudah disanitasi. | 2026-11-30 – 2026-12-01 |
| 4 | Jalankan ZAP active scan di staging; cek alert satu per satu. | Laporan ZAP active scan tersanitasi dan tabel verifikasi alert. | 2026-12-03 |
| 5 | Uji ulang perbaikan, hitung metrik, cek bug bar, siapkan demo. | Test log final, metrik, dan ringkasan status siap rilis. | 2026-12-03 |

## Pembagian penguji

Penanggung jawab diisi berdasarkan pembagian anggota Kelompok 01 yang telah menjalankan pengujian manual pada [manual-test-log-2026-12-01.md](../evidence/manual-test-log-2026-12-01.md), dengan pemisahan peran antara pengembang, penguji, dan peninjau temuan:

| Tanggung jawab | Penanggung jawab |
| --- | --- |
| Menjalankan test case aplikasi dan merekam bukti | Anggota Kelompok 01 sesuai pembagian TC: Andika Dinata (TC-01, TC-03, TC-07, TC-09, TC-19, TC-27), Ribka Hana Josephine Situmorang (TC-02, TC-04, TC-08, TC-18, TC-22, TC-23), Ariq Ramadhinov Ronny (TC-05, TC-10, TC-11, TC-20, TC-24), Ahmad Aufamahdi Salam (TC-06, TC-14, TC-15, TC-17, TC-25), Ibrahim Budi Satria (TC-12, TC-13, TC-16, TC-21, TC-26) |
| Menjalankan ZAP active scan dan verifikasi manual alert | Andika Dinata dan Ribka Hana Josephine Situmorang |
| Meninjau temuan, severity, dan bug bar | Ariq Ramadhinov Ronny dan Ibrahim Budi Satria |
| Memperbaiki bug dan menyiapkan uji ulang | Ahmad Aufamahdi Salam dan Andika Dinata |

## Pelaporan

Catat setiap pengujian di [test-log.md](test-log.md): tanggal/waktu, penguji, revisi, lingkungan, input uji, hasil harapan vs aktual, status, bukti, dan temuan jika ada. Simpan semua artefak bukti di `docs/evidence/` dan pastikan cookie, token, password, serta data pribadi sudah disanitasi sebelum di-commit.