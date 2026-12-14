<?php

namespace App\Providers;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePasswordLinkEmail();
    }

    /**
     * The password link serves both new accounts and "forgot password": translated, in the
     * recipient's language (User::preferredLocale()), with our own wording.
     */
    protected function configurePasswordLinkEmail(): void
    {
        ResetPassword::toMailUsing(function (CanResetPassword $notifiable, string $token): MailMessage {
            $email = $notifiable->getEmailForPasswordReset();

            return (new MailMessage)
                ->subject(__('notifications.password_link.subject'))
                ->greeting(__('notifications.mail.greeting'))
                ->line(__('notifications.password_link.line', ['email' => $email]))
                ->action(__('notifications.password_link.action'), route('password.reset', ['token' => $token, 'email' => $email]))
                ->line(__('notifications.password_link.expires', ['count' => config('auth.passwords.users.expire')]))
                ->line(__('notifications.password_link.ignore'));
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Short, stable type names in polymorphic columns (attachments, activity log, roles)
        // instead of PHP class names, and an error for any model that is not mapped.
        Relation::enforceMorphMap([
            'user' => User::class,
            'ticket' => Ticket::class,
            'ticket_comment' => TicketComment::class,
            'attachment' => Attachment::class,
        ]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
