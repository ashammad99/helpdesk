<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Activity;

/**
 * A support request.
 *
 * Only the requester-editable text fields are mass assignable. Status, priority, reference,
 * people and timestamps are set exclusively by the actions in App\Actions\Tickets, so a request
 * payload can never change them.
 *
 * @property int $id
 * @property string $reference
 * @property string $subject
 * @property string $description
 * @property TicketStatus $status
 * @property TicketPriority $priority
 * @property TicketSource $source
 * @property int|null $category_id
 * @property int $requester_id
 * @property int|null $assignee_id
 * @property int|null $asset_id
 * @property int|null $incident_id
 * @property CarbonImmutable|null $first_response_at
 * @property CarbonImmutable|null $sla_due_at
 * @property CarbonImmutable|null $resolved_at
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Category|null $category
 * @property-read User $requester
 * @property-read User|null $assignee
 * @property-read Collection<int, TicketComment> $comments
 * @property-read Collection<int, Activity> $activities
 * @property-read Collection<int, Attachment> $attachments
 */
#[Fillable(['subject', 'description', 'category_id'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'source' => TicketSource::class,
            'first_response_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * All comments, including internal notes: filter with publicOnly() for requesters.
     *
     * @return HasMany<TicketComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Audit trail of status, priority and assignment changes (the ticket timeline).
     *
     * @return MorphMany<Activity, $this>
     */
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    /**
     * An active ticket whose resolution deadline has passed.
     */
    public function isOverdue(): bool
    {
        return $this->status->isActive()
            && $this->sla_due_at !== null
            && $this->sla_due_at->isPast();
    }

    /**
     * Tickets the user may see: staff see all, requesters only their own.
     * Must match TicketPolicy::view() — use it for every ticket list.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! $user->isStaff()) {
            $query->where('requester_id', $user->id);
        }
    }

    /**
     * Tickets still being worked on (not resolved or closed).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', TicketStatus::activeCases());
    }

    /**
     * Active tickets past their SLA resolution deadline.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->active()->where('sla_due_at', '<', now());
    }
}
