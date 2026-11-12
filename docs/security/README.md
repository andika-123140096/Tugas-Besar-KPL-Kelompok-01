# Keamanan Warung Komok

Folder ini memuat artefak tahap **Requirements dan Design** SDL berdasarkan desain 12 November 2026. Isinya adalah baseline persyaratan dan threat modeling, **bukan laporan audit implementasi atau bukti aplikasi aman**. Seluruh kontrol berstatus direncanakan/belum diverifikasi; skenario uji belum dijalankan dan risiko residual masih perkiraan.

## Isi dan sumber

| Berkas | Isi | Tahap SDL |
| --- | --- | --- |
| [use-cases.md](use-cases.md) | 22 use case sah, aktor, alur dan hasil. | Requirements |
| [security-requirements.md](security-requirements.md) | 26 persyaratan terukur dan pemetaan kelompok KM. | Requirements |
| [abuse-cases.md](abuse-cases.md) | 30 skenario penyalahgunaan yang terhubung use case, kriteria verifikasi dan tiga diagram hubungan. | Requirements |
| [risk-matrix.md](risk-matrix.md) | 30 risiko, skala 3×3, alasan penilaian, residual dan penanganan. | Requirements |
| [bug-bar.md](bug-bar.md) | Severity dan aturan kelulusan demo/rilis. | Requirements |
| [stride.md](stride.md) | 30 ancaman, peninjauan elemen/aliran DFD dan kedua boundary. | Design |
| [attack-surface.md](attack-surface.md) | 21 permukaan HTTP/internal, aset, akses dan kontrol. | Design |

Sumber sistem: [ruang lingkup dan keputusan](../design/README.md), [arsitektur dan kontrol](../design/architecture.md), [ERD/skema](../design/erd.md), serta [DFD/trust boundary](../design/dfd.md). Use case diturunkan dari sumber tersebut karena belum ada katalog use case formal terpisah. Format bebas dan kedalaman rinci proporsional mengikuti keputusan pengguna; tidak ada jumlah minimum dari dosen yang diasumsikan.

Rujukan metode: [Microsoft STRIDE](https://learn.microsoft.com/en-us/azure/security/develop/threat-modeling-tool-threats) untuk kategori ancaman dan [OWASP Risk Rating Methodology](https://community.owasp.org/OWASP_Risk_Rating_Methodology) untuk konsep kemungkinan × dampak. Definisi skala 1–3 dan ambang severity/kelulusan adalah keputusan proyek, bukan klaim menggunakan seluruh formula OWASP atau standar sertifikasi.

## Konvensi keterlacakan dan status

| Awalan | Arti dan lokasi definisi |
| --- | --- |
| UC | Tujuan/alur sah pada use-cases.md. UC-22 adalah operasi scheduler pendukung, bukan role baru. |
| AC | Skenario penyalahgunaan pada abuse-cases.md; setiap AC menyebut UC sasaran dan menjelaskan hubungan. |
| SR | Persyaratan keamanan terukur pada security-requirements.md; label KM-02 sampai KM-09 dari arsitektur tetap dipertahankan melalui pemetaan. |
| RISK | Penilaian skenario pada risk-matrix.md. |
| TH | Ancaman STRIDE pada stride.md. |
| AS | Titik masuk/keluar dan antarmuka internal pada attack-surface.md. |

E1–E4, P1–P8, D1–D6, TB1–TB2 mempertahankan ID dari DFD. RISK dan TH bernomor sama dengan AC untuk kemudahan pencarian; UC/SR/AS mengikuti maknanya sendiri dan tidak diasumsikan berpasangan satu-ke-satu. Jangan mengubah ID hanya karena urutan tampilan berubah.

Baca hubungan **UC → AC → SR → RISK**, kemudian lihat TH, AS, dan kriteria verifikasinya. Satu UC dapat memiliki banyak AC; satu AC dapat mencakup beberapa UC. Semua SR dan AS terhubung ke skenario. Label “Verifikasi AC-xx” mengacu pada baris hasil yang diharapkan di blok AC tersebut, bukan test otomatis yang sudah ada.

Status dipisahkan: persyaratan/kontrol **direncanakan → diimplementasikan → diverifikasi** dengan bukti; risiko **estimasi awal → estimasi residual → residual ditinjau berdasarkan bukti**; temuan aktual mengikuti status bug bar. Dokumen ini hanya menetapkan baseline, tidak menandai implementasi atau pengujian lulus.

## Matriks keterlacakan

Satu baris mewakili satu abuse case; daftar UC pada baris itu adalah tujuan sah yang terancam. Penjelasan hubungan ada di masing-masing AC. Kolom verifikasi menautkan skenario beserta hasil yang diharapkan, seluruhnya **belum dijalankan**.

| UC | AC | SR | Risiko | STRIDE | Attack surface | Skenario verifikasi |
| --- | --- | --- | --- | --- | --- | --- |
| [UC-01](use-cases.md#uc-01) | [AC-01](abuse-cases.md#ac-01) | [SR-01](security-requirements.md#sr-01), [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05) | [RISK-01](risk-matrix.md#risk-01) | [TH-01](stride.md#th-01) | [AS-02](attack-surface.md#as-02) | [Verifikasi AC-01](abuse-cases.md#ac-01) |
| [UC-01](use-cases.md#uc-01) | [AC-02](abuse-cases.md#ac-02) | [SR-02](security-requirements.md#sr-02), [SR-25](security-requirements.md#sr-25) | [RISK-02](risk-matrix.md#risk-02) | [TH-02](stride.md#th-02) | [AS-01](attack-surface.md#as-01), [AS-02](attack-surface.md#as-02) | [Verifikasi AC-02](abuse-cases.md#ac-02) |
| [UC-02](use-cases.md#uc-02) | [AC-03](abuse-cases.md#ac-03) | [SR-02](security-requirements.md#sr-02), [SR-18](security-requirements.md#sr-18), [SR-19](security-requirements.md#sr-19) | [RISK-03](risk-matrix.md#risk-03) | [TH-03](stride.md#th-03) | [AS-01](attack-surface.md#as-01), [AS-03](attack-surface.md#as-03) | [Verifikasi AC-03](abuse-cases.md#ac-03) |
| [UC-02](use-cases.md#uc-02), [UC-03](use-cases.md#uc-03), [UC-07](use-cases.md#uc-07) | [AC-04](abuse-cases.md#ac-04) | [SR-03](security-requirements.md#sr-03), [SR-23](security-requirements.md#sr-23) | [RISK-04](risk-matrix.md#risk-04) | [TH-04](stride.md#th-04) | [AS-03](attack-surface.md#as-03), [AS-06](attack-surface.md#as-06) | [Verifikasi AC-04](abuse-cases.md#ac-04) |
| [UC-04](use-cases.md#uc-04), [UC-05](use-cases.md#uc-05), [UC-06](use-cases.md#uc-06) | [AC-05](abuse-cases.md#ac-05) | [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05), [SR-06](security-requirements.md#sr-06), [SR-07](security-requirements.md#sr-07) | [RISK-05](risk-matrix.md#risk-05) | [TH-05](stride.md#th-05) | [AS-05](attack-surface.md#as-05) | [Verifikasi AC-05](abuse-cases.md#ac-05) |
| [UC-04](use-cases.md#uc-04), [UC-05](use-cases.md#uc-05), [UC-09](use-cases.md#uc-09), [UC-12](use-cases.md#uc-12), [UC-18](use-cases.md#uc-18), [UC-20](use-cases.md#uc-20) | [AC-06](abuse-cases.md#ac-06) | [SR-06](security-requirements.md#sr-06), [SR-10](security-requirements.md#sr-10), [SR-18](security-requirements.md#sr-18) | [RISK-06](risk-matrix.md#risk-06) | [TH-06](stride.md#th-06) | [AS-05](attack-surface.md#as-05), [AS-07](attack-surface.md#as-07), [AS-10](attack-surface.md#as-10), [AS-15](attack-surface.md#as-15), [AS-16](attack-surface.md#as-16) | [Verifikasi AC-06](abuse-cases.md#ac-06) |
| [UC-03](use-cases.md#uc-03), [UC-04](use-cases.md#uc-04), [UC-06](use-cases.md#uc-06), [UC-10](use-cases.md#uc-10), [UC-21](use-cases.md#uc-21) | [AC-07](abuse-cases.md#ac-07) | [SR-09](security-requirements.md#sr-09), [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05) | [RISK-07](risk-matrix.md#risk-07) | [TH-07](stride.md#th-07) | [AS-03](attack-surface.md#as-03), [AS-05](attack-surface.md#as-05), [AS-08](attack-surface.md#as-08), [AS-17](attack-surface.md#as-17) | [Verifikasi AC-07](abuse-cases.md#ac-07) |
| [UC-05](use-cases.md#uc-05), [UC-11](use-cases.md#uc-11) | [AC-08](abuse-cases.md#ac-08) | [SR-05](security-requirements.md#sr-05), [SR-06](security-requirements.md#sr-06), [SR-14](security-requirements.md#sr-14) | [RISK-08](risk-matrix.md#risk-08) | [TH-08](stride.md#th-08) | [AS-05](attack-surface.md#as-05), [AS-09](attack-surface.md#as-09) | [Verifikasi AC-08](abuse-cases.md#ac-08) |
| [UC-06](use-cases.md#uc-06), [UC-08](use-cases.md#uc-08) | [AC-09](abuse-cases.md#ac-09) | [SR-07](security-requirements.md#sr-07), [SR-18](security-requirements.md#sr-18) | [RISK-09](risk-matrix.md#risk-09) | [TH-09](stride.md#th-09) | [AS-04](attack-surface.md#as-04), [AS-05](attack-surface.md#as-05), [AS-18](attack-surface.md#as-18) | [Verifikasi AC-09](abuse-cases.md#ac-09) |
| [UC-07](use-cases.md#uc-07) | [AC-10](abuse-cases.md#ac-10) | [SR-05](security-requirements.md#sr-05), [SR-09](security-requirements.md#sr-09), [SR-18](security-requirements.md#sr-18), [SR-23](security-requirements.md#sr-23) | [RISK-10](risk-matrix.md#risk-10) | [TH-10](stride.md#th-10) | [AS-06](attack-surface.md#as-06) | [Verifikasi AC-10](abuse-cases.md#ac-10) |
| [UC-08](use-cases.md#uc-08), [UC-16](use-cases.md#uc-16), [UC-17](use-cases.md#uc-17) | [AC-11](abuse-cases.md#ac-11) | [SR-02](security-requirements.md#sr-02), [SR-08](security-requirements.md#sr-08), [SR-18](security-requirements.md#sr-18), [SR-19](security-requirements.md#sr-19), [SR-24](security-requirements.md#sr-24), [SR-25](security-requirements.md#sr-25) | [RISK-11](risk-matrix.md#risk-11) | [TH-11](stride.md#th-11) | [AS-04](attack-surface.md#as-04), [AS-13](attack-surface.md#as-13), [AS-14](attack-surface.md#as-14) | [Verifikasi AC-11](abuse-cases.md#ac-11) |
| [UC-09](use-cases.md#uc-09) | [AC-12](abuse-cases.md#ac-12) | [SR-10](security-requirements.md#sr-10), [SR-11](security-requirements.md#sr-11), [SR-19](security-requirements.md#sr-19), [SR-22](security-requirements.md#sr-22) | [RISK-12](risk-matrix.md#risk-12) | [TH-12](stride.md#th-12) | [AS-01](attack-surface.md#as-01), [AS-07](attack-surface.md#as-07), [AS-18](attack-surface.md#as-18) | [Verifikasi AC-12](abuse-cases.md#ac-12) |
| [UC-10](use-cases.md#uc-10) | [AC-13](abuse-cases.md#ac-13) | [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05), [SR-06](security-requirements.md#sr-06), [SR-11](security-requirements.md#sr-11), [SR-14](security-requirements.md#sr-14) | [RISK-13](risk-matrix.md#risk-13) | [TH-13](stride.md#th-13) | [AS-08](attack-surface.md#as-08) | [Verifikasi AC-13](abuse-cases.md#ac-13) |
| [UC-11](use-cases.md#uc-11) | [AC-14](abuse-cases.md#ac-14) | [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05), [SR-06](security-requirements.md#sr-06), [SR-14](security-requirements.md#sr-14), [SR-17](security-requirements.md#sr-17) | [RISK-14](risk-matrix.md#risk-14) | [TH-14](stride.md#th-14) | [AS-09](attack-surface.md#as-09) | [Verifikasi AC-14](abuse-cases.md#ac-14) |
| [UC-11](use-cases.md#uc-11) | [AC-15](abuse-cases.md#ac-15) | [SR-14](security-requirements.md#sr-14), [SR-15](security-requirements.md#sr-15), [SR-18](security-requirements.md#sr-18), [SR-24](security-requirements.md#sr-24) | [RISK-15](risk-matrix.md#risk-15) | [TH-15](stride.md#th-15) | [AS-09](attack-surface.md#as-09), [AS-18](attack-surface.md#as-18) | [Verifikasi AC-15](abuse-cases.md#ac-15) |
| [UC-11](use-cases.md#uc-11), [UC-22](use-cases.md#uc-22) | [AC-16](abuse-cases.md#ac-16) | [SR-02](security-requirements.md#sr-02), [SR-15](security-requirements.md#sr-15), [SR-16](security-requirements.md#sr-16), [SR-21](security-requirements.md#sr-21), [SR-25](security-requirements.md#sr-25) | [RISK-16](risk-matrix.md#risk-16) | [TH-16](stride.md#th-16) | [AS-01](attack-surface.md#as-01), [AS-09](attack-surface.md#as-09), [AS-20](attack-surface.md#as-20) | [Verifikasi AC-16](abuse-cases.md#ac-16) |
| [UC-12](use-cases.md#uc-12), [UC-13](use-cases.md#uc-13) | [AC-17](abuse-cases.md#ac-17) | [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05), [SR-13](security-requirements.md#sr-13), [SR-19](security-requirements.md#sr-19) | [RISK-17](risk-matrix.md#risk-17) | [TH-17](stride.md#th-17) | [AS-10](attack-surface.md#as-10), [AS-19](attack-surface.md#as-19) | [Verifikasi AC-17](abuse-cases.md#ac-17) |
| [UC-13](use-cases.md#uc-13), [UC-18](use-cases.md#uc-18), [UC-21](use-cases.md#uc-21) | [AC-18](abuse-cases.md#ac-18) | [SR-12](security-requirements.md#sr-12), [SR-13](security-requirements.md#sr-13), [SR-17](security-requirements.md#sr-17), [SR-19](security-requirements.md#sr-19), [SR-25](security-requirements.md#sr-25) | [RISK-18](risk-matrix.md#risk-18) | [TH-18](stride.md#th-18) | [AS-11](attack-surface.md#as-11), [AS-15](attack-surface.md#as-15), [AS-17](attack-surface.md#as-17), [AS-19](attack-surface.md#as-19) | [Verifikasi AC-18](abuse-cases.md#ac-18) |
| [UC-13](use-cases.md#uc-13), [UC-14](use-cases.md#uc-14) | [AC-19](abuse-cases.md#ac-19) | [SR-04](security-requirements.md#sr-04), [SR-16](security-requirements.md#sr-16), [SR-18](security-requirements.md#sr-18), [SR-26](security-requirements.md#sr-26) | [RISK-19](risk-matrix.md#risk-19) | [TH-19](stride.md#th-19) | [AS-11](attack-surface.md#as-11), [AS-12](attack-surface.md#as-12) | [Verifikasi AC-19](abuse-cases.md#ac-19) |
| [UC-13](use-cases.md#uc-13), [UC-14](use-cases.md#uc-14), [UC-22](use-cases.md#uc-22) | [AC-20](abuse-cases.md#ac-20) | [SR-15](security-requirements.md#sr-15), [SR-16](security-requirements.md#sr-16), [SR-21](security-requirements.md#sr-21), [SR-26](security-requirements.md#sr-26) | [RISK-20](risk-matrix.md#risk-20) | [TH-20](stride.md#th-20) | [AS-11](attack-surface.md#as-11), [AS-12](attack-surface.md#as-12), [AS-20](attack-surface.md#as-20) | [Verifikasi AC-20](abuse-cases.md#ac-20) |
| [UC-14](use-cases.md#uc-14), [UC-15](use-cases.md#uc-15) | [AC-21](abuse-cases.md#ac-21) | [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05), [SR-15](security-requirements.md#sr-15), [SR-16](security-requirements.md#sr-16), [SR-18](security-requirements.md#sr-18), [SR-26](security-requirements.md#sr-26) | [RISK-21](risk-matrix.md#risk-21) | [TH-21](stride.md#th-21) | [AS-12](attack-surface.md#as-12) | [Verifikasi AC-21](abuse-cases.md#ac-21) |
| [UC-12](use-cases.md#uc-12), [UC-14](use-cases.md#uc-14), [UC-15](use-cases.md#uc-15), [UC-19](use-cases.md#uc-19), [UC-22](use-cases.md#uc-22) | [AC-22](abuse-cases.md#ac-22) | [SR-14](security-requirements.md#sr-14), [SR-15](security-requirements.md#sr-15), [SR-16](security-requirements.md#sr-16), [SR-18](security-requirements.md#sr-18), [SR-21](security-requirements.md#sr-21), [SR-24](security-requirements.md#sr-24) | [RISK-22](risk-matrix.md#risk-22) | [TH-22](stride.md#th-22) | [AS-10](attack-surface.md#as-10), [AS-12](attack-surface.md#as-12), [AS-16](attack-surface.md#as-16), [AS-20](attack-surface.md#as-20) | [Verifikasi AC-22](abuse-cases.md#ac-22) |
| [UC-16](use-cases.md#uc-16) | [AC-23](abuse-cases.md#ac-23) | [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05), [SR-08](security-requirements.md#sr-08), [SR-18](security-requirements.md#sr-18), [SR-23](security-requirements.md#sr-23) | [RISK-23](risk-matrix.md#risk-23) | [TH-23](stride.md#th-23) | [AS-13](attack-surface.md#as-13) | [Verifikasi AC-23](abuse-cases.md#ac-23) |
| [UC-17](use-cases.md#uc-17) | [AC-24](abuse-cases.md#ac-24) | [SR-01](security-requirements.md#sr-01), [SR-04](security-requirements.md#sr-04), [SR-05](security-requirements.md#sr-05), [SR-08](security-requirements.md#sr-08), [SR-18](security-requirements.md#sr-18), [SR-23](security-requirements.md#sr-23), [SR-24](security-requirements.md#sr-24) | [RISK-24](risk-matrix.md#risk-24) | [TH-24](stride.md#th-24) | [AS-14](attack-surface.md#as-14), [AS-18](attack-surface.md#as-18) | [Verifikasi AC-24](abuse-cases.md#ac-24) |
| [UC-18](use-cases.md#uc-18) | [AC-25](abuse-cases.md#ac-25) | [SR-04](security-requirements.md#sr-04), [SR-11](security-requirements.md#sr-11), [SR-12](security-requirements.md#sr-12), [SR-15](security-requirements.md#sr-15), [SR-18](security-requirements.md#sr-18), [SR-24](security-requirements.md#sr-24) | [RISK-25](risk-matrix.md#risk-25) | [TH-25](stride.md#th-25) | [AS-15](attack-surface.md#as-15), [AS-18](attack-surface.md#as-18), [AS-19](attack-surface.md#as-19) | [Verifikasi AC-25](abuse-cases.md#ac-25) |
| [UC-19](use-cases.md#uc-19) | [AC-26](abuse-cases.md#ac-26) | [SR-04](security-requirements.md#sr-04), [SR-11](security-requirements.md#sr-11), [SR-16](security-requirements.md#sr-16), [SR-22](security-requirements.md#sr-22) | [RISK-26](risk-matrix.md#risk-26) | [TH-26](stride.md#th-26) | [AS-16](attack-surface.md#as-16), [AS-18](attack-surface.md#as-18) | [Verifikasi AC-26](abuse-cases.md#ac-26) |
| [UC-16](use-cases.md#uc-16), [UC-17](use-cases.md#uc-17), [UC-20](use-cases.md#uc-20) | [AC-27](abuse-cases.md#ac-27) | [SR-04](security-requirements.md#sr-04), [SR-10](security-requirements.md#sr-10), [SR-18](security-requirements.md#sr-18), [SR-19](security-requirements.md#sr-19), [SR-22](security-requirements.md#sr-22), [SR-24](security-requirements.md#sr-24) | [RISK-27](risk-matrix.md#risk-27) | [TH-27](stride.md#th-27) | [AS-13](attack-surface.md#as-13), [AS-14](attack-surface.md#as-14), [AS-16](attack-surface.md#as-16), [AS-18](attack-surface.md#as-18) | [Verifikasi AC-27](abuse-cases.md#ac-27) |
| [UC-11](use-cases.md#uc-11), [UC-21](use-cases.md#uc-21) | [AC-28](abuse-cases.md#ac-28) | [SR-04](security-requirements.md#sr-04), [SR-09](security-requirements.md#sr-09), [SR-12](security-requirements.md#sr-12), [SR-14](security-requirements.md#sr-14), [SR-17](security-requirements.md#sr-17), [SR-18](security-requirements.md#sr-18), [SR-24](security-requirements.md#sr-24) | [RISK-28](risk-matrix.md#risk-28) | [TH-28](stride.md#th-28) | [AS-09](attack-surface.md#as-09), [AS-17](attack-surface.md#as-17), [AS-19](attack-surface.md#as-19) | [Verifikasi AC-28](abuse-cases.md#ac-28) |
| [UC-22](use-cases.md#uc-22) | [AC-29](abuse-cases.md#ac-29) | [SR-15](security-requirements.md#sr-15), [SR-16](security-requirements.md#sr-16), [SR-18](security-requirements.md#sr-18), [SR-19](security-requirements.md#sr-19), [SR-21](security-requirements.md#sr-21), [SR-24](security-requirements.md#sr-24) | [RISK-29](risk-matrix.md#risk-29) | [TH-29](stride.md#th-29) | [AS-18](attack-surface.md#as-18), [AS-20](attack-surface.md#as-20), [AS-21](attack-surface.md#as-21) | [Verifikasi AC-29](abuse-cases.md#ac-29) |
| [UC-02](use-cases.md#uc-02), [UC-11](use-cases.md#uc-11), [UC-21](use-cases.md#uc-21) | [AC-30](abuse-cases.md#ac-30) | [SR-19](security-requirements.md#sr-19), [SR-20](security-requirements.md#sr-20), [SR-11](security-requirements.md#sr-11), [SR-18](security-requirements.md#sr-18) | [RISK-30](risk-matrix.md#risk-30) | [TH-30](stride.md#th-30) | [AS-01](attack-surface.md#as-01), [AS-18](attack-surface.md#as-18), [AS-19](attack-surface.md#as-19), [AS-21](attack-surface.md#as-21) | [Verifikasi AC-30](abuse-cases.md#ac-30) |

## Pemeriksaan balik cakupan use case

Tabel ini memudahkan pembuktian arahan dosen: setiap tujuan sah mempunyai skenario penyalahgunaan yang menyambung ke alurnya, bukan hanya daftar ancaman umum seperti “SQL injection”.

| Use case | Abuse case yang mengancam |
| --- | --- |
| [UC-01](use-cases.md#uc-01) | [AC-01](abuse-cases.md#ac-01), [AC-02](abuse-cases.md#ac-02) |
| [UC-02](use-cases.md#uc-02) | [AC-03](abuse-cases.md#ac-03), [AC-04](abuse-cases.md#ac-04), [AC-30](abuse-cases.md#ac-30) |
| [UC-03](use-cases.md#uc-03) | [AC-04](abuse-cases.md#ac-04), [AC-07](abuse-cases.md#ac-07) |
| [UC-04](use-cases.md#uc-04) | [AC-05](abuse-cases.md#ac-05), [AC-06](abuse-cases.md#ac-06), [AC-07](abuse-cases.md#ac-07) |
| [UC-05](use-cases.md#uc-05) | [AC-05](abuse-cases.md#ac-05), [AC-06](abuse-cases.md#ac-06), [AC-08](abuse-cases.md#ac-08) |
| [UC-06](use-cases.md#uc-06) | [AC-05](abuse-cases.md#ac-05), [AC-07](abuse-cases.md#ac-07), [AC-09](abuse-cases.md#ac-09) |
| [UC-07](use-cases.md#uc-07) | [AC-04](abuse-cases.md#ac-04), [AC-10](abuse-cases.md#ac-10) |
| [UC-08](use-cases.md#uc-08) | [AC-09](abuse-cases.md#ac-09), [AC-11](abuse-cases.md#ac-11) |
| [UC-09](use-cases.md#uc-09) | [AC-06](abuse-cases.md#ac-06), [AC-12](abuse-cases.md#ac-12) |
| [UC-10](use-cases.md#uc-10) | [AC-07](abuse-cases.md#ac-07), [AC-13](abuse-cases.md#ac-13) |
| [UC-11](use-cases.md#uc-11) | [AC-08](abuse-cases.md#ac-08), [AC-14](abuse-cases.md#ac-14), [AC-15](abuse-cases.md#ac-15), [AC-16](abuse-cases.md#ac-16), [AC-28](abuse-cases.md#ac-28), [AC-30](abuse-cases.md#ac-30) |
| [UC-12](use-cases.md#uc-12) | [AC-06](abuse-cases.md#ac-06), [AC-17](abuse-cases.md#ac-17), [AC-22](abuse-cases.md#ac-22) |
| [UC-13](use-cases.md#uc-13) | [AC-17](abuse-cases.md#ac-17), [AC-18](abuse-cases.md#ac-18), [AC-19](abuse-cases.md#ac-19), [AC-20](abuse-cases.md#ac-20) |
| [UC-14](use-cases.md#uc-14) | [AC-19](abuse-cases.md#ac-19), [AC-20](abuse-cases.md#ac-20), [AC-21](abuse-cases.md#ac-21), [AC-22](abuse-cases.md#ac-22) |
| [UC-15](use-cases.md#uc-15) | [AC-21](abuse-cases.md#ac-21), [AC-22](abuse-cases.md#ac-22) |
| [UC-16](use-cases.md#uc-16) | [AC-11](abuse-cases.md#ac-11), [AC-23](abuse-cases.md#ac-23), [AC-27](abuse-cases.md#ac-27) |
| [UC-17](use-cases.md#uc-17) | [AC-11](abuse-cases.md#ac-11), [AC-24](abuse-cases.md#ac-24), [AC-27](abuse-cases.md#ac-27) |
| [UC-18](use-cases.md#uc-18) | [AC-06](abuse-cases.md#ac-06), [AC-18](abuse-cases.md#ac-18), [AC-25](abuse-cases.md#ac-25) |
| [UC-19](use-cases.md#uc-19) | [AC-22](abuse-cases.md#ac-22), [AC-26](abuse-cases.md#ac-26) |
| [UC-20](use-cases.md#uc-20) | [AC-06](abuse-cases.md#ac-06), [AC-27](abuse-cases.md#ac-27) |
| [UC-21](use-cases.md#uc-21) | [AC-07](abuse-cases.md#ac-07), [AC-18](abuse-cases.md#ac-18), [AC-28](abuse-cases.md#ac-28), [AC-30](abuse-cases.md#ac-30) |
| [UC-22](use-cases.md#uc-22) | [AC-16](abuse-cases.md#ac-16), [AC-20](abuse-cases.md#ac-20), [AC-22](abuse-cases.md#ac-22), [AC-29](abuse-cases.md#ac-29) |

## Asumsi, keputusan, dan batas yang dipertahankan

- Tiga role mengikuti desain: pembeli, staf, owner. Owner tidak otomatis mendapat hak staf; pengelolaan sesi semua role hanya terhadap dirinya. Administrator proyek/runtime bukan role aplikasi tambahan.
- Wilayah layanan tetap Way Huwi (Jati Agung/Lampung Selatan), Perumnas Way Kandis, Pematang Wangi, dan Way Kandis (ketiganya Tanjung Senang/Bandar Lampung), Lampung, Indonesia. Bukan seluruh kecamatan Tanjung Senang. Server menyusun wilayah dari pilihan sah.
- Alamat lengkap wajib dan patokan opsional masing-masing maksimal 255 karakter; validasi administratif tidak membuktikan lokasi fisik teks alamat. Tidak ada API peta/geolokasi.
- Ongkir tetap dan QRIS disalin saat checkout; verifikasi pembayaran manual oleh staf. Gambar yang valid secara format tidak membuktikan pembayaran; tidak ada integrasi bank/gateway yang ditambahkan.
- Produk dan staf tetap boleh dihapus permanen sesuai transaksi/FK desain. Riwayat memakai salinan; pengembalian stok melewati produk terhapus dan tidak membuat ulang produk.
- Aplikasi tetap tiga container; scheduler adalah proses kedua pada app, diawasi supervisord, tanpa rute HTTP. Timeout sesi 120 menit berbeda dari pembersihan baris tidak aktif 30 hari.
- Skala risiko 3×3: K dan D 1–3; 1–2 rendah, 3–4 sedang, 6–9 tinggi. Critical/High pada bug bar menghalangi demo/rilis; penundaan Medium/Low memerlukan alasan, penanggung jawab, tanggal target, dan penerimaan risiko bernama.
- Desain menerima kemungkinan daftar ulang setelah blokir, keterbatasan lokasi fisik alamat, dan audit append-only pada layer aplikasi yang tidak tahan ubah terhadap akses DB langsung. Efektivitas kontrol mitigasinya belum dibuktikan. Tidak ada penerimaan risiko baru yang diatasnamakan pengguna oleh dokumen ini.

## Gap spesifikasi dan tindak lanjut

Gap berikut ditemukan dari baseline desain. Catatan ini tidak mengizinkan implementer memilih angka/kebijakan sendiri. Detail perlu diputuskan pada tahap desain terkait, lalu diperbarui pada riwayat keputusan, SR, dan skenario uji sebelum verifikasi penerimaan final. Pekerjaan dokumentasi tidak menerapkan perubahan fitur tersebut.

| Area | Yang sudah ditetapkan | Detail yang belum ditetapkan / tindak lanjut |
| --- | --- | --- |
| Limiter dan sumber IP | Login 5/menit per username dan IP; limiter juga untuk registrasi, reset, upload bukti dan checkout. | Kunci gabungan vs bucket username/IP terpisah, normalisasi username, interval reset limiter, nilai tiap aksi selain login, serta daftar proxy tepercaya. Uji spoofing IP dan batas setelah konfigurasi disepakati. |
| Upload | JPEG/PNG, file 2 MB, body Nginx 3 MB, pemeriksaan isi, batas dimensi, re-encode GD. | Nilai dimensi/total piksel, rincian satuan ukuran dan batas tepat, serta penanganan resource decode. Jangan mengklaim batas dimensi sudah terbukti. |
| Password | Riwayat desain menyebut aturan 10 karakter; bcrypt; password tidak masuk log. | Tegaskan minimum vs panjang tepat, batas panjang/byte, konfirmasi password lama saat perubahan biasa, serta sesi/token lain setelah password berubah. Penolakan di bawah 10 sesuai kedua interpretasi; nilai lain belum disimpulkan. |
| Reset/setup | Acak panjang, hash, 1 jam, sekali pakai, ditampilkan sekali, blocked tidak boleh reset. | Besar entropi, kebijakan token lama ketika link baru diterbitkan, kanal penyerahan manual dan pembuktian penerima; redaksi URL token pada access log dan kebocoran melalui metadata browser perlu ditinjau. Tidak ada alur reset owner yang dirancang. |
| Status dan tenggat pembayaran | Tujuh status, bayar 1 jam, update bersyarat, selesai final. | Lengkapi tabel transisi termasuk unggah ulang bukti, penilaian tepat pada tenggat dan prioritas upload/scheduler; tetapkan hasil konflik tanpa membuka status final. |
| Verifikasi pembayaran manual | Staf memutuskan, upload tidak otomatis dibayar. | Prosedur pencocokan transaksi, bukti yang digunakan staf dan perlakuan gambar palsu/berulang. RISK-19 residual tinggi belum diterima secara operasional. |
| Audit dan alasan blokir | Enum aksi, metadata whitelist, snapshot, hanya owner baca; arsitektur menyebut teks alasan blokir. | Daftar final aksi/metadata tiap operasi; skema penyimpanan alasan blokir teks belum ada pada ERD (`lock_reason` hanya reset/blocked). Aturan retensi audit/bukti bayar belum ditentukan; tidak membuat penghapusan otomatis baru. |
| Scheduler dan waktu | Supervisord, expire pesanan, cleanup token dan sesi tidak aktif 30 hari; tampilan UTC+7. | Frekuensi tiap tugas, cara menilai tugas berhasil/terlambat, dan konvensi zona waktu penyimpanan/query. Restart proses saja bukan bukti tugas berhasil. |
| Batas daftar/nilai bisnis | Paginasi/filter wajib, statistik 7/30 hari, nilai integer, jumlah item positif. | Ukuran halaman maksimum dan batas input bisnis yang belum rinci, termasuk kuantitas/nilai transaksi agar tidak melewati tipe data. Jangan menentukan angka baru dari dokumentasi ancaman. |
| Pemetaan role untuk penilaian | Aplikasi tiga role; panduan proyek disebut dua role pada README desain. | Konfirmasi pemetaan staf/owner sebagai pembagian Admin kepada dosen sebagaimana catatan desain. Dokumen ini mempertahankan keputusan tiga role. |

## Pemeliharaan dan bukti

Ketika keputusan baru mengubah fitur, perbarui dokumen desain dan riwayatnya terlebih dahulu/bersama perubahan, kemudian UC, AC, SR, risiko, STRIDE dan attack surface terkait. Bukti tahap verifikasi nantinya ditempatkan di `docs/evidence/` sesuai arsitektur, dengan revisi dan lingkungan jelas. Semua nama penanggung jawab/penerima risiko serta tanggal target pada temuan harus diisi saat benar-benar ditugaskan, bukan dikarang di baseline ini.

Pemeriksaan dokumentasi meliputi kelengkapan UC/AC/SR/AS, pasangan risiko/ancaman, kecocokan referensi dua arah, ID unik, tautan relatif/anchor, sintaks diagram Mermaid, skor matriks, serta konsistensi role dan alur desain. Pemeriksaan dokumen tidak menggantikan pengujian aplikasi.
