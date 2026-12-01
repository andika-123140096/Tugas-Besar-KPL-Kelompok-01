# Use case Warung Komok

Tahap SDL: Requirements. Baseline: [README desain](../design/README.md), [arsitektur](../design/architecture.md), [ERD](../design/erd.md), dan [DFD](../design/dfd.md), 12 November 2026, dengan pembaruan keputusan autentikasi, pemulihan, dan seed owner pada 14 November 2026. Daftar ini diturunkan dari desain, bukan hasil pengamatan fitur yang sudah berjalan. Hubungan lengkap dengan abuse case ada di [matriks keterlacakan](README.md#matriks-keterlacakan).

## Aktor dan aturan bersama

Pengunjung belum login. Pembeli mengelola akun, alamat, sesi, keranjang, dan pesanannya sendiri. Staf mengelola produk, pesanan, dan administrasi akun pembeli. Owner mengelola akun staf, pengaturan warung, statistik, serta membaca audit. Owner tidak mendapat hak staf secara otomatis dan tidak dapat mengubah pesanan. Semua role mengelola profil, password, dan sesi sendiri.

Pada setiap alur, kegagalan autentikasi, otorisasi, atau validasi menghentikan operasi sebelum perubahan bisnis. Daftar menggunakan paginasi dan filter; waktu tampilan UTC+7. Aktor sistem pada UC-22 dan operator setup pada UC-23 bukan role pengguna baru. Operator setup memerlukan akses runtime untuk menjalankan seeder. Nomor langkah pada alur menunjukkan urutan normal; skenario serangan dirinci terpisah dalam [abuse case](abuse-cases.md).

<a id="uc-01"></a>

## UC-01 — Registrasi pembeli

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pengunjung membuat akun pembeli. |
| Prasyarat/pemicu | Belum login; mengirim formulir registrasi. |
| Alur normal | 1. Isi identitas, username, telepon, dan password. 2. Server memvalidasi input, password 10–128 karakter, dan keunikan username tanpa peka huruf besar-kecil. 3. Server menetapkan role pembeli dan menyimpan hash password Argon2id. |
| Alternatif | Input tidak valid, username terpakai, atau throttle tercapai: pendaftaran ditolak. Pengisian alamat dapat dilakukan melalui UC-05 sebelum checkout. |
| Hasil | Akun pembeli terbentuk tanpa kemampuan memilih role administratif. |
| DFD dan abuse case | P1, D1, TB1/TB2; AC-01, AC-02, AC-09. |

<a id="uc-02"></a>

## UC-02 — Login

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pembeli, staf, atau owner masuk ke akunnya. |
| Prasyarat/pemicu | Akun tersedia; mengirim username dan password. |
| Alur normal | 1. Server menerapkan limiter. 2. Verifikasi kredensial serta status akun. 3. Regenerasi ID sesi dan buat sesi terautentikasi. 4. Berikan akses sesuai role dan arahkan pembeli ke katalog, staf ke daftar pesanan, serta owner ke audit log. |
| Alternatif | Username salah, password salah, atau akun terkunci: pesan gagal seragam. Batas login terlampaui: 429 dan pencatatan sesuai rancangan audit. |
| Hasil | Sesi baru hanya untuk akun aktif dengan kredensial benar. |
| DFD dan abuse case | P1, D1, D4, TB1/TB2; AC-03, AC-04, AC-30. |

<a id="uc-03"></a>

## UC-03 — Logout

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Semua role mengakhiri sesi yang sedang digunakan. |
| Prasyarat/pemicu | Memiliki sesi login; memilih logout. |
| Alur normal | 1. Kirim aksi logout dengan CSRF valid. 2. Server mengakhiri autentikasi dan menginvalidasi sesi. 3. Pengguna kembali ke akses publik. |
| Alternatif | Token CSRF tidak valid: aksi ditolak. Cookie sesi lama tidak dapat mengakses rute terlindungi sesudah logout. |
| Hasil | Sesi saat ini berakhir; pengakhiran sesi perangkat lain melalui UC-07. |
| DFD dan abuse case | P1, D1, TB1/TB2; AC-04, AC-07. |

<a id="uc-04"></a>

## UC-04 — Mengubah profil sendiri

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Semua role memperbarui nama dan telepon sendiri. |
| Prasyarat/pemicu | Login aktif; membuka pengaturan akun. |
| Alur normal | 1. Tampilkan profil milik sesi login. 2. Pengguna mengubah nama/telepon. 3. Server memvalidasi dan menyimpan field yang diizinkan. 4. Tampilkan hasil dengan output escaping. |
| Alternatif | Input tidak valid, target akun lain, atau field sensitif seperti role disisipkan: tidak boleh mengubah data di luar kewenangan. |
| Hasil | Profil sendiri berubah; salinan pada pesanan lama tidak ikut berubah. |
| DFD dan abuse case | P1, D1, TB1/TB2; AC-05, AC-06, AC-07. |

<a id="uc-05"></a>

## UC-05 — Mengatur alamat pengiriman

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pembeli menyimpan alamat sendiri dalam cakupan layanan. |
| Prasyarat/pemicu | Login sebagai pembeli; membuka `/akun/alamat`. |
| Alur normal | 1. Pilih satu dari empat desa/kelurahan. 2. Isi alamat lengkap dan patokan opsional. 3. Server melakukan trim/validasi dan menyusun wilayah administratif dari konfigurasi. 4. Simpan ke profil; tampilkan pengingat kesesuaian alamat dengan wilayah. |
| Alternatif | Wilayah tidak dilayani, alamat kosong setelah trim, atau teks melewati 255 karakter: ditolak. Staf/owner tidak mendapat akses pengelolaan alamat. |
| Hasil | Alamat pembeli tersimpan; lokasi fisik teks alamat belum terverifikasi otomatis. |
| DFD dan abuse case | P1, D1, TB1/TB2; AC-05, AC-06, AC-08. |

<a id="uc-06"></a>

## UC-06 — Mengubah password sendiri

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Semua role mengganti password melalui pengaturan keamanan sendiri. |
| Prasyarat/pemicu | Login aktif; mengirim password saat ini dan password baru. |
| Alur normal | 1. Server mengikat target ke akun login dan memverifikasi password saat ini. 2. Validasi password baru 10–128 karakter tanpa pemotongan. 3. Simpan hash Argon2id dan audit `password.changed` dalam satu transaksi. 4. Akhiri seluruh sesi akun, termasuk sesi saat ini, dan minta login kembali. |
| Alternatif | Password saat ini salah/tidak ada, password baru di luar batas, atau permintaan lintas akun: ditolak tanpa perubahan hash/sesi. Request lama tidak boleh menghidupkan sesi setelah perubahan berhasil. Semua token reset/setup yang belum dipakai dibatalkan dalam transaksi perubahan password. |
| Hasil | Password diperbarui tanpa kredensial dalam halaman/log; semua sesi lama ditolak dan pengguna login kembali. |
| DFD dan abuse case | P1, D1, D4, TB1/TB2; AC-04, AC-05, AC-07, AC-09. |

<a id="uc-07"></a>

## UC-07 — Melihat dan mengakhiri sesi sendiri

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Semua role meninjau sesi dan mencabut sesi perangkat lain miliknya. |
| Prasyarat/pemicu | Login aktif; membuka `/akun/sesi`. |
| Alur normal | 1. Tampilkan hanya sesi milik sendiri yang belum kedaluwarsa, IP, ringkasan perangkat, waktu, dan penanda sesi saat ini. 2. Pengguna memilih satu sesi lain atau semua sesi lain. 3. Server memeriksa CSRF, password saat ini, dan kepemilikan handle HMAC. 4. Cabut sesi dan catat aksi tanpa pengenal sesi. |
| Alternatif | Password salah, handle asing/tidak dikenal, atau sesi telah kedaluwarsa: tidak ada sesi pengguna lain yang terpengaruh. Sesi saat ini diakhiri dengan UC-03. |
| Hasil | Sesi yang dicabut ditolak pada request berikutnya, termasuk setelah request lama selesai. |
| DFD dan abuse case | P1, D1, D4, TB1/TB2; AC-04, AC-10. |

<a id="uc-08"></a>

## UC-08 — Menggunakan link reset atau setup password

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pemegang link yang sah menetapkan password pembeli/staf sesuai target link. |
| Prasyarat/pemicu | Link dibuat melalui UC-16 atau UC-17 dan diserahkan manual lewat WhatsApp pribadi ke nomor pemilik yang telah dikonfirmasi; membuka `/reset/{token}`. |
| Alur normal | 1. Server mencocokkan token dengan hash tersimpan. 2. Periksa bahwa token adalah link terbaru akun target, berumur paling lama 1 jam, belum dipakai, dan status target mengizinkan. 3. Validasi password baru 10–128 karakter. 4. Gunakan token sekali, simpan hash Argon2id, akhiri semua sesi target, dan catat audit dalam transaksi per akun. Status menunggu password dibuka; target masuk kembali melalui login. |
| Alternatif | Token salah, kedaluwarsa, sudah dipakai, digantikan link baru, atau akun diblokir: ditolak. Penerbitan ulang membatalkan token lama secara atomik. Kanal WhatsApp sudah ditetapkan, tetapi rincian prosedur pembuktian identitas penerima masih perlu ditutup sebelum penggunaan operasional. |
| Hasil | Target dapat menggunakan password baru; reset tidak membuka blokir. Reset owner tidak termasuk alur administrasi yang dirancang. |
| DFD dan abuse case | P1, P5, D1/D4, TB1/TB2; AC-09, AC-11. |

<a id="uc-09"></a>

## UC-09 — Melihat katalog dan foto produk

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pengunjung/pembeli melihat dan mencari produk. |
| Prasyarat/pemicu | Membuka katalog publik atau rute foto produk. |
| Alur normal | 1. Server memvalidasi parameter pencarian/filter/paginasi. 2. Ambil produk dengan query terparameter. 3. Tampilkan teks yang di-escape dan foto melalui route aplikasi. |
| Alternatif | Produk/foto tidak tersedia: respons tanpa membocorkan path internal. Parameter tidak valid tidak boleh menjadi SQL mentah. |
| Hasil | Informasi produk publik dapat dibaca tanpa membuka bukti bayar atau QRIS privat. |
| DFD dan abuse case | P2, D2, D5, TB1/TB2; AC-06, AC-12. |

<a id="uc-10"></a>

## UC-10 — Mengelola keranjang sendiri

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pembeli menambah, mengubah jumlah, melihat, atau menghapus item keranjang sendiri. |
| Prasyarat/pemicu | Login pembeli; produk masih tersedia. |
| Alur normal | 1. Pilih produk dan jumlah positif. 2. Server mengikat item ke akun login dan memvalidasi produk. 3. Simpan item unik per pembeli/produk atau ubah item sendiri. 4. Harga ditampilkan dari produk, bukan harga kiriman browser. |
| Alternatif | Item milik akun lain, jumlah tidak valid, atau produk dihapus: tidak ada perubahan lintas akun. Keranjang tidak menjadi sumber harga checkout. |
| Hasil | Keranjang sendiri berubah tanpa mengubah stok sebelum checkout. |
| DFD dan abuse case | P2, D2, TB1/TB2; AC-07, AC-13. |

<a id="uc-11"></a>

## UC-11 — Checkout

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pembeli membuat pesanan dari keranjang sendiri. |
| Prasyarat/pemicu | Login pembeli, keranjang valid, alamat lengkap dalam wilayah layanan, stok cukup, QRIS telah diatur. |
| Alur normal | 1. Baca profil dan validasi ulang alamat. 2. Baca harga/stok produk dan pasangan ongkir/QRIS pengaturan secara konsisten. 3. Hitung total server. 4. Dalam transaksi, kurangi stok bersyarat, buat pesanan beserta salinan data/item dan audit. 5. Tetapkan `menunggu_pembayaran`, batas 1 jam, dan tampilkan ringkasan. |
| Alternatif | Stok tidak cukup, produk dihapus, alamat tidak valid, atau QRIS kosong: tidak membuat perubahan sebagian. Checkout tidak menerima harga/ongkir/wilayah administratif dari browser sebagai kebenaran. |
| Hasil | Pesanan dan stok konsisten; perubahan profil/harga/pengaturan berikutnya tidak mengubah pesanan lama. |
| DFD dan abuse case | P3, D1, D2, D3, D4, D6, TB1/TB2; AC-08, AC-14, AC-15, AC-16, AC-28, AC-30. |

<a id="uc-12"></a>

## UC-12 — Melihat riwayat dan detail pesanan sendiri

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pembeli melihat daftar, detail, dan status pesanannya sendiri. |
| Prasyarat/pemicu | Login pembeli; meminta daftar/detail pesanan. |
| Alur normal | 1. Filter daftar dengan pemilik dari sesi. 2. Periksa kepemilikan saat membuka detail. 3. Tampilkan salinan item, tujuan, total, status, dan alasan penolakan bila ada. |
| Alternatif | ID pesanan lain atau tidak tersedia: tidak membocorkan data pribadi maupun file terkait. |
| Hasil | Pembeli membaca riwayat miliknya; penghapusan produk/staf tidak merusak salinan riwayat. |
| DFD dan abuse case | P4, D3, TB1/TB2; AC-06, AC-17, AC-22. |

<a id="uc-13"></a>

## UC-13 — Melihat QRIS dan mengunggah bukti pembayaran

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Pembeli membayar menggunakan QRIS pesanan dan menyerahkan gambar bukti pembayaran. |
| Prasyarat/pemicu | Login sebagai pemilik pesanan; pembayaran masih dapat diajukan menurut status dan batas waktunya. |
| Alur normal | 1. Tampilkan QRIS yang dirujuk pesanan. 2. Pembeli melakukan pembayaran di luar aplikasi. 3. Server memeriksa pemilik, status/waktu dan gambar. 4. Simpan hasil re-encode secara privat lalu ubah menjadi `menunggu_verifikasi` dan catat upload. |
| Alternatif | Gambar tidak valid, akses asing, status tidak cocok, atau waktu server `>= expires_at`: ditolak tanpa membuka pesanan final. Status dan waktu diperiksa ulang setelah row pesanan dikunci; jika upload diterima sebelum tenggat, staf tetap dapat meninjaunya setelah tenggat. |
| Hasil | Bukti tersedia bagi pemilik dan staf; upload tidak otomatis menyatakan pembayaran sah. |
| DFD dan abuse case | P4, D3, D4, D5, TB1/TB2; AC-17, AC-18, AC-19, AC-20. |

<a id="uc-14"></a>

## UC-14 — Memverifikasi atau menolak pembayaran

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Staf menilai pembayaran pesanan yang menunggu verifikasi. |
| Prasyarat/pemicu | Login staf; detail dan bukti pembayaran tersedia. |
| Alur normal | 1. Staf memeriksa detail dan bukti secara manual. 2. Staf mengonfirmasi menjadi `dibayar` atau menolak dengan alasan wajib maksimal 200 karakter. 3. Service memvalidasi transisi dan menyimpan aktor/audit dalam transaksi. 4. Saat ditolak, kembalikan stok produk yang masih ada. |
| Alternatif | Role lain, transisi tidak cocok, alasan penolakan kosong, atau aksi bersamaan kalah: tidak boleh menyebabkan perubahan sebagian atau stok ganda. Prosedur pencocokan transaksi pembayaran perlu diperinci secara operasional. |
| Hasil | Keputusan pembayaran tercatat; pembeli dapat membaca status dan alasan. |
| DFD dan abuse case | P4, D2, D3, D4, D5, TB1/TB2; AC-19, AC-20, AC-21, AC-22. |

<a id="uc-15"></a>

## UC-15 — Mengirim dan menyelesaikan pesanan

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Staf memperbarui proses pengiriman dan penyelesaian. |
| Prasyarat/pemicu | Login staf; pesanan berada pada status asal yang sah. |
| Alur normal | 1. Staf membuka detail pesanan. 2. Ubah `dibayar` menjadi `dikirim`, kemudian `dikirim` menjadi `selesai` sesuai kejadian operasional. 3. Service mengubah status bersyarat dan menulis audit secara atomik. 4. Isi `completed_at` pada penyelesaian pertama. |
| Alternatif | Lompatan status, aksi ulang pada pesanan final, atau role tidak berwenang: tidak mengubah status, waktu selesai, atau stok. |
| Hasil | Status akhir dan tanggal omzet konsisten; `selesai` bersifat final. |
| DFD dan abuse case | P4, D3, D4, TB1/TB2; AC-21, AC-22. |

<a id="uc-16"></a>

## UC-16 — Administrasi akun pembeli

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Staf membuat reset, memblokir, atau membuka blokir pembeli. |
| Prasyarat/pemicu | Login staf; memilih akun target pembeli. |
| Alur normal | 1. Server memeriksa role target. 2. Reset/blokir memaksa logout target sesuai desain. 3. Reset menghasilkan link berumur 1 jam yang ditampilkan sekali, membatalkan token lama akun target secara atomik; blokir menyimpan status dan alasan wajib 1–255 karakter pada akun serta audit, mencabut sesi dan token yang belum dipakai. 4. Buka blokir merupakan aksi eksplisit yang langsung mengaktifkan password yang ada; alasan aktif dikosongkan, riwayatnya tetap di audit. Sesi/link lama tidak pulih. 5. Catat aksi administrasi. 6. Setelah identitas dan nomor pemilik dipastikan, staf menyerahkan link manual melalui WhatsApp pribadi ke nomor yang telah dikonfirmasi. |
| Alternatif | Target staf/owner, reset terhadap akun diblokir, atau akses tanpa kewenangan: ditolak. Blokir tidak otomatis membatalkan pesanan menunggu pembayaran. |
| Hasil | Hanya akun pembeli target yang terpengaruh; staf tidak mendapat halaman sesi pengguna lain. |
| DFD dan abuse case | P5, D1, D4, TB1/TB2; AC-06, AC-07, AC-11, AC-23, AC-27. |

<a id="uc-17"></a>

## UC-17 — Administrasi akun staf

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Owner membuat, mereset, atau menghapus permanen akun staf. |
| Prasyarat/pemicu | Login owner; mengirim aksi dengan target staf. |
| Alur normal | 1. Server membatasi target ke staf. 2. Akun baru nonaktif sampai setup password; link ditampilkan sekali. 3. Reset memaksa logout target; setiap penerbitan ulang membatalkan token lama akun target secara atomik. 4. Setelah konfirmasi username target, penghapusan menghapus sesi/token milik staf serta menulis audit dalam transaksi; referensi historis menjadi NULL, salinan identitas tetap ada. 5. Setelah identitas dan nomor pemilik dipastikan, owner menyerahkan link setup/reset manual melalui WhatsApp pribadi ke nomor yang telah dikonfirmasi. |
| Alternatif | Target pembeli/owner atau akses oleh staf: ditolak. Token pengguna lain yang dibuat staf terhapus tetap mengikuti masa berlaku, dengan `created_by` menjadi NULL. |
| Hasil | Administrasi staf selesai tanpa menghapus riwayat pesanan atau audit. |
| DFD dan abuse case | P5, D1, D3, D4, TB1/TB2; AC-06, AC-07, AC-11, AC-24, AC-27. |

<a id="uc-18"></a>

## UC-18 — Mengelola produk dan stok

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Staf menambah, mengubah, atau menghapus produk beserta foto dan stok. |
| Prasyarat/pemicu | Login staf; mengirim perubahan produk. |
| Alur normal | 1. Validasi teks, harga/stok nonnegatif, dan foto opsional. 2. Simpan perubahan melalui service; catat perubahan stok sesuai rancangan audit. 3. Penghapusan permanen menghapus item keranjang dan memutus referensi produk pada item pesanan tanpa menghapus salinannya. 4. Bersihkan foto setelah commit penghapusan. |
| Alternatif | Role tidak sesuai, input/upload tidak valid, atau konflik dengan checkout/pengembalian stok: tolak atau rollback tanpa perubahan sebagian. |
| Hasil | Katalog dan stok benar; pesanan aktif tetap diproses memakai salinan item produk terhapus. |
| DFD dan abuse case | P6, D2, D3, D4, D5, TB1/TB2; AC-06, AC-18, AC-25. |

<a id="uc-19"></a>

## UC-19 — Melihat statistik warung

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Owner melihat jumlah pesanan dan omzet produk harian. |
| Prasyarat/pemicu | Login owner; memilih periode 7 atau 30 hari. |
| Alur normal | 1. Validasi periode. 2. Hitung jumlah semua pesanan berdasarkan `created_at`. 3. Hitung omzet produk hanya pesanan selesai berdasarkan `completed_at`, sebesar `total - shipping_fee`. 4. Tampilkan dua chart dalam UTC+7, termasuk hari ini dan hari tanpa transaksi bernilai nol. |
| Alternatif | Role lain atau periode di luar pilihan: ditolak; tidak menjalankan query bebas atau menampilkan detail pribadi yang tidak diperlukan. |
| Hasil | Dua agregat sesuai definisi bisnis; tidak ada ekspor atau tabel statistik baru. |
| DFD dan abuse case | P6, D3, TB1/TB2; AC-22, AC-26. |

<a id="uc-20"></a>

## UC-20 — Membaca audit log

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Owner menelusuri aksi penting pada sistem. |
| Prasyarat/pemicu | Login owner; membuka daftar audit dengan filter/paginasi. |
| Alur normal | 1. Otorisasi owner pada daftar dan detail `/owner/audit-log/{auditLog}`. 2. Baca 20 peristiwa per halaman, urut waktu terbaru lalu ID terbaru; filter aksi, pencarian literal username salinan pelaku, serta tanggal awal/akhir inklusif dalam WIB. 3. Tampilkan salinan aktor/target, waktu WIB, IP, aksi enum, dan metadata terpilih per aksi dengan escaping. Username percobaan login tidak dianggap identitas terverifikasi. |
| Alternatif | Role lain atau percobaan edit/hapus audit melalui aplikasi: ditolak. Password, token, link reset, dan pengenal/payload sesi tidak boleh masuk log. |
| Hasil | Riwayat dapat dibaca meski staf/produk telah dihapus; audit hanya tambah melalui aplikasi. |
| DFD dan abuse case | P6, D4, TB1/TB2; AC-06, AC-27. |

<a id="uc-21"></a>

## UC-21 — Mengatur ongkir dan QRIS

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Owner melihat/mengubah ongkir tetap dan gambar QRIS warung. |
| Prasyarat/pemicu | Login owner; membuka `/owner/pengaturan`. |
| Alur normal | 1. Tampilkan pengaturan/pratinjau yang diotorisasi. 2. Validasi ongkir rupiah bulat Rp0–Rp4.294.967.295 dan QRIS JPEG/PNG maksimal 2 MiB (2.097.152 byte), 2048 × 2048 piksel. 3. Simpan pengaturan pada baris `id=1` bersama audit `settings.updated`. 4. Pakai nama baru untuk QRIS baru dan pertahankan file yang dirujuk pesanan lama. |
| Alternatif | Role lain, tarif/gambar tidak valid, atau transaksi batal: tidak mengubah pengaturan dan bersihkan unggahan baru yang tersisa. Jika hasil commit tidak dapat dipastikan, pertahankan file agar referensi yang mungkin sudah tersimpan tidak rusak. QRIS awal kosong menyebabkan checkout ditolak. |
| Hasil | Pesanan baru memakai pengaturan baru; pesanan lama tetap memakai salinannya. Tidak ada pengaturan wilayah atau konfigurasi keamanan melalui halaman ini. |
| DFD dan abuse case | P8, D4, D5, D6, TB1/TB2; AC-07, AC-18, AC-28, AC-30. |

<a id="uc-22"></a>

## UC-22 — Menjalankan kedaluwarsa dan pembersihan otomatis

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Scheduler internal mengakhiri pesanan menunggu pembayaran yang kedaluwarsa dan membersihkan data sementara. |
| Prasyarat/pemicu | Proses `schedule:work` pada container app berjalan; pemeriksaan kedaluwarsa pesanan dan pembersihan token reset kedaluwarsa terjadwal setiap menit. |
| Alur normal | 1. Periksa pesanan setiap menit dan pilih pesanan yang memenuhi status serta tenggat. 2. Ubah menjadi `dibatalkan`, kembalikan stok produk yang masih ada, dan tulis `order.expired` secara atomik. 3. Bersihkan token kedaluwarsa dan baris sesi tidak aktif 30 hari sesuai DFD. |
| Alternatif | Aksi status lain sudah menang atau produk terhapus: tidak mengembalikan stok dua kali dan tidak membuat ulang produk. Supervisord memulai ulang proses yang mati; keterlambatan proses perlu ditinjau. |
| Hasil | Pesanan kedaluwarsa dibatalkan konsisten; pembersihan tidak menghapus sesi aktif atau riwayat bisnis. Masa autentikasi sesi tetap 120 menit, berbeda dari pembersihan baris 30 hari. |
| DFD dan abuse case | P7, D1, D2, D3, D4, TB2; AC-16, AC-20, AC-22, AC-29. |

<a id="uc-23"></a>

## UC-23 — Menyiapkan owner pertama melalui seeder

| Bagian | Spesifikasi |
| --- | --- |
| Aktor dan tujuan | Operator setup dengan akses runtime membuat owner pertama; bukan role aplikasi tambahan. |
| Prasyarat/pemicu | Menjalankan seeder khusus setup pada container app; nama, username, telepon, dan password disediakan melalui environment. |
| Alur normal | 1. Validasi kelengkapan identitas sesuai ERD dan password 10–128 karakter. 2. Kunci baris `store_settings.id=1` dalam transaksi untuk menyerialisasi pemeriksaan bahwa owner belum ada serta keunikan username tanpa peka huruf besar-kecil. 3. Tetapkan role owner dan akun aktif di server; simpan hash Argon2id. 4. Tulis akun dan audit `owner.seeded` dengan aktor sistem dalam satu transaksi. 5. Tampilkan hasil tanpa kredensial. |
| Alternatif | Owner sudah ada: pertahankan akun tanpa mengubah password/role. Environment tidak lengkap, password tidak valid, atau username dipakai akun lain: tolak tanpa promosi role/perubahan sebagian. Seed bersamaan tidak boleh membuat owner awal ganda. Gagal audit membatalkan pembuatan. |
| Hasil | Owner awal dapat login melalui UC-02. Tidak ada kredensial bawaan, endpoint HTTP seed, atau perluasan menjadi reset owner. Audit sistem tidak mengidentifikasi orang pemegang akses runtime. |
| DFD dan abuse case | E5, P5, D1/D4/D6, TB2; jalur internal di dalam TB1; AC-31. |
