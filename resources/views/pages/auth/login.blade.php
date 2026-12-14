<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email and password below to log in')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />


        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                dir="ltr"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    {{ __('Log in') }}
                </flux:button>
            </div>
        </form>

        @if (config('app.demo_mode'))
            <div class="space-y-3 rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-700/60 dark:bg-amber-950/30" data-test="demo-login">
                <div>
                    <flux:heading size="sm">{{ __('auth.demo.heading') }}</flux:heading>
                    <flux:text class="text-xs">{{ __('auth.demo.description') }}</flux:text>
                </div>
                <div class="grid gap-2">
                    @foreach ([
                        'requester' => ['user', __('auth.demo.as_requester')],
                        'agent' => ['wrench-screwdriver', __('auth.demo.as_agent')],
                        'admin' => ['shield-check', __('auth.demo.as_admin')],
                    ] as $role => [$icon, $label])
                        <form method="POST" action="{{ route('demo.login', $role) }}">
                            @csrf
                            <flux:button type="submit" size="sm" :icon="$icon" class="w-full" data-test="demo-login-{{ $role }}">
                                {{ $label }}
                            </flux:button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts::auth>
