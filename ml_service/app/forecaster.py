"""
Barangay- and municipality-level malnutrition rate forecaster.

Input  : yearly counts per barangay and indicator (n children measured, cases).
Output : next-year predicted rate per barangay and for the whole municipality,
         each with an interval, plus the backtest that justifies the method used.

Rates are fractions (0.123 = 12.3%). The forecaster is stateless: it is cheap to
refit on every call, so there are no model files to train, save or version.

Candidate methods (all use only the two most recent years):
  last                  next year = last year's rate
  shrunk_last           last year's rate pulled toward the municipality rate
                        (more for barangays with few children measured)
  last_scaled_by_trend  last year's rate x the municipality-wide relative change seen last year

The method used per indicator is the one with the lowest error in a rolling-origin
backtest (forecast year t from data < t, compare with what really happened).
Simple methods are preferred unless a candidate is clearly better.
"""
from __future__ import annotations

import numpy as np
import pandas as pd

MODEL_VERSION = "rate-forecast-v1"
INDICATORS = ("underweight", "stunting", "wasting", "overweight", "any")


def _m_last(p1, n1, m1, m2, k0):
    return p1


def _m_shrunk(p1, n1, m1, m2, k0):
    w = n1 / (n1 + k0)
    return w * p1 + (1 - w) * m1


def _m_trend(p1, n1, m1, m2, k0):
    # Scale by the municipality's relative change, so a small rate stays positive
    # (an additive change would push low-rate barangays below zero).
    ratio = 1.0 if (np.isnan(m2) or m2 <= 0) else (m1 / m2)
    return (p1 * ratio).clip(0, 1)


METHODS = {"last": _m_last, "shrunk_last": _m_shrunk, "last_scaled_by_trend": _m_trend}


class RateForecaster:
    def __init__(self, min_n: int = 30, shrink_k: float = 60.0, backtest_years: int = 4,
                 coverage: float = 0.8, min_gain: float = 0.001):
        self.min_n = min_n                  # fewer children than this = "low data"
        self.shrink_k = shrink_k
        self.backtest_years = backtest_years
        self.coverage = coverage
        self.min_gain = min_gain            # a method must beat "last" by >= 0.1 percentage point

    # ------------------------------------------------------------------ public
    def forecast(self, data: pd.DataFrame, target_year: int | None = None) -> dict:
        data = self._validate(data)
        last_year = int(data["year"].max())
        target = last_year + 1
        if target_year is not None and target_year != target:
            raise ValueError(f"Only the year after the latest data year ({target}) can be forecast.")

        result: dict = {"model_version": MODEL_VERSION, "target_year": target,
                        "data_years": sorted(int(y) for y in data["year"].unique()),
                        "indicators": {}, "warnings": []}

        for ind in INDICATORS:
            sub = data[data["indicator"] == ind]
            if sub.empty:
                continue
            g = (sub.groupby(["barangay", "year"])[["cases", "n"]].sum().reset_index()
                    .rename(columns={"barangay": "b", "year": "y", "cases": "k"}))
            out = self._one_indicator(g, last_year)
            result["indicators"][ind] = out
            jump = out["municipality"]["last_year_change"]
            if jump is not None and abs(jump) >= 0.05:
                result["warnings"].append(
                    f"{ind}: the municipality rate changed by {jump * 100:+.1f} points in {last_year}. "
                    "Forecasts are less reliable after a level shift like this."
                )
        return result

    # ------------------------------------------------------------------ internals
    @staticmethod
    def _validate(data: pd.DataFrame) -> pd.DataFrame:
        need = {"barangay", "year", "indicator", "n", "cases"}
        if not need.issubset(data.columns):
            raise ValueError(f"Missing columns: {sorted(need - set(data.columns))}")
        d = data.copy()
        d["year"] = d["year"].astype(int)
        d["n"] = d["n"].astype(float)
        d["cases"] = d["cases"].astype(float)
        if (d["cases"] > d["n"]).any() or (d["n"] < 0).any() or (d["cases"] < 0).any():
            raise ValueError("Counts must satisfy 0 <= cases <= n.")
        return d

    def _predict(self, method: str, g: pd.DataFrame, t: int):
        prev = g[g["y"] == t - 1].set_index("b")
        prev = prev[prev["n"] > 0]
        p1, n1 = prev["k"] / prev["n"], prev["n"]
        m1 = prev["k"].sum() / prev["n"].sum()
        p2 = g[g["y"] == t - 2]
        m2 = p2["k"].sum() / p2["n"].sum() if len(p2) and p2["n"].sum() > 0 else np.nan
        return METHODS[method](p1, n1, m1, m2, self.shrink_k), n1, m1

    def _backtest(self, g: pd.DataFrame, last_year: int) -> dict:
        years = sorted(g["y"].unique())
        targets = [t for t in years if (t - 1) in years][-self.backtest_years:]
        report = {m: {"abs_errors": [], "mae_by_year": {}, "muni_error_by_year": {}} for m in METHODS}

        for t in targets:
            actual = g[g["y"] == t].set_index("b")
            muni_actual = actual["k"].sum() / actual["n"].sum()
            for m in METHODS:
                pred, n1, _ = self._predict(m, g, t)
                common = [b for b in pred.index
                          if b in actual.index and actual.loc[b, "n"] >= self.min_n and n1[b] >= self.min_n]
                if not common:
                    continue
                err = (pred[common] - actual.loc[common, "k"] / actual.loc[common, "n"]).abs()
                report[m]["abs_errors"].extend(err.tolist())
                report[m]["mae_by_year"][int(t)] = float(err.mean())
                muni_pred = float((pred * n1).sum() / n1.sum())
                report[m]["muni_error_by_year"][int(t)] = abs(muni_pred - float(muni_actual))
        return report

    def _choose(self, report: dict) -> str:
        maes = {m: float(np.mean(list(r["mae_by_year"].values()))) for m, r in report.items() if r["mae_by_year"]}
        if not maes:
            return "last"
        best = min(maes, key=maes.get)
        base = maes.get("last", maes[best])
        return best if (base - maes[best]) >= self.min_gain else "last"

    def _one_indicator(self, g: pd.DataFrame, last_year: int) -> dict:
        report = self._backtest(g, last_year)
        method = self._choose(report)
        t = last_year + 1

        pred, n1, m1 = self._predict(method, g, t)
        shrunk, _, _ = self._predict("shrunk_last", g, t)
        low = n1 < self.min_n
        pred = pred.where(~low, shrunk)                      # small barangays: always shrink

        muni_rate = float((pred * n1).sum() / n1.sum())
        total_n = float(n1.sum())

        errs = np.array(report[method]["abs_errors"])
        half = float(np.quantile(errs, self.coverage)) if len(errs) else 0.10
        muni_errs = list(report[method]["muni_error_by_year"].values())
        half_muni = max(max(muni_errs) if muni_errs else 0.0,
                        1.28 * np.sqrt(max(muni_rate * (1 - muni_rate), 1e-9) / total_n))

        maes = {m: (float(np.mean(list(r["mae_by_year"].values()))) if r["mae_by_year"] else None)
                for m, r in report.items()}
        base = maes.get("last")
        skill = (1 - maes[method] / base) if (base and maes[method] is not None) else None

        prev_year_tbl = g[g["y"] == last_year - 1]
        change = None
        if len(prev_year_tbl) and prev_year_tbl["n"].sum() > 0:
            change = float(m1 - prev_year_tbl["k"].sum() / prev_year_tbl["n"].sum())

        all_b = sorted(g["b"].unique())
        rows = []
        for b in all_b:
            if b in pred.index:
                rows.append({"barangay": b, "predicted_rate": float(pred[b]),
                             "lower": float(max(pred[b] - half, 0)), "upper": float(min(pred[b] + half, 1)),
                             "last_year_rate": float(g[(g.b == b) & (g.y == last_year)].eval("k / n").iloc[0]),
                             "n_last_year": int(n1[b]), "low_data": bool(low[b])})
            else:  # no children measured in the latest year
                rows.append({"barangay": b, "predicted_rate": muni_rate,
                             "lower": float(max(muni_rate - 2 * half, 0)), "upper": float(min(muni_rate + 2 * half, 1)),
                             "last_year_rate": None, "n_last_year": 0, "low_data": True})
        return {
            "method": method,
            "backtest": {
                "years": sorted({y for r in report.values() for y in r["mae_by_year"]}),
                "mae_by_method": maes,
                "mae_by_year": {m: r["mae_by_year"] for m, r in report.items()},
                "municipality_error_by_year": {m: r["muni_error_by_year"] for m, r in report.items()},
                "baseline": "last",
                "skill_vs_last": skill,
                "interval_coverage": self.coverage,
            },
            "municipality": {"predicted_rate": muni_rate, "lower": max(muni_rate - half_muni, 0.0),
                             "upper": min(muni_rate + half_muni, 1.0), "n_last_year": int(total_n),
                             "last_year_rate": float(m1), "last_year_change": change},
            "barangays": rows,
        }
