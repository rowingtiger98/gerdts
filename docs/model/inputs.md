# CCIM DCF Analysis – Inputs (web conversion spec)

Source: `spreadsheets/CCIM DCF Analysis v12.2_2025.04.04 - rjg-2025-06-09l.xlsx`,
tab **Input Sheets** (pages 1–3). The "rjg" copy is the CCIM v12.2 workbook plus a
Capital Accumulation input block (M18, M36:O41) and five extra output tabs
(Capital Accumulation, and "WoF" copies of Cash Flows / Sale / MIP / Capital
Accumulation).

Every evaluation stores these inputs as one JSON document (see the end). The
outputs (Cash Flows, Sale, MIP, IRR Proof, Capital Accumulation, WoF tabs) are
calculated from them and are specced separately.

**Percent units.** The workbook is inconsistent: some percents are typed as plain
numbers (cap rate `8` = 8%, the formulas divide by 100) and others as Excel percents
(`8%` = 0.08). On the web every percent field is typed the same way (`8` means 8%)
and is **stored as the percent number** (`8`). The calculation layer converts. The
"Units" column below records what the workbook expects so the conversion is right.

## 1. Property assumptions (page 1, rows 11–24)

| # | Key | Label | Type / units | Workbook | Notes |
|---|---|---|---|---|---|
| 1 | `name` | Name | text | I11 (`NAME`) | |
| 2 | `location` | Location | text | I12 | |
| 3 | `property_type` | Type of Property | text | I13 | Free text in the workbook; on the web, our property-type list |
| 4 | `purpose` | Purpose of Analysis | text | I14 | |
| 5 | `prepared_by` | Prepared By | text | I15 | Default: the user's name |
| 6 | `hold_years` | Anticipated Holding Period | whole number 1–10 | I16 (`HOLDPERIOD`) | Validation in the workbook allows 0–10; label says 1–10 |
| 7 | `size` | Size (square feet or number of units) | number | I17 (`SIZE`) | Used by every "per SF or per unit" method |
| 8 | `land` | Value of Land | method + amount | F18 / I18 | Methods: see **Basis allocation** |
| 9 | `improvements` | Value of Improvements | method + amount | F19 / I19 | Depreciable basis = Cash Flows D33 |
| 10 | `personal_property` | Value of Personal Property | method + amount | F20 / I20 | Default `Assessed Dollar Amount`, 0. Basis = Cash Flows R32 |
| 11 | `improvements_class` | Useful Life of Improvements | Residential / Non-Residential | F21 → I21 | Residential = 27.5 yrs, Non-Residential = 39 yrs (I21 is calculated) |
| 12 | `personal_property_life` | Useful Life of Personal Property (years) | number | I22 | |
| 13 | `acquisition_price` | Acquisition Price | method + amount | F23 / I23 | Methods: `Capitalization Rate` (I23 is a plain-number %; price = round(Year 1 NOI ÷ rate, nearest 1,000)) or `Actual Dollar Amount` |
| 14 | `acquisition_costs` | Acquisition Costs | method + amount | F24 / I24 | `Percent of Acquisition Price` (plain-number %) or `Actual Dollar Amount` |

**Basis allocation methods** (rows 8–10, workbook Cash Flows D33 / R32):

| Method | Meaning |
|---|---|
| `Percent of Acquisition Basis` | amount is a plain-number % of (price + acquisition costs) |
| `Assessed Dollar Amount` | amount is the assessed value; the share is amount ÷ (land + improvements + personal property assessed) × basis |
| `Actual Dollar Amount` | amount is the dollar value |

## 2. Financing assumptions (page 1, rows 27–34) – 1st and 2nd mortgage

Each row has a value for the 1st mortgage (column I) and the 2nd (column L).

| # | Key | Label | Type / units | Workbook |
|---|---|---|---|---|
| 14 | `loan_amount_method` | Loan Amount – method | see below | F27 |
| 14 | `loans[n].amount` | Loan Amount | $ | I27 / L27 |
| 15 | `loans[n].max_ltv` | Maximum Loan to Value Ratio | Excel % | I28 / L28 |
| 16 | `loans[n].min_dscr` | Minimum Debt Service Coverage Ratio | ratio (e.g. 1.25) | I29 / L29 |
| 17 | `loans[n].rate` | Interest Rate | Excel % | I30 / L30 |
| 18 | `loans[n].amortization_years` | Amortization Period (years) | whole number | I31 / L31 |
| 19 | `loans[n].term_years` | Loan Term (years) | whole number | I32 / L32 |
| 20 | `loans[n].payments_per_year` | Payments Per Year | 1, 2, 3, 4 or 12 | I33 / L33 |
| 21 | `loan_costs_method` + `loans[n].costs` | Loan Costs | `Percent of Loan Amount` (plain-number %) or `Dollar Amount` | F34 / I34 / L34 |

Loan amount methods (Cash Flows D21, **1st mortgage only** – the 2nd mortgage is
always its dollar amount L27):

| Method | 1st mortgage amount |
|---|---|
| `Dollar Amount` | I27 |
| `Loan To Value` | acquisition price × max LTV |
| `Debt Service Coverage Ratio` | PV of (Year 1 NOI ÷ min DSCR) at the loan's rate and amortization, rounded **down** to the nearest 1,000 |
| `Minimum of LTV or DSCR (Rounded Down)` | the smaller of the two above, rounded down to the nearest 1,000 |

## 3. Investor / owner assumptions (page 1, rows 37–41)

| # | Key | Label | Type / units | Workbook |
|---|---|---|---|---|
| 22 | `tax_ordinary` | Ordinary Income Marginal Tax Rate | Excel % | I37 |
| 23 | `tax_capital_gains` | Capital Gains Tax Rate | Excel % | I38 |
| 24 | `tax_recapture` | Cost Recovery Recapture Tax Rate | Excel % | I39 |
| 25 | `disposition_price` | Disposition Price | method + amount | F40 / I40 (`DISPOSITIONPRICE`) |
| 26 | `disposition_cost` | Disposition Cost of Sale | `Percent of Disposition Price` (plain-number %) or `Dollar Amount` | F41 / I41 |

Disposition price methods (Sale D17, always rounded to the nearest 1,000):

| Method | Sale price |
|---|---|
| `Cap Rate` | NOI of the year **after** the holding period ÷ rate (plain-number %) |
| `Annual Growth Rate` | acquisition price grown at the rate (plain-number %) for the holding period |
| `Dollar Amount` | the amount |

## 4. Capital accumulation (rjg addition, page 1, M18 and M36:O41)

| Key | Label | Type / units | Workbook |
|---|---|---|---|
| `capital_to_invest` | Capital to Invest | $ | O18 |
| `reinvest_tiers[0].to` | Tier 1: from $0 to | $ | N38 |
| `reinvest_tiers[0].rate` | Tier 1 reinvestment rate | Excel % | O38 |
| `reinvest_tiers[1].to` | Tier 2: from tier 1 to | $ | N39 |
| `reinvest_tiers[1].rate` | Tier 2 reinvestment rate | Excel % | O39 |
| `reinvest_above_rate` | Above tier 2: reinvestment rate | Excel % | O40 |
| `safe_rate` | Safe Rate | Excel % | N41 |

## 5. Income and vacancy, by year (page 1, rows 44–50)

Columns E–O are years 1–11. Year 11 exists because a cap-rate sale price uses the
NOI of the year after the holding period, so **the form shows years 1 to
hold_years + 1**.

| # | Key | Label | Workbook |
|---|---|---|---|
| 27 | `income.pri` | Potential Rental Income (PRI) | method D45, values E44:O44 |
| 28 | `income.other` | Other Income (Collectable) | method D47, values E46:O46 |
| 29 | `income.vacancy` | Annual Vacancy Rates (% of PRI) | values E50:O50, Excel % per year |

**Year-row methods** (used by income and expenses):

| Method | Year 1 value | Years 2+ values |
|---|---|---|
| `Yr 1 Total Amount & Annual % Changes` | total $ | % change from the prior year (plain-number %) |
| `Yr 1 per SF or per unit & annual % changes` | $ per SF/unit (× size) | % change from the prior year |
| `Total amount per year` | total $ | total $ each year |
| `% of Gross Operating Income` (expenses only) | % of that year's GOI | % of that year's GOI |

PRI allows the first three. Other Income allows only `Yr 1 Total Amount & Annual %
Changes` and `Total amount per year`.

## 6. Operating expenses, by year (pages 2–3, rows 66–104)

`expenses.method` (D66) is one of `Itemized Sum`, `% of Gross Operating Income`,
`Yr 1 total amount & annual % changes`, `Yr 1 per SF or per unit & annual %
changes`, `Total amount per year`.

* Not itemized: one row, **Total Operating Expenses**, values E67:O67, using that method.
* `Itemized Sum`: 19 lines, each with its own year-row method (any of the four)
  and values. Each line's method cell sits on the row **below** its values
  (values row 67, method D68; values 69, method D70; … values 103, method D104).

| Line | Key | Label | Values / method |
|---|---|---|---|
| 1 | `real_estate_taxes` | Real Estate Taxes | 67 / D68 |
| 2 | `personal_property_taxes` | Personal Property Taxes | 69 / D70 |
| 3 | `property_insurance` | Property Insurance | 71 / D72 |
| 4 | `offsite_management` | Off-Site Management | 73 / D74 |
| 5 | `payroll` | Payroll | 75 / D76 |
| 6 | `expenses_benefits` | Expenses/Benefits | 77 / D78 |
| 7 | `taxes_workers_comp` | Taxes/Worker's Compensation | 79 / D80 |
| 8 | `repairs_maintenance` | Repairs & Maintenance | 81 / D82 |
| 9 | `utilities` | Utilities | 83 / D84 |
| 10 | `accounting_legal` | Accounting & Legal | 85 / D86 |
| 11 | `licenses_permits` | Licenses & Permits | 87 / D88 |
| 12 | `advertising` | Advertising | 89 / D90 |
| 13 | `supplies` | Supplies | 91 / D92 |
| 14 | `misc_contract_services` | Miscellaneous Contract Services | 93 / D94 |
| 15 | `reserve_roof` | Reserve for Roof Replacement | 95 / D96 |
| 16 | `reserve_building_parking` | Reserve for Building & Parking Lot | 97 / D98 |
| 17 | `other_1` | Other | 99 / D100 |
| 18 | `other_2` | Other | 101 / D102 |
| 19 | `other_3` | Other | 103 / D104 |

## Decisions (agreed 2026-12-23)

1. **Leading space in an expense method.** D66 lists `" Yr 1 total amount & annual
   % changes"` (leading space) but Cash Flows D87 tests for it without the space, so
   in Excel that choice may give **no operating expenses**. The web version treats it
   as the intended method.
2. **Holding period** is 1–10 (the workbook's validation allows 0).
3. **Only the 1st mortgage** can be sized by LTV/DSCR; the 2nd is always a dollar amount.
4. **The three "Other" expense lines can be renamed** (stored as `label`).
5. **Payments per year** allows 1, 2, 3, 4, 12 as in the workbook.
6. Still needed: one or two filled-in workbooks with their results, to test the
   web calculations against Excel to the dollar.

## Stored method codes

The JSON stores short codes; `includes/model/inputs.php` maps them to the workbook's wording.

| Field | Code → workbook choice |
|---|---|
| land / improvements / personal_property | `pct_basis` Percent of Acquisition Basis · `assessed` Assessed Dollar Amount · `actual` Actual Dollar Amount |
| acquisition_price | `cap_rate` Capitalization Rate · `actual` Actual Dollar Amount |
| acquisition_costs | `pct_price` Percent of Acquisition Price · `actual` Actual Dollar Amount |
| loan_amount_method | `dollar` · `ltv` · `dscr` · `min_ltv_dscr` |
| loan_costs_method | `pct_loan` Percent of Loan Amount · `dollar` Dollar Amount |
| disposition_price | `cap_rate` · `growth` Annual Growth Rate · `dollar` |
| disposition_cost | `pct_price` Percent of Disposition Price · `dollar` |
| year rows | `yr1_pct` Yr 1 total & annual % changes · `yr1_unit_pct` Yr 1 per SF/unit & annual % changes · `per_year` Total amount per year · `pct_goi` % of Gross Operating Income |
| expenses.method | `itemized` Itemized Sum, or any year-row code |

## JSON shape (stored per evaluation, `GD_Evaluations.GD_Inputs`)

Blank fields are `null`. Year arrays always have 11 entries; the form edits the
first hold_years + 1 and leaves the rest alone.

```json
{
  "model": "ccim-dcf-12.2-rjg",
  "completed_steps": [1, 2, 3],
  "property": {
    "name": "", "street": "", "city": "", "state": "", "zip": "",
    "property_type": "retail", "purpose": "", "prepared_by": "",
    "hold_years": 5, "size": 24000,
    "land":              { "method": "pct_basis", "amount": 20 },
    "improvements":      { "method": "pct_basis", "amount": 80 },
    "personal_property": { "method": "assessed",  "amount": 0 },
    "improvements_class": "Non-Residential",
    "personal_property_life": 7,
    "acquisition_price": { "method": "actual",    "amount": 3200000 },
    "acquisition_costs": { "method": "pct_price", "amount": 2 }
  },
  "financing": {
    "loan_amount_method": "min_ltv_dscr",
    "loan_costs_method": "pct_loan",
    "loans": [
      { "amount": null, "max_ltv": 75, "min_dscr": 1.25, "rate": 6.5, "amortization_years": 25,
        "term_years": 10, "payments_per_year": 12, "costs": 1 },
      { "amount": null, "max_ltv": null, "min_dscr": null, "rate": null, "amortization_years": null,
        "term_years": null, "payments_per_year": 12, "costs": null }
    ]
  },
  "investor": {
    "tax_ordinary": 35, "tax_capital_gains": 20, "tax_recapture": 25,
    "disposition_price": { "method": "cap_rate",  "amount": 8 },
    "disposition_cost":  { "method": "pct_price", "amount": 3 }
  },
  "capital_accumulation": {
    "capital_to_invest": 900000,
    "reinvest_tiers": [ { "to": 50000, "rate": 4 }, { "to": 250000, "rate": 6 } ],
    "reinvest_above_rate": 8, "safe_rate": 3
  },
  "income": {
    "pri":     { "method": "yr1_unit_pct", "values": [18.5, 3, 3, 3, 3, 3, null, null, null, null, null] },
    "other":   { "method": "yr1_pct",      "values": [12000, null, null, null, null, null, null, null, null, null, null] },
    "vacancy": [5, 5, 5, 5, 5, 5, null, null, null, null, null]
  },
  "expenses": {
    "method": "itemized",
    "total": { "values": [40, 40, 40, 40, 40, 40, 40, 40, 40, 40, 40] },
    "lines": {
      "real_estate_taxes": { "method": "yr1_pct",  "values": [48000, 2, 2, 2, 2, 2, null, null, null, null, null] },
      "other_1":           { "method": "per_year", "values": [4500, null, null, null, null, null, null, null, null, null, null], "label": "Snow removal" }
    }
  }
}
```
