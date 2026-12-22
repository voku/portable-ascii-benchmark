# The texts

Real text in 17 languages and a short chat. `ar` to `zh` are the first 30 headings and paragraphs (preamble and first articles) of the Universal Declaration of Human Rights, one per line, taken from the npm package [`udhr`](https://github.com/wooorm/udhr) 6.0.0 (MIT, from the "UDHR in Unicode" project). `chat.txt` was written for the benchmark of portable-utf8, whose [`regression/texts`](https://github.com/voku/portable-utf8-benchmark/tree/master/regression/texts) are also here, unchanged. `bg`, `hy`, `my`, `tr` and `uk` are new here: portable-ascii has word rules for the first three and for Ukrainian, and Turkish has letters that differ from the default language.

| file | characters | non-ASCII | distinct characters |
| --- | ---: | ---: | ---: |
| `ar.txt` | 2654 | 81 % | 52 |
| `bg.txt` | 3837 | 82 % | 67 |
| `chat.txt` | 920 | 7 % | 112 |
| `de.txt` | 3995 | 1 % | 66 |
| `el.txt` | 4232 | 83 % | 66 |
| `en.txt` | 3593 | 0 % | 56 |
| `fr.txt` | 4067 | 4 % | 56 |
| `hi.txt` | 3466 | 80 % | 74 |
| `hy.txt` | 3518 | 86 % | 75 |
| `ja.txt` | 1401 | 98 % | 301 |
| `ko.txt` | 1556 | 71 % | 234 |
| `my.txt` | 5167 | 92 % | 66 |
| `pl.txt` | 3793 | 6 % | 69 |
| `ru.txt` | 3877 | 84 % | 62 |
| `tr.txt` | 3555 | 8 % | 56 |
| `uk.txt` | 3552 | 82 % | 70 |
| `vi.txt` | 4274 | 28 % | 61 |
| `zh.txt` | 964 | 94 % | 289 |

Central Kurdish (`ckb`), which also has word rules, is missing: the declaration is there only in Latin script, and the rules are for the Arabic script.

The share of non-ASCII characters and the number of different ones decide what a cache or a fast path for ASCII is worth, so do not replace the texts by a constructed string.
