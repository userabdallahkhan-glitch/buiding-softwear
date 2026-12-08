# Apartment Society Management System — Deployment & Backup Guide

## 1. Server Requirements
- PHP 8.3 (`pdo_mysql`, `mbstring`, `intl`, `gd`, `fileinfo`, `openssl`, `zip`, `curl`)
- Composer 2.x, Node.js 20+, MySQL 8.0+ (or PostgreSQL)
- Nginx or Apache pointing to `public/`

## 2. Production Setup
1. Clone repository & install dependencies:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```
2. Configure `.env` for MySQL 8:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_TIMEZONE=Asia/Kolkata
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=society_db
   DB_USERNAME=society_user
   DB_PASSWORD=strong_password
   QUEUE_CONNECTION=database
   ```
3. Run migrations, seed roles/heads, and link storage:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --class=RoleAndPermissionSeeder --force
   php artisan storage:link
   php artisan optimize
   ```

## 3. Queues & Scheduler
- **Queue Worker (Supervisor / systemd):**
  ```bash
  php artisan queue:work --sleep=3 --tries=3 --max-time=3600
  ```
- **Scheduler Cron (every minute):**
  ```cron
  * * * * * cd /var/www/society && php artisan schedule:run >> /dev/null 2>&1
  ```
  Scheduled jobs in `routes/console.php`:
  - `invoices:generate` (monthly on the 1st at 06:00)
  - `invoices:apply-late-fees` (daily at 07:00)
  - `invoices:send-reminders` (weekly on Monday at 09:00)
  - `emergencies:escalate` (every 5 minutes)

## 4. Backups
- **Daily MySQL Dump:**
  ```bash
  mysqldump -u society_user -p society_db | gzip > /backups/society_$(date +%F).sql.gz
  ```
- **Uploaded Documents & Proofs:** back up `storage/app/public/` (ID proofs, UPI payment screenshots, expense bills, rental photos).
