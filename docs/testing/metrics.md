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

Pengelompokan ini menggunakan modul utama tiap test case; test case yang sama dapat menyentuh modul lain.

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
| Test case individual dengan hasil/bukti yang tercatat | 0 | Belum ada eksekusi yang dikaitkan secara eksplisit ke TC/SR di `test-log.md`. |
| Test case individual belum diuji | 27 | Status awal; ubah hanya setelah eksekusi tercatat. |
| PHPUnit suite pada bukti CI | 386 tests | Satu log CI tersedia; bukan jumlah test case keamanan individual. |
| Assertion PHPUnit pada bukti CI | 2.809 | Nilai dari log CI yang tersedia. |
| PHPUnit skipped pada bukti CI | 11 | Alasan skip belum ditinjau dalam log pengujian ini. |
| OWASP ZAP baseline/spider | Belum diuji | Belum ada laporan di `docs/evidence/zap/`. |
| OWASP ZAP active scan | Belum diuji | Belum ada laporan/triase alert. |
| Input fuzzing | Belum diuji | Rencana mencakup minimal dua input: alamat/keranjang dan file upload. |
| Temuan keamanan tervalidasi | Belum ditentukan | Tidak menyimpulkan nol temuan sebelum pemindaian dan triase dilakukan. |

## Pembaruan metrik

Setelah eksekusi, perbarui status berdasarkan baris di [test-log.md](test-log.md), hitung per perspektif dan modul, serta pisahkan `Gagal`, `Terhalang`, dan `Belum diuji`. Cantumkan jumlah temuan per severity dan status uji ulang hanya setelah bukti tersedia. Status lulus CI tidak berarti bug bar terpenuhi atau risiko residual telah diverifikasi.