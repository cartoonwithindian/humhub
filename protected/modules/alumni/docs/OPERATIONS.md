# Alumni Module — Operations Guide (Phase 1)

This guide documents the running environment, configuration, backup/reset procedures, and operational tasks for the HumHub Alumni module. Keep secrets (administrator password, SMTP password) out of this file and out of version control.

## 1. Environment at a glance

| Component | Value |
|---|---|
| Workspace | `/home/hackersage/alumni` |
| HumHub checkout | `/home/hackersage/alumni/humhub` (commit `f257b8ff4b`, HumHub 1.19.6-dev) |
| Custom module | `humhub/protected/modules/alumni` (v1.0.0) |
| Chat module | `humhub/protected/modules/mail` — Marketplace **Messenger** module (v3.4.8, enabled) |
| Web container | `humhub-web` (PHP 8.2.36, built-in server on port 8080, workdir `/var/www/html`) |
| Database container | `humhub-db` (MariaDB 11.8, host port 3306) |
| Application URL | `http://localhost:8080` (`base.baseUrl` setting) |
| Login URL | `http://localhost:8080/index.php?r=user%2Fauth%2Flogin` |
| Runtime/test directory | `/home/hackersage/alumni/humhub-run` |

Local container management:

```bash
podman ps
podman logs humhub-web
podman exec humhub-web php protected/yii help
```

The web container runs on the host network namespace; the local database is reachable on `127.0.0.1:3306`.

## 2. Application URL and base URL

Current configured URL: **`http://localhost:8080`**.

- Change it in HumHub admin: `Administration → Settings → Basic` (`/index.php?r=admin%2Fsetting%2Fbasic`) → **Base URL**.
- Or update the setting directly and flush caches:

```bash
mariadb -h127.0.0.1 -uhumhub -phumhubpass humhub \
  -e "UPDATE setting SET value='https://your.domain' WHERE module_id='base' AND name='baseUrl';"
podman exec humhub-web php protected/yii cache/flush-all
```

Notes:

- The pre-module backup contained an old ephemeral Cloudflare tunnel URL; it was replaced with `http://localhost:8080` for the clean baseline. Update `baseUrl` whenever the app is served from a different hostname/tunnel.
- `humhub-run/router.php` handles proxy headers (including `X-Forwarded-Proto`) for the local PHP built-in server.
- For external access use a stable HTTPS reverse proxy/tunnel; the PHP built-in server is for development only.

## 3. Administrator access and credentials

- Username: `admin`
- Password: rotated from the old default (`admin1234` is rejected). The current password is stored outside the HumHub repository in:
  - `/home/hackersage/alumni/humhub-run/admin-credentials.txt` (permissions `600`; keep private, do not commit/publish).
- Reset the password from the host:

```bash
podman exec -it humhub-web php protected/yii user/set-password admin '<new-password>'
```

- The administrator email is still the default `admin@example.com`; update it under core user administration before production use.
- The test suite verifies the old default password is rejected and login works with the rotated password.

### Demo accounts (local development)

Two demo accounts were added on request and are active (no admin approval pending):

| Username | Role | Email | Group | Member record |
|---|---|---|---|---|
| `student1` | Student | `student1@example.edu` | `Students` | `student` / `unverified` |
| `faculty1` | Faculty | `faculty1@example.edu` | `Faculty` | `faculty` / `unverified` |

Passwords are stored outside the repository in `/home/hackersage/alumni/humhub-run/demo-accounts.txt` (permissions `600`; do not commit or publish). The `Faculty` group and the `Member::TYPE_FACULTY` (`faculty`) member type were added to support the faculty account; all other users continue to default to `student` / `unverified` via the user creation hook.

## 4. Database access and backup/restore

Local development database connection (from `humhub-run/router.php`/local setup):

```bash
mariadb -h127.0.0.1 -uhumhub -phumhubpass humhub
```

Useful helper style for scripted checks (note `--raw` avoids escaping JSON metadata backslashes):

```bash
mariadb -h127.0.0.1 -uhumhub -phumhubpass humhub -N -B --raw -e "SELECT ...;"
```

### Pre-module backups

- `humhub-run/backup-pre-alumni.sql` — taken before the Alumni module tables existed (no Alumni module, no demo accounts, no Messenger tables).
- `humhub-run/backup-pre-messenger.sql` — taken with Alumni + demo accounts (`student1`, `faculty1`) present, before Messenger was installed.
- `humhub-run/backup-post-messenger.sql` — clean post-setup snapshot with Alumni + demo accounts + Messenger enabled and an empty inbox.

Restore one with:

```bash
mariadb -h127.0.0.1 -uhumhub -phumhubpass humhub < humhub-run/backup-pre-alumni.sql
```

### Restoring the clean post-setup baseline

Restoring `backup-pre-alumni.sql` returns to the admin-only baseline (it removes Alumni data, demo accounts, and Messenger/mail tables). The dump does not contain the `alumni_*` or Messenger tables, and restoring it does not drop tables created after the backup. Use the full reset sequence below (this is the sequence used to return to the clean baseline after testing):

```bash
# 1. Restore the pre-module database backup
mariadb -h127.0.0.1 -uhumhub -phumhubpass humhub < humhub-run/backup-pre-alumni.sql

# 2. Drop leftover module tables (disable FK checks because of module foreign keys)
mariadb -h127.0.0.1 -uhumhub -phumhubpass humhub -e "
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS alumni_audit_log, alumni_club_position, alumni_club,
  alumni_member, alumni_graduation_year, alumni_course, alumni_department,
  message_entry, user_message, message, message_tag, user_message_tag;
SET FOREIGN_KEY_CHECKS=1;"

# 3. Clear stale module/migration bookkeeping if present
mariadb -h127.0.0.1 -uhumhub -phumhubpass humhub -e "
DELETE FROM module_enabled WHERE module_id IN ('alumni', 'mail');
DELETE FROM migration WHERE version LIKE 'm261229%';"
# Messenger migration rows are already removed by the step 1 restore.
# If you restore a dump that still has them, remove versions recorded by
# `module/enable mail` (e.g. m131023_165507_initial and the other mail migrations).

# 4. Enable Alumni module (runs migration) and run idempotent setup
podman exec humhub-web php protected/yii module/enable alumni
podman exec humhub-web php protected/yii alumni/setup

# 4b. Enable Messenger module (runs its 9 migrations) if module files are present;
#     otherwise run `module/install mail` first, then `module/enable mail`.
podman exec humhub-web php protected/yii module/enable mail

# 5. Re-apply administrator password (read from credentials file, do not echo)
ADMIN_PASSWORD="$(grep -i '^Admin password:' humhub-run/admin-credentials.txt | cut -d: -f2- | xargs)"
podman exec humhub-web php protected/yii user/set-password admin "$ADMIN_PASSWORD"
unset ADMIN_PASSWORD

# 6. Restore local application URL
mariadb -h127.0.0.1 -uhumhub -phumhubpass humhub \
  -e "UPDATE setting SET value='http://localhost:8080' WHERE module_id='base' AND name='baseUrl';"
podman exec humhub-web php protected/yii cache/flush-all
```

To restore the version with demo accounts, use `backup-pre-messenger.sql` instead in step 1, skip the demo-account loss, and still run step 4b (`module/enable mail`). Alternatively restore `backup-post-messenger.sql` directly for the full current state (Alumni + demo accounts + Messenger) — no re-enable required.

Expected clean baseline after these steps:

- 1 user (`admin`, status enabled)
- 5 groups: Administrators, Users, Students (default), Alumni, Club Leaders
- 10 spaces: `noname` (id 1) + 9 linked club spaces
- 9 clubs (all active, linked spaces 2–10), 0 committee positions, 0 member records
- 9 departments, 10 courses, 36 graduation years (2000–2035)
- 2 audit rows: `reference.seeded`, `setup.completed`
- 0 `group_permission` rows; `alumni` enabled with migration `m261229_000001_initial` recorded
- Registration: `user.auth.needApproval=1`, Students default group, non-admin groups hidden at registration

## 5. Module lifecycle

Module id: `alumni`. Console commands run inside the web container:

```bash
# Enable (runs alumni migrations)
podman exec humhub-web php protected/yii module/enable alumni

# Idempotent setup: groups/registration policy, reference data, official clubs+Spaces,
# member backfill, Club Leaders sync, audit entry only if changes occurred
podman exec humhub-web php protected/yii alumni/setup
# alias: php protected/yii alumni

# Disable
podman exec humhub-web php protected/yii module/disable alumni
```

`alumni/setup` is safe to run repeatedly and never overwrites existing clubs, reference edits, or group changes. The module migration creates seven `alumni_*` tables and does not alter core tables.

### Messenger (chat) module

HumHub has **no built-in chat** in core. Native private messaging is provided by the Marketplace module **Messenger** (module id `mail`), installed to `humhub/protected/modules/mail`. It is installed and enabled here (v3.4.8 at time of install).

Install / enable commands:

```bash
# Install from the HumHub Marketplace (downloads and extracts protected/modules/mail)
podman exec humhub-web php protected/yii module/install mail

# Enable (runs the 9 Messenger migrations) and clear caches
podman exec humhub-web php protected/yii module/enable mail
podman exec humhub-web php protected/yii cache/flush-all

# Verify
podman exec humhub-web php protected/yii module/list
```

Where to find chat in the UI (after logging in as any active user):

- Click the **envelope icon** in the top-right header → **Show all messages** / **+** (new message).
- Direct URL: **`http://localhost:8080/index.php?r=mail%2Fmail%2Findex`** (inbox/conversations page).
- On a user's profile, use the envelope control to start a conversation with that user.

Verified behavior: `student1` sent a message to `faculty1`, `faculty1` saw it in the inbox and replied, and `student1` saw the reply (two-way chat works). The test conversation was removed afterward, so the inbox starts empty.

Permissions and configuration:

- Default permissions allow logged-in users to start conversations and receive private messages; admins can restrict these per group in **Administration → Users → Groups** (permissions `Start new conversations`, `Receive private messages`).
- Messenger files live outside the `alumni` module and are ignored by `protected/modules/.gitignore`; back up `humhub/protected/modules/mail` separately (or reinstall with `module/install mail`) when moving/upgrading.
- Update with `podman exec humhub-web php protected/yii module/update mail` or the Admin Marketplace UI.

Caveats:

- Email notifications for new messages depend on working SMTP (section 7) **and** a queue/cron worker (section 8). Until those are configured, users still see in-app unread indicators and conversations while using the site, but message emails will not be delivered and background jobs will remain queued.
- Operational tables created by Messenger: `message`, `message_entry`, `message_tag`, `user_message`, `user_message_tag`.

## 6. Registration, roles, and groups

Configured by `alumni/setup` and enforced server-side by the module:

- New registrations default to the **Students** group and require administrator approval (`user.auth.needApproval=1`).
- **Alumni** and **Club Leaders** groups are managed through assignment workflows; non-admin groups are hidden from the registration form.
- **Club Leaders** membership is synchronized automatically on leader assign/replace/remove (and by `alumni/setup`).
- The administrator group (core Administrators) keeps full system administration.
- Alumni module permissions (`alumni_manage_platform`, `alumni_verify_alumni`, `alumni_manage_clubs`, `alumni_manage_jobs`, `alumni_manage_events`, `alumni_moderate_content`, `alumni_manage_notices`, `alumni_view_audit_log`, `alumni_export_data`) can be granted to groups via core group management. Some are reserved for later phases as listed in `PHASE1.md`.

## 7. SMTP and email configuration

### Current state

- Transport: `base.mailerTransportType = php`
- Sender address: `base.mailerSystemEmailAddress = social@example.com` (placeholder)
- Sender name: `base.mailerSystemEmailName = admin@example.com` (placeholder)
- No SMTP host/port/username/password or DSN is stored.
- The container has no local MTA (`/usr/sbin/sendmail` missing). Mail sends fail with:
  `Process failed with exit code 127: sh: 1: /usr/sbin/sendmail: not found`
  in `protected/runtime/logs/app.log`. User/approval database state still updates, but email notifications will not be delivered.

### Configuring SMTP

Configure in HumHub admin: **Administration → Settings → Mailing** (route `/index.php?r=admin%2Fsetting%2Fmailing-server`) and use **Save & Test** (`/admin/setting/mailing-server-test`).

Required form settings for SMTP/SMTPS:

| Setting | Meaning |
|---|---|
| E-Mail sender name | Display name for system mail |
| E-Mail sender address | Valid From address (required) |
| E-Mail reply-to | Optional reply-to address |
| Mail Transport Type | `SMTP/SMTPS` or `Custom DSN` |
| Hostname / Port | SMTP server and port (e.g. 587 or 465) |
| Use SMTPS | Enable TLS transport |
| Allow Self-Signed Certificates | Only if required by your mail server |
| Username / Password | SMTP credentials |

Corresponding stored settings (written by the admin form): `mailerTransportType`, `mailerSystemEmailAddress`, `mailerSystemEmailName`, `mailerSystemEmailReplyTo`, `mailerHostname`, `mailerPort`, `mailerUseSmtps`, `mailerAllowSelfSignedCerts`, `mailerUsername`, `mailerPassword` (or `mailerDsn` for DSN transport).

Note: when the HumHub Docker environment flag (`HUMHUB_DOCKER=true`) is set, the admin form removes the `php` transport option; use SMTP/SMTPS or Custom DSN there.

## 8. Queue and cron configuration

### Current state

- Queue driver: HumHub database queue (`humhub\modules\queue\driver\MySQL`), stored in the `queue` table.
- `queue/info` currently reports **2 waiting jobs** (0 reserved/done). No queue worker or cron scheduler is running inside the container (`crond`/`cron` is not installed).

### Commands

```bash
# Inspect queue status
podman exec humhub-web php protected/yii queue/info

# Process all currently queued jobs once
podman exec humhub-web php protected/yii queue/run

# Long-running worker (alternative to cron queue/run)
podman exec humhub-web php protected/yii queue/listen

# Run HumHub cron jobs (daily/hourly tasks)
podman exec humhub-web php protected/yii cron/run
```

### Recommended schedule

HumHub's installer recommends adding both lines to the host crontab (rootless podman commands need the same user environment/lingering session as the containers):

```cron
* * * * * podman exec humhub-web php protected/yii queue/run >/dev/null 2>&1
* * * * * podman exec humhub-web php protected/yii cron/run >/dev/null 2>&1
```

Equivalent inside a container-based scheduler: `php /var/www/html/protected/yii queue/run` and `php /var/www/html/protected/yii cron/run`.

The queue handles queued notifications and other background jobs (including search indexing and mail notifications); `cron/run` handles scheduled HumHub maintenance. Until a worker/cron is running, jobs remain in the `queue` table.

## 9. Logs and troubleshooting

- Application log: `humhub/protected/runtime/logs/app.log`
- Container web log: `podman logs humhub-web`
- Common checks:
  - Login redirect loop/base URL mismatch → verify `base.baseUrl` and proxy headers.
  - Mail errors → configure SMTP as above.
  - Pending background jobs → run queue worker/cron as above.
  - Permission issues → inspect user's groups and `group_permission` rows; module admin routes additionally check active status and ownership.

## 10. Test suite

Script: `/home/hackersage/alumni/humhub-run/phase1-tests.py`

```bash
python3 /home/hackersage/alumni/humhub-run/phase1-tests.py
```

- Requires Python `requests` and `beautifulsoup4`, plus the live web/DB containers.
- Starts from the **clean post-setup baseline** and creates module fixtures (users, groups, invite, clubs, reference entries, audit rows, etc.).
- Leaves fixtures behind by design; restore the clean baseline with the reset procedure in section 4 afterwards.
- Latest saved result: `humhub-run/phase1-tests.log` — **363 passed, 0 failed**.
- Also run syntax checks after code changes:

```bash
find humhub/protected/modules/alumni -name '*.php' -print0 | xargs -0 -n1 php -l
python3 -m py_compile humhub-run/phase1-tests.py
```

## 11. Hardening / production checklist

- [ ] Configure SMTP/SMTPS and verify with **Save & Test**.
- [ ] Install host cron / queue worker for `queue/run` and `cron/run`.
- [ ] Replace default `admin@example.com` and placeholder sender addresses.
- [ ] Set `baseUrl` to the final stable HTTPS URL and use a production web server/TLS proxy instead of the PHP built-in server.
- [ ] Rotate the administrator password again if it was ever exposed; keep `admin-credentials.txt` private and excluded from version control.
- [ ] Change the local database credentials outside the development environment.
- [ ] Back up the database and `protected/modules/alumni` before deploying/upgrading.
- [ ] Do not proceed to Phase 2 until Phase 1 is accepted; Phase 2 will cover profiles/directory, verification proof-document workflow, messaging, jobs, mentorship, events, etc.
