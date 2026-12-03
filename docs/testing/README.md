# Verifikasi Keamanan Warung Komok

Folder ini berisi rencana, skenario, dan catatan hasil pengujian keamanan Warung Komok. Statusnya dibedakan jelas antara **rencana uji**, **hasil eksekusi yang punya bukti**, dan **verifikasi per persyaratan**—jadi hasil CI yang hijau saja belum otomatis membuktikan semua SR terpenuhi.

| Dokumen | Kegunaan |
| --- | --- |
| [test-plan.md](test-plan.md) | Tujuan, cakupan, lingkungan uji, akun dummy, metode, kriteria lulus, jadwal, dan pembagian peran. |
| [test-cases.md](test-cases.md) | 27 test case terencana lengkap dengan role, data uji, dan keterlacakan ke UC, AC, SR, RISK, TH, serta AS. |
| [test-log.md](test-log.md) | Catatan eksekusi, daftar bukti yang ada, status tiap test case, dan format pencatatan temuan. |
| [metrics.md](metrics.md) | Rekap jumlah test case per jenis/modul dan status pengujian terbaru. |

Acuan keterlacakannya diambil dari [matriks keamanan](../security/README.md#matriks-keterlacakan), [security requirements](../security/security-requirements.md), [abuse cases](../security/abuse-cases.md), dan dokumen desain. Fixture role dan data uji bersama dijelaskan di [test plan](test-plan.md), sedangkan ID `UC`, `AC`, `SR`, `RISK`, `TH`, dan `AS` tetap mengikuti dokumen sumbernya.

Semua bukti keluaran CI, hasil DAST, dan screenshot disimpan di [`docs/evidence/`](../evidence/). Jangan memasukkan secret, token aktif, password, atau data pribadi asli ke dalam log maupun bukti. Jika ada bagian yang masih berstatus gap di spesifikasi, tandai apa adanya dan jangan mengarang aturan sendiri saat menguji.
