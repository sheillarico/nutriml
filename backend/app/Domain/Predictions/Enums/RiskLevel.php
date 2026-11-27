<?php

namespace App\Domain\Predictions\Enums;

enum RiskLevel: string
{
    case High   = 'high';
    case Medium = 'medium';
    case Low    = 'low';

    public static function fromProbability(float $pUnderweight): self
    {
        $high   = (float) config('services.predictor.risk_high', 0.50);
        $medium = (float) config('services.predictor.risk_medium', 0.25);

        return match (true) {
            $pUnderweight >= $high   => self::High,
            $pUnderweight >= $medium => self::Medium,
            default                  => self::Low,
        };
    }
}
