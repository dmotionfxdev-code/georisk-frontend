<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's MetricSetResponse (validation/interface/schemas.py) — Classification mode's metrics. */
final readonly class MetricSetDto implements Wireable
{
    /** @param  list<RocPointDto>  $rocPoints */
    public function __construct(
        public ConfusionMatrixDto $confusionMatrix,
        public int $sampleSize,
        public ?float $overallAccuracy,
        public ?float $precision,
        public ?float $recall,
        public ?float $specificity,
        public ?float $f1Score,
        public ?float $kappa,
        public ?float $auc,
        public ?float $optimalThreshold,
        public array $rocPoints,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            confusionMatrix: ConfusionMatrixDto::fromArray($data['confusion_matrix']),
            sampleSize: $data['sample_size'],
            overallAccuracy: $data['overall_accuracy'] !== null ? (float) $data['overall_accuracy'] : null,
            precision: $data['precision'] !== null ? (float) $data['precision'] : null,
            recall: $data['recall'] !== null ? (float) $data['recall'] : null,
            specificity: $data['specificity'] !== null ? (float) $data['specificity'] : null,
            f1Score: $data['f1_score'] !== null ? (float) $data['f1_score'] : null,
            kappa: $data['kappa'] !== null ? (float) $data['kappa'] : null,
            auc: $data['auc'] !== null ? (float) $data['auc'] : null,
            optimalThreshold: $data['optimal_threshold'] !== null ? (float) $data['optimal_threshold'] : null,
            rocPoints: array_map(RocPointDto::fromArray(...), $data['roc_points']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'confusion_matrix' => $this->confusionMatrix->toLivewire(),
            'sample_size' => $this->sampleSize,
            'overall_accuracy' => $this->overallAccuracy,
            'precision' => $this->precision,
            'recall' => $this->recall,
            'specificity' => $this->specificity,
            'f1_score' => $this->f1Score,
            'kappa' => $this->kappa,
            'auc' => $this->auc,
            'optimal_threshold' => $this->optimalThreshold,
            'roc_points' => array_map(fn (RocPointDto $p) => $p->toLivewire(), $this->rocPoints),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
