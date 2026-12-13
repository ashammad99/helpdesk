<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Database rows only: tests that download a file must also put it on the (faked) disk.
 *
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attachable_type' => (new Ticket)->getMorphClass(),
            'attachable_id' => Ticket::factory(),
            'uploaded_by' => User::factory(),
            'disk' => 'local',
            'path' => 'attachments/'.now()->format('Y/m').'/'.Str::uuid().'.pdf',
            'original_name' => 'report.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ];
    }
}
