# IT Helpdesk — Project Conventions

Portfolio-quality IT helpdesk / ticketing system. Code quality, security, tests and documentation matter as much as features.

## Stack
- Laravel 13, PHP 8.3+, Livewire 4 starter kit (Flux UI, Fortify auth), Tailwind CSS 4.
- MySQL in development; tests run on in-memory SQLite. Keep every query DB-agnostic (must also work on PostgreSQL): no raw `TIMESTAMPDIFF`, `DATE_FORMAT`, `IFNULL` etc. Prefer Eloquent/query builder; compute date diffs in PHP when needed.
- `spatie/laravel-permission` for roles, `spatie/laravel-activitylog` for the audit trail.
- Pest 4 for tests. Larastan + Pint must pass (`composer test` runs lint, types and tests).

## Localization
- Arabic (`ar`) is the default locale and renders RTL; English (`en`) is LTR. `App\Enums\Locale` is the single source of truth for supported locales and text direction (`Locale::current()->direction()` feeds `<html dir>`).
- ALL user-facing strings are translated. No hardcoded text in Blade, Livewire, notifications, validation messages or enums.
  - Our own strings: short dotted keys in group files `lang/{ar,en}/<group>.php` (e.g. `__('tickets.create.title')`). Add every key to BOTH languages with the same `:placeholders`.
  - Starter-kit strings keep their English-sentence keys (`__('Log in')`) and are translated in `lang/ar.json`. Never name a group file after a single-word sentence key (e.g. `dashboard.php` vs `__('Dashboard')`): on case-insensitive file systems `__('Dashboard')` would load the whole group array.
  - Livewire `#[Title('...')]` values are translated in `partials/head.blade.php`, so they must also be translation keys.
  - `tests/Feature/Localization/TranslationCoverageTest.php` fails the build on any missing, stale or mismatched key — keep it green.
- The user's locale is stored on `users.locale` (cast to `Locale`) and applied by the `SetLocale` middleware (user preference → session → default). Guests switch via the `locale.update` route; use `<x-locale-switcher />` for the UI.
- Use logical Tailwind utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `text-start`) — never `ml-*`/`mr-*`/`left-*`/`right-*` — so layouts flip correctly in RTL.

## Roles & access
- Roles: `requester`, `agent`, `admin` (backed by the `App\Enums\Role` enum; spatie role names = enum values, created by `RoleSeeder`). Use `$user->hasRole(Role::Agent)`, `isAdmin()`, `isAgent()`, `isStaff()`, `primaryRole()`; list assignable people with `User::query()->active()->staff()` (spatie's `role()` scope throws when a role does not exist yet; do not add a `role()` method to `User`). Give a user their role with `$user->assignPrimaryRole(Role::Agent)` (exactly one role; creates the role row if missing). In tests use factory states `requester()`, `agent()`, `admin()`, `inactive()`.
- Deactivation: `users.is_active` (default true). Deactivated users cannot log in (`App\Actions\Auth\AuthenticateUser`, registered with `Fortify::authenticateUsing`) and are signed out mid-session by `EnsureUserIsActive`. Never delete users — their tickets, comments and audit history must remain.
- User management lives in `App\Actions\Users`: `CreateUser` (random unknown password + emailed password link via `SendPasswordLink`; admins never set passwords), `UpdateUser`, `ChangeUserRole`, `DeactivateUser` (also ends their database sessions), `ReactivateUser`. Demoting staff to requester or deactivating them returns their active tickets to the queue through `ReleaseAssignedTickets` (logged via `AssignTicket`). The password-link email (`ResetPassword::toMailUsing` in `AppServiceProvider`) is translated (`notifications.password_link.*`). The first admin is created with `php artisan users:create-admin` (`App\Console\Commands\CreateAdmin`), which calls `CreateUser::create()` / `SendPasswordLink::send()`: these skip authorization and are only for that command and already-authorized callers.
- requester: creates tickets, sees ONLY their own tickets, adds public comments, can reopen their own `resolved` ticket (not `closed`). A requester comment on a `pending_user` ticket moves it to `in_progress`.
- agent: can VIEW all tickets, but can only ACT (status, priority, comments, internal notes, self-assign) on tickets that are unassigned or assigned to them.
- admin: everything, including reassigning tickets owned by another agent and managing categories, departments, SLA policies and users.
- Policies: `TicketPolicy` (abilities `view`, `create`, `changeStatus`, `changePriority`, `assign`, `comment`, `addInternalNote`, `viewInternalNotes`, `reopen`, `delete`/`restore`; never `forceDelete`), `UserPolicy` (`changeRole`, `deactivate`, `reactivate`; admins cannot target themselves; `delete` always false) and admin-only `CategoryPolicy`/`DepartmentPolicy`/`SlaPolicyPolicy` (extend `AdminOnlyPolicy`). Every policy's `before()` denies deactivated users. Closed tickets are read-only for everyone. List tickets with `Ticket::visibleTo($user)`, which must stay in step with `TicketPolicy::view()`.
- Enforce access with Policies (`authorize()` / `Gate`) on every route, Livewire action and download — never rely on hidden buttons. A requester opening another user's ticket URL must get 403. Internal notes must never be visible to requesters.
- Public registration is disabled. `DEMO_MODE=true` (`config('app.demo_mode')`) shows quick sign-in buttons on the login page (`demo.login`, `Auth\DemoLoginController`: 404 unless demo mode, only the accounts in `config('app.demo_accounts')`, only while active and with the matching role) and makes `DatabaseSeeder` run `DemoSeeder`. It must be false on any site with real data.
- `DemoSeeder` replays ~45 days of history through the real actions with the clock moved (`Carbon::setTestNow`, restored afterwards) and notifications faked, including the nightly auto-close; it is deterministic (`mt_srand`) and skips itself when the demo admin exists. Keep it going through actions, never raw inserts, so demo data obeys every rule. `DEMO_PASSWORD` sets the demo people's password (random when empty).

## Domain rules
- Enums live in `app/Enums`: `TicketStatus`, `TicketPriority`, `TicketSource`, `Role`. Each implements `Contracts\HasBadge` — `label()` (translated via the `Concerns\HasTranslatedLabel` trait from `lang/*/enums.php`) and `color()` (a Flux badge colour name). Use `Enum::options()` for select inputs.
- Allowed status transitions are defined ONLY in `TicketStatus::allowedTransitions()`; invalid transitions throw `InvalidStatusTransition`:
  - new → open, in_progress, pending_user, resolved
  - open → in_progress, pending_user, resolved
  - in_progress → open, pending_user, resolved
  - pending_user → in_progress, resolved
  - resolved → closed, open (reopen)
  - closed → (terminal)
- `resolved_at` / `closed_at` are set (and cleared on reopen) by the status-change action.
- Ticket `reference` format `HD-{YYYY}-{00042}`, sequential per year, generated by `App\Services\TicketReferenceGenerator` via a row-locked `ticket_sequences` table inside the ticket-insert transaction. Lock the existing row with `FOR UPDATE` before any `insertOrIgnore` (INSERT IGNORE on an existing row deadlocks on MySQL), and give the outermost transaction retry attempts. Verified with 20 concurrent processes on MySQL: 200 unique, gap-free references.
- The reference year follows `APP_TIMEZONE` (Asia/Riyadh); the app uses `CarbonImmutable` for all dates (`Date::use`), so model docblocks type dates as `CarbonImmutable`.
- `Ticket` mass-assignment is limited to `subject`, `description`, `category_id`; status, priority, reference, people and timestamps are set only by `App\Actions\Tickets\*` via `forceFill`. Requesters never choose priority: it defaults from the category (`medium` without one).
- `sla_due_at` = created_at + matching `sla_policies.resolution_minutes`, recalculated when priority changes. 24/7 clock in Phase 1.
- `first_response_at` is set on the first PUBLIC comment by an agent/admin (not the requester, not internal notes).
- Tickets `resolved` for 7+ days are auto-closed by the scheduled `tickets:auto-close` command.
- Every change to status, priority or assignee is recorded in the activity log (log name `ticket`, events from `App\Enums\TicketEvent`, written ONLY via `App\Services\TicketActivity` with an explicit causer; `null` = system) and rendered as the ticket timeline (`$ticket->activities`).
- Workflow actions in `App\Actions\Tickets`: `ChangeTicketStatus`, `ChangeTicketPriority`, `AssignTicket`, `AddTicketComment`, `ReopenTicket`, `CloseStaleResolvedTickets`. Each takes the acting `User`, authorizes with `Gate::forUser($actor)` against a row-locked fresh copy of the ticket (`Concerns\LocksTicket`), so UI, commands and future APIs share one enforcement point. `ChangeTicketStatus::transition()` skips authorization and is only for already-authorized or system callers.
- Assigning a `new` ticket opens it. Assignees must be active staff (`ValidationException` on `assignee`).
- Comments: `ticket_comments.is_internal` marks staff-only notes; show requesters only `$ticket->comments()->publicOnly()`.
- Notifications (`App\Notifications`, extending `TicketNotification`) implement `ShouldQueueAfterCommit`, so nothing is sent for a rolled-back change. Requester: status change, new public staff reply. Agent: assigned by someone else. Who gets what is decided ONLY in `App\Services\TicketNotifier` (called by the actions): nobody is emailed about their own action, deactivated users never, internal notes never.
- Emails render in the recipient's language (`User` implements `HasLocalePreference`); the published mail views in `resources/views/vendor/{mail,notifications}` use our translation keys (`notifications.mail.*`) and set `dir` from `Locale::current()`. Escape user-entered text in mail lines with `TicketNotification::plain()` (Markdown). Link to tickets with `route('tickets.show', $ticket)` (URL `tickets/{reference}`).
- Test notification rules with `Notification::fake()`; test after-commit delivery end to end WITHOUT the fake (it records before commit), using the `array` mailer.

## Attachments

- Polymorphic `attachments` (`ticket` or `ticket_comment`), stored by `App\Actions\Tickets\StoreAttachments` on the private `local` disk (`storage/app/private`, `serve => false`) as `attachments/{Y}/{m}/{uuid}.{ext}`. Pass uploads through `CreateTicket` / `AddTicketComment` (`attachments:` argument); never store files elsewhere.
- Validation: `App\Rules\AllowedAttachment::rules()` (max 5 files, 10 MB each). The rule checks the extension AND the real content type detected by finfo, per extension (jpg, jpeg, png, webp, pdf, txt, log, docx, xlsx). docx/xlsx that finfo reports as `application/zip` are accepted only if the archive contains the Office main part. Never trust the client MIME type. `StoreAttachments` re-validates (defence in depth).
- Served only by `AttachmentController` (`attachments.show`) after `AttachmentPolicy::view` (ticket visibility; internal-note attachments are staff-only; deleted tickets' files are not served). Images inline, everything else as a download, always with `nosniff` and a `sandbox` CSP.
- Polymorphic types use the enforced morph map in `AppServiceProvider` (`user`, `ticket`, `ticket_comment`, `attachment`): add new morphable models there.
- In tests use the real-content helpers in `tests/Pest.php` (`pngUpload()`, `pdfUpload()`, `officeUpload()`, `zipUpload()`, `uploadWithContent()`), not `UploadedFile::fake()`, whose MIME type comes from the file name.

## UI

- Pages are Livewire single-file components in `resources/views/pages/<area>/<name>.blade.php` (no ⚡ prefix), routed with `Route::livewire(..., 'pages::area.name')`. Ticket pages: `tickets.index` (the signed-in user's own tickets), `tickets.create`, `tickets.show` (`tickets/{ticket:reference}`), and the staff queue `tickets.queue` (`/queue`, `TicketPolicy::viewQueue`). The queue query lives in `App\Services\TicketQueue` (URL filter values are whitelisted, results always go through `visibleTo()`); the staff timeline in `App\Services\TicketTimeline`. The staff panel on `tickets.show` (`<x-tickets.staff-panel>`) shows each control only if its policy allows it, and the page methods authorize again before calling the actions. The `dashboard` page (`pages::dashboard`) shows figures from `App\Services\DashboardMetrics` (open by status, overdue, unassigned, average resolution time and SLA compliance over 30 days), always limited by `visibleTo()`; durations are computed in PHP. Admin pages (`admin.users`, `admin.categories`, `admin.departments`, `admin.sla-policies`, under `/admin`) authorize with `UserPolicy` / the admin-only policies; categories with tickets and departments with users cannot be deleted (deactivate a category instead).
- Every page authorizes in `mount()` and every action authorizes again (or calls an action that does). Filter data in queries (e.g. `publicOnly()` for requesters), never just in the view.
- Shared components: `<x-enum-badge :value="$enum" />`, `<x-tickets.status-tracker>`, `<x-tickets.attachment-list>`, `<x-tickets.attachment-input>`. Use `dir="auto"` on user-entered text (mixed Arabic/English) and `dir="ltr"` on references, emails and file sizes. In table cells, headings and other aligned single lines put the `dir` on an inline `<span>` inside the element, so the text keeps its direction but aligns with the page; `dir` on the block itself flips its alignment.
- Rate-limit write actions with `App\Concerns\ThrottlesUserActions`. Larastan does not analyse single-file components, so keep their PHP thin and put logic in actions.
- In Pest datasets, give closures that return the value (`fn () => Category::factory()->create()->id`) and type the parameter as the value; Pest resolves them.

## Architecture
- Thin Livewire components and controllers: business logic lives in `app/Actions/*` (single-purpose classes with a `handle()` method) and `app/Services/*`.
- Validate all input (Form Requests or Livewire validation). Models use explicit `$fillable` (via `#[Fillable]`); never `$guarded = []`. Never pass `$request->all()` to `create`/`update`.
- Eager load relations to avoid N+1. Indexes exist on tickets `status`, `priority`, `assignee_id`, `requester_id`, `sla_due_at`.
- Cast enum columns to their enum classes; store enum values as strings.
- Admin-managed reference data (departments, categories) stores names in both languages (`name_ar`, `name_en`); display it with `$model->name()` from the `Models\Concerns\HasLocalizedName` trait.

## Testing
- Pest feature tests for policies (who can see/do what), status transitions, reference generation, SLA calculation, `first_response_at`, auto-close, attachments and notifications.
- Use factories with states (e.g. `User::factory()->agent()`, `Ticket::factory()->resolved()`).
- Run `php artisan test --compact` after every change; run `vendor/bin/pint --dirty` before committing.

## Workflow
- Build in small steps; after each: run migrations + tests, then propose a Conventional Commit message (`feat:`, `fix:`, `test:`, `chore:`, `docs:`).
- `.env` is never committed. Production must use `APP_DEBUG=false`.
