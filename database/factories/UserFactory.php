<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Indicate that the user prefers the English (LTR) interface.
     */
    public function english(): static
    {
        return $this->state(fn (array $attributes) => [
            'locale' => Locale::English,
        ]);
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'locale' => Locale::Arabic,
            'is_active' => true,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function requester(): static
    {
        return $this->withRole(Role::Requester);
    }

    public function agent(): static
    {
        return $this->withRole(Role::Agent);
    }

    public function admin(): static
    {
        return $this->withRole(Role::Admin);
    }

    /**
     * Indicate that an admin has deactivated the account: it cannot sign in.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Assign a role after creation, creating the role row if the roles have not been seeded.
     */
    public function withRole(Role $role): static
    {
        return $this->afterCreating(function (User $user) use ($role) {
            $user->assignRole(RoleModel::findOrCreate($role->value, 'web'));
        });
    }
}
