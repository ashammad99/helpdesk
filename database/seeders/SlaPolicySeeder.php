<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use Illuminate\Database\Seeder;

class SlaPolicySeeder extends Seeder
{
    /**
     * Default 24/7 targets per priority. Safe to run repeatedly; admins can tune them later.
     */
    public function run(): void
    {
        $targets = [
            [TicketPriority::Critical, 15, 4 * 60],
            [TicketPriority::High, 60, 8 * 60],
            [TicketPriority::Medium, 4 * 60, 24 * 60],
            [TicketPriority::Low, 8 * 60, 3 * 24 * 60],
        ];

        foreach ($targets as [$priority, $responseMinutes, $resolutionMinutes]) {
            SlaPolicy::firstOrCreate(
                ['priority' => $priority],
                ['response_minutes' => $responseMinutes, 'resolution_minutes' => $resolutionMinutes],
            );
        }
    }
}
