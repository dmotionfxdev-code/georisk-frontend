<div wire:init="load" x-data="{ selectedRun: null }">
    @if (! $loaded && ! $loadError)
        <x-loading-state variant="text" :rows="4" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-4 text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        <div class="mb-4">
            <h2 class="text-sm font-semibold text-ink">Validation</h2>
            <p class="text-xs text-ink-dim">Classification and Regression validation, governed by real, threshold-gated PASS/FAIL verdicts.</p>
        </div>

        @if ($runError)
            <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-xs text-status-red">
                {{ $runError }}
            </div>
        @endif

        <x-permission-gate permission="validation:manage">
            <div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                {{-- Run Classification --}}
                <div class="rounded-lg border border-line bg-surface-raised p-4">
                    <h3 class="mb-2 text-sm font-semibold text-ink">Run classification validation</h3>

                    @if (count($stageResults) === 0)
                        <p class="text-xs text-ink-faint">No stage results yet — compute one on the Hazard Analysis tab first.</p>
                    @else
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Stage result</label>
                        <select wire:model="classificationSubjectId" class="mb-3 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                            <option value="">Choose a stage result…</option>
                            @foreach ($stageResults as $stageResult)
                                <option value="{{ $stageResult->id }}">{{ $stageResult->stageType->label() }} v{{ $stageResult->version }} ({{ $stageResult->status->label() }})</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="runClassification" wire:loading.attr="disabled" wire:target="runClassification" class="rounded-md bg-brand px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60">
                            Run classification
                        </button>
                        <p class="mt-2 text-xs text-ink-faint">
                            The real API always validates against its own fixed reference dataset today — no live
                            StageResult ground-truth resolver exists yet, so the chosen stage result is an honest
                            reference, not (yet) what the metrics are computed from.
                        </p>
                    @endif
                </div>

                {{-- Run Regression --}}
                <div class="rounded-lg border border-line bg-surface-raised p-4">
                    <h3 class="mb-2 text-sm font-semibold text-ink">Run regression validation</h3>

                    @if (count($this->completedMlrRuns()) === 0)
                        <p class="text-xs text-ink-faint">No completed Multiple Linear Regression prediction yet — run one on the Prediction tab first.</p>
                    @else
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Prediction run (MLR)</label>
                        <select wire:model="selectedPredictionRunId" class="mb-3 w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                            <option value="">Choose a completed MLR run…</option>
                            @foreach ($this->completedMlrRuns() as $run)
                                <option value="{{ $run->id }}">v{{ $run->version }} — R² {{ number_format($run->rSquared, 4) }} ({{ $run->createdAt->diffForHumans() }})</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="runRegression" wire:loading.attr="disabled" wire:target="runRegression" class="rounded-md bg-brand px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60">
                            Run regression validation
                        </button>
                        <p class="mt-2 text-xs text-ink-faint">
                            Wraps that prediction run's own already-computed RMSE/MAE/MSE/R²/Adjusted R² in a formal,
                            threshold-gated verdict — the real Prediction Context integration.
                        </p>
                    @endif
                </div>
            </div>
        </x-permission-gate>

        {{-- Validation History (spec §6) --}}
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <h3 class="mb-3 text-sm font-semibold text-ink">Validation history</h3>

            @if (count($validationRuns) === 0)
                <x-empty-state icon="✓" title="No validation runs yet" message="Run a classification or regression validation above to see results here." />
            @else
                <div class="overflow-hidden rounded-lg border border-line">
                    <table class="w-full text-sm">
                        <thead class="bg-surface-sunken text-left font-mono text-[10px] uppercase tracking-wide text-ink-faint">
                            <tr>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5">Mode</th>
                                <th class="px-4 py-2.5">Verdict</th>
                                <th class="px-4 py-2.5">Created</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($validationRuns as $run)
                                <tr class="cursor-pointer hover:bg-surface-sunken" x-on:click="selectedRun = '{{ $run->id }}'; $dispatch('open-drawer', 'validation-result')">
                                    <td class="px-4 py-3"><x-status-pill :label="$run->status->label()" :tone="$run->status->tone()" /></td>
                                    <td class="px-4 py-3 text-ink-dim">{{ $run->mode->label() }}</td>
                                    <td class="px-4 py-3">
                                        @if ($run->verdict)
                                            <x-status-pill :label="$run->verdict->label()" :tone="$run->verdict->tone()" />
                                        @else
                                            <span class="text-ink-faint">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-ink-dim">{{ $run->createdAt->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($hasMore)
                    <div class="mt-3 text-center">
                        <button type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore" class="rounded-md border border-line px-3 py-1.5 text-sm font-medium text-ink-dim hover:bg-surface-sunken">
                            Load more
                        </button>
                    </div>
                @endif
            @endif
        </div>

        {{-- Result Details Drawer (spec §7) --}}
        <x-drawer name="validation-result" title="Validation result">
            <template x-if="selectedRun === null">
                <div><x-empty-state title="No run selected" message="Click a row above." /></div>
            </template>

            @foreach ($validationRuns as $run)
                <div x-show="selectedRun === '{{ $run->id }}'">
                    <div class="space-y-4">
                        {{-- Validation Summary (spec §5) --}}
                        <div class="rounded-md border border-line bg-surface-sunken p-3">
                            <div class="mb-1 flex items-center justify-between">
                                <p class="text-sm font-semibold text-ink">Validation summary</p>
                                @if ($run->verdict)
                                    <x-status-pill :label="$run->verdict->label()" :tone="$run->verdict->tone()" />
                                @endif
                            </div>
                            <p class="text-xs text-ink-faint">
                                Threshold, Reason, and Validation Version are not available — the real API exposes only
                                the final PASS/FAIL verdict and the underlying metrics below, not the declared
                                threshold values, a per-metric failure reason, or a version number.
                            </p>
                        </div>

                        @if ($run->status->value === 'FAILED')
                            <p class="text-xs text-status-red">{{ $run->error }}</p>
                        @endif

                        <div>
                            <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Validation metadata</h5>
                            <dl class="space-y-1.5 text-sm">
                                <div class="flex justify-between"><dt class="text-ink-dim">Mode</dt><dd class="text-ink">{{ $run->mode->label() }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Subject type</dt><dd class="text-ink">{{ $run->subjectType->label() }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Subject id</dt><dd class="font-mono text-xs text-ink">{{ $run->subjectId }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Issued by</dt><dd class="text-ink">{{ $run->issuedBy }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Created</dt><dd class="text-ink">{{ $run->createdAt->diffForHumans() }}</dd></div>
                            </dl>
                        </div>

                        @if ($run->isClassification() && $run->metrics)
                            {{-- Classification Results (spec §3) --}}
                            <div>
                                <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Metrics</h5>
                                <dl class="grid grid-cols-2 gap-2 text-sm">
                                    <div class="flex justify-between"><dt class="text-ink-dim">Accuracy</dt><dd class="text-ink">{{ number_format($run->metrics->overallAccuracy, 4) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Precision</dt><dd class="text-ink">{{ number_format($run->metrics->precision, 4) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Recall</dt><dd class="text-ink">{{ number_format($run->metrics->recall, 4) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">F1 score</dt><dd class="text-ink">{{ number_format($run->metrics->f1Score, 4) }}</dd></div>
                                </dl>
                            </div>

                            <div>
                                <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Confusion matrix</h5>
                                <div class="overflow-x-auto">
                                    <table class="text-xs">
                                        <thead>
                                            <tr>
                                                <th></th>
                                                @foreach ($run->metrics->confusionMatrix->labels as $label)
                                                    <th class="px-2 py-1 font-mono text-ink-faint">{{ $label }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($run->metrics->confusionMatrix->labels as $i => $rowLabel)
                                                <tr>
                                                    <td class="px-2 py-1 font-mono text-ink-faint">{{ $rowLabel }}</td>
                                                    @foreach ($run->metrics->confusionMatrix->matrix[$i] as $count)
                                                        <td class="px-2 py-1 text-center font-mono text-ink">{{ $count }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <p class="mt-1 text-xs text-ink-faint">Sample size: {{ $run->metrics->sampleSize }}</p>
                            </div>

                            <div>
                                <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Additional metrics</h5>
                                <dl class="grid grid-cols-2 gap-2 text-xs">
                                    <div class="flex justify-between"><dt class="text-ink-dim">Specificity</dt><dd class="text-ink">{{ $run->metrics->specificity !== null ? number_format($run->metrics->specificity, 4) : '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Kappa</dt><dd class="text-ink">{{ $run->metrics->kappa !== null ? number_format($run->metrics->kappa, 4) : '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">AUC</dt><dd class="text-ink">{{ $run->metrics->auc !== null ? number_format($run->metrics->auc, 4) : '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Optimal threshold</dt><dd class="text-ink">{{ $run->metrics->optimalThreshold !== null ? number_format($run->metrics->optimalThreshold, 4) : '—' }}</dd></div>
                                </dl>
                            </div>
                        @elseif ($run->regressionMetrics)
                            {{-- Regression Results (spec §4) --}}
                            <div>
                                <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Metrics</h5>
                                <dl class="grid grid-cols-2 gap-2 text-sm">
                                    <div class="flex justify-between"><dt class="text-ink-dim">RMSE</dt><dd class="text-ink">{{ number_format($run->regressionMetrics->rmse, 4) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">MAE</dt><dd class="text-ink">{{ number_format($run->regressionMetrics->mae, 4) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">MSE</dt><dd class="text-ink">{{ number_format($run->regressionMetrics->mse, 4) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">R²</dt><dd class="text-ink">{{ number_format($run->regressionMetrics->rSquared, 4) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Adjusted R²</dt><dd class="text-ink">{{ number_format($run->regressionMetrics->adjustedRSquared, 4) }}</dd></div>
                                </dl>
                            </div>

                            @if ($run->modelMetadata)
                                <div>
                                    <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Model metadata</h5>
                                    <dl class="space-y-1.5 text-sm">
                                        <div class="flex justify-between"><dt class="text-ink-dim">Method</dt><dd class="text-ink">{{ $run->modelMetadata->method }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-ink-dim">Formula version</dt><dd class="text-ink">{{ $run->modelMetadata->formulaVersion }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-ink-dim">Prediction reference</dt><dd class="font-mono text-xs text-ink">{{ $run->modelMetadata->predictionRunId }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-ink-dim">Dependent variable</dt><dd class="font-mono text-xs text-ink">{{ $run->modelMetadata->dependentVariableCode ?? '—' }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-ink-dim">Predictors</dt><dd class="font-mono text-xs text-ink">{{ implode(', ', $run->modelMetadata->predictorVariableCodes) }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-ink-dim">Computed</dt><dd class="text-ink">{{ $run->modelMetadata->computedAt->diffForHumans() }}</dd></div>
                                    </dl>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </x-drawer>
    @endif
</div>
