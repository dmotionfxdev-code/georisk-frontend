<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's validation.value_objects.ValidationMode.
 * Every ValidationRun carries exactly one mode, determining whether it
 * carries a classification MetricSet (confusion matrix, accuracy, F1,
 * ROC/AUC) or a regression RegressionMetricSet (RMSE/MAE/MSE/R²/Adjusted
 * R²) — never both (Wave 7 spec §2: "Automatically render based on
 * backend mode").
 */
enum ValidationMode: string
{
    case Classification = 'CLASSIFICATION';
    case Regression = 'REGRESSION';

    public function label(): string
    {
        return match ($this) {
            self::Classification => 'Classification',
            self::Regression => 'Regression',
        };
    }
}
