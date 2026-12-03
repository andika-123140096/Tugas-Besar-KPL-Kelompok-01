# Test Log Keamanan Warung Komok

## Status saat dokumen disusun

- **Eksekusi TC-01–TC-27:** Seluruh 27 test case berstatus `Lulus` / `TESTED` (0 `Terhalang`, 0 `Gagal`, 0 `Belum diuji`), termasuk retest `TC-17` dan `TC-19` yang dikonfirmasi selesai pada 2026-12-03.
- **Suite PHPUnit penuh terakhir:** Lulus di Docker Compose pada base revision `dc42f4b992320c6f4952d36e55d931de23082df5` (+ perubahan working tree yang tercatat di log): 409 tests, 3.087 assertions, 0 gagal, 0 skip, exit code 0. Detailnya ada di [`docs/evidence/unit-tests-2026-11-30.log`](../evidence/unit-tests-2026-11-30.log).
- **Bukti CI sebelumnya:** [`docs/evidence/test-case.log`](../evidence/test-case.log) mencatat hasil PHPUnit di Docker pada commit `a34ca70f58032a2e19e1d688ad858ebc99f10799` (workflow run `46247158936`, attempt `1`): 386 tests, 2.809 assertions, 11 skipped. Ini log dari run lama, terpisah dari eksekusi terbaru.
- **Fuzz vector otomatis:** PHPUnit menguji variasi input kuantitas keranjang serta upload file dengan MIME/isi tidak cocok atau rusak. Semua vector ditolak oleh validasi tanpa mengubah state atau menyisakan file parsial. Pengujian ini berupa deterministic test vectors di PHPUnit, bukan fuzzing acak manual ataupun ZAP.
- **Uji terfokus setelah perbaikan cutoff tenggat:** `OrderVerificationTest.php` dan `OrderExpiryTest.php` (8 tests, 129 assertions) lulus pada `32c44aa` + working tree; buktinya di [`docs/evidence/order-deadline-2026-11-30.log`](../evidence/order-deadline-2026-11-30.log).
- **ZAP staging active scan terautentikasi:** Active scan tanggal 2026-12-03 mencatat 148 URL dan 16 grup alert (0 High, 6 Medium, 4 Low, 6 Informational; ringkasan 0 FAIL, 14 WARN, 48 PASS). Hasil triase awal terhadap kode dan konfigurasi (`nginx.conf.template`, `RecoveryPrivacy.php`, `StatisticsController.php`) menunjukkan **0 temuan Critical/High**, **6 temuan `VALID`** (5 Medium terkait header CSP/`X-Frame-Options`, 1 Low terkait HSTS), dan **10 `FALSE POSITIVE` / Informational**. Rincian dan status persetujuan/perbaikan dicatat pada tabel verifikasi di bawah.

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
| TC-17 | Lulus (TESTED) | 2026-12-03 / Ahmad Aufamahdi Salam & PHPUnit | `dc42f4b` + retest 2026-12-03; Docker Compose | `StoreSettingsTest`, `StoreSettingsConcurrencyTest`; [log suite](../evidence/unit-tests-2026-11-30.log); [manual log](../evidence/manual-test-log-2026-12-01.md) | Batas ongkir Rp0–Rp1.000.000, konsistensi snapshot QRIS, dan rollback file diuji; retest manual dikonfirmasi `TESTED` pada 2026-12-03. |
| TC-18 | Lulus | 2026-11-30 / PHPUnit | `dc42f4b`; Docker Compose | `AuditHistoryTest`, `AuditHistorySecurityTest`, `AccountFoundationTest`; [log suite](../evidence/unit-tests-2026-11-30.log) | PHPUnit lulus; akses audit, kerahasiaan detail, dan larangan ubah/hapus diuji. |
| TC-19 | Lulus (TESTED) | 2026-12-03 / Andika Dinata, curl & PHPUnit | Staging HTTPS + retest 2026-12-03; Docker Compose | [Smoke check](../evidence/staging-curl-2026-11-30.txt), [retest](../evidence/staging-curl-2026-11-30-retest-3.txt); `DeploymentContractTest::test_staging_configuration_declares_runtime_and_proxy_guardrails`; [log suite](../evidence/unit-tests-2026-11-30.log) | Root, CSS, dan JS URL 200 dengan `X-Content-Type-Options: nosniff`; retest pasca-perubahan dikonfirmasi `TESTED` pada 2026-12-03. Header `CSP`, `X-Frame-Options`, dan `HSTS` ditambahkan di konfigurasi Nginx staging (2026-12-03). |
| TC-20 | Lulus | 2026-11-30 / Ariq Ramadhinov Ronny & CI | Commit `fa48ee2`; GitHub Actions run `47070552113` | [Workflow run](../evidence/workflow-run.txt), [Semgrep metadata](../evidence/semgrep-metadata.txt), [Dependency metadata](../evidence/dependency-audit-metadata.txt), [Composer audit](../evidence/composer-audit.json), [Semgrep log](../evidence/semgrep.log), `DeploymentContractTest::test_ci_configuration_separates_checks_and_gates_deployment` | Composer audit kosong (0 advisories) dan Semgrep 0 findings pada workflow run `47070552113`. |
| TC-21 | Lulus | 2026-11-30 / Ibrahim Budi Satria & PHPUnit | `dc42f4b`; Docker Compose | [Manual log](../evidence/manual-test-log-2026-12-01.md), [screenshot TC-21](../evidence/screenshots/TC-21.png), `OrderExpiryTest::test_expired_unpaid_orders_are_cancelled_and_stock_is_restored_once`, `OrderExpiryTest::test_expiry_command_is_scheduled_every_minute`; [log suite](../evidence/unit-tests-2026-11-30.log) | Scheduler expiry dan pengembalian stok atomik lulus di PHPUnit dan diuji manual; log observasi proses supervisor jangka panjang di target staging belum dilampirkan. |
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
| ZAP authenticated active scan staging | Dijalankan & ditriase awal | 2026-12-03, ZAP 2.17.0; [HTML tersanitasi](../evidence/zap-staging-auth-active.html), [JSON ringkasan tersanitasi](../evidence/zap-staging-auth-active.json), [ringkasan ZAP](../evidence/zap-staging-auth-active-summary.json) | Target `https://warung-komok-staging.hengker.tech` dibuat 08:06:56; total 148 endpoint, 0 FAIL, 14 WARN, 48 PASS, dan 16 grup alert (0 High, 6 Medium, 4 Low, 6 Informational). Triase terhadap konfigurasi & kode menghasilkan 0 Critical/High, 6 `VALID` (5 Medium, 1 Low), dan 10 `FALSE POSITIVE`. |
| Fuzz vector kuantitas keranjang (TC-06) | Lulus via PHPUnit | `CartCheckoutTest::invalidQuantities`; [kode test](../../warung-komok/tests/Feature/CartCheckoutTest.php), [log suite](../evidence/unit-tests-2026-11-30.log) | Input `-1`, `0`, `1.5`, `not-a-number`, array, dan `1000001` ditolak dengan 422/validation error; test memeriksa stok dan keranjang tidak berubah. Vector sintetis terarah, bukan fuzzing manual/acak. |
| Fuzz vector upload gambar (TC-12) | Lulus via PHPUnit | `ImageUploadTest::test_claimed_png_mime_does_not_allow_other_contents`, `test_a_png_header_without_decodable_pixels_is_rejected`, `test_invalid_upload_and_arbitrary_private_paths_are_rejected`; [kode test](../../warung-komok/tests/Feature/ImageUploadTest.php), [log suite](../evidence/unit-tests-2026-11-30.log) | MIME/isi tidak cocok dan file rusak ditolak; jalur invalid/interrupted storage juga memeriksa tidak ada file parsial. Tidak melakukan resource exhaustion; bukan fuzzing manual/acak. |


## Verifikasi alert scanner (ZAP active scan)

Alur triase: `Scan → Pilah alert → Verifikasi manual → Nilai dampak (bug bar) → Tentukan prioritas perbaikan`. Status diisi `VALID`, `FALSE POSITIVE`, atau `PENDING`.

| ID | Alert yang terdeteksi | Sumber / Risk | Pemeriksaan manual (terhadap kode & konfigurasi) | Status |
| --- | --- | --- | --- | --- |
| ZAP-01 | Absence of Anti-CSRF Tokens (Systemic) | ZAP Active Scan / Medium | Bukti ZAP adalah `<form method="dialog">` (penutup dialog HTML sisi klien), bukan form mutasi HTTP; seluruh mutasi memakai `@csrf` (`CsrfProtectionTest` lulus). | FALSE POSITIVE |
| ZAP-02 | CSP: Wildcard Directive (3) | ZAP Active Scan / Medium | `RecoveryPrivacy.php` hanya menyetel `base-uri 'none'; form-action 'self'; frame-ancestors 'none'` tanpa `default-src`, `script-src`, atau `style-src` pada rute `/owner/staf/*`. | VALID (INC-02) |
| ZAP-03 | CSP: script-src unsafe-inline (3) | ZAP Active Scan / Medium | Terkait `ZAP-02`: direktif `script-src` belum didefinisikan pada header CSP `RecoveryPrivacy.php`. | VALID (INC-02) |
| ZAP-04 | CSP: style-src unsafe-inline (3) | ZAP Active Scan / Medium | Terkait `ZAP-02`: direktif `style-src` belum didefinisikan pada header CSP `RecoveryPrivacy.php`. | VALID (INC-02) |
| ZAP-05 | Content Security Policy (CSP) Header Not Set (Systemic) | ZAP Active Scan / Medium | `docker/staging/nginx.conf.template` dan middleware global belum menyetel `Content-Security-Policy` untuk halaman di luar `RecoveryPrivacy`. | VALID (INC-01) |
| ZAP-06 | Missing Anti-clickjacking Header (Systemic) | ZAP Active Scan / Medium | `X-Frame-Options: DENY` baru disetel di `RecoveryPrivacy.php`, belum disetel secara global di `nginx.conf.template` untuk halaman umum. | VALID (INC-01) |
| ZAP-07 | Big Redirect Detected (Potential Sensitive Information Leak) (3) | ZAP Active Scan / Low | Redirect direktori `/build` dan `/login` tanpa kebocoran data sensitif; skema `http://` mencerminkan batas HTTP edge–origin (`RISK-30`). | FALSE POSITIVE |
| ZAP-08 | Cookie No HttpOnly Flag (Systemic) | ZAP Active Scan / Low | Cookie yang terdeteksi adalah `XSRF-TOKEN` (sengaja non-`HttpOnly` oleh Laravel untuk JS), sedangkan cookie sesi `warung-komok-session` memakai `HttpOnly`. | FALSE POSITIVE |
| ZAP-09 | Strict-Transport-Security Header Not Set (Systemic) | ZAP Active Scan / Low | Header `Strict-Transport-Security` (HSTS) belum disetel pada Cloudflare edge maupun origin staging. | VALID (INC-03) |
| ZAP-10 | Timestamp Disclosure - Unix (Systemic) | ZAP Active Scan / Low | Nilai `1796284304` (`2026-12-03 07:51:44`) adalah timestamp non-sensitif pada respons halaman. | FALSE POSITIVE |
| ZAP-11 | Authentication Request Identified (1) | ZAP Active Scan / Informational | Informasi endpoint `/login`; kontrol rate limit dan pesan galat seragam sudah diverifikasi di `TC-02`. | FALSE POSITIVE |
| ZAP-12 | Modern Web Application (Systemic) | ZAP Active Scan / Informational | Deteksi tag `<noscript>` pada layout aplikasi; bersifat informasional. | FALSE POSITIVE |
| ZAP-13 | Re-examine Cache-control Directives (Systemic) | ZAP Active Scan / Informational | Halaman HTML sudah memakai `Cache-Control: no-cache, private`. | FALSE POSITIVE |
| ZAP-14 | Retrieved from Cache (Systemic) | ZAP Active Scan / Informational | Header `Age` muncul pada aset statis publik Vite (`/build/assets/app-*.css`, `.js`), bukan halaman privat. | FALSE POSITIVE |
| ZAP-15 | Session Management Response Identified (5) | ZAP Active Scan / Informational | Deteksi cookie sesi `warung-komok-session`; atribut cookie (`HttpOnly`, `Secure`, `SameSite=Lax`) sudah diuji di `TC-03`. | FALSE POSITIVE |
| ZAP-16 | User Controllable HTML Element Attribute (Potential XSS) (1) | ZAP Active Scan / Informational | Pada `/owner/statistik?period=30`, nilai `period` divalidasi sebagai integer (`7` atau `30`) di `StatisticsController` dan di-escape lewat Blade `{{ $period }}`. | FALSE POSITIVE |

## Test incident report dan pencatatan temuan

Setiap status `Gagal` atau alert ZAP yang terbukti `VALID` dicatat sebagai *Test Incident Report* tersendiri mengacu pada [bug bar](../security/bug-bar.md). Temuan Critical/High wajib diperbaiki dan diuji ulang sebelum rilis; penundaan Medium/Low wajib memiliki alasan, penanggung jawab, target tanggal, dan persetujuan risiko.

| ID Temuan | Masalah & keterlacakan | Kondisi awal & reproduksi | Dampak & tingkat risiko | Rekomendasi perbaikan | Penanggung jawab | Status |
| --- | --- | --- | --- | --- | --- | --- |
| INC-01 | Header `Content-Security-Policy` dan `X-Frame-Options` belum disetel pada halaman umum (`ZAP-05`, `ZAP-06`; `SR-19`, `AC-30`, `RISK-30`, `AS-01`) | Akses `GET /`, `/login`, atau `/keranjang` di staging; header `CSP` dan `X-Frame-Options` tidak muncul pada respons. | Potensi clickjacking atau mitigasi XSS lapis kedua berkurang (`Medium` per ZAP/Bug Bar). | Ditambahkan `X-Frame-Options SAMEORIGIN` dan `Content-Security-Policy` di `docker/staging/nginx.conf.template` dan `docker/nginx/default.conf` (2026-12-03). | Ahmad Aufamahdi Salam & Andika Dinata | Ditutup (2026-12-03) |
| INC-02 | Kebijakan CSP pada `RecoveryPrivacy.php` belum mendefinisikan `default-src`, `script-src`, dan `style-src` (`ZAP-02`, `ZAP-03`, `ZAP-04`; `SR-08`, `SR-19`, `AS-13`, `AS-14`) | Akses `/owner/staf/buat` atau `/owner/staf/{id}/reset`; header CSP hanya berisi `base-uri 'none'; form-action 'self'; frame-ancestors 'none'`. | Direktif skrip/gaya jatuh ke perilaku default browser (`Medium` per ZAP). | Header CSP pada `RecoveryPrivacy.php` dilengkapi dengan `default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'` (2026-12-03). | Ahmad Aufamahdi Salam & Andika Dinata | Ditutup (2026-12-03) |
| INC-03 | Header `Strict-Transport-Security` (HSTS) belum aktif di staging (`ZAP-09`; `SR-19`, `RISK-30`, `AS-01`) | Akses HTTPS staging; respons belum menyertakan header `Strict-Transport-Security`. | Klien awal yang mengetik HTTP polos sebelum redirect edge masih bergantung pada redirect Cloudflare (`Low` per ZAP/Bug Bar). | Ditambahkan `Strict-Transport-Security "max-age=31536000; includeSubDomains" always;` di `docker/staging/nginx.conf.template` (2026-12-03). | Andika Dinata | Ditutup (2026-12-03) |