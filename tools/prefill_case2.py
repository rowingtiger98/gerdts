"""Writes test case 2 (a made-up 12-unit apartment that uses what case 1 does not) into a
copy of the CCIM DCF v12.2 rjg workbook. Usage: python tools/prefill_case2.py SOURCE.xlsx OUT.xlsx"""
import sys, warnings, openpyxl
warnings.filterwarnings("ignore")
wb = openpyxl.load_workbook(sys.argv[1])
ws = wb["Input Sheets"]
Y = "EFGHIJKLMNO"
def years(row, first, rest):
    ws[f"E{row}"] = first
    for col in Y[1:]: ws[f"{col}{row}"] = rest
for ref, v in {
    "I11": "Test case 2 (made up)", "I12": "200 Example Avenue", "I13": "Apartments",
    "I14": "Model test: features case 1 does not use", "I15": "Test", "I16": 7, "I17": 12,
    "F18": "Percent of Acquisition Basis", "I18": 20,
    "F19": "Percent of Acquisition Basis", "I19": 75,
    "F20": "Percent of Acquisition Basis", "I20": 5,
    "F21": "Residential", "I22": 5,
    "F23": "Capitalization Rate", "I23": 6.5,
    "F24": "Percent of Acquisition Price", "I24": 1.5,
    "F27": "Debt Service Coverage Ratio",
    "I29": 1.25, "I30": 0.0625, "I31": 30, "I32": 5, "I33": 12,
    "L27": 50000, "L30": 0.08, "L31": 15, "L32": 10, "L33": 12,
    "F34": "Percent of Loan Amount", "I34": 1, "L34": 1,
    "I37": 0.32, "I38": 0.20, "I39": 0.25,
    "F40": "Cap Rate", "I40": 7,
    "F41": "Dollar Amount", "I41": 45000,
    "O18": 750000, "N38": 25000, "O38": 0.03, "N39": 100000, "O39": 0.05, "O40": 0.07, "N41": 0.02,
    "D45": "Yr 1 per SF or per unit & annual % changes",
    "D47": "Yr 1 total amount & annual % changes",
    "D66": "% of Gross Operating Income",
}.items():
    ws[ref] = v
years(44, 14400, 3)     # rent per unit, +3%/yr
years(46, 6000, 2)      # other income, +2%/yr
years(50, 0.05, 0.05)   # vacancy 5%
years(67, 38, 38)       # total opex 38% of GOI
for tab in ("MIP", "MIP WoF"):
    wb[tab]["E27"] = 0.10
    wb[tab]["L27"] = 0.08
wb.calculation.fullCalcOnLoad = True
wb.save(sys.argv[2])
print("wrote", sys.argv[2])
