<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;

class ClientController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Protected by middleware ensuring only admins can access if needed
        if ($request->user()->role !== 'admin') {
            return $this->sendError('Unauthorised.', ['error' => 'Admin Access Only'], 403);
        }

        $clients = User::where('role', 'client')->paginate(15);

        return $this->sendResponse($clients, 'Clients retrieved successfully.');
    }
}
