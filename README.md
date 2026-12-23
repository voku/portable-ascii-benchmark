# portable-ascii-benchmark

Benchmarks and measurements for [voku/portable-ascii](https://github.com/voku/portable-ascii), adapted from [voku/portable-utf8-benchmark](https://github.com/voku/portable-utf8-benchmark).

## `regression/`: two states of portable-ascii on real texts

What a change or a new release costs in real use: two checkouts on real texts in 17 languages, as CPU instructions (callgrind, independent of the load of the machine) and time, with a list of the calls that give different results. It calls every public method. The workflow "Regression benchmark" runs it by hand on nine PHP configurations; [`regression/action.yml`](regression/action.yml) is the same as an action, for the pull requests of voku/portable-ascii. See [`regression/README.md`](regression/README.md).

```bash
php regression/run.php ../ascii-base ../portable-ascii --callgrind
```

## What is not here

- **Install size:** [`footprint/measure.php`](https://github.com/voku/portable-utf8-benchmark/blob/master/footprint/measure.php) of portable-utf8-benchmark measures any Composer project, also one that only requires voku/portable-ascii.
- **A method by method comparison** (`versions/` there): the 15 public methods of portable-ascii are all in `regression/`.
- **Tests with a time limit:** `tests/PerformanceRegressionTest.php` in voku/portable-ascii.

## Results

- [2.1.1, 3.0.1 and 3.1.0](results/2026-12-22-2.1.1-3.0.1-3.1.0.md), and the fix for Greek after it (2026-12-22)
- [Separators, replacements and options: the fixes after 3.1.1](results/2026-12-22-3.1.2-separators-and-replacements.md) (2026-12-22)
