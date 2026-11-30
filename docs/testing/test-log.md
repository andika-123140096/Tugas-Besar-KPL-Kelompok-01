# Test Log Keamanan Warung Komok

## Status saat dokumen disusun

- **Eksekusi per test case TC-01–TC-27:** 27 berstatus `Lulus`, 0 `Terhalang`, 0 `Gagal`, dan 0 `Belum diuji` pada bukti yang tercatat. TC-19 lulus pada retest ketika Cloudflare Development Mode aktif; hasil header perlu diuji ulang setelah mode sementara itu dimatikan. TC-20 dan TC-21 lulus berdasarkan konfirmasi penguji Andika Dinata; ID run/artefak tidak disertakan.
- **Suite PHPUnit penuh terakhir:** lulus melalui Docker Compose pada base revision `dc42f4b992320c6f4952d36e55d931de23082df5` beserta perubahan working tree yang disebut di bukti: 409 tests, 3.087 assertions, tanpa gagal/skip, exit code 0. Lingkungan dan keluaran ada di [`docs/evidence/unit-tests-2026-11-30.log`](../evidence/unit-tests-2026-11-30.log).
- **Bukti CI sebelumnya:** [`docs/evidence/test-case.log`](../evidence/test-case.log) merekam PHPUnit melalui Docker pada commit `a34ca70f58032a2e19e1d688ad858ebc99f10799`, workflow run `46247158936`, attempt `1`: 386 tests, 2.809 assertions, 11 skipped. Itu merupakan hasil revisi/run lama, terpisah dari eksekusi terbaru.
- **Fuzz vector otomatis:** PHPUnit menguji variasi bentuk/nilai kuantitas keranjang dan file upload MIME/isi tidak cocok atau rusak. Vector ditolak dengan respons validasi dan tanpa perubahan state/file parsial yang diuji; rinciannya dicatat di bawah. Ini bukan fuzzing manual/properti acak dan bukan ZAP.
- **Uji terfokus setelah cutoff tenggat diperbaiki:** `OrderVerificationTest.php` dan `OrderExpiryTest.php`, 8 tests/129 assertions, lulus pada `32c44aa` + working tree; bukti ada di [`docs/evidence/order-deadline-2026-11-30.log`](../evidence/order-deadline-2026-11-30.log).
- **ZAP baseline/spider dan active scan:** dijalankan 2026-11-30 pada aplikasi lokal dalam stack Compose terisolasi dengan database baru; baseline mencatat 0 FAIL/17 WARN/51 PASS dan active scan 0 FAIL/16 WARN/126 PASS. Alert ditinjau manual; dugaan SQLi dinilai false positive pada tes ini, sedangkan alert versi Nginx High masih perlu triase dan header yang hilang perlu ditindaklanjuti. Scan tidak memakai akun dan bukan verifikasi staging/SR-19 penuh. Rincian serta batas cakupan ada di [tinjauan ZAP](../evidence/zap-review-2026-11-30.md); laporan mentah ada di berkas [`zap-baseline`](../evidence/zap-baseline.json) dan [`zap-active`](../evidence/zap-active.json).

## Log per test case

Isi setiap baris setelah test dilakukan. Gunakan `Lulus`, `Gagal`, `Terhalang`, atau `Belum diuji`. `Terhalang` memerlukan alasan dan tindak lanjut; bukan hasil lulus.

| ID | Status | Tanggal / penguji | Revisi & lingkungan | Bukti | Temuan / catatan |
| --- | --- | --- | --- | --- | --- |
| TC-01 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AuthenticationTest::test_registration_sets_buyer_role_and_ignores_sensitive_fields`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; role pembeli dan field role sensitif diuji. |
| TC-02 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AuthenticationTest`, `AuthenticationRateLimitTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; pesan login seragam, limiter percobaan, dan variasi username diuji. |
| TC-03 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AuthenticationSessionTest`, `CsrfProtectionTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; rotasi sesi, logout/replay, dan atribut cookie diuji. |
| TC-04 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AuthorizationTest`, `AccountAdministrationTest`, `LayoutTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; matriks role dan pembatasan rute diuji. |
| TC-05 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AuthorizationTest`, `AccountSessionsTest`, `OrderVerificationTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; batas target lintas akun dan kepemilikan sesi/pesanan diuji. |
| TC-06 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b` + working tree; Docker Compose | `AccountAddressTest`, `CartCheckoutTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; panjang alamat/batas input, mapping wilayah server, serta kuantitas negatif, nol, desimal, teks, array, dan di atas batas ditolak tanpa perubahan keranjang/stok. Vector input tercatat di bagian fuzzing. |
| TC-07 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b` + working tree; Docker Compose | `AuthenticationTest`, `AccountPasswordTest`, `OwnerSeederTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; batas password valid, panjang 9/129 ditolak, whitespace tidak dipotong, hash Argon2id, dan password saat ini salah/tipe tidak sesuai diuji. |
| TC-08 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `PasswordRecoveryTest`, `PasswordRecoveryConcurrencyTest`, `PasswordRecoveryPrivacyTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; token salah/kedaluwarsa/terpakai, penerbitan ulang, dan privasi token diuji. |
| TC-09 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `CsrfProtectionTest`, `AccountAdministrationSecurityTest`, `StoreSettingsTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; mutasi tanpa/dengan token CSRF salah dan efek state diuji. |
| TC-10 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `LayoutTest`, `AccountAddressTest`, `AccountAdministrationSecurityTest`, `AuditHistorySecurityTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; escaping markup pada field/halaman terkait diuji. |
| TC-11 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b` + working tree; Docker Compose | `AccountAdministrationTest`, `AuditHistoryTest`, `AuditHistorySecurityTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; pencarian literal untuk wildcard/markup dan filter tidak sah termasuk nilai bertipe array atau parameter `page` non-numerik ditolak; hasil tidak membuka data di luar cakupan. |
| TC-12 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b` + working tree; Docker Compose | `ImageUploadTest`, `StoreSettingsTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; MIME/isi tidak cocok, file rusak, ukuran, dimensi, re-encode, dan file parsial diuji. Vektor sintetis upload dirinci di bawah; fuzzing manual tidak dijalankan. |
| TC-13 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `ProductCrudTest`, `OrderVerificationTest`, `StoreSettingsTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; foto publik dan akses file privat/target pesanan diuji. |
| TC-14 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b` + working tree; Docker Compose | `CartCheckoutTest::test_checkout_ignores_forged_totals_owner_and_shipping_and_uses_server_snapshots`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; request memalsukan user, harga, total, ongkir, dan wilayah; order memakai sumber server, menyimpan snapshot, dan tidak berubah setelah sumber diubah. |
| TC-15 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b` + working tree; Docker Compose + MySQL | `CheckoutConcurrencyTest::test_two_buyers_competing_for_last_stock_create_at_most_one_order`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; dua checkout bersamaan atas stok terakhir menghasilkan paling banyak satu order dan stok tidak negatif. |
| TC-16 | Lulus | 2026-11-30 / PHPUnit | `32c44aa` + working tree; Docker Compose | `OrderVerificationTest`, `OrderExpiryTest`; [bukti tes cutoff](../evidence/order-deadline-2026-11-30.log) | Waktu `now == expires_at` ditolak tanpa perubahan status, audit, atau file; scheduler membatalkan pesanan saat `expires_at == now`. Transisi role, penolakan, status final, dan audit ikut diuji. Upload memeriksa ulang waktu/status setelah row dikunci; bukti yang diterima sebelum tenggat tetap bisa ditinjau staf. |
| TC-17 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `StoreSettingsTest`, `StoreSettingsConcurrencyTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; batas ongkir, konsistensi snapshot QRIS, dan rollback file diuji. |
| TC-18 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AuditHistoryTest`, `AuditHistorySecurityTest`, `AccountFoundationTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; akses audit, kerahasiaan detail, dan larangan ubah/hapus diuji. |
| TC-19 | Lulus | 2026-11-30 / curl + PHPUnit | Staging HTTPS; GET tanpa autentikasi, ditambah kontrak statis pada Docker Compose; Cloudflare Development Mode aktif saat retest | [Smoke check](../evidence/staging-curl-2026-11-30.txt), [retest setelah Development Mode](../evidence/staging-curl-2026-11-30-retest-3.txt); `DeploymentContractTest::test_staging_configuration_declares_runtime_and_proxy_guardrails`; [log suite](../evidence/unit-tests-2026-11-30.log) | Pada retest, root, CSS, dan normal JS URL semuanya 200, `cf-cache-status: DYNAMIC`, dan memiliki `X-Content-Type-Options: nosniff`. Lulus untuk kondisi staging yang diuji saat Development Mode aktif. Mode ini sementara; cache lama belum dibuktikan terhapus dan URL normal perlu dites ulang setelah mode dimatikan/purge. Retest ini bukan verifikasi penuh SR-19; direct-origin, akun Cloudflare, container/volume, rahasia image/log, dan deployment masih belum diuji. |
| TC-20 | Lulus | 2026-11-30 / Andika Dinata (konfirmasi pengguna) | Revisi, lingkungan, dan ID run tidak disebutkan | Konfirmasi penguji; `DeploymentContractTest::test_ci_configuration_separates_checks_and_gates_deployment`; [log suite](../evidence/unit-tests-2026-11-30.log) | Penguji menyatakan telah memeriksa workflow dan gate deployment. Artefak atau ID run tidak disertakan; status dicatat berdasarkan konfirmasi penguji. |
| TC-21 | Lulus | 2026-11-30 / Andika Dinata (konfirmasi pengguna) | Revisi dan lingkungan tidak disebutkan | Konfirmasi penguji; `OrderExpiryTest::test_expired_unpaid_orders_are_cancelled_and_stock_is_restored_once`, `OrderExpiryTest::test_expiry_command_is_scheduled_every_minute`; [log suite](../evidence/unit-tests-2026-11-30.log) | Penguji menyatakan telah menguji scheduler dan pemulihan proses. Artefak atau rincian run tidak disertakan; status dicatat berdasarkan konfirmasi penguji. |
| TC-22 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AuditHistoryTest`, `AuditHistorySecurityTest`, `OwnerStatisticsTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; filter, batas tanggal WIB, paginasi, dan agregasi statistik diuji. |
| TC-23 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AccountSessionsTest`, `AccountPasswordTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; daftar/revoke sesi sendiri, target asing, dan perubahan password diuji. |
| TC-24 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AccountFoundationTest`, `StaffDeletionTest`, `OrderVerificationTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; snapshot riwayat, penghapusan staf, token, dan produk yang telah dihapus diuji. |
| TC-25 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b` + working tree; Docker Compose | `AuthenticationRateLimitTest`, `CartCheckoutTest::test_sixth_checkout_request_is_throttled_without_a_second_order_or_stock_change`, `OrderVerificationTest::test_sixth_payment_proof_request_is_throttled_without_extra_state_changes`; [log suite](../evidence/unit-tests-2026-11-30.log) | Mengikuti implementasi yang ada: checkout dan upload bukti dibatasi 5 request per 60 detik per pengguna terautentikasi; request keenam mendapat 429/Retry-After tanpa menambah order, stok, audit, atau file bukti. Nilai ini diformalkan di SR-25 dan arsitektur. |
| TC-26 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `OrderVerificationTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; upload bukti tidak memverifikasi pembayaran otomatis dan keputusan staf/transisi diuji. |
| TC-27 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b` + working tree; Docker Compose + MySQL | `OwnerSeederTest`, `OwnerSeederConcurrencyTest::test_simultaneous_owner_seeds_create_one_owner_and_one_audit`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; konfigurasi tidak valid, seed ulang, benturan username, kegagalan audit, keluaran rahasia, dan dua seed bersamaan diuji; hanya satu owner/audit tercipta. |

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
| ZAP baseline/spider lokal | Dijalankan; alert ditinjau | 2026-11-30, ZAP 2.17.0; [JSON](../evidence/zap-baseline.json), [HTML](../evidence/zap-baseline.html), [triase](../evidence/zap-review-2026-11-30.md) | Target `http://proxy` di jaringan Compose terisolasi; spider maksimum 3 menit; 0 FAIL, 17 WARN, 51 PASS. CLI berakhir dengan kode 2 karena warning, laporan tetap berhasil dibuat. |
| ZAP active scan lokal | Dijalankan; alert ditinjau | 2026-11-30, ZAP 2.17.0; [JSON](../evidence/zap-active.json), [HTML](../evidence/zap-active.html), [XML](../evidence/zap-active.xml), [triase](../evidence/zap-review-2026-11-30.md) | Target sama, spider maksimum 3 menit; 0 FAIL, 16 WARN, 126 PASS. SQLi login false positive pada retest manual; Nginx 1.28.3 High masih perlu triase. Tidak mencakup akun/rute terautentikasi atau staging. |
| Tinjauan manual alert ZAP | Selesai untuk alert yang teramati | [Tinjauan dan bukti](../evidence/zap-review-2026-11-30.md) | Form CSRF/dialog, cookie, redirect, aset development, dan header ditinjau. Alert Nginx dan header yang perlu ditindaklanjuti tetap terbuka; hasil scan bukan pernyataan lulus keamanan. |
| Fuzz vector kuantitas keranjang (TC-06) | Lulus via PHPUnit | `CartCheckoutTest::invalidQuantities`; [kode test](../../warung-komok/tests/Feature/CartCheckoutTest.php), [log suite](../evidence/unit-tests-2026-11-30.log) | Input `-1`, `0`, `1.5`, `not-a-number`, array, dan `1000001` ditolak dengan 422/validation error; test memeriksa stok dan keranjang tidak berubah. Vector sintetis terarah, bukan fuzzing manual/acak. |
| Fuzz vector upload gambar (TC-12) | Lulus via PHPUnit | `ImageUploadTest::test_claimed_png_mime_does_not_allow_other_contents`, `test_a_png_header_without_decodable_pixels_is_rejected`, `test_invalid_upload_and_arbitrary_private_paths_are_rejected`; [kode test](../../warung-komok/tests/Feature/ImageUploadTest.php), [log suite](../evidence/unit-tests-2026-11-30.log) | MIME/isi tidak cocok dan file rusak ditolak; jalur invalid/interrupted storage juga memeriksa tidak ada file parsial. Tidak melakukan resource exhaustion; bukan fuzzing manual/acak. |


## Pencatatan temuan

Setiap hasil `Gagal` atau alert valid ZAP dibuat sebagai temuan tersendiri dengan ID, tanggal, revisi, lingkungan, keterlacakan UC/AC/SR/RISK/TH/AS, bukti tersanitasi, langkah reproduksi, dampak, severity, penanggung jawab, status perbaikan, dan bukti uji ulang. Gunakan kriteria serta format pada [bug bar](../security/bug-bar.md). Jangan menandai Critical/High selesai tanpa uji ulang; penundaan Medium/Low harus memenuhi seluruh persyaratan penerimaan risiko.