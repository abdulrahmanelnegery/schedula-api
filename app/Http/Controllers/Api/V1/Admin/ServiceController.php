<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(ServiceResource::collection(Service::all()));
    }

    public function store(UpsertServiceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['title']);

        $service = Service::create($data);

        return response()->json(new ServiceResource($service), 201);
    }

    public function show(Service $service): JsonResponse
    {
        return response()->json(new ServiceResource($service));
    }

    public function update(UpsertServiceRequest $request, Service $service): JsonResponse
    {
        $data = $request->validated();
        if (isset($data['title'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $service->update($data);

        return response()->json(new ServiceResource($service->fresh()));
    }

    public function destroy(Service $service): JsonResponse
    {
        if ($service->appointments()->exists()) {
            return response()->json([
                'message' => 'This service has appointments, so it cannot be deleted.',
            ], 409);
        }

        DB::transaction(function () use ($service) {
            $service->employees()->detach();
            $service->delete();
        });

        return response()->json(null, 204);
    }
}
