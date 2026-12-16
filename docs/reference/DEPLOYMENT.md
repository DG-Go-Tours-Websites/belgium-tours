# Deploying to Hostinger (shared hosting)

Hostinger shared plans run PHP and MySQL with hPanel. Steps below assume a Premium/Business plan with a domain attached. SSH is available on Business and above; the notes cover the no-SSH route too.

## 1. Prepare locally
1. `composer install --no-dev --optimize-autoloader`
2. `npm ci && npm run build` (assets are built locally; the server does not need Node).
3. Do not upload `node_modules`, `.git`, `.env`, `tests`.

## 2. Hostinger setup (hPanel)
1. **PHP version:** Advanced > PHP Configuration, choose 8.2 or newer. Make sure `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `curl`, `gd`, `intl`, `zip`, `exif` are ticked.
2. **Database:** Databases > MySQL Databases, create a database and user; note the names (Hostinger prefixes them).
3. **SSL:** Security > SSL, install the free certificate and force HTTPS.

## 3. Upload
Keep the application **outside** the web root.
- Upload the project to `/home/USER/gobelgium/` (everything except `public`).
- Upload the contents of `public/` into `/home/USER/domains/YOURDOMAIN/public_html/` (including `.htaccess`, `build/`, `fonts/`, `images/`).
- Edit `public_html/index.php` so the two paths point at the app folder:
  ```php
  require __DIR__.'/../../../gobelgium/vendor/autoload.php';
  $app = require_once __DIR__.'/../../../gobelgium/bootstrap/app.php';
  ```
  (adjust the number of `../` to match your layout) and the `storage/framework/maintenance.php` line the same way.
- Storage link: with SSH run `php artisan storage:link`. Without SSH, create a symlink with a one-off PHP script, or set `FILESYSTEM_DISK=public` and copy `storage/app/public` to `public_html/storage` after uploads (Admin uploads need the symlink, so SSH is strongly recommended).

## 4. Production `.env`
Create `/home/USER/gobelgium/.env` (never commit it):
```
APP_NAME="Go Belgium Tours"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
APP_KEY=            # php artisan key:generate --show
DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=file
MAIL_MAILER=smtp               # Hostinger email SMTP: host smtp.hostinger.com, port 465/587
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=enquiries@yourdomain.com
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=enquiries@yourdomain.com
RECAPTCHA_SITE_KEY=...         # real keys from google.com/recaptcha (v2 checkbox)
RECAPTCHA_SECRET_KEY=...
GHL_API_TOKEN=                 # Private Integration Token
GHL_LOCATION_ID=
ADMIN_SEED_EMAIL=you@yourdomain.com
ADMIN_SEED_PASSWORD=a-long-unique-password
```
Add the domain to the reCAPTCHA key's allowed domains.

## 5. First run (SSH)
```
php artisan migrate --force
php artisan db:seed --force          # first deploy only (creates admin + starter content)
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan ghl:setup                # once the GHL keys are in .env
```
Without SSH: import the database from a local `mysqldump` through phpMyAdmin and upload a pre-built `bootstrap/cache` (run the three cache commands locally with production values only if you can; otherwise skip them).

After every deploy: `php artisan migrate --force` and the three cache commands (or `php artisan optimize`).

## 6. Queue worker and scheduler (cron)
Shared hosting cannot keep a daemon alive, so run the queue from cron. hPanel > Advanced > Cron Jobs, every minute:
```
* * * * * /usr/bin/php /home/USER/gobelgium/artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
* * * * * /usr/bin/php /home/USER/gobelgium/artisan schedule:run >> /dev/null 2>&1
```
This sends enquiry emails and GHL syncs within a minute. (On a VPS, use Supervisor with `php artisan queue:work --tries=4`.)

## 7. Sitemap and search
`/sitemap.xml` and `/robots.txt` are generated automatically from the database. After launch submit the sitemap in Google Search Console and run the SEO_CHECKLIST.md.

## 8. Security checks before launch
- `APP_DEBUG=false`; `.env` not reachable over the web.
- Change the seeded admin password; remove unused admins.
- Real reCAPTCHA keys; GTM ID set; notification emails set.
- Legal pages reviewed by a professional; all `[CONFIRM: ...]` items resolved (CONTENT_TO_CONFIRM.md).
- Back up the database regularly (hPanel Backups plus your own export).

## 8. How the first deployment was set up (Hostinger)
Live at **https://gobelgiumtrips.com** (moved from the temporary `slategrey-chimpanzee-513787.hostingersite.com` on 2026-11-24, see section 9). The account is shared with other sites: only touch the `gobelgiumtrips.com` folder.

- **Layout** (under `~/domains/<domain>/`): the app is in `gobelgium/` (outside the web root, owns `.env`, `vendor/`, `storage/`); `public_html/` holds what used to be `public/` (`build/`, `images/`, `fonts/`, `media/`, `.htaccess`, `storage` symlink to `../gobelgium/storage/app/public`).
- **`public_html/index.php`** points to `../gobelgium` and calls `$app->usePublicPath(__DIR__)` so Vite finds `build/manifest.json` in the web root. The `gobelgium/public` folder is deleted after copying.
- **PHP version:** the installed packages need PHP 8.4 or newer. The first line of `public_html/.htaccess` is `AddHandler application/x-httpd-php84 .php`. (Setting the PHP version in hPanel does the same.) Over SSH use `/opt/alt/php85/usr/bin/php` (or `php84`) for `composer` and `artisan`; the default `php` there is 8.2.
- **Database:** `DB_HOST=127.0.0.1` from the server (the `srv...hstgr.io` host only works from allowed remote IPs). Starter content was copied from the local database (content tables only: pages, packages, tour types, destinations, FAQs, testimonials, journal posts, quiz, settings). The admin user was created with `AdminSeeder` from `ADMIN_SEED_*` in `.env`.
- **Updating the live site:** from the repo run `npm run build`; upload `git archive HEAD` plus `public/build`; on the server extract into `gobelgium/`, run `php artisan migrate --force`, copy the new `public/` files into `public_html/` (keep `index.php`, `.htaccess` first line and the `storage` symlink), run `composer install --no-dev --optimize-autoloader` when `composer.lock` changed, then `php artisan config:cache route:cache view:cache`.
- **Cron (hPanel > Advanced > Cron Jobs, every minute):** `/opt/alt/php84/usr/bin/php /home/u514035692/domains/gobelgiumtrips.com/gobelgium/artisan queue:work --stop-when-empty --max-time=55` (SSH has no `crontab` command on this plan).
- **Trash purge cron (second job, once a day):** `/opt/alt/php85/usr/bin/php /home/u514035692/domains/gobelgiumtrips.com/gobelgium/artisan history:purge-trash`. Without it, deleted items stay in Admin > Trash past 60 days.
- **Still to do before real traffic:** real reCAPTCHA keys (the server `.env` has Google's always-pass TEST keys, which give no spam protection), SMTP details for enquiry emails (`MAIL_MAILER` is `log`, so no email is sent yet), GHL keys, a phone/email in Admin > Settings, and a decision on whether this temporary domain should be hidden from search engines until the real domain is attached.

**Uploads link.** `public_html/storage` must point to the app's uploads with a RELATIVE link, so it survives a folder move: `cd ~/domains/<domain>/public_html && ln -s ../gobelgium/storage/app/public storage` (remove a broken old link first). Hostinger's web server does not follow this link (seen 2026-12-16, link intact), so photos are served by the app (`UploadController`). Keep the route and the `local` disk's `serve` = false, and run `config:cache` and `route:cache` after deploying either.

## 9. Moving to the final domain (done 2026-11-24)
The domain is registered at Hostinger. In hPanel (Websites > Manage website > Connect domain) the site was switched from the temporary domain to `gobelgiumtrips.com`; Hostinger moved everything itself to `~/domains/gobelgiumtrips.com/` (`gobelgium/` with `.env`, `vendor/`, `storage/`; `public_html/`) and the old temporary address now answers 403. What still had to be done by hand:
- **Clear the cached config.** `bootstrap/cache/config.php` held the OLD absolute folder path, so the site returned a 500. Delete `bootstrap/cache/config.php`, `routes-v7.php` and `events.php` (and `storage/framework/views/*.php`), run `php artisan optimize:clear`, then `config:cache route:cache view:cache`. Do this again after any future folder or domain move.
- **`APP_URL=https://gobelgiumtrips.com`** in the server `.env` (backup of the old file: `.env.bak-before-domain`). Canonical links, social-share tags, `robots.txt` and the sitemap all follow it.
- **`www` redirect:** a rule at the top of `public_html/.htaccess` (after `RewriteEngine On`) sends `www.gobelgiumtrips.com` to `https://gobelgiumtrips.com` with a 301 (backup: `.htaccess.bak-before-www-redirect`). `http` is redirected to `https` by Hostinger (Force HTTPS in hPanel > Security > SSL). Deploys must not overwrite `public_html/.htaccess`.
- The deploy script path is now `~/domains/gobelgiumtrips.com`. Database settings did not change (`DB_HOST=127.0.0.1`).
- Still to do for launch: real reCAPTCHA keys registered for this domain, a real sender address for `MAIL_FROM_ADDRESS` (still `enquiries@example.com`), the Google Ads final URLs and Search Console property, and the cron job in hPanel (use the new path in section 8).
