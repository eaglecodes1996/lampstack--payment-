# Market Research Platform (Sparrow Research Limited)

A PHP + MySQL market research platform with a responsive Tailwind UI, respondent portal, and admin panel for managing respondents and campaigns.

## Project goal (brand + UX references)

- **Company/brand content**: Use Sparrow Research Limited messaging, location, and rules from `https://sparrowresearchlimited.co.uk/`.
  - Nottingham & Derby focus.
  - Key rule: respondents must not be registered with another market research company in Nottingham/surrounding area (multi-registered respondents removed).
  - Cookie/GDPR messaging and contact details aligned to the Sparrow site.
- **UX / product logic inspiration**: Keep a frictionless “register → login/profile → get invited → participate” flow similar to `https://www.Sparrow Research Limitied-opinions.com/` (without copying design).

## Technology stack

- **Backend**: PHP 8+
- **Database**: MySQL 8 (PDO)
- **Frontend**: Tailwind CSS (CDN), responsive HTML/CSS
- **JavaScript**: minimal vanilla JS (menus, simple form UX)
- **Hosting**: standard LAMP stack

## Current project structure (actual)

```text
/
├── index.php                     # Public landing (also supports ?view=projects|benefits|about|research|faq)
├── signup.php                    # Respondent registration (minimal signup)
├── login.php                     # Respondent login
├── logout.php                    # Respondent logout
├── profile.php                   # Respondent portal (edit profile + see assigned campaigns)
├── campaign.php                  # Token-based campaign page for invited respondents
├── includes/
│   ├── respondent_auth.php        # Respondent session + login helpers
│   └── email.php                  # Email sender wrapper (mail() default)
├── admin/
│   ├── login.php                  # Admin login
│   ├── logout.php                 # Admin logout
│   ├── index.php                  # Admin dashboard
│   ├── respondents.php            # Respondent list + filtering + pagination
│   ├── respondent_edit.php        # Edit a respondent
│   ├── campaigns.php              # Campaign list
│   ├── campaign_create.php        # Create campaign + recipient selection (2-step)
│   ├── campaign_edit.php          # Edit campaign (drafts)
│   ├── campaign_view.php          # View campaign details + recipients + notes parsing
│   ├── campaign_questions.php     # Add/manage 1–5 questions per campaign
│   ├── campaign_email.php         # Email template + batch sending
│   ├── campaign_responses.php     # Responses + shortlist + CSV export
│   ├── change_password.php        # Admin password change page
│   ├── create_admin.php           # Create/reset default admin helper
│   └── includes/
│       ├── auth.php               # Admin auth helpers
│       ├── header.php             # Admin layout wrapper
│       └── footer.php
└── database/
    ├── schema.sql                 # Full schema for fresh installs
    ├── config.example.php         # DB config template
    ├── config.php                 # DB config (local/env-specific)
    ├── db_connection.php          # PDO singleton
    ├── setup.php                  # Creates DB + runs schema.sql (fresh installs)
    ├── migrate_latest.php         # Safe “bring existing DB up to date”
    ├── reset_admin.sql            # Reset admin user (SQL)
    └── change_admin_password.php  # Change admin password helper
```

## Current implementation state (high level)

### Public + respondent pages

- **`index.php`**
  - Landing content aligned to Sparrow Research Limited messaging.
  - Top navigation now loads dedicated views via `index.php?view=...` (projects/benefits/about/research/faq).
  - “Current Projects” cards are currently **static sample content**.
  - “Apply Now” behaviour:
    - Logged out → `signup.php`
    - Logged in → `profile.php#my-research`
- **`signup.php` (minimal signup)**
  - Fields: **full name, email, password, confirm password**
  - Bot protection: honeypot + time-to-submit check
  - Creates respondent row with `password_hash`, auto-logs in, redirects to `profile.php?success=welcome`
- **`login.php`**
  - Respondent login using `password_verify()`
  - One-time prefill after registration supported (`?prefill=1` via session values)
- **`profile.php`**
  - Protected by respondent session auth
  - Profile edit form (progressive profiling)
  - “My Research Studies” shows invited campaigns from `campaign_recipients`
- **`campaign.php`**
  - Token-based campaign participation page
  - Supports opt-in/decline + answers + optional respondent detail update

### Admin panel

- Admin auth (`admin/login.php`, `admin/includes/auth.php`)
- Admin dashboard stats (`admin/index.php`)
- Respondent list + filters + pagination (`admin/respondents.php`)
- Respondent edit (`admin/respondent_edit.php`)
- Campaign lifecycle:
  - create (`admin/campaign_create.php`)
  - edit draft (`admin/campaign_edit.php`)
  - view (`admin/campaign_view.php`)
  - questions (`admin/campaign_questions.php`)
  - email templates + sending (`admin/campaign_email.php`)
  - responses + shortlist + export CSV (`admin/campaign_responses.php`)

### Database

- **Fresh install**: `database/setup.php` reads `database/schema.sql` and creates DB/tables.
- **Existing DB upgrade**: `database/migrate_latest.php` adds missing columns and makes profile fields nullable (supports minimal signup).

## Local/dev setup (quick start)

### 1) Configure DB

- Copy `database/config.example.php` → `database/config.php`
- Update host/db/user/password.

### 2) Create schema

For a fresh database:

```bash
php database/setup.php
```

For an existing database (safe to run multiple times):

```bash
php database/migrate_latest.php
```

### 3) Run locally (optional)

```bash
php -S localhost:8000
```

Open `http://localhost:8000/index.php`.

### 4) Admin login

- `admin/login.php`
- Default credentials created by `schema.sql`:
  - username: `admin`
  - password: `admin123`

## Step-by-step plan to complete the project

Use this as the “do this next” checklist to take the platform from the current state to production-ready, while keeping Sparrow Research Limited content and an Sparrow Research Limitied-style low-friction journey.

### Step 1 — Baseline setup (dev/staging/prod)

- Create `database/config.php` from `database/config.example.php` (unique per environment).
- Run **one**:
  - Fresh DB: `php database/setup.php`
  - Existing DB: `php database/migrate_latest.php`
- Log in:
  - Respondent: create a test account via `signup.php`
  - Admin: `admin/login.php` (then change password via `admin/change_password.php`)

### Step 2 — Brand/content consistency (Sparrow Research Limited)

- Ensure company name, contact details, location wording, and the key rule are consistent on:
  - Contact email (site): `info@sparrowresearchlimited.co.uk`
  - Default sender email (platform): `noreply@sparrowresearchlimited.co.uk`
  - Location wording: “Nottingham & Derby area”
  - Key rule: respondents must not be registered with another market research company in Nottingham/surrounding area (multi-registered respondents removed)
  - `index.php`, `signup.php`, `login.php`, `profile.php`, `campaign.php`
  - All `admin/*` pages that display outward-facing text
- Ensure email defaults match Sparrow (already set in `includes/email.php`: from_name “Sparrow Research Limited”, from_email `noreply@sparrowresearchlimited.co.uk`).

### Step 3 — Core respondent journey (Sparrow Research Limitied-style logic) ✅

- **Register (`signup.php`)**: minimal + robust.
  - CSRF-protected POST (`csrfToken('signup')` / `verifyCsrfToken()`).
  - Basic rate limiting by **IP + email** (`rateLimitAllow()`).
- **Login (`login.php`)**
  - CSRF + rate limiting by **IP + email**.
  - “Remember me” implemented properly (DB-backed tokens in `respondent_remember_tokens`).
  - “Forgot password” implemented (`forgot_password.php` → email link → `reset_password.php`, tokens stored hashed in `respondent_password_resets`).
- **Profile (`profile.php`)**
  - Progressive profiling made clearer with **required fields** and **inline field errors**.
  - Account actions added: **unsubscribe / re-subscribe** and **delete account** (password-confirmed, GDPR-friendly).
- **My research**: `profile.php#my-research` is the home for invitations and history.

### Step 4 — Make “Current Projects” real (dynamic)

Right now, `index.php` shows static example project cards. Convert this to real data:

- Database design (choose one):
  - **Option A (recommended)**: extend `campaigns` with public listing fields:
    - `public_title`, `public_type`, `public_location`, `start_date`, `end_date`, `duration_text`, `payment_text`, `is_public`
  - **Option B**: create a new `projects` table and map projects → campaigns
- Add migration steps to `database/migrate_latest.php` for whichever option you choose.
- Update `admin/campaign_create.php` / `admin/campaign_edit.php` to manage those public fields.
- Update `index.php?view=projects` to list public/active projects from the DB (instead of hard-coded HTML).

### Step 5 — “Apply” flow (logged-in users)

Currently, “Apply Now” sends logged-in users to `profile.php#my-research` (no application is recorded). Implement a real “expression of interest”:

- Add either:
  - `campaign_interest` table (recommended), or
  - a self-nomination mode on `campaign_recipients`
- Implement:
  - Logged in “Apply” → create interest record + show confirmation UI
  - Admin review screen (new page) to approve/reject interest and convert approvals into `campaign_recipients`

### Step 6 — Email sending reliability

`admin/campaign_email.php` currently uses `mail()` and sends in batches.

- Add an SMTP or transactional provider:
  - Extend `includes/email.php` (e.g., PHPMailer SMTP).
- Add a queue-based send flow:
  - A DB “email_queue” table + cron-driven sender script (safer than sending in-request).
- Ensure templates support placeholders:
  - `{first_name}`, `{name}`, `{campaign_link}`
- Add a proper unsubscribe link in campaign emails and handle it server-side.

### Step 7 — Campaign participation robustness

- In `campaign.php`:
  - Enforce required question validation server-side.
  - Improve “already responded” state handling and idempotency.
  - Make “update my details” updates safe and validated.
- In admin:
  - Ensure `admin/campaign_responses.php` exports data in a reviewer-friendly shape
  - Consider exporting each question as its own CSV column (not concatenated)

### Step 8 — Admin polish (operational readiness)

- Respondent management:
  - Improve filters in `admin/respondents.php` (children ages, disability JSON, etc.)
  - Add bulk actions (unsubscribe/tag/export).
- Campaign management:
  - Formalize status transitions: draft → active → sent → closed
  - Ensure editing rules are enforced (e.g., only drafts editable).

### Step 9 — Security + GDPR completion

- Add CSRF tokens to all POST forms (public + respondent + admin).
- Add rate limiting to sensitive endpoints (login/signup/admin login).
- Session hardening:
  - regenerate session ID on login
  - secure cookie flags where possible
- Add Privacy/Cookies pages and link them in the footer.
- Add data retention policy + deletion workflow (admin + user-request).

### Step 10 — Deployment checklist (LAMP)

- Use HTTPS and correct vhost/docroot.
- Ensure `database/config.php` is not publicly accessible and is excluded from deployment artifacts where needed.
- Set correct permissions for the web user.
- Configure cron jobs (email queue sender, cleanup tasks).
- Configure backups (DB backups + log rotation).
- Smoke test:
  - Register → profile
  - Admin login → create campaign → add recipients → send email
  - Token link → respond → shortlist → export

## Implementation plan (roadmap)

This roadmap is organized by **page/system**, so it’s easy to implement and test incrementally. The intent is to keep Sparrow’s information/branding, while using an Sparrow Research Limitied-style low-friction user journey.

### Public pages

#### `index.php` (Landing + navigation views)

- **Goal**: Mirror the “Current projects → register/login → participate” journey.
- **Now**:
  - Page sections exist and render as separate views (`?view=`).
  - Current projects are static cards.
- **Plan**:
  - **Dynamic projects**: drive “Current Projects” from the database rather than hard-coded HTML.
    - Option A (recommended): extend `campaigns` with public-facing fields (type/location/date/duration/payment) and show campaigns with `status='active'`.
    - Option B: create a new `projects` table and map projects to campaigns.
  - **Project details page** (optional): `project.php?id=...` for richer descriptions (still minimal JS).
  - **Apply flow (Sparrow Research Limitied-style)**:
    - Logged out → prompt to register/login.
    - Logged in → record “expression of interest” (see DB plan below) and show confirmation in profile.

#### `signup.php` (Register)

- **Goal**: Minimal signup, then progressive profiling (already implemented).
- **Plan**:
  - Add CSRF token for POST.
  - Add rate limiting (per IP/email) for signup attempts.
  - Add a proper “Already registered?” flow that links to login and optionally pre-fills email.

#### `login.php` / `logout.php` (Respondent auth)

- **Goal**: Simple login that takes respondents directly to their profile.
- **Plan**:
  - Implement “Forgot password” (token email → set new password).
  - Implement real “Remember me” (secure long-lived token cookie) or remove checkbox.
  - Add rate limiting for login attempts.

#### `profile.php` (Respondent portal)

- **Goal**: “My profile” + “My research studies” (Sparrow Research Limitied-like dashboard).
- **Now**:
  - Profile edit + campaign invitations list.
- **Plan**:
  - Split into tabs/sections:
    - Profile details
    - My research (invitations + history)
    - Preferences/notifications
  - Improve validation UX (required fields, inline errors).
  - Add optional “Delete account / unsubscribe” flow (GDPR).

#### `campaign.php` (Token-based study response)

- **Goal**: Allow invited respondents to opt in/out and answer screening questions.
- **Now**: implemented, saves opt-in/decline + responses.
- **Plan**:
  - Add server-side validation for required questions.
  - Prevent duplicate response submission issues (idempotent updates).
  - Add clearer “already responded” UI and next steps.

### Respondent authentication system (`includes/respondent_auth.php`)

- **Now**: session-based login, `respondentLogin()`, `getCurrentRespondent()`, `requireRespondentLogin()`.
- **Plan**:
  - Regenerate session ID on login.
  - Add CSRF utilities for all authenticated forms.
  - Add password reset helpers (tokens table + expiry).
  - Add audit fields (last_login_at, last_login_ip) if desired.

### Admin panel (`/admin`)

#### Admin auth + layout

- **Now**: Admin login, shared header/footer layout, logout.
- **Plan**:
  - Add role support (admin vs staff) if needed.
  - Add CSRF tokens for admin POST actions.
  - Add “lock account after N failures” (optional).

#### Respondents (`admin/respondents.php`, `admin/respondent_edit.php`)

- **Now**: filters + pagination + edit.
- **Plan**:
  - Implement accurate children-age filtering using JSON in MySQL (or a normalized child table).
  - Add bulk actions (unsubscribe, tag, export).
  - Add respondent “activity” view (campaign history).

#### Campaigns (`admin/campaign_*`)

- **Now**: create/edit/view, question management, email templates, send batch emails, responses/shortlist/export.
- **Plan**:
  - Define a clear campaign state machine:
    - draft → active → sent → closed
  - Add “public listing” fields (for landing “Current Projects”).
  - Improve email sending:
    - queue-based sending (cron) for reliability
    - bounce handling (if provider supports)
  - Improve exports:
    - include selected profile fields
    - include question columns as separate CSV columns (instead of concatenated)

### Database schema & scripts (`/database`)

#### Schema (`database/schema.sql`)

- **Now**: respondents, admin_users, campaigns, campaign_questions, campaign_recipients, campaign_responses + views.
- **Plan (for public “Apply” feature)**:
  - Add one of:
    - **`campaign_interest` table** (respondent expresses interest from landing)
      - `campaign_id`, `respondent_id`, `created_at`, `status` (new/reviewed/approved/rejected)
    - or extend `campaign_recipients` to allow self-nomination with a separate flag.
  - If “Current Projects” must be fully dynamic, extend `campaigns` with:
    - `public_title`, `public_type`, `public_location`, `start_date`, `end_date`, `duration_text`, `payment_text`, `is_public` (BOOLEAN)

#### Setup (`database/setup.php`)

- **Now**: creates DB + runs schema (fresh install).
- **Plan**:
  - Make setup fully non-interactive for servers (no stdin prompt).
  - Print next-step URLs after install (admin login, etc).

#### Migration (`database/migrate_latest.php`)

- **Now**: adds missing columns and makes profile fields nullable to support minimal signup.
- **Plan**:
  - Extend to cover new “Apply/Projects” fields once added.
  - Add version tracking table (optional) for more complex migrations.

### Email sending (`includes/email.php`)

- **Now**: uses PHP `mail()` with Sparrow defaults (`noreply@sparrowresearchlimited.co.uk`).
- **Plan**:
  - Add SMTP provider integration (PHPMailer) or a transactional provider (Postmark/Mailgun/SES).
  - Add templating helpers and safe variable replacement.

### Security + GDPR checklist (recommended)

- CSRF tokens on all POST forms (public + respondent + admin)
- Rate limiting (login/signup/email sending)
- Session hardening (regenerate ID on login, secure cookie flags)
- Clear privacy policy / cookies policy pages
- Unsubscribe link handling for campaign emails

## License

Proprietary - All Rights Reserved
