# CCIM DCF model — calculations

`includes/model/calc.php` reproduces the result tabs of *CCIM DCF Analysis v12.2 (rjg)*:
Cash Flows, Sale, MIP and Capital Accumulation, plus their "WoF" (without financing)
copies, which are the same model with the mortgage block left blank. Each block in the
code names the workbook rows it follows. Excel's PV, PMT, FV, NPV, IRR and rounding are in
`includes/model/excel.php`.

Results are calculated when the page is viewed, from the stored inputs; nothing is saved.
They show once steps 1–6 are saved. Step 7 (capital accumulation) is optional.

## Testing against Excel

```
php tests/run_model_tests.php
```

Each case in `tests/fixtures/` is an inputs file (our JSON) and an expected file, pulled
from a copy of the workbook with the same inputs, recalculated and saved in Excel. Every
line of every year must match to the cent, and every ratio to 1e-6.

| Case | What it covers | Status |
|---|---|---|
| case1 | A condo from a March 2025 CCIM report: itemized expenses, min of LTV/DSCR loan, growth-rate sale, no 2nd mortgage | matches |
| case2 | Made up: per-unit rent, other income, % of GOI expenses, cap-rate price, DSCR loan due before the sale, 2nd mortgage, personal property, cap-rate sale, NPV rates, capital accumulation | matches (both cases: 2,728 checks) |

To add a case, fill in a copy of the workbook with `tools/prefill_<case>.py` and have it opened
and saved in Excel. Then pull the results with `tools/extract_results.py` into
`<case>_expected.json`. The steps are in `CLAUDE.md`.

## Workbook quirks

These are kept (unless marked fixed) so the site matches the workbook. Each is marked
`WORKBOOK QUIRK` in the code. They need a decision from CCIM before they are corrected.

1. **2nd mortgage payments are added to cash flow** (Cash Flows row 99). The formula
   subtracts the 1st mortgage's debt service but adds the 2nd's:
   `=-(1st)+(2nd)+(balloon 1)+(balloon 2)`. It looks like the intent was `-(1st + 2nd + …)`.
2. **A loan that comes due before the sale adds its balance to cash flow** (same formula).
   The balloon payment should be subtracted. With a 5-year loan on a 7-year hold, year 5
   cash flow goes up by the full loan balance. This affects IRR, NPV, cash-on-cash and DSCR.
3. **Personal property cost recovery** (row 92) is taken in year 1 only, using the
   11.5-month factor, and is *added* to taxable income instead of subtracted. Later years
   point at empty cells.
4. **An expense method with a leading space.** The total-expense dropdown (Input Sheets D66)
   lists `" Yr 1 total amount & annual % changes"` with a leading space, which row 87's
   formula never matches, so that choice gives no operating expenses. *Fixed here*: it
   works as intended.
5. **Capital accumulation, real estate value** (Capital Accumulation N39 = R30) reads the
   year-5 value, so it is 0 for any other holding period, and so are the totals built on it.
   *Fixed here*: it uses the holding-period year.
6. Smaller things that match the workbook: the 1st-year and sale-year cost recovery both
   use the 11.5-month factor. Interest after the holding period is 0. Loan to value uses a
   value at the acquisition cap rate. Debt coverage includes any balloon in the year it's paid.

## Units

All percent inputs are stored as percent numbers (8 = 8%) and divided by 100 in the
model. The workbook mixes typed percents (`8`) and Excel percents (`8%`); the prefill
tools convert, so the workbook copies match.
