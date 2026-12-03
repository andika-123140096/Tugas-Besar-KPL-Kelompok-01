# Bug bar Warung Komok

Tahap SDL: Requirements. Aturan yang disepakati pada 12 November 2026: **temuan keamanan Critical dan High wajib diperbaiki sebelum demo maupun rilis**. Temuan Medium dan Low boleh ditunda asalkan catatannya lengkap. Dokumen ini menetapkan kriteria penilaian, bukan pernyataan bahwa aplikasi sudah lolos.

## Severity temuan

Severity ditentukan dari seberapa mudah bug dieksploitasi, prasyaratnya, cakupan, dan dampaknya—ambil tingkat tertinggi yang terbukti. Contoh di tabel hanya panduan. Kalau dampaknya belum jelas, tandai **perlu triase** dan jangan langsung dianggap Low.

| Severity | Kriteria | Contoh sesuai proyek | Keputusan |
| --- | --- | --- | --- |
| Critical | Pelaku tanpa hak dapat menguasai host/komponen inti, menjadi owner, atau membaca/mengubah data lintas sistem secara luas. | Upload berujung eksekusi kode server; SQL injection membuka seluruh database; registrasi menjadi owner sehingga dapat mengganti QRIS seluruh warung. | Blokir demo/rilis; perbaiki dan uji ulang sebelum dinyatakan selesai. |
| High | Pelanggaran otorisasi atau integritas dengan dampak langsung pada data pribadi, akun, pembayaran, QRIS, stok/riwayat transaksi, atau gangguan berkepanjangan terhadap fungsi utama. Prasyarat akun pembeli tidak mengurangi otomatis severity. | IDOR membuka bukti bayar/alamat pembeli lain; reuse token mengambil alih akun; pembeli menetapkan pesanan dibayar; manipulasi total diterima; stok kembali berulang; sesi dicabut masih dapat dipakai. | Blokir demo/rilis; perbaiki dan uji ulang skenario terkait. |
| Medium | Dampak nyata tetapi terbatas, tanpa jalur terbukti menuju pengambilalihan akun, akses data pribadi, manipulasi pembayaran/stok, atau gangguan utama yang luas. Jika rantai dampak lebih besar terbukti, naikkan severity. | Query periode tidak dibatasi menyebabkan perlambatan terbatas; akses agregat omzet oleh role salah tanpa akses data pribadi; pencatatan aksi sekunder kurang lengkap tanpa hilangnya audit transaksi penting. | Boleh ditunda hanya dengan alasan, penanggung jawab, tanggal target, penerimaan risiko, dan jadwal peninjauan. |
| Low | Kekurangan penguatan atau informasi nonrahasia dengan pengaruh kecil, tanpa jalur eksploitasi bermakna yang terbukti. | Respons mengungkap versi komponen yang tidak memiliki kerentanan berlaku pada penilaian; teks galat memberi detail nonrahasia tanpa path/rahasia/data pribadi. | Boleh ditunda dengan catatan yang sama seperti Medium; tinjau bila muncul rantai eksploitasi baru. |

Kebocoran secret aplikasi, hash password, atau token aktif tidak bisa dianggap sekadar informasi versi. Tingkat akhir tetap mengikuti dampak eksploitasi yang terbukti. Peringatan scanner atau header yang hilang juga tidak dinilai dari namanya saja, melainkan dari perilaku dan efek nyatanya. Untuk kerentanan dependensi, cek advisory, apakah komponennya benar-benar terpakai di jalur kode, serta dampaknya; cantumkan rating vendor kalau ada beserta alasan rating proyek. Rating tidak boleh diturunkan hanya supaya lolos bug bar.

## Penerapan pada tahap verifikasi

1. Catat temuan lengkap dengan SR, AC, use case, komponen/route, revisi commit, dan lingkungan uji. Reproduksi memakai akun/data uji, dan jangan menyalin token atau password asli ke laporan.
2. Bedakan antara rancangan yang belum lengkap, kontrol yang memang belum dibuat, dan bug yang terbukti gagal. Kontrol yang gagal saat diuji tetap dihitung gagal meskipun implementasinya baru tahap awal.
3. Penguji dan pengembang menilai severity berdasarkan bukti dampak dan prasyarat. Kalau belum cukup jelas, biarkan berstatus **perlu triase**—temuan yang berpotensi Critical/High tetap menahan kelulusan sampai selesai ditriase.
4. Untuk temuan Critical/High, siapkan perbaikan beserta bukti uji ulangnya. Cek juga jalur lain yang memakai kontrol serupa (misalnya semua rute penyajian file atau semua rute administrasi akun).
5. Penundaan temuan Medium/Low harus disetujui dan dicatat lengkap oleh penanggung jawab proyek/rilis yang ditunjuk kelompok (ini peran di tim proyek, bukan role aplikasi). Tanpa nama penerima risiko dan catatan lengkap, penundaan tidak sah.
6. Demo/rilis baru bisa dinyatakan layak kalau tidak ada Critical/High yang terbuka atau belum ditriase, dan semua penundaan Medium/Low sudah terdokumentasi. Pengujian penerimaan keamanan juga harus sudah ada hasilnya; poin yang belum dites tidak boleh dianggap lulus. Untuk skenario yang masih bergantung pada gap desain, putuskan aturannya dulu sebelum menyimpulkan hasil.

## Format catatan temuan dan penundaan

Pakai tabel ini kalau memang ada temuan; tulisan “belum diisi” bukan data temuan atau persetujuan.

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

[Matriks risiko](risk-matrix.md) dipakai untuk memprioritaskan skenario ancaman sebelum ada bug nyata, sedangkan bug bar menentukan apakah temuan menghalangi demo/rilis. Risiko residual sedang (misalnya karena peluangnya rendah) tetap bisa menjadi temuan High kalau kontrolnya terbukti jebol dan membocorkan data pribadi.

Batasan yang memang sudah disepakati di desain—seperti kemungkinan daftar ulang setelah blokir, validasi alamat tanpa geolokasi, dan audit append-only hanya di level aplikasi—bukan alasan untuk meloloskan bug Critical/High (misalnya kebocoran audit lewat HTTP). Verifikasi bukti bayar manual yang rawan pemalsuan tetap butuh prosedur operasional tersendiri; kalau aplikasi sampai otomatis menandai pesanan `dibayar` hanya karena upload bukti, itu pelanggaran SR-26 dan dinilai sesuai dampaknya.

Daftar temuan dan bukti hasil pengujian aplikasi tidak dicatat di dokumen ini—bukti verifikasi disimpan di `docs/evidence/` sesuai arsitektur.
