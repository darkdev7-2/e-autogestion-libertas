<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReportIndexRequest;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(AdminReportIndexRequest $request): View
    {
        $this->authorize('viewReports', User::class);

        $period = $request->validated('period') ?? '30d';

        return view('admin.reports.index', [
            'report' => $this->reportService->adminOverview($period),
            'periodOptions' => AdminReportIndexRequest::PERIOD_OPTIONS,
        ]);
    }
}
