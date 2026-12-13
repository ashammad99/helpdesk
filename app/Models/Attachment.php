<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\AttachmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A file uploaded to a ticket or a comment, stored under a random name on a private disk and
 * served only by AttachmentController after an AttachmentPolicy check. No attribute is mass
 * assignable: StoreAttachments sets everything from the validated upload.
 *
 * @property int $id
 * @property string $attachable_type
 * @property int $attachable_id
 * @property int $uploaded_by
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Ticket|TicketComment|null $attachable
 * @property-read User $uploader
 */
class Attachment extends Model
{
    /** @use HasFactory<AttachmentFactory> */
    use HasFactory;

    /**
     * Image types browsers may display inline; everything else is forced to download.
     */
    public const INLINE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isInlineImage(): bool
    {
        return in_array($this->mime_type, self::INLINE_MIME_TYPES, true);
    }
}
