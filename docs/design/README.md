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

## Wilayah layanan dan alamat pengiriman

Patokan asal pengiriman adalah [MBK Markas Besar Komok](https://maps.app.goo.gl/4gwdwY9q5KhaTZvo7), pada koordinat `-5.376525, 105.288189`, sesuai titik yang dikonfirmasi pengguna. Cakupan awal ditetapkan berdasarkan pilihan desa/kelurahan berikut, bukan radius atau perhitungan jarak otomatis.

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

## Riwayat keputusan

| Tanggal | Keputusan | Alasan | Dampak |
| --- | --- | --- | --- |
| 11 Nov 2026 | Satu tabel `users` dengan tiga role, hak akses dua lapis (middleware role dan Policy) | Sederhana, mudah diuji | architecture.md, erd.md |
| 11 Nov 2026 | Salinan data di `order_items`, `orders`, dan `audit_logs` | Riwayat tetap benar walau produk, daftar area, atau akun staf berubah | erd.md |
| 11 Nov 2026 | Stok per produk, batas bayar 1 jam, ongkir tetap | Ditambahkan ke desain, berbeda dari proposal | erd.md, dfd.md |
| 12 Nov 2026 | Tambah `rejection_reason` di `orders` | Pembeli dan staf perlu tahu alasan penolakan | erd.md, dfd.md |
| 12 Nov 2026 | Tambah `regency` dan `province` di `users`, diisi server dari daftar area | Profil pembeli lengkap, checkout tetap menyalin dari daftar terbaru | erd.md |
| 12 Nov 2026 | Tambah tombol Buka blokir (`/staf/pembeli/{user}/buka-blokir`), reset ditolak untuk akun yang diblokir | Menghindari blokir terbuka lewat link reset | dfd.md (P5) |
| 12 Nov 2026 | Blokir tidak lagi membatalkan pesanan Menunggu pembayaran | Pesanan sudah kedaluwarsa otomatis lewat scheduler, mengurangi kompleksitas | dfd.md (P5, P7) |
| 12 Nov 2026 | Aksi audit dibuat enum di kode, jenis aksi dikurangi | Konsisten dan lebih ringkas | erd.md, architecture.md |
| 12 Nov 2026 | Scheduler jadi proses kedua di container app, container tetap 3 | Batasan infrastruktur | architecture.md |
| 12 Nov 2026 | Zona waktu UTC+7, paginasi dan filter wajib di semua daftar, aturan password 10 karakter | Ketentuan umum | architecture.md |
| 12 Nov 2026 | Pertahankan hapus permanen produk dan staf; pengembalian stok melewati produk yang sudah dihapus | Keputusan pengguna, riwayat memakai salinan data | erd.md, dfd.md |
| 12 Nov 2026 | Pertahankan pengelolaan sesi sendiri untuk semua role | Pengguna ingin bisa mengelola sesi aktif | architecture.md, erd.md, dfd.md |
| 12 Nov 2026 | Statistik dibatasi ke chart jumlah pesanan dan omzet produk | Kebutuhan statistik sederhana | architecture.md, erd.md |
| 12 Nov 2026 | Wilayah layanan tetap Jati Agung, Lampung Selatan, Lampung, Indonesia | Hanya melayani satu kecamatan; menggantikan asumsi banyak area | architecture.md, erd.md, dfd.md |
| 12 Nov 2026 | Tambah satu baris `store_settings` untuk ongkir dan QRIS yang diatur owner | Pengaturan operasional melalui aplikasi | architecture.md, erd.md, dfd.md |
| 12 Nov 2026 | Ganti cakupan satu kecamatan menjadi Way Huwi, Perumnas Way Kandis, Pematang Wangi, dan Way Kandis | Keputusan setelah riset kedekatan dengan titik MBK; menggantikan keputusan wilayah tunggal sebelumnya | README.md, architecture.md, erd.md, dfd.md |
| 12 Nov 2026 | Desa/kelurahan dipilih; wilayah administratif diturunkan server; alamat lengkap bebas wajib maksimal 255 karakter dan patokan opsional terpisah | Form alamat sederhana dengan pasangan wilayah yang konsisten | README.md, architecture.md, erd.md, dfd.md |
| 12 Nov 2026 | Perjelas pengaturan untuk semua role: akun/keamanan bersama, alamat hanya pembeli, warung hanya owner | Menindaklanjuti pembagian halaman pengaturan | README.md, architecture.md, erd.md, dfd.md |
| 12 Nov 2026 | Tambah baseline dokumen keamanan dengan use case turunan desain dan keterlacakan UC–AC–SR–RISK–TH–AS; format Markdown rinci proporsional | Menyambungkan use case dan abuse case sesuai arahan dosen serta keputusan pengguna | docs/security/, README.md |
| 12 Nov 2026 | Gunakan matriks risiko 3×3 (1–2 rendah, 3–4 sedang, 6–9 tinggi); bug bar memblokir Critical/High sebelum demo/rilis, penundaan Medium/Low wajib memiliki alasan, penanggung jawab, target, dan penerimaan risiko | Metode penilaian dan batas kelulusan disepakati pengguna; risiko residual tetap estimasi sampai diuji | docs/security/risk-matrix.md, docs/security/bug-bar.md, README.md |
