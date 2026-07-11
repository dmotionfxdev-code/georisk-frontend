<?php

use App\Livewire\Admin\UserRosterPage;
use App\Livewire\Admin\WorkflowTemplatePage;
use App\Livewire\Assessments\AssessmentCreateWizard;
use App\Livewire\Assessments\AssessmentDetailPage;
use App\Livewire\Assessments\AssessmentListPage;
use App\Livewire\Auth\ForgotPasswordPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Auth\RegisterPage;
use App\Livewire\Auth\ResetPasswordPage;
use App\Livewire\Dashboard\DashboardPage;
use App\Livewire\Notifications\NotificationCenterPage;
use App\Livewire\Profile\ProfilePage;
use App\Livewire\Reports\ReportsIndexPage;
use App\Livewire\Activity\ActivityLogPage;
use App\Livewire\RemoteSensing\RemoteSensingPage;
use App\Http\Controllers\RiskLayerDownloadController;
use App\Http\Controllers\ReportPdfController;
use App\Http\Controllers\ReportViewController;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', LoginPage::class)->name('login');

    // Production Readiness wave — Part 4 (self-service Tenant Registration,
    // FREE plan only) and Part 5 (Forgot Password, backed by the real
    // POST /auth/password-reset/request + /confirm endpoints).
    Route::get('/register', RegisterPage::class)->name('register');
    Route::get('/forgot-password', ForgotPasswordPage::class)->name('password.request');
    Route::get('/reset-password', ResetPasswordPage::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardPage::class)->name('dashboard');

    // Production Readiness wave — real GET /users/me + change-own-password.
    Route::get('/profile', ProfilePage::class)->name('profile');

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

    // Wave 9 — dedicated Reports section (spec §1), tenant-wide across
    // every assessment, backed by the real GET /dashboard/reports endpoint.
    Route::get('/reports', ReportsIndexPage::class)->name('reports.index');

    // Wave 9 — the professional report document: on-screen preview/print
    // (real interactive map) and PDF export (schematic map, dompdf has no
    // JS engine) share the same Blade template, just a different
    // controller/route each.
    Route::get('/assessments/{assessmentId}/reports/{reportId}', ReportViewController::class)
        ->name('assessments.reports.view');
    Route::get('/assessments/{assessmentId}/reports/{reportId}/pdf', ReportPdfController::class)
        ->name('assessments.reports.pdf');

    // Wave 10 — dedicated Notification Center (spec §1), reached from the
    // sidebar's "Alerts" nav item (previously unavailable).
    Route::get('/notifications', NotificationCenterPage::class)->name('notifications.index');

    // Wave 10 — Activity Log (spec §7): a real, client-assembled feed over
    // several existing per-context list endpoints (no dedicated backend
    // audit-log endpoint exists yet — disclosed honestly in the page itself).
    Route::get('/activity', ActivityLogPage::class)->name('activity.index');

    // Wave 11 — the dedicated Remote Sensing module (spec §1-8), reached
    // from the sidebar's "Data Acquisition" nav item (previously an
    // unavailable placeholder every wave since Wave 0).
    Route::get('/remote-sensing', RemoteSensingPage::class)->name('remote-sensing.index');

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
