# Plan: JudgeRay — PHP Talent Show Platform

## Context
Build a from-scratch PHP 8.x + MySQL talent show competition site called **JudgeRay**.
No framework. Bootstrap 5 via CDN. Plain session-based auth. No git.

---

## Database Schema (`schema.sql`)

```sql
users           (id, name, email, password_hash, created_at)
user_roles      (user_id, role ENUM[admin, contest_manager, judge, contestant])
                -- one user can hold multiple roles
contests        (id, name, description, status ENUM[planned,active,finished],
                 start_datetime DATETIME, end_datetime DATETIME, created_at)
acts            (id, contest_id, contestant_id /* → users.id */, stage_name,
                 description, status ENUM[pending,approved,confirmed,rejected],
                 social_links JSON, confirmation_token, confirmed_at, created_at)
contest_judges  (id, contest_id, user_id)
                -- no is_hidden here; hidden judge is per-act
act_hidden_judge (act_id PK, contest_judge_id)
                -- assigned randomly when admin sets the act as active
scores          (id, act_id, contest_judge_id, score TINYINT 0-10, submitted_at)
public_votes    (id, act_id, voter_fingerprint VARCHAR, vote TINYINT 1-3, created_at)
                -- voter_fingerprint = hash of IP+UA+Accept-Language+Accept-Encoding+cookie UUID
active_act      (contest_id PK, act_id, set_at)
                -- single row per contest tracking who's currently performing
```

---

## File Structure

```
/JudgeRay
  /config
    config.php          -- DB creds, app base URL, mail settings
  /includes
    db.php              -- PDO singleton
    auth.php            -- session start, role guards (require_role(), has_role())
    mail.php            -- send_mail() wrapper around PHP mail()
    functions.php       -- flash messages, redirect(), slugify(), etc.
  /public
    index.php           -- homepage: past / active / future contests
    contest.php?id=X    -- contest detail: acts, judges (hidden masked), scores
    register.php        -- contestant self-registration form
    confirm.php?token=X -- email confirmation landing page
    login.php
    logout.php
    vote.php            -- AJAX endpoint: public thumbs vote (1-3)
  /judge
    index.php           -- judge dashboard: lists active contest acts to score
    score.php           -- POST endpoint: submit score for active act
  /admin
    index.php           -- dashboard overview
    users.php           -- list/create/edit users + assign roles
    contests.php        -- list/create/edit contests
    contest_detail.php?id=X  -- approve acts, assign judges, set active act
    contest_activate.php     -- transition contest → active
    notify.php               -- send confirmation email to approved acts
    finalize.php             -- transition contest → finished (reveals hidden judge)
  schema.sql
  plan.md
  log.md
```

---

## Role System

`auth.php` exposes:
- `require_login()` — redirect to login if no session
- `require_role(string|array $roles)` — 403 if user lacks ALL listed roles
- `has_role(string $role): bool`

A user row has N rows in `user_roles`. Roles: `admin`, `contest_manager`, `judge`, `contestant`.

---

## Key Mechanics

### Registration → Confirmation Flow
1. Contestant fills `/public/register.php` → row inserted in `acts` with `status=pending`, random `confirmation_token`.
2. Admin goes to `/admin/contest_detail.php` → approves act → `status=approved`.
3. Admin clicks "Notify" → `notify.php` calls `send_mail()` with a link to `/public/confirm.php?token=...`.
4. Contestant clicks link → `confirmed_at` set, `status=confirmed`.

### Hidden Judge Mechanic
- **Per-act, not per-contest.** Each time admin sets a new active act, a judge is picked at random from `contest_judges` and (re-)inserted into `act_hidden_judge`.
- During the contest:
  - `/public/contest.php` shows all judges but masks the hidden one for that act as "Mystery Judge".
  - Judges score normally regardless — they don't know who is hidden for which act.
- Scoring: each judge submits a 0-10 score per act → `scores`.
- Live display: average of **visible judges only** (excluding the act's hidden judge) shown while contest is active.
- `finalize.php`: sets `status=finished` → hidden judge name + score revealed per act as "Mystery Judge Reveal".
- The hidden judge score is the **tiebreaker/bonus** — displayed separately after reveal.

### Active Act
- Admin sets which act is currently performing via `/admin/contest_detail.php` → AJAX POST → upserts `active_act` **and** randomly assigns (or re-assigns) a hidden judge into `act_hidden_judge` for that act.
- `/judge/index.php` shows the active act prominently so judges know what to score.

### Public Vote
- `vote.php` (POST, JSON response) takes `act_id` + `vote` (1-3).
- Fingerprint = `hash('sha256', implode('|', [IP, User-Agent, Accept-Language, Accept-Encoding]))` + cookie-based UUID token (`judgeray_vid`) set on first visit. Final fingerprint = hash of all signals combined.
- One vote per fingerprint per act — INSERT IGNORE or check before insert.

---

## Pages Detail

### `/public/index.php`
- Three sections: Upcoming | Active | Past
- Each contest card: name, dates, status badge, link to detail.

### `/public/contest.php?id=X`
- Act list with stage name, social icons (JSON links), thumbs vote widget (1-3).
- Scores column: shows live average of visible judges if active/finished; hidden judge shown as "?" until finished.
- Judges list: names except hidden one shown as "Mystery Judge" until finished.

### `/admin/contest_detail.php?id=X`
- Tabs: Acts (pending/approved/confirmed) | Judges | Active Act
- Acts tab: approve / reject buttons, notify button (sends email), show confirmation status.
- Judges tab: add judges to contest. Admin can see which judge is hidden per act (pulled from `act_hidden_judge`).
- Active Act tab: dropdown/button to set current performer.

---

## Config (`config.php`)
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'judgeray');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', 'http://localhost/JudgeRay/public');
define('MAIL_FROM', 'noreply@judgeray.local');
```

---

## Build Order
1. `schema.sql` + `config.php` + `includes/` (db, auth, functions, mail)
2. Login/logout pages
3. Public: homepage, contest detail, vote endpoint
4. Public: register + confirm flow
5. Judge: dashboard + score endpoint
6. Admin: users, contests CRUD
7. Admin: contest detail (approve acts, assign judges, set active act)
8. Admin: activate + finalize contest
9. `log.md` entry

---

## Verification
- Create a contest, add judges, register an act.
- Approve + notify act → check confirmation email/link works.
- Activate contest → verify one judge becomes hidden on public page (per act).
- Submit scores as judge → verify live average updates (hidden judge excluded).
- Submit public vote → verify duplicate blocked.
- Finalize → verify hidden judge revealed per act.
- Check all role gates (judge can't access admin, etc.).
