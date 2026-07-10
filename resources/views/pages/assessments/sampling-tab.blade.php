<div>
    @if ($blockedMessage)
        <div class="mb-4 rounded-md border border-status-amber bg-status-amber/10 px-3 py-2 text-sm text-status-amber">
            {{ $blockedMessage }}
        </div>
    @endif

    @if ($view === 'list')
        <livewire:assessments.sampling-campaign-list
            :assessment-id="$assessmentId"
            :key="'sampling-list-'.$assessmentId"
        />
    @elseif ($view === 'wizard')
        <livewire:assessments.sampling-campaign-wizard
            :assessment-id="$assessmentId"
            :aoi-id="$aoiId"
            :key="'sampling-wizard-'.$assessmentId"
        />
    @elseif ($view === 'details' && $selectedCampaignId)
        <livewire:assessments.sampling-campaign-details
            :assessment-id="$assessmentId"
            :campaign-id="$selectedCampaignId"
            :aoi-geometry="$aoiGeometry"
            :key="'sampling-details-'.$selectedCampaignId"
        />
    @endif
</div>
