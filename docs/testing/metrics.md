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
| Test case individual berstatus Lulus | 27 | Seluruh TC-01–TC-27 berstatus Lulus / `TESTED` (termasuk retest `TC-17` dan `TC-19` pada 2026-12-03). |
| Test case individual Terhalang | 0 | Tidak ada test case berstatus Terhalang. |
| Test case individual Gagal | 0 | Tidak ada kegagalan pada hasil yang dicatat. Header TC-19 lulus saat Development Mode aktif; hasil setelah mode dimatikan belum diuji. |
| Test case individual Belum diuji | 0 | Semua TC memiliki hasil tercatat; sebagian kontrol SR-19 belum diuji sebagaimana dirinci pada test log. Seluruh 16 alert ZAP active scan sudah ditriase awal. |
| PHPUnit suite penuh terakhir | 409 tests | Lulus pada base revision `dc42f4b992320c6f4952d36e55d931de23082df5` beserta perubahan working tree yang tercatat; bukti di `docs/evidence/unit-tests-2026-11-30.log`. Bukan jumlah test case keamanan individual. |
| Assertion PHPUnit suite penuh terakhir | 3.087 | Eksekusi Docker Compose penuh terakhir. |
| PHPUnit skipped pada suite penuh terakhir | 0 | Eksekusi Docker Compose penuh terakhir selesai tanpa skip. |
| PHPUnit terfokus setelah cutoff tenggat diperbaiki | 8 tests | `OrderVerificationTest.php` dan `OrderExpiryTest.php`; 129 assertions; semua lulus, bukti di `docs/evidence/order-deadline-2026-11-30.log`. |
| PHPUnit suite pada bukti CI sebelumnya | 386 tests | Run CI lama; bukan hasil terbaru dan bukan jumlah test case keamanan individual. |
| Assertion PHPUnit pada bukti CI sebelumnya | 2.809 | Nilai dari log CI lama. |
| PHPUnit skipped pada bukti CI sebelumnya | 11 | Alasan skip belum ditinjau dalam log pengujian ini. |
| OWASP ZAP authenticated active staging | 0 FAIL / 14 WARN / 48 PASS | Run 2026-12-03; 148 endpoint dan 16 grup alert: 0 Critical/High, 5 Medium valid (`ZAP-02`–`ZAP-06`), 1 Low valid (`ZAP-09`), dan 10 `FALSE POSITIVE`. Bukti di `docs/evidence/zap-staging-auth-active.*` dan `test-log.md`. |
| Fuzz vector input | 2 kelas diuji via PHPUnit | Variasi kuantitas keranjang dan MIME/isi file upload invalid ditolak; state keranjang/stok dan file parsial diperiksa. Ini deterministic test vectors, bukan fuzzing manual/acak. Rincian di `test-log.md`; bukan bagian dari scan ZAP. |
| Temuan keamanan tervalidasi | 0 Critical/High; 5 Medium, 1 Low | 0 temuan High/Critical pada ZAP, Semgrep, maupun Composer audit. 5 Medium (`INC-01`, `INC-02`) dan 1 Low (`INC-03`) tercatat di `test-log.md`. |

## Metrik SDLC dan indikator keputusan rilis

Mengacu pada kerangka pengukuran keamanan (Pertemuan 4 dan 9), data mentah (*Measure*) di atas diolah menjadi *Metric* terbanding dan *Indicator* keputusan rilis:

| Lapis / Fase | Metrik / Rumus | Nilai saat ini | Makna & indikator |
| --- | --- | --- | --- |
| Requirement | `SRCT = NSRG / NSR` (SR yang punya kasus uji) | `27 / 27 = 100%` | Seluruh SR (`SR-01`–`SR-27`) memiliki minimal satu test case terencana. |
| Requirement | `RoSR = \|SR\| / \|UC\|` (rasio SR terhadap UC) | `27 / 23 = 1,17` | Rata-rata lebih dari satu persyaratan keamanan terukur untuk setiap use case. |
| Testing | `Cakupan Eksekusi = (Dieksekusi / Direncanakan) × 100%` | `(27 / 27) × 100% = 100%` | Seluruh TC terencana telah dijalankan dan dikonfirmasi `TESTED` (termasuk retest `TC-17` dan `TC-19` pada 2026-12-03). |
| Testing | `Tingkat Kelulusan = (TP / (TP + TF)) × 100%` | `(27 / 27) × 100% = 100%` | `Rtcp` (rasio gagal) = `0 / 27 = 0%` pada eksekusi TC tercatat. |
| Testing | `Cacat per Kasus Uji = Temuan Valid / Total TC` | `3 insiden (6 alert) / 27 = 0,11` | Seluruh temuan valid berasal dari DAST header/CSP (`INC-01`–`INC-03`), 0 Critical/High. |
| Testing | `Cakupan PHPUnit Suite Terakhir` | `409 / 409 = 100%` | `0` gagal, `0` skip pada eksekusi Docker Compose terakhir. |
| Maintenance | `MTCSC`, `PCSE`, `Rp`, `Nsr` | `Belum diukur` | Aplikasi belum masuk fase operasi/pemeliharaan pasca-rilis (`Nsr = 0` insiden produksi). |
| Indikator Rilis | Status Bug Bar & Retest | **HIJAU (Siap Rilis)** | **0 Critical/High**; seluruh 27 TC berstatus `Lulus`/`TESTED` (2026-12-03); `INC-01`–`INC-03` ditutup setelah perbaikan header di Nginx dan `RecoveryPrivacy.php`. |

## Pembaruan metrik

Setiap selesai pengujian, update angka status di atas mengikuti baris di [test-log.md](test-log.md), hitung per perspektif dan modul, lalu pisahkan mana yang `Gagal`, `Terhalang`, dan `Belum diuji`. Jumlah temuan per severity dan status uji ulang baru boleh diisi setelah buktinya ada. Hasil CI yang lulus belum berarti bug bar terpenuhi atau risiko residual sudah terverifikasi.