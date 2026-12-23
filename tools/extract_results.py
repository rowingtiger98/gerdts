"""Pulls the computed results out of a saved, Excel-recalculated CCIM DCF v12.2
workbook into the JSON shape tests/run_model_tests.php compares against.
Usage: python tools/extract_results.py SAVED.xlsx tests/fixtures/NAME_expected.json"""
import sys, json, openpyxl, warnings
warnings.filterwarnings("ignore")
wb = openpyxl.load_workbook(sys.argv[1], data_only=True)
YC = "DEFGHIJKLMN"   # years 1..11 on Cash Flows / Sale
MC = "GHIJKLMNOP"    # years 1..10 on MIP measures

def yrs(ws, row, cols=YC):
    return [round(float(ws[f"{c}{row}"].value or 0), 6) for c in cols]

def tabs(cf, sale, mip):
    out = {
        "acquisition": {k: cf[c].value for k, c in
                        [("price", "K10"), ("costs", "K11"), ("loan_costs", "K12"), ("loans", "K13"), ("equity", "K14")]},
        "loans": [{k: cf[f"{col}{r}"].value or 0 for k, r in
                   [("amount", 21), ("payment", 26), ("annual_debt_service", 27), ("costs", 28)]} for col in "DF"],
        "basis": {"improvements": cf["D33"].value, "total": cf["D45"].value},
        "cash_flows": {k: yrs(cf, r) for k, r in [
            ("pri", 63), ("vacancy", 64), ("eri", 65), ("other_income", 66), ("goi", 67),
            ("opex", 87), ("noi", 88), ("interest_1", 89), ("interest_2", 90), ("cost_recovery", 91),
            ("cost_recovery_pp", 92), ("loan_cost_amort", 93), ("taxable_income", 94), ("tax", 95),
            ("debt_service", 99), ("cfbt", 100), ("cfat", 102)]},
        "expense_lines": {str(r): yrs(cf, r) for r in range(68, 87)},
        "sale": {k: yrs(sale, r) for k, r in [
            ("balance_1", 11), ("balance_2", 12), ("balance", 13), ("price", 17), ("cost_recovery", 23),
            ("adjusted_basis", 25), ("cost_of_sale", 29), ("gain", 31), ("recapture", 32), ("capital_gain", 34),
            ("unamortized_loan_costs", 37), ("proceeds_bt", 46), ("tax_ordinary", 47), ("tax_recapture", 48),
            ("tax_capital_gain", 49), ("proceeds_at", 50)]},
    }
    if mip is not None:
        out["mip"] = {
            "irr_bt": mip["E25"].value, "irr_at": mip["L25"].value,
            "npv_bt": mip["G27"].value, "npv_at": mip["N27"].value,
            "acq_cap_rate": mip["G39"].value, "grm": mip["G40"].value, "effective_tax_rate": mip["G41"].value,
            **{k: yrs(mip, r, MC) for k, r in [("value", 32), ("loan_balance", 33), ("ltv", 34), ("dscr", 35),
                                                ("roa", 36), ("coc_bt", 37), ("coc_at", 38)]},
        }
    return out

def capital(ca):
    hold = int(ca["K11"].value or 0)
    if ca["D38"].value in (None, "", "Enter Values Above"):
        return None
    return {"irr": ca["D38"].value, "cgr": ca["R38"].value,
            "re_invested": ca["I39"].value, "re_value": ca[f"R{25 + hold}"].value,
            "ext_invested": ca["I40"].value, "ext_rate": ca["L40"].value, "ext_value": ca["N40"].value,
            "workbook_total_value": ca["N41"].value, "workbook_total_rate": ca["L41"].value,
            "accumulated": [round(float(ca[f"AC{25 + t}"].value or 0), 6) for t in range(11)]}

result = {"source": "CCIM DCF Analysis v12.2 rjg, recalculated in Excel",
          "financed": tabs(wb["Cash Flows"], wb["Sale"], wb["MIP"]),
          "unfinanced": tabs(wb["Cash Flows WoF"], wb["Sale WoF"], wb["MIP WoF"])}
result["financed"]["capital"] = capital(wb["Capital Accumulation"])
result["unfinanced"]["capital"] = capital(wb["Capital Accumulation WoF"])
json.dump(result, open(sys.argv[2], "w"), indent=1)
print(json.dumps(result["financed"]["mip"], indent=None)[:600])
print("WoF irr:", result["unfinanced"]["mip"]["irr_bt"], result["unfinanced"]["mip"]["irr_at"])
