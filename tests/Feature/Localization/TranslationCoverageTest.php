<?php

/*
|--------------------------------------------------------------------------
| Translation coverage
|--------------------------------------------------------------------------
|
| Guards the "no hardcoded / untranslated text" rule: every string passed to
| __(), trans(), @lang or #[Title] in the app must resolve in both Arabic and English,
| and the two languages must stay in sync key-for-key.
|
*/

use Illuminate\Support\Arr;
use Symfony\Component\Finder\Finder;

/**
 * @return array<string, mixed>
 */
function groupTranslations(string $locale): array
{
    $lines = [];

    foreach (glob(lang_path("{$locale}/*.php")) as $file) {
        $lines[basename($file, '.php')] = require $file;
    }

    return $lines;
}

/**
 * @return list<string>
 */
function placeholdersIn(string $line): array
{
    preg_match_all('/:([a-z_]+)/i', $line, $matches);
    $placeholders = array_unique($matches[1]);
    sort($placeholders);

    return $placeholders;
}

/**
 * Every literal translation key used in the source code. Keys built at runtime
 * (e.g. enum labels: 'enums.'.$group.'.'.$value) are skipped here and covered by their own tests.
 *
 * @return list<string>
 */
function usedTranslationKeys(): array
{
    // Flux UI components wrap their built-in labels in __() too, so they are translated in ar.json.
    $finder = (new Finder)->files()
        ->in([app_path(), resource_path('views'), base_path('routes'), base_path('vendor/livewire/flux/stubs')])
        ->name('*.php');
    $keys = [];

    foreach ($finder as $file) {
        preg_match_all("/(?:__|trans|trans_choice|@lang|#\[Title)\(\s*'((?:[^'\\\\]|\\\\.)+)'\s*[,)]/", $file->getContents(), $matches);
        array_push($keys, ...array_map(stripslashes(...), $matches[1]));
    }

    return array_values(array_unique($keys));
}

test('arabic and english group files define the same keys', function () {
    $ar = array_keys(Arr::dot(groupTranslations('ar')));
    $en = array_keys(Arr::dot(groupTranslations('en')));

    expect(array_values(array_diff($en, $ar)))->toBe([], 'Keys missing from lang/ar')
        ->and(array_values(array_diff($ar, $en)))->toBe([], 'Keys missing from lang/en');
});

test('arabic and english lines use the same placeholders', function () {
    $ar = Arr::dot(groupTranslations('ar'));
    $mismatches = [];

    foreach (Arr::dot(groupTranslations('en')) as $key => $line) {
        if (is_string($line) && is_string($ar[$key] ?? null) && placeholdersIn($line) !== placeholdersIn($ar[$key])) {
            $mismatches[] = $key;
        }
    }

    $json = json_decode((string) file_get_contents(lang_path('ar.json')), true);

    foreach ($json as $source => $line) {
        if (placeholdersIn($source) !== placeholdersIn($line)) {
            $mismatches[] = $source;
        }
    }

    expect($mismatches)->toBe([]);
});

test('every translation key used in the code exists in both languages', function () {
    $json = json_decode((string) file_get_contents(lang_path('ar.json')), true);
    $missing = [];

    foreach (usedTranslationKeys() as $key) {
        $isGroupKey = preg_match('/^[a-z_]+\.[a-z0-9_.]+$/', $key) === 1;

        if ($isGroupKey) {
            foreach (['ar', 'en'] as $locale) {
                if (! trans()->hasForLocale($key, $locale)) {
                    $missing[] = "{$locale}: {$key}";
                }
            }
        } elseif (! array_key_exists($key, $json)) {
            $missing[] = "ar.json: {$key}";
        }
    }

    expect($missing)->toBe([]);
});

test('lang/ar.json has no stale entries', function () {
    $json = json_decode((string) file_get_contents(lang_path('ar.json')), true);

    expect(array_values(array_diff(array_keys($json), usedTranslationKeys())))->toBe([]);
});
