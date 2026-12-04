# AI Career Platform — Production Deployment Guide (Ubuntu 24.04 + Nginx + PHP 8.3 + MySQL 8)

## 1. Domain & DNS Setup
- Point `yourdomain.com` (`A` record) to your server's public IPv4 address (serves the React static build).
- Point `api.yourdomain.com` (`A` record) to your server's public IPv4 address (serves the Laravel REST API).

## 2. Server Requirements & Base Packages
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server git unzip curl certbot python3-certbot-nginx
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath
```

## 3. Install Composer & Node.js 20+
```bash
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash - && sudo apt install -y nodejs
```

## 4. MySQL 8 Database Creation
```bash
sudo mysql
```
```sql
CREATE DATABASE ai_career_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ai_career_user'@'127.0.0.1' IDENTIFIED BY 'STRONG_RANDOM_PASSWORD';
GRANT ALL PRIVILEGES ON ai_career_db.* TO 'ai_career_user'@'127.0.0.1';
FLUSH PRIVILEGES;
EXIT;
```

## 5. Git Deployment
```bash
sudo mkdir -p /var/www/ai-career
sudo chown -R $USER:www-data /var/www/ai-career
git clone <YOUR_REPO_URL> /var/www/ai-career
```

## 6. Backend (Laravel) Setup & Environment Variables
```bash
cd /var/www/ai-career/backend
cp .env.example .env
composer install --no-dev --optimize-autoloader
php artisan key:generate
```
Edit `/var/www/ai-career/backend/.env`:
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.yourdomain.com`
- `FRONTEND_URL=https://yourdomain.com`
- `CORS_ALLOWED_ORIGINS=https://yourdomain.com`
- `DB_DATABASE=ai_career_db`, `DB_USERNAME=ai_career_user`, `DB_PASSWORD=STRONG_RANDOM_PASSWORD`
- `AI_DEMO_MODE=false`, `AI_API_KEY=<YOUR_REAL_API_KEY>`

## 7. Storage Permissions & Migrations
```bash
sudo chown -R www-data:www-data /var/www/ai-career/backend/storage /var/www/ai-career/backend/bootstrap/cache
sudo chmod -R 775 /var/www/ai-career/backend/storage /var/www/ai-career/backend/bootstrap/cache
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
Create your initial production Admin user via `php artisan tinker`:
```php
$u = App\Models\User::create(['name' => 'Platform Admin', 'email' => 'admin@yourdomain.com', 'password' => 'STRONG_ADMIN_PASSWORD', 'role' => 'admin', 'is_active' => true]);
App\Models\Admin::create(['user_id' => $u->id, 'title' => 'Platform Administrator']);
```

## 8. Frontend (React + Vite) Build
```bash
cd /var/www/ai-career/frontend
echo "VITE_API_URL=https://api.yourdomain.com/api" > .env.production
npm ci
npm run build
```

## 9. Nginx Configuration & HTTPS (Certbot)
Create `/etc/nginx/sites-available/ai-career.conf`:
```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /var/www/ai-career/frontend/dist;
    index index.html;

    location / {
        try_files $uri $uri/ /index.html;
    }
}

server {
    listen 80;
    server_name api.yourdomain.com;
    root /var/www/ai-career/backend/public;
    index index.php;
    client_max_body_size 12M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```
Enable site & issue SSL certificates:
```bash
sudo ln -s /etc/nginx/sites-available/ai-career.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d yourdomain.com -d api.yourdomain.com
```

## 10. Queues, Cron, Logs & Monitoring
- Add cron for Laravel scheduler: `* * * * * cd /var/www/ai-career/backend && php artisan schedule:run >> /dev/null 2>&1`
- Monitor `GET https://api.yourdomain.com/api/health` (returns HTTP 200 `{ "status": "ok", "database": "connected" }`).
- Logs: `/var/www/ai-career/backend/storage/logs/laravel-*.log` and `/var/log/nginx/error.log`.

## 11. Updating & Rollback Procedure
- **Update:** `git pull origin main` -> `composer install --no-dev --optimize-autoloader` -> `php artisan migrate --force` -> `php artisan config:cache && php artisan route:cache` -> `cd frontend && npm ci && npm run build`.
- **Rollback:** `git checkout <previous-commit>` -> `php artisan migrate:rollback --step=1` (only if migration added) -> rebuild frontend -> `php artisan config:cache`.
