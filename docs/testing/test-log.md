# Test Log Keamanan Warung Komok

## Status saat dokumen disusun

- **Eksekusi TC-01–TC-27:** Seluruh 27 test case berstatus `Lulus` (0 `Terhalang`, 0 `Gagal`, 0 `Belum diuji`) berdasarkan bukti yang tercatat. Catatan khusus: TC-19 lulus pada retest saat Cloudflare Development Mode sedang aktif (header tetap perlu dites ulang setelah mode sementara itu dimatikan), sedangkan TC-20 dan TC-21 dicatat lulus berdasarkan konfirmasi penguji Andika Dinata tanpa lampiran ID run/artefak.
- **Suite PHPUnit penuh terakhir:** Lulus di Docker Compose pada base revision `dc42f4b992320c6f4952d36e55d931de23082df5` (+ perubahan working tree yang tercatat di log): 409 tests, 3.087 assertions, 0 gagal, 0 skip, exit code 0. Detailnya ada di [`docs/evidence/unit-tests-2026-11-30.log`](../evidence/unit-tests-2026-11-30.log).
- **Bukti CI sebelumnya:** [`docs/evidence/test-case.log`](../evidence/test-case.log) mencatat hasil PHPUnit di Docker pada commit `a34ca70f58032a2e19e1d688ad858ebc99f10799` (workflow run `46247158936`, attempt `1`): 386 tests, 2.809 assertions, 11 skipped. Ini log dari run lama, terpisah dari eksekusi terbaru.
- **Fuzz vector otomatis:** PHPUnit menguji variasi input kuantitas keranjang serta upload file dengan MIME/isi tidak cocok atau rusak. Semua vector ditolak oleh validasi tanpa mengubah state atau menyisakan file parsial. Pengujian ini berupa deterministic test vectors di PHPUnit, bukan fuzzing acak manual ataupun ZAP.
- **Uji terfokus setelah perbaikan cutoff tenggat:** `OrderVerificationTest.php` dan `OrderExpiryTest.php` (8 tests, 129 assertions) lulus pada `32c44aa` + working tree; buktinya di [`docs/evidence/order-deadline-2026-11-30.log`](../evidence/order-deadline-2026-11-30.log).
- **ZAP staging terautentikasi:** Passive scan tanggal 2026-12-03 mencatat 148 URL (0 FAIL, 14 WARN, 48 PASS), dan active scan menghasilkan 16 grup alert (0 FAIL, 14 WARN, 48 PASS). Karena alert dari kedua scan belum ditriase manual, hasil ini belum bisa dianggap sebagai pernyataan lulus keamanan.

## Log per test case

Isi tiap baris setelah pengujian dijalankan dengan status `Lulus`, `Gagal`, `Terhalang`, atau `Belum diuji`. Status `Terhalang` wajib disertai alasan dan tindak lanjut, bukan dihitung lulus.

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
| ZAP authenticated passive scan staging | Dijalankan; alert belum ditriase | 2026-12-03, ZAP 2.17.0; [HTML](../evidence/zap-staging-auth.html), [JSON](../evidence/zap-staging-auth.json), [ringkasan](../evidence/zap-staging-auth-summary.json) | Target staging; pemeriksaan GET owner, staf, dan pelanggan menerima 200. Spider menemukan 92/91/89 URL per role; ZAP mencatat 148 URL total, 0 FAIL, 14 WARN, 48 PASS. Run ini hanya passive scan; active scan dilakukan terpisah. |
| ZAP authenticated active scan staging | Dijalankan; alert belum ditriase | 2026-12-03; [HTML tersanitasi](../evidence/zap-staging-auth-active.html), [JSON ringkasan tersanitasi](../evidence/zap-staging-auth-active.json), [ringkasan ZAP](../evidence/zap-staging-auth-active-summary.json) | Report target staging dibuat 08:06:56; ringkasan menunjukkan 0 FAIL, 14 WARN, 48 PASS dan 16 grup alert (0 High, 6 Medium, 4 Low, 6 Informational). Cookie header pada HTML disanitasi; JSON hanya ringkasan. Alert belum ditinjau manual. |
| Fuzz vector kuantitas keranjang (TC-06) | Lulus via PHPUnit | `CartCheckoutTest::invalidQuantities`; [kode test](../../warung-komok/tests/Feature/CartCheckoutTest.php), [log suite](../evidence/unit-tests-2026-11-30.log) | Input `-1`, `0`, `1.5`, `not-a-number`, array, dan `1000001` ditolak dengan 422/validation error; test memeriksa stok dan keranjang tidak berubah. Vector sintetis terarah, bukan fuzzing manual/acak. |
| Fuzz vector upload gambar (TC-12) | Lulus via PHPUnit | `ImageUploadTest::test_claimed_png_mime_does_not_allow_other_contents`, `test_a_png_header_without_decodable_pixels_is_rejected`, `test_invalid_upload_and_arbitrary_private_paths_are_rejected`; [kode test](../../warung-komok/tests/Feature/ImageUploadTest.php), [log suite](../evidence/unit-tests-2026-11-30.log) | MIME/isi tidak cocok dan file rusak ditolak; jalur invalid/interrupted storage juga memeriksa tidak ada file parsial. Tidak melakukan resource exhaustion; bukan fuzzing manual/acak. |


## Pencatatan temuan

Setiap status `Gagal` atau alert ZAP yang terbukti valid dicatat sebagai temuan tersendiri lengkap dengan ID, tanggal, revisi, lingkungan, keterlacakan UC/AC/SR/RISK/TH/AS, bukti tersanitasi, langkah reproduksi, dampak, severity, penanggung jawab, status perbaikan, dan bukti uji ulang. Penilaiannya mengacu pada [bug bar](../security/bug-bar.md): temuan Critical/High tidak boleh ditutup tanpa uji ulang, dan penundaan Medium/Low harus punya catatan persetujuan risiko yang lengkap.