# Usage: python tools/prefill_case1.py SOURCE.xlsx OUT.xlsx
"""Writes a copy of the CCIM DCF v12.2 rjg workbook with the case 1 inputs
filled in, translated to v12.2's units (some percents are plain numbers, some are
Excel percents - see docs/model/inputs.md). Excel recalculates it on open."""
import sys, warnings, openpyxl
warnings.filterwarnings("ignore")
src, dst = sys.argv[1], sys.argv[2]
wb = openpyxl.load_workbook(src)
ws = wb["Input Sheets"]
Y = "EFGHIJKLMNO"   # years 1..11

def years(row, first, rest):
    ws[f"E{row}"] = first
    for col in Y[1:]:
        ws[f"{col}{row}"] = rest

cells = {
    # Property assumptions
    "I11": "Test case 1", "I12": "100 Example Street", "I13": "Condo",
    "I14": "Model test: a March 2025 CCIM condo report re-entered in v12.2",
    "I15": "Test", "I16": 5, "I17": 912,
    "F18": "Assessed Dollar Amount", "I18": 112329,      # as in the original report
    "F19": "Assessed Dollar Amount", "I19": 273473,
    "F20": "Assessed Dollar Amount", "I20": 0,
    "F21": "Residential",                                # -> I21 = 27.5
    "F23": "Actual Dollar Amount", "I23": 350000,
    "F24": "Actual Dollar Amount", "I24": 5000,
    # Financing (1st mortgage only)
    "F27": "Minimum of LTV or DSCR (Rounded Down)",
    "I28": 0.70, "I29": 1.2, "I30": 0.07, "I31": 20, "I32": 5, "I33": 12,
    "F34": "Percent of Loan Amount", "I34": 1,           # plain-number percent (formula /100)
    # Investor
    "I37": 0.37, "I38": 0.20, "I39": 0.25,
    "F40": "Annual Growth Rate", "I40": 8,               # plain-number percent
    "F41": "Percent of Disposition Price", "I41": 7,     # plain-number percent
    # Income
    "D45": "Yr 1 Total Amount & Annual % Changes",
    # Operating expenses: itemized
    "D66": "Itemized Sum",
    "D68": "Yr 1 total amount & annual % changes",       # Real estate taxes (values row 67)
    "D72": "Yr 1 total amount & annual % changes",       # Property insurance (row 71)
    "D74": "% of Gross Operating Income",                # Off-site management (row 73)
    "D82": "Yr 1 total amount & annual % changes",       # Repairs & maintenance (row 81)
    "D90": "Total amount per year",                      # Advertising (row 89)
}
for ref, v in cells.items():
    ws[ref] = v

years(44, 18000, 2.5)     # PRI: $18,000 (=1500*12), +2.5%/yr (plain-number percent)
years(50, 0.02, 0.02)     # vacancy 2% (Excel percent)
years(67, 2395, 2)        # real estate taxes, +2%/yr
years(71, 1000, 3)        # insurance, +3%/yr
years(73, 8, 8)           # management, 8% of GOI (plain-number percent)
years(81, 1000, 3)        # repairs, +3%/yr
years(89, 100, 100)       # advertising, $100 every year

wb.calculation.fullCalcOnLoad = True
wb.save(dst)
print("wrote", dst)
