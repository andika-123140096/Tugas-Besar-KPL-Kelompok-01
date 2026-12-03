# Desain Warung Komok

Folder ini berisi dokumen desain untuk tahap Design (SDL, Minggu 2): arsitektur sistem, ERD, dan DFD beserta trust boundary-nya, berdasarkan hasil diskusi desain 11 November 2026.

## Isi folder

| Berkas | Isi | Tahap SDL |
| --- | --- | --- |
| [architecture.md](architecture.md) | Diagram komponen dan konektor, posisi kontrol keamanan, design requirements | Design |
| [erd.md](erd.md) | ERD, tipe kolom, constraint, indeks | Design |
| [dfd.md](dfd.md) | DFD level 0 dan 1, trust boundary, daftar elemen untuk STRIDE | Design |

Dokumen keamanan tahap Requirements dan Design ada di [README keamanan](../security/README.md): use case, security requirements, abuse case, matriks risiko, bug bar, [tabel STRIDE](../security/stride.md), dan [attack surface](../security/attack-surface.md). Setiap abuse case terhubung ke use case dan kontrol yang diturunkan dari desain ini. Perlu dicatat, status kontrol di sini masih berupa rancangan, belum berarti implementasinya sudah teruji aman.

## Sumber diagram

Semua diagram sudah dipecah per bagian dan disimpan sebagai gambar statis di folder [`diagram/`](diagram/) agar mudah dibaca langsung di repo maupun dimasukkan ke laporan.

## Catatan dan asumsi

- **Role.** Di panduan proyek tertulis dua role (Admin dan User Biasa). Di aplikasi ini kita bagi jadi tiga role: `pembeli` (setara User Biasa), `staf`, dan `owner` (keduanya level Admin dengan pembagian tugas berbeda). Pembagian ini perlu dikonfirmasi ke dosen di Minggu 1 atau 2.
- **Tipe kolom.** Tipe data, panjang, dan constraint di `erd.md` masih usulan desain dan bisa disesuaikan lagi saat menulis migrasi.
- **Sinkronisasi dokumen.** Kalau nanti ada perubahan di kode yang berbeda dari rancangan ini, bagian dokumen yang terdampak ikut diperbarui.

## Ruang lingkup yang disepakati

- Produk dan akun staf tetap bisa dihapus permanen. Data riwayat pesanan dan audit aman karena memakai salinan data (detail aturannya ada di `erd.md`).
- Pembeli, staf, dan owner bisa melihat serta mengakhiri sesi login miliknya sendiri, tapi staf maupun owner tidak bisa mengelola sesi pengguna lain dari halaman ini.
- Statistik owner menampilkan dua chart sederhana: jumlah pesanan dibuat dan omzet produk dari pesanan selesai, dengan pilihan rentang 7 atau 30 hari.
- Pengiriman dibatasi ke empat desa/kelurahan pada tabel wilayah layanan di bawah. Daftarnya disimpan tetap di konfigurasi aplikasi dengan satu tarif ongkir tetap Rp0–Rp1.000.000 untuk semua wilayah tersebut.
- Semua role punya halaman pengaturan akun untuk profil, password, dan sesi sendiri. Pembeli mendapat tambahan menu alamat pengiriman, sedangkan owner mendapat menu pengaturan warung untuk ongkir dan QRIS di `/owner/pengaturan`. Pengaturan keamanan tetap dikelola di level aplikasi, bukan dari halaman ini.
- Tarif ongkir dan referensi gambar QRIS disalin saat checkout, jadi perubahan pengaturan hanya berlaku untuk pesanan baru.

## Autentikasi dan pemulihan akun

- Panjang password pada registrasi, ganti password, reset, setup staf, dan seed owner dibatasi **10–128 karakter**. Input di luar batas ini langsung ditolak (tidak dipotong), dan hash-nya memakai Argon2id.
- Ganti password lewat pengaturan akun wajib memasukkan password saat ini. Setelah berhasil, **semua sesi akun tersebut langsung berakhir**—termasuk sesi di perangkat yang sedang dipakai—sehingga pengguna harus login ulang. Link reset/setup yang belum terpakai juga ikut dibatalkan dalam transaksi yang sama, dan request lama tidak boleh menghidupkan kembali sesi yang sudah dicabut.
- Hanya **link reset/setup terbaru** untuk akun target yang sama yang berlaku. Kalau link baru dibuat, token lama yang belum dipakai otomatis batal dalam satu transaksi. Masa berlaku link tetap 1 jam dan hanya sekali pakai.
- Staf atau owner menyerahkan link secara manual lewat **WhatsApp pribadi ke nomor pemilik akun yang sudah dikonfirmasi**. Petugas harus memastikan dulu identitas penerima dan kecocokan nomornya sebelum membuat atau mengirim link—nomor yang tertulis di profil saja tidak cukup jadi bukti. Kalau tidak bisa dikonfirmasi, link jangan diberikan. Tidak ada fitur kirim WhatsApp otomatis di aplikasi.
- Akun owner pertama dibuat lewat **seeder khusus setup** dengan mengambil nama, username, telepon, dan password dari file environment (`.env.owner` privat yang di-ignore Git), tanpa kredensial bawaan di dalam kode. Seeder memvalidasi input, menetapkan role `owner` di server, dan menyimpan hash Argon2id. Kredensial tidak boleh dicetak ke layar atau masuk ke log.
- Seeder hanya membuat owner kalau belum ada owner di database. Jika dijalankan ulang, akun yang sudah ada tidak berubah, dan kalau username bentrok, role/password akun lain tidak ikut berubah. Pengecekan dan pembuatan akun harus diserialisasi supaya eksekusi bersamaan tidak membuat dua owner awal. Jalur ini hanya lewat akses runtime (tanpa endpoint HTTP) dan bukan fitur reset password owner. Detailnya bisa dilihat di UC-23 dan AC-31 pada dokumen keamanan.

Ketentuan di atas menjadi acuan sistem. Parameter biaya Argon2id dan detail teknis lain yang belum diputuskan masih tercatat di [gap spesifikasi keamanan](../security/README.md#gap-spesifikasi-dan-tindak-lanjut).

## Wilayah layanan dan alamat pengiriman

Titik asal pengiriman adalah [MBK Markas Besar Komok](https://maps.app.goo.gl/4gwdwY9q5KhaTZvo7) di koordinat `-5.376525, 105.288189`. Cakupan awal ditentukan dari daftar desa/kelurahan di bawah ini, bukan berdasarkan radius atau hitung jarak otomatis.

| Desa/Kelurahan | Kecamatan | Kabupaten/Kota | Provinsi | Negara |
| --- | --- | --- | --- | --- |
| Way Huwi | Jati Agung | Lampung Selatan | Lampung | Indonesia |
| Perumnas Way Kandis | Tanjung Senang | Bandar Lampung | Lampung | Indonesia |
| Pematang Wangi | Tanjung Senang | Bandar Lampung | Lampung | Indonesia |
| Way Kandis | Tanjung Senang | Bandar Lampung | Lampung | Indonesia |

Tabel ini dipakai sebagai acuan pemetaan wilayah di arsitektur, ERD, dan DFD. Wilayah sekitar seperti Jatimulyo, Fajar Baru, Kelurahan Tanjung Senang, dan Labuhan Dalam belum masuk cakupan awal—jadi meskipun kecamatannya Tanjung Senang, tidak semua kelurahan di sana dilayani.

| Field alamat pembeli | Cara pengisian | Aturan |
| --- | --- | --- |
| Desa/Kelurahan | Pilih satu dari empat wilayah layanan | Wajib, dicek ulang di server |
| Kecamatan, kabupaten/kota, provinsi, negara | Ditampilkan otomatis dari pemetaan desa/kelurahan | Disusun oleh server, tidak memakai kiriman dari browser |
| Alamat lengkap | Satu kolom teks bebas untuk jalan, gang, nomor rumah, RT/RW, atau perumahan | Wajib, tidak boleh kosong setelah trim, maksimal 255 karakter |
| Patokan | Teks bebas terpisah, misalnya warna pagar atau bangunan terdekat | Opsional, maksimal 255 karakter |

Contoh pengisian alamat lengkap: `Jl. Pulau Damar, Gg. Melati No. 12, RT 003/RW 002`. Di form ada keterangan: **"Pastikan alamat berada di desa/kelurahan yang dipilih."** Jalan, gang, nomor rumah, dan RT/RW sengaja tidak dipecah ke banyak field, dan kita tidak memakai API peta atau pencarian jalan saat checkout. Karena pilihan wilayah tidak otomatis memverifikasi isi teks alamat secara fisik, pembeli bertanggung jawab mengisi alamat dengan benar dan staf bisa memeriksanya lagi saat memproses pesanan.

Saat checkout, server mengecek ulang alamat di profil, mengisi wilayah dari daftar layanan, lalu menyalin alamat lengkap, patokan, dan wilayahnya ke data pesanan. Kalau nanti profil diubah, alamat pada pesanan lama tidak ikut berubah.

## Pengaturan per role

| Bagian | Pembeli | Staf | Owner |
| --- | --- | --- | --- |
| Akun: nama dan nomor telepon | Ya | Ya | Ya |
| Keamanan: ubah password dan kelola sesi sendiri | Ya | Ya | Ya |
| Alamat pengiriman | Ya | Tidak | Tidak |
| Warung: ongkir tetap dan gambar QRIS | Tidak | Tidak | Ya |

Pengaturan akun bersama ada di `/akun/*`, khusus alamat pembeli di `/akun/alamat`, dan pengaturan warung di `/owner/pengaturan`. Pembatasan ini juga dijaga di server: hanya pembeli yang bisa mengakses halaman alamat, dan hanya owner yang bisa mengubah pengaturan warung.

## Arah antarmuka

- Pembeli memakai navbar atas, sedangkan staf dan owner memakai sidebar tetap setinggi layar pada desktop. Di layar di bawah 1024 px, tombol menu di kanan atas membuka drawer dari kanan dengan dukungan navigasi keyboard dan pengembalian fokus. Menu menandai halaman aktif dan hanya menampilkan fitur yang memang bisa diakses. Avatar akun memakai Boring Avatars varian Marble dari nama lengkap pengguna, dan dialog konfirmasi selalu menyediakan tombol Batal.
- Tampilan memakai font Geist dengan warna identitas Merah Komok (`#B4162B`) di atas latar putih dan abu-abu muda. Beranda menonjolkan informasi wilayah pengantaran. Halaman kerja memakai tabel di layar lebar dan kartu di layar kecil, form dibuat dengan lebar yang nyaman dibaca, serta tab pengaturan akun bisa digulir. Setiap status memakai label teks atau ikon, bukan mengandalkan warna saja.
- Tiap fitur utama dipisah ke halaman masing-masing (katalog dan keranjang terpisah; profil, password, sesi, dan alamat juga terpisah; pengaturan warung tetap di `/owner/pengaturan`).
- Halaman login dan registrasi memakai panel identitas merah di samping form rata kiri pada layar lebar, dan ditumpuk di atas form pada layar kecil.
- Pengerjaan frontend mengikuti skill `frontend-design` dan memakai Tailwind CSS: mulai dari token visual dan wireframe, cek kesesuaiannya dengan kebutuhan Warung Komok, implementasi, lalu evaluasi ulang. Fokus keyboard, pesan error yang jelas, kontras warna, dan dukungan `prefers-reduced-motion` ikut dicek saat review UI.
- Menu navigasi mengikuti hak akses di server, jadi kemiripan tampilan antar-role tidak memberi akses tambahan.
