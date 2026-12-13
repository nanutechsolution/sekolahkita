# Runbook Rilis — Ubuntu 24.04 LTS

Target: Nginx + PHP-FPM 8.4 + MySQL 8 + Redis + Supervisor (queue & scheduler) + SSL (Let's Encrypt). Deploy produksi menunggu domain/server/kredensial pemilik — dokumen ini adalah prosedur baca-siap-jalankan, bukan bukti sudah terpasang.

## 0. Audit baca-saja (sebelum menyentuh server)
- `lsb_release -a`, `php -v`, `mysql --version`, `redis-cli ping`, `systemctl status nginx php8.4-fpm mysql redis-server`
- Catat versi & port yang sudah dipakai aplikasi lain; jangan timpa situs yang sudah ada.

## 1. Persiapan server (staging dulu)
```bash
sudo apt update && sudo apt install -y nginx php8.4-fpm php8.4-mysql php8.4-redis php8.4-zip php8.4-gd php8.4-mbstring php8.4-xml php8.4-curl php8.4-bcmath mysql-server redis-server supervisor certbot python3-certbot-nginx
sudo git clone <repo> /var/www/sekolahkita   # atau salin artefak rilis
cd /var/www/sekolahkita
cp .env.example .env   # isi DB mysql, REDIS_*, APP_URL https, BACKUP_ENCRYPTION_KEY, QUEUE_CONNECTION=redis
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan db:seed      # hanya plans (aman produksi)
php artisan storage:link
npm ci && npm run build  # bila node tersedia; atau salin public/build hasil CI
php artisan filament:assets
sudo chown -R www-data:www-data storage bootstrap/cache
```
Situs demo fiktif (staging saja): `php artisan db:seed --class=DemoSeeder` — **jangan** di produksi.

## 2. Nginx
Salin `docs/deploy/nginx-sekolahkita.conf` (ganti nama domain & path), aktifkan:
```bash
sudo cp docs/deploy/nginx-sekolahkita.conf /etc/nginx/sites-available/sekolahkita
sudo ln -s /etc/nginx/sites-available/sekolahkita /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

## 3. Queue, scheduler, monitoring
```bash
cp docs/deploy/supervisor-sekolahkita.conf /etc/supervisor/conf.d/sekolahkita.conf
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start sekolahkita:*
# scheduler (cron Laravel):
(crontab -l 2>/dev/null; echo "* * * * * cd /var/www/sekolahkita && php artisan schedule:run >> /dev/null 2>&1") | crontab -
```
Supervisor menjalankan `queue:work` (notifikasi WA & job). Pantau: `supervisorctl status`, `php artisan about`, halaman `/up` untuk health check, log `storage/logs`.

## 4. SSL
`sudo certbot --nginx -d <domain>` lalu uji redirect HTTP→HTTPS.

## 5. Backup & uji restore (wajib sebelum go-live)
```bash
php artisan backup:encrypted        # harian terjadwal 02:00 via scheduler
php artisan backup:verify storage/app/backups/<berkas terbaru>.enc
```
Simpan salinan `.enc` + `BACKUP_ENCRYPTION_KEY` di tempat terpisah dari server. Restore MySQL: dekripsi hasil dump `.sql` dari `backup:verify` (mode dump) lalu `mysql < dump.sql`; restore SQLite: salin berkas hasil verifikasi ke path DB.

## 6. Rollback
- Rilis disimpan per-folder versi (`/var/www/sekolahkita-releases/<git-sha>`), symlink `current` diarahkan ulang.
- Rollback kode: arahkan symlink ke rilis sebelumnya, `php artisan migrate --force` hanya bila migrasi rilis baru kompatibel mundur — default: **jangan rollback migrasi**, perbaiki maju (forward-fix) dan pulihkan DB dari backup bila perlu.
- Sebelum deploy: `backup:encrypted` + verifikasi, catat SHA.

## 7. Checklist go-live (Fase 7)
- [ ] Semua test CI hijau pada SHA rilis
- [ ] `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, DB MySQL, Redis, `BACKUP_ENCRYPTION_KEY` terisi, gateway sandbox dimatikan (`SEKOLAHKITA_GATEWAY_PROVIDER` + rahasia nyata per sekolah)
- [ ] Demo seeder TIDAK dijalankan di produksi
- [ ] Webhook gateway asli diuji nominal-verified + idempoten di staging dengan sekolah uji
- [ ] Driver WhatsApp asli terpasang (kredensial pemilik) & pesan uji terkirim
- [ ] SSL valid, `/up` 200, scheduler & queue jalan (`supervisorctl status`)
- [ ] Backup terbaru terverifikasi; kunci backup tersimpan terpisah
- [ ] Tinjauan hukum atas draf privasi/syarat selesai; harga final ditetapkan pemilik
