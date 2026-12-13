<?php

use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\AssignTicket;
use App\Actions\Tickets\ChangeTicketStatus;
use App\Actions\Tickets\ReopenTicket;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCommented;
use App\Notifications\TicketStatusChanged;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->agent = User::factory()->agent()->create();
    $this->requester = User::factory()->requester()->create();
    $this->ticket = Ticket::factory()->for($this->requester, 'requester')
        ->status(TicketStatus::InProgress)->assignedTo($this->agent)->create();
});

describe('status changes', function () {
    test('the requester is emailed in their own language', function () {
        app(ChangeTicketStatus::class)->handle($this->agent, $this->ticket, TicketStatus::Resolved);

        Notification::assertSentTo($this->requester, TicketStatusChanged::class,
            fn (TicketStatusChanged $n, array $channels, User $notifiable, ?string $locale) => $n->from === TicketStatus::InProgress
                && $n->to === TicketStatus::Resolved
                && $channels === ['mail']
                && $locale === 'ar');
        Notification::assertNothingSentTo($this->agent);
    });

    test('the requester is not emailed about their own reopen or reply', function () {
        $resolved = Ticket::factory()->for($this->requester, 'requester')->resolved()->create();
        $pending = Ticket::factory()->for($this->requester, 'requester')->status(TicketStatus::PendingUser)->create();

        app(ReopenTicket::class)->handle($this->requester, $resolved);
        app(AddTicketComment::class)->handle($this->requester, $pending, 'Here is the info');

        expect($pending->fresh()->status)->toBe(TicketStatus::InProgress);
        Notification::assertNothingSent();
    });

    test('the requester is emailed when the system auto-closes their ticket', function () {
        Ticket::factory()->for($this->requester, 'requester')->resolved()->create(['resolved_at' => now()->subDays(8)]);

        $this->artisan('tickets:auto-close')->assertSuccessful();

        Notification::assertSentTo($this->requester, TicketStatusChanged::class, fn (TicketStatusChanged $n) => $n->automatic);
    });

    test('deactivated requesters are not emailed', function () {
        $this->requester->forceFill(['is_active' => false])->save();

        app(ChangeTicketStatus::class)->handle($this->agent, $this->ticket, TicketStatus::Resolved);

        Notification::assertNothingSent();
    });
});

describe('comments', function () {
    test('a public staff reply emails the requester', function () {
        $comment = app(AddTicketComment::class)->handle($this->agent, $this->ticket, 'Please restart');

        Notification::assertSentTo($this->requester, TicketCommented::class, fn (TicketCommented $n) => $n->comment->is($comment));
    });

    test('an internal note never emails the requester', function () {
        app(AddTicketComment::class)->handle($this->agent, $this->ticket, 'Staff only', internal: true);

        Notification::assertNothingSent();
    });

    test("the requester's own reply does not email them", function () {
        app(AddTicketComment::class)->handle($this->requester, $this->ticket, 'Thanks');

        Notification::assertNothingSent();
    });
});

describe('assignment', function () {
    test('the assignee is emailed when someone else assigns them', function () {
        $other = User::factory()->agent()->english()->create();
        $ticket = Ticket::factory()->for($this->requester, 'requester')->status(TicketStatus::Open)->create();

        app(AssignTicket::class)->handle(User::factory()->admin()->create(), $ticket, $other);

        Notification::assertSentTo($other, TicketAssigned::class,
            fn (TicketAssigned $n, array $channels, User $notifiable, ?string $locale) => $locale === 'en');
    });

    test('self-assignment sends no assignment email', function () {
        $ticket = Ticket::factory()->for($this->requester, 'requester')->status(TicketStatus::Open)->create();

        app(AssignTicket::class)->handle($this->agent, $ticket, $this->agent);

        Notification::assertNotSentTo($this->agent, TicketAssigned::class);
    });

    test('picking up a new ticket tells the requester it is now open', function () {
        $ticket = Ticket::factory()->for($this->requester, 'requester')->create();

        app(AssignTicket::class)->handle($this->agent, $ticket, $this->agent);

        Notification::assertSentTo($this->requester, TicketStatusChanged::class, fn (TicketStatusChanged $n) => $n->to === TicketStatus::Open);
    });
});

describe('email content', function () {
    test('the status email is written in Arabic, right to left, for an Arabic requester', function () {
        $this->ticket->forceFill(['reference' => 'HD-2026-00042', 'subject' => 'الطابعة لا تعمل'])->save();
        app()->setLocale($this->requester->preferredLocale());

        $mail = (new TicketStatusChanged($this->ticket, TicketStatus::InProgress, TicketStatus::Resolved))->toMail($this->requester);
        $html = (string) $mail->render();

        expect($mail->subject)->toBe('[HD-2026-00042] أصبحت حالة تذكرتك: '.TicketStatus::Resolved->label())
            ->and($mail->actionUrl)->toBe(url('tickets/HD-2026-00042'))
            ->and($html)->toContain('dir="rtl"')
            ->and($html)->toContain('الطابعة لا تعمل')
            ->and($html)->toContain(__('notifications.status_changed.resolved_hint', ['days' => 7]));
    });

    test('the assignment email is written in English for an English agent', function () {
        $agent = User::factory()->agent()->english()->create(['name' => 'Sara']);
        $this->ticket->forceFill(['reference' => 'HD-2026-00007'])->save();
        app()->setLocale($agent->preferredLocale());

        $mail = (new TicketAssigned($this->ticket, User::factory()->admin()->create(['name' => 'Omar'])))->toMail($agent);
        $html = (string) $mail->render();

        expect($mail->subject)->toBe('[HD-2026-00007] Ticket assigned to you')
            ->and($html)->toContain('dir="ltr"')
            ->and($html)->toContain('Hello Sara,')
            ->and($html)->toContain('Omar assigned the ticket');
    });

    test('user-entered text cannot inject links into the email', function () {
        $this->ticket->forceFill(['subject' => '[Reset your password](https://evil.example) <b>now</b>'])->save();
        app()->setLocale('en');

        $html = (string) (new TicketStatusChanged($this->ticket, TicketStatus::InProgress, TicketStatus::Resolved))
            ->toMail($this->requester)->render();

        expect($html)->not->toContain('href="https://evil.example"')
            ->and($html)->not->toContain('<b>now</b>');
    });
});

arch('ticket notifications are queued after the transaction commits')
    ->expect('App\Notifications')
    ->toImplement(ShouldQueueAfterCommit::class)
    ->ignoring('App\Notifications\TicketNotification');
