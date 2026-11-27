"""
Train + evaluate + save a new model version.

  python train.py --data MNDataset_Final.csv --refit-all

Writes artifacts/<version>/ (models + metrics.json) and points artifacts/CURRENT at it.
Restart (or POST /reload on) the API afterwards to serve the new version.
"""
import argparse
import json
import logging
from datetime import datetime, timezone
from pathlib import Path

import numpy as np

from app.predictor import ChildMalnutritionPredictor

logging.basicConfig(level=logging.INFO)


def _json_default(o):
    if isinstance(o, (np.integer,)):
        return int(o)
    if isinstance(o, (np.floating,)):
        return float(o)
    if isinstance(o, np.ndarray):
        return o.tolist()
    raise TypeError(type(o))


def prepare(p, df_raw):
    df = p.preprocess_data(df_raw, fit_labels=True)
    df = p.handle_missing_dates(df)
    return p.feature_engineering(df)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--data", required=True, help="CSV with the original dataset columns")
    ap.add_argument("--artifacts", default="artifacts")
    ap.add_argument("--train-cutoff", type=int, default=2023)
    ap.add_argument("--val-year", type=int, default=2024)
    ap.add_argument("--test-year", type=int, default=2025)
    ap.add_argument("--max-age-months", type=int, default=60)
    ap.add_argument("--seq-len", type=int, default=5)
    ap.add_argument("--seed", type=int, default=42)
    ap.add_argument("--refit-all", action="store_true",
                    help="After evaluating, refit on ALL years and serve that model "
                         "(the reported metrics still come from the held-out evaluation run)")
    args = ap.parse_args()

    p = ChildMalnutritionPredictor(args.train_cutoff, args.val_year, args.test_year,
                                   args.max_age_months, args.seq_len, args.seed)
    df = prepare(p, p.load_data(args.data))
    p.fit(df)

    metrics = {
        "model_version": datetime.now(timezone.utc).strftime("v%Y%m%d-%H%M%S"),
        "trained_at": datetime.now(timezone.utc).isoformat(),
        "target": "Weight for Age Status (next visit)",
        "config": {"train_cutoff_year": args.train_cutoff, "validation_year": args.val_year,
                   "test_year": args.test_year, "sequence_length": args.seq_len,
                   "max_age_months": args.max_age_months, "refit_on_all_data": args.refit_all},
        "train_samples": int(len(p.train_samples.y)),
        "validation": p.evaluate(p.predict_validation()),
        "test": p.evaluate(p.predict_test()),
    }

    serving = p
    if args.refit_all:
        last_year = int(df["record_year"].max())
        serving = ChildMalnutritionPredictor(last_year, last_year + 1, last_year + 2,
                                             args.max_age_months, args.seq_len, args.seed)
        serving.target_mapping, serving.reverse_mapping = p.target_mapping, p.reverse_mapping
        serving.fit(df)  # train mask now covers every year

    out = Path(args.artifacts) / metrics["model_version"]
    serving.save(out)
    (out / "metrics.json").write_text(json.dumps(metrics, indent=2, default=_json_default))
    (Path(args.artifacts) / "CURRENT").write_text(metrics["model_version"])
    print(f"Saved {out}")
    for split in ("validation", "test"):
        m = metrics[split]
        if m:
            print(f"{split}: acc={m['accuracy']:.3f} f1={m['weighted_f1']:.3f} "
                  f"baseline(persistence)={m['baseline_persistence_accuracy']:.3f}")


if __name__ == "__main__":
    main()