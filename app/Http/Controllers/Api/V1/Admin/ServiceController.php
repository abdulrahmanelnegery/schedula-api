<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Catalog\Actions\DeleteService;
use App\Domain\Catalog\Actions\SaveService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    public function __construct(private readonly SaveService $saveService)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json(ServiceResource::collection(Service::all()));
    }

    public function store(UpsertServiceRequest $request): JsonResponse
    {
        $service = $this->saveService->handle(new Service(), $request->validated());

        return response()->json(new ServiceResource($service), 201);
    }

    public function show(Service $service): JsonResponse
    {
        return response()->json(new ServiceResource($service));
    }

    public function update(UpsertServiceRequest $request, Service $service): JsonResponse
    {
        $service = $this->saveService->handle($service, $request->validated());

        return response()->json(new ServiceResource($service));
    }

    public function destroy(Service $service, DeleteService $deleteService): JsonResponse
    {
        $deleteService->handle($service);

        return response()->json(null, 204);
    }
}
