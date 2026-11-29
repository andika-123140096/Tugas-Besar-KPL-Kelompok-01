# Test Log Keamanan Warung Komok

## Status saat dokumen disusun

- **Eksekusi per test case TC-01–TC-27: belum tercatat.** Tidak ada bukti di folder evidence yang mengaitkan hasil individual tersebut ke setiap SR; semuanya tetap `Belum diuji` sampai pengujian dan bukti dicatat.
- **Bukti otomatis yang sudah tersedia:** `docs/evidence/test-case.log` merekam PHPUnit melalui Docker pada commit `a34ca70f58032a2e19e1d688ad858ebc99f10799`, workflow run `46247158936`, attempt `1`. Hasil pada log: 386 tests, 2.809 assertions, 11 skipped, status `OK, but some tests were skipped`. Metadata ini membuktikan suite otomatis tersebut berjalan pada revisi itu saja; tidak otomatis memverifikasi seluruh SR atau test case manual.
- **ZAP dan fuzzing:** belum ada laporan/hasil yang tercatat di `docs/evidence/zap/` atau `docs/evidence/manual/`; statusnya `Belum diuji`.
- Tanggal eksekusi, pelaksana, lingkungan, penyebab test skipped, dan hasil staging belum ditambahkan karena tidak dibuktikan oleh artefak yang tersedia.

## Log per test case

Isi setiap baris setelah test dilakukan. Gunakan `Lulus`, `Gagal`, `Terhalang`, atau `Belum diuji`. `Terhalang` memerlukan alasan dan tindak lanjut; bukan hasil lulus.

| ID | Status awal | Tanggal / penguji | Revisi & lingkungan | Bukti | Temuan / catatan |
| --- | --- | --- | --- | --- | --- |
| TC-01 | Belum diuji | — | — | — | — |
| TC-02 | Belum diuji | — | — | — | — |
| TC-03 | Belum diuji | — | — | — | — |
| TC-04 | Belum diuji | — | — | — | — |
| TC-05 | Belum diuji | — | — | — | — |
| TC-06 | Belum diuji | — | — | — | — |
| TC-07 | Belum diuji | — | — | — | — |
| TC-08 | Belum diuji | — | — | — | — |
| TC-09 | Belum diuji | — | — | — | — |
| TC-10 | Belum diuji | — | — | — | — |
| TC-11 | Belum diuji | — | — | — | — |
| TC-12 | Belum diuji | — | — | — | — |
| TC-13 | Belum diuji | — | — | — | — |
| TC-14 | Belum diuji | — | — | — | — |
| TC-15 | Belum diuji | — | — | — | — |
| TC-16 | Belum diuji | — | — | — | — |
| TC-17 | Belum diuji | — | — | — | — |
| TC-18 | Belum diuji | — | — | — | — |
| TC-19 | Belum diuji | — | — | — | — |
| TC-20 | Belum diuji | — | — | — | — |
| TC-21 | Belum diuji | — | — | — | — |
| TC-22 | Belum diuji | — | — | — | — |
| TC-23 | Belum diuji | — | — | — | — |
| TC-24 | Belum diuji | — | — | — | — |
| TC-25 | Belum diuji | — | — | — | — |
| TC-26 | Belum diuji | — | — | — | — |
| TC-27 | Belum diuji | — | — | — | — |

## Template catatan eksekusi

Salin bagian ini untuk setiap test case atau kelompok eksekusi yang benar-benar dijalankan.

```text
Test case:
Tanggal/waktu dan zona waktu:
Penguji:
Revisi/commit:
Lingkungan dan URL:
Akun/role uji (tanpa kredensial):
Prasyarat dan data sintetis:
Langkah yang dilakukan:
Hasil yang diharapkan:
Hasil aktual dan state database/file:
Status: Lulus / Gagal / Terhalang / Belum diuji
Bukti tersanitasi:
UC / AC / SR / RISK / TH / AS:
ID temuan dan uji ulang (jika ada):
```

## Log DAST dan fuzzing

| Aktivitas | Status | Identitas run / bukti | Catatan |
| --- | --- | --- | --- |
| ZAP baseline/spider lokal | Belum diuji | — | Simpan laporan tersanitasi di `docs/evidence/zap/`. |
| ZAP active scan lokal | Belum diuji | — | Hanya target lokal terisolasi; verifikasi alert manual. |
| Fuzzing input alamat/keranjang (TC-06) | Belum diuji | — | Minimal catat variasi input, respons, dan state. |
| Fuzzing input upload gambar (TC-12) | Belum diuji | — | Jangan lakukan resource exhaustion; catat file/state parsial. |

## Pencatatan temuan

Setiap hasil `Gagal` atau alert valid ZAP dibuat sebagai temuan tersendiri dengan ID, tanggal, revisi, lingkungan, keterlacakan UC/AC/SR/RISK/TH/AS, bukti tersanitasi, langkah reproduksi, dampak, severity, penanggung jawab, status perbaikan, dan bukti uji ulang. Gunakan kriteria serta format pada [bug bar](../security/bug-bar.md). Jangan menandai Critical/High selesai tanpa uji ulang; penundaan Medium/Low harus memenuhi seluruh persyaratan penerimaan risiko.