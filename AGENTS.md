<laravel-boost-guidelines>
=== .ai/helpdesk rules ===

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

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
