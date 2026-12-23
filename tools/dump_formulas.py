"""Prints a workbook tab row by row: the label, then the formulas in the chosen columns.
Usage: python tools/dump_formulas.py WORKBOOK.xlsx "Cash Flows" D,E 60-102"""
import sys, openpyxl, warnings, re
warnings.filterwarnings("ignore")
wb = openpyxl.load_workbook(sys.argv[1])
ws = wb[sys.argv[2]]
cols = sys.argv[3].split(',')
r0, r1 = map(int, sys.argv[4].split('-'))
for r in range(r0, r1 + 1):
    labels = [str(ws.cell(r, c).value).strip() for c in range(1, 4) if isinstance(ws.cell(r, c).value, str) and not str(ws.cell(r, c).value).startswith('=')]
    parts = []
    for col in cols:
        v = ws[f"{col}{r}"].value
        if v is not None:
            parts.append(f"{col}: {re.sub(r'\s+', ' ', str(v))}")
    if labels or parts:
        print(f"{r:3d} {' | '.join(labels)[:60]}")
        for p in parts: print("      " + p[:600])
