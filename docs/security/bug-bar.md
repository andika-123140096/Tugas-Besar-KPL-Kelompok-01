# Bug bar Warung Komok

Tahap SDL: Requirements. Kebijakan proyek yang disepakati 12 November 2026: **temuan keamanan Critical dan High wajib diperbaiki sebelum demo maupun rilis**. Medium dan Low hanya boleh ditunda dengan catatan yang lengkap. Dokumen ini menetapkan kriteria; tidak menyatakan aplikasi sudah lulus.

## Severity temuan

Severity menilai cacat yang ditemukan berdasarkan kemampuan eksploitasi, prasyarat, cakupan, dan akibatnya. Pilih tingkat tertinggi yang sesuai hasil pembuktian. Contoh merupakan panduan, bukan daftar kerentanan aktual. Jika dampak belum terbukti, tandai temuan perlu triase dan jangan langsung menganggap Low.

| Severity | Kriteria | Contoh sesuai proyek | Keputusan |
| --- | --- | --- | --- |
| Critical | Pelaku tanpa hak dapat menguasai host/komponen inti, menjadi owner, atau membaca/mengubah data lintas sistem secara luas. | Upload berujung eksekusi kode server; SQL injection membuka seluruh database; registrasi menjadi owner sehingga dapat mengganti QRIS seluruh warung. | Blokir demo/rilis; perbaiki dan uji ulang sebelum dinyatakan selesai. |
| High | Pelanggaran otorisasi atau integritas dengan dampak langsung pada data pribadi, akun, pembayaran, QRIS, stok/riwayat transaksi, atau gangguan berkepanjangan terhadap fungsi utama. Prasyarat akun pembeli tidak mengurangi otomatis severity. | IDOR membuka bukti bayar/alamat pembeli lain; reuse token mengambil alih akun; pembeli menetapkan pesanan dibayar; manipulasi total diterima; stok kembali berulang; sesi dicabut masih dapat dipakai. | Blokir demo/rilis; perbaiki dan uji ulang skenario terkait. |
| Medium | Dampak nyata tetapi terbatas, tanpa jalur terbukti menuju pengambilalihan akun, akses data pribadi, manipulasi pembayaran/stok, atau gangguan utama yang luas. Jika rantai dampak lebih besar terbukti, naikkan severity. | Query periode tidak dibatasi menyebabkan perlambatan terbatas; akses agregat omzet oleh role salah tanpa akses data pribadi; pencatatan aksi sekunder kurang lengkap tanpa hilangnya audit transaksi penting. | Boleh ditunda hanya dengan alasan, penanggung jawab, tanggal target, penerimaan risiko, dan jadwal peninjauan. |
| Low | Kekurangan penguatan atau informasi nonrahasia dengan pengaruh kecil, tanpa jalur eksploitasi bermakna yang terbukti. | Respons mengungkap versi komponen yang tidak memiliki kerentanan berlaku pada penilaian; teks galat memberi detail nonrahasia tanpa path/rahasia/data pribadi. | Boleh ditunda dengan catatan yang sama seperti Medium; tinjau bila muncul rantai eksploitasi baru. |

Kebocoran rahasia aplikasi, hash password, atau token aktif tidak dikategorikan sekadar informasi versi. Tingkat akhirnya mengikuti cakupan eksploitasi yang dapat dibuktikan. Header hilang atau peringatan pemindai tidak dinilai berdasarkan nama saja; periksa perilaku dan akibatnya. Kerentanan dependensi dipetakan menggunakan advisory, keterjangkauan komponen, dan dampaknya; cantumkan rating vendor bila ada, beserta alasan rating proyek. Rating tidak boleh diturunkan hanya untuk melewati bug bar.

## Penerapan pada tahap verifikasi

1. Catat temuan beserta SR, AC, use case, komponen/route, revisi dan lingkungan. Reproduksi menggunakan akun/data uji; batasi bukti sensitif dan jangan menyalin token/password asli.
2. Bedakan rancangan yang belum lengkap, kontrol yang belum diimplementasikan, dan cacat yang terbukti. Kegagalan kriteria keamanan saat verifikasi tidak dapat dianggap lulus hanya karena implementasi masih awal.
3. Penguji dan pengembang menilai severity dari bukti dampak/prasyarat. Jika belum cukup jelas, status tetap perlu triase. Temuan yang mungkin Critical/High tetap menghalangi keputusan kelulusan sampai triase selesai.
4. Untuk Critical/High, siapkan perbaikan dan bukti pengujian ulang. Uji pula jalur serupa yang memakai kontrol bersama, misalnya semua penyajian file atau semua rute administrasi target.
5. Medium/Low yang ditunda harus memiliki catatan penerimaan lengkap oleh penanggung jawab proyek/rilis yang ditetapkan kelompok. Sebutan ini merupakan tanggung jawab proyek, bukan penambahan role aplikasi. Tanpa nama penerima dan catatan lengkap, penundaan belum sah.
6. Nyatakan layak demo/rilis hanya jika tidak ada Critical/High terbuka, tidak ada potensi Critical/High yang belum ditriase, dan penundaan Medium/Low telah didokumentasikan. Pengujian penerimaan keamanan yang berlaku harus memiliki hasil; kriteria yang belum diuji tidak dianggap lulus. Untuk skenario yang bergantung gap desain, putuskan aturan dan tutup gap sebelum menyimpulkan hasilnya.

## Format catatan temuan dan penundaan

Gunakan tabel berikut saat temuan benar-benar ada; tanda “belum diisi” bukan data temuan ataupun persetujuan.

| Field | Isi yang harus dicatat |
| --- | --- |
| Identitas | ID temuan, judul, tanggal, pelapor, revisi/lingkungan. |
| Keterlacakan | UC, AC, SR, RISK, TH, dan AS yang terkait. |
| Bukti | Prasyarat, langkah reproduksi, hasil aktual vs harapan, dampak/cakupan, lokasi bukti yang disanitasi. |
| Penilaian | Severity, alasan, penilai, status triase. Jangan sekadar menyalin skor risiko. |
| Penanganan | Perbaikan/mitigasi, penanggung jawab bernama, tanggal target, revisi perbaikan, hasil uji ulang. |
| Penundaan Medium/Low | Alasan menunda, residual, penerima risiko bernama beserta tanggal persetujuan, tanggal target dan peninjauan ulang. |
| Status | Perlu triase / terbuka / diperbaiki menunggu uji ulang / selesai terverifikasi / ditunda dengan penerimaan lengkap. |

## Hubungan dengan matriks risiko dan batas desain

[Matriks risiko](risk-matrix.md) memprioritaskan skenario ancaman sebelum ada cacat terkonfirmasi. Bug bar menentukan apakah temuan membolehkan demo/rilis. Risiko residual sedang akibat peluang rendah dapat menghasilkan temuan High bila kontrol terbukti gagal dan membuka data pribadi.

Batas desain seperti pendaftaran ulang setelah blokir, validasi alamat tanpa geolokasi, serta audit yang hanya append-only pada aplikasi telah dinyatakan di desain. Batas tersebut bukan pengecualian untuk melewati cacat Critical/High, misalnya kebocoran audit melalui HTTP. Bukti pembayaran manual yang rentan penipuan tetap perlu tindak lanjut prosedur; kegagalan aplikasi seperti otomatis menandai dibayar hanya karena upload adalah pelanggaran SR-26 yang dinilai menurut dampaknya.

Belum ada daftar temuan atau bukti hasil pengujian aplikasi dalam pekerjaan dokumentasi ini. Bukti verifikasi nantinya disimpan di `docs/evidence/` sesuai arsitektur.
