# Desain Warung Komok

Folder ini berisi artefak tahap Design (SDL, Minggu 2): arsitektur, ERD, dan DFD dengan trust boundary. Dokumen ini adalah turunan dari "Desain Warung Komok" (keputusan diskusi 11 November 2026).

## Isi folder

| Berkas | Isi | Tahap SDL |
| --- | --- | --- |
| [architecture.md](architecture.md) | Diagram komponen dan konektor, posisi kontrol keamanan, design requirements | Design |
| [erd.md](erd.md) | ERD, tipe kolom, constraint, indeks | Design |
| [dfd.md](dfd.md) | DFD level 0 dan 1, trust boundary, daftar elemen untuk STRIDE | Design |

Artefak keamanan tahap Requirements dan Design tersedia di [README keamanan](../security/README.md): daftar use case, security requirements, abuse case, matriks risiko, bug bar, [tabel STRIDE](../security/stride.md), dan [attack surface](../security/attack-surface.md). Setiap abuse case terhubung ke use case dan kontrol yang diturunkan dari desain ini. Status kontrol masih rancangan/belum diverifikasi, bukan bukti implementasi aman.

## Sumber diagram

Semua diagram ditulis dengan Mermaid di dalam berkas `.md`, jadi sumbernya ikut tersimpan di repositori dan tampil otomatis di GitHub dan GitLab. Panduan proyek meminta gambar (PNG atau SVG) beserta sumbernya. Untuk laporan, ekspor tiap diagram ke PNG atau SVG (misalnya lewat mermaid.live atau `mermaid-cli`), simpan di folder ini dengan nama yang sama, dan tetap simpan sumber `.md`-nya.

## Catatan dan asumsi

- **Role.** Panduan proyek menyebut dua role (Admin dan User Biasa). Aplikasi ini memakai tiga role: pembeli (setara User Biasa), staf, dan owner (keduanya level Admin dengan pembagian tugas). Hal ini perlu dikonfirmasi ke dosen pada Minggu 1 atau 2.
- **Tipe kolom.** Tipe, panjang, dan constraint di `erd.md` adalah usulan. Sesuaikan saat migrasi ditulis dan catat perubahannya di riwayat keputusan di bawah.
- **Isi dokumen mengikuti desain terbaru.** Bila kode berubah dari desain ini, perbarui dokumen dan tambahkan baris di riwayat keputusan.

## Ruang lingkup yang disepakati

- Produk dan akun staf tetap dapat dihapus permanen. Riwayat pesanan dan audit memakai salinan data; detail aturan penghapusan ada di `erd.md`.
- Pembeli, staf, dan owner dapat melihat serta mengakhiri sesi miliknya sendiri. Staf dan owner tidak mengelola sesi pengguna lain lewat halaman ini.
- Statistik owner berupa dua chart sederhana: jumlah pesanan dibuat dan omzet produk dari pesanan selesai, dengan pilihan 7 atau 30 hari.
- Pengiriman dibatasi ke empat desa/kelurahan pada tabel wilayah layanan di bawah. Daftar tetap disimpan di konfigurasi aplikasi, dengan satu ongkir tetap untuk seluruh wilayah layanan.
- Semua role memiliki pengaturan akun untuk profil, password, dan sesi sendiri. Pembeli memiliki tambahan alamat pengiriman; owner memiliki tambahan pengaturan warung untuk ongkir dan QRIS.
- Owner mengatur ongkir tetap dan gambar QRIS di `/owner/pengaturan`. Cakupan pengaturan ini mengikuti pembahasan ongkir dan QRIS; konfigurasi keamanan tetap dikelola di aplikasi.
- Ongkir dan referensi gambar QRIS disalin saat checkout. Perubahan pengaturan berlaku untuk pesanan baru.

## Autentikasi dan pemulihan akun

- Password pada registrasi, perubahan, reset, setup staf, dan seed owner memiliki panjang **10–128 karakter**. Input di luar batas ditolak, bukan dipotong. Hash tetap memakai Argon2id.
- Perubahan password melalui pengaturan akun mewajibkan password saat ini. Setelah perubahan berhasil, **semua sesi akun tersebut berakhir**, termasuk sesi perangkat yang dipakai mengganti password; pengguna harus login kembali. Request lama tidak boleh menghidupkan kembali sesi yang sudah diakhiri.
- Hanya **link reset/setup terbaru untuk akun target yang sama** yang boleh berlaku. Penerbitan link baru membatalkan token lama yang belum dipakai dalam transaksi yang sama; link baru tetap berlaku 1 jam dan sekali pakai.
- Staf/owner menyerahkan link secara manual melalui **WhatsApp pribadi ke nomor pemilik akun yang telah dikonfirmasi**. Petugas wajib memastikan identitas penerima dan keterkaitan nomor dengan akun target sebelum membuat/menyerahkan link. Nilai nomor pada profil saja bukan bukti identitas; bila penerima tidak dapat dikonfirmasi, link tidak diserahkan. Tidak ada integrasi atau pengiriman WhatsApp otomatis.
- Owner pertama dibuat melalui **seeder khusus setup**, menggunakan nama, username, telepon, dan password dari environment tanpa kredensial bawaan dalam kode. Seeder memvalidasi input, menetapkan role owner di server, dan menyimpan hash Argon2id. Kredensial tidak boleh dicetak atau dicatat dalam log.
- Seeder hanya membuat owner ketika belum ada owner. Eksekusi ulang mempertahankan akun yang sudah ada; benturan username tidak mengubah role/password akun lain. Pemeriksaan dan pembuatan harus diserialisasi agar seed bersamaan tidak membuat beberapa owner awal. Alur ini memerlukan akses runtime, tanpa endpoint HTTP, dan tidak menjadi mekanisme reset owner. Lihat UC-23 dan AC-31 pada dokumen keamanan.

Keputusan ini masih berupa rancangan; implementasi dan efektivitas kontrol belum diverifikasi. Parameter biaya Argon2id serta detail teknis yang belum diputuskan tetap mengikuti [gap spesifikasi keamanan](../security/README.md#gap-spesifikasi-dan-tindak-lanjut).

## Wilayah layanan dan alamat pengiriman

Patokan asal pengiriman adalah [MBK Markas Besar Komok](https://maps.app.goo.gl/4gwdwY9q5KhaTZvo7), pada koordinat `-5.376525, 105.288189`. Cakupan awal ditetapkan berdasarkan pilihan desa/kelurahan berikut, bukan radius atau perhitungan jarak otomatis.

| Desa/Kelurahan | Kecamatan | Kabupaten/Kota | Provinsi | Negara |
| --- | --- | --- | --- | --- |
| Way Huwi | Jati Agung | Lampung Selatan | Lampung | Indonesia |
| Perumnas Way Kandis | Tanjung Senang | Bandar Lampung | Lampung | Indonesia |
| Pematang Wangi | Tanjung Senang | Bandar Lampung | Lampung | Indonesia |
| Way Kandis | Tanjung Senang | Bandar Lampung | Lampung | Indonesia |

Tabel ini menjadi acuan pemetaan wilayah di arsitektur, ERD, dan DFD. Jatimulyo, Fajar Baru, Kelurahan Tanjung Senang, serta Labuhan Dalam belum termasuk cakupan awal. Nama kecamatan Tanjung Senang tidak berarti seluruh kelurahannya dilayani.

| Field alamat pembeli | Cara pengisian | Aturan |
| --- | --- | --- |
| Desa/Kelurahan | Satu pilihan dari empat wilayah layanan | Wajib, divalidasi kembali di server |
| Kecamatan, kabupaten/kota, provinsi, negara | Ditampilkan otomatis dari pemetaan desa/kelurahan | Nilai disusun server, tidak mempercayai nilai kiriman browser |
| Alamat lengkap | Satu kolom teks bebas untuk jalan, gang, nomor rumah, RT/RW, dusun atau perumahan | Wajib, setelah trim tidak kosong, maksimal 255 karakter |
| Patokan | Teks bebas terpisah, misalnya warna pagar atau bangunan terdekat | Opsional, maksimal 255 karakter |

Contoh alamat lengkap: `Jl. Pulau Damar, Gg. Melati No. 12, RT 003/RW 002`. Form menampilkan keterangan: **"Pastikan alamat berada di desa/kelurahan yang dipilih."** Jalan, gang, nomor rumah, dan RT/RW tidak dipecah menjadi field wajib terpisah. Tidak memerlukan API pencarian jalan atau integrasi peta untuk checkout. Validasi pilihan wilayah tidak membuktikan lokasi fisik alamat teks bebas; pembeli bertanggung jawab mengisi alamat sesuai pilihannya dan staf dapat memeriksa detail alamat saat memproses pesanan.

Saat checkout, server memvalidasi ulang alamat profil, menyusun wilayah dari daftar layanan, lalu menyalin alamat lengkap, patokan, dan wilayah ke pesanan. Perubahan profil berikutnya tidak mengubah tujuan pengiriman pesanan lama.

## Pengaturan per role

| Bagian | Pembeli | Staf | Owner |
| --- | --- | --- | --- |
| Akun: nama dan nomor telepon | Ya | Ya | Ya |
| Keamanan: ubah password dan kelola sesi sendiri | Ya | Ya | Ya |
| Alamat pengiriman | Ya | Tidak | Tidak |
| Warung: ongkir tetap dan gambar QRIS | Tidak | Tidak | Ya |

Pengaturan akun bersama berada di `/akun/*`, dengan alamat pembeli di `/akun/alamat`. Pengaturan warung tetap di `/owner/pengaturan`. Pembagian tampilan juga ditegakkan di server: hanya pembeli yang mengelola alamat pengiriman, dan hanya owner yang mengubah pengaturan warung.

## Arah antarmuka

- Pembeli menggunakan top navbar; staf dan owner menggunakan sidebar. Prioritas penggunaan dan demo adalah laptop, dengan penyesuaian responsif untuk HP.
- Latar dominan putih, ruang kosong lapang, dan aksen merah. Teks serta garis menggunakan warna netral agar tetap terbaca. Detail token warna, ukuran, dan tipografi disusun dan ditinjau sebelum implementasi frontend.
- Setiap fitur utama memiliki halaman sendiri; katalog dan keranjang terpisah. Pengaturan profil, password, sesi, dan alamat juga berupa halaman terpisah. Pengaturan warung tetap mencakup ongkir dan QRIS di `/owner/pengaturan` sesuai ruang lingkup yang sudah ditetapkan.
- Login dan registrasi memakai form di tengah halaman putih. Konten form rata kiri, dengan lebar yang dibatasi untuk keterbacaan.
- Frontend mengikuti skill `frontend-design` dan memakai Tailwind CSS. Alurnya: susun token visual dan wireframe, tinjau terhadap brief Warung Komok, implementasikan, lalu evaluasi tampilan. Fokus keyboard, pesan validasi yang jelas, kontras, serta penghormatan terhadap preferensi pengurangan gerak menjadi bagian pemeriksaan UI.
- Navigasi mengikuti hak akses server; kesamaan tampilan tidak memperluas kewenangan role. Status visual memakai teks/ikon selain warna.

## Riwayat keputusan

| Tanggal | Keputusan | Alasan | Dampak |
| --- | --- | --- | --- |
| 14 Nov 2026 | Gunakan Argon2 dengan varian Argon2id untuk hash password pada registrasi, perubahan, reset, dan setup; driver Laravel `argon2id` | Perubahan algoritma sesuai arahan pengguna | architecture.md, erd.md, serta persyaratan, use case, dan verifikasi di docs/security/. Parameter biaya masih perlu ditetapkan; perubahan ini hanya dokumentasi, belum implementasi atau verifikasi. |
| 14 Nov 2026 | Password 10–128 karakter; perubahan password sendiri memerlukan password saat ini dan mengakhiri semua sesi | Keputusan pengguna mengenai batas password dan sesi | Arsitektur, ERD, DFD, UC-01/UC-06/UC-08, AC-04/AC-09, SR-03/SR-07/SR-23, dan keterlacakan keamanan. Rancangan, belum implementasi atau verifikasi. |
| 14 Nov 2026 | Hanya link reset/setup terbaru yang berlaku; penyerahan manual lewat WhatsApp pribadi ke nomor pemilik yang dikonfirmasi | Keputusan pengguna mengenai penerbitan ulang dan kanal penyerahan | Arsitektur, ERD, DFD, UC-08/UC-16/UC-17, AC-11, SR-08, dan pemodelan ancaman. Rincian prosedur pembuktian identitas masih perlu dirinci sebelum penggunaan operasional. |
| 14 Nov 2026 | Owner pertama dibuat melalui seeder khusus setup; kredensial dari environment, tanpa password bawaan, dan eksekusi ulang mempertahankan owner yang sudah ada | Pilihan pengguna untuk memakai seeder; kontrol setup diturunkan dari pembatasan akses runtime dan rahasia pada desain | Arsitektur, DFD E5/P5, ERD, UC-23, AC-31, SR-27, RISK-31, TH-31, AS-22, dan matriks keterlacakan. Rancangan, belum implementasi atau verifikasi. |
| 14 Nov 2026 | Top navbar pembeli, sidebar staf/owner, prioritas laptop, tampilan putih lapang dengan aksen merah, form login di tengah, serta halaman fitur terpisah mengikuti skill frontend-design dan Tailwind CSS | Preferensi dan pilihan layout pengguna | Acuan antarmuka pada README desain; pembagian hak akses dan proses bisnis tetap mengikuti arsitektur serta dokumen keamanan. |
