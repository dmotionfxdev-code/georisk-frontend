<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\SamplingCampaignList;
use App\Livewire\Assessments\SamplingTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

it('starts on the list view', function () {
    Livewire::test(SamplingTab::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->assertSet('view', 'list');
});

it('blocks opening the wizard when no AOI is defined yet, with an honest explanation', function () {
    Livewire::test(SamplingTab::class, ['assessmentId' => 'assessment-1', 'aoiId' => null])
        ->call('openWizard')
        ->assertSet('view', 'list')
        ->assertSee('Define an AOI first');
});

it('switches to the wizard view when an AOI exists', function () {
    Livewire::test(SamplingTab::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->call('openWizard')
        ->assertSet('view', 'wizard');
});

it('switches to the details view once a campaign is selected, then back to the list', function () {
    Livewire::test(SamplingTab::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->dispatch('sampling-campaign-selected', campaignId: 'campaign-1')
        ->assertSet('view', 'details')
        ->assertSet('selectedCampaignId', 'campaign-1')
        ->call('backToList')
        ->assertSet('view', 'list')
        ->assertSet('selectedCampaignId', null);
});

it('lists real sampling campaigns and lets a manager open the wizard', function () {
    Http::fake(['*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => [
        [
            'id' => 'campaign-1', 'tenant_id' => 't', 'assessment_id' => 'assessment-1', 'aoi_id' => 'aoi-1',
            'name' => 'Flood exposure', 'status' => 'GENERATED',
            'strategy' => ['method' => 'SIMPLE_RANDOM', 'sample_size' => 5000, 'min_per_class' => 30, 'allocation_method' => 'PROPORTIONAL', 'random_seed' => 1, 'coordinate_system' => 'EPSG:4326', 'output_formats' => ['GEOJSON']],
            'strata' => [], 'sample_count' => 5000, 'created_by' => 'u', 'created_at' => now()->toISOString(),
        ],
    ]], 200)]);

    Livewire::test(SamplingCampaignList::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('Flood exposure')
        ->assertSee('Simple random')
        ->assertSee('+ New campaign');
});

it('hides the New campaign action from a role without assessment:manage', function () {
    actingAsGeoRisk(RoleName::Viewer, ['assessment:view']);

    Http::fake(['*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200)]);

    Livewire::test(SamplingCampaignList::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertDontSee('+ New campaign');
});
