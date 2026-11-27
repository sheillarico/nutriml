import os
import secrets
from typing import List, Optional

import pandas as pd
from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field, model_validator

from .forecaster import INDICATORS, MODEL_VERSION, RateForecaster

API_KEY = os.environ["PREDICTOR_API_KEY"]
app = FastAPI(title="NutriML Forecaster")
forecaster = RateForecaster()


def require_key(x_api_key: str = Header(default="")):
    if not secrets.compare_digest(x_api_key, API_KEY):
        raise HTTPException(status_code=401, detail="Invalid API key")


class Row(BaseModel):
    barangay: str
    year: int = Field(ge=2000, le=2100)
    indicator: str
    n: int = Field(ge=0)        # children measured in that barangay and year
    cases: int = Field(ge=0)    # of those, how many had the condition

    @model_validator(mode="after")
    def check(self):
        if self.indicator not in INDICATORS:
            raise ValueError(f"indicator must be one of {INDICATORS}")
        if self.cases > self.n:
            raise ValueError("cases cannot exceed n")
        return self


class ForecastIn(BaseModel):
    rows: List[Row] = Field(min_length=1, max_length=20000)
    target_year: Optional[int] = None


@app.get("/health")
def health():
    return {"status": "ok", "model_version": MODEL_VERSION}


@app.post("/forecast", dependencies=[Depends(require_key)])
def forecast(body: ForecastIn):
    df = pd.DataFrame([r.model_dump() for r in body.rows])
    try:
        return forecaster.forecast(df, body.target_year)
    except ValueError as e:
        raise HTTPException(status_code=422, detail=str(e))
