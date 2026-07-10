<div wire:init="load" x-data="{ selectedRun: null }">
    @if (! $loaded && ! $loadError)
        <x-loading-state variant="text" :rows="4" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-4 text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        <div class="mb-4">
            <h2 class="text-sm font-semibold text-ink">Prediction &amp; Model Analysis</h2>
            <p class="text-xs text-ink-dim">Correlation and Multiple Linear Regression, computed from this assessment's real sampling campaign observations.</p>
        </div>

        {{-- Variable Selection (spec §2) --}}
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <h3 class="mb-2 text-sm font-semibold text-ink">Variable selection</h3>

            @if ($selectionError)
                <div class="mb-3 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-xs text-status-red">
                    {{ $selectionError }}
                </div>
            @endif

            @if (count($predictorVariables) === 0)
                <x-empty-state icon="Σ" title="No predictor variables registered yet" message="Ask an Admin to register predictor variables before variables can be selected." />
            @else
                <x-permission-gate permission="assessment:manage">
                    @if (! $currentSelection)
                        <div class="mb-3">
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Selection name</label>
                            <input type="text" wire:model="selectionName" placeholder="e.g. Flood MLR — round 1" class="w-full max-w-sm rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink" />
                        </div>

                        <div class="space-y-3">
                            @foreach ($this->variablesByCategory() as $category => $variables)
                                <div>
                                    <p class="mb-1 font-mono text-[10px] uppercase tracking-wide text-ink-faint">{{ \App\Enums\VariableCategory::from($category)->label() }}</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($variables as $variable)
                                            <label class="flex cursor-pointer items-center gap-1.5 rounded-md border border-line bg-surface-sunken px-2 py-1 text-xs text-ink-dim">
                                                <input type="checkbox" wire:click="toggleVariable('{{ $variable->id }}')" @checked(in_array($variable->id, $selectedVariableIds, true)) />
                                                {{ $variable->name }}
                                                <span class="font-mono text-[10px] text-ink-faint">({{ $variable->variableRole->label() }})</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <button type="button" wire:click="createAndConfirmSelection" class="mt-3 rounded-md bg-brand px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-strong">
                            Confirm selection
                        </button>
                    @endif
                </x-permission-gate>

                @if ($currentSelection)
                    <div class="rounded-md border border-line bg-surface-sunken p-3">
                        <div class="mb-2 flex items-center justify-between">
                            <p class="text-sm font-semibold text-ink">{{ $currentSelection->name }}</p>
                            <x-status-pill :label="$currentSelection->status->label()" :tone="$currentSelection->status->tone()" />
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($this->selectedVariables() as $variable)
                                <span class="rounded border border-line bg-surface px-2 py-0.5 font-mono text-[10px] text-ink-dim">{{ $variable->code }} ({{ $variable->variableRole->label() }})</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </div>

        {{-- Run Prediction (spec §3/§4/§7) --}}
        <x-permission-gate permission="assessment:manage">
            <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
                <h3 class="mb-2 text-sm font-semibold text-ink">Run prediction</h3>

                @if ($runError)
                    <div class="mb-3 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-xs text-status-red">
                        {{ $runError }}
                    </div>
                @endif

                @if (count($this->generatedSamplingCampaigns()) === 0)
                    <p class="text-xs text-ink-faint">No sampling campaign with generated sample points yet — generate one on the Sampling tab first.</p>
                @else
                    <div class="mb-3">
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Sampling campaign</label>
                        <select wire:model="selectedCampaignId" class="w-full max-w-sm rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                            <option value="">Choose a sampling campaign…</option>
                            @foreach ($this->generatedSamplingCampaigns() as $campaign)
                                <option value="{{ $campaign->id }}">{{ $campaign->name }} ({{ $campaign->sampleCount }} samples)</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Correlation method</label>
                            <select wire:model="correlationMethod" class="rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                                @foreach ($this->correlationMethods() as $method)
                                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" wire:click="runCorrelation" wire:loading.attr="disabled" wire:target="runCorrelation" class="rounded-md bg-brand px-3 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60">
                            Run correlation
                        </button>
                        <button type="button" wire:click="runMlr" wire:loading.attr="disabled" wire:target="runMlr" class="rounded-md border border-line px-3 py-2 text-sm font-semibold text-ink-dim hover:bg-surface-sunken disabled:opacity-60">
                            Run MLR
                        </button>
                    </div>
                @endif
            </div>
        </x-permission-gate>

        {{-- Prediction History (spec §5) --}}
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <h3 class="mb-3 text-sm font-semibold text-ink">Prediction history</h3>

            @if (count($predictionRuns) === 0)
                <x-empty-state icon="◈" title="No prediction runs yet" message="Run a correlation or MLR above to see results here." />
            @else
                <div class="overflow-hidden rounded-lg border border-line">
                    <table class="w-full text-sm">
                        <thead class="bg-surface-sunken text-left font-mono text-[10px] uppercase tracking-wide text-ink-faint">
                            <tr>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5">Model type</th>
                                <th class="px-4 py-2.5">Created</th>
                                <th class="px-4 py-2.5">Latest result</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($predictionRuns as $run)
                                <tr class="cursor-pointer hover:bg-surface-sunken" x-on:click="selectedRun = '{{ $run->id }}'; $dispatch('open-drawer', 'prediction-result')">
                                    <td class="px-4 py-3"><x-status-pill :label="$run->status->label()" :tone="$run->status->tone()" /></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-dim">{{ $run->method->label() }} <span class="font-mono text-[10px] text-ink-faint">v{{ $run->version }}</span></td>
                                    <td class="px-4 py-3 text-ink-dim">{{ $run->createdAt->diffForHumans() }}</td>
                                    <td class="px-4 py-3 text-ink-dim">{{ $this->resultSummary($run) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Result Details Drawer (spec §6) --}}
        <x-drawer name="prediction-result" title="Prediction result">
            <template x-if="selectedRun === null">
                <div><x-empty-state title="No run selected" message="Click a row above." /></div>
            </template>

            @foreach ($predictionRuns as $run)
                <div x-show="selectedRun === '{{ $run->id }}'">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-semibold text-ink">{{ $run->method->label() }} <span class="font-mono text-xs text-ink-faint">v{{ $run->version }}</span></h4>
                            <x-status-pill :label="$run->status->label()" :tone="$run->status->tone()" />
                        </div>

                        @if ($run->status->value === 'FAILED')
                            <p class="text-xs text-status-red">{{ $run->error }}</p>
                        @else
                            <div>
                                <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Model metadata</h5>
                                <dl class="space-y-1.5 text-sm">
                                    <div class="flex justify-between"><dt class="text-ink-dim">Model type</dt><dd class="text-ink">{{ $run->modelMetadata?->modelType->label() }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Formula version</dt><dd class="text-ink">{{ $run->modelMetadata?->formulaVersion }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Sample size</dt><dd class="text-ink">{{ $run->modelMetadata?->sampleSize }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Computed</dt><dd class="text-ink">{{ $run->modelMetadata?->computedAt->diffForHumans() }}</dd></div>
                                </dl>
                            </div>

                            <div>
                                <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Variable selection</h5>
                                <p class="text-xs text-ink-dim">
                                    @if ($run->modelMetadata?->dependentVariableCode)
                                        Dependent: <span class="font-mono">{{ $run->modelMetadata->dependentVariableCode }}</span> ·
                                    @endif
                                    Predictors: <span class="font-mono">{{ implode(', ', $run->modelMetadata?->predictorVariableCodes ?? []) }}</span>
                                </p>
                            </div>

                            @if ($run->isCorrelation())
                                {{-- Correlation Matrix + Heatmap (spec §3/§8) --}}
                                @php $matrix = $this->correlationMatrix($run); @endphp
                                <div>
                                    <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Correlation matrix</h5>
                                    <div class="overflow-x-auto">
                                        <table class="text-xs">
                                            <thead>
                                                <tr>
                                                    <th></th>
                                                    @foreach ($matrix['codes'] as $code)
                                                        <th class="px-2 py-1 font-mono text-ink-faint">{{ $code }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($matrix['codes'] as $rowCode)
                                                    <tr>
                                                        <td class="px-2 py-1 font-mono text-ink-faint">{{ $rowCode }}</td>
                                                        @foreach ($matrix['codes'] as $colCode)
                                                            @php $pair = $matrix['cells'][$rowCode][$colCode]; @endphp
                                                            @if ($rowCode === $colCode)
                                                                <td class="px-2 py-1 text-center font-mono text-ink-faint" style="background-color: rgba(61,107,82,0.9); color: white;">1.00</td>
                                                            @else
                                                                @php $intensity = $pair ? min(1, abs($pair->coefficient)) : 0; @endphp
                                                                <td
                                                                    class="px-2 py-1 text-center font-mono"
                                                                    style="background-color: {{ $pair && $pair->coefficient >= 0 ? 'rgba(61,107,82,'.$intensity.')' : 'rgba(178,58,58,'.$intensity.')' }}; color: {{ $intensity > 0.5 ? 'white' : 'inherit' }};"
                                                                    title="{{ $pair?->interpretation() }}"
                                                                >
                                                                    {{ $pair ? number_format($pair->coefficient, 2) : '—' }}
                                                                </td>
                                                            @endif
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div>
                                    <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Strength, direction &amp; interpretation</h5>
                                    <dl class="space-y-1.5 text-xs">
                                        @foreach ($run->correlationPairs ?? [] as $pair)
                                            <div class="flex justify-between">
                                                <dt class="text-ink-dim font-mono">{{ $pair->variableA }} × {{ $pair->variableB }}</dt>
                                                <dd class="text-ink">{{ number_format($pair->coefficient, 4) }} — {{ $pair->interpretation() }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </div>
                            @else
                                {{-- Coefficient Table + Metrics (spec §4/§8) --}}
                                <div>
                                    <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Formula</h5>
                                    <p class="break-all rounded bg-surface-sunken px-2 py-1.5 font-mono text-xs text-ink">{{ $run->formula() }}</p>
                                </div>

                                <div>
                                    <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Coefficients</h5>
                                    <div class="overflow-hidden rounded-lg border border-line">
                                        <table class="w-full text-xs">
                                            <thead class="bg-surface-sunken text-left font-mono uppercase tracking-wide text-ink-faint">
                                                <tr>
                                                    <th class="px-2 py-1.5">Variable</th>
                                                    <th class="px-2 py-1.5">Coefficient</th>
                                                    <th class="px-2 py-1.5">Std. coeff.</th>
                                                    <th class="px-2 py-1.5">SE</th>
                                                    <th class="px-2 py-1.5">t</th>
                                                    <th class="px-2 py-1.5">p</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-line">
                                                <tr>
                                                    <td class="px-2 py-1.5 font-mono text-ink">Intercept</td>
                                                    <td class="px-2 py-1.5 text-ink">{{ number_format($run->intercept, 4) }}</td>
                                                    <td class="px-2 py-1.5 text-ink-faint">—</td>
                                                    <td class="px-2 py-1.5 text-ink-faint">—</td>
                                                    <td class="px-2 py-1.5 text-ink-faint">—</td>
                                                    <td class="px-2 py-1.5 text-ink-faint">—</td>
                                                </tr>
                                                @foreach ($run->variables ?? [] as $variable)
                                                    <tr>
                                                        <td class="px-2 py-1.5 font-mono text-ink">{{ $variable->code }}</td>
                                                        <td class="px-2 py-1.5 text-ink">{{ number_format($variable->coefficient, 4) }}</td>
                                                        <td class="px-2 py-1.5 text-ink">{{ number_format($variable->standardizedCoefficient, 4) }}</td>
                                                        <td class="px-2 py-1.5 text-ink">{{ number_format($variable->standardError, 4) }}</td>
                                                        <td class="px-2 py-1.5 text-ink">{{ number_format($variable->tStatistic, 4) }}</td>
                                                        <td class="px-2 py-1.5 {{ $variable->isSignificant() ? 'text-status-green' : 'text-ink' }}">{{ number_format($variable->pValue, 4) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div>
                                    <h5 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Metrics</h5>
                                    <dl class="grid grid-cols-2 gap-2 text-sm">
                                        <div class="flex justify-between"><dt class="text-ink-dim">R²</dt><dd class="text-ink">{{ number_format($run->rSquared, 4) }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-ink-dim">Adjusted R²</dt><dd class="text-ink">{{ number_format($run->adjustedRSquared, 4) }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-ink-dim">RMSE</dt><dd class="text-ink">{{ number_format($run->rmse, 4) }}</dd></div>
                                        <div class="flex justify-between"><dt class="text-ink-dim">MAE</dt><dd class="text-ink">{{ number_format($run->mae, 4) }}</dd></div>
                                    </dl>
                                </div>

                                <p class="text-xs text-ink-faint">
                                    Variable importance is not available — the API doesn't provide a distinct variable-importance
                                    metric; the standardized coefficients above are the closest real, comparable measure.
                                </p>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </x-drawer>
    @endif
</div>
