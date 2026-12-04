# AI Career Platform — Backup & Disaster Recovery Policy

## 1. Daily MySQL Database Backup
Schedule a daily cron job at 02:00 UTC (`/etc/cron.d/ai-career-backup`):
```bash
0 2 * * * root mysqldump --single-transaction --routines --triggers -u ai_career_user -p'STRONG_PASSWORD' ai_career_db | gzip > /var/backups/ai-career/db_$(date +\%F).sql.gz
```

## 2. Private Evidence File Storage Backup
Sync `backend/storage/app/private` daily to off-site encrypted storage (e.g. S3 / Backblaze B2 / rsync):
```bash
rsync -az --delete /var/www/ai-career/backend/storage/app/private/ /var/backups/ai-career/private_files/
```

## 3. Retention Policy
- Daily backups: retain **14 days**.
- Weekly Sunday backups: retain **8 weeks**.
- Monthly backups: retain **6 months**.

## 4. Restore Procedure
1. Put application in maintenance mode: `php artisan down`
2. Restore MySQL database:
   ```bash
   gunzip < /var/backups/ai-career/db_YYYY-MM-DD.sql.gz | mysql -u ai_career_user -p ai_career_db
   ```
3. Restore private evidence files to `/var/www/ai-career/backend/storage/app/private/`.
4. Verify permissions (`chown -R www-data:www-data storage`) and run `php artisan up`.
5. Verify `GET /api/health` returns `{"status":"ok","database":"connected"}`.
