# Metrik Pengujian Keamanan

## Cakupan test case terencana

| Perspektif | Jumlah | ID |
| --- | ---: | --- |
| Positif | 4 | TC-01, TC-03, TC-18, TC-20 |
| Negatif | 10 | TC-02, TC-04, TC-05, TC-08, TC-09, TC-10, TC-11, TC-13, TC-26, TC-27 |
| Skenario dunia nyata | 7 | TC-14, TC-15, TC-16, TC-19, TC-21, TC-23, TC-24 |
| Kondisi batas | 6 | TC-06, TC-07, TC-12, TC-17, TC-22, TC-25 |
| **Total** | **27** | **Mencakup SR-01 sampai SR-27** |

## Jumlah per modul

Pengelompokan di bawah berdasarkan modul utama tiap test case (satu test case bisa saja menyentuh modul lain juga).

| Modul utama | Jumlah | Cakupan |
| --- | ---: | --- |
| Autentikasi, sesi, role, dan input akun | 10 | TC-01–TC-10; SR-01–SR-10 |
| Query, upload, dan penyajian file | 3 | TC-11–TC-13; SR-11–SR-13 |
| Keranjang, checkout, status, dan pengaturan | 5 | TC-14–TC-17, TC-26; SR-14–SR-17, SR-26 |
| Audit log | 1 | TC-18; SR-18 |
| Konfigurasi, pipeline, dan dependensi | 2 | TC-19–TC-20; SR-19–SR-20 |
| Scheduler, daftar/statistik, dan sesi multi-perangkat | 3 | TC-21–TC-23; SR-21–SR-23 |
| Retensi/snapshot data | 1 | TC-24; SR-24 |
| Rate limiting | 1 | TC-25; SR-25 |
| Setup owner | 1 | TC-27; SR-27 |
| **Total** | **27** | **Setiap SR memiliki minimal satu test case terencana** |

## Status eksekusi yang diketahui

| Metrik | Nilai saat ini | Makna |
| --- | ---: | --- |
| Test case keamanan individual direncanakan | 27 | TC-01–TC-27 di `test-cases.md`. |
| Test case individual berstatus Lulus | 27 | TC-01–TC-27 berdasarkan bukti saat ini; TC-19 diuji saat Cloudflare Development Mode aktif dan perlu retest setelah mode dimatikan/purge. |
| Test case individual Terhalang | 0 | Tidak ada test case berstatus Terhalang. |
| Test case individual Gagal | 0 | Tidak ada kegagalan pada hasil yang dicatat. Header TC-19 lulus saat Development Mode aktif; hasil setelah mode dimatikan belum diuji. |
| Test case individual Belum diuji | 0 | Semua TC memiliki hasil tercatat; sebagian kontrol SR-19 belum diuji sebagaimana dirinci pada test log. ZAP tetap aktivitas terpisah yang belum diuji. |
| PHPUnit suite penuh terakhir | 409 tests | Lulus pada base revision `dc42f4b992320c6f4952d36e55d931de23082df5` beserta perubahan working tree yang tercatat; bukti di `docs/evidence/unit-tests-2026-11-30.log`. Bukan jumlah test case keamanan individual. |
| Assertion PHPUnit suite penuh terakhir | 3.087 | Eksekusi Docker Compose penuh terakhir. |
| PHPUnit skipped pada suite penuh terakhir | 0 | Eksekusi Docker Compose penuh terakhir selesai tanpa skip. |
| PHPUnit terfokus setelah cutoff tenggat diperbaiki | 8 tests | `OrderVerificationTest.php` dan `OrderExpiryTest.php`; 129 assertions; semua lulus, bukti di `docs/evidence/order-deadline-2026-11-30.log`. |
| PHPUnit suite pada bukti CI sebelumnya | 386 tests | Run CI lama; bukan hasil terbaru dan bukan jumlah test case keamanan individual. |
| Assertion PHPUnit pada bukti CI sebelumnya | 2.809 | Nilai dari log CI lama. |
| PHPUnit skipped pada bukti CI sebelumnya | 11 | Alasan skip belum ditinjau dalam log pengujian ini. |
| OWASP ZAP authenticated passive staging | 0 FAIL / 14 WARN / 48 PASS | Run 2026-12-03; 148 URL total; alert belum ditriase manual. Rincian di `test-log.md` dan laporan `docs/evidence/zap-staging-auth.*`. |
| OWASP ZAP authenticated active staging | 0 FAIL / 14 WARN / 48 PASS | Run 2026-12-03; 16 grup alert belum ditriase manual. Bukti tersanitasi di `docs/evidence/zap-staging-auth-active.*` dan `test-log.md`. |
| Fuzz vector input | 2 kelas diuji via PHPUnit | Variasi kuantitas keranjang dan MIME/isi file upload invalid ditolak; state keranjang/stok dan file parsial diperiksa. Ini deterministic test vectors, bukan fuzzing manual/acak. Rincian di `test-log.md`; bukan bagian dari scan ZAP. |
| Temuan keamanan tervalidasi | Belum ditentukan | Tidak menyimpulkan nol temuan sebelum pemindaian dan triase dilakukan. |

## Pembaruan metrik

Setiap selesai pengujian, update angka status di atas mengikuti baris di [test-log.md](test-log.md), hitung per perspektif dan modul, lalu pisahkan mana yang `Gagal`, `Terhalang`, dan `Belum diuji`. Jumlah temuan per severity dan status uji ulang baru boleh diisi setelah buktinya ada. Hasil CI yang lulus belum berarti bug bar terpenuhi atau risiko residual sudah terverifikasi.