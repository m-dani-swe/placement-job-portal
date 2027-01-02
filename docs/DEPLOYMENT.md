# Deployment runbook

For one Ubuntu server with Nginx, PHP-FPM 8.3 and MySQL 8. The app lives in `/var/www/portal` and runs as `www-data`. Local setup on your own machine is in the [README](../README.md).

## 1. Environment and config

Create `.env` on the server from `.env.example`. Never commit it. Every value below is a placeholder.

| Key | Production example | Notes |
|---|---|---|
| `APP_NAME` | `"Placement Job Portal"` | Shown in emails and page titles |
| `APP_ENV` | `production` | |
| `APP_KEY` | `base64:...` | `php artisan key:generate`, once. Keep a copy somewhere safe. Changing it logs everyone out |
| `APP_DEBUG` | `false` | `true` would show stack traces to visitors |
| `APP_URL` | `https://portal.example.com` | Used in email links |
| `LOG_CHANNEL` | `stack` | |
| `LOG_STACK` | `daily,slack` | Use `daily` alone if there is no Slack webhook |
| `LOG_LEVEL` | `error` | |
| `LOG_DAILY_DAYS` | `14` | Log files kept |
| `LOG_SLACK_WEBHOOK_URL` | `https://hooks.slack.com/services/...` | Secret |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | |
| `DB_DATABASE` | `placement_job_portal` | |
| `DB_USERNAME` | `portal_app` | Not `root`. Needs rights on this database only |
| `DB_PASSWORD` | `change-me` | Secret |
| `MAIL_MAILER` | `smtp` | `log` sends nothing |
| `MAIL_HOST` / `MAIL_PORT` | `smtp.example.com` / `587` | |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | `apikey` / `change-me` | Secret |
| `MAIL_FROM_ADDRESS` | `no-reply@example.com` | Must be allowed by the mail provider |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` | |
| `QUEUE_CONNECTION` | `database` | Needs a worker (section 3) |
| `CACHE_STORE` | `database` | |
| `SESSION_DRIVER` | `database` | |
| `SESSION_LIFETIME` | `120` | Minutes |
| `SESSION_SECURE_COOKIE` | `true` | Cookies over HTTPS only |
| `FILESYSTEM_DISK` | `local` | Resumes stay in `storage/app/private` |
| `SANCTUM_EXPIRATION` | `10080` | API token lifetime in minutes (7 days) |

## 2. First-time setup

Needs PHP 8.3 (with `mbstring`, `xml`, `curl`, `zip`, `mysql`, `bcmath`), Composer 2, Node 22+, Nginx, MySQL 8, Supervisor and Certbot.

```bash
cd /var/www
git clone https://github.com/m-dani-swe/placement-job-portal.git portal
cd portal
cp .env.example .env            # then fill in the table above
composer install --no-dev --optimize-autoloader
php artisan key:generate
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R g+w storage bootstrap/cache
chmod 640 .env && sudo chgrp www-data .env
```

Do **not** run the seeder in production. It creates accounts with the password `password`.

Create the first admin with `php artisan tinker`, using a real email and a strong password:

```php
$u = new App\Models\User(['name' => 'Admin', 'email' => 'admin@your-domain.com', 'password' => 'use-a-long-unique-password']);
$u->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
```

In `php.ini` set `upload_max_filesize=6M` and `post_max_size=8M`.

### SSL and HTTPS

```nginx
server {
    listen 80;
    server_name portal.example.com;
    root /var/www/portal/public;      # never the project folder
    index index.php;
    client_max_body_size 8M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location = /index.php {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
    location ~ /\.(?!well-known) {
        deny all;
    }
    location ~ \.php$ {
        return 404;
    }
}
```

Then `sudo certbot --nginx -d portal.example.com --redirect` adds the certificate and sends HTTP to HTTPS. Check renewal with `sudo certbot renew --dry-run`.

If you later put a load balancer or CDN in front, configure trusted proxies first. Otherwise rate limits see one IP for everybody.

## 3. Queue worker

Status emails are queued, so without a worker they are never sent.

**Supervisor** (`/etc/supervisor/conf.d/portal-worker.conf`):

```ini
[program:portal-worker]
command=php /var/www/portal/artisan queue:work --tries=3 --backoff=60 --timeout=60 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=90
redirect_stderr=true
stdout_logfile=/var/www/portal/storage/logs/worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl status
```

**Cron fallback**, where Supervisor is not available (`crontab -u www-data -e`). Use one or the other, not both.

```cron
* * * * * flock -n /tmp/portal-queue.lock php /var/www/portal/artisan queue:work --stop-when-empty --tries=3 --max-time=55
```

## 4. Deploying a release

Deploy a tag, so there is always something exact to go back to:

```bash
git tag -a v1.0.0 -m "First release" && git push origin v1.0.0    # from your machine
```

### Before

- [ ] `php artisan test` passes and `composer audit` and `npm audit` are clean (run these on a development machine)
- [ ] New migrations have been run against a copy of the data
- [ ] New `.env` keys are added on the server
- [ ] Note the current release: `git describe --tags`
- [ ] A fresh backup passes its check: `sudo /var/www/portal/scripts/backup-db.sh`

### Deploy

```bash
cd /var/www/portal
php artisan down
git fetch --tags && git checkout v1.0.0
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
sudo systemctl reload php8.3-fpm
php artisan up
```

Run these as a deploy user that can write the project, with `storage` and `bootstrap/cache` group-writable by `www-data`. Stop at the first command that fails and go to section 7. The site stays in maintenance mode until `php artisan up`.

After changing `.env`, run `php artisan config:cache` again.

### After

- [ ] `curl -fsS -o /dev/null -w "%{http_code}\n" https://portal.example.com/up` prints `200`
- [ ] `http://` redirects to `https://`
- [ ] Log in, open Opportunities, and download a resume as an employer
- [ ] Change a test application's status and check that the email arrives
- [ ] `php artisan queue:failed` is empty and today's log has no new errors

## 5. Backups

`scripts/backup-db.sh` dumps the database, restores the dump into a scratch database, and checks the table count, migrations and users. A dump that has never been restored is not yet a backup. It exits with an error if any check fails.

Create a MySQL user for it:

```sql
CREATE USER 'portal_backup'@'localhost' IDENTIFIED BY 'change-me';
GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES ON placement_job_portal.* TO 'portal_backup'@'localhost';
GRANT ALL PRIVILEGES ON portal_restore_check.* TO 'portal_backup'@'localhost';
```

Put its login in `/etc/portal/backup.cnf`, readable by root only (`chmod 600`):

```ini
[client]
user=portal_backup
password=change-me
```

Nightly, in root's crontab. Failures go to the system log:

```cron
30 2 * * * /var/www/portal/scripts/backup-db.sh 2>&1 | logger -t portal-backup
```

Also set an alert if no `Backup verified` line appears for a day, and copy `/var/backups/portal` to another machine. The script covers the database only. Back up `storage/app/private` (resumes) and `.env` too, encrypted.

## 6. Monitoring

**Health check:** `GET /up` returns 200 when the app boots and the database answers, and 500 when the database does not. It keeps answering during maintenance mode. Point an uptime monitor at it every minute and alert after two failures in a row. It does not check the queue or mail.

**Queue:** check `php artisan queue:failed` daily. Retry with `php artisan queue:retry all` after fixing the cause. A growing `jobs` table means the worker has stopped.

**Log rotation:** with `LOG_STACK=daily` Laravel starts a new file each day and keeps `LOG_DAILY_DAYS` of them. Supervisor rotates the worker log, and Ubuntu's `logrotate` handles Nginx.

**Error alerts:** with `slack` in `LOG_STACK`, anything logged at `error` or above, including unhandled exceptions, is posted to the webhook. Test it once after setup:

```bash
php artisan tinker --execute="Log::error('Test alert from production');"
```

Also watch disk space, since uploads and backups grow.

## 7. Rollback

Decide first what went wrong.

### A. The release is broken but the database is fine

Use this when there were no new migrations, or they only added things the old code ignores.

```bash
php artisan down
git checkout v0.9.0                 # the release you noted before deploying
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
sudo systemctl reload php8.3-fpm
php artisan up
```

### B. A migration ran fully and has to be undone

Do this **before** checking out the old code, because the old code does not contain the new migration files.

```bash
php artisan down
php artisan migrate:status          # which batch did this release add?
php artisan migrate:rollback --force
```

`migrate:rollback` undoes the latest batch. If this release added no migration, that is the previous release's batch, so do not run it. Rolling back also deletes whatever was stored in the dropped columns or tables. Then continue with A.

### C. A migration failed part way, or data is damaged

MySQL does not undo schema changes when a migration fails, so the database may be half changed. Restore the backup taken before the deploy. Anything written after that backup is lost, so keep the site down while you do it.

```bash
php artisan down
sudo ls -lt /var/backups/portal | head        # pick the one taken before the deploy
sudo gzip -t /var/backups/portal/placement_job_portal-YYYYMMDD-HHMMSS.sql.gz
sudo mysql -e "DROP DATABASE placement_job_portal; CREATE DATABASE placement_job_portal;"
sudo sh -c 'gunzip -c /var/backups/portal/placement_job_portal-YYYYMMDD-HHMMSS.sql.gz | mysql placement_job_portal'
```

Then continue with A.

### Verify the rollback

- [ ] `git describe --tags` shows the release you went back to
- [ ] `php artisan migrate:status` shows nothing pending
- [ ] `/up` returns 200
- [ ] `sudo supervisorctl status` shows the worker running, and `php artisan queue:failed` has nothing new
- [ ] Log in and check that recent applications and resume downloads are there

Then write down what failed, when, and how it was fixed.
