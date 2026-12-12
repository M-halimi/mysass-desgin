<?php

use App\Http\Controllers\AdminControlCenterController;
use App\Http\Controllers\BillingAdminController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ComplianceController;
use App\Http\Controllers\DesignSystemController;
use App\Http\Controllers\DesignSystemReportsController;
use App\Http\Controllers\MarketplaceAdminController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectPageController;
use App\Http\Controllers\PublicButtonCatalogController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserPreferenceController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceInvitationController;
use App\Http\Middleware\SetUserLocale;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/buttons', [PublicButtonCatalogController::class, 'index'])->name('buttons.index');
Route::get('/buttons/{button}/preview', [PublicButtonCatalogController::class, 'preview'])
    ->where('button', '[A-Za-z0-9_-]+')
    ->name('buttons.preview');

Route::patch('preferences', [UserPreferenceController::class, 'update'])
    ->middleware('auth')
    ->name('preferences.update');

Route::middleware(['auth', 'verified', SetUserLocale::class])->group(function () {
    Route::get('dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::prefix('admin')->name('admin.')->middleware('can:access-admin')->group(function () {
        Route::get('/', [AdminControlCenterController::class, 'index'])->name('index');
        Route::get('activity', [AdminControlCenterController::class, 'activity'])->name('activity');
        Route::get('security-events', [AdminControlCenterController::class, 'securityEvents'])->name('security-events.index');
        Route::get('users', [AdminControlCenterController::class, 'users'])->name('users.index');
        Route::get('users/{user}', [AdminControlCenterController::class, 'showUser'])->whereNumber('user')->name('users.show');
        Route::get('workspaces', [AdminControlCenterController::class, 'workspaces'])->name('workspaces.index');
        Route::get('workspaces/{workspace}', [AdminControlCenterController::class, 'showWorkspace'])->whereNumber('workspace')->name('workspaces.show');
        Route::get('permissions', [AdminControlCenterController::class, 'permissions'])->name('permissions.index');
        Route::patch('permissions/members/{membership}', [AdminControlCenterController::class, 'updateMembershipRole'])->whereNumber('membership')->name('permissions.members.update');
        Route::delete('permissions/members/{membership}', [AdminControlCenterController::class, 'removeMembership'])->whereNumber('membership')->name('permissions.members.destroy');
        Route::post('permissions/members/bulk', [AdminControlCenterController::class, 'bulkUpdateMemberships'])->name('permissions.members.bulk');
        Route::get('platform', [AdminControlCenterController::class, 'platform'])->name('platform');
        Route::put('platform/features/{key}', [AdminControlCenterController::class, 'updateFeature'])
            ->where('key', '[a-z_]+')
            ->name('platform.features.update');
        Route::get('failed-jobs', [AdminControlCenterController::class, 'failedJobs'])->name('failed-jobs.index');
        Route::get('billing', [BillingAdminController::class, 'index'])->name('billing.index');
        Route::post('billing/plans', [BillingAdminController::class, 'storePlan'])->name('billing.plans.store');
        Route::put('billing/plans/{plan}', [BillingAdminController::class, 'updatePlan'])->whereNumber('plan')->name('billing.plans.update');
        Route::patch('billing/payments/{manualPayment}', [BillingAdminController::class, 'reviewPayment'])->whereNumber('manualPayment')->name('billing.payments.review');
        Route::post('billing/credits', [BillingAdminController::class, 'adjustCredits'])->name('billing.credits.adjust');
    });
    Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('billing/plans/{plan}/orders', [BillingController::class, 'createPlanOrder'])
        ->whereNumber('plan')
        ->name('billing.plans.orders.store');
    Route::post('billing/orders/{billingOrder}/manual-payments', [BillingController::class, 'submitManualPayment'])
        ->whereNumber('billingOrder')
        ->name('billing.orders.manual-payments.store');
    Route::get('reports', [DesignSystemReportsController::class, 'index'])->name('reports.index');
    Route::middleware('feature:local_compliance')->group(function (): void {
        Route::get('compliance', [ComplianceController::class, 'index'])->name('compliance.index');
        Route::post('compliance/profiles', [ComplianceController::class, 'storeProfile'])->name('compliance.profiles.store');
        Route::post('compliance/profiles/{ruleSet}/versions', [ComplianceController::class, 'storeProfileVersion'])
            ->whereNumber('ruleSet')
            ->name('compliance.profiles.versions.store');
        Route::post('compliance/profiles/{ruleSet}/comparisons', [ComplianceController::class, 'compare'])
            ->whereNumber('ruleSet')
            ->name('compliance.comparisons.store');
        Route::get('compliance/comparisons/{comparison}', [ComplianceController::class, 'show'])
            ->whereNumber('comparison')
            ->name('compliance.comparisons.show');
        Route::get('compliance/comparisons/{comparison}/download', [ComplianceController::class, 'download'])
            ->whereNumber('comparison')
            ->name('compliance.comparisons.download');
    });
    Route::middleware('feature:marketplace_catalog')->group(function (): void {
        Route::get('marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
        Route::get('marketplace/downloads', [MarketplaceController::class, 'downloads'])->name('marketplace.downloads');
        Route::get('marketplace/orders/{billingOrder}/download', [MarketplaceController::class, 'downloadOrder'])
            ->whereNumber('billingOrder')
            ->name('marketplace.orders.download');
        Route::get('marketplace/{product}', [MarketplaceController::class, 'show'])
            ->where('product', '[A-Za-z0-9_-]+')
            ->name('marketplace.show');
        Route::put('marketplace/{product}/favorite', [MarketplaceController::class, 'favorite'])
            ->where('product', '[A-Za-z0-9_-]+')
            ->name('marketplace.favorite');
        Route::delete('marketplace/{product}/favorite', [MarketplaceController::class, 'unfavorite'])
            ->where('product', '[A-Za-z0-9_-]+')
            ->name('marketplace.unfavorite');
        Route::post('marketplace/{product}/orders', [BillingController::class, 'createProductOrder'])
            ->where('product', '[A-Za-z0-9_-]+')
            ->name('marketplace.orders.store');
    });
    Route::prefix('admin/marketplace')->name('marketplace.admin.')->middleware('can:manage-marketplace')->group(function () {
        Route::get('/', [MarketplaceAdminController::class, 'index'])->name('index');
        Route::get('downloads', [MarketplaceAdminController::class, 'downloads'])->name('downloads');
        Route::post('versions/{version}/package', [MarketplaceAdminController::class, 'uploadPackage'])
            ->whereNumber('version')
            ->name('versions.package.store');
        Route::post('categories', [MarketplaceAdminController::class, 'storeCategory'])->name('categories.store');
        Route::put('categories/{category}', [MarketplaceAdminController::class, 'updateCategory'])->whereNumber('category')->name('categories.update');
        Route::delete('categories/{category}', [MarketplaceAdminController::class, 'destroyCategory'])->whereNumber('category')->name('categories.destroy');
        Route::get('products/create', [MarketplaceAdminController::class, 'createProduct'])->name('products.create');
        Route::post('products', [MarketplaceAdminController::class, 'storeProduct'])->name('products.store');
        Route::get('products/{product}/edit', [MarketplaceAdminController::class, 'editProduct'])->name('products.edit');
        Route::put('products/{product}', [MarketplaceAdminController::class, 'updateProduct'])->name('products.update');
        Route::post('products/{product}/publish', [MarketplaceAdminController::class, 'publishProduct'])->name('products.publish');
        Route::post('products/{product}/archive', [MarketplaceAdminController::class, 'archiveProduct'])->name('products.archive');
        Route::delete('products/{product}', [MarketplaceAdminController::class, 'destroyProduct'])->name('products.destroy');
    });
    Route::post('reports/design-systems/{designSystem}', [DesignSystemReportsController::class, 'store'])
        ->whereNumber('designSystem')
        ->name('reports.design-systems.store');
    Route::get('reports/{report}', [DesignSystemReportsController::class, 'show'])
        ->whereNumber('report')
        ->name('reports.show');
    Route::get('reports/{report}/download/{format}', [DesignSystemReportsController::class, 'download'])
        ->whereNumber('report')
        ->where('format', 'json|html')
        ->name('reports.download');
    Route::get('studio', [DesignSystemController::class, 'index'])->name('studio.index');
    Route::get('studio/create', [DesignSystemController::class, 'create'])->name('studio.create');
    Route::post('studio', [DesignSystemController::class, 'store'])->name('studio.store');
    Route::put('studio/{designSystem}/themes/{theme}', [DesignSystemController::class, 'update'])
        ->whereNumber('designSystem')
        ->whereNumber('theme')
        ->name('studio.update');
    Route::post('studio/{designSystem}/themes/{theme}/import', [DesignSystemController::class, 'import'])
        ->whereNumber('designSystem')
        ->whereNumber('theme')
        ->name('studio.import');
    Route::get('studio/{designSystem}/export', [DesignSystemController::class, 'export'])
        ->whereNumber('designSystem')
        ->name('studio.export');
    Route::post('studio/{designSystem}/publish', [DesignSystemController::class, 'publish'])
        ->whereNumber('designSystem')
        ->name('studio.publish');
    Route::post('studio/{designSystem}/duplicate', [DesignSystemController::class, 'duplicate'])
        ->whereNumber('designSystem')
        ->name('studio.duplicate');
    Route::post('studio/{designSystem}/archive', [DesignSystemController::class, 'archive'])
        ->whereNumber('designSystem')
        ->name('studio.archive');
    Route::post('studio/{designSystem}/restore', [DesignSystemController::class, 'restore'])
        ->whereNumber('designSystem')
        ->name('studio.restore');
    Route::delete('studio/{designSystem}', [DesignSystemController::class, 'destroy'])
        ->whereNumber('designSystem')
        ->name('studio.destroy');
    Route::get('studio/{designSystem}', [DesignSystemController::class, 'edit'])
        ->whereNumber('designSystem')
        ->name('studio.edit');

    Route::get('workspaces/create', [WorkspaceController::class, 'create'])->name('workspaces.create');
    Route::post('workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::post('workspace/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');

    Route::get('team', [TeamController::class, 'index'])->name('team.index');
    Route::post('team/invitations', [TeamController::class, 'invite'])->name('team.invitations.store');
    Route::patch('team/members/{membership}', [TeamController::class, 'updateRole'])
        ->whereNumber('membership')
        ->name('team.members.update');
    Route::post('team/members/{membership}/transfer-ownership', [TeamController::class, 'transferOwnership'])
        ->whereNumber('membership')
        ->name('team.members.transfer-ownership');
    Route::delete('team/members/{membership}', [TeamController::class, 'removeMember'])
        ->whereNumber('membership')
        ->name('team.members.destroy');
    Route::delete('team/invitations/{invitation}', [TeamController::class, 'revokeInvitation'])
        ->whereNumber('invitation')
        ->name('team.invitations.destroy');

    Route::get('invitations/{token}', [WorkspaceInvitationController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->name('invitations.show');
    Route::post('invitations/{token}', [WorkspaceInvitationController::class, 'accept'])
        ->where('token', '[A-Za-z0-9]{64}')
        ->name('invitations.accept');

    Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('projects/{project}/edit', [ProjectController::class, 'edit'])
        ->whereNumber('project')
        ->name('projects.edit');
    Route::put('projects/{project}', [ProjectController::class, 'update'])
        ->whereNumber('project')
        ->name('projects.update');
    Route::post('projects/{project}/archive', [ProjectController::class, 'archive'])
        ->whereNumber('project')
        ->name('projects.archive');
    Route::post('projects/{project}/restore', [ProjectController::class, 'restore'])
        ->whereNumber('project')
        ->name('projects.restore');
    Route::delete('projects/{project}', [ProjectController::class, 'destroy'])
        ->whereNumber('project')
        ->name('projects.destroy');
    Route::post('projects/{project}/pages', [ProjectPageController::class, 'store'])
        ->whereNumber('project')
        ->name('projects.pages.store');
    Route::delete('projects/{project}/pages/{page}', [ProjectPageController::class, 'destroy'])
        ->whereNumber('project')
        ->whereNumber('page')
        ->name('projects.pages.destroy');
    Route::get('projects/{project}', [ProjectController::class, 'show'])
        ->whereNumber('project')
        ->name('projects.show');

    Route::get('design-systems', [DesignSystemController::class, 'index'])->name('design-systems.index');
    Route::get('design-systems/create', [DesignSystemController::class, 'create'])->name('design-systems.create');
    Route::post('design-systems/{designSystem}/duplicate', [DesignSystemController::class, 'duplicate'])
        ->whereNumber('designSystem')
        ->name('design-systems.duplicate');
    Route::post('design-systems/{designSystem}/archive', [DesignSystemController::class, 'archive'])
        ->whereNumber('designSystem')
        ->name('design-systems.archive');
    Route::post('design-systems/{designSystem}/restore', [DesignSystemController::class, 'restore'])
        ->whereNumber('designSystem')
        ->name('design-systems.restore');
    Route::delete('design-systems/{designSystem}', [DesignSystemController::class, 'destroy'])
        ->whereNumber('designSystem')
        ->name('design-systems.destroy');
    Route::get('design-systems/{designSystem}', [DesignSystemController::class, 'edit'])
        ->whereNumber('designSystem')
        ->name('design-systems.edit');
});

if (app()->environment(['local', 'testing'])) {
    Route::view('__internal/app-preview', 'dashboard')->name('internal.app-preview');
    Route::view('__internal/components', 'internal.components')->name('internal.components');
}

require __DIR__.'/settings.php';
