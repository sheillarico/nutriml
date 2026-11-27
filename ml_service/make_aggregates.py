"""
Turn the raw CSV into the yearly counts the forecaster needs.

  python make_aggregates.py MNDataset_Final.csv aggregates.csv

Uses the same 29 barangays and address rules as the Laravel AddressParser, so you can
test forecasting without the website. Statuses come straight from the CSV columns.
"""
import re
import sys

import numpy as np
import pandas as pd

BARANGAYS = ["Adiangao", "Bagacay", "Bahay", "Boclod", "Calalahan", "Calawit", "Camagong", "Catalotoan",
             "Danlog", "Del Carmen", "Dolo", "Kinalansan", "Mampirao", "Manzana", "Minoro", "Palale",
             "Ponglon", "Pugay", "Sabang", "Salogon", "San Antonio", "San Juan", "San Vicente",
             "Santa Cruz", "Soledad", "Tagas", "Tambangan", "Telegrafo", "Tominawog"]


def _norm(s: str) -> str:
    s = s.lower().replace("sta.", "santa").replace("sta ", "santa ")
    return re.sub(r"\s+", " ", re.sub(r"[^a-z0-9 ]", " ", s)).strip()


_PATTERNS = [(b, re.compile(r"\b" + re.escape(_norm(b)) + r"\b"))
             for b in sorted(BARANGAYS, key=len, reverse=True)]


def parse_barangay(raw) -> str | None:
    text = _norm(str(raw))
    return next((b for b, p in _PATTERNS if p.search(text)), None)


def main(src: str, dst: str):
    df = pd.read_csv(src, dtype=str)
    df["barangay"] = df["ADDRESS OR LOCATION OF CHILD'S RESIDENCE"].map(parse_barangay)

    d = pd.to_datetime(df["DATE MEASURED"], format="%b-%d-%Y", errors="coerce")
    d = d.fillna(pd.to_datetime(df["DATE MEASURED"], format="%b-%d-%y", errors="coerce"))
    df["year"] = d.dt.year

    w = df["Weight for Age Status"].str.strip()
    h = df["Length/ Height for Age Status"].str.strip()
    l = df["Weight for Length/ Height Status"].str.strip()
    vw, vh, vl = (w.isin(["N", "MUW", "SUW"]), h.isin(["N", "MSt", "SSt", "T"]),
                  l.isin(["N", "MW/MAM", "SW/SAM", "OW", "Ob"]))

    df["underweight"] = np.where(vw, w.isin(["MUW", "SUW"]), np.nan)
    df["stunting"] = np.where(vh, h.isin(["MSt", "SSt"]), np.nan)
    df["wasting"] = np.where(vl, l.isin(["MW/MAM", "SW/SAM"]), np.nan)
    df["overweight"] = np.where(vl, l.isin(["OW", "Ob"]), np.nan)
    df["any"] = np.where(vw & vh & vl,
                         (df["underweight"].fillna(0) + df["stunting"].fillna(0) + df["wasting"].fillna(0)) > 0,
                         np.nan)

    df = df[df["barangay"].notna() & df["year"].notna()]
    parts = []
    for ind in ["underweight", "stunting", "wasting", "overweight", "any"]:
        s = df.dropna(subset=[ind]).groupby(["barangay", "year"])[ind].agg(["count", "sum"]).reset_index()
        s.columns = ["barangay", "year", "n", "cases"]
        s["indicator"] = ind
        parts.append(s)
    out = pd.concat(parts)
    out["year"] = out["year"].astype(int)
    out[["n", "cases"]] = out[["n", "cases"]].astype(int)
    out[["barangay", "year", "indicator", "n", "cases"]].to_csv(dst, index=False)
    print(f"Wrote {len(out)} rows to {dst}")


if __name__ == "__main__":
    main(*sys.argv[1:3])
