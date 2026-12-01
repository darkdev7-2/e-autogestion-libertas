<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends BaseController
{
    /**
     * Export deadlines report.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function deadlines(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized.', [], 403);
        }

        // Logic to generate Excel/PDF would go here.
        // For now, return a mock download URL.
        $url = route('reports.index') . '?download=deadlines_' . now()->format('Ymd') . '.xlsx';

        return $this->sendResponse(['download_url' => $url], 'Report generated successfully.');
    }

    /**
     * Export payments report.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function payments(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorized.', [], 403);
        }

        $url = route('reports.index') . '?download=payments_' . now()->format('Ymd') . '.xlsx';

        return $this->sendResponse(['download_url' => $url], 'Report generated successfully.');
    }
}
