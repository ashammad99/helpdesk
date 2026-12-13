<?php

namespace App\Concerns;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Per-user rate limit for write actions in Livewire components (ticket creation, replies),
 * reported as a validation error on the given field.
 */
trait ThrottlesUserActions
{
    /**
     * @throws ValidationException
     */
    protected function throttle(string $action, int $maxPerMinute, string $field): void
    {
        $key = $action.':'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, $maxPerMinute)) {
            throw ValidationException::withMessages([
                $field => __('tickets.errors.too_many_requests', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        RateLimiter::hit($key, 60);
    }
}
