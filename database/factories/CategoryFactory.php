<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999_999);

        return [
            'name_ar' => "فئة {$number}",
            'name_en' => Str::title(fake()->word().' '.fake()->word())." {$number}",
            'default_priority' => fake()->randomElement(TicketPriority::cases()),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that admins have retired the category: it is hidden from new tickets.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
