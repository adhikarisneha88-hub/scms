# Student Complaint Management System — Rewrite

Plain PHP 8 + MySQLi + XAMPP. No frameworks. This is a from-scratch
rewrite: no Register page, membership requests double as account
creation, CSRF protection on every state-changing form, and
Support/Unsupport reactions on public comments.

## Setup (XAMPP)

1. Copy the whole `scms_v2` folder into your XAMPP `htdocs`, and
   **rename it to `scms`** (the app's internal links all start with
   `/scms/...`), e.g. `C:\xampp\htdocs\scms`.
2. Start Apache and MySQL from the XAMPP control panel.
3. Open phpMyAdmin, go to the **SQL** tab (or Import), and run
   `database.sql`. **This drops and recreates the `scms` database** —
   back up first if you have data from a previous version you want
   to keep.
4. If your MySQL root user has a password, edit `config/db.php`.
5. Visit `http://localhost/scms/` — it redirects to the login page.

## Logging in

- **Admin**: username `admin`, temporary password `ChangeMe#2026`.
  Change it immediately from Admin → Profile — this password is in
  a file you now own, so nobody else should know it once you change it.
- **Students**: there is no Register page. A new student goes to
  `http://localhost/scms/membership_request.php` directly (there is
  intentionally no link to it from the Login page, per your spec),
  fills in the two-section form, and their account is created with
  status **Pending**. They can log in right away and will see a
  "Pending" status screen until an admin accepts them from
  Admin → Membership Requests.

## Database (6 tables, in `database.sql`)

- `users` — every account, student or admin.
- `membership_requests` — one row per user; its `status`
  (Pending/Accepted/Rejected) gates student portal access.
- `complaints` — the complaint itself only (no public/private flag
  here — see below).
- `feedback` — one admin reply per complaint, kept in its own table.
- `public_comments` — a complaint is "public" purely by having a row
  here. Admin unpublish = delete the row, which cascades and removes
  any reactions on it too. No duplicate public/private flag anywhere.
- `reactions` — one current Support/Unsupport per student per public
  comment, enforced by a unique key on (public_comment_id,
  student_id). Voting the same reaction again removes it; voting the
  opposite replaces it.

## File layout

```
/config/db.php                  connection settings
/includes/auth.php               sessions, login guards, membership-status gate
/includes/csrf.php                CSRF token helpers
/includes/functions.php           small shared helpers
/includes/student_header.php, admin_header.php, footer.php
/assets/css/style.css, /assets/js/script.js

index.php                        redirects by role/membership status
login.php                        ONLY username/email, password, remember me, login
logout.php
membership_request.php           public, 2-section form, creates the account (Pending)
membership_status.php            shown to Pending/Rejected students after login

/student/dashboard.php           stats + public comments preview
/student/complaints.php          past complaints + New Complaint modal
/student/comments.php            full public feed + Support/Unsupport
/student/membership.php          this student's own membership status
/student/profile.php

/admin/dashboard.php             live counts + public comments overview
/admin/complaints.php            search/filter/status/feedback/publish
/admin/requests.php              accept/reject membership requests
/admin/comments.php               unpublish, view reaction counts, feedback
/admin/profile.php
```

## Security notes

- Passwords: `password_hash()` / `password_verify()`, minimum 8
  characters with a letter and a number.
- Every query is a MySQLi prepared statement.
- **CSRF**: every POST form carries a per-session token, verified
  with `hash_equals()` before any write. The token rotates after
  login (privilege change).
- **Access control**: `scms_require_admin()` blocks non-admins from
  every `/admin/*` page; `scms_require_active_student($conn)` blocks
  anyone who isn't a logged-in student with an **Accepted**
  membership status from every `/student/*` page — Pending/Rejected
  students are redirected to `membership_status.php` instead.
- Remember-me cookies are `httponly` and store a random 256-bit
  token server-side, not a password.
- Complaint IDs are just the formatted primary key (`CMP-000042`) —
  no extra column, per the "don't add unnecessary fields" rule.

## What changed vs. the previous version

- No Register page/button anywhere — Request Membership is the only
  way to create an account.
- Login page has exactly four elements: identity, password, remember
  me, login button. No other links on it.
- Membership request is a validated two-section form (Account
  Details, then Login Credentials) with client-side per-section
  checks and full server-side re-validation.
- Rejected students see "Sorry, your membership request is
  rejected." on `membership_status.php`.
- Added CSRF tokens to every state-changing form.
- Added Support/Unsupport reactions with accurate counts.
- Split `feedback` and `public_comments` into their own normalized
  tables instead of columns on `complaints`.
