# Deploy notes: elearning.harrietellis (Moodle 4.5.17+ on PHP 8.3)

This repository holds everything the **web folder** needs: the complete Moodle 4.5.17+ code (official files) plus our plugin. Data, dumps, the real `config.php` and secrets are not here.

| In this repository | Purpose |
|---|---|
| Moodle code folders and root files | The official Moodle 4.5.17+ release, unchanged (see `MOODLE_VERSION`). Developer-only files are left out. |
| `local/legacypw/` | Password bridge: users keep signing in with the password they had before the Moodle 4.3 upgrade step (which replaces every old md5 hash with a random one). No core edit. |
| `config.php.template` | Config with placeholders. Becomes `config.php` on the server (never committed). |
| `MOODLE_VERSION` | The exact official release, with its sha256 and what was left out. |
| `.gitignore` | Keeps config, data, dumps and keys out of git. |

## 1. Requirements
PHP 8.1 to 8.3 (tested 8.3.30) with curl, fileinfo, gd, intl, mbstring, exif, mysqli, openssl, soap, sodium, zip, opcache; `max_input_vars` of at least 5000; MySQL 8.4+; HTTPS; cron every minute; Ghostscript if PDF annotation is used.

## 2. Code
1. Check out this repository as the web root (the plugin is already in `local/legacypw`; for Moodle 5.x it moves to `public/local/legacypw`).
2. Optional proof: compare it with the official release named in `MOODLE_VERSION` (sha256 there).
3. Create `config.php` from `config.php.template`. Use the **live** `passwordsaltmain`: a different salt locks out the users who rely on the bridge.

## 3. Data
Carry `moodledata/filedir` (all course and learner files) and `moodledata/secret/key/sodium.key` (without it encrypted settings become unreadable). Do not carry `cache`, `localcache`, `temp`, `trashdir`, `lock` or `muc`; Moodle rebuilds them. Keep `moodledata` outside the web folder and writable by the web server.

## 4. Upgrade and the password bridge (order matters)
Moodle 4.3's upgrade step overwrites old md5 password hashes. Therefore, **before the upgrade run that crosses 4.3** (for example 3.10 to 4.5), in maintenance mode so nobody can log in:

```sql
CREATE TABLE legacypw_save AS
  SELECT id AS userid, password AS md5hash FROM mdl_user
  WHERE deleted = 0 AND auth = 'manual' AND password REGEXP '^[a-f0-9]{32}$';
```

Run the upgrade (`php admin/cli/upgrade.php --non-interactive`). It installs `local_legacypw`. Then, still in maintenance mode:

```sql
INSERT INTO mdl_local_legacypw (userid, md5hash, state, timecreated)
  SELECT userid, LOWER(md5hash), 'pending', UNIX_TIMESTAMP() FROM legacypw_save;
```

Check the row counts match, run `php admin/cli/purge_caches.php`, then leave maintenance mode. Keep `legacypw_save` until everything is verified.

How the bridge behaves: on login, if the typed password matches the saved old hash (same rules as Moodle 3.10), the modern hash is stored and the normal login continues. A wrong password changes nothing. A later password change (reset, admin or user) switches the bridge off for that user.

## 5. After the upgrade
- Moodle 4.5 turns activity indentation off. To keep the old look: `php admin/cli/cfg.php --component=format_topics --name=indentation --set=1` and the same for `format_weeks`.
- Moodle 4.5 removes a few hundred legacy rows of the long-gone "assignment" module. Keep a backup copy of them; the project notes describe how they were restored.
- Do **not** run scheduled cron until the recycle-bin cleanup tasks (`cleanup_course_bin`, `cleanup_category_bin`) and `remove_orphaned_editpdf_files` are excluded, if the recycle bin must be kept.
- Email is sent by the server's own mail function unless SMTP is configured.

## 6. Rollback
Before starting keep, untouched: a full database dump, the old code folder and `moodledata`. To roll back, restore the dump, point the web root back at the old code and remove the maintenance flag.

## 7. Status (honest)
Tested only on a local Windows copy: Moodle 4.5.17+ on PHP 8.3.30 and MySQL 8.4.3, 41 of 41 journey checks, bridge proven with a throwaway password on a non-student account. **Not tested:** Linux, the mobile app token login (`login/token.php`), a real original user's password, Moodle 5.3. Re-test the bridge on 5.3 before using it there.
