<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Models\Concerns\HasLocalizedName;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A ticket category (e.g. "Network", "Printers"). Names are stored in both languages
 * because they are admin-managed data, not translation-file strings.
 *
 * @property int $id
 * @property string $name_ar
 * @property string $name_en
 * @property TicketPriority $default_priority
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name_ar', 'name_en', 'default_priority', 'is_active'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasLocalizedName;

    /**
     * Tickets filed under this category, including soft-deleted ones.
     *
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class)->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_priority' => TicketPriority::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Categories requesters may still choose for new tickets.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
