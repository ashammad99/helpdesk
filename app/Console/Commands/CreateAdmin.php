<?php

namespace App\Console\Commands;

use App\Actions\Users\CreateUser;
use App\Enums\Locale;
use App\Enums\Role;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

use function Laravel\Prompts\text;

/**
 * Creates an administrator from the server's command line: the way to set up the first admin,
 * since public registration is disabled, or to regain access if every admin is locked out.
 * Like accounts made in the admin screens, the password is never typed here: the new admin
 * receives an email link to choose one.
 */
#[Signature('users:create-admin
    {--name= : Full name}
    {--email= : Email address, also used to sign in}
    {--locale= : Language for the account and its emails (ar or en)}')]
#[Description('Create an administrator account and email them a link to choose a password')]
class CreateAdmin extends Command
{
    public function handle(CreateUser $createUser): int
    {
        $input = [
            'name' => $this->option('name') ?? text(label: __('admin.create_admin.name'), required: true),
            'email' => $this->option('email') ?? text(label: __('admin.create_admin.email'), required: true),
            'locale' => $this->option('locale') ?? Locale::default()->value,
        ];
        $input['email'] = mb_strtolower(trim((string) $input['email']));

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'locale' => ['required', Rule::enum(Locale::class)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::INVALID;
        }

        /** @var array{name: string, email: string, locale: string} $validated */
        $validated = $validator->validated();

        $admin = $createUser->create($validated['name'], $validated['email'], Role::Admin, Locale::from($validated['locale']));

        $this->components->info(__('admin.create_admin.created', ['email' => $admin->email]));

        if (config('mail.default') === 'log') {
            $this->components->warn(__('admin.create_admin.mail_log'));
        }

        return self::SUCCESS;
    }
}
