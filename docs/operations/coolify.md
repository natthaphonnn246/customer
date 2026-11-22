# Customer production on Coolify

This repository builds an independent customer application. Database transfer is owned by the operator. Image build and startup never migrate, seed, generate an application key, connect to the old server, or copy production files. Preserve the existing `APP_KEY` and any `APP_PREVIOUS_KEYS`; replacing keys can make existing encrypted data unreadable.

## Build and runtime settings

| Coolify setting | Value |
| --- | --- |
| Build pack | Dockerfile |
| Base directory / build context | Repository root `/` |
| Dockerfile | `/docker/production/Dockerfile` |
| Docker target | `web` |
| Exposed/container port | `80` |
| Domain | Operator's HTTPS customer domain |
| Runtime environment | `docker/production/runtime.env.example` completed in Coolify secrets |
| Image liveness URL | `/healthz.txt`, expected body `ok` and newline |
| Container termination grace | At least `400` seconds |
| Persistent storage | Dedicated volume at `/var/www/html/storage` |

Use Dockerfile defaults for entrypoint and command. No build arguments or build-time secrets are required. Do not mount the whole application, `public`, `vendor`, or `bootstrap/cache`. Build context is an allowlist; `.env`, uploads, SQL dumps, cached configuration, installed dependencies and workstation artifacts are excluded. `public/icons` and `public/profile` are version-controlled static application assets; they are not migration sources. The build uses locked Composer dependencies with scripts disabled, Node 22 with `npm ci`, Vite assets, PHP 8.3, Apache and Supervisor. No lock upgrades are part of deployment preparation.

The PHP image provides `pdo_mysql`, `mbstring`, `exif`, `bcmath`, GD with JPEG/FreeType/WebP, `zip`, OPcache, `pcntl`, and Redis; DOM, XML, XMLReader, XMLWriter, SimpleXML, fileinfo, ctype, iconv, filter, hash, JSON, OpenSSL, session, tokenizer, POSIX and zlib are supplied by the PHP base. Composer checks actual production platform requirements during the image build. Node and Composer are build-only.

Startup validates production/HTTPS settings, preserved key format, MySQL and Redis configuration, cache selection, distinct Redis DBs, queue retry timing, feature flags and proxy trust without network calls. It initializes known directories on an empty storage mount, creates the public storage symlink and runs visible Laravel package discovery. Any error stops startup; there is no hidden `|| true`, key generation or database migration. Imported nested files need ownership provisioning during transfer, not a recursive boot-time chown.

## Runtime environment inventory

Set production values in Coolify, never in Git or Docker build args. The runtime example contains the supported production path. Configure a dedicated app Redis service and app-specific `REDIS_PREFIX`, `CACHE_PREFIX`, `SESSION_COOKIE` and `HORIZON_PREFIX`; never reuse another app's queue or cache. Runtime `DB_URL`, `DATABASE_URL`, and `REDIS_URL` are rejected to prevent silent connection overrides. Passwords may contain special characters: preserve them exactly in the secret UI, without shell interpolation.

| Area | Environment names and behavior |
| --- | --- |
| Application | `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `APP_KEY`, `APP_PREVIOUS_KEYS`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER=file`, `APP_MAINTENANCE_STORE` (unused with file driver). Application timezone remains the source's `Asia/Bangkok`; `APP_TIMEZONE` is commented out in source and has no effect. |
| MySQL | `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, optional `DB_SOCKET`, `DB_CHARSET`, `DB_COLLATION`, `MYSQL_ATTR_SSL_CA` (mount CA read-only if needed). `DB_FOREIGN_KEYS` is SQLite-only for local tests. Removed commented secondary-DB credentials are not a supported connection. |
| Redis/cache | `REDIS_CLIENT=phpredis`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_USERNAME`, `REDIS_PASSWORD`, `REDIS_DB`, `REDIS_CACHE_DB`, `REDIS_PREFIX`, `REDIS_CLUSTER`; `CACHE_STORE=redis` wins over legacy `CACHE_DRIVER`, with `CACHE_DRIVER` consulted only when `CACHE_STORE` is absent. `CACHE_PREFIX`, `REDIS_CACHE_CONNECTION=cache`, `REDIS_CACHE_LOCK_CONNECTION=default`. Default and cache DBs must differ. |
| Queue | `QUEUE_CONNECTION=redis`, `REDIS_QUEUE_CONNECTION=default`, `REDIS_QUEUE=default`, `REDIS_QUEUE_RETRY_AFTER=360`, `QUEUE_FAILED_DRIVER=database-uuids`, `QUEUE_WORKER_ENABLED=false`. Failed jobs and batching still require the existing imported database tables. |
| Session | `SESSION_DRIVER=redis`, `SESSION_CONNECTION=default`, `SESSION_STORE`, `SESSION_TABLE` (database driver only), `SESSION_LIFETIME`, `SESSION_EXPIRE_ON_CLOSE`, `SESSION_ENCRYPT`, `SESSION_COOKIE=customer_session`, `SESSION_PATH`, `SESSION_DOMAIN` (null for host-only), `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY`, `SESSION_SAME_SITE`, `SESSION_PARTITIONED_COOKIE`. |
| Storage | `FILESYSTEM_DISK=local`; do not change legacy disk roots. Optional S3 configuration: `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_URL`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT`. No S3 adapter is newly installed here. |
| Ingress | `TRUSTED_PROXIES`: comma-separated exact ingress IPs or bounded CIDRs. Empty trusts nobody. Wildcard, hostnames and zero-length CIDRs are rejected. Obtain the actual proxy source addresses from the deployment network; never trust every client. Forwarded host/proto/port/for headers affect requests only through this trust boundary. |
| reCAPTCHA | `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`; legacy sign-in `GOOGLE_RECAPTCHA_SECRET` takes precedence over `RECAPTCHA_SECRET_KEY` for that sign-in flow. Preserve both old names and values if currently configured. Both controller and rule read cached Laravel config. Verify allowed domain registration before cutover. |
| LINE | `LINE_LIFF_ID`, `LINE_CHANNEL_ID`, `LINE_CHANNEL_ACCESS_TOKEN`. Preserve existing values and coordinate callback/LIFF domain changes externally. Do not enable real outbound notifications during smoke checks. |
| Mail | Start with `MAIL_MAILER=log`. For deliberate SMTP delivery: `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `MAIL_EHLO_DOMAIN`; optional config-only `MAIL_URL`, `MAIL_SENDMAIL_PATH`, `MAIL_LOG_CHANNEL`. Other inherited providers use `POSTMARK_TOKEN`, `RESEND_KEY`, SES AWS variables. Verify required adapters before selecting inherited optional transports. |
| Logging | `LOG_CHANNEL=stderr`, `LOG_LEVEL`; inherited optional `LOG_STACK`, `LOG_DAILY_DAYS`, `LOG_DEPRECATIONS_CHANNEL`, `LOG_DEPRECATIONS_TRACE`, `LOG_SLACK_WEBHOOK_URL`, `LOG_SLACK_USERNAME`, `LOG_SLACK_EMOJI`, `LOG_PAPERTRAIL_HANDLER`, `PAPERTRAIL_URL`, `PAPERTRAIL_PORT`, `LOG_STDERR_FORMATTER`, `LOG_SYSLOG_FACILITY`. |
| Auth/Sanctum | Optional inherited `AUTH_GUARD`, `AUTH_MODEL`, `AUTH_PASSWORD_BROKER`, `AUTH_PASSWORD_RESET_TOKEN_TABLE`, `AUTH_PASSWORD_TIMEOUT`, `SANCTUM_STATEFUL_DOMAINS`, `SANCTUM_TOKEN_PREFIX`. Preserve existing auth behavior. |
| Horizon / scheduling | `HORIZON_DOMAIN`, `HORIZON_PATH`, `HORIZON_PREFIX`; the installed Horizon package is not launched. `SCHEDULER_ENABLED=false` controls the single Supervisor scheduler. |
| Inherited unused integrations | `SLACK_BOT_USER_OAUTH_TOKEN`, `SLACK_BOT_USER_DEFAULT_CHANNEL`; database cache `DB_CACHE_CONNECTION`, `DB_CACHE_TABLE`, `DB_CACHE_LOCK_CONNECTION`, `DB_CACHE_LOCK_TABLE`; Memcached `MEMCACHED_PERSISTENT_ID`, `MEMCACHED_USERNAME`, `MEMCACHED_PASSWORD`, `MEMCACHED_HOST`, `MEMCACHED_PORT`; DynamoDB `DYNAMODB_CACHE_TABLE`, `DYNAMODB_ENDPOINT` plus AWS variables; database queues `DB_QUEUE_CONNECTION`, `DB_QUEUE_TABLE`, `DB_QUEUE`, `DB_QUEUE_RETRY_AFTER`; Beanstalkd `BEANSTALKD_QUEUE_HOST`, `BEANSTALKD_QUEUE`, `BEANSTALKD_QUEUE_RETRY_AFTER`; SQS `SQS_PREFIX`, `SQS_QUEUE`, `SQS_SUFFIX` plus AWS variables. These existing config entries remain for compatibility; the production entrypoint requires Redis and does not supply additional adapters. |

There is no application-specific sync URL or sync API key environment variable in this source tree. Coordinate the existing external data synchronization and its database ownership separately; do not invent or copy another app's sync secrets.

## Persistent files and safe transfer

| Existing disk / public path | Persistent path inside container |
| --- | --- |
| `local` certificate disk | `/var/www/html/storage/app/public/certs` |
| `cert_image`, `importfiles` | `/var/www/html/storage/app/public` |
| `importseller` | `/var/www/html/storage/app/public/importsellercsv` |
| Browser `/storage/...` | Symlink to `/var/www/html/storage/app/public/...` |

Mount the entire `/var/www/html/storage` in a dedicated customer volume. Apache denies PHP-like files and indexes through the upload directory and public symlink. Per-directory `.htaccess` overrides are disabled; the original application rewrites, authorization header forwarding and trailing-slash redirect live in the vhost, so migrated `.htaccess` files cannot change handlers or access controls. Do not add a `public/upload` mount: this app's source does not use that legacy path. Keep this volume separate from the other application.

The operator verifies the actual old application path, actual volume host path and that `<VERIFIED_OLD_CUSTOMER_ROOT>/storage/app/public/` is the live upload source before copying. The following are templates only, not commands already executed. Replace placeholders only in a secure operator shell, using configured SSH access and an encrypted connection. No destination `--delete` is allowed.

```sh
# On the old host, inventory links/special files without following links.
find '<VERIFIED_OLD_CUSTOMER_ROOT>/storage/app/public' -type l -print
find '<VERIFIED_OLD_CUSTOMER_ROOT>/storage/app/public' ! -type f ! -type d ! -type l -print
# On the destination, use empty staging and inspect the volume before copying.
find '<STAGING_ROOT>/customer-public' -type l -print
find '<CUSTOMER_STORAGE_VOLUME>/app/public' ! -type f ! -type d -print
# Initial review; trailing slashes preserve the hierarchy beneath app/public.
rsync -rtn --itemize-changes --exclude='.env*' --exclude='*.key' --exclude='*.pem' --exclude='id_*' --exclude='*.log' -e ssh \
  '<OLD_HOST>:<VERIFIED_OLD_CUSTOMER_ROOT>/storage/app/public/' \
  '<STAGING_ROOT>/customer-public/'
# Initial transfer into operator-owned staging, then the dedicated storage volume.
rsync -rt --exclude='.env*' --exclude='*.key' --exclude='*.pem' --exclude='id_*' --exclude='*.log' -e ssh \
  '<OLD_HOST>:<VERIFIED_OLD_CUSTOMER_ROOT>/storage/app/public/' \
  '<STAGING_ROOT>/customer-public/'
rsync -rt '<STAGING_ROOT>/customer-public/' \
  '<CUSTOMER_STORAGE_VOLUME>/app/public/'
# Re-run checksum dry-run after both copies; investigate any mismatch.
rsync -rtnc --itemize-changes '<STAGING_ROOT>/customer-public/' \
  '<CUSTOMER_STORAGE_VOLUME>/app/public/'
```

Copy only the public file subtree. Do not copy `.env`, credentials, private keys, logs, sessions, queue data, old dependencies or old config caches. Inventory source and destination symlinks, sockets, devices and other special files before transfer. Use fresh empty staging; if the destination contains links or special files, stop and investigate before copying. These `rsync -rt` templates copy only regular files and directories: do not add `-a`, `-l`, `-L`, `--copy-links` or `--copy-dirlinks`. Preserve the originals; if a source link represents required content, verify its target and copy approved regular files from that explicit target separately. Never import filesystem links into the upload subtree, where Apache follows links. The image's intentional `public/storage` link stays outside the copied `storage/app/public` subtree. Inventory relative paths and file counts and compare checksums with the old source, not only staging. Keep any intended public certificate directories and CSV hierarchy intact. Provision copied file ownership to the image's `www-data` user (UID/GID 33 in this image); apply ownership once to the imported subtree and ensure directories are traversable and files readable/writable as required. Avoid world-writable permissions.

Initial copy can occur while the old app remains live. For the final pass, pause all old and new writers, imports, sync jobs and workers; repeat the source-to-staging and staging-to-volume copies and checksum comparison. Do not copy an entire storage directory containing old sessions or logs. The operator separately imports and verifies the database; there is no automated migration command here. Take coordinated DB/file snapshots before cutover, and retain them for rollback.

## Background processes and cutover

Both flags remain false for initial acceptance. Supervisor always owns Apache; enabled worker/scheduler output goes to container logs. Queue worker uses `queue:work redis --sleep=3 --tries=3 --timeout=300` and the configured Redis queue. Existing `RebuildCheckPurchaseCache` can run for 300 seconds, so `REDIS_QUEUE_RETRY_AFTER=360` exceeds that bound. Supervisor allows 320 seconds for worker termination; configure container grace at least 400 seconds to include Apache's 75-second grace. Check real import/job durations before enabling; do not shorten these intervals independently. Never launch Horizon and this worker against the same queue simultaneously.

Enable only one scheduler for this application, after disabling the old scheduler and verifying database/file ownership. It runs `app:delete-reportsellers` at 23:59 in the configured Asia/Bangkok application timezone. If database setting `WS01.del_reportseller` is `'1'`, that command permanently deletes purchase report rows at least three months old; confirm intended retention and backups before enabling. Preserve business logic and the existing setting. Enabling the scheduler can therefore delete data.

At cutover: approve database/file verification, stop old writers and allow in-flight work to finish, perform final file/DB synchronization, point the domain to the new service, verify HTTPS/auth/files and only then enable the new worker and scheduler as intended. Record which instance owns each background process. Do not let old/new apps simultaneously consume queues or mutate the same database during transfer.

## Acceptance and rollback

1. Verify actual image build, platform check and Vite build succeeded with unchanged lockfiles; confirm missing runtime secrets fail with variable names and never values.
2. With both flags false, `/healthz.txt` must return `ok`, `/up` must boot Laravel successfully, expected application routes must behave correctly, and Supervisor must show no worker/scheduler process. Static liveness alone does not validate the DB, Redis or integrations.
3. On a controlled deployment database, verify existing schema and expected settings, read and write permissions, Redis session/cache isolation and sign-in, reCAPTCHA and LINE flows. Verify SMTP delivery only after deliberate configuration. `/up` does not perform these functional checks automatically.
4. Test an uploaded PHP fixture returns 403, an uploaded `.htaccess` cannot enable directory indexes or apply a PHP handler to a harmless `.txt` fixture, directory indexes are unavailable, representative certificate/image/CSV URLs work, hashes/counts match, and uploaded content survives container recreation and redeploy with the same volume.
5. In the final controlled runtime, verify a real queued import/cache rebuild and single-scheduler ownership, retention settings, container logs and graceful job termination before accepting background-process enablement.

Rollback disables new workers/scheduler and new writes first, restores the previous image/routing with both flags off, and restores coordinated DB/file snapshots when necessary. Retain the persistent volume and existing application keys. If the new app has accepted writes, reconcile them before reverting data; blindly restoring an old database or volume loses new records/files. Re-enable only the intended old instance's background processes after ownership is settled.
