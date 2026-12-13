<?php

namespace App\Rules;

use Closure;
use finfo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * Accepts an upload only if its extension is allowed AND its real content type (detected from
 * the bytes with finfo, never the client-sent MIME) matches that extension. finfo is called
 * directly: UploadedFile::getMimeType() is not reliable for this (Livewire's temporary uploads
 * fall back to the extension when the content looks like plain text, and report the
 * client-sent type in tests). A PDF renamed to
 * .png, an HTML/SVG/PHP file or a .zip renamed to .docx is rejected.
 */
class AllowedAttachment implements ValidationRule
{
    public const MAX_FILES = 5;

    public const MAX_KILOBYTES = 10 * 1024;

    /**
     * Allowed extension => content types finfo may report for it.
     */
    public const MIME_TYPES = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain'],
        'log' => ['text/plain'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    ];

    /**
     * The entry that identifies an Office Open XML package, for files finfo only sees as a zip
     * (depends on the order the producing app wrote the entries in).
     */
    private const OFFICE_MAIN_PARTS = [
        'docx' => 'word/document.xml',
        'xlsx' => 'xl/workbook.xml',
    ];

    /**
     * Validation rules for an "attachments" array input.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(string $field = 'attachments'): array
    {
        return [
            $field => ['nullable', 'array', 'max:'.self::MAX_FILES],
            $field.'.*' => ['required', 'file', 'max:'.self::MAX_KILOBYTES, new self],
        ];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail(__('attachments.errors.upload_failed'));

            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());

        if (! $this->contentMatches($value, $extension)) {
            $fail(__('attachments.errors.type', ['types' => implode(', ', array_keys(self::MIME_TYPES))]));
        }
    }

    private function contentMatches(UploadedFile $file, string $extension): bool
    {
        $detected = self::detectMimeType($file);

        if (in_array($detected, self::MIME_TYPES[$extension] ?? [], true)) {
            return true;
        }

        return $detected === 'application/zip'
            && isset(self::OFFICE_MAIN_PARTS[$extension])
            && $this->isOfficePackage($file->getRealPath(), self::OFFICE_MAIN_PARTS[$extension]);
    }

    /**
     * The content type finfo detects from the file's bytes, or null if it cannot be read.
     */
    public static function detectMimeType(UploadedFile $file): ?string
    {
        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            return null;
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        return $type === false ? null : $type;
    }

    private function isOfficePackage(string|false $path, string $mainPart): bool
    {
        $zip = new ZipArchive;

        if ($path === false || $zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }

        $isPackage = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName($mainPart) !== false;
        $zip->close();

        return $isPackage;
    }
}
