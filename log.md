# Project Log

## Session 1 — 2026-06-01

**Project:** JudgeRay — PHP talent show competition platform

Built from scratch: PHP 8.x, MySQL, Bootstrap 5 via CDN, plain session-based auth, no framework, no git.

### Completed
- Full architecture planned and approved (schema, file structure, mechanics)
- `SQL/schema.sql` — full DB schema
- `config/config.php` — DB + mail config
- `includes/` — db, auth, functions, mail, layout, admin_layout
- Public pages: homepage, contest detail, register, confirm, login, logout, vote (AJAX)
- Judge pages: dashboard + score submission
- Admin pages: dashboard, users, contests, contest_detail, contest_activate, finalize

### Key design decisions
- Hidden judge is **per-act**, randomised each time an act goes live
- Public vote uses composite fingerprint (IP + UA + Accept-Language + Accept-Encoding + cookie UUID)
- Roles are additive — one user can hold multiple roles simultaneously

---

## Session 2 — 2026-06-01

### Changes
- Added Spotify to social links
- Fixed relative URL bug on contest cards (now use `BASE_URL`)
- Thumbs voting hidden on finished contests
- Judge panel ↔ contest page cross-links for assigned judges
- Score display unified into aligned table with cold→hot HSL gradient per score
- Leaderboard podium on finished contest pages (top 3, visible avg + mystery score)
- Act types introduced: `act_type` column on `acts`, type badge on all act listings
- Act types made DB-driven (`act_types` table) with admin CRUD page (`admin/act_types.php`)
- `admin/` and `judge/` moved inside `public/` to support doc-root-at-public hosting
- All `str_replace('/public',...)` URL constructions replaced with `BASE_URL . '/admin'` etc.
- `index.php` at project root redirects to public site
- `.htaccess` added for error logging
- PHPMailer integrated (manual install, no Composer) replacing PHP `mail()`
- SMTP config added to `config/config.php`; `From` address uses `SMTP_USER`
- Session started unconditionally at top of `auth.php` to prevent headers-already-sent errors
- Admin dashboard stat cards now link to specific filtered pages
- New `admin/acts.php` — cross-contest acts list with status filter
- `admin/contests.php` — status filter tabs added
- Dashboard "Review" link fixed (was passing act ID instead of contest ID)
- SQL files reorganised into `SQL/` folder
- Added `SQL/reset.sql` (drop + recreate all tables)
- `SQL/cleanup.sql` updated to use `DELETE FROM` (avoids FK truncate errors on some hosts)
- Seed data updated with act types; `SQL/seed.sql` uses subquery lookups (no hardcoded IDs)
- README and deploy.md updated to reflect current structure
