<?php

namespace App\Models;

use App\Enums\TicketPriority;
use Carbon\CarbonImmutable;
use Database\Factories\SlaPolicyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Service-level targets for one ticket priority (24/7 minutes in Phase 1).
 *
 * @property int $id
 * @property TicketPriority $priority
 * @property int $response_minutes
 * @property int $resolution_minutes
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['priority', 'response_minutes', 'resolution_minutes'])]
class SlaPolicy extends Model
{
    /** @use HasFactory<SlaPolicyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'response_minutes' => 'integer',
            'resolution_minutes' => 'integer',
        ];
    }

    public static function forPriority(TicketPriority $priority): ?self
    {
        return self::query()->where('priority', $priority)->first();
    }
}
