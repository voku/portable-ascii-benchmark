<?php

declare(strict_types=1);

/*
 * The benchmark cases, in five groups:
 *
 *   request   what a web request does with one text: clean it, build a slug, a file name and an ASCII search index
 *   short     to_ascii() and to_slugify() on different short strings of one language, as titles, names or tags
 *   options   to_slugify() and to_filename() on the same strings, with other separators, replacements and options
 *   function  one public method on the texts of all languages
 *   extreme   calls that real applications hardly make: the limits of a change, not its typical effect
 *
 * Each case is a function that builds the input and returns the pass to measure. A pass returns its results, so that
 * run.php can also show where the two checkouts give different results. Only the input of the selected case is built.
 * All input is fixed or comes from a seeded generator, so every run and every PHP version gets the same.
 */

use voku\helper\ASCII;

/**
 * @return array<string, string> language => text (texts/README.md: source and character statistics)
 */
function benchmark_texts(): array
{
    $texts = [];
    foreach (['en', 'de', 'fr', 'pl', 'tr', 'vi', 'el', 'ru', 'uk', 'bg', 'hy', 'ar', 'hi', 'my', 'zh', 'ja', 'ko', 'chat'] as $language) {
        $text = \file_get_contents(__DIR__ . '/texts/' . $language . '.txt');
        if ($text === false) {
            throw new \RuntimeException("Cannot read the text: $language");
        }
        $texts[$language] = $text;
    }

    return $texts;
}

/**
 * @return string[]
 */
function benchmark_chars(string $text): array
{
    $chars = \preg_split('//u', $text, -1, \PREG_SPLIT_NO_EMPTY);
    if ($chars === false) {
        throw new \RuntimeException('The text is not valid UTF-8');
    }

    return $chars;
}

/**
 * Short, different strings as in titles, names or tags: 1 to 5 words of the text, or 2 to 10 characters of a text
 * without spaces.
 *
 * @return string[]
 */
function benchmark_titles(string $textName, int $count): array
{
    $text = benchmark_texts()[$textName];
    $withSpaces = !\in_array($textName, ['zh', 'ja'], true);
    $parts = $withSpaces
        ? \preg_split('/\s+/u', \trim($text))
        : benchmark_chars((string) \preg_replace('/\s+/u', '', $text));
    if ($parts === false) {
        throw new \RuntimeException("Cannot split the text: $textName");
    }

    $strings = [];
    for ($i = 0, $offset = 0; \count($strings) < $count; ++$i) {
        $length = ($i % 5 + 1) * ($withSpaces ? 1 : 2);
        $string = '';
        for ($j = 0; $j < $length; ++$j) {
            $string .= ($withSpaces && $j > 0 ? ' ' : '') . $parts[$offset++ % \count($parts)];
        }
        $strings[$string] = $string;
    }

    return \array_values($strings);
}

/**
 * The language to pass on: the chat is in English.
 */
function benchmark_language(string $language): string
{
    return $language === 'chat' ? 'en' : $language;
}

/**
 * @return array<string, callable(): (callable(): array<int, mixed>)>
 */
function benchmark_cases(): array
{
    $cases = [];

    foreach (['en', 'de', 'pl', 'el', 'ru', 'uk', 'ar', 'hi', 'zh', 'chat'] as $textName) {
        $cases["request: $textName"] = static function () use ($textName): callable {
            $text = benchmark_texts()[$textName];
            $title = \explode("\n", $text)[0];
            $language = benchmark_language($textName);
            // Chinese is not in the language maps
            $transliterate = $textName === 'zh';

            return static function () use ($text, $title, $language, $transliterate): array {
                $title = ASCII::clean($title);
                $text = ASCII::clean($text);

                return [
                    $title,
                    $text,
                    ASCII::to_slugify($title, '-', $language, [], false, true, $transliterate),
                    ASCII::to_filename($title . '.pdf'),
                    ASCII::to_ascii($text, $language, true, false, $transliterate),
                ];
            };
        };
    }

    foreach (\array_keys(benchmark_texts()) as $textName) {
        $cases["short: $textName"] = static function () use ($textName): callable {
            $strings = benchmark_titles($textName, 100);
            $language = benchmark_language($textName);

            return static function () use ($strings, $language): array {
                $results = [];
                foreach ($strings as $string) {
                    $results[] = ASCII::to_ascii($string, $language);
                    $results[] = ASCII::to_slugify($string, '-', $language);
                }

                return $results;
            };
        };
    }

    $functions = [
        'to_filename(), "_"'                              => static function (string $s): string { return ASCII::to_filename($s, true, '_'); },
        'to_filename(), "–"'                              => static function (string $s): string { return ASCII::to_filename($s, true, '–'); },
        'to_filename(), without to_transliterate()'       => static function (string $s): string { return ASCII::to_filename($s, false); },
        'to_slugify(), "_"'                               => static function (string $s, string $language): string { return ASCII::to_slugify($s, '_', $language); },
        'to_slugify(), "·"'                               => static function (string $s, string $language): string { return ASCII::to_slugify($s, '·', $language); },
        'to_slugify(), keep the case'                     => static function (string $s, string $language): string { return ASCII::to_slugify($s, '-', $language, [], false, false); },
        'to_slugify(), 2 replacements'                    => static function (string $s, string $language): string { return ASCII::to_slugify($s, '-', $language, ['&' => 'and', '@' => 'at']); },
        'to_slugify(), 10 replacements'                   => static function (string $s, string $language): string {
            return ASCII::to_slugify($s, '-', $language, [
                '&' => 'and', '@' => 'at', '%' => 'percent', '+' => 'plus', '=' => 'equal', '#' => 'number', '*' => 'star', '°' => 'degree', '§' => 'section', '~' => 'tilde',
            ]);
        },
        'to_slugify(), extra symbols and to_transliterate()' => static function (string $s, string $language): string { return ASCII::to_slugify($s, '-', $language, [], true, true, true); },
    ];
    foreach ($functions as $name => $function) {
        $cases["options: $name"] = static function () use ($function): callable {
            // 20 strings of each of the 18 texts
            $input = [];
            foreach (\array_keys(benchmark_texts()) as $textName) {
                foreach (benchmark_titles($textName, 20) as $string) {
                    $input[] = [$string, benchmark_language($textName)];
                }
            }

            return static function () use ($input, $function): array {
                $results = [];
                foreach ($input as [$string, $language]) {
                    $results[] = $function($string, $language);
                }

                return $results;
            };
        };
    }

    $functions = [
        'charsArrayWithOneLanguage()'                 => static function (string $s, string $language): array { return ASCII::charsArrayWithOneLanguage($language); },
        'charsArrayWithSingleLanguageValues()'        => static function (): array { return ASCII::charsArrayWithSingleLanguageValues(); },
        'clean()'                                     => static function (string $s): string { return ASCII::clean($s); },
        'getAllLanguages()'                           => static function (): array { return ASCII::getAllLanguages(); },
        'is_ascii()'                                  => static function (string $s): bool { return ASCII::is_ascii($s); },
        'normalize_msword()'                          => static function (string $s): string { return ASCII::normalize_msword($s); },
        'normalize_whitespace()'                      => static function (string $s): string { return ASCII::normalize_whitespace($s); },
        'remove_invisible_characters()'               => static function (string $s): string { return ASCII::remove_invisible_characters($s); },
        'remove_invisible_characters(), also Unicode' => static function (string $s): string { return ASCII::remove_invisible_characters($s, true, '', false); },
        'to_ascii(), language of the text'            => static function (string $s, string $language): string { return ASCII::to_ascii($s, $language); },
        'to_ascii(), default language'                => static function (string $s): string { return ASCII::to_ascii($s); },
        'to_ascii(), all options'                     => static function (string $s, string $language): string { return ASCII::to_ascii($s, $language, false, true, true); },
        'to_ascii_remap()'                            => static function (string $s): array { return ASCII::to_ascii_remap($s, \strrev($s)); },
        'to_filename()'                               => static function (string $s): string { return ASCII::to_filename($s); },
        'to_slugify(), language of the text'          => static function (string $s, string $language): string { return ASCII::to_slugify($s, '-', $language); },
        'to_transliterate()'                          => static function (string $s): string { return ASCII::to_transliterate($s); },
        'to_transliterate(), strict'                  => static function (string $s): string { return ASCII::to_transliterate($s, '?', true); },
    ];
    foreach ($functions as $name => $function) {
        $cases["function: $name"] = static function () use ($function): callable {
            // 18 texts, about 500 characters each, as separate calls
            $texts = [];
            foreach (benchmark_texts() as $textName => $text) {
                $texts[] = [\implode('', \array_slice(benchmark_chars($text), 0, 500)), benchmark_language($textName)];
            }

            return static function () use ($texts, $function): array {
                $results = [];
                foreach ($texts as [$text, $language]) {
                    $results[] = $function($text, $language);
                }

                return $results;
            };
        };
    }

    $cases['extreme: to_ascii(), one title in every language'] = static function (): callable {
        // loads the maps of all languages (those that 2.1.1 and later versions know)
        $languages = [
            'am', 'ar', 'az', 'be', 'bg', 'bn', 'cs', 'da', 'de', 'de_at', 'de_ch', 'el', 'en', 'eo', 'et', 'fa', 'fi',
            'fr', 'fr_at', 'fr_ch', 'hi', 'hr', 'hu', 'hy', 'it', 'ka', 'kk', 'lt', 'lv', 'mk', 'mn', 'my', 'nl', 'no',
            'or', 'pl', 'ps', 'pt', 'ro', 'ru', 'sk', 'sr', 'sv', 'th', 'tk', 'tr', 'uk', 'uz', 'vi',
        ];

        return static function () use ($languages): array {
            $results = [];
            foreach ($languages as $language) {
                $results[] = ASCII::to_ascii('Größe, Łódź, Київ, Ελλάδα', $language);
            }

            return $results;
        };
    };
    $cases['extreme: charsArray() and charsArrayWithMultiLanguageValues(), the maps of all languages'] = static function (): callable {
        return static function (): array {
            return [ASCII::charsArray(), ASCII::charsArrayWithMultiLanguageValues()];
        };
    };
    $cases['extreme: to_ascii(), 100 KB of all texts'] = static function (): callable {
        $text = \implode('', benchmark_texts());

        return static function () use ($text): array {
            return [ASCII::to_ascii($text)];
        };
    };
    $cases['extreme: to_transliterate(), 5000 random characters, one by one'] = static function (): callable {
        \mt_srand(42);
        $chars = [];
        for ($i = 0; $i < 5000; ++$i) {
            $chars[] = \html_entity_decode('&#' . \mt_rand(0xA1, 0xD7FF) . ';', \ENT_QUOTES, 'UTF-8');
        }

        return static function () use ($chars): array {
            $results = [];
            foreach ($chars as $char) {
                $results[] = ASCII::to_transliterate($char);
            }

            return $results;
        };
    };
    $cases['extreme: clean(), 20 KB of random bytes'] = static function (): callable {
        \mt_srand(42);
        $bytes = '';
        for ($i = 0; $i < 20000; ++$i) {
            $bytes .= \chr(\mt_rand(0, 255));
        }

        return static function () use ($bytes): array {
            return [ASCII::clean($bytes)];
        };
    };

    return $cases;
}
