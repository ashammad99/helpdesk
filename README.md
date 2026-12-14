# IT Helpdesk

[![tests](https://github.com/ashammad99/helpdesk/actions/workflows/tests.yml/badge.svg)](https://github.com/ashammad99/helpdesk/actions/workflows/tests.yml)

A bilingual (Arabic / English) IT support ticketing system built with Laravel 13 and Livewire 4.
Employees report problems, the support team works them through a queue with SLA deadlines,
and administrators manage people, categories and service levels — with every change audited.

![Staff dashboard (Arabic, right-to-left)](docs/screenshots/dashboard-ar.jpg)

## Why this project

Small and mid-sized organisations often run IT support through email, WhatsApp and phone calls.
Requests get lost, nobody knows who is handling what, urgent problems wait behind trivial ones,
and there is no record of how long anything took. In Arabic-speaking workplaces the off-the-shelf
tools are also English-first, with right-to-left support as an afterthought.

This project is a focused answer to that: one place to raise and track requests, a clear owner
for every ticket, deadlines that follow the priority, and an audit trail — with Arabic as the
default language and a proper right-to-left interface.

## Features

**Employees (requesters)**
- Raise a ticket with a category and up to five attachments; priority comes from the category.
- Follow their own tickets only, with a status tracker and the public conversation.
- Reply (a reply to a ticket waiting on them sends it back to the team) and reopen a resolved ticket.
- Emails on status changes and staff replies, in their own language.

**Support agents**
- A queue of all tickets with quick filters (mine, unassigned, overdue), filters by status,
  priority, assignee and category, search, and SLA-first sorting. Filters live in the URL.
- Take unassigned tickets; change status (only along allowed transitions), priority and assignee.
- Public replies and **internal notes** that requesters never see.
- A timeline of every status, priority and assignment change, and who made it.
- Agents can see every ticket but only act on unassigned tickets or their own.

**Administrators**
- Everything agents can do, plus reassigning any ticket.
- Manage users: create accounts (the user chooses their own password through an emailed link),
  change roles, deactivate and reactivate. Users are never deleted, so history stays intact;
  a deactivated person's open tickets return to the queue.
- Manage categories and departments (Arabic and English names) and the SLA policy for each priority.

**Everyone**
- A dashboard: open tickets by status, overdue tickets, average resolution time and SLA
  compliance over the last 30 days (scoped to what the viewer may see).
- Arabic (right-to-left, default) and English (left-to-right), per user.

| | |
|---|---|
| ![Ticket queue](docs/screenshots/queue-ar.jpg) | ![Staff panel on a ticket](docs/screenshots/ticket-staff-panel-ar.jpg) |
| **Queue** with presets, filters and SLA status | **Staff panel**: status, priority, assignment |
| ![Conversation, internal note and timeline](docs/screenshots/ticket-timeline-ar.jpg) | ![A requester's ticket in English](docs/screenshots/requester-ticket-en.jpg) |
| Internal note (yellow) and audit **timeline** | A requester's view in **English** |
| ![User management](docs/screenshots/admin-users-ar.jpg) | ![Login with demo mode](docs/screenshots/login-demo-ar.jpg) |
| **User management** for administrators | **Demo mode** quick sign-in |

## Engineering highlights

- **Authorization everywhere, not hidden buttons.** Every page, Livewire action and file
  download is checked by a policy (`TicketPolicy`, `UserPolicy`, admin-only policies). Opening
  another person's ticket by editing the URL returns 403; ticket lists go through one
  `Ticket::visibleTo()` scope that mirrors the policy. Tests call the actions directly to prove it.
- **One place for each rule.** Workflow lives in single-purpose actions (`app/Actions`), shared
  by the UI, the scheduler and any future API. Each action authorizes against a row-locked fresh
  copy of the ticket, so two agents cannot act on stale data.
- **A state machine for status.** Allowed transitions are defined once in `TicketStatus`;
  anything else throws. Resolved and closed timestamps are set and cleared by the same action.
- **Gap-free references under concurrency.** `HD-2026-00042` style references come from a
  row-locked sequence table inside the insert transaction — verified with 20 concurrent
  processes on MySQL producing 200 unique, consecutive references.
- **Safe attachments.** Allowed types are checked by extension *and* by the real content type
  (finfo), Office files by their internal structure. Files get random names on a private disk
  and are only served through an authorized controller with `nosniff` and a sandbox CSP.
  Attachments on internal notes are staff-only.
- **Audit trail.** Status, priority and assignment changes are written to the activity log with
  an explicit causer (or "System" for the scheduler) and shown as the ticket timeline.
- **Notifications that respect transactions.** Emails are queued only after the database commit,
  in the recipient's language; nobody is emailed about their own action or about internal notes.
- **No mass-assignment holes.** Only subject, description and category are fillable on a ticket;
  status, priority, people and timestamps are set by actions.
- **Portable queries.** No database-specific SQL; durations are computed in PHP. Development
  runs on MySQL, the tests on SQLite.
- **Fully translated.** Every string lives in `lang/ar` and `lang/en`; a test fails the build on
  any missing or mismatched key.
- **Realistic demo data.** The demo seeder replays 45 days of helpdesk work through the real
  actions with the clock moved, so the demo obeys every business rule.
- **Quality gates.** `composer test` runs Pint, Larastan (level 7) and around 400 Pest tests.
  GitHub Actions runs them on every push and pull request, together with `composer audit`, and then
  seeds the demo data and runs the console commands against a real MySQL server.

## Architecture

```
app/
├── Actions/Tickets      CreateTicket, AssignTicket, ChangeTicketStatus, ChangeTicketPriority,
│                        AddTicketComment, ReopenTicket, CloseStaleResolvedTickets, StoreAttachments
├── Actions/Users        CreateUser, UpdateUser, ChangeUserRole, DeactivateUser, ReactivateUser, …
├── Enums                TicketStatus (transitions), TicketPriority, TicketSource, Role, Locale
├── Policies             TicketPolicy, UserPolicy, AttachmentPolicy, admin-only policies
├── Services             TicketQueue, TicketTimeline, DashboardMetrics, TicketNotifier,
│                        TicketActivity, TicketReferenceGenerator, SlaCalculator
├── Notifications        queued, localized ticket emails (sent after commit)
└── Rules                AllowedAttachment (extension + real content type)
resources/views/pages    Livewire single-file pages (tickets, queue, dashboard, admin)
```

Livewire components stay thin: they validate input, authorize, and call an action.

### Data model

```mermaid
erDiagram
    DEPARTMENTS ||--o{ USERS : "has"
    USERS ||--o{ TICKETS : "requests"
    USERS ||--o{ TICKETS : "is assigned"
    CATEGORIES ||--o{ TICKETS : "classifies"
    TICKETS ||--o{ TICKET_COMMENTS : "has"
    USERS ||--o{ TICKET_COMMENTS : "writes"
    TICKETS ||--o{ ATTACHMENTS : "has"
    TICKET_COMMENTS ||--o{ ATTACHMENTS : "has"
    TICKETS ||--o{ ACTIVITY_LOG : "audited by"
    USERS ||--o{ ACTIVITY_LOG : "causes"
    USERS }o--o{ ROLES : "has"

    DEPARTMENTS {
        bigint id
        string name_ar
        string name_en
    }
    USERS {
        bigint id
        string name
        string email
        string locale
        bigint department_id
        boolean is_active
    }
    ROLES {
        bigint id
        string name "requester | agent | admin"
    }
    CATEGORIES {
        bigint id
        string name_ar
        string name_en
        string default_priority
        boolean is_active
    }
    SLA_POLICIES {
        bigint id
        string priority "unique"
        int response_minutes
        int resolution_minutes
    }
    TICKETS {
        bigint id
        string reference "HD-YYYY-NNNNN"
        string subject
        text description
        string status
        string priority
        string source
        bigint category_id
        bigint requester_id
        bigint assignee_id
        timestamp first_response_at
        timestamp sla_due_at
        timestamp resolved_at
        timestamp closed_at
        timestamp deleted_at
    }
    TICKET_SEQUENCES {
        smallint year "PK"
        int last_number
    }
    TICKET_COMMENTS {
        bigint id
        bigint ticket_id
        bigint user_id
        text body
        boolean is_internal
    }
    ATTACHMENTS {
        bigint id
        string attachable_type
        bigint attachable_id
        bigint uploaded_by
        string path "private, random name"
        string original_name
        string mime_type
        bigint size
    }
    ACTIVITY_LOG {
        bigint id
        string log_name
        string event
        bigint subject_id
        bigint causer_id
        json properties
    }
```

`sla_policies` is matched by the ticket's priority (no foreign key): the deadline is
`created_at + resolution_minutes`, recalculated when the priority changes.
`tickets.asset_id` and `incident_id` are reserved for the asset and incident modules on the roadmap.

### Ticket lifecycle

```mermaid
stateDiagram-v2
    [*] --> new
    new --> open : assigned / opened
    new --> in_progress
    new --> pending_user
    new --> resolved
    open --> in_progress
    open --> pending_user
    open --> resolved
    in_progress --> open
    in_progress --> pending_user
    in_progress --> resolved
    pending_user --> in_progress : requester replies
    pending_user --> resolved
    resolved --> open : reopened by requester
    resolved --> closed : auto-closed after 7 days
    closed --> [*]
```

## Tech stack

Laravel 13 · PHP 8.3 · Livewire 4 with Flux UI · Tailwind CSS 4 · Fortify (authentication, 2FA) ·
spatie/laravel-permission · spatie/laravel-activitylog · MySQL 8 · Pest 4 · Larastan · Pint

## Getting started

### Requirements

- PHP 8.3+ with the `fileinfo`, `zip`, `pdo_mysql` and `mbstring` extensions
  (`fileinfo` and `zip` verify attachment contents; Composer refuses to install without them)
- Composer, Node.js 20+ and npm
- MySQL 8 (or MariaDB / PostgreSQL)
- In `php.ini`, allow the attachment limits (5 files × 10 MB):
  ```ini
  upload_max_filesize = 10M
  post_max_size = 55M
  ```

### Install

```bash
git clone https://github.com/ashammad99/helpdesk.git
cd helpdesk
cp .env.example .env            # then set DB_* for your database
composer install
php artisan key:generate
npm install && npm run build
php artisan migrate --seed
```

`--seed` creates the roles, departments, categories and SLA policies. To explore the app with
data, set `DEMO_MODE=true` in `.env` before seeding (or run `php artisan db:seed --class=DemoSeeder`):

- 1 admin, 3 agents and 10 requesters, and 60 Arabic and English tickets with conversations,
  internal notes, reassignments, reopened and auto-closed tickets.
- The login page shows **quick sign-in** buttons for the demo employee, agent and administrator.
  Demo people get a random password unless you set `DEMO_PASSWORD`.

### Run

```bash
composer run dev                # web server, queue worker, logs and Vite together
```

Or separately: `php artisan serve`, `php artisan queue:work` (emails are queued) and
`php artisan schedule:work` (runs `tickets:auto-close` nightly at 02:00).

### Email

Out of the box, `MAIL_MAILER=log` writes emails to `storage/logs/laravel.log`. To see them in a
mailbox, run [Mailpit](https://mailpit.axllent.org/) and set:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Then open the Mailpit inbox at http://localhost:8025.

### Tests

```bash
composer test                   # Pint (style), Larastan (types) and the Pest suite
php artisan test --compact      # tests only
```

The tests run on in-memory SQLite and need no setup. The CI workflow
(`.github/workflows/tests.yml`) also checks the migrations, the demo seeder and the console commands
on MySQL 8.

## Deploying to production

- `APP_ENV=production` and **`APP_DEBUG=false`** — with debug on, error pages expose
  environment variables, credentials and source code.
- **`DEMO_MODE=false`** — demo mode adds password-less sign-in buttons and seeds fake people.
- A strong `APP_KEY` (generated once, never committed); `.env` is never committed.
- Serve over HTTPS and set `SESSION_SECURE_COOKIE=true`.
- Point the web server at `public/` only. Attachments live in `storage/app/private` and are
  served solely through the authorized download route — never link that folder publicly.
- Keep a queue worker running (for example under Supervisor) and add the scheduler to cron:
  `* * * * * cd /path/to/helpdesk && php artisan schedule:run >> /dev/null 2>&1`.
- Configure a real mail service (`MAIL_*`).
- Run `php artisan migrate --force` and `php artisan optimize` on deploy.
- There is no public registration. Create the first administrator from the server's command line;
  they receive an email link to choose their own password (no password is ever typed or shown):
  ```bash
  php artisan users:create-admin --name="IT Admin" --email=it-admin@example.com --locale=en
  ```
  Run it without options to be asked for the name and email. The same command restores access if
  every administrator is locked out. Manage everyone else from **Administration → Users**.

## Roadmap

- **Business-hours SLA**: measure deadlines in working hours (Sunday–Thursday) with public holidays,
  instead of the current 24/7 clock.
- **Pause the SLA while waiting for the requester** (`pending_user`).
- **First-response SLA tracking** on the dashboard and queue (the target is stored per priority).
- **Email-to-ticket**: create tickets and replies from an inbound mailbox.
- **Knowledge base** with articles suggested while a requester types their subject.
- **Asset management**: link tickets to laptops, printers and other equipment (`tickets.asset_id`).
- **Incident management**: group related tickets under one major incident (`tickets.incident_id`).
- **Satisfaction survey** after resolution, and reporting by agent and category.
- **REST API** for integrations, reusing the same actions and policies.

## License

MIT
