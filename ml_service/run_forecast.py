"""
  python run_forecast.py aggregates.csv            -> prints a summary, writes forecast.json
"""
import json
import sys

import pandas as pd

from app.forecaster import RateForecaster

data = pd.read_csv(sys.argv[1])
res = RateForecaster().forecast(data)
json.dump(res, open("forecast.json", "w"), indent=2)

print(f"Forecast for {res['target_year']}  (data years: {res['data_years']})\n")
print(f"{'indicator':<12}{'method':<22}{'last yr':>8}{'forecast':>10}{'range':>16}{'backtest MAE':>14}{'vs last-yr':>12}")
for ind, r in res["indicators"].items():
    m, bt = r["municipality"], r["backtest"]
    mae = bt["mae_by_method"][r["method"]]
    skill = bt["skill_vs_last"]
    print(f"{ind:<12}{r['method']:<22}{m['last_year_rate']*100:>7.1f}%{m['predicted_rate']*100:>9.1f}%"
          f"{f'{m['lower']*100:.1f}-{m['upper']*100:.1f}%':>16}{mae*100:>12.1f} pt{(f'{skill*100:+.0f}%' if skill is not None else 'n/a'):>12}")
for w in res["warnings"]:
    print("WARNING:", w)
