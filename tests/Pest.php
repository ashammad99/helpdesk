<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the framework and run against a fresh in-memory
| SQLite database. Unit tests stay framework-free unless they opt in.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Upload helpers
|--------------------------------------------------------------------------
|
| Files with real bytes (Laravel's testing File, which Livewire uploads also
| need). Its getMimeType() is derived from the name, but AllowedAttachment and
| StoreAttachments run finfo on the bytes, so these exercise real detection.
|
*/

function uploadWithContent(string $name, string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

function pngUpload(string $name = 'screenshot.png'): UploadedFile
{
    return uploadWithContent($name, (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
}

function pdfUpload(string $name = 'report.pdf'): UploadedFile
{
    return uploadWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
}

/**
 * A minimal Office Open XML package. With $realisticLayout the entries are written the way Office
 * does ([Content_Types].xml, _rels/.rels, then the parts), which finfo recognizes as docx/xlsx;
 * otherwise finfo only sees a plain application/zip, as with files from some other producers.
 */
function officeUpload(string $name, string $mainPart, bool $realisticLayout = true): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upload');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/'.$mainPart.'" ContentType="application/vnd.openxmlformats-officedocument.main+xml"/></Types>';

    if ($realisticLayout) {
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', '<Relationships/>');
        $zip->addFromString($mainPart, '<x/>');
    } else {
        $zip->addFromString('docProps/app.xml', '<x/>');
        $zip->addFromString($mainPart, '<x/>');
        $zip->addFromString('[Content_Types].xml', $contentTypes);
    }

    $zip->close();

    return uploadZipFile($name, $path);
}

function zipUpload(string $name): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upload');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('payload.exe', 'MZ');
    $zip->close();

    return uploadZipFile($name, $path);
}

function uploadZipFile(string $name, string $path): UploadedFile
{
    $content = (string) file_get_contents($path);
    unlink($path);

    return uploadWithContent($name, $content);
}
