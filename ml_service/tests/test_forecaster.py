import pandas as pd
import pytest

from app.forecaster import RateForecaster


def make(rows):
    return pd.DataFrame(rows, columns=["barangay", "year", "indicator", "n", "cases"])


def sample():
    rows = []
    for year, (a, b) in {2022: (10, 20), 2023: (12, 22), 2024: (11, 21)}.items():
        rows += [("A", year, "any", 100, a), ("B", year, "any", 100, b)]
    return make(rows)


def test_forecast_shape_and_bounds():
    res = RateForecaster(min_n=30).forecast(sample())
    assert res["target_year"] == 2025
    out = res["indicators"]["any"]
    assert {r["barangay"] for r in out["barangays"]} == {"A", "B"}
    for r in out["barangays"]:
        assert 0 <= r["lower"] <= r["predicted_rate"] <= r["upper"] <= 1


def test_municipality_is_weighted_mean_of_barangays():
    out = RateForecaster(min_n=30).forecast(sample())["indicators"]["any"]
    rates = [r["predicted_rate"] for r in out["barangays"]]   # equal n here
    assert out["municipality"]["predicted_rate"] == pytest.approx(sum(rates) / 2)


def test_small_barangay_is_flagged_and_shrunk():
    rows = [("A", 2023, "any", 100, 10), ("B", 2023, "any", 100, 30),
            ("A", 2024, "any", 100, 10), ("B", 2024, "any", 5, 5)]
    out = RateForecaster(min_n=30).forecast(make(rows))["indicators"]["any"]
    b = next(r for r in out["barangays"] if r["barangay"] == "B")
    assert b["low_data"] and b["predicted_rate"] < 1.0


def test_rejects_cases_above_n():
    with pytest.raises(ValueError):
        RateForecaster().forecast(make([("A", 2024, "any", 10, 11)]))


def test_wrong_target_year_rejected():
    with pytest.raises(ValueError):
        RateForecaster().forecast(sample(), target_year=2030)
