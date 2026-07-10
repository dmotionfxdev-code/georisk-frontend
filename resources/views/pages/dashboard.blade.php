<div>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-ink">Executive overview</h1>
        <p class="text-sm text-ink-dim">
            Placeholder shell — real widgets land in Wave 9 (component architecture doc §02, dashboard board).
        </p>
    </div>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <x-kpi-tile label="Assessments" placeholder />
        <x-kpi-tile label="Running now" placeholder />
        <x-kpi-tile label="Avg. risk index" placeholder />
        <x-kpi-tile label="Reports finalized" placeholder />
    </div>

    <div class="mt-6 rounded-lg border border-dashed border-line bg-surface-raised p-8 text-center">
        <p class="text-sm text-ink-dim">
            The Flood, Wildfire, Prediction, Validation, Alert and Dataset boards are not built yet — this wave only
            proves the shell renders, is themed correctly, and sits inside the real navigation.
        </p>
        <a href="{{ route('assessments.index') }}" class="mt-3 inline-block text-sm font-medium text-brand-strong hover:underline">
            View assessments →
        </a>
    </div>
</div>
