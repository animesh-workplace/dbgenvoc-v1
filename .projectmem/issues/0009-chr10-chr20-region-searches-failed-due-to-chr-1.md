# #0009 chr10/chr20 region searches failed due to chr[1-9XY]+ regex; 12 hand-pasted SQL queries duplicated in results.php

- 2026-12-11T18:17:15Z `issue`: chr10/chr20 region searches failed due to chr[1-9XY]+ regex; 12 hand-pasted SQL queries duplicated in results.php [app/src/search_parser.php]
- 2026-12-11T18:17:15Z `fix`: Fixed chr1-22/X/Y/M regex in app/src/search_parser.php, extracted per-table COUNT/SELECT builder into app/src/search_queries.php, and added tests/parser_test.php (35 checks). [app/src/search_parser.php]
