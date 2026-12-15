<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Reporting\Queries\DashboardStats;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    public function index(DashboardStats $stats): JsonResponse
    {
        return response()->json($stats->get());
    }
}
