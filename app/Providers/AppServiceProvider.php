<?php

namespace App\Providers;

use App\Models\ComplianceComparison;
use App\Models\ComplianceRuleSet;
use App\Models\DesignSystem;
use App\Models\DesignSystemReport;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\CompliancePolicy;
use App\Policies\DesignSystemPolicy;
use App\Policies\DesignSystemReportPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\WorkspacePolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Gate::policy(Workspace::class, WorkspacePolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(DesignSystem::class, DesignSystemPolicy::class);
        Gate::policy(DesignSystemReport::class, DesignSystemReportPolicy::class);
        Gate::policy(ComplianceComparison::class, CompliancePolicy::class);
        Gate::policy(ComplianceRuleSet::class, CompliancePolicy::class);
        Gate::define('access-admin', static function (User $user): bool {
            $platformEmails = config('admin.platform_emails', []);

            return $user->hasVerifiedEmail()
                && is_array($platformEmails)
                && in_array(mb_strtolower($user->email), $platformEmails, true);
        });
        Gate::define('manage-marketplace', static fn (User $user): bool => Gate::forUser($user)->allows('access-admin'));

        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
