<?php

declare(strict_types=1);

/*
 * One benchmark process: one case with the portable-ascii of one checkout (after "composer install").
 *
 *   php bench.php <checkout> names          -> JSON: the names of the cases
 *   php bench.php <checkout> <case> time    -> JSON: first pass, best of the later passes, retained memory
 *   php bench.php <checkout> <case> count   -> runs the case twice, for callgrind: gc_collect_cycles() marks the start
 *                                              of the first pass and the end of both
 *   php bench.php <checkout> <case> results -> JSON: the results of the first pass, each in base64 (serialized if not a string)
 */

if ($argc < 3) {
    \fwrite(\STDERR, "usage: php bench.php <checkout> names | <checkout> <case> time|count|results\n");
    exit(2);
}

// old releases use what new PHP versions deprecate: such a message must not get into the JSON output
\error_reporting(\E_ALL & ~\E_DEPRECATED);

require $argv[1] . '/vendor/autoload.php';
require __DIR__ . '/cases.php';

// the first pass measures empty caches and the loading of data files, not the compilation of the class
\class_exists(\voku\helper\ASCII::class);

$cases = benchmark_cases();

if ($argv[2] === 'names') {
    echo \json_encode(\array_keys($cases)), "\n";
    exit(0);
}

$pass = $cases[$argv[2]]();
$mode = $argv[3] ?? 'time';

if ($mode === 'results') {
    echo \json_encode(\array_map(static function ($result): string {
        return \base64_encode(\is_string($result) ? $result : \serialize($result));
    }, $pass())), "\n";
    exit(0);
}

if ($mode === 'count') {
    \gc_disable(); // no other garbage collection than the three marks
    \gc_collect_cycles();
    $pass();
    \gc_collect_cycles();
    $pass();
    \gc_collect_cycles();
    exit(0);
}

// nanoseconds ("hrtime()" since PHP 7.3)
$now = \function_exists('hrtime')
    ? static function (): float {
        return (float) \hrtime(true);
    }
    : static function (): float {
        return \microtime(true) * 1e9;
    };

\gc_collect_cycles();
$memory = \memory_get_usage();

$start = $now();
$pass();
$first = $now() - $start;

// at least 7 later passes and at least 20 ms
$later = \INF;
$end = $now() + 2e7;
for ($i = 0; $i < 7 || $now() < $end; ++$i) {
    $start = $now();
    $pass();
    $later = \min($later, $now() - $start);
}

\gc_collect_cycles();

echo \json_encode([
    'first_us'    => \round($first / 1000, 1),
    'later_us'    => \round($later / 1000, 1),
    'retained_kb' => \round((\memory_get_usage() - $memory) / 1024),
]), "\n";
