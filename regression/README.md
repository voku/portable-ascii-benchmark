# Regression benchmark: two states of portable-ascii on real texts

What does a change in [voku/portable-ascii](https://github.com/voku/portable-ascii) cost, or save, in real use? This compares two checkouts, usually the base and the head of a pull request, or two releases, on real texts in 17 languages.

| Group | What it measures |
| --- | --- |
| `request` | What a web request does with one text: clean it, build the slug, a file name and an ASCII version for a search index. **Look here first.** |
| `short` | `to_ascii()` and `to_slugify()` on 100 different titles, names or tags of one language. Different strings, because the caches of portable-ascii are keyed by the characters of a string: one string again and again only shows their best case. |
| `options` | `to_slugify()` and `to_filename()` with other separators, replacements and options, on 20 short strings of every text. |
| `function` | One public method on a passage of every text. |
| `extreme` | The maps of all languages at once, 100 KB of text, random characters, random bytes: the limits of a change. No real application looks like this, so do not decide by these numbers alone. |

Together the groups call every public method.

## Where it runs

- **Locally**, with two directories that have a `vendor/autoload.php`: checkouts after `composer install`, or projects that require a release.

```bash
php regression/run.php ../ascii-base ../portable-ascii --callgrind
php regression/run.php ../ascii-base ../portable-ascii --filter='^request' --repeat=9
```

```bash
# two releases
mkdir -p build/2.1.1 build/3.0.1
composer require --no-interaction --working-dir=build/2.1.1 voku/portable-ascii:2.1.1
composer require --no-interaction --working-dir=build/3.0.1 voku/portable-ascii:3.0.1
php regression/run.php build/2.1.1 build/3.0.1 --callgrind
```

- **Here, by hand**, on nine PHP configurations: Actions → "Regression benchmark" → Run workflow, with two refs of voku/portable-ascii (branch, tag, commit or `refs/pull/N/head`). Keep results that led to a decision in [`../results`](../results).
- **In another workflow**, e.g. for the pull requests of voku/portable-ascii, through [`action.yml`](action.yml) in this folder. The result is in the job summary. It informs and never fails a pull request because of a number.

In production, OPcache holds the compiled files, also the large data files. To measure the first pass like that, give the processes a file cache (an existing directory); without it, every process compiles them again. `file_update_protection=0` is for files that were installed less than 2 seconds ago, which OPcache would not cache:

```bash
mkdir -p build/opcache
php regression/run.php ../ascii-base ../portable-ascii --callgrind \
    --php-args="-d opcache.enable_cli=1 -d opcache.file_cache=$PWD/build/opcache -d opcache.file_cache_only=1 -d opcache.file_update_protection=0"
```

`--callgrind` needs valgrind. With the JIT (`--php-args="-d opcache.enable_cli=1 -d opcache.jit=tracing -d opcache.jit_buffer_size=64M"`) use time only.

## How to read the numbers

- **Instructions** decide. They do not depend on the load of the machine: a release against itself differed by at most 0.21 % per case (PHP 8.3, 50 cases). A case counts as changed from 2 % and 3,000 instructions. They do not show CPU cache and memory effects; time does.
- **Time** on a shared CI machine varies by 30 % and more, above all for the first pass, which is a single measurement per process.
- **First pass**: static caches start empty, as in a new request in PHP-FPM. It includes loading the data files the case needs (compiling them, without the OPcache arguments above), but not loading the class. It also includes compiling the regular expressions, which a PHP-FPM worker does once and keeps for its later requests.
- **Later pass**: the same input again. This is a long-running worker at its best, and flatters every cache: real workers see new text.
- **Retained KB**: memory that is still in use after the case, i.e. caches and loaded data. With the file cache, each process has its own copy of the data; PHP-FPM shares it.
- **Different results**: portable-ascii gets better mappings from release to release. Where the two sides give different results, their cost is the price of other work, so the report lists these cases with the first difference.

## Files

| File | What it does |
| --- | --- |
| `cases.php` | The cases |
| `texts/` | The texts, with source and statistics |
| `bench.php` | One process: one case with one checkout |
| `run.php` | Compares two checkouts, prints Markdown |
| `action.yml` | The same as a GitHub Action |
