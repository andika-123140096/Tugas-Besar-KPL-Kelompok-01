# Warung Komok

Warung Komok adalah sebuah aplikasi web untuk satu warung yang memungkinkan pembeli melihat produk, memasukkannya ke keranjang, checkout, membayar lewat QRIS, lalu mengunggah bukti pembayaran. Penjual memverifikasi pembayaran secara manual, mengelola produk, dan memantau transaksi. Pesanan diantar ke alamat pembeli.

## Persiapan

1. Install [Docker Desktop](https://www.docker.com/products/docker-desktop/), lalu buka dan tunggu sampai siap.
2. Install [Git](https://git-scm.com/downloads/).
3. Buka terminal atau PowerShell, lalu jalankan:

```powershell
git clone https://github.com/andika-123140096/Tugas-Besar-KPL-Kelompok-01.git
cd Tugas-Besar-KPL-Kelompok-01
```

## Jalankan pertama kali

Pastikan Docker Desktop tetap terbuka, lalu jalankan satu per satu:

```powershell
docker compose --env-file .env.development build app
docker compose --env-file .env.development run --rm --no-deps app composer install
docker compose --env-file .env.development up -d
docker compose --env-file .env.development exec app php artisan migrate
```

Tunggu semua perintah selesai, lalu buka **http://localhost:8080** di browser. Proses pertama bisa memerlukan beberapa menit dan membutuhkan internet.

## Jalankan berikutnya

Buka Docker Desktop dan terminal di folder project, lalu jalankan:

```powershell
docker compose --env-file .env.development up -d
```

Untuk menghentikan web:

```powershell
docker compose --env-file .env.development down
```
