<?php

namespace App\Http\Controllers;

use App\Actions\Reports\GenerateDesignSystemReport;
use App\Actions\Workspaces\ResolveCurrentWorkspace;
use App\Models\DesignSystemReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use JsonException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DesignSystemReportsController extends Controller
{
    public function index(Request $request, ResolveCurrentWorkspace $currentWorkspace): View
    {
        $workspace = $currentWorkspace->handle($request->user());
        Gate::authorize('viewAny', [DesignSystemReport::class, $workspace]);

        $reports = $workspace->designSystemReports()
            ->with('creator')
            ->orderByDesc('generated_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('reports.index', compact('workspace', 'reports'));
    }

    public function store(
        Request $request,
        int $designSystem,
        ResolveCurrentWorkspace $currentWorkspace,
        GenerateDesignSystemReport $generateReport,
    ): RedirectResponse {
        $workspace = $currentWorkspace->handle($request->user());
        $system = $workspace->designSystems()
            ->whereNull('archived_at')
            ->findOrFail($designSystem);
        Gate::authorize('view', $system);

        $report = $generateReport->handle($request->user(), $system);

        return redirect()->route('reports.show', $report)
            ->with('status', __('reports.generated'));
    }

    public function show(
        Request $request,
        int $report,
        ResolveCurrentWorkspace $currentWorkspace,
    ): View {
        $record = $this->workspaceReport($request, $report, $currentWorkspace);

        return view('reports.show', ['report' => $record]);
    }

    /** @throws JsonException */
    public function download(
        Request $request,
        int $report,
        string $format,
        ResolveCurrentWorkspace $currentWorkspace,
    ): StreamedResponse {
        abort_unless(in_array($format, ['json', 'html'], true), 404);

        $record = $this->workspaceReport($request, $report, $currentWorkspace);
        $slug = Str::slug($record->title) ?: 'design-system-report';

        if ($format === 'json') {
            $contents = json_encode(
                $record->snapshot,
                JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            )."\n";
            $contentType = 'application/json; charset=UTF-8';
            $contentSecurityPolicy = "default-src 'none'; frame-ancestors 'none'; base-uri 'none'";
        } else {
            $contents = view('reports.document', ['report' => $record])->render();
            $contentType = 'text/html; charset=UTF-8';
            $contentSecurityPolicy = "default-src 'none'; style-src 'unsafe-inline'; img-src 'none'; script-src 'none'; form-action 'none'; frame-ancestors 'none'; base-uri 'none'";
        }

        return response()->streamDownload(
            static function () use ($contents): void {
                echo $contents;
            },
            $slug.'-'.$record->getKey().'.'.$format,
            [
                'Content-Type' => $contentType,
                'Cache-Control' => 'private, no-store',
                'Content-Security-Policy' => $contentSecurityPolicy,
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    private function workspaceReport(
        Request $request,
        int $report,
        ResolveCurrentWorkspace $currentWorkspace,
    ): DesignSystemReport {
        $workspace = $currentWorkspace->handle($request->user());
        $record = $workspace->designSystemReports()->findOrFail($report);
        Gate::authorize('view', $record);

        return $record;
    }
}
