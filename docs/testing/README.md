# Verifikasi Keamanan Warung Komok

Dokumen di folder ini menerjemahkan baseline desain dan keamanan menjadi rencana serta catatan pengujian. Status di sini membedakan **rencana**, **eksekusi yang memiliki bukti**, dan **verifikasi per persyaratan**; hasil CI tidak otomatis membuktikan semua SR.

| Dokumen | Kegunaan |
| --- | --- |
| [test-plan.md](test-plan.md) | Tujuan, cakupan, lingkungan, akun uji, metode, kriteria, jadwal, dan pembagian peran. |
| [test-cases.md](test-cases.md) | 27 test case terencana; tiap kasus mencantumkan role yang diuji, data uji konkret, dan keterlacakan UC, AC, SR, RISK, TH, serta AS. |
| [test-log.md](test-log.md) | Catatan eksekusi, bukti yang tersedia, status tiap test case, dan format pencatatan temuan. |
| [metrics.md](metrics.md) | Jumlah test case per jenis/modul dan ringkasan status pengujian. |

Sumber keterlacakan adalah [matriks keamanan](../security/README.md#matriks-keterlacakan), [security requirements](../security/security-requirements.md), [abuse cases](../security/abuse-cases.md), dan dokumen desain. Fixture role serta data sintetis bersama dijelaskan di [test plan](test-plan.md); ID UC, AC, SR, RISK, TH, serta AS dipertahankan dari sumbernya.

Bukti keluaran CI/DAST dan screenshot disimpan di [`docs/evidence/`](../evidence/). Jangan menaruh rahasia, token aktif, kredensial, atau data pribadi nyata di log maupun bukti. Gap spesifikasi tetap ditandai; test tidak boleh mengarang kebijakan yang belum diputuskan.
