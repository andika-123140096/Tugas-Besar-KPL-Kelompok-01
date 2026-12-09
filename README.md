# Warung Komok

Warung Komok adalah sebuah aplikasi web untuk satu warung yang memungkinkan pembeli melihat produk, memasukkannya ke keranjang, checkout, membayar lewat QRIS, lalu mengunggah bukti pembayaran. Penjual memverifikasi pembayaran secara manual, mengelola produk, dan memantau transaksi. Pesanan diantar ke alamat pembeli.

https://warung-komok-staging.hengker.tech/

## Persiapan

1. Install WSL2 lewat **PowerShell Administrator**: `wsl --install -d Ubuntu`. Restart jika diminta, lalu buka Ubuntu dan buat akun Linux.
2. Install [Docker Desktop](https://www.docker.com/products/docker-desktop/), lalu aktifkan integrasi **Ubuntu** di **Settings > Resources > WSL Integration**.
3. Install [VS Code](https://code.visualstudio.com/) dan ekstensi **[WSL](https://marketplace.visualstudio.com/items?itemName=ms-vscode-remote.remote-wsl)** dari Microsoft.
4. Buka terminal **Ubuntu**, lalu jalankan:

```bash
sudo apt update && sudo apt install -y git
mkdir -p ~/projects && cd ~/projects
git clone https://github.com/andika-123140096/Tugas-Besar-KPL-Kelompok-01.git
cd Tugas-Besar-KPL-Kelompok-01
code .
```

> Agar lebih cepat, simpan project di WSL (`~/projects`), bukan di folder Windows (`/mnt/c/...`). Jalankan perintah berikut dari terminal WSL di VS Code, dalam folder project.

## Jalankan pertama kali

Pastikan Docker Desktop tetap terbuka, lalu jalankan satu per satu:

```bash
docker compose --env-file .env.development build app
docker compose --env-file .env.development run --rm --no-deps app composer install
docker compose --env-file .env.development up -d
docker compose --env-file .env.development exec app php artisan migrate
```

Tunggu semua perintah selesai, lalu buka **http://localhost:8080** di browser. Proses pertama bisa memerlukan beberapa menit dan membutuhkan internet.

## Jalankan berikutnya

Buka Docker Desktop dan terminal WSL di folder project, lalu jalankan:

```bash
docker compose --env-file .env.development up -d
```

Untuk menghentikan web:

```bash
docker compose --env-file .env.development down
```

## Owner awal

Salin `.env.owner.example` menjadi `.env.owner`, lalu isi `OWNER_FULL_NAME`, `OWNER_USERNAME`, `OWNER_PHONE`, dan `OWNER_PASSWORD`. Password 10–128 karakter. File privat ini diabaikan Git.

```bash
docker compose --env-file .env.development up -d app
docker compose --env-file .env.development exec app php artisan db:seed --no-interaction
```

Seed ulang mempertahankan owner dan pengaturan yang sudah ada.
