# TalaanScan Lab Exam 2 — Secured Version

Fixes applied to the vulnerable starter project (`IT16_LabExam2`).

## Setup

1. Create the database from `database/infosec_lab_secure.sql` (this replaces
   the original `infosec_lab.sql` — it adds the `courses` and `audit_log`
   tables, foreign keys, unique constraints, and a hashed admin password).
2. Default login: `admin` / `admin123` (change it — see below).
3. To set your own password:
   `php generate_hash.php "yourNewPassword"` → copy the output into
   `users.password_hash` for that row.
4. Optionally set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` environment
   variables; otherwise `includes/db.php` falls back to local XAMPP
   defaults (`root` / no password).

## What changed and why

| # | Vulnerability (before) | Fix (after) | File(s) |
|---|---|---|---|
| 1 | SQL injection via string-concatenated queries | PDO **prepared statements** everywhere, real (non-emulated) placeholders | `login.php`, `add_student.php`, `delete_student.php`, `includes/db.php` |
| 2 | Plaintext password storage & comparison | `password_hash()` at rest, `password_verify()` on login | `login.php`, `database/infosec_lab_secure.sql` |
| 3 | No input validation | Server-side required-field, format (regex), type, and email (`filter_var`) validation | `add_student.php`, `login.php` |
| 4 | No output escaping (stored/reflected XSS) | `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` on every echoed value | `dashboard.php`, `login.php`, `add_student.php` |
| 5 | Broken/weak session management | `httponly`, `samesite=Lax` cookies, 30-min idle timeout, `session_regenerate_id()` after login | `includes/auth.php`, `login.php` |
| 6 | Missing access control on `dashboard.php` (didn't actually stop execution) | `require_login()` calls `exit()` after the redirect | `includes/auth.php`, `dashboard.php`, `add_student.php`, `delete_student.php` |
| 7 | IDOR / CSRF on delete via bare `GET` link with raw id | Delete now requires `POST` + CSRF token + `ctype_digit` validation of `id` | `delete_student.php`, `dashboard.php` |
| 8 | Missing CSRF protection on all forms | Per-session CSRF token generated + verified with `hash_equals()` | `includes/auth.php`, all forms |
| 9 | Poor error handling (raw `mysqli_connect_error()` shown to users) | DB errors are logged server-side (`error_log`), generic message shown to the user | `includes/db.php`, `add_student.php` |
| 10 | Hardcoded credentials in source (`root`/empty password baked into `db.php`) | Read from environment variables, with local-dev fallback documented in one place | `includes/db.php` |
| 11 | No brute-force protection on login | 5 failed attempts → 60-second lockout | `login.php` |
| 12 | Data redundancy: `course` + `course_description` repeated on every student row (not normalized) | New `courses` table; `students.course_id` is a **foreign key** | `database/infosec_lab_secure.sql`, `add_student.php`, `dashboard.php` |
| 13 | No unique constraints (duplicate usernames/students/emails possible) | `UNIQUE` keys on `username`, `student_id`, `email` | `database/infosec_lab_secure.sql` |
| 14 | No audit logging | `audit_log` table (extend with inserts on login/add/delete as needed) | `database/infosec_lab_secure.sql` |

## Backup and Recovery Plan

- **Frequency:** Full `mysqldump` daily at a low-traffic hour, plus binary
  logging enabled for point-in-time recovery between daily backups.
- **Storage location:** Backups copied off the application server —
  e.g., a separate storage volume or cloud bucket — never left only on
  the same disk as the live database.
- **Retention policy:** Keep daily backups for 30 days, plus one
  monthly backup retained for 12 months.
- **Recovery procedure:**
  1. Provision/point to a clean MySQL instance.
  2. Restore the latest full dump: `mysql infosec_lab < latest_backup.sql`.
  3. Replay binary logs from the backup timestamp to the point of
     failure, if point-in-time recovery is needed.
  4. Verify row counts and spot-check records against known-good data
     before repointing the application.
- **Recovery testing:** Perform a test restore to a staging database on
  a regular schedule (e.g., monthly) to confirm backups are valid and
  the documented steps actually work — an untested backup is not a
  reliable backup.

## Notes for the write-up

- Original files are unchanged in `IT16_LabExam2/` for your before/after
  screenshots — this secured version lives in its own folder so you can
  diff them directly.
- `includes/` holds shared logic (`db.php`, `auth.php`) so each page no
  longer repeats security-relevant code.
