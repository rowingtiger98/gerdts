# Gerdts — notes for Claude

A PHP 8 / MySQL site for property investment analysis, built for the CCIM Institute
(James Gerdts is the CCIM contact). It runs on Bluehost at https://kirbypark.net/gerdts.
See `README.md` for the layout and `docs/model/` for the CCIM DCF model.

## Working rules

- **Commit and push only when asked.** Work on a branch; `main` is what's on the server.
- **Never commit `config.php`** (real database password) **or `spreadsheets/`** (CCIM
  workbooks and the filled-in test copies). Both are git-ignored; check before committing.
- **Deploying is manual.** The owner uploads changed files by FTP and runs new
  `sql/NNN_*.sql` migrations in phpMyAdmin, in order. When work is ready, give a list of files
  to upload, files to delete, and SQL to run. Never upload `tests/`, `tools/`, `docs/`,
  `sql/` or `README.md`.
- No build step and no dependencies: plain PHP with PDO, plain CSS and JS. Every page starts
  with `require_once __DIR__ . '/includes/bootstrap.php'`.
- Show the CCIM copyright notice (`CCIM_NOTICE`) on evaluation pages.
- Keep real people's names and addresses out of the repo; test cases use placeholders.

## The CCIM DCF model

- Inputs: `includes/model/inputs.php`, stored as JSON in `GD_Evaluations.GD_Inputs`.
  Percents are stored as percent numbers (8 = 8%). Spec: `docs/model/inputs.md`.
- Calculations: `includes/model/calc.php` (+ `excel.php`), worked out when the page is
  viewed, following the workbook formula by formula. Results display:
  `includes/model/results.php`. Notes: `docs/model/calculations.md`.
- **After any change to the model, run `php tests/run_model_tests.php`.** It must report
  0 failures; every number is checked against Excel to the cent.
- **Workbook quirks are copied on purpose** (marked `WORKBOOK QUIRK` in `calc.php`): 2nd
  mortgage payments added to cash flow, a balloon before the sale added, and personal
  property depreciation positive and year-1 only. Don't fix them until CCIM (James) decides;
  the fix will make the site differ from the spreadsheet, so the tests need updating then.

## Adding a test case

There is no Excel or LibreOffice on this machine, so a person has to recalculate the workbook.

1. Write a `tools/prefill_<case>.py` (copy an existing one) that fills a copy of
   `spreadsheets/CCIM DCF Analysis v12.2_2025.04.04 - rjg-2025-06-09l.xlsx`. Mind the
   workbook's units: some percents are typed as plain numbers, others as Excel percents.
2. Ask the owner to open the copy in Excel, save it, and say when it's done.
3. `python tools/extract_results.py <saved copy> tests/fixtures/<case>_expected.json`
4. Write `tests/fixtures/<case>_inputs.json` with the same inputs, then run the tests.

The tools need Python with `openpyxl` (`pip install openpyxl`, in a virtualenv).
`tools/dump_formulas.py` prints a tab's formulas row by row, which helps when reading the workbook.

## Local testing

`php -S localhost:8765` from a copy of the site, with `config.php` pointing at a local
database. Never use real account passwords locally; test accounts only.
