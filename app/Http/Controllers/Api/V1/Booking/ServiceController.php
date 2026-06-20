<?php

namespace App\Http\Controllers\Api\V1\Booking;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    public function index(): JsonResponse
    {
        $services = Service::with('employees')->get();

        return response()->json(ServiceResource::collection($services));
    }

    public function show(Service $service): JsonResponse
    {
        $service->load('employees');

        return response()->json(new ServiceResource($service));
    }
}
