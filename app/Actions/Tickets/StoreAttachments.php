<?php

namespace App\Actions\Tickets;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Rules\AllowedAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Stores uploads for a ticket or comment on the private disk under random names.
 *
 * Validates again even if the form already did (defence in depth: every entry point goes through
 * here). Callers authorize the parent action (create ticket / comment) and call this last inside
 * their transaction; files already written are removed if storing fails part-way.
 */
class StoreAttachments
{
    public const DISK = 'local';

    /**
     * @param  array<array-key, UploadedFile>  $files
     * @return Collection<int, Attachment>
     *
     * @throws ValidationException
     */
    public function handle(User $uploader, Ticket|TicketComment $attachable, array $files): Collection
    {
        if ($files === []) {
            return new Collection;
        }

        Validator::make(['attachments' => array_values($files)], AllowedAttachment::rules())->validate();

        $disk = Storage::disk(self::DISK);
        $stored = [];

        try {
            return collect(array_values($files))->map(function (UploadedFile $file) use ($uploader, $attachable, &$stored): Attachment {
                $extension = strtolower($file->getClientOriginalExtension());
                $path = $file->storeAs('attachments/'.now()->format('Y/m'), Str::uuid().'.'.$extension, self::DISK);

                if ($path === false) {
                    throw new RuntimeException('Could not store an attachment.');
                }

                $stored[] = $path;

                $attachment = new Attachment;
                $attachment->attachable()->associate($attachable);
                $attachment->forceFill([
                    'uploaded_by' => $uploader->id,
                    'disk' => self::DISK,
                    'path' => $path,
                    'original_name' => $this->cleanName($file->getClientOriginalName()),
                    'mime_type' => (string) AllowedAttachment::detectMimeType($file),
                    'size' => (int) $file->getSize(),
                ])->save();

                return $attachment;
            });
        } catch (Throwable $e) {
            $disk->delete($stored);

            throw $e;
        }
    }

    /**
     * The client name is only ever shown and sent back as the download name: strip any path and
     * control characters and cap the length.
     */
    private function cleanName(string $name): string
    {
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $name)));

        return Str::limit($name, 200, '') ?: 'attachment';
    }
}
