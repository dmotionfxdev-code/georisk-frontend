<?php

use App\Livewire\Admin\UserRosterPage;
use App\Livewire\Admin\WorkflowTemplatePage;
use App\Livewire\Assessments\AssessmentCreateWizard;
use App\Livewire\Assessments\AssessmentDetailPage;
use App\Livewire\Assessments\AssessmentListPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Dashboard\DashboardPage;
use App\Http\Controllers\RiskLayerDownloadController;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', LoginPage::class)->name('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardPage::class)->name('dashboard');

    Route::get('/assessments', AssessmentListPage::class)->name('assessments.index');
    // Must come before {assessmentId} — otherwise the wildcard route below
    // would swallow "create" as if it were an assessment id.
    Route::get('/assessments/create', AssessmentCreateWizard::class)->name('assessments.create');
    Route::get('/assessments/{assessmentId}', AssessmentDetailPage::class)->name('assessments.show');

    // Wave 8 — proxies the real backend's /risk-layer.geojson through
    // ApiClient so the browser can download it as a file without the
    // server-side-stored bearer token ever reaching the browser.
    Route::get('/assessments/{assessmentId}/risk-layer/download', RiskLayerDownloadController::class)
        ->name('assessments.risk-layer.download');

    // Minimum Admin Tooling (Wave 1) — permission gated in each page's
    // own mount(), matching the pattern every other page already uses.
    Route::get('/admin/users', UserRosterPage::class)->name('admin.users');
    Route::get('/admin/workflow-templates', WorkflowTemplatePage::class)->name('admin.workflow-templates');
});

// Theme preference is stored server-side (a plain cookie) precisely so the
// *next* full page load can render the right `.dark` class before any CSS
// or JS runs — a client-only toggle would paint the wrong theme for one
// frame first (Wave 0 spec §4). One-year cookie, no session dependency,
// so it survives logout.
Route::post('/theme', function () {
    $theme = request('theme') === 'dark' ? 'dark' : 'light';

    return response()->noContent()->cookie(
        Cookie::make('theme', $theme, 60 * 24 * 365)
    );
})->name('theme.set');
