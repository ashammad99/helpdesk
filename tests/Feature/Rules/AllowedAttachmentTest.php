<?php

use App\Rules\AllowedAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

function attachmentErrors(array $files): array
{
    return Validator::make(['attachments' => $files], AllowedAttachment::rules())->errors()->all();
}

test('allowed files pass when their content matches the extension', function (UploadedFile $file) {
    expect(attachmentErrors([$file]))->toBe([]);
})->with([
    'png' => fn () => pngUpload(),
    'uppercase extension' => fn () => pngUpload('SCREEN.PNG'),
    'pdf' => fn () => pdfUpload(),
    'txt' => fn () => uploadWithContent('notes.txt', "الطابعة لا تعمل\nPrinter offline\n"),
    'log' => fn () => uploadWithContent('vpn.log', "[2026-03-01 10:00] ERROR tunnel dropped\n"),
    'docx' => fn () => officeUpload('letter.docx', 'word/document.xml'),
    'xlsx' => fn () => officeUpload('assets.xlsx', 'xl/workbook.xml'),
    'docx that finfo only sees as a zip' => fn () => officeUpload('export.docx', 'word/document.xml', realisticLayout: false),
]);

test('disallowed or disguised files are rejected', function (UploadedFile $file) {
    expect(attachmentErrors([$file]))->toHaveCount(1);
})->with([
    'zip' => fn () => zipUpload('logs.zip'),
    'zip renamed to docx' => fn () => zipUpload('invoice.docx'),
    'pdf renamed to png' => fn () => pdfUpload('photo.png'),
    'html renamed to txt' => fn () => uploadWithContent('readme.txt', '<html><script>alert(1)</script></html>'),
    'svg' => fn () => uploadWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
    'php' => fn () => uploadWithContent('shell.php', '<?php echo 1;'),
    'php renamed to jpg' => fn () => uploadWithContent('cat.jpg', '<?php system($_GET["c"]);'),
    'spreadsheet renamed to docx' => fn () => officeUpload('sheet.docx', 'xl/workbook.xml'),
    'no extension' => fn () => pdfUpload('report'),
]);

test('test office files exercise both detection paths', function () {
    expect(AllowedAttachment::detectMimeType(officeUpload('a.docx', 'word/document.xml')))
        ->toBe('application/vnd.openxmlformats-officedocument.wordprocessingml.document')
        ->and(AllowedAttachment::detectMimeType(officeUpload('a.xlsx', 'xl/workbook.xml')))
        ->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->and(AllowedAttachment::detectMimeType(officeUpload('a.docx', 'word/document.xml', realisticLayout: false)))
        ->toBe('application/zip');
});

test('at most 5 files are accepted per upload', function () {
    $files = array_map(fn () => pngUpload(), range(1, 6));

    expect(attachmentErrors($files))->toHaveCount(1)
        ->and(attachmentErrors(array_slice($files, 0, 5)))->toBe([]);
});

test('files larger than 10 MB are rejected', function () {
    $justUnder = uploadWithContent('big.log', str_repeat("line\n", (10 * 1024 * 1024) / 5));
    $over = uploadWithContent('huge.log', str_repeat("line\n", (10 * 1024 * 1024) / 5 + 205));

    expect(attachmentErrors([$justUnder]))->toBe([])
        ->and(attachmentErrors([$over]))->toHaveCount(1);
});

test('the type error is translated', function () {
    app()->setLocale('ar');

    expect(attachmentErrors([zipUpload('logs.zip')])[0])->toContain('نوع الملف غير مسموح به');
});

test('a failed upload is rejected', function () {
    $failed = new UploadedFile(tempnam(sys_get_temp_dir(), 'upload'), 'x.png', null, UPLOAD_ERR_PARTIAL, true);

    expect(attachmentErrors([$failed]))->not->toBe([]);
});
